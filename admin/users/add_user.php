<?php
/**
 * Create New System User Account (Admin Only)
 * Pharmacy Management System - Phase 6
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';

$page_title = 'Add New User';
$current_page = 'add_user';

$fullName = '';
$username = '';
$email    = '';
$phone    = '';
$role     = 'pharmacist';
$status   = 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $role     = trim($_POST['role'] ?? 'pharmacist');
    $password = $_POST['password'] ?? '';
    $status   = trim($_POST['status'] ?? 'active');

    $errors = [];

    // Validations
    if (empty($fullName)) {
        $errors[] = 'Full Name is required.';
    }
    if (empty($username)) {
        $errors[] = 'Username is required.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3-30 characters containing only letters, numbers, and underscores.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (!in_array($role, ['admin', 'pharmacist', 'cashier'], true)) {
        $errors[] = 'Invalid system role selected.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters in length.';
    }

    // Check duplicate username and email
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u LIMIT 1");
            $stmt->execute([':u' => $username]);
            if ($stmt->fetch()) {
                $errors[] = "Username <strong>{$username}</strong> is already in use by another account.";
            }

            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :e LIMIT 1");
            $stmt->execute([':e' => $email]);
            if ($stmt->fetch()) {
                $errors[] = "Email address <strong>{$email}</strong> is already registered.";
            }
        } catch (PDOException $e) {
            error_log("Add User Check Error: " . $e->getMessage());
            $errors[] = 'Database error verifying account uniqueness.';
        }
    }

    // Insert user if valid
    if (empty($errors)) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, username, email, password, role, phone, status, avatar)
                VALUES (:full_name, :username, :email, :password, :role, :phone, :status, 'default_avatar.svg')
            ");
            $stmt->execute([
                ':full_name' => $fullName,
                ':username'  => $username,
                ':email'     => $email,
                ':password'  => $hashedPassword,
                ':role'      => $role,
                ':phone'     => $phone ?: null,
                ':status'    => $status
            ]);

            set_flash('success', "New user account for <strong>{$fullName}</strong> (Role: " . format_role($role) . ") created successfully.");
            redirect('admin/users/users.php');

        } catch (PDOException $e) {
            error_log("Add User Insert Error: " . $e->getMessage());
            set_flash('danger', 'Database error creating user: ' . $e->getMessage());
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
                <div class="p-3 bg-navy text-white rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-person-plus fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold text-navy mb-1">Create User Account</h4>
                    <p class="text-muted small mb-0">Register an Administrator, Pharmacist, or Cashier credential</p>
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
            <div class="card card-saas p-4 p-md-5">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="full_name" class="form-label small fw-semibold text-secondary">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= htmlspecialchars($fullName) ?>" placeholder="e.g. Dr. Sarah Jenkins" required autofocus>
                            <div class="invalid-feedback">Please enter the user's full name.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="username" class="form-label small fw-semibold text-secondary">Username <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white text-muted">@</span>
                                <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="e.g. sjenkins" required pattern="^[a-zA-Z0-9_]{3,30}$">
                            </div>
                            <div class="text-muted smaller mt-1">3-30 letters, numbers, or underscores.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-semibold text-secondary">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="e.g. sarah@pharmacy.com" required>
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label small fw-semibold text-secondary">Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="e.g. +880 1711-123456">
                        </div>

                        <div class="col-md-6">
                            <label for="role" class="form-label small fw-semibold text-secondary">System Access Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="pharmacist" <?= ($role === 'pharmacist') ? 'selected' : '' ?>>Pharmacist (POS, Rx & Inventory)</option>
                                <option value="cashier" <?= ($role === 'cashier') ? 'selected' : '' ?>>Cashier (POS & Billing)</option>
                                <option value="admin" <?= ($role === 'admin') ? 'selected' : '' ?>>Administrator (Full System Access)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="password" class="form-label small fw-semibold text-secondary">Initial Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password" name="password" minlength="8" required placeholder="Minimum 8 characters">
                                <button type="button" class="btn btn-outline-secondary toggle-password-btn" data-target="password" tabindex="-1">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="text-muted smaller mt-1">Minimum 8 characters.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="status" class="form-label small fw-semibold text-secondary">Account Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" <?= ($status === 'active') ? 'selected' : '' ?>>Active (Can Sign In)</option>
                                <option value="inactive" <?= ($status === 'inactive') ? 'selected' : '' ?>>Inactive (Access Blocked)</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-4 mt-4 border-top">
                        <a href="<?= BASE_URL ?>admin/users/users.php" class="btn btn-outline-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary-custom px-4">
                            <i class="bi bi-person-check me-1"></i> Create User Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
