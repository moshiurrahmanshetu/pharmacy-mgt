<?php
/**
 * Pharmacist Dashboard (Phase 6 Dynamic Upgrade)
 * Pharmacy Management System
 */

// Enforce role restriction for Pharmacist only
$allowed_roles = ['pharmacist'];
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

$page_title = 'Pharmacist Dashboard';
$current_page = 'dashboard';

$currentUser = current_user();
$userId = (int)$currentUser['id'];

try {
    // 1. Total Active Medicines
    $stmt = $pdo->query("SELECT COUNT(*) FROM medicines WHERE status = 'active'");
    $totalMedicines = (int)$stmt->fetchColumn();

    // 2. Low Stock Count
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM medicines m 
        WHERE m.status = 'active' 
        AND COALESCE((SELECT SUM(quantity) FROM medicine_batches WHERE medicine_id = m.id), 0) <= m.minimum_stock
    ");
    $lowStockCount = (int)$stmt->fetchColumn();

    // 3. Expired Batches Count
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT medicine_id) 
        FROM medicine_batches 
        WHERE expiry_date < CURDATE() AND quantity > 0
    ");
    $expiredCount = (int)$stmt->fetchColumn();

    // 4. Total Registered Customers
    $stmt = $pdo->query("SELECT COUNT(*) FROM customers");
    $totalCustomers = (int)$stmt->fetchColumn();

    // 5. Recent Sales (Made by this Pharmacist Today)
    $stmt = $pdo->prepare("
        SELECT id, invoice_number, customer_name, grand_total, sale_date 
        FROM sales 
        WHERE sold_by = :uid AND DATE(sale_date) = CURDATE()
        ORDER BY sale_date DESC 
        LIMIT 5
    ");
    $stmt->execute([':uid' => $userId]);
    $myRecentSales = $stmt->fetchAll();

    // 6. Low Stock Alert List (Top 5)
    $stmt = $pdo->query("
        SELECT m.id, m.name, m.generic_name, m.minimum_stock, c.name AS category_name,
               COALESCE(SUM(b.quantity), 0) AS total_stock
        FROM medicines m
        LEFT JOIN categories c ON m.category_id = c.id
        LEFT JOIN medicine_batches b ON m.id = b.medicine_id
        WHERE m.status = 'active'
        GROUP BY m.id, m.name, m.generic_name, m.minimum_stock, c.name
        HAVING total_stock <= m.minimum_stock
        ORDER BY total_stock ASC, m.name ASC
        LIMIT 5
    ");
    $lowStockList = $stmt->fetchAll();

    // 7. Expiry Alert List (Top 5 Batches within 90 days)
    $stmt = $pdo->query("
        SELECT b.id, b.batch_number, b.expiry_date, b.quantity, m.name AS medicine_name
        FROM medicine_batches b
        JOIN medicines m ON b.medicine_id = m.id
        WHERE b.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
          AND b.quantity > 0
        ORDER BY b.expiry_date ASC
        LIMIT 5
    ");
    $expiringBatches = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Pharmacist Dashboard Query Error: " . $e->getMessage());
    $totalMedicines = $lowStockCount = $expiredCount = $totalCustomers = 0;
    $myRecentSales = $lowStockList = $expiringBatches = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Welcome Header Card -->
    <div class="card card-saas p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <div class="p-3 bg-teal text-white rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-capsule fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold text-navy mb-1">Welcome back, <?= htmlspecialchars($currentUser['full_name']) ?>!</h4>
                    <p class="text-muted small mb-0">Clinical & Dispensary Station &bull; Logged in as <span class="badge role-badge role-badge-pharmacist"><?= format_role($currentUser['role']) ?></span></p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border px-3 py-2">
                    <i class="bi bi-calendar3 me-1"></i> <?= date('l, F j, Y') ?>
                </span>
                <a href="<?= BASE_URL ?>pharmacist/pos/pos.php" class="btn btn-sm btn-teal">
                    <i class="bi bi-calculator me-1"></i> Open POS Terminal
                </a>
            </div>
        </div>
    </div>

    <!-- Summary KPI Metric Cards (Pharmacist Relevant) -->
    <div class="row g-3 mb-4">
        <!-- Total Active Medicines -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-teal">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Medicines</div>
                        <h4 class="fw-bold text-navy mb-0"><?= number_format($totalMedicines) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-teal rounded-circle">
                        <i class="bi bi-capsule fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Items -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-warning">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Low Stock Items</div>
                        <h4 class="fw-bold text-warning-emphasis mb-0"><?= number_format($lowStockCount) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-warning rounded-circle">
                        <i class="bi bi-exclamation-triangle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Expired Batches -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-danger">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Expired Medicines</div>
                        <h4 class="fw-bold text-danger mb-0"><?= number_format($expiredCount) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-danger rounded-circle">
                        <i class="bi bi-calendar-x fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Customers -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Patients/Customers</div>
                        <h4 class="fw-bold text-navy mb-0"><?= number_format($totalCustomers) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-primary rounded-circle">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert Lists Section (Low Stock & Expiry Batches) -->
    <div class="row g-3 mb-4">
        <!-- Low Stock Alerts -->
        <div class="col-lg-6">
            <div class="card card-saas h-100">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-exclamation-triangle text-warning me-2"></i> Low Stock Medicines
                    </h6>
                    <a href="<?= BASE_URL ?>pharmacist/medicine/medicines.php" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.8rem;">
                        View Medicines
                    </a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($lowStockList)): ?>
                        <div class="text-center py-4 text-muted small">
                            <i class="bi bi-check2-circle text-success fs-3 d-block mb-1"></i>
                            All inventory items are currently well-stocked.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="bg-light text-secondary">
                                    <tr>
                                        <th class="ps-3 py-2">Medicine</th>
                                        <th class="py-2">Category</th>
                                        <th class="text-center py-2">Current</th>
                                        <th class="text-center py-2">Min. Stock</th>
                                        <th class="text-end pe-3 py-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lowStockList as $med): ?>
                                        <tr>
                                            <td class="ps-3 fw-medium text-navy">
                                                <?= htmlspecialchars($med['name']) ?>
                                            </td>
                                            <td class="text-muted"><?= htmlspecialchars($med['category_name'] ?? 'General') ?></td>
                                            <td class="text-center fw-bold <?= ((int)$med['total_stock'] === 0) ? 'text-danger' : 'text-warning-emphasis' ?>">
                                                <?= (int)$med['total_stock'] ?>
                                            </td>
                                            <td class="text-center text-muted"><?= (int)$med['minimum_stock'] ?></td>
                                            <td class="text-end pe-3">
                                                <?php if ((int)$med['total_stock'] === 0): ?>
                                                    <span class="badge bg-danger">Out of Stock</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Low Stock</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Expiry Alerts -->
        <div class="col-lg-6">
            <div class="card card-saas h-100">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-calendar-event text-danger me-2"></i> Expiry Alerts (Next 90 Days)
                    </h6>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($expiringBatches)): ?>
                        <div class="text-center py-4 text-muted small">
                            <i class="bi bi-shield-check text-success fs-3 d-block mb-1"></i>
                            No medicine batches expiring in the next 90 days.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="bg-light text-secondary">
                                    <tr>
                                        <th class="ps-3 py-2">Medicine</th>
                                        <th class="py-2">Batch No.</th>
                                        <th class="py-2">Expiry Date</th>
                                        <th class="text-center py-2">Qty</th>
                                        <th class="text-end pe-3 py-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($expiringBatches as $batch): 
                                        $expStatus = getBatchExpiryStatus($batch['expiry_date']);
                                    ?>
                                        <tr>
                                            <td class="ps-3 fw-medium text-navy">
                                                <?= htmlspecialchars($batch['medicine_name']) ?>
                                            </td>
                                            <td>
                                                <code class="font-monospace-sm text-secondary"><?= htmlspecialchars($batch['batch_number']) ?></code>
                                            </td>
                                            <td class="text-muted"><?= date('M d, Y', strtotime($batch['expiry_date'])) ?></td>
                                            <td class="text-center fw-bold text-navy"><?= (int)$batch['quantity'] ?></td>
                                            <td class="text-end pe-3">
                                                <span class="badge bg-<?= $expStatus['badge'] ?>">
                                                    <?= $expStatus['label'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- My Recent Sales Today -->
    <div class="card card-saas">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-clock-history text-teal me-2"></i> My Sales Transactions (Today)
            </h6>
            <a href="<?= BASE_URL ?>pharmacist/pos/sales_history.php" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.8rem;">
                Full Sales History
            </a>
        </div>
        <div class="card-body p-0">
            <?php if (empty($myRecentSales)): ?>
                <div class="text-center py-4 text-muted small">
                    <i class="bi bi-receipt text-secondary fs-3 d-block mb-1"></i>
                    You haven't recorded any sales yet today.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2">Invoice #</th>
                                <th class="py-2">Customer</th>
                                <th class="py-2 text-end">Total</th>
                                <th class="py-2 text-end">Time</th>
                                <th class="pe-3 py-2 text-end">Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($myRecentSales as $sale): ?>
                                <tr>
                                    <td class="ps-3">
                                        <a href="<?= BASE_URL ?>pharmacist/pos/invoice.php?id=<?= $sale['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
                                            <?= htmlspecialchars($sale['invoice_number']) ?>
                                        </a>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?></td>
                                    <td class="text-end fw-bold text-navy"><?= format_currency($sale['grand_total']) ?></td>
                                    <td class="text-end text-muted"><?= date('h:i A', strtotime($sale['sale_date'])) ?></td>
                                    <td class="pe-3 text-end">
                                        <a href="<?= BASE_URL ?>pharmacist/pos/invoice.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                            <i class="bi bi-printer me-1"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
