<?php
/**
 * Authentication and Role-Based Route Guard
 * Pharmacy Management System - Phase 1
 *
 * Usage in protected page:
 *   $allowed_roles = ['admin']; // or $allowed_roles = ['admin', 'pharmacist'];
 *   require_once __DIR__ . '/../includes/auth_check.php';
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/functions.php';

// Check if user is logged in
if (!is_logged_in()) {
    set_flash('danger', 'Please sign in to access this page.');
    redirect('auth/login.php');
}

// Check role restrictions if specified by the page
if (isset($allowed_roles)) {
    $roles = is_array($allowed_roles) ? $allowed_roles : [$allowed_roles];
    $currentRole = $_SESSION['user_role'] ?? '';

    if (!in_array($currentRole, $roles, true)) {
        set_flash('danger', 'Access Denied: You do not have permission to access that section.');
        $designatedDashboard = get_role_dashboard($currentRole);
        redirect($designatedDashboard);
    }
}
