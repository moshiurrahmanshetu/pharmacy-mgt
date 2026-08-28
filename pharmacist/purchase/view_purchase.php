<?php
/**
 * Pharmacist View Purchase Invoice Details (Read-Only)
 * Pharmacy Management System - Phase 3
 */

$allowed_roles = ['pharmacist', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$purchaseId = (int)($_GET['id'] ?? 0);
if ($purchaseId <= 0) {
    set_flash('danger', 'Invalid purchase invoice ID specified.');
    redirect('pharmacist/purchase/purchases.php');
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            s.supplier_name,
            s.company_name,
            s.phone AS supplier_phone,
            s.email AS supplier_email,
            s.address AS supplier_address,
            s.contact_person,
            u.full_name AS created_by_name
        FROM purchases p
        INNER JOIN suppliers s ON s.id = p.supplier_id
        INNER JOIN users u ON u.id = p.created_by
        WHERE p.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $purchaseId]);
    $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$purchase) {
        set_flash('danger', 'Purchase invoice record not found.');
        redirect('pharmacist/purchase/purchases.php');
    }

    $itemsStmt = $pdo->prepare("
        SELECT 
            pi.*,
            m.name AS medicine_name,
            m.generic_name,
            m.strength,
            m.unit,
            c.name AS category_name
        FROM purchase_items pi
        INNER JOIN medicines m ON m.id = pi.medicine_id
        LEFT JOIN categories c ON c.id = m.category_id
        WHERE pi.purchase_id = :pid
        ORDER BY pi.id ASC
    ");
    $itemsStmt->execute([':pid' => $purchaseId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error retrieving purchase details (pharmacist): " . $e->getMessage());
    set_flash('danger', 'Database error retrieving purchase invoice details.');
    redirect('pharmacist/purchase/purchases.php');
}

$page_title = 'Invoice ' . htmlspecialchars($purchase['invoice_number']);
$current_page = 'purchases';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Action Controls (Hidden on Print) -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4 d-print-none">
        <div>
            <h4 class="fw-bold text-navy mb-1">Purchase Invoice Details</h4>
            <p class="text-muted small mb-0">Invoice Reference: <strong class="text-navy font-monospace-sm"><?= htmlspecialchars($purchase['invoice_number']) ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Invoice
            </button>
            <a href="<?= BASE_URL ?>pharmacist/purchase/purchases.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Purchases
            </a>
        </div>
    </div>

    <!-- Printable Invoice Card -->
    <div class="card card-saas p-4 p-md-5">
        
        <!-- Invoice Header Top -->
        <div class="row border-bottom pb-4 mb-4">
            <div class="col-sm-6 mb-3 mb-sm-0">
                <div class="d-flex align-items-center mb-2">
                    <img src="<?= BASE_URL ?>assets/images/logo.svg" alt="<?= APP_NAME ?>" width="36" height="36" class="me-2">
                    <h5 class="fw-bold text-navy mb-0"><?= APP_NAME ?></h5>
                </div>
                <div class="text-muted small"><?= APP_TAGLINE ?></div>
                <div class="text-muted smaller" style="font-size: 0.78rem;">Recorded by: <?= htmlspecialchars($purchase['created_by_name']) ?></div>
            </div>

            <div class="col-sm-6 text-sm-end">
                <div class="badge bg-light text-navy border px-3 py-2 fs-6 font-monospace-sm mb-2">
                    <?= htmlspecialchars($purchase['invoice_number']) ?>
                </div>
                <div class="small text-muted"><strong>Purchase Date:</strong> <?= date('F d, Y', strtotime($purchase['purchase_date'])) ?></div>
                <div class="small text-muted"><strong>Created At:</strong> <?= date('M d, Y h:i A', strtotime($purchase['created_at'])) ?></div>
            </div>
        </div>

        <!-- Supplier Info -->
        <div class="row mb-4">
            <div class="col-md-6 mb-3 mb-md-0">
                <h6 class="fw-bold text-secondary small text-uppercase mb-2">Supplier / Vendor</h6>
                <div class="fw-bold text-navy fs-6 mb-1"><?= htmlspecialchars($purchase['supplier_name']) ?></div>
                <?php if (!empty($purchase['company_name'])): ?>
                    <div class="text-secondary small fw-medium"><?= htmlspecialchars($purchase['company_name']) ?></div>
                <?php endif; ?>
                <?php if (!empty($purchase['contact_person'])): ?>
                    <div class="text-muted small"><strong>Attn:</strong> <?= htmlspecialchars($purchase['contact_person']) ?></div>
                <?php endif; ?>
                <?php if (!empty($purchase['phone'])): ?>
                    <div class="text-muted small"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($purchase['phone']) ?></div>
                <?php endif; ?>
                <?php if (!empty($purchase['email'])): ?>
                    <div class="text-muted small"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($purchase['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="col-md-6 text-md-end">
                <h6 class="fw-bold text-secondary small text-uppercase mb-2">Payment Status</h6>
                <?php if ((float)$purchase['due_amount'] > 0): ?>
                    <span class="badge bg-warning text-dark px-3 py-2 fs-6 mb-2">
                        <i class="bi bi-clock me-1"></i> Due Balance: <?= format_currency($purchase['due_amount']) ?>
                    </span>
                <?php else: ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-6 mb-2">
                        <i class="bi bi-check-circle me-1"></i> Fully Paid
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Line Items Table -->
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead class="bg-light text-secondary small text-uppercase">
                    <tr>
                        <th class="py-2 text-center" style="width: 50px;">#</th>
                        <th class="py-2">Medicine Details</th>
                        <th class="py-2">Batch / Lot</th>
                        <th class="py-2">Expiry Date</th>
                        <th class="py-2 text-center" style="width: 100px;">Quantity</th>
                        <th class="py-2 text-end" style="width: 130px;">Unit Cost</th>
                        <th class="py-2 text-end" style="width: 140px;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $idx => $item): 
                        $expInfo = getBatchExpiryStatus($item['expiry_date']);
                    ?>
                        <tr>
                            <td class="text-center text-muted small"><?= $idx + 1 ?></td>
                            <td>
                                <div class="fw-bold text-navy"><?= htmlspecialchars($item['medicine_name']) ?></div>
                                <div class="text-muted smaller" style="font-size: 0.78rem;">
                                    <?= htmlspecialchars($item['strength'] ?? '') ?> &bull; 
                                    <?= htmlspecialchars($item['unit'] ?? 'Box') ?> &bull; 
                                    <span class="text-secondary"><?= htmlspecialchars($item['category_name'] ?? '') ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="font-monospace-sm fw-semibold text-navy"><?= htmlspecialchars($item['batch_number']) ?></span>
                            </td>
                            <td>
                                <div class="small fw-medium text-navy"><?= date('M d, Y', strtotime($item['expiry_date'])) ?></div>
                                <span class="badge bg-<?= $expInfo['badge'] ?> smaller" style="font-size: 0.7rem;"><?= $expInfo['label'] ?></span>
                            </td>
                            <td class="text-center fw-bold text-navy">
                                <?= (int)$item['quantity'] ?>
                            </td>
                            <td class="text-end">
                                <?= format_currency($item['purchase_price']) ?>
                            </td>
                            <td class="text-end fw-bold text-navy">
                                <?= format_currency($item['subtotal']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Totals Summary Row -->
        <div class="row justify-content-end">
            <div class="col-md-5 col-sm-8">
                <div class="p-3 bg-light rounded border">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary small fw-semibold">Gross Total Amount:</span>
                        <span class="fw-bold text-navy"><?= format_currency($purchase['total_amount']) ?></span>
                    </div>

                    <?php if ((float)$purchase['discount'] > 0): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-secondary small">Discount:</span>
                            <span class="text-danger fw-semibold">-<?= format_currency($purchase['discount']) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-secondary small">Paid Amount:</span>
                        <span class="text-success fw-bold"><?= format_currency($purchase['paid_amount']) ?></span>
                    </div>

                    <div class="d-flex justify-content-between pt-2 border-top">
                        <span class="fw-bold text-navy">Net Due Balance:</span>
                        <span class="fw-bold fs-5 <?= ((float)$purchase['due_amount'] > 0) ? 'text-danger' : 'text-success' ?>">
                            <?= format_currency($purchase['due_amount']) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
