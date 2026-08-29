<?php
/**
 * POS Customer Invoice Receipt (Cashier)
 * Pharmacy Management System - Phase 4
 */

$allowed_roles = ['cashier', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$saleId = (int)($_GET['id'] ?? 0);
if ($saleId <= 0) {
    set_flash('danger', 'Invalid sale invoice ID.');
    redirect('cashier/pos/pos.php');
}

$currentUser = current_user();

try {
    // 1. Fetch Sale Header
    $stmt = $pdo->prepare("
        SELECT 
            s.*,
            u.full_name AS sold_by_name,
            u.username AS sold_by_username
        FROM sales s
        INNER JOIN users u ON u.id = s.sold_by
        WHERE s.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $saleId]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
        set_flash('danger', 'Sale invoice record not found.');
        redirect('cashier/pos/pos.php');
    }

    // Role-based access: Cashier can only view their own sales
    if ($currentUser['role'] !== 'admin' && (int)$sale['sold_by'] !== (int)$currentUser['id']) {
        set_flash('danger', 'Access denied: You can only view receipts generated under your own cashier account.');
        redirect('cashier/pos/sales_history.php');
    }

    // 2. Fetch Sale Items
    $itemStmt = $pdo->prepare("
        SELECT 
            si.*,
            m.name AS medicine_name,
            m.strength,
            m.unit,
            b.batch_number,
            b.expiry_date
        FROM sale_items si
        INNER JOIN medicines m ON m.id = si.medicine_id
        INNER JOIN medicine_batches b ON b.id = si.batch_id
        WHERE si.sale_id = :sid
        ORDER BY si.id ASC
    ");
    $itemStmt->execute([':sid' => $saleId]);
    $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error viewing sale invoice: " . $e->getMessage());
    set_flash('danger', 'Database error retrieving invoice details.');
    redirect('cashier/pos/pos.php');
}

$page_title = 'Receipt ' . htmlspecialchars($sale['invoice_number']);
$current_page = 'pos';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Action Controls (Hidden on Print) -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4 d-print-none">
        <div>
            <h4 class="fw-bold text-navy mb-1">Retail Sales Receipt</h4>
            <p class="text-muted small mb-0">Invoice Reference: <strong class="text-navy font-monospace-sm"><?= htmlspecialchars($sale['invoice_number']) ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-teal btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print Receipt
            </button>
            <a href="<?= BASE_URL ?>cashier/pos/pos.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-cart-plus me-1"></i> New POS Sale
            </a>
            <a href="<?= BASE_URL ?>cashier/pos/sales_history.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-clock-history me-1"></i> My Sales
            </a>
        </div>
    </div>

    <!-- Printable Invoice Receipt Container -->
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-7">
            <div class="card card-saas p-4 p-md-5">
                
                <!-- Receipt Header -->
                <div class="text-center border-bottom pb-4 mb-4">
                    <div class="d-inline-flex align-items-center mb-2">
                        <img src="<?= BASE_URL ?>assets/images/logo.svg" alt="<?= APP_NAME ?>" width="40" height="40" class="me-2">
                        <h4 class="fw-bold text-navy mb-0"><?= htmlspecialchars(getSetting('pharmacy_name', APP_NAME)) ?></h4>
                    </div>
                    <div class="text-muted small"><?= APP_TAGLINE ?></div>
                    <div class="text-secondary smaller mt-1">Authorized Pharmacy &bull; Phone: +1 (555) 019-2834</div>
                </div>

                <!-- Invoice Meta Details -->
                <div class="row mb-4">
                    <div class="col-6">
                        <div class="smaller text-muted text-uppercase fw-semibold mb-1">Billed To</div>
                        <div class="fw-bold text-navy"><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?></div>
                        <?php if (!empty($sale['customer_phone'])): ?>
                            <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($sale['customer_phone']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-6 text-end">
                        <div class="badge bg-light text-navy border px-2 py-1 fs-6 font-monospace-sm mb-1">
                            <?= htmlspecialchars($sale['invoice_number']) ?>
                        </div>
                        <div class="small text-muted"><strong>Date:</strong> <?= date('M d, Y h:i A', strtotime($sale['sale_date'])) ?></div>
                        <div class="small text-muted"><strong>Cashier:</strong> <?= htmlspecialchars($sale['sold_by_name']) ?></div>
                    </div>
                </div>

                <!-- Sold Line Items Table -->
                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="bg-light text-secondary small text-uppercase">
                            <tr>
                                <th class="py-2 text-center" style="width: 40px;">#</th>
                                <th class="py-2">Medicine Details</th>
                                <th class="py-2">Batch No.</th>
                                <th class="py-2 text-center" style="width: 80px;">Qty</th>
                                <th class="py-2 text-end" style="width: 100px;">Price</th>
                                <th class="py-2 text-end" style="width: 110px;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $idx => $item): ?>
                                <tr>
                                    <td class="text-center text-muted small"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-navy small"><?= htmlspecialchars($item['medicine_name']) ?></div>
                                        <div class="text-muted smaller" style="font-size: 0.75rem;">
                                            <?= htmlspecialchars($item['strength'] ?? '') ?> (<?= htmlspecialchars($item['unit'] ?? 'Unit') ?>)
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-navy border font-monospace-sm smaller" style="font-size: 0.72rem;">
                                            <?= htmlspecialchars($item['batch_number']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center fw-bold text-navy small">
                                        <?= (int)$item['quantity'] ?>
                                    </td>
                                    <td class="text-end small">
                                        <?= format_currency($item['unit_price']) ?>
                                    </td>
                                    <td class="text-end fw-bold text-navy small">
                                        <?= format_currency($item['subtotal']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Totals Breakdown -->
                <div class="row justify-content-end mb-4">
                    <div class="col-sm-7 col-md-6">
                        <div class="p-3 bg-light rounded border">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary small">Gross Subtotal:</span>
                                <span class="fw-semibold text-navy"><?= format_currency($sale['subtotal']) ?></span>
                            </div>

                            <?php if ((float)$sale['discount'] > 0): ?>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-secondary small">Discount:</span>
                                    <span class="text-danger fw-semibold">-<?= format_currency($sale['discount']) ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between pt-2 border-top mb-2">
                                <span class="fw-bold text-navy">Grand Total:</span>
                                <span class="fw-bold fs-6 text-navy"><?= format_currency($sale['grand_total']) ?></span>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-secondary small">Amount Tendered:</span>
                                <span class="text-success fw-semibold"><?= format_currency($sale['paid_amount']) ?></span>
                            </div>

                            <div class="d-flex justify-content-between pt-2 border-top">
                                <span class="small fw-bold text-secondary">Due Balance:</span>
                                <span class="fw-bold <?= ((float)$sale['due_amount'] > 0) ? 'text-danger' : 'text-success' ?>">
                                    <?= format_currency($sale['due_amount']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Note -->
                <div class="text-center pt-3 border-top text-muted smaller" style="font-size: 0.78rem;">
                    Thank you for choosing <?= APP_NAME ?>! Please retain this receipt for any inquiries.
                </div>

            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
