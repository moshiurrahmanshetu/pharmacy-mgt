<?php
/**
 * Application Entry Point Router
 * Pharmacy Management System - Phase 1
 */

// If not yet installed, redirect to browser installer wizard
if (!file_exists(__DIR__ . '/config/installed.lock')) {
    header("Location: install/index.php");
    exit();
}

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

// Route based on authentication status
if (is_logged_in()) {
    $currentRole = $_SESSION['user_role'] ?? 'cashier';
    redirect(get_role_dashboard($currentRole));
} else {
    redirect('auth/login.php');
}
