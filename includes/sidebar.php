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

        <?php if ($role === 'admin'): ?>
        <li class="sidebar-heading">Inventory & Medicines</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/medicine/medicines.php" class="sidebar-link <?= ($currentPage === 'medicines') ? 'active' : '' ?>">
                <i class="bi bi-capsule"></i>
                <span>All Medicines</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/medicine/add_medicine.php" class="sidebar-link <?= ($currentPage === 'add_medicine') ? 'active' : '' ?>">
                <i class="bi bi-plus-circle"></i>
                <span>Add Medicine</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/medicine/categories.php" class="sidebar-link <?= ($currentPage === 'categories') ? 'active' : '' ?>">
                <i class="bi bi-tags"></i>
                <span>Categories</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/medicine/batches.php" class="sidebar-link <?= ($currentPage === 'batches') ? 'active' : '' ?>">
                <i class="bi bi-calendar2-week"></i>
                <span>Batches & Expiry</span>
            </a>
        </li>

        <li class="sidebar-heading">Procurement & Suppliers</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/supplier/suppliers.php" class="sidebar-link <?= ($currentPage === 'suppliers') ? 'active' : '' ?>">
                <i class="bi bi-truck"></i>
                <span>Suppliers</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/purchase/purchases.php" class="sidebar-link <?= ($currentPage === 'purchases') ? 'active' : '' ?>">
                <i class="bi bi-receipt"></i>
                <span>All Purchases</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/purchase/add_purchase.php" class="sidebar-link <?= ($currentPage === 'add_purchase') ? 'active' : '' ?>">
                <i class="bi bi-cart-plus"></i>
                <span>New Purchase</span>
            </a>
        </li>

        <li class="sidebar-heading">Sales & Billing</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/sales/sales.php" class="sidebar-link <?= ($currentPage === 'sales') ? 'active' : '' ?>">
                <i class="bi bi-receipt-cutoff"></i>
                <span>All Sales Invoices</span>
            </a>
        </li>

        <li class="sidebar-heading">Patients & Clinical</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/customer/customers.php" class="sidebar-link <?= ($currentPage === 'customers') ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Customers</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/prescription/prescriptions.php" class="sidebar-link <?= ($currentPage === 'prescriptions') ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-medical"></i>
                <span>Prescriptions</span>
            </a>
        </li>

        <li class="sidebar-heading">Reports & Analytics</li>

        <li class="sidebar-item">
            <?php 
            $isReportsActive = in_array($currentPage, ['sales_report', 'purchase_report', 'inventory_report', 'profit_report']);
            ?>
            <a class="sidebar-link d-flex justify-content-between align-items-center <?= $isReportsActive ? 'active' : '' ?>" data-bs-toggle="collapse" href="#reportsMenu" role="button" aria-expanded="<?= $isReportsActive ? 'true' : 'false' ?>" aria-controls="reportsMenu">
                <div class="d-flex align-items-center">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>Reports</span>
                </div>
                <i class="bi bi-chevron-down submenu-chevron" style="font-size: 0.72rem; min-width: auto;"></i>
            </a>
            <div class="collapse <?= $isReportsActive ? 'show' : '' ?>" id="reportsMenu">
                <ul class="list-unstyled ps-3 pt-1 mb-1">
                    <li>
                        <a href="<?= BASE_URL ?>admin/reports/sales_report.php" class="sidebar-link py-1 px-2 mb-1 <?= ($currentPage === 'sales_report') ? 'active' : '' ?>" style="font-size: 0.84rem;">
                            <i class="bi bi-receipt me-1" style="font-size: 0.9rem; min-width: 20px;"></i>
                            <span>Sales Report</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>admin/reports/purchase_report.php" class="sidebar-link py-1 px-2 mb-1 <?= ($currentPage === 'purchase_report') ? 'active' : '' ?>" style="font-size: 0.84rem;">
                            <i class="bi bi-truck me-1" style="font-size: 0.9rem; min-width: 20px;"></i>
                            <span>Purchase Report</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>admin/reports/inventory_report.php" class="sidebar-link py-1 px-2 mb-1 <?= ($currentPage === 'inventory_report') ? 'active' : '' ?>" style="font-size: 0.84rem;">
                            <i class="bi bi-boxes me-1" style="font-size: 0.9rem; min-width: 20px;"></i>
                            <span>Inventory Report</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= BASE_URL ?>admin/reports/profit_report.php" class="sidebar-link py-1 px-2 mb-1 <?= ($currentPage === 'profit_report') ? 'active' : '' ?>" style="font-size: 0.84rem;">
                            <i class="bi bi-graph-up-arrow me-1" style="font-size: 0.9rem; min-width: 20px;"></i>
                            <span>Profit Report</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>

        <li class="sidebar-heading">Administration</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/users/users.php" class="sidebar-link <?= in_array($currentPage, ['users', 'add_user', 'edit_user']) ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i>
                <span>User Management</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>admin/settings/settings.php" class="sidebar-link <?= ($currentPage === 'settings') ? 'active' : '' ?>">
                <i class="bi bi-gear-fill"></i>
                <span>System Settings</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($role === 'pharmacist'): ?>
        <li class="sidebar-heading">Point of Sale</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>pharmacist/pos/pos.php" class="sidebar-link <?= ($currentPage === 'pos') ? 'active' : '' ?>">
                <i class="bi bi-calculator"></i>
                <span>POS (Sell Medicine)</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>pharmacist/pos/sales_history.php" class="sidebar-link <?= ($currentPage === 'sales_history') ? 'active' : '' ?>">
                <i class="bi bi-clock-history"></i>
                <span>My Sales History</span>
            </a>
        </li>

        <li class="sidebar-heading">Patients & Clinical</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>pharmacist/customer/customers.php" class="sidebar-link <?= ($currentPage === 'customers') ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Customers</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>pharmacist/prescription/prescriptions.php" class="sidebar-link <?= ($currentPage === 'prescriptions') ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-medical"></i>
                <span>Prescriptions</span>
            </a>
        </li>

        <li class="sidebar-heading">Pharmacy Inventory</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>pharmacist/medicine/medicines.php" class="sidebar-link <?= ($currentPage === 'medicines') ? 'active' : '' ?>">
                <i class="bi bi-capsule"></i>
                <span>View Medicines</span>
            </a>
        </li>

        <li class="sidebar-heading">Procurement</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>pharmacist/purchase/purchases.php" class="sidebar-link <?= ($currentPage === 'purchases') ? 'active' : '' ?>">
                <i class="bi bi-receipt"></i>
                <span>Purchases</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if ($role === 'cashier'): ?>
        <li class="sidebar-heading">Point of Sale</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>cashier/pos/pos.php" class="sidebar-link <?= ($currentPage === 'pos') ? 'active' : '' ?>">
                <i class="bi bi-calculator"></i>
                <span>POS (Sell Medicine)</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>cashier/pos/sales_history.php" class="sidebar-link <?= ($currentPage === 'sales_history') ? 'active' : '' ?>">
                <i class="bi bi-clock-history"></i>
                <span>My Sales History</span>
            </a>
        </li>

        <li class="sidebar-heading">Customer Registry</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>cashier/customer/customers.php" class="sidebar-link <?= ($currentPage === 'customers') ? 'active' : '' ?>">
                <i class="bi bi-people"></i>
                <span>Customers</span>
            </a>
        </li>
        <?php endif; ?>

        <li class="sidebar-heading">Account</li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>profile/profile.php" class="sidebar-link <?= ($currentPage === 'profile') ? 'active' : '' ?>">
                <i class="bi bi-person-gear"></i>
                <span>My Profile</span>
            </a>
        </li>

        <li class="sidebar-item">
            <a href="<?= BASE_URL ?>profile/change_password.php" class="sidebar-link <?= ($currentPage === 'change_password') ? 'active' : '' ?>">
                <i class="bi bi-shield-lock"></i>
                <span>Change Password</span>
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
