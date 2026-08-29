<?php
/**
 * Inventory Valuation & Stock Status Report
 * Pharmacy Management System - Phase 6
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';

$page_title = 'Inventory Valuation Report';
$current_page = 'inventory_report';

try {
    // 1. Total Stock Valuation across all active medicines & batches
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(b.quantity * m.purchase_price), 0) 
        FROM medicine_batches b 
        JOIN medicines m ON b.medicine_id = m.id 
        WHERE m.status = 'active'
    ");
    $totalStockValuation = (float)$stmt->fetchColumn();

    // Total Stock Units
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(b.quantity), 0) 
        FROM medicine_batches b 
        JOIN medicines m ON b.medicine_id = m.id 
        WHERE m.status = 'active'
    ");
    $totalStockUnits = (int)$stmt->fetchColumn();

    // 2. Low Stock Count
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM medicines m 
        WHERE m.status = 'active' 
        AND COALESCE((SELECT SUM(quantity) FROM medicine_batches WHERE medicine_id = m.id), 0) <= m.minimum_stock
    ");
    $lowStockCount = (int)$stmt->fetchColumn();

    // 3. Expired Count
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT medicine_id) 
        FROM medicine_batches 
        WHERE expiry_date < CURDATE() AND quantity > 0
    ");
    $expiredCount = (int)$stmt->fetchColumn();

    // 4. Near Expiry Count (Next 90 days)
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT medicine_id) 
        FROM medicine_batches 
        WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) 
          AND quantity > 0
    ");
    $nearExpiryCount = (int)$stmt->fetchColumn();

    // 5. Detailed Medicine Inventory List
    $stmt = $pdo->query("
        SELECT 
            m.id, m.name, m.generic_name, m.manufacturer, m.unit,
            m.purchase_price, m.selling_price, m.minimum_stock,
            c.name AS category_name,
            COALESCE(SUM(b.quantity), 0) AS total_stock,
            COALESCE(SUM(b.quantity * m.purchase_price), 0) AS stock_value,
            COUNT(b.id) AS batches_count
        FROM medicines m
        LEFT JOIN categories c ON m.category_id = c.id
        LEFT JOIN medicine_batches b ON m.id = b.medicine_id
        WHERE m.status = 'active'
        GROUP BY m.id, m.name, m.generic_name, m.manufacturer, m.unit, m.purchase_price, m.selling_price, m.minimum_stock, c.name
        ORDER BY m.name ASC
    ");
    $medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Inventory Report Query Error: " . $e->getMessage());
    set_flash('danger', 'An error occurred while generating the inventory report.');
    $totalStockValuation = 0;
    $totalStockUnits = $lowStockCount = $expiredCount = $nearExpiryCount = 0;
    $medicines = [];
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Controls -->
    <div class="card card-saas p-4 mb-4 d-print-none">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <h4 class="fw-bold text-navy mb-1"><i class="bi bi-boxes text-teal me-2"></i> Inventory Valuation & Stock Report</h4>
                <p class="text-muted small mb-0">Live real-time stock valuation and inventory health audit as of <strong class="text-navy"><?= date('F j, Y, g:i A') ?></strong></p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-teal btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Print Inventory Audit
                </button>
            </div>
        </div>
    </div>

    <!-- Print Only Header -->
    <div class="d-none d-print-block text-center border-bottom pb-3 mb-4">
        <h3 class="fw-bold mb-0"><?= htmlspecialchars(getSetting('pharmacy_name', APP_NAME)) ?></h3>
        <p class="text-muted small mb-1"><?= htmlspecialchars(getSetting('address', '')) ?> &bull; Phone: <?= htmlspecialchars(getSetting('phone', '')) ?></p>
        <h5 class="fw-bold text-uppercase mt-2">Current Inventory Valuation & Stock Audit</h5>
        <div class="small text-secondary">Generated on: <?= date('F j, Y, g:i A') ?></div>
    </div>

    <!-- Summary KPI Cards (4 Cards) -->
    <div class="row g-3 mb-4">
        <!-- Total Stock Valuation -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-success">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Stock Value (Cost)</div>
                <h4 class="fw-bold text-success mb-0"><?= format_currency($totalStockValuation) ?></h4>
                <div class="text-muted smaller mt-1"><?= number_format($totalStockUnits) ?> total units in stock</div>
            </div>
        </div>

        <!-- Low Stock Count -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-warning">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Low Stock Medicines</div>
                <h4 class="fw-bold text-warning-emphasis mb-0"><?= number_format($lowStockCount) ?></h4>
                <div class="text-muted smaller mt-1">At or below reorder threshold</div>
            </div>
        </div>

        <!-- Near Expiry Count -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-info">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Near Expiry (90 Days)</div>
                <h4 class="fw-bold text-navy mb-0"><?= number_format($nearExpiryCount) ?></h4>
                <div class="text-muted smaller mt-1">Expiring within 3 months</div>
            </div>
        </div>

        <!-- Expired Batches -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-danger">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Expired Medicines</div>
                <h4 class="fw-bold text-danger mb-0"><?= number_format($expiredCount) ?></h4>
                <div class="text-muted smaller mt-1">Require disposal / write-off</div>
            </div>
        </div>
    </div>

    <!-- Stock Status Table -->
    <div class="card card-saas">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-capsule text-teal me-2"></i> Current Stock Catalog & Valuation (<?= count($medicines) ?> Active Items)
            </h6>
        </div>
        <div class="card-body p-0">
            <?php if (empty($medicines)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-folder-x fs-1 text-secondary d-block mb-2"></i>
                    No active medicines found in the system.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2">#</th>
                                <th class="py-2">Medicine Details</th>
                                <th class="py-2">Category</th>
                                <th class="text-center py-2">Total Units</th>
                                <th class="text-center py-2">Min. Stock</th>
                                <th class="text-end py-2">Unit Cost</th>
                                <th class="text-end py-2">Retail Price</th>
                                <th class="text-end py-2">Valuation</th>
                                <th class="pe-3 py-2 text-end">Health Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($medicines as $idx => $m): 
                                $totalStock = (int)$m['total_stock'];
                                $minStock = (int)$m['minimum_stock'];
                            ?>
                                <tr>
                                    <td class="ps-3 text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-navy"><?= htmlspecialchars($m['name']) ?></div>
                                        <div class="text-muted smaller">
                                            <?= htmlspecialchars($m['generic_name'] ?? '') ?> &bull; <?= htmlspecialchars($m['manufacturer'] ?? '') ?>
                                        </div>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($m['category_name'] ?? 'General') ?></td>
                                    <td class="text-center fw-bold <?= ($totalStock === 0) ? 'text-danger' : (($totalStock <= $minStock) ? 'text-warning-emphasis' : 'text-navy') ?>">
                                        <?= number_format($totalStock) ?> <?= htmlspecialchars($m['unit'] ?? '') ?>
                                    </td>
                                    <td class="text-center text-muted"><?= $minStock ?></td>
                                    <td class="text-end text-muted"><?= format_currency($m['purchase_price']) ?></td>
                                    <td class="text-end text-navy fw-medium"><?= format_currency($m['selling_price']) ?></td>
                                    <td class="text-end fw-bold text-navy"><?= format_currency($m['stock_value']) ?></td>
                                    <td class="pe-3 text-end">
                                        <?php if ($totalStock === 0): ?>
                                            <span class="badge bg-danger">Out of Stock</span>
                                        <?php elseif ($totalStock <= $minStock): ?>
                                            <span class="badge bg-warning text-dark">Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Adequate</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light fw-bold text-navy border-top">
                            <tr>
                                <td colspan="3" class="ps-3 py-2 text-uppercase">Total Inventory Valuation</td>
                                <td class="text-center py-2"><?= number_format($totalStockUnits) ?></td>
                                <td colspan="3"></td>
                                <td class="text-end py-2 text-success fs-6"><?= format_currency($totalStockValuation) ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
