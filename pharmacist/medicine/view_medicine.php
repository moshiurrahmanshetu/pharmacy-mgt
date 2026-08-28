<?php
/**
 * Pharmacist View Medicine Details (Read-Only)
 * Pharmacy Management System - Phase 2
 */

$allowed_roles = ['pharmacist', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$medId = (int)($_GET['id'] ?? 0);
if ($medId <= 0) {
    set_flash('danger', 'Invalid medicine ID specified.');
    redirect('pharmacist/medicine/medicines.php');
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
        redirect('pharmacist/medicine/medicines.php');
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
    error_log("Error viewing medicine (pharmacist): " . $e->getMessage());
    set_flash('danger', 'Database error retrieving medicine details.');
    redirect('pharmacist/medicine/medicines.php');
}

// Calculate Total Stock and Threshold Status
$totalStock = getMedicineStock($medId);
$minStock   = (int)$medicine['minimum_stock'];
$isOutOfStock = ($totalStock === 0);
$isLowStock   = (!$isOutOfStock && $totalStock <= $minStock);

$page_title = htmlspecialchars($medicine['name']) . ' (Details)';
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
        <div>
            <a href="<?= BASE_URL ?>pharmacist/medicine/medicines.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Catalog
            </a>
        </div>
    </div>

    <!-- Medicine Overview & Metrics Row -->
    <div class="row g-3 mb-4">
        <!-- Stock Status Card -->
        <div class="col-lg-4 col-md-6">
            <div class="card card-saas p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-2">Available Inventory Stock</div>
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
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-check-circle me-1"></i> Stock Available</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Retail Pricing Card -->
        <div class="col-lg-4 col-md-6">
            <div class="card card-saas p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-2">Dispensing Information</div>
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted small">Retail Selling Price:</span>
                    <span class="fw-bold text-navy fs-5"><?= format_currency($medicine['selling_price']) ?></span>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Packaging Unit:</span>
                    <span class="fw-semibold text-secondary"><?= htmlspecialchars($medicine['unit'] ?? 'Box') ?></span>
                </div>
            </div>
        </div>

        <!-- Specs Card -->
        <div class="col-lg-4 col-md-12">
            <div class="card card-saas p-3 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-2">Dosage & Manufacturer</div>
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

    <!-- Description Section -->
    <?php if (!empty($medicine['description'])): ?>
        <div class="card card-saas p-3 mb-4">
            <h6 class="fw-bold text-navy small text-uppercase mb-2"><i class="bi bi-info-circle text-teal me-1"></i> Description & Indications</h6>
            <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($medicine['description'])) ?></p>
        </div>
    <?php endif; ?>

    <!-- Batch Tracking Table Card (Read-Only) -->
    <div class="card card-saas">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-calendar2-week text-teal me-2"></i> Registered Batches & Shelf-Life Expiry
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Batch Number</th>
                            <th class="py-3">Expiry Date</th>
                            <th class="py-3 text-center">Batch Quantity</th>
                            <th class="pe-4 py-3 text-center">Expiry Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($batches)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No batches recorded for this medicine.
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
                                    <td class="pe-4 text-center">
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
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
