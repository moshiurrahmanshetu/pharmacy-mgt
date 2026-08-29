<?php
/**
 * Personal User Profile Management (Shared Across All Roles)
 * Pharmacy Management System - Phase 6
 */

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

$page_title = 'My Profile';
$current_page = 'profile';

$userId = (int)$_SESSION['user_id'];

// Fetch latest user details from DB
try {
    $stmt = $pdo->prepare("SELECT id, full_name, username, email, phone, role, status, avatar, created_at FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        set_flash('danger', 'Profile record not found.');
        redirect('auth/login.php');
    }
} catch (PDOException $e) {
    error_log("Profile Fetch Error: " . $e->getMessage());
    set_flash('danger', 'Database error retrieving profile details.');
}

// Process Profile Update on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');

    $errors = [];

    if (empty($fullName)) {
        $errors[] = 'Full Name is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    // Check duplicate email
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :e AND id != :id LIMIT 1");
            $stmt->execute([':e' => $email, ':id' => $userId]);
            if ($stmt->fetch()) {
                $errors[] = "Email address <strong>{$email}</strong> is already registered by another user.";
            }
        } catch (PDOException $e) {
            error_log("Profile Email Check Error: " . $e->getMessage());
            $errors[] = 'Database error verifying email uniqueness.';
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET full_name = :fname, email = :email, phone = :phone
                WHERE id = :id
            ");
            $stmt->execute([
                ':fname' => $fullName,
                ':email' => $email,
                ':phone' => $phone ?: null,
                ':id'    => $userId
            ]);

            // Update session values immediately
            $_SESSION['user_full_name'] = $fullName;
            $_SESSION['user_email']     = $email;

            set_flash('success', 'Your profile details have been updated successfully.');
            redirect('profile/profile.php');

        } catch (PDOException $e) {
            error_log("Profile Update Error: " . $e->getMessage());
            set_flash('danger', 'Database error updating profile: ' . $e->getMessage());
        }
    } else {
        set_flash('danger', implode('<br>', $errors));
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="card card-saas p-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <img src="<?= get_avatar_url($user['avatar']) ?>" alt="Avatar" class="avatar-img me-3" style="width: 56px; height: 56px;">
                <div>
                    <h4 class="fw-bold text-navy mb-1"><?= htmlspecialchars($user['full_name']) ?></h4>
                    <p class="text-muted small mb-0">Role: <span class="badge role-badge role-badge-<?= $user['role'] ?>"><?= format_role($user['role']) ?></span> &bull; Account Member since <?= date('F j, Y', strtotime($user['created_at'])) ?></p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= BASE_URL ?>profile/change_avatar.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-camera me-1"></i> Change Avatar
                </a>
                <a href="<?= BASE_URL ?>profile/change_password.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-shield-lock me-1"></i> Change Password
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-saas p-4 p-md-5">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <h6 class="fw-bold text-navy border-bottom pb-2 mb-3">
                        <i class="bi bi-person-lines-fill text-teal me-2"></i> Personal Information
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="username" class="form-label small fw-semibold text-secondary">Username (Fixed Identity)</label>
                            <input type="text" class="form-control bg-light" id="username" value="@<?= htmlspecialchars($user['username']) ?>" disabled readonly>
                            <div class="text-muted smaller mt-1">Managed by system administrator.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="role" class="form-label small fw-semibold text-secondary">Assigned Role</label>
                            <input type="text" class="form-control bg-light" id="role" value="<?= format_role($user['role']) ?>" disabled readonly>
                            <div class="text-muted smaller mt-1">Permissions set according to your role.</div>
                        </div>

                        <div class="col-12">
                            <label for="full_name" class="form-label small fw-semibold text-secondary">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                            <div class="invalid-feedback">Please enter your full name.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-semibold text-secondary">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label small fw-semibold text-secondary">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="e.g. +880 1711-000000">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top">
                        <button type="submit" class="btn btn-primary-custom px-4">
                            <i class="bi bi-check2-circle me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
