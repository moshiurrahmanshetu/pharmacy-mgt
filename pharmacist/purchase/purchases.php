<?php
/**
 * Pharmacist Purchase Invoices List (Read-Only)
 * Pharmacy Management System - Phase 3
 */

$allowed_roles = ['pharmacist', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Filter & Search Parameters
$search     = trim($_GET['search'] ?? '');
$supplierId = (int)($_GET['supplier_id'] ?? 0);
$fromDate   = trim($_GET['from_date'] ?? '');
$toDate     = trim($_GET['to_date'] ?? '');
$page       = max(1, (int)($_GET['page'] ?? 1));
$limit      = 15;
$offset     = ($page - 1) * $limit;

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

$whereSql = implode(" AND ", $where);

try {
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

    $suppliersList = getSupplierList(false);

} catch (PDOException $e) {
    error_log("Error querying pharmacist purchases: " . $e->getMessage());
    $purchases = [];
    $totalItems = 0;
    $totalPages = 1;
    $suppliersList = [];
}

$page_title = 'Purchase Records';
$current_page = 'purchases';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Procurement Invoices</h4>
            <p class="text-muted small mb-0">Browse incoming stock invoices and supplier billing records (View Only).</p>
        </div>
        <div>
            <span class="badge bg-light text-secondary border px-3 py-2">
                <i class="bi bi-eye me-1"></i> Pharmacist Read-Only Access
            </span>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card card-saas mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>pharmacist/purchase/purchases.php" class="row g-2 align-items-center">
                <div class="col-lg-4 col-md-6">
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
                    <input type="date" class="form-control form-control-sm" name="from_date" value="<?= htmlspecialchars($fromDate) ?>" placeholder="From Date">
                </div>

                <div class="col-lg-2 col-md-4">
                    <input type="date" class="form-control form-control-sm" name="to_date" value="<?= htmlspecialchars($toDate) ?>" placeholder="To Date">
                </div>

                <div class="col-lg-1 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary-custom w-100">Filter</button>
                    <?php if (!empty($search) || $supplierId > 0 || !empty($fromDate) || !empty($toDate)): ?>
                        <a href="<?= BASE_URL ?>pharmacist/purchase/purchases.php" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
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
                            <th class="pe-4 py-3 text-end" style="width: 90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($purchases)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-receipt fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No purchase records found.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($purchases as $pur): 
                                $isDue = ((float)$pur['due_amount'] > 0);
                            ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <a href="<?= BASE_URL ?>pharmacist/purchase/view_purchase.php?id=<?= $pur['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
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
                                    <td class="pe-4 text-end">
                                        <a href="<?= BASE_URL ?>pharmacist/purchase/view_purchase.php?id=<?= $pur['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View Details">
                                            <i class="bi bi-eye me-1"></i> View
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
