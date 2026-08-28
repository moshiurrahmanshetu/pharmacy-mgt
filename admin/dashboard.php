<?php
/**
 * Administrator Dashboard (Phase 1 Shell)
 * Pharmacy Management System
 */

// Enforce role restriction for Administrator only
$allowed_roles = ['admin'];
require_once __DIR__ . '/../includes/auth_check.php';

$page_title = 'Admin Dashboard';
$current_page = 'dashboard';

require_once __DIR__ . '/../includes/header.php';
$currentUser = current_user();
?>

<div class="container-fluid px-0">
    <!-- Welcome Header Card -->
    <div class="card card-saas p-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <div class="p-3 bg-navy text-white rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-shield-lock fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold text-navy mb-1">Welcome, <?= htmlspecialchars($currentUser['full_name']) ?>!</h4>
                    <p class="text-muted small mb-0">Role: <span class="badge role-badge role-badge-admin"><?= format_role($currentUser['role']) ?></span> &bull; Logged in via secure session</p>
                </div>
            </div>
            <div>
                <span class="badge bg-light text-secondary border px-3 py-2">
                    <i class="bi bi-clock me-1"></i> <?= date('l, F j, Y') ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Phase 1 System Status Info -->
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card card-saas p-4 h-100">
                <h6 class="fw-bold text-navy mb-3">
                    <i class="bi bi-info-circle text-teal me-2"></i> Phase 1 Foundation Active
                </h6>
                <p class="text-muted small mb-3">
                    Phase 1 Authentication, Role-Based Access Control (RBAC), and Dashboard Shell are fully operational. Subsequent modules (Medicine Inventory, Point of Sale, Purchases, and Reports) will be integrated in future phases.
                </p>
                <div class="table-responsive">
                    <table class="table table-sm table-borderless small mb-0 text-muted">
                        <tbody>
                            <tr>
                                <td class="fw-semibold text-secondary py-1" style="width: 140px;">Database Status:</td>
                                <td class="text-success fw-medium py-1"><i class="bi bi-check-circle-fill me-1"></i> Connected (PDO Prepared)</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-secondary py-1">Session Security:</td>
                                <td class="text-success fw-medium py-1"><i class="bi bi-shield-check me-1"></i> Active (HttpOnly / RBAC)</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-secondary py-1">Access Level:</td>
                                <td class="py-1"><span class="badge bg-navy">Full Administrator</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card card-saas p-4 h-100">
                <h6 class="fw-bold text-navy mb-3">
                    <i class="bi bi-person-badge text-teal me-2"></i> Current Account Profile
                </h6>
                <div class="d-flex align-items-center mb-3">
                    <img src="<?= get_avatar_url($currentUser['avatar']) ?>" alt="Avatar" class="avatar-img me-3" style="width: 48px; height: 48px;">
                    <div>
                        <div class="fw-semibold text-navy"><?= htmlspecialchars($currentUser['full_name']) ?></div>
                        <div class="text-muted small">@<?= htmlspecialchars($currentUser['username']) ?> &bull; <?= htmlspecialchars($currentUser['email']) ?></div>
                    </div>
                </div>
                <div class="pt-2 border-top">
                    <a href="<?= BASE_URL ?>auth/logout.php" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-box-arrow-left me-1"></i> Sign Out
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
