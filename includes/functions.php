<?php
/**
 * MediPass Ghana — Core Helper Functions
 * 
 * Covers: session management, auth guards, input sanitization,
 * flash messages, response helpers, audit logging, CSRF tokens.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

// =============================================================================
// SESSION MANAGEMENT
// =============================================================================

/**
 * Start a secure PHP session (call once at bootstrap).
 */
function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name(SESSION_NAME);

    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'domain'   => '',
        'secure'   => SESSION_SECURE,
        'httponly' => SESSION_HTTP_ONLY,
        'samesite' => SESSION_SAME_SITE,
    ]);

    session_start();

    // Regenerate ID periodically to prevent session fixation
    if (!isset($_SESSION['_initiated'])) {
        session_regenerate_id(true);
        $_SESSION['_initiated']  = true;
        $_SESSION['_created_at'] = time();
    }

    // Enforce session lifetime
    if (isset($_SESSION['_created_at']) && (time() - $_SESSION['_created_at']) > SESSION_LIFETIME) {
        session_destroy();
        session_start();
        session_regenerate_id(true);
        $_SESSION['_initiated']  = true;
        $_SESSION['_created_at'] = time();
    }
}

/**
 * Check if the current visitor is authenticated.
 */
function is_authenticated(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Require authentication — redirect to login if not authenticated.
 */
function require_auth(): void
{
    session_boot();
    if (!is_authenticated()) {
        redirect(BASE_URL . '/auth/login.php?error=session_expired');
    }
}

/**
 * Require a specific role — redirect with error if role does not match.
 *
 * @param int|int[] $roles  Allowed role id(s)
 */
function require_role($roles): void
{
    require_auth();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array((int)$_SESSION['role_id'], $allowed, true)) {
        redirect(BASE_URL . '/auth/login.php?error=unauthorized');
    }
}

/**
 * Get the currently authenticated user's data from session.
 */
function current_user(): array
{
    return [
        'id'          => $_SESSION['user_id']   ?? null,
        'name'        => $_SESSION['user_name']  ?? '',
        'email'       => $_SESSION['email']      ?? '',
        'role_id'     => $_SESSION['role_id']    ?? null,
        'role_name'   => $_SESSION['role_name']  ?? '',
        'facility_id' => $_SESSION['facility_id']?? null,
        'medipass_id' => $_SESSION['medipass_id']?? '',
    ];
}

/**
 * Destroy the session and cookie.
 */
function logout_user(): void
{
    session_boot();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

// =============================================================================
// CSRF PROTECTION
// =============================================================================

/**
 * Generate or retrieve a CSRF token for the current session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Output a hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify the submitted CSRF token.
 */
function verify_csrf(): void
{
    $submitted = $_POST['_csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        die('CSRF token mismatch. Please go back and try again.');
    }
}

// =============================================================================
// FLASH MESSAGES
// =============================================================================

/**
 * Set a flash message (persists for one redirect).
 *
 * @param string $type   'success' | 'error' | 'warning' | 'info'
 * @param string $message
 */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][$type] = $message;
}

/**
 * Retrieve and clear all flash messages.
 *
 * @return array  ['success' => '...', 'error' => '...', ...]
 */
