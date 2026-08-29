<?php
/**
 * Edit System User Account & Reset Password (Admin Only)
 * Pharmacy Management System - Phase 6
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';

$page_title = 'Edit User';
$current_page = 'edit_user';

$currentAdminId = (int)$_SESSION['user_id'];
$userId = (int)($_GET['id'] ?? 0);

if ($userId <= 0) {
    set_flash('danger', 'Invalid user account ID specified.');
    redirect('admin/users/users.php');
}

// Fetch user record
try {
    $stmt = $pdo->prepare("SELECT id, full_name, username, email, phone, role, status, avatar, created_at FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        set_flash('danger', 'User account record not found.');
        redirect('admin/users/users.php');
    }
} catch (PDOException $e) {
    error_log("Edit User Fetch Error: " . $e->getMessage());
    set_flash('danger', 'Database error retrieving user details.');
    redirect('admin/users/users.php');
}

$isSelf = ($currentAdminId === $userId);

// Handle Reset Password Action via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $tempPassword = bin2hex(random_bytes(4)); // 8-char random string
    $newHash = password_hash($tempPassword, PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare("UPDATE users SET password = :p WHERE id = :id");
        $stmt->execute([':p' => $newHash, ':id' => $userId]);

        set_flash('warning', "Password for user <strong>{$user['username']}</strong> has been reset. Temporary Password: <code class='fs-6 font-monospace-sm text-navy fw-bold px-2 py-1 bg-white border rounded'>{$tempPassword}</code><br><span class='smaller text-muted'>Please communicate this temporary password securely to the user.</span>");
        redirect('admin/users/edit_user.php?id=' . $userId);

    } catch (PDOException $e) {
        error_log("Password Reset Error: " . $e->getMessage());
        set_flash('danger', 'Failed to reset password: ' . $e->getMessage());
    }
}

// Handle Profile Updates via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!isset($_POST['action']) || $_POST['action'] === 'update_profile')) {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $role     = trim($_POST['role'] ?? $user['role']);
    $status   = trim($_POST['status'] ?? $user['status']);

    $errors = [];

    if (empty($fullName)) {
        $errors[] = 'Full Name is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (!in_array($role, ['admin', 'pharmacist', 'cashier'], true)) {
        $errors[] = 'Invalid role specified.';
    }

    // Safety checks for self-editing
    if ($isSelf) {
        if ($status !== 'active') {
            $errors[] = 'Security Restriction: You cannot deactivate your own account.';
            $status = 'active';
        }
        if ($role !== 'admin') {
            $errors[] = 'Security Restriction: You cannot remove the Administrator role from yourself.';
            $role = 'admin';
        }
    }

    // Check duplicate email (excluding this user)
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :e AND id != :id LIMIT 1");
            $stmt->execute([':e' => $email, ':id' => $userId]);
            if ($stmt->fetch()) {
                $errors[] = "Email address <strong>{$email}</strong> is already used by another user.";
            }
        } catch (PDOException $e) {
            error_log("Email Check Error: " . $e->getMessage());
            $errors[] = 'Database error verifying email uniqueness.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET full_name = :fname, email = :email, phone = :phone, role = :role, status = :status
                WHERE id = :id
            ");
            $stmt->execute([
                ':fname'  => $fullName,
                ':email'  => $email,
                ':phone'  => $phone ?: null,
                ':role'   => $role,
                ':status' => $status,
                ':id'     => $userId
            ]);

            // If admin updated their own details, update session variables
            if ($isSelf) {
                $_SESSION['user_full_name'] = $fullName;
                $_SESSION['user_email']     = $email;
            }

            set_flash('success', "User account for <strong>{$fullName}</strong> updated successfully.");
            redirect('admin/users/users.php');

        } catch (PDOException $e) {
            error_log("User Update Error: " . $e->getMessage());
            set_flash('danger', 'Database error updating user details: ' . $e->getMessage());
        }
    } else {
        set_flash('danger', implode('<br>', $errors));
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="card card-saas p-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <img src="<?= get_avatar_url($user['avatar']) ?>" alt="Avatar" class="avatar-img me-3" style="width: 52px; height: 52px;">
                <div>
                    <h4 class="fw-bold text-navy mb-1">Edit User: <?= htmlspecialchars($user['full_name']) ?></h4>
                    <p class="text-muted small mb-0">Username: <code class="font-monospace-sm text-navy fw-medium">@<?= htmlspecialchars($user['username']) ?></code> &bull; Registered: <?= date('M d, Y', strtotime($user['created_at'])) ?></p>
                </div>
            </div>
            <div>
                <a href="<?= BASE_URL ?>admin/users/users.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Users
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-saas p-4 p-md-5 mb-4">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="update_profile">
                    
                    <h6 class="fw-bold text-navy border-bottom pb-2 mb-3">
                        <i class="bi bi-person-gear text-teal me-2"></i> Account Details
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="username_ro" class="form-label small fw-semibold text-secondary">Username (System Identity)</label>
                            <input type="text" class="form-control bg-light" id="username_ro" value="@<?= htmlspecialchars($user['username']) ?>" disabled readonly>
                            <div class="text-muted smaller mt-1">Usernames are immutable for audit traceability.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="full_name" class="form-label small fw-semibold text-secondary">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                            <div class="invalid-feedback">Please provide a full name.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-semibold text-secondary">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label small fw-semibold text-secondary">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>

                        <div class="col-md-6">
                            <label for="role" class="form-label small fw-semibold text-secondary">System Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" <?= $isSelf ? 'disabled' : '' ?> required>
                                <option value="pharmacist" <?= ($user['role'] === 'pharmacist') ? 'selected' : '' ?>>Pharmacist</option>
                                <option value="cashier" <?= ($user['role'] === 'cashier') ? 'selected' : '' ?>>Cashier</option>
                                <option value="admin" <?= ($user['role'] === 'admin') ? 'selected' : '' ?>>Administrator</option>
                            </select>
                            <?php if ($isSelf): ?>
                                <input type="hidden" name="role" value="admin">
                                <div class="text-muted smaller mt-1">You cannot modify your own administrative role.</div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <label for="status" class="form-label small fw-semibold text-secondary">Account Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" <?= $isSelf ? 'disabled' : '' ?> required>
                                <option value="active" <?= ($user['status'] === 'active') ? 'selected' : '' ?>>Active (Can Sign In)</option>
                                <option value="inactive" <?= ($user['status'] === 'inactive') ? 'selected' : '' ?>>Inactive (Access Blocked)</option>
                            </select>
                            <?php if ($isSelf): ?>
                                <input type="hidden" name="status" value="active">
                                <div class="text-muted smaller mt-1"><i class="bi bi-shield-lock text-teal me-1"></i> You cannot deactivate your own account.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top">
                        <a href="<?= BASE_URL ?>admin/users/users.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary-custom px-4">
                            <i class="bi bi-check2-circle me-1"></i> Save User Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- Admin Reset Password Section -->
            <div class="card card-saas p-4 border-warning">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                    <div>
                        <h6 class="fw-bold text-navy mb-1"><i class="bi bi-key text-warning me-2"></i> Reset User Password</h6>
                        <p class="text-muted small mb-0">Generate a new random temporary password for this account</p>
                    </div>
                    <form method="POST" action="" onsubmit="return confirm('Generate a temporary password for user <?= htmlspecialchars(addslashes($user['full_name'])) ?>?');">
                        <input type="hidden" name="action" value="reset_password">
                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark">
                            <i class="bi bi-arrow-repeat me-1"></i> Reset Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
