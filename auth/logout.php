<?php
/**
 * User Logout Handler
 * Pharmacy Management System - Phase 1
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

// Unset all session variables
$_SESSION = [];

// Delete the session cookie if present
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session data on server
session_destroy();

// Start fresh session to pass the logout flash notification
session_start();
set_flash('success', 'You have been logged out successfully.');

redirect('auth/login.php');
