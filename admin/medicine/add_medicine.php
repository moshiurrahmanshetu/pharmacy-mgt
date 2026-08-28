<?php
/**
 * Add New Medicine (Admin Only)
 * Pharmacy Management System - Phase 2
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$errors = [];
$activeCategories = getAllCategories(true);

// Process form submission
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
        $errors['name'] = 'Medicine brand/commercial name is required.';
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
            $stmt = $pdo->prepare("
                INSERT INTO medicines (
                    name, generic_name, category_id, manufacturer, medicine_type, 
                    strength, unit, purchase_price, selling_price, minimum_stock, 
                    description, status
                ) VALUES (
                    :name, :generic_name, :category_id, :manufacturer, :medicine_type, 
                    :strength, :unit, :purchase_price, :selling_price, :minimum_stock, 
                    :description, :status
                )
            ");

            $stmt->execute([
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
                ':status'         => $status
            ]);

            $newMedId = (int)$pdo->lastInsertId();
            set_flash('success', 'Medicine "' . htmlspecialchars($name) . '" added successfully.');
            redirect('admin/medicine/view_medicine.php?id=' . $newMedId);

        } catch (PDOException $e) {
            error_log("Error creating medicine: " . $e->getMessage());
            set_flash('danger', 'Database error while saving medicine details: ' . $e->getMessage());
        }
    }
}

$page_title = 'Add New Medicine';
$current_page = 'add_medicine';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Add New Medicine</h4>
            <p class="text-muted small mb-0">Register a new pharmaceutical item into the inventory database.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>admin/medicine/medicines.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Medicines
            </a>
        </div>
    </div>

    <!-- Main Form Card -->
    <div class="card card-saas">
        <div class="card-body p-4">
            <form action="<?= BASE_URL ?>admin/medicine/add_medicine.php" method="POST" class="needs-validation" novalidate>
                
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
                            value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" 
                            placeholder="e.g. Amoxicillin 500mg, Panadol Extra"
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
                            value="<?= htmlspecialchars($_POST['generic_name'] ?? '') ?>" 
                            placeholder="e.g. Paracetamol, Amoxicillin Trihydrate"
                        >
                    </div>

                    <div class="col-md-4">
                        <label for="category_id" class="form-label small fw-semibold text-secondary">Category <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" id="category_id" name="category_id" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($activeCategories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && (int)$_POST['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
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
                            value="<?= htmlspecialchars($_POST['manufacturer'] ?? '') ?>" 
                            placeholder="e.g. GlaxoSmithKline, Pfizer, Novartis"
                        >
                    </div>

                    <div class="col-md-4">
                        <label for="medicine_type" class="form-label small fw-semibold text-secondary">Form / Type</label>
                        <select class="form-select" id="medicine_type" name="medicine_type">
                            <?php 
                            $types = ['Tablet', 'Capsule', 'Syrup', 'Suspension', 'Injection', 'Ointment', 'Cream', 'Drops', 'Inhaler', 'Powder', 'Suppository', 'Other'];
                            $selectedType = $_POST['medicine_type'] ?? 'Tablet';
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
                            value="<?= htmlspecialchars($_POST['strength'] ?? '') ?>" 
                            placeholder="e.g. 500mg, 10ml, 250mg/5ml"
                        >
                    </div>

                    <div class="col-md-3">
                        <label for="unit" class="form-label small fw-semibold text-secondary">Packaging Unit</label>
                        <select class="form-select" id="unit" name="unit">
                            <?php 
                            $units = ['Box', 'Strip', 'Piece', 'Bottle', 'Vial', 'Tube', 'Sachet', 'Ampoule', 'Pack'];
                            $selectedUnit = $_POST['unit'] ?? 'Box';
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
                                value="<?= htmlspecialchars($_POST['purchase_price'] ?? '0.00') ?>"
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
                                value="<?= htmlspecialchars($_POST['selling_price'] ?? '0.00') ?>"
                            >
                        </div>
                    </div>
                </div>

                <!-- Stock Threshold & Status -->
                <h6 class="fw-bold text-navy border-bottom pb-2 mb-3">
                    <i class="bi bi-sliders text-teal me-1"></i> Inventory Settings
                </h6>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="minimum_stock" class="form-label small fw-semibold text-secondary">Low Stock Alert Threshold</label>
                        <input 
                            type="number" 
                            min="0" 
                            class="form-control <?= isset($errors['minimum_stock']) ? 'is-invalid' : '' ?>" 
                            id="minimum_stock" 
                            name="minimum_stock" 
                            value="<?= htmlspecialchars($_POST['minimum_stock'] ?? '10') ?>"
                        >
                        <div class="form-text text-muted small">Alert triggered when total batch stock is at or below this value.</div>
                    </div>

                    <div class="col-md-4">
                        <label for="status" class="form-label small fw-semibold text-secondary">Item Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active" <?= (($_POST['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active (Available for sale/stocking)</option>
                            <option value="inactive" <?= (($_POST['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive (Archived)</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded text-muted small">
                            <div class="fw-semibold text-navy mb-1"><i class="bi bi-info-circle me-1 text-teal"></i> Batch Tracking Notice</div>
                            Total stock is calculated automatically from individual batches. You can add batches immediately after saving this medicine.
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label small fw-semibold text-secondary">Description / Indications / Notes</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Add usage directions, contraindications, or storage notes..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Submit Controls -->
                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="<?= BASE_URL ?>admin/medicine/medicines.php" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-teal px-4">
                        <i class="bi bi-check-lg me-1"></i> Save Medicine
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