function get_flash(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

/**
 * Render flash message HTML. Call inside <body> in the layout.
 */
function render_flash(): void
{
    $messages = get_flash();
    foreach ($messages as $type => $message) {
        $icon = match($type) {
            'success' => 'check-circle',
            'error'   => 'x-circle',
            'warning' => 'alert-triangle',
            default   => 'info',
        };
        echo '<div class="alert alert-' . e($type) . '" role="alert">'
           . '<i data-lucide="' . $icon . '"></i>'
           . '<span>' . e($message) . '</span>'
           . '<button class="alert-close" onclick="this.parentElement.remove()">&times;</button>'
           . '</div>';
    }
}

// =============================================================================
// INPUT SANITIZATION & VALIDATION
// =============================================================================

/**
 * HTML-escape a value for safe output. Alias for htmlspecialchars.
 * Time: O(n), Space: O(n)
 */
function e(?string $value): string
{
    if ($value === null) return '';
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Sanitize a string input — strip tags, trim whitespace.
 */
function sanitize_string(string $input): string
{
    return trim(strip_tags($input));
}

/**
 * Sanitize and validate an email address.
 *
 * @return string|false  Sanitized email or false if invalid
 */
function sanitize_email(string $email): string|false
{
    $email = filter_var(trim($email), FILTER_SANITIZE_EMAIL);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
}

/**
 * Sanitize an integer.
 */
function sanitize_int(mixed $value): int
{
    return (int) filter_var($value, FILTER_SANITIZE_NUMBER_INT);
}

/**
 * Validate a Ghanaian phone number (basic: 10-15 digits, optional +).
 */
function validate_phone(string $phone): bool
{
    return (bool) preg_match('/^\+?[0-9]{10,15}$/', trim($phone));
}

/**
 * Validate password strength.
 * Min 8 chars, must have uppercase, lowercase, digit, special char.
 */
function validate_password_strength(string $password): bool
{
    if (strlen($password) < 8) return false;
    if (!preg_match('/[A-Z]/', $password)) return false;
    if (!preg_match('/[a-z]/', $password)) return false;
    if (!preg_match('/[0-9]/', $password)) return false;
    if (!preg_match('/[\W_]/', $password)) return false;
    return true;
}

/**
 * Validate a date in Y-m-d format.
 */
function validate_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// =============================================================================
// PASSWORD HELPERS
// =============================================================================

/**
 * Hash a plaintext password using bcrypt.
 */
function hash_password(string $plain): string
{
    return password_hash($plain, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
}

/**
 * Verify a plaintext password against a stored hash.
 */
function verify_password(string $plain, string $hash): bool
{
    return password_verify($plain, $hash);
}

// =============================================================================
// REDIRECT & RESPONSE
// =============================================================================

/**
 * Redirect to a URL and exit.
 */
function redirect(string $url): never
{
    header("Location: $url");
    exit;
}

/**
 * Return a standardized JSON response and exit.
 */
function json_response(bool $success, string $message, array $data = [], int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status'  => $success ? 'success' : 'error',
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =============================================================================
// MEDIPASS ID GENERATOR
// =============================================================================

/**
 * Generate a unique MediPass ID in format MED-XX-NNNNNN.
 *
 * @param int $roleId
 * @return string  e.g. 'MED-PT-000123'
 */
function generate_medipass_id(int $roleId): string
{
    $prefix = match($roleId) {
        ROLE_PATIENT        => 'PT',
        ROLE_DOCTOR         => 'DR',
        ROLE_LAB_STAFF      => 'LS',
        ROLE_PHARMACIST     => 'PH',
        ROLE_HOSPITAL_ADMIN => 'HA',
        ROLE_SYSTEM_ADMIN   => 'SA',
        default             => 'XX',
    };

    do {
        $number = str_pad(random_int(1, 999999), 6, '0', STR_PAD_LEFT);
        $id     = "MED-{$prefix}-{$number}";
        $exists = Database::fetchOne('SELECT id FROM users WHERE medipass_id = ?', [$id]);
    } while ($exists);

    return $id;
}

// =============================================================================
// AUDIT LOGGING
// =============================================================================

/**
 * Write an entry to audit_logs.
 * Always call this on sensitive actions (login, record access, etc.)
 *
 * @param string     $action        e.g. 'LOGIN_SUCCESS'
 * @param int|null   $userId
 * @param int|null   $patientId
 * @param string     $resourceType
 * @param int|null   $resourceId
 * @param string     $severity      'info' | 'warning' | 'critical' | 'security'
 */
function audit_log(
    string $action,
    ?int   $userId       = null,
    ?int   $patientId    = null,
    string $resourceType = '',
    ?int   $resourceId   = null,
    string $severity     = 'info',
    array  $metadata     = []
): void {
    try {
        Database::execute(
            'INSERT INTO audit_logs
                (user_id, patient_id, action, resource_type, resource_id,
                 ip_address, user_agent, request_method, endpoint, severity, metadata)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $patientId,
                $action,
                $resourceType,
                $resourceId,
                $_SERVER['REMOTE_ADDR']      ?? '0.0.0.0',
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                $_SERVER['REQUEST_METHOD']   ?? 'GET',
                substr($_SERVER['REQUEST_URI']     ?? '', 0, 300),
                $severity,
                empty($metadata) ? null : json_encode($metadata),
            ]
        );
    } catch (Throwable $e) {
        // Audit logging must never break the main request
        error_log('Audit log failure: ' . $e->getMessage());
    }
}

// =============================================================================
// ACCOUNT LOCKOUT HELPERS
// =============================================================================

/**
 * Increment failed login counter. Lock account after MAX_LOGIN_ATTEMPTS.
 */
function record_failed_login(int $userId): void
{
    Database::execute(
        'UPDATE users
         SET failed_attempts = failed_attempts + 1,
             locked_until = IF(
                 failed_attempts + 1 >= ?,
                 DATE_ADD(NOW(), INTERVAL ? MINUTE),
                 locked_until
             )
         WHERE id = ?',
        [MAX_LOGIN_ATTEMPTS, LOCKOUT_MINUTES, $userId]
    );
}

/**
 * Reset failed login counter on successful login.
 */
function reset_login_attempts(int $userId): void
{
    Database::execute(
        'UPDATE users
         SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW(), last_login_ip = ?
         WHERE id = ?',
        [$_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $userId]
    );
}

/**
 * Check if account is currently locked out.
 */
function is_account_locked(array $user): bool
{
    if (empty($user['locked_until'])) return false;
    return strtotime($user['locked_until']) > time();
}

// =============================================================================
// PAGINATION
// =============================================================================

/**
 * Generate pagination metadata.
 * Time: O(1), Space: O(1)
 */
function paginate(int $total, int $perPage, int $currentPage): array
{
    $totalPages  = (int) ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset      = ($currentPage - 1) * $perPage;

    return [
        'total'        => $total,
        'per_page'     => $perPage,
        'current_page' => $currentPage,
        'total_pages'  => $totalPages,
        'offset'       => $offset,
        'has_prev'     => $currentPage > 1,
        'has_next'     => $currentPage < $totalPages,
    ];
}

// =============================================================================
// DATE / TIME HELPERS
// =============================================================================

/**
 * Format a MySQL timestamp to a readable date.
 */
function format_date(?string $datetime, string $format = 'd M Y'): string
{
    if (empty($datetime) || $datetime === '0000-00-00 00:00:00') return 'N/A';
    return date($format, strtotime($datetime));
}

/**
 * Human-readable time difference (e.g. "2 hours ago").
 */
function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);

    return match(true) {
        $diff < 60     => 'Just now',
        $diff < 3600   => floor($diff / 60) . ' min ago',
        $diff < 86400  => floor($diff / 3600) . ' hr ago',
        $diff < 604800 => floor($diff / 86400) . ' days ago',
        default        => date('d M Y', strtotime($datetime)),
    };
}

/**
 * Calculate age in years from a date of birth string.
 */
function calculate_age(string $dob): int
{
    return (int) (new DateTime($dob))->diff(new DateTime())->y;
}

// =============================================================================
// ACCESS LOG HELPER
// =============================================================================

/**
 * Log a patient record access event.
 */
function log_access(
    int    $userId,
    int    $patientId,
    string $resourceType,
    ?int   $resourceId    = null,
    string $action        = 'view',
    string $accessMethod  = 'portal'
): void {
    try {
        Database::execute(
            'INSERT INTO access_logs
                (user_id, patient_id, resource_type, resource_id,
                 action, access_method, ip_address, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $patientId,
                $resourceType,
                $resourceId,
                $action,
                $accessMethod,
                $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]
        );
    } catch (Throwable $e) {
        error_log('Access log failure: ' . $e->getMessage());
    }
}

// =============================================================================
// NOTIFICATION HELPER
// =============================================================================

/**
 * Create an in-app notification for a user.
 */
function notify(
    int     $userId,
    string  $type,
    string  $title,
    string  $body,
    array   $data         = [],
    ?int    $triggeredBy  = null
): void {
    try {
        Database::execute(
            'INSERT INTO notifications
                (user_id, triggered_by, type, channel, title, body, data)
             VALUES (?, ?, ?, "in_app", ?, ?, ?)',
            [
                $userId,
                $triggeredBy,
                $type,
                $title,
                $body,
                empty($data) ? null : json_encode($data),
            ]
        );
    } catch (Throwable $e) {
        error_log('Notification failure: ' . $e->getMessage());
    }
}

// =============================================================================
// UNREAD NOTIFICATION COUNT (for header badge)
// =============================================================================

function unread_notification_count(int $userId): int
{
    $row = Database::fetchOne(
        'SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0',
        [$userId]
    );
    return (int) ($row['cnt'] ?? 0);
}
