<?php
/**
 * Add Batch to Medicine (Admin Only)
 * Pharmacy Management System - Phase 2
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$medId = (int)($_GET['medicine_id'] ?? $_POST['medicine_id'] ?? 0);
$selectedMedicine = null;

// If medicine_id is provided, validate it exists
if ($medId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT id, name, generic_name, unit, minimum_stock FROM medicines WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $medId]);
        $selectedMedicine = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching medicine: " . $e->getMessage());
    }
}

// Fetch all medicines for dropdown if not preselected
try {
    $allMeds = $pdo->query("SELECT id, name, generic_name, unit FROM medicines WHERE status = 'active' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allMeds = [];
}

$errors = [];

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medId        = (int)($_POST['medicine_id'] ?? 0);
    $batch_number = trim($_POST['batch_number'] ?? '');
    $expiry_date  = trim($_POST['expiry_date'] ?? '');
    $quantity     = (int)($_POST['quantity'] ?? 0);

    // Validation
    if ($medId <= 0) {
        $errors['medicine_id'] = 'Please select a valid medicine.';
    }
    if (empty($batch_number)) {
        $errors['batch_number'] = 'Batch number is required.';
    }
    if (empty($expiry_date)) {
        $errors['expiry_date'] = 'Expiry date is required.';
    } else {
        // Validate date format
        $d = DateTime::createFromFormat('Y-m-d', $expiry_date);
        if (!$d || $d->format('Y-m-d') !== $expiry_date) {
            $errors['expiry_date'] = 'Please select a valid date (YYYY-MM-DD).';
        }
    }
    if ($quantity < 0) {
        $errors['quantity'] = 'Quantity cannot be negative.';
    }

    if (empty($errors)) {
        try {
            // Check for duplicate batch number on the same medicine
            $chk = $pdo->prepare("SELECT id FROM medicine_batches WHERE medicine_id = :mid AND batch_number = :bno LIMIT 1");
            $chk->execute([':mid' => $medId, ':bno' => $batch_number]);
            if ($chk->fetch()) {
                $errors['batch_number'] = "Batch number '{$batch_number}' already exists for this medicine. Please use a unique batch identifier or update the existing batch.";
            } else {
                $insertStmt = $pdo->prepare("
                    INSERT INTO medicine_batches (medicine_id, batch_number, expiry_date, quantity)
                    VALUES (:mid, :bno, :exp, :qty)
                ");
                $insertStmt->execute([
                    ':mid' => $medId,
                    ':bno' => $batch_number,
                    ':exp' => $expiry_date,
                    ':qty' => $quantity
                ]);

                set_flash('success', "Batch '{$batch_number}' ({$quantity} units) registered successfully.");
                redirect('admin/medicine/view_medicine.php?id=' . $medId);
            }
        } catch (PDOException $e) {
            error_log("Error saving batch: " . $e->getMessage());
            set_flash('danger', 'Database error while saving batch: ' . $e->getMessage());
        }
    }
}

$page_title = 'Register New Batch';
$current_page = 'batches';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Add Medicine Batch</h4>
            <p class="text-muted small mb-0">Record a new lot or batch with production expiry date and incoming quantity.</p>
        </div>
        <div>
            <?php if ($medId > 0 && $selectedMedicine): ?>
                <a href="<?= BASE_URL ?>admin/medicine/view_medicine.php?id=<?= $medId ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to <?= htmlspecialchars($selectedMedicine['name']) ?>
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>admin/medicine/batches.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Batches
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Batch Form Card -->
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-saas">
                <div class="card-body p-4">
                    <form action="<?= BASE_URL ?>admin/medicine/add_batch.php<?= ($medId > 0) ? '?medicine_id=' . $medId : '' ?>" method="POST" class="needs-validation" novalidate>
                        
                        <!-- Target Medicine Selection -->
                        <div class="mb-4">
                            <label for="medicine_id" class="form-label small fw-semibold text-secondary">Target Medicine <span class="text-danger">*</span></label>
                            <?php if ($selectedMedicine): ?>
                                <div class="p-3 bg-light rounded border d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="fw-bold text-navy"><?= htmlspecialchars($selectedMedicine['name']) ?></div>
                                        <div class="text-muted smaller"><?= htmlspecialchars($selectedMedicine['generic_name'] ?: 'No generic name') ?></div>
                                    </div>
                                    <input type="hidden" name="medicine_id" value="<?= $selectedMedicine['id'] ?>">
                                    <span class="badge bg-navy">Selected</span>
                                </div>
                            <?php else: ?>
                                <select class="form-select <?= isset($errors['medicine_id']) ? 'is-invalid' : '' ?>" id="medicine_id" name="medicine_id" required>
                                    <option value="">-- Choose Medicine --</option>
                                    <?php foreach ($allMeds as $m): ?>
                                        <option value="<?= $m['id'] ?>" <?= ($medId === (int)$m['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($m['name']) ?> (<?= htmlspecialchars($m['unit'] ?? 'Units') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback"><?= $errors['medicine_id'] ?? 'Please choose a medicine.' ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Batch Number -->
                        <div class="mb-3">
                            <label for="batch_number" class="form-label small fw-semibold text-secondary">Batch / Lot Number <span class="text-danger">*</span></label>
                            <input 
                                type="text" 
                                class="form-control font-monospace-sm <?= isset($errors['batch_number']) ? 'is-invalid' : '' ?>" 
                                id="batch_number" 
                                name="batch_number" 
                                value="<?= htmlspecialchars($_POST['batch_number'] ?? '') ?>" 
                                placeholder="e.g. BATCH-2026-001, LOT-98214"
                                required
                            >
                            <div class="invalid-feedback"><?= $errors['batch_number'] ?? 'Please provide a unique batch number.' ?></div>
                            <div class="form-text text-muted small">Batch numbers must be unique per medicine.</div>
                        </div>

                        <!-- Expiry Date & Quantity -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="expiry_date" class="form-label small fw-semibold text-secondary">Expiry Date <span class="text-danger">*</span></label>
                                <input 
                                    type="date" 
                                    class="form-control <?= isset($errors['expiry_date']) ? 'is-invalid' : '' ?>" 
                                    id="expiry_date" 
                                    name="expiry_date" 
                                    value="<?= htmlspecialchars($_POST['expiry_date'] ?? '') ?>" 
                                    required
                                >
                                <div class="invalid-feedback"><?= $errors['expiry_date'] ?? 'Please select a valid expiry date.' ?></div>
                            </div>

                            <div class="col-md-6">
                                <label for="quantity" class="form-label small fw-semibold text-secondary">Batch Quantity (Units) <span class="text-danger">*</span></label>
                                <input 
                                    type="number" 
                                    min="0" 
                                    class="form-control <?= isset($errors['quantity']) ? 'is-invalid' : '' ?>" 
                                    id="quantity" 
                                    name="quantity" 
                                    value="<?= htmlspecialchars($_POST['quantity'] ?? '100') ?>" 
                                    required
                                >
                                <div class="invalid-feedback"><?= $errors['quantity'] ?? 'Please enter the initial quantity for this batch.' ?></div>
                            </div>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                            <a href="<?= ($medId > 0) ? BASE_URL . 'admin/medicine/view_medicine.php?id=' . $medId : BASE_URL . 'admin/medicine/batches.php' ?>" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-teal px-4">
                                <i class="bi bi-check-lg me-1"></i> Save Batch Record
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
