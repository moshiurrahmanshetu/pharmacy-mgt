<?php
/**
 * Add New Customer (Admin)
 * Pharmacy Management System - Phase 5
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$currentUser = current_user();
$userId = (int)($currentUser['id'] ?? 1);

// Handle Form Submission / AJAX Quick-Add
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = (!empty($_POST['ajax']) && $_POST['ajax'] === '1') || 
              (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');

    $fullName = trim($_POST['full_name'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $dob      = trim($_POST['date_of_birth'] ?? '') ?: null;
    $gender   = in_array($_POST['gender'] ?? '', ['male', 'female', 'other']) ? $_POST['gender'] : null;
    $notes    = trim($_POST['notes'] ?? '');

    if (empty($fullName) || empty($phone)) {
        if ($isAjax) {
            echo json_encode(['success' => false, 'message' => 'Full name and phone number are required fields.']);
            exit();
        }
        set_flash('danger', 'Customer full name and phone number are required.');
        redirect('admin/customer/add_customer.php');
    }

    try {
        // Check for duplicate phone number
        $dupChk = $pdo->prepare("SELECT id FROM customers WHERE phone = :phone LIMIT 1");
        $dupChk->execute([':phone' => $phone]);
        if ($dupChk->fetch()) {
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => "A customer with phone \"{$phone}\" is already registered."]);
                exit();
            }
            set_flash('danger', "A customer with phone \"{$phone}\" is already registered.");
            redirect('admin/customer/add_customer.php');
        }

        $stmt = $pdo->prepare("
            INSERT INTO customers (
                full_name, phone, email, address, date_of_birth, gender, notes, created_by
            ) VALUES (
                :name, :phone, :email, :address, :dob, :gender, :notes, :uid
            )
        ");
        $stmt->execute([
            ':name'    => $fullName,
            ':phone'   => $phone,
            ':email'   => $email ?: null,
            ':address' => $address ?: null,
            ':dob'     => $dob,
            ':gender'  => $gender,
            ':notes'   => $notes ?: null,
            ':uid'     => $userId
        ]);

        $customerId = (int)$pdo->lastInsertId();

        if ($isAjax) {
            echo json_encode([
                'success'     => true,
                'message'     => 'Customer registered successfully!',
                'customer_id' => $customerId,
                'full_name'   => $fullName,
                'phone'       => $phone
            ]);
            exit();
        }

        set_flash('success', "Customer \"{$fullName}\" registered successfully.");
        redirect('admin/customer/view_customer.php?id=' . $customerId);

    } catch (PDOException $e) {
        error_log("Error adding customer: " . $e->getMessage());
        if ($isAjax) {
            echo json_encode(['success' => false, 'message' => 'Database error creating customer profile.']);
            exit();
        }
        set_flash('danger', 'Database error creating customer profile: ' . $e->getMessage());
        redirect('admin/customer/add_customer.php');
    }
}

$page_title = 'Register Customer';
$current_page = 'customers';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Register New Customer</h4>
            <p class="text-muted small mb-0">Create a patient / retail customer profile for sales history and prescriptions.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>admin/customer/customers.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Customer Directory
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-saas">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-person-plus text-teal me-2"></i> Patient & Customer Details
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form action="<?= BASE_URL ?>admin/customer/add_customer.php" method="POST" class="needs-validation" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label small fw-semibold text-secondary">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="full_name" name="full_name" placeholder="e.g. John Doe" required>
                                <div class="invalid-feedback">Please enter customer full name.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label small fw-semibold text-secondary">Phone Number <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="phone" name="phone" placeholder="e.g. +1 (555) 019-2834" required>
                                <div class="invalid-feedback">Please provide a valid unique phone number.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="e.g. john.doe@example.com">
                            </div>

                            <div class="col-md-3">
                                <label for="date_of_birth" class="form-label small fw-semibold text-secondary">Date of Birth</label>
                                <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" max="<?= date('Y-m-d') ?>">
                            </div>

                            <div class="col-md-3">
                                <label for="gender" class="form-label small fw-semibold text-secondary">Gender</label>
                                <select class="form-select" id="gender" name="gender">
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label for="address" class="form-label small fw-semibold text-secondary">Physical Residential Address</label>
                                <textarea class="form-control" id="address" name="address" rows="2" placeholder="Street, Apt / Suite, City, State..."></textarea>
                            </div>

                            <div class="col-12">
                                <label for="notes" class="form-label small fw-semibold text-secondary">Medical Notes / Allergies / Remarks</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Known drug allergies, chronic conditions, or general remarks..."></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <a href="<?= BASE_URL ?>admin/customer/customers.php" class="btn btn-outline-secondary btn-sm px-3">Cancel</a>
                            <button type="submit" class="btn btn-teal btn-sm px-4">Register Customer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
