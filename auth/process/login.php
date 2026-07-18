<?php
/**
 * MediPass Ghana — Login Processor
 */
require_once __DIR__ . '/../../includes/functions.php';

session_boot();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

verify_csrf();

$email    = sanitize_email($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || empty($password)) {
    redirect(BASE_URL . '/auth/login.php?error=invalid');
}

try {
    $user = Database::fetchOne(
        'SELECT id, first_name, last_name, email, password_hash, role_id, facility_id, medipass_id, locked_until, failed_attempts 
         FROM users WHERE email = ?',
        [$email]
    );

    if (!$user) {
        // Log failed attempt but don't reveal existence
        audit_log('LOGIN_FAILED', null, null, 'user', null, 'warning', ['email' => $email, 'reason' => 'user_not_found']);
        redirect(BASE_URL . '/auth/login.php?error=invalid');
    }

    if (is_account_locked($user)) {
        audit_log('LOGIN_LOCKED', $user['id'], null, 'user', $user['id'], 'warning', ['email' => $email]);
        redirect(BASE_URL . '/auth/login.php?error=locked');
    }

    if (!verify_password($password, $user['password_hash'])) {
        record_failed_login($user['id']);
        audit_log('LOGIN_FAILED', $user['id'], null, 'user', $user['id'], 'warning', ['email' => $email, 'reason' => 'invalid_password']);
        redirect(BASE_URL . '/auth/login.php?error=invalid');
    }

    // Success
    reset_login_attempts($user['id']);
    
    // Regenerate session ID to prevent fixation
    session_regenerate_id(true);

    $_SESSION['user_id']     = $user['id'];
    $_SESSION['user_name']   = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['email']       = $user['email'];
    $_SESSION['role_id']     = $user['role_id'];
    $_SESSION['role_name']   = ROLE_NAMES[$user['role_id']] ?? 'Unknown';
    $_SESSION['facility_id'] = $user['facility_id'];
    $_SESSION['medipass_id'] = $user['medipass_id'];

    audit_log('LOGIN_SUCCESS', $user['id'], null, 'user', $user['id']);

    $redirect = ROLE_DASHBOARDS[$user['role_id']] ?? BASE_URL . '/index.php';
    redirect($redirect);

} catch (Exception $e) {
    error_log('Login error: ' . $e->getMessage());
    redirect(BASE_URL . '/auth/login.php?error=system');
}
