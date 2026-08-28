<?php
/**
 * Role-Aware Sidebar Component
 * Pharmacy Management System - Phase 1
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/functions.php';

$user = current_user() ?? [
    'full_name' => 'Guest User',
    'username'  => 'guest',
    'role'      => 'cashier',
    'avatar'    => 'default_avatar.svg'
];

$role = $user['role'];
$dashboardUrl = get_role_dashboard($role);
$currentPage = $current_page ?? 'dashboard';
?>
<aside class="sidebar" id="appSidebar">
    <!-- Sidebar Header / Brand -->
    <div class="sidebar-header">
        <a href="<?= BASE_URL . $dashboardUrl ?>" class="d-flex align-items-center text-decoration-none">
            <img src="<?= BASE_URL ?>assets/images/logo.svg" alt="<?= APP_NAME ?>" width="32" height="32">
            <span class="sidebar-brand-text"><?= APP_SHORT_NAME ?></span>
        </a>
    </div>

    <!-- Sidebar Navigation Menu -->
    <ul class="sidebar-menu">
        <li class="sidebar-heading">Navigation</li>
        
        <li class="sidebar-item">
            <a href="<?= BASE_URL . $dashboardUrl ?>" class="sidebar-link <?= ($currentPage === 'dashboard') ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="sidebar-heading">Account</li>

        <li class="sidebar-item">
            <a href="#" class="sidebar-link <?= ($currentPage === 'profile') ? 'active' : '' ?>" title="Profile (Coming in next phase)">
                <i class="bi bi-person-gear"></i>
                <span>My Profile</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>auth/logout.php" class="sidebar-link text-danger-emphasis">
                <i class="bi bi-box-arrow-left text-danger"></i>
                <span class="text-danger">Logout</span>
            </a>
        </li>
    </ul>

    <!-- Sidebar Bottom User Status -->
    <div class="sidebar-footer">
        <div class="d-flex align-items-center">
            <img src="<?= get_avatar_url($user['avatar']) ?>" alt="<?= htmlspecialchars($user['full_name']) ?>" class="avatar-img me-2">
            <div class="overflow-hidden">
                <div class="fw-semibold text-white text-truncate small"><?= htmlspecialchars($user['full_name']) ?></div>
                <span class="badge role-badge role-badge-<?= $role ?>"><?= format_role($role) ?></span>
            </div>
        </div>
    </div>
</aside>
