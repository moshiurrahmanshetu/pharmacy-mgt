<?php
/**
 * Sales Report with Date Filtering & Print Export
 * Pharmacy Management System - Phase 6
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';

$page_title = 'Sales Report';
$current_page = 'sales_report';

// Determine Date Range & Presets
$preset = $_GET['preset'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

if ($preset === 'today') {
    $dateFrom = date('Y-m-d');
    $dateTo = date('Y-m-d');
} elseif ($preset === 'yesterday') {
    $dateFrom = date('Y-m-d', strtotime('-1 day'));
    $dateTo = date('Y-m-d', strtotime('-1 day'));
} elseif ($preset === 'this_week') {
    $dateFrom = date('Y-m-d', strtotime('monday this week'));
    $dateTo = date('Y-m-d');
} elseif ($preset === 'this_month' || (empty($dateFrom) && empty($dateTo))) {
    $preset = 'this_month';
    $dateFrom = date('Y-m-01');
    $dateTo = date('Y-m-t');
}

// Fetch Summary Metrics and Detailed Records via Prepared Statements
try {
    // 1. Summary Aggregates
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_invoices,
            COALESCE(SUM(subtotal), 0) AS total_subtotal,
            COALESCE(SUM(discount), 0) AS total_discount,
            COALESCE(SUM(grand_total), 0) AS total_sales,
            COALESCE(SUM(paid_amount), 0) AS total_paid,
            COALESCE(SUM(due_amount), 0) AS total_due
        FROM sales
        WHERE DATE(sale_date) BETWEEN :from AND :to
    ");
    $stmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // 2. Line List of Invoices
    $stmt = $pdo->prepare("
        SELECT 
            s.id, s.invoice_number, s.customer_name, s.customer_phone,
            s.subtotal, s.discount, s.grand_total, s.paid_amount, s.due_amount,
            s.sale_date, u.full_name AS sold_by_name
        FROM sales s
        LEFT JOIN users u ON s.sold_by = u.id
        WHERE DATE(s.sale_date) BETWEEN :from AND :to
        ORDER BY s.sale_date DESC, s.id DESC
    ");
    $stmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
    $salesList = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Sales Report Query Error: " . $e->getMessage());
    set_flash('danger', 'An error occurred while loading sales report data.');
    $summary = [
        'total_invoices' => 0, 'total_subtotal' => 0, 'total_discount' => 0,
        'total_sales' => 0, 'total_paid' => 0, 'total_due' => 0
    ];
    $salesList = [];
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Report Header & Controls -->
    <div class="card card-saas p-4 mb-4 d-print-none">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
            <div>
                <h4 class="fw-bold text-navy mb-1"><i class="bi bi-receipt text-teal me-2"></i> Sales Summary Report</h4>
                <p class="text-muted small mb-0">Period: <strong class="text-navy"><?= date('M d, Y', strtotime($dateFrom)) ?></strong> to <strong class="text-navy"><?= date('M d, Y', strtotime($dateTo)) ?></strong></p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-teal btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Print Report
                </button>
            </div>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="" class="row g-2 align-items-center">
            <div class="col-auto">
                <div class="btn-group btn-group-sm" role="group">
                    <a href="?preset=today" class="btn btn-outline-secondary <?= ($preset === 'today') ? 'active' : '' ?>">Today</a>
                    <a href="?preset=yesterday" class="btn btn-outline-secondary <?= ($preset === 'yesterday') ? 'active' : '' ?>">Yesterday</a>
                    <a href="?preset=this_week" class="btn btn-outline-secondary <?= ($preset === 'this_week') ? 'active' : '' ?>">This Week</a>
                    <a href="?preset=this_month" class="btn btn-outline-secondary <?= ($preset === 'this_month') ? 'active' : '' ?>">This Month</a>
                </div>
            </div>
            <div class="col-auto">
                <span class="text-muted small">or custom:</span>
            </div>
            <div class="col-auto">
                <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>" class="form-control form-control-sm" required>
            </div>
            <div class="col-auto">
                <span class="text-muted small">to</span>
            </div>
            <div class="col-auto">
                <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>" class="form-control form-control-sm" required>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-sm btn-primary-custom">
                    <i class="bi bi-funnel me-1"></i> Apply Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Print Only Header -->
    <div class="d-none d-print-block text-center border-bottom pb-3 mb-4">
        <h3 class="fw-bold mb-0"><?= htmlspecialchars(getSetting('pharmacy_name', APP_NAME)) ?></h3>
        <p class="text-muted small mb-1"><?= htmlspecialchars(getSetting('address', '')) ?> &bull; Phone: <?= htmlspecialchars(getSetting('phone', '')) ?></p>
        <h5 class="fw-bold text-uppercase mt-2">Sales Report</h5>
        <div class="small text-secondary">Period: <?= date('M d, Y', strtotime($dateFrom)) ?> &mdash; <?= date('M d, Y', strtotime($dateTo)) ?></div>
    </div>

    <!-- Summary KPI Cards (4 Cards) -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-primary">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Sales Revenue</div>
                <h4 class="fw-bold text-navy mb-0"><?= format_currency($summary['total_sales']) ?></h4>
                <div class="text-muted smaller mt-1"><?= number_format($summary['total_invoices']) ?> invoice(s) generated</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-info">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Discount Given</div>
                <h4 class="fw-bold text-navy mb-0"><?= format_currency($summary['total_discount']) ?></h4>
                <div class="text-muted smaller mt-1">Gross Subtotal: <?= format_currency($summary['total_subtotal']) ?></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-success">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Cash Received</div>
                <h4 class="fw-bold text-success mb-0"><?= format_currency($summary['total_paid']) ?></h4>
                <div class="text-muted smaller mt-1">Paid balance to date</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-danger">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Due Balance</div>
                <h4 class="fw-bold text-danger mb-0"><?= format_currency($summary['total_due']) ?></h4>
                <div class="text-muted smaller mt-1">Receivables outstanding</div>
            </div>
        </div>
    </div>

    <!-- Sales Detailed Table -->
    <div class="card card-saas">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-table text-teal me-2"></i> Detailed Sales Transactions (<?= count($salesList) ?>)
            </h6>
        </div>
        <div class="card-body p-0">
            <?php if (empty($salesList)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-folder-x fs-1 text-secondary d-block mb-2"></i>
                    No sales recorded for the selected date range.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2">Invoice #</th>
                                <th class="py-2">Date & Time</th>
                                <th class="py-2">Customer</th>
                                <th class="py-2">Sold By</th>
                                <th class="text-end py-2">Subtotal</th>
                                <th class="text-end py-2">Discount</th>
                                <th class="text-end py-2">Grand Total</th>
                                <th class="text-end py-2">Paid</th>
                                <th class="text-end py-2">Due</th>
                                <th class="pe-3 py-2 text-center d-print-none">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salesList as $sale): ?>
                                <tr>
                                    <td class="ps-3">
                                        <a href="<?= BASE_URL ?>admin/sales/invoice.php?id=<?= $sale['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
                                            <?= htmlspecialchars($sale['invoice_number']) ?>
                                        </a>
                                    </td>
                                    <td class="text-muted"><?= date('M d, Y h:i A', strtotime($sale['sale_date'])) ?></td>
                                    <td class="text-navy fw-medium"><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($sale['sold_by_name'] ?? 'Staff') ?></td>
                                    <td class="text-end text-muted"><?= format_currency($sale['subtotal']) ?></td>
                                    <td class="text-end text-danger"><?= ((float)$sale['discount'] > 0) ? '-' . format_currency($sale['discount']) : '-' ?></td>
                                    <td class="text-end fw-bold text-navy"><?= format_currency($sale['grand_total']) ?></td>
                                    <td class="text-end text-success fw-medium"><?= format_currency($sale['paid_amount']) ?></td>
                                    <td class="text-end <?= ((float)$sale['due_amount'] > 0) ? 'text-danger fw-bold' : 'text-muted' ?>">
                                        <?= format_currency($sale['due_amount']) ?>
                                    </td>
                                    <td class="pe-3 text-center d-print-none">
                                        <a href="<?= BASE_URL ?>admin/sales/invoice.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" title="View Invoice">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light fw-bold text-navy border-top">
                            <tr>
                                <td colspan="4" class="ps-3 py-2 text-uppercase">Totals</td>
                                <td class="text-end py-2"><?= format_currency($summary['total_subtotal']) ?></td>
                                <td class="text-end py-2 text-danger"><?= format_currency($summary['total_discount']) ?></td>
                                <td class="text-end py-2"><?= format_currency($summary['total_sales']) ?></td>
                                <td class="text-end py-2 text-success"><?= format_currency($summary['total_paid']) ?></td>
                                <td class="text-end py-2 text-danger"><?= format_currency($summary['total_due']) ?></td>
                                <td class="d-print-none"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
