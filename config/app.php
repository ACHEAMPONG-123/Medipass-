<?php
/**
 * MediPass Ghana — Application Configuration
 * 
 * IMPORTANT: In production, move DB credentials to a .env file
 * and never commit this file to version control.
 */

// ─── Environment ──────────────────────────────────────────────────────────────
define('APP_ENV',        'development');  // 'development' | 'production'
define('APP_DEBUG',      APP_ENV === 'development');

// ─── Application ──────────────────────────────────────────────────────────────
define('APP_NAME',       'MediPass Ghana');
define('APP_VERSION',    '1.0.0');
define('APP_TAGLINE',    'Digital Health Passport System');

// Adjust BASE_URL to match your local setup (e.g. http://localhost/group-3)
define('BASE_URL',       'http://localhost/group 3');
define('ROOT_PATH',      dirname(__DIR__));
define('VIEWS_PATH',     ROOT_PATH . '/views');
define('UPLOADS_PATH',   ROOT_PATH . '/storage/uploads');
define('LOGS_PATH',      ROOT_PATH . '/storage/logs');

// ─── Database ─────────────────────────────────────────────────────────────────
define('DB_HOST',        'localhost');
define('DB_PORT',        '3306');
define('DB_NAME',        'medipass_ghana');
define('DB_USER',        'root');
define('DB_PASS',        '');
define('DB_CHARSET',     'utf8mb4');

// ─── Session ──────────────────────────────────────────────────────────────────
define('SESSION_NAME',       'medipass_sess');
define('SESSION_LIFETIME',   7200);   // 2 hours in seconds
define('SESSION_SECURE',     false);  // Set true when running HTTPS in production
define('SESSION_HTTP_ONLY',  true);
define('SESSION_SAME_SITE',  'Strict');

// ─── Security ─────────────────────────────────────────────────────────────────
define('BCRYPT_COST',        12);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_MINUTES',    15);
define('TOKEN_EXPIRY_HOURS', 24);   // QR / password reset token lifetime

// ─── Roles (must match `roles`.id in DB) ──────────────────────────────────────
define('ROLE_PATIENT',       1);
define('ROLE_DOCTOR',        2);
define('ROLE_LAB_STAFF',     3);
define('ROLE_PHARMACIST',    4);
define('ROLE_HOSPITAL_ADMIN',5);
define('ROLE_SYSTEM_ADMIN',  6);

// Role display names
define('ROLE_NAMES', [
    ROLE_PATIENT        => 'Patient',
    ROLE_DOCTOR         => 'Doctor',
    ROLE_LAB_STAFF      => 'Laboratory Staff',
    ROLE_PHARMACIST     => 'Pharmacist',
    ROLE_HOSPITAL_ADMIN => 'Hospital Administrator',
    ROLE_SYSTEM_ADMIN   => 'System Administrator',
]);

// Role → dashboard redirect map
define('ROLE_DASHBOARDS', [
    ROLE_PATIENT        => BASE_URL . '/patient/dashboard.php',
    ROLE_DOCTOR         => BASE_URL . '/doctor/dashboard.php',
    ROLE_LAB_STAFF      => BASE_URL . '/lab/dashboard.php',
    ROLE_PHARMACIST     => BASE_URL . '/pharmacy/dashboard.php',
    ROLE_HOSPITAL_ADMIN => BASE_URL . '/admin/dashboard.php',
    ROLE_SYSTEM_ADMIN   => BASE_URL . '/admin/dashboard.php',
]);

// ─── Ghana Regions (for dropdowns) ────────────────────────────────────────────
define('GHANA_REGIONS', [
    1  => 'Greater Accra',
    2  => 'Ashanti',
    3  => 'Western',
    4  => 'Central',
    5  => 'Eastern',
    6  => 'Volta',
    7  => 'Northern',
    8  => 'Upper East',
    9  => 'Upper West',
    10 => 'Brong-Ahafo',
    11 => 'Bono East',
    12 => 'Ahafo',
    13 => 'Western North',
    14 => 'Oti',
    15 => 'Savannah',
    16 => 'North East',
]);

// ─── Blood Types ──────────────────────────────────────────────────────────────
define('BLOOD_TYPES', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'unknown']);

// ─── Error reporting ──────────────────────────────────────────────────────────
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOGS_PATH . '/php_errors.log');
}
