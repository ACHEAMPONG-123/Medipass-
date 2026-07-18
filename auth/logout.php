<?php
/**
 * MediPass Ghana — Logout Handler
 */
require_once __DIR__ . '/../includes/functions.php';

session_boot();

if (is_authenticated()) {
    $userId = $_SESSION['user_id'];
    audit_log('LOGOUT_SUCCESS', $userId);
}

logout_user();
redirect(BASE_URL . '/auth/login.php');
