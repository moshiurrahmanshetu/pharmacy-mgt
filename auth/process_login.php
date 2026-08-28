<?php
/**
 * Process Login Request
 * Pharmacy Management System - Phase 1
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Allow only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('auth/login.php');
}

// Sanitize & retrieve inputs
$identifier = trim($_POST['identifier'] ?? '');
$password   = $_POST['password'] ?? '';

// Validate required fields
if (empty($identifier) || empty($password)) {
    set_flash('danger', 'Please provide both your username/email and password.');
    redirect('auth/login.php');
}

try {
    // Look up user by username or email using prepared statement
    $stmt = $pdo->prepare("
        SELECT id, full_name, username, email, password, role, avatar, status 
        FROM users 
        WHERE username = :u_identifier OR email = :e_identifier 
        LIMIT 1
    ");
    $stmt->execute([
        ':u_identifier' => $identifier,
        ':e_identifier' => $identifier
    ]);
    $user = $stmt->fetch();

    // Verify user existence and password hash
    if (!$user || !password_verify($password, $user['password'])) {
        set_flash('danger', 'Invalid username/email or password.');
        redirect('auth/login.php');
    }

    // Check account status
    if ($user['status'] !== 'active') {
        set_flash('warning', 'Your account is inactive. Please contact the administrator.');
        redirect('auth/login.php');
    }

    // Authentication succeeded: regenerate session ID for security
    session_regenerate_id(true);

    // Populate session variables
    $_SESSION['user_id']        = (int)$user['id'];
    $_SESSION['user_full_name'] = $user['full_name'];
    $_SESSION['user_username']  = $user['username'];
    $_SESSION['user_email']     = $user['email'];
    $_SESSION['user_role']      = $user['role'];
    $_SESSION['user_avatar']    = $user['avatar'] ?: 'default_avatar.svg';
    $_SESSION['logged_in_at']   = time();

    // Set welcome flash message and redirect to role-specific dashboard
    set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
    redirect(get_role_dashboard($user['role']));

} catch (Throwable $e) {
    error_log("Login Query Error: " . $e->getMessage());
    set_flash('danger', 'System error: ' . $e->getMessage());
    redirect('auth/login.php');
}
