<?php
/**
 * Global Header Component (Topbar, Head, and Shell Opener)
 * Pharmacy Management System - Phase 1
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/functions.php';

$user = current_user() ?? [
    'full_name' => 'User',
    'username'  => '',
    'email'     => '',
    'role'      => 'cashier',
    'avatar'    => 'default_avatar.svg'
];

$pageTitle = isset($page_title) ? $page_title . ' - ' . APP_NAME : APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body class="app-body">

<div class="app-wrapper">
    <!-- Collapsible Sidebar -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Mobile Sidebar Backdrop Overlay -->
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Main Content Area -->
    <div class="main-wrapper">
        <!-- Topbar Component -->
        <header class="topbar">
            <div class="d-flex align-items-center">
                <button type="button" class="topbar-toggle-btn me-3" id="sidebarToggleBtn" aria-label="Toggle Sidebar" title="Toggle Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-sm-block">
                    <span class="text-muted small fw-medium"><?= APP_NAME ?> &bull;</span>
                    <span class="text-navy fw-semibold small"><?= htmlspecialchars($page_title ?? 'Dashboard') ?></span>
                </div>
            </div>

            <!-- User Dropdown & Status -->
            <div class="dropdown">
                <button class="user-profile-btn dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="<?= get_avatar_url($user['avatar']) ?>" alt="<?= htmlspecialchars($user['full_name']) ?>" class="avatar-img">
                    <div class="text-start d-none d-md-block">
                        <div class="small fw-semibold text-navy lh-1"><?= htmlspecialchars($user['full_name']) ?></div>
                        <span class="badge role-badge role-badge-<?= $user['role'] ?> mt-1"><?= format_role($user['role']) ?></span>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-light py-2" aria-labelledby="userDropdown" style="min-width: 220px;">
                    <li class="px-3 py-2 border-bottom mb-1">
                        <div class="small fw-bold text-navy"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div class="text-muted smaller" style="font-size: 0.78rem;"><?= htmlspecialchars($user['email']) ?></div>
                        <div class="mt-1"><span class="badge role-badge role-badge-<?= $user['role'] ?>"><?= format_role($user['role']) ?></span></div>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 small" href="<?= BASE_URL ?>profile/profile.php">
                            <i class="bi bi-person me-2 text-muted"></i> My Profile
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 small" href="<?= BASE_URL ?>profile/change_password.php">
                            <i class="bi bi-key me-2 text-muted"></i> Change Password
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <a class="dropdown-item py-2 small text-danger" href="<?= BASE_URL ?>auth/logout.php">
                            <i class="bi bi-box-arrow-left me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </header>

        <!-- Dynamic Content Body -->
        <main class="content-body">
            <!-- Flash Message Alerts -->
            <?= display_flash() ?>
