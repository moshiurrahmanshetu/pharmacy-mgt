<?php
/**
 * View Medicine Details & Batches (Admin Only)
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

// Handle Batch Delete Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_batch') {
    $batchId = (int)($_POST['batch_id'] ?? 0);
    if ($batchId > 0) {
        try {
            $delStmt = $pdo->prepare("DELETE FROM medicine_batches WHERE id = :id AND medicine_id = :mid");
            $delStmt->execute([':id' => $batchId, ':mid' => $medId]);
            set_flash('success', 'Batch record removed successfully.');
        } catch (PDOException $e) {
            error_log("Error deleting batch: " . $e->getMessage());
            set_flash('danger', 'Database error while removing batch.');
        }
    }
    redirect('admin/medicine/view_medicine.php?id=' . $medId);
}

// Fetch Medicine Details with Category Name
try {
    $stmt = $pdo->prepare("
        SELECT 
            m.*, 
            c.name AS category_name
        FROM medicines m
        LEFT JOIN categories c ON c.id = m.category_id
        WHERE m.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $medId]);
    $medicine = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$medicine) {
        set_flash('danger', 'Medicine not found or has been removed.');
        redirect('admin/medicine/medicines.php');
    }

    // Fetch all batches for this medicine ordered by expiry date ASC
    $batchStmt = $pdo->prepare("
        SELECT * FROM medicine_batches 
        WHERE medicine_id = :id 
        ORDER BY expiry_date ASC
    ");
    $batchStmt->execute([':id' => $medId]);
    $batches = $batchStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error viewing medicine: " . $e->getMessage());
    set_flash('danger', 'Database error retrieving medicine details.');
    redirect('admin/medicine/medicines.php');
}

// Calculate Total Stock and Threshold Status
$totalStock = getMedicineStock($medId);
$minStock   = (int)$medicine['minimum_stock'];
$isOutOfStock = ($totalStock === 0);
$isLowStock   = (!$isOutOfStock && $totalStock <= $minStock);

$page_title = htmlspecialchars($medicine['name']);
$current_page = 'medicines';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h4 class="fw-bold text-navy mb-0"><?= htmlspecialchars($medicine['name']) ?></h4>
                <?php if ($medicine['status'] === 'active'): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Inactive</span>
                <?php endif; ?>
            </div>
            <p class="text-muted small mb-0">
                <?= htmlspecialchars($medicine['generic_name'] ?: 'No generic name') ?> &bull; 
                <span class="text-navy fw-medium"><?= htmlspecialchars($medicine['category_name'] ?? 'Uncategorized') ?></span>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>admin/medicine/add_batch.php?medicine_id=<?= $medId ?>" class="btn btn-teal btn-sm">
                <i class="bi bi-plus-circle me-1"></i> Add New Batch
            </a>
            <a href="<?= BASE_URL ?>admin/medicine/edit_medicine.php?id=<?= $medId ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-pencil me-1"></i> Edit Details
            </a>
            <a href="<?= BASE_URL ?>admin/medicine/medicines.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> All Medicines
            </a>
        </div>
    </div>

    <!-- Medicine Overview & Metrics Row -->
    <div class="row g-3 mb-4">
        <!-- Stock Status Card -->
        <div class="col-lg-4 col-md-6">
            <div class="card card-saas p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-2">Total Inventory Stock</div>
                <div class="d-flex align-items-baseline justify-content-between">
                    <h2 class="fw-bold text-navy mb-0"><?= $totalStock ?></h2>
                    <span class="text-muted small"><?= htmlspecialchars($medicine['unit'] ?? 'Units') ?></span>
                </div>
                <div class="mt-3 pt-2 border-top">
                    <?php if ($isOutOfStock): ?>
                        <span class="badge bg-secondary px-2 py-1"><i class="bi bi-x-circle me-1"></i> Out of Stock</span>
                    <?php elseif ($isLowStock): ?>
                        <span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Low Stock Alert (Min: <?= $minStock ?>)</span>
                    <?php else: ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-circle me-1"></i> Sufficient Stock Level</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Pricing Card -->
        <div class="col-lg-4 col-md-6">
            <div class="card card-saas p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-2">Pricing & Margins</div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Selling Price:</span>
                    <span class="fw-bold text-navy"><?= format_currency($medicine['selling_price']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Purchase Cost:</span>
                    <span class="fw-semibold text-secondary"><?= format_currency($medicine['purchase_price']) ?></span>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top small">
                    <span class="text-muted">Unit Margin:</span>
                    <span class="fw-bold text-success"><?= format_currency($medicine['selling_price'] - $medicine['purchase_price']) ?></span>
                </div>
            </div>
        </div>

        <!-- Specs Card -->
        <div class="col-lg-4 col-md-12">
            <div class="card card-saas p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-2">Specifications</div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Type / Form:</span>
                    <span class="fw-semibold text-navy"><?= htmlspecialchars($medicine['medicine_type'] ?? '-') ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Strength / Dosage:</span>
                    <span class="fw-semibold text-navy"><?= htmlspecialchars($medicine['strength'] ?? '-') ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Manufacturer:</span>
                    <span class="fw-semibold text-navy"><?= htmlspecialchars($medicine['manufacturer'] ?: '-') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Description / Notes Section -->
    <?php if (!empty($medicine['description'])): ?>
        <div class="card card-saas p-3 mb-4">
            <h6 class="fw-bold text-navy small text-uppercase mb-2"><i class="bi bi-info-circle text-teal me-1"></i> Description & Indications</h6>
            <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($medicine['description'])) ?></p>
        </div>
    <?php endif; ?>

    <!-- Batch Tracking Table Card -->
    <div class="card card-saas">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold text-navy mb-0">
                    <i class="bi bi-calendar2-week text-teal me-2"></i> Active Batches & Expiry Tracking
                </h6>
                <span class="text-muted smaller" style="font-size: 0.78rem;">Calculated stock breakdown for this item</span>
            </div>
            <a href="<?= BASE_URL ?>admin/medicine/add_batch.php?medicine_id=<?= $medId ?>" class="btn btn-teal btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Add Batch
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Batch Number</th>
                            <th class="py-3">Expiry Date</th>
                            <th class="py-3 text-center">Batch Quantity</th>
                            <th class="py-3 text-center">Expiry Status</th>
                            <th class="py-3">Created On</th>
                            <th class="pe-4 py-3 text-end" style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($batches)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No batches registered for this medicine yet.
                                    <div class="mt-2">
                                        <a href="<?= BASE_URL ?>admin/medicine/add_batch.php?medicine_id=<?= $medId ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-plus-circle me-1"></i> Register First Batch
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($batches as $b): 
                                $expInfo = getBatchExpiryStatus($b['expiry_date']);
                            ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <span class="font-monospace-sm fw-bold text-navy">
                                            <i class="bi bi-upc-scan me-1 text-muted"></i><?= htmlspecialchars($b['batch_number']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= date('M d, Y', strtotime($b['expiry_date'])) ?></div>
                                        <div class="text-muted smaller" style="font-size: 0.75rem;"><?= $expInfo['alert_text'] ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-navy border px-2 py-1 fs-6 fw-bold">
                                            <?= (int)$b['quantity'] ?> <?= htmlspecialchars($medicine['unit'] ?? 'Units') ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($expInfo['status'] === 'expired'): ?>
                                            <span class="badge bg-secondary px-2 py-1">
                                                <i class="bi bi-x-octagon me-1"></i> Expired
                                            </span>
                                        <?php elseif ($expInfo['status'] === 'near_expiry'): ?>
                                            <span class="badge bg-warning text-dark px-2 py-1">
                                                <i class="bi bi-clock-history me-1"></i> Near Expiry
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-check2-circle me-1"></i> Valid
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted small">
                                        <?= date('M d, Y', strtotime($b['created_at'])) ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <button 
                                            type="button" 
                                            class="btn btn-sm btn-outline-danger delete-batch-btn" 
                                            data-id="<?= $b['id'] ?>" 
                                            data-batch="<?= htmlspecialchars($b['batch_number']) ?>"
                                            data-qty="<?= $b['quantity'] ?>"
                                            title="Delete Batch Record"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     Delete Batch Confirmation Modal
     ========================================================================= -->
<div class="modal fade" id="deleteBatchModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-danger">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Delete Batch
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= BASE_URL ?>admin/medicine/view_medicine.php?id=<?= $medId ?>" method="POST">
                <input type="hidden" name="action" value="delete_batch">
                <input type="hidden" name="batch_id" id="deleteBatchId" value="">
                <div class="modal-body p-4">
                    <p class="text-secondary mb-2">Are you sure you want to remove this batch record?</p>
                    <div class="p-3 bg-light rounded text-muted small mb-2">
                        <div><strong>Batch:</strong> <span id="deleteBatchNumberDisplay" class="text-navy fw-bold font-monospace-sm"></span></div>
                        <div><strong>Quantity:</strong> <span id="deleteBatchQtyDisplay" class="text-navy fw-semibold"></span> units</div>
                    </div>
                    <div class="form-text text-muted small">Total inventory stock will automatically decrease accordingly.</div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">Delete Batch</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const deleteBatchBtns = document.querySelectorAll('.delete-batch-btn');
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteBatchModal'));

    deleteBatchBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-id');
            const batchNo = btn.getAttribute('data-batch');
            const qty = btn.getAttribute('data-qty');
            
            document.getElementById('deleteBatchId').value = id;
            document.getElementById('deleteBatchNumberDisplay').textContent = batchNo;
            document.getElementById('deleteBatchQtyDisplay').textContent = qty;
            
            deleteModal.show();
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
