<?php
/**
 * Master Sales Invoices & Reports (Admin Only)
 * Pharmacy Management System - Phase 4
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Filter & Search Parameters
$search     = trim($_GET['search'] ?? '');
$soldBy     = (int)($_GET['sold_by'] ?? 0);
$fromDate   = trim($_GET['from_date'] ?? '');
$toDate     = trim($_GET['to_date'] ?? '');
$statusDue  = trim($_GET['due_status'] ?? '');
$page       = max(1, (int)($_GET['page'] ?? 1));
$limit      = 15;
$offset     = ($page - 1) * $limit;

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(s.invoice_number LIKE :search_inv OR s.customer_name LIKE :search_cust OR s.customer_phone LIKE :search_phone)";
    $searchWild = '%' . $search . '%';
    $params[':search_inv']   = $searchWild;
    $params[':search_cust']  = $searchWild;
    $params[':search_phone'] = $searchWild;
}

if ($soldBy > 0) {
    $where[] = "s.sold_by = :sold_by";
    $params[':sold_by'] = $soldBy;
}

if (!empty($fromDate)) {
    $where[] = "DATE(s.sale_date) >= :from_date";
    $params[':from_date'] = $fromDate;
}

if (!empty($toDate)) {
    $where[] = "DATE(s.sale_date) <= :to_date";
    $params[':to_date'] = $toDate;
}

if ($statusDue === 'due') {
    $where[] = "s.due_amount > 0";
} elseif ($statusDue === 'paid') {
    $where[] = "s.due_amount = 0";
}

$whereSql = implode(" AND ", $where);

try {
    // 1. KPI Summary Totals
    $kpiSql = "
        SELECT 
            COUNT(*) AS total_sales_count,
            COALESCE(SUM(grand_total), 0) AS total_revenue,
            COALESCE(SUM(paid_amount), 0) AS total_paid,
            COALESCE(SUM(due_amount), 0) AS total_due
        FROM sales
    ";
    $kpi = $pdo->query($kpiSql)->fetch(PDO::FETCH_ASSOC);

    // 2. Count Matching Invoices for Pagination
    $countSql = "SELECT COUNT(*) FROM sales s WHERE {$whereSql}";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalItems = (int)$stmtCount->fetchColumn();
    $totalPages = max(1, ceil($totalItems / $limit));

    // 3. Fetch Paginated Sales Records
    $dataSql = "
        SELECT 
            s.*,
            u.full_name AS sold_by_name,
            u.role AS sold_by_role,
            COUNT(si.id) AS item_count
        FROM sales s
        INNER JOIN users u ON u.id = s.sold_by
        LEFT JOIN sale_items si ON si.sale_id = s.id
        WHERE {$whereSql}
        GROUP BY s.id, s.invoice_number, s.customer_name, s.customer_phone, s.subtotal, s.discount, s.grand_total, s.paid_amount, s.due_amount, s.sold_by, s.sale_date, u.full_name, u.role
        ORDER BY s.sale_date DESC, s.id DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    $stmtData = $pdo->prepare($dataSql);
    $stmtData->execute($params);
    $sales = $stmtData->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Staff Users for Filter Dropdown
    $staffStmt = $pdo->query("SELECT id, full_name, username, role FROM users ORDER BY full_name ASC");
    $staffList = $staffStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error querying admin sales ledger: " . $e->getMessage());
    $sales = [];
    $totalItems = 0;
    $totalPages = 1;
    $kpi = ['total_sales_count' => 0, 'total_revenue' => 0, 'total_paid' => 0, 'total_due' => 0];
    $staffList = [];
}

$page_title = 'Sales Invoices';
$current_page = 'sales';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Master Sales Ledger</h4>
            <p class="text-muted small mb-0">Audit retail sales transactions across all cashiers and pharmacy staff.</p>
        </div>
        <div>
            <span class="badge bg-light text-navy border px-3 py-2">
                <i class="bi bi-shield-check text-teal me-1"></i> Administrator Audit Access
            </span>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Total Invoices</div>
                        <h3 class="fw-bold text-navy mb-0"><?= (int)($kpi['total_sales_count'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-navy text-white rounded-3">
                        <i class="bi bi-receipt-cutoff fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Gross Revenue</div>
                        <h3 class="fw-bold text-navy mb-0"><?= format_currency($kpi['total_revenue'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-primary-subtle text-primary rounded-3">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Total Collected</div>
                        <h3 class="fw-bold text-success mb-0"><?= format_currency($kpi['total_paid'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-success-subtle text-success rounded-3">
                        <i class="bi bi-check2-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Outstanding Due</div>
                        <h3 class="fw-bold text-warning-emphasis mb-0"><?= format_currency($kpi['total_due'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-warning-subtle text-warning-emphasis rounded-3">
                        <i class="bi bi-exclamation-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card card-saas mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>admin/sales/sales.php" class="row g-2 align-items-center">
                <div class="col-lg-3 col-md-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                        <input 
                            type="text" 
                            class="form-control" 
                            name="search" 
                            value="<?= htmlspecialchars($search) ?>" 
                            placeholder="Invoice # or customer..."
                        >
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <select class="form-select form-select-sm" name="sold_by">
                        <option value="0">All Cashiers / Staff</option>
                        <?php foreach ($staffList as $st): ?>
                            <option value="<?= $st['id'] ?>" <?= ($soldBy === (int)$st['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($st['full_name']) ?> (<?= format_role($st['role']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <input type="date" class="form-control form-control-sm" name="from_date" value="<?= htmlspecialchars($fromDate) ?>" placeholder="From Date">
                </div>

                <div class="col-lg-2 col-md-4">
                    <input type="date" class="form-control form-control-sm" name="to_date" value="<?= htmlspecialchars($toDate) ?>" placeholder="To Date">
                </div>

                <div class="col-lg-2 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary-custom w-100">Filter</button>
                    <?php if (!empty($search) || $soldBy > 0 || !empty($fromDate) || !empty($toDate)): ?>
                        <a href="<?= BASE_URL ?>admin/sales/sales.php" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Sales Invoices Table Card -->
    <div class="card card-saas">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Invoice Number</th>
                            <th class="py-3">Date & Time</th>
                            <th class="py-3">Customer</th>
                            <th class="py-3">Dispensed By</th>
                            <th class="py-3 text-center">Items</th>
                            <th class="py-3 text-end">Grand Total</th>
                            <th class="py-3 text-end">Paid Amount</th>
                            <th class="py-3 text-end">Due Balance</th>
                            <th class="pe-4 py-3 text-end" style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sales)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-receipt fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No sales records found matching the filter criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sales as $sale): 
                                $isDue = ((float)$sale['due_amount'] > 0);
                            ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <a href="<?= BASE_URL ?>admin/sales/invoice.php?id=<?= $sale['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
                                            <i class="bi bi-file-earmark-text me-1 text-teal"></i><?= htmlspecialchars($sale['invoice_number']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="small text-navy fw-medium"><?= date('M d, Y', strtotime($sale['sale_date'])) ?></div>
                                        <div class="text-muted smaller" style="font-size: 0.75rem;"><?= date('h:i A', strtotime($sale['sale_date'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-navy"><?= htmlspecialchars($sale['customer_name'] ?: 'Walk-in Customer') ?></div>
                                        <?php if (!empty($sale['customer_phone'])): ?>
                                            <div class="text-muted smaller" style="font-size: 0.75rem;"><?= htmlspecialchars($sale['customer_phone']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small text-navy"><?= htmlspecialchars($sale['sold_by_name']) ?></div>
                                        <span class="badge role-badge role-badge-<?= $sale['sold_by_role'] ?> smaller" style="font-size: 0.68rem;">
                                            <?= format_role($sale['sold_by_role']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-navy border px-2 py-1"><?= (int)$sale['item_count'] ?> items</span>
                                    </td>
                                    <td class="text-end">
                                        <div class="fw-bold text-navy"><?= format_currency($sale['grand_total']) ?></div>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-success fw-semibold"><?= format_currency($sale['paid_amount']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($isDue): ?>
                                            <span class="badge bg-warning text-dark px-2 py-1">
                                                <i class="bi bi-clock me-1"></i> Due: <?= format_currency($sale['due_amount']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i> Paid
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a 
                                            href="<?= BASE_URL ?>admin/sales/invoice.php?id=<?= $sale['id'] ?>" 
                                            class="btn btn-sm btn-outline-secondary" 
                                            title="View Invoice Details"
                                        >
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1 || $totalItems > 0): ?>
                <div class="p-3 bg-light border-top d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                    <div class="small text-muted">
                        Showing <strong><?= count($sales) ?></strong> of <strong><?= $totalItems ?></strong> sales records
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Sales Pagination">
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Previous</a>
                                </li>
                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <li class="page-item <?= ($p === $page) ? 'active' : '' ?>">
                                        <a class="page-link <?= ($p === $page) ? 'bg-navy border-navy text-white' : '' ?>" href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"><?= $p ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next</a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
