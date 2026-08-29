<?php
/**
 * Cashier Dashboard (Phase 6 Dynamic Upgrade)
 * Pharmacy Management System
 */

// Enforce role restriction for Cashier only
$allowed_roles = ['cashier'];
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/db.php';

$page_title = 'Cashier Dashboard';
$current_page = 'dashboard';

$currentUser = current_user();
$userId = (int)$currentUser['id'];

try {
    // 1. Today's Sales (This Cashier Only)
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(grand_total), 0) 
        FROM sales 
        WHERE sold_by = :uid AND DATE(sale_date) = CURDATE()
    ");
    $stmt->execute([':uid' => $userId]);
    $myTodaySales = (float)$stmt->fetchColumn();

    // 2. Today's Transactions Count (This Cashier Only)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM sales 
        WHERE sold_by = :uid AND DATE(sale_date) = CURDATE()
    ");
    $stmt->execute([':uid' => $userId]);
    $myTodayTxCount = (int)$stmt->fetchColumn();

    // 3. Total Registered Customers
    $stmt = $pdo->query("SELECT COUNT(*) FROM customers");
    $totalCustomers = (int)$stmt->fetchColumn();

    // 4. Recent Sales (This Cashier's Last 5 Sales)
    $stmt = $pdo->prepare("
        SELECT id, invoice_number, customer_name, grand_total, sale_date 
        FROM sales 
        WHERE sold_by = :uid 
        ORDER BY sale_date DESC 
        LIMIT 5
    ");
    $stmt->execute([':uid' => $userId]);
    $recentSales = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Cashier Dashboard Query Error: " . $e->getMessage());
    $myTodaySales = 0;
    $myTodayTxCount = $totalCustomers = 0;
    $recentSales = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Welcome Header Card -->
    <div class="card card-saas p-3 p-md-4 mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <div class="p-3 text-white rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; background-color: #0284c7;">
                    <i class="bi bi-cart4 fs-4"></i>
                </div>
                <div>
                    <h4 class="fw-bold text-navy mb-1">Welcome, <?= htmlspecialchars($currentUser['full_name']) ?>!</h4>
                    <p class="text-muted small mb-0">POS Terminal Station &bull; Logged in as <span class="badge role-badge role-badge-cashier"><?= format_role($currentUser['role']) ?></span></p>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border px-3 py-2">
                    <i class="bi bi-calendar3 me-1"></i> <?= date('l, F j, Y') ?>
                </span>
                <a href="<?= BASE_URL ?>cashier/pos/pos.php" class="btn btn-sm btn-primary-custom" style="background-color: #0284c7; border-color: #0284c7;">
                    <i class="bi bi-calculator me-1"></i> Start New Sale
                </a>
            </div>
        </div>
    </div>

    <!-- Summary KPI Metric Cards (Cashier Scope) -->
    <div class="row g-3 mb-4">
        <!-- Today's Sales -->
        <div class="col-md-4">
            <div class="card card-saas p-3 h-100 border-start border-4 border-primary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">My Today's Sales</div>
                        <h4 class="fw-bold text-navy mb-0"><?= format_currency($myTodaySales) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-primary rounded-circle">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Transactions Count -->
        <div class="col-md-4">
            <div class="card card-saas p-3 h-100 border-start border-4 border-info">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Today's Transactions</div>
                        <h4 class="fw-bold text-navy mb-0"><?= number_format($myTodayTxCount) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-info rounded-circle">
                        <i class="bi bi-receipt-cutoff fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Customers Registry -->
        <div class="col-md-4">
            <div class="card card-saas p-3 h-100 border-start border-4 border-secondary">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted smaller text-uppercase fw-semibold mb-1">Customer Registry</div>
                        <h4 class="fw-bold text-navy mb-0"><?= number_format($totalCustomers) ?></h4>
                    </div>
                    <div class="p-2 bg-light text-secondary rounded-circle">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Action Shortcuts -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card card-saas p-3 h-100 bg-light border-0">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-bold text-navy mb-1"><i class="bi bi-upc-scan text-teal me-2"></i> Fast POS Checkout</h6>
                        <p class="text-muted small mb-0">Launch barcode & search POS checkout terminal</p>
                    </div>
                    <a href="<?= BASE_URL ?>cashier/pos/pos.php" class="btn btn-teal btn-sm">
                        Open POS
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card card-saas p-3 h-100 bg-light border-0">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="fw-bold text-navy mb-1"><i class="bi bi-person-plus text-primary me-2"></i> Customer Management</h6>
                        <p class="text-muted small mb-0">Browse and register customer profiles</p>
                    </div>
                    <a href="<?= BASE_URL ?>cashier/customer/customers.php" class="btn btn-outline-secondary btn-sm">
                        Customers
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- My Recent Sales Table -->
    <div class="card card-saas">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-clock-history text-teal me-2"></i> My Recent Transactions
            </h6>
            <a href="<?= BASE_URL ?>cashier/pos/sales_history.php" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.8rem;">
                Full Sales History
            </a>
        </div>
        <div class="card-body p-0">
            <?php if (empty($recentSales)): ?>
                <div class="text-center py-4 text-muted small">
                    <i class="bi bi-receipt text-secondary fs-3 d-block mb-1"></i>
                    No sales recorded yet. Click "Start New Sale" to begin billing.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2">Invoice #</th>
                                <th class="py-2">Customer</th>
                                <th class="py-2 text-end">Total Amount</th>
                                <th class="py-2 text-end">Date & Time</th>
                                <th class="pe-3 py-2 text-end">Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentSales as $sale): ?>
                                <tr>
                                    <td class="ps-3">
                                        <a href="<?= BASE_URL ?>cashier/pos/invoice.php?id=<?= $sale['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
                                            <?= htmlspecialchars($sale['invoice_number']) ?>
                                        </a>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?></td>
                                    <td class="text-end fw-bold text-navy"><?= format_currency($sale['grand_total']) ?></td>
                                    <td class="text-end text-muted"><?= date('M d, Y h:i A', strtotime($sale['sale_date'])) ?></td>
                                    <td class="pe-3 text-end">
                                        <a href="<?= BASE_URL ?>cashier/pos/invoice.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-secondary py-0 px-2">
                                            <i class="bi bi-printer me-1"></i> Receipt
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
