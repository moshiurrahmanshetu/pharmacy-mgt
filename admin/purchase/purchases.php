<?php
/**
 * Purchase Invoices Listing (Admin Only)
 * Pharmacy Management System - Phase 3
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Filter & Search Parameters
$search     = trim($_GET['search'] ?? '');
$supplierId = (int)($_GET['supplier_id'] ?? 0);
$fromDate   = trim($_GET['from_date'] ?? '');
$toDate     = trim($_GET['to_date'] ?? '');
$statusDue  = trim($_GET['due_status'] ?? ''); // 'due', 'paid'
$page       = max(1, (int)($_GET['page'] ?? 1));
$limit      = 15;
$offset     = ($page - 1) * $limit;

// Where Clauses
$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(p.invoice_number LIKE :search_inv OR s.supplier_name LIKE :search_sup OR s.company_name LIKE :search_comp)";
    $searchWild = '%' . $search . '%';
    $params[':search_inv']  = $searchWild;
    $params[':search_sup']  = $searchWild;
    $params[':search_comp'] = $searchWild;
}

if ($supplierId > 0) {
    $where[] = "p.supplier_id = :sid";
    $params[':sid'] = $supplierId;
}

if (!empty($fromDate)) {
    $where[] = "p.purchase_date >= :from_date";
    $params[':from_date'] = $fromDate;
}

if (!empty($toDate)) {
    $where[] = "p.purchase_date <= :to_date";
    $params[':to_date'] = $toDate;
}

if ($statusDue === 'due') {
    $where[] = "p.due_amount > 0";
} elseif ($statusDue === 'paid') {
    $where[] = "p.due_amount = 0";
}

$whereSql = implode(" AND ", $where);

try {
    // 1. KPI Summary Totals
    $kpiSql = "
        SELECT 
            COUNT(*) AS total_invoices,
            COALESCE(SUM(total_amount), 0) AS gross_purchases,
            COALESCE(SUM(paid_amount), 0) AS total_paid,
            COALESCE(SUM(due_amount), 0) AS total_due
        FROM purchases
    ";
    $kpi = $pdo->query($kpiSql)->fetch(PDO::FETCH_ASSOC);

    // 2. Count Matching Purchases for Pagination
    $countSql = "
        SELECT COUNT(*) 
        FROM purchases p
        INNER JOIN suppliers s ON s.id = p.supplier_id
        WHERE {$whereSql}
    ";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalItems = (int)$stmtCount->fetchColumn();
    $totalPages = max(1, ceil($totalItems / $limit));

    // 3. Fetch Paginated Purchases
    $dataSql = "
        SELECT 
            p.*,
            s.supplier_name,
            s.company_name,
            u.full_name AS created_by_name
        FROM purchases p
        INNER JOIN suppliers s ON s.id = p.supplier_id
        INNER JOIN users u ON u.id = p.created_by
        WHERE {$whereSql}
        ORDER BY p.purchase_date DESC, p.id DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    $stmtData = $pdo->prepare($dataSql);
    $stmtData->execute($params);
    $purchases = $stmtData->fetchAll(PDO::FETCH_ASSOC);

    // Suppliers for Dropdown
    $suppliersList = getSupplierList(false);

} catch (PDOException $e) {
    error_log("Error querying purchases: " . $e->getMessage());
    $purchases = [];
    $totalItems = 0;
    $totalPages = 1;
    $kpi = ['total_invoices' => 0, 'gross_purchases' => 0, 'total_paid' => 0, 'total_due' => 0];
    $suppliersList = [];
}

$page_title = 'Purchase Invoices';
$current_page = 'purchases';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Purchase Invoices & Orders</h4>
            <p class="text-muted small mb-0">Track medicine procurement history, supplier billings, and payment settlements.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>admin/purchase/add_purchase.php" class="btn btn-teal btn-sm">
                <i class="bi bi-cart-plus me-1"></i> New Purchase Order
            </a>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Total Invoices</div>
                        <h3 class="fw-bold text-navy mb-0"><?= (int)($kpi['total_invoices'] ?? 0) ?></h3>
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
                        <div class="text-muted small text-uppercase fw-semibold">Total Purchases</div>
                        <h3 class="fw-bold text-navy mb-0"><?= format_currency($kpi['gross_purchases'] ?? 0) ?></h3>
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
                        <div class="text-muted small text-uppercase fw-semibold">Total Paid</div>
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
            <form method="GET" action="<?= BASE_URL ?>admin/purchase/purchases.php" class="row g-2 align-items-center">
                <div class="col-lg-3 col-md-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                        <input 
                            type="text" 
                            class="form-control" 
                            name="search" 
                            value="<?= htmlspecialchars($search) ?>" 
                            placeholder="Invoice # or supplier..."
                        >
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <select class="form-select form-select-sm" name="supplier_id">
                        <option value="0">All Suppliers</option>
                        <?php foreach ($suppliersList as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= ($supplierId === (int)$s['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['supplier_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <input 
                        type="date" 
                        class="form-control form-control-sm" 
                        name="from_date" 
                        value="<?= htmlspecialchars($fromDate) ?>" 
                        placeholder="From Date"
                    >
                </div>

                <div class="col-lg-2 col-md-4">
                    <input 
                        type="date" 
                        class="form-control form-control-sm" 
                        name="to_date" 
                        value="<?= htmlspecialchars($toDate) ?>" 
                        placeholder="To Date"
                    >
                </div>

                <div class="col-lg-2 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary-custom w-100">Filter</button>
                    <?php if (!empty($search) || $supplierId > 0 || !empty($fromDate) || !empty($toDate)): ?>
                        <a href="<?= BASE_URL ?>admin/purchase/purchases.php" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Purchases Table Card -->
    <div class="card card-saas">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Invoice Number</th>
                            <th class="py-3">Supplier</th>
                            <th class="py-3">Purchase Date</th>
                            <th class="py-3 text-end">Total Amount</th>
                            <th class="py-3 text-end">Paid Amount</th>
                            <th class="py-3 text-end">Due Balance</th>
                            <th class="py-3">Created By</th>
                            <th class="pe-4 py-3 text-end" style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($purchases)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-receipt fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No purchase records found matching the filter criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($purchases as $pur): 
                                $isDue = ((float)$pur['due_amount'] > 0);
                            ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <a href="<?= BASE_URL ?>admin/purchase/view_purchase.php?id=<?= $pur['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
                                            <i class="bi bi-file-earmark-text me-1 text-teal"></i><?= htmlspecialchars($pur['invoice_number']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= htmlspecialchars($pur['supplier_name']) ?></div>
                                        <?php if (!empty($pur['company_name'])): ?>
                                            <div class="text-muted smaller" style="font-size: 0.78rem;"><?= htmlspecialchars($pur['company_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small text-secondary"><?= date('M d, Y', strtotime($pur['purchase_date'])) ?></div>
                                    </td>
                                    <td class="text-end">
                                        <div class="fw-bold text-navy"><?= format_currency($pur['total_amount']) ?></div>
                                        <?php if ((float)$pur['discount'] > 0): ?>
                                            <div class="text-muted smaller" style="font-size: 0.75rem;">Disc: -<?= format_currency($pur['discount']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <span class="text-success fw-semibold"><?= format_currency($pur['paid_amount']) ?></span>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($isDue): ?>
                                            <span class="badge bg-warning text-dark px-2 py-1">
                                                <i class="bi bi-clock me-1"></i> Due: <?= format_currency($pur['due_amount']) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i> Paid
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><?= htmlspecialchars($pur['created_by_name']) ?></span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a 
                                            href="<?= BASE_URL ?>admin/purchase/view_purchase.php?id=<?= $pur['id'] ?>" 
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

            <!-- Pagination Footer -->
            <?php if ($totalPages > 1 || $totalItems > 0): ?>
                <div class="p-3 bg-light border-top d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                    <div class="small text-muted">
                        Showing <strong><?= count($purchases) ?></strong> of <strong><?= $totalItems ?></strong> purchase invoices
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Purchases Pagination">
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
