<?php
/**
 * Purchase Report with Supplier Breakdown & Date Filtering
 * Pharmacy Management System - Phase 6
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';

$page_title = 'Purchase Report';
$current_page = 'purchase_report';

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

// Fetch Purchases and Aggregates
try {
    // 1. Overall Summary Totals
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_invoices,
            COALESCE(SUM(total_amount), 0) AS total_purchases,
            COALESCE(SUM(paid_amount), 0) AS total_paid,
            COALESCE(SUM(due_amount), 0) AS total_due
        FROM purchases
        WHERE purchase_date BETWEEN :from AND :to
    ");
    $stmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // 2. All Purchase Invoices in Range
    $stmt = $pdo->prepare("
        SELECT 
            p.id, p.invoice_number, p.purchase_date, p.total_amount, p.paid_amount, p.due_amount,
            s.supplier_name, s.company_name, u.full_name AS created_by_name
        FROM purchases p
        LEFT JOIN suppliers s ON p.supplier_id = s.id
        LEFT JOIN users u ON p.created_by = u.id
        WHERE p.purchase_date BETWEEN :from AND :to
        ORDER BY p.purchase_date DESC, p.id DESC
    ");
    $stmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
    $purchaseList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Supplier-wise Grouped Breakdown
    $stmt = $pdo->prepare("
        SELECT 
            s.id AS supplier_id, s.supplier_name, s.company_name, s.phone,
            COUNT(p.id) AS invoices_count,
            COALESCE(SUM(p.total_amount), 0) AS supplier_total,
            COALESCE(SUM(p.paid_amount), 0) AS supplier_paid,
            COALESCE(SUM(p.due_amount), 0) AS supplier_due
        FROM purchases p
        JOIN suppliers s ON p.supplier_id = s.id
        WHERE p.purchase_date BETWEEN :from AND :to
        GROUP BY s.id, s.supplier_name, s.company_name, s.phone
        ORDER BY supplier_total DESC
    ");
    $stmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
    $supplierBreakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Purchase Report Query Error: " . $e->getMessage());
    set_flash('danger', 'An error occurred while loading purchase report data.');
    $summary = ['total_invoices' => 0, 'total_purchases' => 0, 'total_paid' => 0, 'total_due' => 0];
    $purchaseList = $supplierBreakdown = [];
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Report Header & Controls -->
    <div class="card card-saas p-4 mb-4 d-print-none">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
            <div>
                <h4 class="fw-bold text-navy mb-1"><i class="bi bi-cart-check text-info me-2"></i> Purchase & Procurement Report</h4>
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
        <h5 class="fw-bold text-uppercase mt-2">Purchase & Procurement Report</h5>
        <div class="small text-secondary">Period: <?= date('M d, Y', strtotime($dateFrom)) ?> &mdash; <?= date('M d, Y', strtotime($dateTo)) ?></div>
    </div>

    <!-- Summary KPI Cards (3 Cards) -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-saas p-3 h-100 border-start border-4 border-info">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Procurement Amount</div>
                <h4 class="fw-bold text-navy mb-0"><?= format_currency($summary['total_purchases']) ?></h4>
                <div class="text-muted smaller mt-1"><?= number_format($summary['total_invoices']) ?> purchase invoice(s)</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-saas p-3 h-100 border-start border-4 border-success">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Amount Paid</div>
                <h4 class="fw-bold text-success mb-0"><?= format_currency($summary['total_paid']) ?></h4>
                <div class="text-muted smaller mt-1">Disbursed to suppliers</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-saas p-3 h-100 border-start border-4 border-danger">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Supplier Due</div>
                <h4 class="fw-bold text-danger mb-0"><?= format_currency($summary['total_due']) ?></h4>
                <div class="text-muted smaller mt-1">Accounts payable pending</div>
            </div>
        </div>
    </div>

    <!-- Purchase Invoices Table -->
    <div class="card card-saas mb-4">
        <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between border-bottom">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-receipt text-teal me-2"></i> Purchase Invoices (<?= count($purchaseList) ?>)
            </h6>
        </div>
        <div class="card-body p-0">
            <?php if (empty($purchaseList)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-folder-x fs-1 text-secondary d-block mb-2"></i>
                    No purchase records found for the selected date range.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2">Invoice #</th>
                                <th class="py-2">Purchase Date</th>
                                <th class="py-2">Supplier Name</th>
                                <th class="py-2">Created By</th>
                                <th class="text-end py-2">Total Amount</th>
                                <th class="text-end py-2">Paid</th>
                                <th class="text-end py-2">Due</th>
                                <th class="pe-3 py-2 text-center d-print-none">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($purchaseList as $pur): ?>
                                <tr>
                                    <td class="ps-3">
                                        <a href="<?= BASE_URL ?>admin/purchase/view_purchase.php?id=<?= $pur['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
                                            <?= htmlspecialchars($pur['invoice_number']) ?>
                                        </a>
                                    </td>
                                    <td class="text-muted"><?= date('M d, Y', strtotime($pur['purchase_date'])) ?></td>
                                    <td>
                                        <div class="fw-medium text-navy"><?= htmlspecialchars($pur['supplier_name']) ?></div>
                                        <?php if (!empty($pur['company_name'])): ?>
                                            <div class="text-muted smaller"><?= htmlspecialchars($pur['company_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($pur['created_by_name'] ?? 'Admin') ?></td>
                                    <td class="text-end fw-bold text-navy"><?= format_currency($pur['total_amount']) ?></td>
                                    <td class="text-end text-success fw-medium"><?= format_currency($pur['paid_amount']) ?></td>
                                    <td class="text-end <?= ((float)$pur['due_amount'] > 0) ? 'text-danger fw-bold' : 'text-muted' ?>">
                                        <?= format_currency($pur['due_amount']) ?>
                                    </td>
                                    <td class="pe-3 text-center d-print-none">
                                        <a href="<?= BASE_URL ?>admin/purchase/view_purchase.php?id=<?= $pur['id'] ?>" class="btn btn-sm btn-outline-secondary py-0 px-2" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light fw-bold text-navy border-top">
                            <tr>
                                <td colspan="4" class="ps-3 py-2 text-uppercase">Totals</td>
                                <td class="text-end py-2"><?= format_currency($summary['total_purchases']) ?></td>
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

    <!-- Supplier-Wise Grouped Breakdown Table -->
    <div class="card card-saas">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-truck text-info me-2"></i> Supplier-wise Procurement Summary
            </h6>
        </div>
        <div class="card-body p-0">
            <?php if (empty($supplierBreakdown)): ?>
                <div class="text-center py-4 text-muted small">No supplier breakdown available.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2">Supplier / Distributor</th>
                                <th class="py-2">Contact</th>
                                <th class="text-center py-2">Invoices Count</th>
                                <th class="text-end py-2">Total Purchases</th>
                                <th class="text-end py-2">Total Paid</th>
                                <th class="pe-3 text-end py-2">Outstanding Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($supplierBreakdown as $sup): ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-navy"><?= htmlspecialchars($sup['supplier_name']) ?></div>
                                        <div class="text-muted smaller"><?= htmlspecialchars($sup['company_name'] ?? '') ?></div>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($sup['phone'] ?? '-') ?></td>
                                    <td class="text-center fw-medium text-navy"><?= (int)$sup['invoices_count'] ?></td>
                                    <td class="text-end fw-bold text-navy"><?= format_currency($sup['supplier_total']) ?></td>
                                    <td class="text-end text-success"><?= format_currency($sup['supplier_paid']) ?></td>
                                    <td class="pe-3 text-end <?= ((float)$sup['supplier_due'] > 0) ? 'text-danger fw-bold' : 'text-muted' ?>">
                                        <?= format_currency($sup['supplier_due']) ?>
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
