<?php
/**
 * Administrator Dashboard (Phase 6 Dynamic Upgrade)
 * Pharmacy Management System
 */

// Enforce role restriction for Administrator only
$allowed_roles = ['admin'];
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

$page_title = 'Admin Dashboard';
$current_page = 'dashboard';

$currentUser = current_user();

try {
    // 1. Today's Sales
    $stmt = $pdo->query("SELECT COALESCE(SUM(grand_total), 0) FROM sales WHERE DATE(sale_date) = CURDATE()");
    $todaySales = (float)$stmt->fetchColumn();

    // 2. Today's Purchases
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE purchase_date = CURDATE()");
    $todayPurchases = (float)$stmt->fetchColumn();

    // 3. Today's Estimated Profit (Revenue - Cost of Goods Sold)
    $stmt = $pdo->query("
        SELECT COALESCE(SUM(si.quantity * (si.unit_price - m.purchase_price)), 0) 
        FROM sale_items si 
        JOIN sales s ON si.sale_id = s.id 
        JOIN medicines m ON si.medicine_id = m.id 
        WHERE DATE(s.sale_date) = CURDATE()
    ");
    $todayProfit = (float)$stmt->fetchColumn();

    // 4. Total Active Medicines
    $stmt = $pdo->query("SELECT COUNT(*) FROM medicines WHERE status = 'active'");
    $totalMedicines = (int)$stmt->fetchColumn();

    // 5. Low Stock Medicines Count
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM medicines m 
        WHERE m.status = 'active' 
        AND COALESCE((SELECT SUM(quantity) FROM medicine_batches WHERE medicine_id = m.id), 0) <= m.minimum_stock
    ");
    $lowStockCount = (int)$stmt->fetchColumn();

    // 6. Expired Medicines Count
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT medicine_id) 
        FROM medicine_batches 
        WHERE expiry_date < CURDATE() AND quantity > 0
    ");
    $expiredCount = (int)$stmt->fetchColumn();

    // 7. Total Customers
    $stmt = $pdo->query("SELECT COUNT(*) FROM customers");
    $totalCustomers = (int)$stmt->fetchColumn();

    // 8. Total Active Suppliers
    $stmt = $pdo->query("SELECT COUNT(*) FROM suppliers WHERE status = 'active'");
    $totalSuppliers = (int)$stmt->fetchColumn();

    // 9. Recent Sales (Last 5)
    $stmt = $pdo->query("
        SELECT s.id, s.invoice_number, s.customer_name, s.grand_total, s.sale_date, u.full_name AS sold_by_name
        FROM sales s
        LEFT JOIN users u ON s.sold_by = u.id
        ORDER BY s.sale_date DESC
        LIMIT 5
    ");
    $recentSales = $stmt->fetchAll();

    // 10. Recent Purchases (Last 5)
    $stmt = $pdo->query("
        SELECT p.id, p.invoice_number, p.total_amount, p.purchase_date, s.supplier_name, s.company_name
        FROM purchases p
        LEFT JOIN suppliers s ON p.supplier_id = s.id
        ORDER BY p.purchase_date DESC, p.id DESC
        LIMIT 5
    ");
    $recentPurchases = $stmt->fetchAll();

    // 11. Low Stock Alert List (Top 5)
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

    // 12. Expiry Alert List (Top 5 Batches within 90 days)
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
    error_log("Admin Dashboard Query Error: " . $e->getMessage());
    $todaySales = $todayPurchases = $todayProfit = 0;
    $totalMedicines = $lowStockCount = $expiredCount = $totalCustomers = $totalSuppliers = 0;
    $recentSales = $recentPurchases = $lowStockList = $expiringBatches = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Welcome Header Card -->
    <div class="card card-saas p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <div class="p-3 bg-navy text-white rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                    <i class="bi bi-speedometer2 fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold text-navy mb-1">Welcome back, <?= htmlspecialchars($currentUser['full_name']) ?>!</h4>
                    <p class="text-muted small mb-0">System Executive Overview &bull; Logged in as <span class="badge role-badge role-badge-admin"><?= format_role($currentUser['role']) ?></span></p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border px-3 py-2">
                    <i class="bi bi-calendar3 me-1"></i> <?= date('l, F j, Y') ?>
                </span>
                <a href="<?= BASE_URL ?>admin/sales/sales.php" class="btn btn-sm btn-primary-custom">
                    <i class="bi bi-receipt me-1"></i> Sales Hub
                </a>
            </div>
        </div>
    </div>

    <!-- Primary KPI Metric Cards (8 Core Cards) -->
    <div class="row g-3 mb-4">
        <!-- Today's Sales -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Today's Sales</div>
                        <h4 class="fw-bold text-navy mb-0"><?= format_currency($todaySales) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-primary rounded-circle">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Purchases -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-info">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Today's Purchase</div>
                        <h4 class="fw-bold text-navy mb-0"><?= format_currency($todayPurchases) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-info rounded-circle">
                        <i class="bi bi-bag-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Profit -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-success">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Today's Profit (Est.)</div>
                        <h4 class="fw-bold text-success mb-0"><?= format_currency($todayProfit) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-success rounded-circle">
                        <i class="bi bi-graph-up-arrow fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Medicines -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-teal">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Active Medicines</div>
                        <h4 class="fw-bold text-navy mb-0"><?= number_format($totalMedicines) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-teal rounded-circle">
                        <i class="bi bi-capsule fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Alert Count -->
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
            <div class="card card-saas p-3 h-100 border-start border-4 border-secondary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Customers</div>
                        <h4 class="fw-bold text-navy mb-0"><?= number_format($totalCustomers) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-secondary rounded-circle">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Suppliers -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-dark">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Active Suppliers</div>
                        <h4 class="fw-bold text-navy mb-0"><?= number_format($totalSuppliers) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-dark rounded-circle">
                        <i class="bi bi-truck fs-4"></i>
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
                    <a href="<?= BASE_URL ?>admin/medicine/medicines.php" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.8rem;">
                        View All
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
                                        <th class="text-center py-2">Stock</th>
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
                    <a href="<?= BASE_URL ?>admin/medicine/batches.php" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.8rem;">
                        View Batches
                    </a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($expiringBatches)): ?>
                        <div class="text-center py-4 text-muted small">
                            <i class="bi bi-shield-check text-success fs-3 d-block mb-1"></i>
                            No medicine batches are expiring within the next 90 days.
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

    <!-- Recent Transactions Section (Sales & Purchases) -->
    <div class="row g-3">
        <!-- Recent Sales -->
        <div class="col-lg-6">
            <div class="card card-saas h-100">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-receipt text-teal me-2"></i> Recent Sales
                    </h6>
                    <a href="<?= BASE_URL ?>admin/sales/sales.php" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.8rem;">
                        View All
                    </a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentSales)): ?>
                        <div class="text-center py-4 text-muted small">No recent sales records found.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="bg-light text-secondary">
                                    <tr>
                                        <th class="ps-3 py-2">Invoice</th>
                                        <th class="py-2">Customer</th>
                                        <th class="py-2 text-end">Total</th>
                                        <th class="pe-3 py-2 text-end">Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentSales as $sale): ?>
                                        <tr>
                                            <td class="ps-3">
                                                <a href="<?= BASE_URL ?>admin/sales/invoice.php?id=<?= $sale['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
                                                    <?= htmlspecialchars($sale['invoice_number']) ?>
                                                </a>
                                            </td>
                                            <td class="text-muted"><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in') ?></td>
                                            <td class="text-end fw-bold text-navy"><?= format_currency($sale['grand_total']) ?></td>
                                            <td class="pe-3 text-end text-muted"><?= date('M d, h:i A', strtotime($sale['sale_date'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Purchases -->
        <div class="col-lg-6">
            <div class="card card-saas h-100">
                <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-cart-check text-info me-2"></i> Recent Purchases
                    </h6>
                    <a href="<?= BASE_URL ?>admin/purchase/purchases.php" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.8rem;">
                        View All
                    </a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentPurchases)): ?>
                        <div class="text-center py-4 text-muted small">No recent purchase records found.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="bg-light text-secondary">
                                    <tr>
                                        <th class="ps-3 py-2">Invoice</th>
                                        <th class="py-2">Supplier</th>
                                        <th class="py-2 text-end">Total</th>
                                        <th class="pe-3 py-2 text-end">Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentPurchases as $pur): ?>
                                        <tr>
                                            <td class="ps-3">
                                                <a href="<?= BASE_URL ?>admin/purchase/view_purchase.php?id=<?= $pur['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
                                                    <?= htmlspecialchars($pur['invoice_number']) ?>
                                                </a>
                                            </td>
                                            <td class="text-muted"><?= htmlspecialchars($pur['supplier_name']) ?></td>
                                            <td class="text-end fw-bold text-navy"><?= format_currency($pur['total_amount']) ?></td>
                                            <td class="pe-3 text-end text-muted"><?= date('M d, Y', strtotime($pur['purchase_date'])) ?></td>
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
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
