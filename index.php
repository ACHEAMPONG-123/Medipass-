<?php
/**
 * Root Entry Point
 * Redirects to the appropriate dashboard if logged in,
 * otherwise redirects to the login page.
 */
require_once __DIR__ . '/includes/functions.php';

session_boot();

if (is_authenticated()) {
    $roleId = (int)$_SESSION['role_id'];
    $redirect = ROLE_DASHBOARDS[$roleId] ?? (BASE_URL . '/auth/login.php');
    redirect($redirect);
} else {
    redirect(BASE_URL . '/auth/login.php');
}
