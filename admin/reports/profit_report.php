<?php
/**
 * Profit & Margins Report with Date Filtering & Top Medicines
 * Pharmacy Management System - Phase 6
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';

$page_title = 'Gross Profit & Margins Report';
$current_page = 'profit_report';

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

try {
    // 1. Summary Aggregates
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(SUM(si.quantity * si.unit_price), 0) AS total_revenue,
            COALESCE(SUM(si.quantity * m.purchase_price), 0) AS total_cogs,
            COALESCE(SUM(si.quantity * (si.unit_price - m.purchase_price)), 0) AS total_profit
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        JOIN medicines m ON si.medicine_id = m.id
        WHERE DATE(s.sale_date) BETWEEN :from AND :to
    ");
    $stmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalRevenue = (float)$summary['total_revenue'];
    $totalCogs = (float)$summary['total_cogs'];
    $totalProfit = (float)$summary['total_profit'];
    $profitMargin = ($totalRevenue > 0) ? ($totalProfit / $totalRevenue) * 100 : 0.00;

    // 2. Date-wise Profit Breakdown
    $stmt = $pdo->prepare("
        SELECT 
            DATE(s.sale_date) AS sale_day,
            COUNT(DISTINCT s.id) AS invoices_count,
            COALESCE(SUM(si.quantity * si.unit_price), 0) AS day_revenue,
            COALESCE(SUM(si.quantity * m.purchase_price), 0) AS day_cogs,
            COALESCE(SUM(si.quantity * (si.unit_price - m.purchase_price)), 0) AS day_profit
        FROM sales s
        JOIN sale_items si ON s.id = si.sale_id
        JOIN medicines m ON si.medicine_id = m.id
        WHERE DATE(s.sale_date) BETWEEN :from AND :to
        GROUP BY DATE(s.sale_date)
        ORDER BY sale_day DESC
    ");
    $stmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
    $dailyProfits = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Medicine-wise Profit Breakdown (Top 20)
    $stmt = $pdo->prepare("
        SELECT 
            m.id, m.name, m.generic_name,
            COALESCE(SUM(si.quantity), 0) AS total_qty_sold,
            COALESCE(SUM(si.quantity * si.unit_price), 0) AS med_revenue,
            COALESCE(SUM(si.quantity * m.purchase_price), 0) AS med_cogs,
            COALESCE(SUM(si.quantity * (si.unit_price - m.purchase_price)), 0) AS med_profit
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        JOIN medicines m ON si.medicine_id = m.id
        WHERE DATE(s.sale_date) BETWEEN :from AND :to
        GROUP BY m.id, m.name, m.generic_name
        ORDER BY med_profit DESC
        LIMIT 20
    ");
    $stmt->execute([':from' => $dateFrom, ':to' => $dateTo]);
    $topMedicines = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Profit Report Query Error: " . $e->getMessage());
    set_flash('danger', 'An error occurred while calculating profit metrics.');
    $totalRevenue = $totalCogs = $totalProfit = $profitMargin = 0;
    $dailyProfits = $topMedicines = [];
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Report Controls & Date Filter -->
    <div class="card card-saas p-4 mb-4 d-print-none">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
            <div>
                <h4 class="fw-bold text-navy mb-1"><i class="bi bi-graph-up-arrow text-success me-2"></i> Profit & Margin Analysis</h4>
                <p class="text-muted small mb-0">Period: <strong class="text-navy"><?= date('M d, Y', strtotime($dateFrom)) ?></strong> to <strong class="text-navy"><?= date('M d, Y', strtotime($dateTo)) ?></strong></p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-teal btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i> Print Profit Report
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
                    <i class="bi bi-funnel me-1"></i> Calculate Profit
                </button>
            </div>
        </form>
    </div>

    <!-- Print Only Header -->
    <div class="d-none d-print-block text-center border-bottom pb-3 mb-4">
        <h3 class="fw-bold mb-0"><?= htmlspecialchars(getSetting('pharmacy_name', APP_NAME)) ?></h3>
        <p class="text-muted small mb-1"><?= htmlspecialchars(getSetting('address', '')) ?> &bull; Phone: <?= htmlspecialchars(getSetting('phone', '')) ?></p>
        <h5 class="fw-bold text-uppercase mt-2">Gross Profit & Margin Report</h5>
        <div class="small text-secondary">Period: <?= date('M d, Y', strtotime($dateFrom)) ?> &mdash; <?= date('M d, Y', strtotime($dateTo)) ?></div>
    </div>

    <!-- Summary KPI Cards (4 Cards) -->
    <div class="row g-3 mb-4">
        <!-- Total Sales Revenue -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-primary">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Total Sales Revenue</div>
                <h4 class="fw-bold text-navy mb-0"><?= format_currency($totalRevenue) ?></h4>
                <div class="text-muted smaller mt-1">Item retail subtotal volume</div>
            </div>
        </div>

        <!-- Total COGS -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-secondary">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Cost of Goods Sold (COGS)</div>
                <h4 class="fw-bold text-navy mb-0"><?= format_currency($totalCogs) ?></h4>
                <div class="text-muted smaller mt-1">Wholesale medicine cost base</div>
            </div>
        </div>

        <!-- Total Gross Profit -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-success">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Gross Profit</div>
                <h4 class="fw-bold text-success mb-0"><?= format_currency($totalProfit) ?></h4>
                <div class="text-muted smaller mt-1">Net gross margin earned</div>
            </div>
        </div>

        <!-- Overall Profit Margin -->
        <div class="col-sm-6 col-xl-3">
            <div class="card card-saas p-3 h-100 border-start border-4 border-teal">
                <div class="text-muted smaller text-uppercase fw-semibold mb-1">Profit Margin %</div>
                <h4 class="fw-bold text-teal mb-0"><?= number_format($profitMargin, 2) ?>%</h4>
                <div class="text-muted smaller mt-1">Margin on sales volume</div>
            </div>
        </div>
    </div>

    <!-- Date-Wise Profit Table -->
    <div class="card card-saas mb-4">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-calendar3 text-teal me-2"></i> Date-wise Profit Summary
            </h6>
        </div>
        <div class="card-body p-0">
            <?php if (empty($dailyProfits)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-folder-x fs-1 text-secondary d-block mb-2"></i>
                    No sales records found in the selected range to calculate profit.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2">Date</th>
                                <th class="text-center py-2">Invoices Count</th>
                                <th class="text-end py-2">Total Sales</th>
                                <th class="text-end py-2">Cost of Goods (COGS)</th>
                                <th class="text-end py-2">Gross Profit</th>
                                <th class="pe-3 text-end py-2">Margin %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dailyProfits as $day): 
                                $dayRev = (float)$day['day_revenue'];
                                $dayProf = (float)$day['day_profit'];
                                $dayMargin = ($dayRev > 0) ? ($dayProf / $dayRev) * 100 : 0;
                            ?>
                                <tr>
                                    <td class="ps-3 fw-bold text-navy"><?= date('l, M d, Y', strtotime($day['sale_day'])) ?></td>
                                    <td class="text-center text-muted"><?= (int)$day['invoices_count'] ?></td>
                                    <td class="text-end text-navy fw-medium"><?= format_currency($day['day_revenue']) ?></td>
                                    <td class="text-end text-muted"><?= format_currency($day['day_cogs']) ?></td>
                                    <td class="text-end fw-bold text-success"><?= format_currency($day['day_profit']) ?></td>
                                    <td class="pe-3 text-end">
                                        <span class="badge bg-light text-teal border font-monospace-sm">
                                            <?= number_format($dayMargin, 1) ?>%
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light fw-bold text-navy border-top">
                            <tr>
                                <td class="ps-3 py-2 text-uppercase">Totals</td>
                                <td class="text-center py-2"><?= count($dailyProfits) ?> Day(s)</td>
                                <td class="text-end py-2"><?= format_currency($totalRevenue) ?></td>
                                <td class="text-end py-2"><?= format_currency($totalCogs) ?></td>
                                <td class="text-end py-2 text-success"><?= format_currency($totalProfit) ?></td>
                                <td class="pe-3 text-end text-teal"><?= number_format($profitMargin, 1) ?>%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Medicine-Wise Top Earners Table (Top 20) -->
    <div class="card card-saas">
        <div class="card-header bg-white py-3 border-bottom">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-trophy text-warning me-2"></i> Medicine-wise Profit Contribution (Top 20 Performers)
            </h6>
        </div>
        <div class="card-body p-0">
            <?php if (empty($topMedicines)): ?>
                <div class="text-center py-4 text-muted small">No medicine sales data available for this range.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="bg-light text-secondary">
                            <tr>
                                <th class="ps-3 py-2">#</th>
                                <th class="py-2">Medicine</th>
                                <th class="text-center py-2">Qty Sold</th>
                                <th class="text-end py-2">Revenue</th>
                                <th class="text-end py-2">Wholesale Cost</th>
                                <th class="text-end py-2">Net Profit</th>
                                <th class="pe-3 text-end py-2">Margin %</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topMedicines as $idx => $med): 
                                $mRev = (float)$med['med_revenue'];
                                $mProf = (float)$med['med_profit'];
                                $mMargin = ($mRev > 0) ? ($mProf / $mRev) * 100 : 0;
                            ?>
                                <tr>
                                    <td class="ps-3 text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-navy"><?= htmlspecialchars($med['name']) ?></div>
                                        <div class="text-muted smaller"><?= htmlspecialchars($med['generic_name'] ?? '') ?></div>
                                    </td>
                                    <td class="text-center fw-medium text-navy"><?= number_format($med['total_qty_sold']) ?></td>
                                    <td class="text-end text-navy"><?= format_currency($med['med_revenue']) ?></td>
                                    <td class="text-end text-muted"><?= format_currency($med['med_cogs']) ?></td>
                                    <td class="text-end fw-bold text-success"><?= format_currency($med['med_profit']) ?></td>
                                    <td class="pe-3 text-end">
                                        <span class="badge bg-light text-teal border font-monospace-sm">
                                            <?= number_format($mMargin, 1) ?>%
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
