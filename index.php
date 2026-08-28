<?php
/**
 * Application Entry Point Router
 * Pharmacy Management System - Phase 1
 */

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

// Route based on authentication status
if (is_logged_in()) {
    $currentRole = $_SESSION['user_role'] ?? 'cashier';
    redirect(get_role_dashboard($currentRole));
} else {
    redirect('auth/login.php');
}
