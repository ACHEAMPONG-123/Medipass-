<?php
/**
 * MediPass Ghana — Registration Processor
 * Handles secure user registration across all roles.
 */
require_once __DIR__ . '/../../includes/functions.php';

session_boot();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

verify_csrf();

// Sanitize inputs
$roleId    = sanitize_int($_POST['role_id'] ?? 1);
$firstName = sanitize_string($_POST['first_name'] ?? '');
$lastName  = sanitize_string($_POST['last_name'] ?? '');
$email     = sanitize_email($_POST['email'] ?? '');
$phone     = sanitize_string($_POST['phone'] ?? '');
$password  = $_POST['password'] ?? '';
$confirm   = $_POST['password_confirm'] ?? '';

// Basic validation
if (!$firstName || !$lastName || !$email || !$phone || !$password) {
    flash('error', 'Please fill in all required fields.');
    redirect(BASE_URL . '/auth/register.php');
}

if ($password !== $confirm) {
    flash('error', 'Passwords do not match.');
    redirect(BASE_URL . '/auth/register.php');
}

if (!validate_password_strength($password)) {
    flash('error', 'Password does not meet security requirements.');
    redirect(BASE_URL . '/auth/register.php');
}

if (!array_key_exists($roleId, ROLE_NAMES)) {
    flash('error', 'Invalid role selected.');
    redirect(BASE_URL . '/auth/register.php');
}

try {
    // Check email uniqueness
    $exists = Database::fetchOne('SELECT id FROM users WHERE email = ?', [$email]);
    if ($exists) {
        flash('error', 'An account with this email already exists.');
        redirect(BASE_URL . '/auth/register.php');
    }

    $facilityId = null;
    if (in_array($roleId, [ROLE_DOCTOR, ROLE_LAB_STAFF, ROLE_PHARMACIST, ROLE_HOSPITAL_ADMIN, ROLE_SYSTEM_ADMIN])) {
        $facilityId = sanitize_int($_POST['facility_id'] ?? 0);
        if (!$facilityId) {
            flash('error', 'Staff must be associated with a facility.');
            redirect(BASE_URL . '/auth/register.php');
        }
    }

    Database::beginTransaction();

    $medipassId = generate_medipass_id($roleId);
    $hash       = hash_password($password);

    Database::execute(
        'INSERT INTO users (medipass_id, role_id, facility_id, first_name, last_name, email, phone, password_hash)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$medipassId, $roleId, $facilityId, $firstName, $lastName, $email, $phone, $hash]
    );

    $userId = Database::lastInsertId();

    // Role-specific inserts
    if ($roleId === ROLE_PATIENT) {
        $dob    = sanitize_string($_POST['date_of_birth'] ?? '');
        $gender = sanitize_string($_POST['gender'] ?? '');
        
        if (!validate_date($dob)) {
            throw new Exception("Invalid date of birth.");
        }

        Database::execute(
            'INSERT INTO patients (user_id, date_of_birth, gender) VALUES (?, ?, ?)',
            [$userId, $dob, $gender]
        );
    } 
    elseif ($roleId === ROLE_DOCTOR) {
        $license   = sanitize_string($_POST['medical_license_no'] ?? '');
        $specialty = sanitize_string($_POST['specialty'] ?? '');
        
        if (!$license || !$specialty) {
            throw new Exception("License and specialty required for doctors.");
        }

        Database::execute(
            'INSERT INTO doctors (user_id, facility_id, medical_license_no, specialty) VALUES (?, ?, ?, ?)',
            [$userId, $facilityId, $license, $specialty]
        );
    }

    Database::commit();

    audit_log('USER_REGISTERED', $userId, null, 'user', $userId);
    
    // Auto-login
    $_SESSION['user_id']     = $userId;
    $_SESSION['user_name']   = $firstName . ' ' . $lastName;
    $_SESSION['email']       = $email;
    $_SESSION['role_id']     = $roleId;
    $_SESSION['role_name']   = ROLE_NAMES[$roleId];
    $_SESSION['facility_id'] = $facilityId;
    $_SESSION['medipass_id'] = $medipassId;

    flash('success', 'Account created successfully! Welcome to MediPass Ghana.');
    redirect(ROLE_DASHBOARDS[$roleId] ?? BASE_URL . '/index.php');

} catch (Exception $e) {
    Database::rollback();
    error_log('Registration error: ' . $e->getMessage());
    flash('error', 'Registration failed: ' . $e->getMessage());
    redirect(BASE_URL . '/auth/register.php');
}
