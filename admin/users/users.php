<?php
/**
 * User Management Directory (Admin Only)
 * Pharmacy Management System - Phase 6
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';

$page_title = 'User Management';
$current_page = 'users';

$currentAdminId = (int)$_SESSION['user_id'];

// Handle Status Toggle (Activate / Deactivate) via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $targetUserId = (int)($_POST['user_id'] ?? 0);

    if ($targetUserId <= 0) {
        set_flash('danger', 'Invalid user account specified.');
    } elseif ($targetUserId === $currentAdminId) {
        set_flash('danger', 'Security Restriction: You cannot deactivate your own logged-in account.');
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, full_name, status FROM users WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $targetUserId]);
            $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$targetUser) {
                set_flash('danger', 'User account does not exist.');
            } else {
                $newStatus = ($targetUser['status'] === 'active') ? 'inactive' : 'active';
                $updateStmt = $pdo->prepare("UPDATE users SET status = :status WHERE id = :id");
                $updateStmt->execute([':status' => $newStatus, ':id' => $targetUserId]);

                set_flash('success', "Account for <strong>{$targetUser['full_name']}</strong> has been " . ($newStatus === 'active' ? 'activated' : 'deactivated') . ".");
            }
        } catch (PDOException $e) {
            error_log("User Status Toggle Error: " . $e->getMessage());
            set_flash('danger', 'Database error updating user status: ' . $e->getMessage());
        }
    }
    redirect('admin/users/users.php');
}

// Handle Filters & Search
$roleFilter = trim($_GET['role'] ?? '');
$search = trim($_GET['search'] ?? '');

$where = [];
$params = [];

if (!empty($roleFilter) && in_array($roleFilter, ['admin', 'pharmacist', 'cashier'])) {
    $where[] = "role = :role";
    $params[':role'] = $roleFilter;
}

if (!empty($search)) {
    $where[] = "(full_name LIKE :s1 OR username LIKE :s2 OR email LIKE :s3 OR phone LIKE :s4)";
    $searchWild = '%' . $search . '%';
    $params[':s1'] = $searchWild;
    $params[':s2'] = $searchWild;
    $params[':s3'] = $searchWild;
    $params[':s4'] = $searchWild;
}

$whereClause = !empty($where) ? "WHERE " . implode(' AND ', $where) : "";

try {
    $stmt = $pdo->prepare("
        SELECT id, full_name, username, email, role, avatar, phone, status, created_at
        FROM users
        {$whereClause}
        ORDER BY role ASC, full_name ASC
    ");
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("User List Query Error: " . $e->getMessage());
    set_flash('danger', 'Error loading system user accounts.');
    $users = [];
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header & Action Row -->
    <div class="card card-saas p-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <h4 class="fw-bold text-navy mb-1"><i class="bi bi-people-fill text-teal me-2"></i> System User Accounts</h4>
                <p class="text-muted small mb-0">Manage system access roles, staff accounts, and operational privileges</p>
            </div>
            <div>
                <a href="<?= BASE_URL ?>admin/users/add_user.php" class="btn btn-primary-custom">
                    <i class="bi bi-person-plus me-1"></i> Add New User
                </a>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="card card-saas p-3 mb-4">
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Search by name, username, email, phone...">
                </div>
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select form-select-sm">
                    <option value="">-- All System Roles --</option>
                    <option value="admin" <?= ($roleFilter === 'admin') ? 'selected' : '' ?>>Administrators</option>
                    <option value="pharmacist" <?= ($roleFilter === 'pharmacist') ? 'selected' : '' ?>>Pharmacists</option>
                    <option value="cashier" <?= ($roleFilter === 'cashier') ? 'selected' : '' ?>>Cashiers</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary-custom">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($roleFilter)): ?>
                    <a href="<?= BASE_URL ?>admin/users/users.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle me-1"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Users Data Table -->
    <div class="card card-saas">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-person-lines-fill text-teal me-2"></i> All System Users (<?= count($users) ?>)
            </h6>
        </div>
        <div class="card-body p-0">
            <?php if (empty($users)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-person-x fs-1 text-secondary d-block mb-2"></i>
                    No user accounts match the selected filters.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2">User Details</th>
                                <th class="py-2">Username</th>
                                <th class="py-2">Email</th>
                                <th class="py-2">Phone</th>
                                <th class="py-2 text-center">System Role</th>
                                <th class="py-2 text-center">Status</th>
                                <th class="py-2">Registered</th>
                                <th class="pe-3 py-2 text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): 
                                $isSelf = ($currentAdminId === (int)$u['id']);
                            ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-center">
                                            <img src="<?= get_avatar_url($u['avatar']) ?>" alt="Avatar" class="avatar-img me-2" style="width: 34px; height: 34px;">
                                            <div>
                                                <div class="fw-bold text-navy">
                                                    <?= htmlspecialchars($u['full_name']) ?>
                                                    <?php if ($isSelf): ?>
                                                        <span class="badge bg-light text-primary border ms-1" style="font-size: 0.7rem;">You</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <code class="font-monospace-sm text-navy fw-medium">@<?= htmlspecialchars($u['username']) ?></code>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($u['email']) ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($u['phone'] ?: '-') ?></td>
                                    <td class="text-center">
                                        <span class="badge role-badge role-badge-<?= $u['role'] ?>">
                                            <?= format_role($u['role']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($u['status'] === 'active'): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                    <td class="pe-3 text-end">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="<?= BASE_URL ?>admin/users/edit_user.php?id=<?= $u['id'] ?>" class="btn btn-outline-secondary" title="Edit Profile & Role">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <?php if (!$isSelf): ?>
                                                <form method="POST" action="" class="d-inline" onsubmit="return confirm('Are you sure you want to <?= ($u['status'] === 'active') ? 'deactivate' : 'activate' ?> user <?= htmlspecialchars(addslashes($u['full_name'])) ?>?');">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                    <?php if ($u['status'] === 'active'): ?>
                                                        <button type="submit" class="btn btn-outline-warning text-dark" title="Deactivate Account">
                                                            <i class="bi bi-slash-circle"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="submit" class="btn btn-outline-success" title="Activate Account">
                                                            <i class="bi bi-check-circle"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </form>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-outline-secondary disabled" title="You cannot deactivate your own account" disabled>
                                                    <i class="bi bi-lock"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
