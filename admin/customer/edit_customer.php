<?php
/**
 * Edit Customer Profile (Admin Only)
 * Pharmacy Management System - Phase 5
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$customerId = (int)($_GET['id'] ?? 0);
if ($customerId <= 0) {
    set_flash('danger', 'Invalid customer profile specified.');
    redirect('admin/customer/customers.php');
}

// Fetch existing customer
try {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $customerId]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        set_flash('danger', 'Customer profile not found.');
        redirect('admin/customer/customers.php');
    }
} catch (PDOException $e) {
    error_log("Error fetching customer: " . $e->getMessage());
    set_flash('danger', 'Database error loading customer.');
    redirect('admin/customer/customers.php');
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $dob      = trim($_POST['date_of_birth'] ?? '') ?: null;
    $gender   = in_array($_POST['gender'] ?? '', ['male', 'female', 'other']) ? $_POST['gender'] : null;
    $notes    = trim($_POST['notes'] ?? '');

    if (empty($fullName) || empty($phone)) {
        set_flash('danger', 'Full name and phone number are required fields.');
        redirect('admin/customer/edit_customer.php?id=' . $customerId);
    }

    try {
        // Unique phone check excluding current customer
        $dupChk = $pdo->prepare("SELECT id FROM customers WHERE phone = :phone AND id != :id LIMIT 1");
        $dupChk->execute([':phone' => $phone, ':id' => $customerId]);
        if ($dupChk->fetch()) {
            set_flash('danger', "A different customer is already registered with phone number \"{$phone}\".");
            redirect('admin/customer/edit_customer.php?id=' . $customerId);
        }

        $updateStmt = $pdo->prepare("
            UPDATE customers SET
                full_name     = :name,
                phone         = :phone,
                email         = :email,
                address       = :address,
                date_of_birth = :dob,
                gender        = :gender,
                notes         = :notes
            WHERE id = :id
        ");
        $updateStmt->execute([
            ':name'    => $fullName,
            ':phone'   => $phone,
            ':email'   => $email ?: null,
            ':address' => $address ?: null,
            ':dob'     => $dob,
            ':gender'  => $gender,
            ':notes'   => $notes ?: null,
            ':id'      => $customerId
        ]);

        set_flash('success', "Customer profile \"{$fullName}\" updated successfully.");
        redirect('admin/customer/view_customer.php?id=' . $customerId);

    } catch (PDOException $e) {
        error_log("Error updating customer: " . $e->getMessage());
        set_flash('danger', 'Database error updating customer profile.');
        redirect('admin/customer/edit_customer.php?id=' . $customerId);
    }
}

$page_title = 'Edit Customer - ' . htmlspecialchars($customer['full_name']);
$current_page = 'customers';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Edit Customer Profile</h4>
            <p class="text-muted small mb-0">Modify patient and retail customer demographic information.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>admin/customer/view_customer.php?id=<?= $customerId ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Profile
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-saas">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-pencil-square text-teal me-2"></i> Update Customer Information
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form action="<?= BASE_URL ?>admin/customer/edit_customer.php?id=<?= $customerId ?>" method="POST" class="needs-validation" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label small fw-semibold text-secondary">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="full_name" name="full_name" value="<?= htmlspecialchars($customer['full_name']) ?>" required>
                                <div class="invalid-feedback">Please enter customer full name.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label small fw-semibold text-secondary">Phone Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($customer['phone']) ?>" required>
                                <div class="invalid-feedback">Please provide a valid phone number.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($customer['email'] ?? '') ?>">
                            </div>

                            <div class="col-md-3">
                                <label for="date_of_birth" class="form-label small fw-semibold text-secondary">Date of Birth</label>
                                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?= htmlspecialchars($customer['date_of_birth'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
                            </div>

                            <div class="col-md-3">
                                <label for="gender" class="form-label small fw-semibold text-secondary">Gender</label>
                                <select class="form-select" id="gender" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="male" <?= ($customer['gender'] === 'male') ? 'selected' : '' ?>>Male</option>
                                    <option value="female" <?= ($customer['gender'] === 'female') ? 'selected' : '' ?>>Female</option>
                                    <option value="other" <?= ($customer['gender'] === 'other') ? 'selected' : '' ?>>Other</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="address" class="form-label small fw-semibold text-secondary">Physical Residential Address</label>
                                <textarea class="form-control" id="address" name="address" rows="2"><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
                            </div>

                            <div class="col-12">
                                <label for="notes" class="form-label small fw-semibold text-secondary">Medical Notes / Allergies / Remarks</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3"><?= htmlspecialchars($customer['notes'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <a href="<?= BASE_URL ?>admin/customer/view_customer.php?id=<?= $customerId ?>" class="btn btn-outline-secondary btn-sm px-3">Cancel</a>
                            <button type="submit" class="btn btn-teal btn-sm px-4">Update Profile</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
