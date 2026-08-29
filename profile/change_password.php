<?php
/**
 * Change Account Password (Shared Across All Roles)
 * Pharmacy Management System - Phase 6
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

$page_title = 'Change Password';
$current_page = 'change_password';

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword     = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $errors = [];

    if (empty($currentPassword)) {
        $errors[] = 'Current Password is required.';
    }
    if (empty($newPassword)) {
        $errors[] = 'New Password is required.';
    } elseif (strlen($newPassword) < 8) {
        $errors[] = 'New password must be at least 8 characters in length.';
    }
    if ($newPassword !== $confirmPassword) {
        $errors[] = 'New password and confirmation do not match.';
    }

    if (empty($errors)) {
        try {
            // Retrieve current password hash from DB
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user || !password_verify($currentPassword, $user['password'])) {
                $errors[] = 'Verification Failed: Current password is incorrect.';
            } else {
                // Update password with new BCRYPT hash
                $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
                $updateStmt = $pdo->prepare("UPDATE users SET password = :p WHERE id = :id");
                $updateStmt->execute([':p' => $newHash, ':id' => $userId]);

                set_flash('success', 'Your password has been changed successfully. Please keep your new credentials secure.');
                redirect('profile/profile.php');
            }
        } catch (PDOException $e) {
            error_log("Change Password Error: " . $e->getMessage());
            $errors[] = 'Database error changing password: ' . $e->getMessage();
        }
    }

    if (!empty($errors)) {
        set_flash('danger', implode('<br>', $errors));
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="card card-saas p-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <div class="p-3 bg-navy text-white rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-shield-lock fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold text-navy mb-1">Security & Password</h4>
                    <p class="text-muted small mb-0">Update your sign-in password with strict credential verification</p>
                </div>
            </div>
            <div>
                <a href="<?= BASE_URL ?>profile/profile.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Profile
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card card-saas p-4 p-md-5">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="current_password" class="form-label small fw-semibold text-secondary">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-white text-muted"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="current_password" name="current_password" placeholder="Enter current password" required autofocus>
                            <button type="button" class="btn btn-outline-secondary toggle-password-btn" data-target="current_password" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="invalid-feedback">Please enter your current password.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="new_password" class="form-label small fw-semibold text-secondary">New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-white text-muted"><i class="bi bi-key"></i></span>
                            <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" placeholder="Minimum 8 characters" required>
                            <button type="button" class="btn btn-outline-secondary toggle-password-btn" data-target="new_password" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="invalid-feedback">Password must be at least 8 characters.</div>
                        </div>
                        <div class="text-muted smaller mt-1">Must be at least 8 characters in length.</div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label small fw-semibold text-secondary">Confirm New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-white text-muted"><i class="bi bi-check2-circle"></i></span>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" placeholder="Re-enter new password" required>
                            <button type="button" class="btn btn-outline-secondary toggle-password-btn" data-target="confirm_password" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="invalid-feedback">Please re-enter your new password.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>profile/profile.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary-custom px-4">
                            <i class="bi bi-check2-circle me-1"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
