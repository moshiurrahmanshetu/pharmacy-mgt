<?php
/**
 * Edit Medicine (Admin Only)
 * Pharmacy Management System - Phase 2
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$medId = (int)($_GET['id'] ?? 0);
if ($medId <= 0) {
    set_flash('danger', 'Invalid medicine ID specified.');
    redirect('admin/medicine/medicines.php');
}

// Fetch existing medicine
try {
    $stmt = $pdo->prepare("SELECT * FROM medicines WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $medId]);
    $medicine = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$medicine) {
        set_flash('danger', 'Medicine not found or has been removed.');
        redirect('admin/medicine/medicines.php');
    }
} catch (PDOException $e) {
    error_log("Error fetching medicine for edit: " . $e->getMessage());
    set_flash('danger', 'Database error retrieving medicine.');
    redirect('admin/medicine/medicines.php');
}

$errors = [];
$activeCategories = getAllCategories(false);

// Process update form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name          = trim($_POST['name'] ?? '');
    $generic_name  = trim($_POST['generic_name'] ?? '');
    $category_id   = (int)($_POST['category_id'] ?? 0);
    $manufacturer  = trim($_POST['manufacturer'] ?? '');
    $medicine_type = trim($_POST['medicine_type'] ?? 'Tablet');
    $strength      = trim($_POST['strength'] ?? '');
    $unit          = trim($_POST['unit'] ?? 'Box');
    $purchase_price= (float)($_POST['purchase_price'] ?? 0);
    $selling_price = (float)($_POST['selling_price'] ?? 0);
    $minimum_stock = (int)($_POST['minimum_stock'] ?? 10);
    $description   = trim($_POST['description'] ?? '');
    $status        = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

    // Server-side validation
    if (empty($name)) {
        $errors['name'] = 'Medicine name is required.';
    }
    if ($category_id <= 0) {
        $errors['category_id'] = 'Please select a valid category.';
    }
    if ($purchase_price < 0) {
        $errors['purchase_price'] = 'Purchase price cannot be negative.';
    }
    if ($selling_price < 0) {
        $errors['selling_price'] = 'Selling price cannot be negative.';
    }
    if ($minimum_stock < 0) {
        $errors['minimum_stock'] = 'Minimum stock threshold cannot be negative.';
    }

    if (empty($errors)) {
        try {
            $updateStmt = $pdo->prepare("
                UPDATE medicines SET 
                    name = :name,
                    generic_name = :generic_name,
                    category_id = :category_id,
                    manufacturer = :manufacturer,
                    medicine_type = :medicine_type,
                    strength = :strength,
                    unit = :unit,
                    purchase_price = :purchase_price,
                    selling_price = :selling_price,
                    minimum_stock = :minimum_stock,
                    description = :description,
                    status = :status
                WHERE id = :id
            ");

            $updateStmt->execute([
                ':name'           => $name,
                ':generic_name'   => $generic_name ?: null,
                ':category_id'    => $category_id,
                ':manufacturer'   => $manufacturer ?: null,
                ':medicine_type'  => $medicine_type ?: null,
                ':strength'       => $strength ?: null,
                ':unit'           => $unit ?: 'Box',
                ':purchase_price' => $purchase_price,
                ':selling_price'  => $selling_price,
                ':minimum_stock'  => $minimum_stock,
                ':description'    => $description ?: null,
                ':status'         => $status,
                ':id'             => $medId
            ]);

            set_flash('success', 'Medicine "' . htmlspecialchars($name) . '" updated successfully.');
            redirect('admin/medicine/view_medicine.php?id=' . $medId);

        } catch (PDOException $e) {
            error_log("Error updating medicine: " . $e->getMessage());
            set_flash('danger', 'Database error updating medicine: ' . $e->getMessage());
        }
    }
}

$page_title = 'Edit ' . htmlspecialchars($medicine['name']);
$current_page = 'medicines';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Edit Medicine</h4>
            <p class="text-muted small mb-0">Update information for <strong class="text-navy"><?= htmlspecialchars($medicine['name']) ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>admin/medicine/view_medicine.php?id=<?= $medId ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-eye me-1"></i> View Medicine
            </a>
            <a href="<?= BASE_URL ?>admin/medicine/medicines.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> All Medicines
            </a>
        </div>
    </div>

    <!-- Edit Form Card -->
    <div class="card card-saas">
        <div class="card-body p-4">
            <form action="<?= BASE_URL ?>admin/medicine/edit_medicine.php?id=<?= $medId ?>" method="POST" class="needs-validation" novalidate>
                
                <!-- Basic Details -->
                <h6 class="fw-bold text-navy border-bottom pb-2 mb-3">
                    <i class="bi bi-card-checklist text-teal me-1"></i> Basic Information
                </h6>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="name" class="form-label small fw-semibold text-secondary">Medicine Name <span class="text-danger">*</span></label>
                        <input 
                            type="text" 
                            class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                            id="name" 
                            name="name" 
                            value="<?= htmlspecialchars($_POST['name'] ?? $medicine['name']) ?>" 
                            required
                        >
                        <div class="invalid-feedback"><?= $errors['name'] ?? 'Please provide a valid medicine name.' ?></div>
                    </div>

                    <div class="col-md-6">
                        <label for="generic_name" class="form-label small fw-semibold text-secondary">Generic / Chemical Name</label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="generic_name" 
                            name="generic_name" 
                            value="<?= htmlspecialchars($_POST['generic_name'] ?? ($medicine['generic_name'] ?? '')) ?>" 
                        >
                    </div>

                    <div class="col-md-4">
                        <label for="category_id" class="form-label small fw-semibold text-secondary">Category <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" id="category_id" name="category_id" required>
                            <option value="">-- Select Category --</option>
                            <?php 
                            $currCatId = (int)($_POST['category_id'] ?? $medicine['category_id']);
                            foreach ($activeCategories as $cat): 
                            ?>
                                <option value="<?= $cat['id'] ?>" <?= ($currCatId === (int)$cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?> <?= ($cat['status'] === 'inactive') ? '(Inactive)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= $errors['category_id'] ?? 'Please select a category.' ?></div>
                    </div>

                    <div class="col-md-4">
                        <label for="manufacturer" class="form-label small fw-semibold text-secondary">Manufacturer / Brand</label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="manufacturer" 
                            name="manufacturer" 
                            value="<?= htmlspecialchars($_POST['manufacturer'] ?? ($medicine['manufacturer'] ?? '')) ?>" 
                        >
                    </div>

                    <div class="col-md-4">
                        <label for="medicine_type" class="form-label small fw-semibold text-secondary">Form / Type</label>
                        <select class="form-select" id="medicine_type" name="medicine_type">
                            <?php 
                            $types = ['Tablet', 'Capsule', 'Syrup', 'Suspension', 'Injection', 'Ointment', 'Cream', 'Drops', 'Inhaler', 'Powder', 'Suppository', 'Other'];
                            $selectedType = $_POST['medicine_type'] ?? ($medicine['medicine_type'] ?? 'Tablet');
                            foreach ($types as $t): 
                            ?>
                                <option value="<?= $t ?>" <?= ($selectedType === $t) ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Specifications & Pricing -->
                <h6 class="fw-bold text-navy border-bottom pb-2 mb-3">
                    <i class="bi bi-tags text-teal me-1"></i> Specifications & Pricing
                </h6>

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label for="strength" class="form-label small fw-semibold text-secondary">Strength / Dosage</label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="strength" 
                            name="strength" 
                            value="<?= htmlspecialchars($_POST['strength'] ?? ($medicine['strength'] ?? '')) ?>" 
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="unit" class="form-label small fw-semibold text-secondary">Packaging Unit</label>
                        <select class="form-select" id="unit" name="unit">
                            <?php 
                            $units = ['Box', 'Strip', 'Piece', 'Bottle', 'Vial', 'Tube', 'Sachet', 'Ampoule', 'Pack'];
                            $selectedUnit = $_POST['unit'] ?? ($medicine['unit'] ?? 'Box');
                            foreach ($units as $u): 
                            ?>
                                <option value="<?= $u ?>" <?= ($selectedUnit === $u) ? 'selected' : '' ?>><?= $u ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="purchase_price" class="form-label small fw-semibold text-secondary">Purchase Price ($)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">$</span>
                            <input 
                                type="number" 
                                step="0.01" 
                                min="0" 
                                class="form-control <?= isset($errors['purchase_price']) ? 'is-invalid' : '' ?>" 
                                id="purchase_price" 
                                name="purchase_price" 
                                value="<?= htmlspecialchars($_POST['purchase_price'] ?? $medicine['purchase_price']) ?>"
                            >
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label for="selling_price" class="form-label small fw-semibold text-secondary">Selling Price ($)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">$</span>
                            <input 
                                type="number" 
                                step="0.01" 
                                min="0" 
                                class="form-control <?= isset($errors['selling_price']) ? 'is-invalid' : '' ?>" 
                                id="selling_price" 
                                name="selling_price" 
                                value="<?= htmlspecialchars($_POST['selling_price'] ?? $medicine['selling_price']) ?>"
                            >
                        </div>
                    </div>
                </div>

                <!-- Stock Threshold & Status -->
                <h6 class="fw-bold text-navy border-bottom pb-2 mb-3">
                    <i class="bi bi-sliders text-teal me-1"></i> Inventory Settings
                </h6>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="minimum_stock" class="form-label small fw-semibold text-secondary">Low Stock Threshold</label>
                        <input 
                            type="number" 
                            min="0" 
                            class="form-control <?= isset($errors['minimum_stock']) ? 'is-invalid' : '' ?>" 
                            id="minimum_stock" 
                            name="minimum_stock" 
                            value="<?= htmlspecialchars($_POST['minimum_stock'] ?? $medicine['minimum_stock']) ?>"
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="status" class="form-label small fw-semibold text-secondary">Item Status</label>
                        <select class="form-select" id="status" name="status">
                            <?php $currStatus = $_POST['status'] ?? $medicine['status']; ?>
                            <option value="active" <?= ($currStatus === 'active') ? 'selected' : '' ?>>Active (Available for sale/stocking)</option>
                            <option value="inactive" <?= ($currStatus === 'inactive') ? 'selected' : '' ?>>Inactive (Archived)</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label small fw-semibold text-secondary">Description / Indications / Notes</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($_POST['description'] ?? ($medicine['description'] ?? '')) ?></textarea>
                    </div>
                </div>

                <!-- Action Controls -->
                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="<?= BASE_URL ?>admin/medicine/view_medicine.php?id=<?= $medId ?>" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-teal px-4">
                        <i class="bi bi-check-lg me-1"></i> Update Medicine
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
