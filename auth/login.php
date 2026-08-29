<?php
/**
 * User Login View
 * Pharmacy Management System - Phase 1
 */

if (!file_exists(__DIR__ . '/../config/installed.lock')) {
    header("Location: ../install/index.php");
    exit();
}

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

// If user is already authenticated, redirect to their role dashboard
if (is_logged_in()) {
    $currentRole = $_SESSION['user_role'] ?? 'cashier';
    redirect(get_role_dashboard($currentRole));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - <?= APP_NAME ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body class="bg-light">

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="text-center mb-4">
            <img src="<?= BASE_URL ?>assets/images/logo.svg" alt="<?= APP_NAME ?>" class="auth-brand-logo mb-2">
            <h4 class="fw-bold text-navy mb-1"><?= APP_NAME ?></h4>
            <p class="text-muted small mb-0"><?= APP_TAGLINE ?></p>
        </div>

        <!-- Flash Messages Display -->
        <?= display_flash() ?>

        <form action="<?= BASE_URL ?>auth/process_login.php" method="POST" class="needs-validation" novalidate>
            <div class="mb-3">
                <label for="identifier" class="form-label small fw-semibold text-secondary">Username or Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted border-end-0">
                        <i class="bi bi-person"></i>
                    </span>
                    <input 
                        type="text" 
                        class="form-control border-start-0 ps-0" 
                        id="identifier" 
                        name="identifier" 
                        placeholder="e.g. admin or admin@pharmacy.com" 
                        required 
                        autofocus
                    >
                    <div class="invalid-feedback">Please enter your username or email address.</div>
                </div>
            </div>

            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="password" class="form-label small fw-semibold text-secondary mb-0">Password</label>
                </div>
                <div class="input-group">
                    <span class="input-group-text bg-white text-muted border-end-0">
                        <i class="bi bi-lock"></i>
                    </span>
                    <input 
                        type="password" 
                        class="form-control border-start-0 border-end-0 ps-0" 
                        id="password" 
                        name="password" 
                        placeholder="Enter your password" 
                        required
                    >
                    <button 
                        type="button" 
                        class="btn btn-outline-secondary border-start-0 toggle-password-btn" 
                        data-target="password" 
                        tabindex="-1"
                        title="Toggle password visibility"
                    >
                        <i class="bi bi-eye"></i>
                    </button>
                    <div class="invalid-feedback">Please enter your password.</div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary-custom w-100 py-2">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Dashboard
            </button>
        </form>

        <div class="mt-4 pt-3 border-top text-center text-muted small">
            <div>Default Admin Credentials:</div>
            <code class="font-monospace-sm text-navy fw-medium">admin</code> / <code class="font-monospace-sm text-navy fw-medium">Admin@123</code>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JavaScript -->
<script src="<?= BASE_URL ?>assets/js/script.js"></script>
</body>
</html>
