<?php
/**
 * Global Batches & Expiry Tracker (Admin Only)
 * Pharmacy Management System - Phase 2
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Search & Filter Parameters
$medFilter    = (int)($_GET['medicine_id'] ?? 0);
$statusFilter = trim($_GET['expiry_status'] ?? ''); // 'valid', 'near_expiry', 'expired'
$search       = trim($_GET['search'] ?? '');
$page         = max(1, (int)($_GET['page'] ?? 1));
$limit        = 20;
$offset       = ($page - 1) * $limit;

// Base Where Clauses
$where = ["1=1"];
$params = [];

if ($medFilter > 0) {
    $where[] = "b.medicine_id = :mid";
    $params[':mid'] = $medFilter;
}

if (!empty($search)) {
    $where[] = "(b.batch_number LIKE :search_bno OR m.name LIKE :search_mname)";
    $searchWild = '%' . $search . '%';
    $params[':search_bno']   = $searchWild;
    $params[':search_mname'] = $searchWild;
}

// SQL-level Date Filters for Expiry Status
if ($statusFilter === 'expired') {
    $where[] = "b.expiry_date < CURRENT_DATE";
} elseif ($statusFilter === 'near_expiry') {
    $where[] = "(b.expiry_date >= CURRENT_DATE AND b.expiry_date <= DATE_ADD(CURRENT_DATE, INTERVAL 90 DAY))";
} elseif ($statusFilter === 'valid') {
    $where[] = "b.expiry_date > DATE_ADD(CURRENT_DATE, INTERVAL 90 DAY)";
}

$whereSql = implode(" AND ", $where);

try {
    // 1. Fetch KPI Summary Metrics
    $kpiSql = "
        SELECT 
            COUNT(*) AS total_batches,
            SUM(quantity) AS total_units,
            SUM(CASE WHEN expiry_date < CURRENT_DATE THEN 1 ELSE 0 END) AS expired_batches,
            SUM(CASE WHEN expiry_date >= CURRENT_DATE AND expiry_date <= DATE_ADD(CURRENT_DATE, INTERVAL 90 DAY) THEN 1 ELSE 0 END) AS near_expiry_batches,
            SUM(CASE WHEN expiry_date > DATE_ADD(CURRENT_DATE, INTERVAL 90 DAY) THEN 1 ELSE 0 END) AS valid_batches
        FROM medicine_batches
    ";
    $kpi = $pdo->query($kpiSql)->fetch(PDO::FETCH_ASSOC);

    // 2. Count Total Matching Batches
    $countSql = "
        SELECT COUNT(*) 
        FROM medicine_batches b
        INNER JOIN medicines m ON m.id = b.medicine_id
        WHERE {$whereSql}
    ";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalItems = (int)$stmtCount->fetchColumn();
    $totalPages = max(1, ceil($totalItems / $limit));

    // 3. Fetch Paginated Batch Rows
    $dataSql = "
        SELECT 
            b.id,
            b.medicine_id,
            b.batch_number,
            b.expiry_date,
            b.quantity,
            b.created_at,
            m.name AS medicine_name,
            m.generic_name,
            m.unit,
            c.name AS category_name
        FROM medicine_batches b
        INNER JOIN medicines m ON m.id = b.medicine_id
        LEFT JOIN categories c ON c.id = m.category_id
        WHERE {$whereSql}
        ORDER BY b.expiry_date ASC
        LIMIT {$limit} OFFSET {$offset}
    ";
    $stmtData = $pdo->prepare($dataSql);
    $stmtData->execute($params);
    $batches = $stmtData->fetchAll(PDO::FETCH_ASSOC);

    // 4. Fetch All Active Medicines for Filter Dropdown
    $medList = $pdo->query("SELECT id, name FROM medicines ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error loading batches page: " . $e->getMessage());
    $batches = [];
    $totalItems = 0;
    $totalPages = 1;
    $kpi = ['total_batches' => 0, 'total_units' => 0, 'expired_batches' => 0, 'near_expiry_batches' => 0, 'valid_batches' => 0];
    $medList = [];
}

$page_title = 'Batches & Expiry Tracking';
$current_page = 'batches';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Batches & Expiry Management</h4>
            <p class="text-muted small mb-0">Monitor batch lifecycles, track shelf-life, and manage proactive expiry alerts.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>admin/medicine/add_batch.php" class="btn btn-teal btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Register New Batch
            </a>
        </div>
    </div>

    <!-- KPI Summary Cards Row -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Total Batches</div>
                        <h3 class="fw-bold text-navy mb-0"><?= (int)($kpi['total_batches'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-navy text-white rounded-3">
                        <i class="bi bi-boxes fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Valid Stock</div>
                        <h3 class="fw-bold text-success mb-0"><?= (int)($kpi['valid_batches'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-success-subtle text-success rounded-3">
                        <i class="bi bi-shield-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Near Expiry (&le;90d)</div>
                        <h3 class="fw-bold text-warning-emphasis mb-0"><?= (int)($kpi['near_expiry_batches'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-warning-subtle text-warning-emphasis rounded-3">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Expired Batches</div>
                        <h3 class="fw-bold text-secondary mb-0"><?= (int)($kpi['expired_batches'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-secondary-subtle text-secondary rounded-3">
                        <i class="bi bi-x-octagon fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="card card-saas mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>admin/medicine/batches.php" class="row g-2 align-items-center">
                <div class="col-lg-4 col-md-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                        <input 
                            type="text" 
                            class="form-control" 
                            name="search" 
                            value="<?= htmlspecialchars($search) ?>" 
                            placeholder="Search by batch number or medicine..."
                        >
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <select class="form-select form-select-sm" name="medicine_id">
                        <option value="0">All Medicines</option>
                        <?php foreach ($medList as $m): ?>
                            <option value="<?= $m['id'] ?>" <?= ($medFilter === (int)$m['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6">
                    <select class="form-select form-select-sm" name="expiry_status">
                        <option value="">All Expiry Statuses</option>
                        <option value="valid" <?= ($statusFilter === 'valid') ? 'selected' : '' ?>>Valid (> 90 days)</option>
                        <option value="near_expiry" <?= ($statusFilter === 'near_expiry') ? 'selected' : '' ?>>Near Expiry (&le; 90 days)</option>
                        <option value="expired" <?= ($statusFilter === 'expired') ? 'selected' : '' ?>>Expired</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary-custom w-100">Filter</button>
                    <?php if (!empty($search) || $medFilter > 0 || !empty($statusFilter)): ?>
                        <a href="<?= BASE_URL ?>admin/medicine/batches.php" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Batches Table Card -->
    <div class="card card-saas">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Batch Number</th>
                            <th class="py-3">Medicine</th>
                            <th class="py-3">Category</th>
                            <th class="py-3">Expiry Date</th>
                            <th class="py-3 text-center">Batch Stock</th>
                            <th class="py-3 text-center">Expiry Status</th>
                            <th class="pe-4 py-3 text-end" style="width: 110px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($batches)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-calendar2-x fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No batches found matching the selected filter criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($batches as $b): 
                                $expInfo = getBatchExpiryStatus($b['expiry_date']);
                                $rowBg = match($expInfo['status']) {
                                    'expired'     => 'table-light opacity-75',
                                    'near_expiry' => 'bg-warning-subtle',
                                    default       => ''
                                };
                            ?>
                                <tr class="<?= $rowBg ?>">
                                    <td class="ps-4 py-3">
                                        <span class="font-monospace-sm fw-bold text-navy">
                                            <i class="bi bi-upc-scan me-1 text-muted"></i><?= htmlspecialchars($b['batch_number']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-navy">
                                            <a href="<?= BASE_URL ?>admin/medicine/view_medicine.php?id=<?= $b['medicine_id'] ?>" class="text-decoration-none text-navy">
                                                <?= htmlspecialchars($b['medicine_name']) ?>
                                            </a>
                                        </div>
                                        <?php if (!empty($b['generic_name'])): ?>
                                            <div class="text-muted smaller" style="font-size: 0.78rem;"><?= htmlspecialchars($b['generic_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-navy border">
                                            <?= htmlspecialchars($b['category_name'] ?? 'Uncategorized') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= date('M d, Y', strtotime($b['expiry_date'])) ?></div>
                                        <div class="text-muted smaller" style="font-size: 0.75rem;"><?= $expInfo['alert_text'] ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-navy border px-2 py-1 fs-6 fw-bold">
                                            <?= (int)$b['quantity'] ?> <?= htmlspecialchars($b['unit'] ?? 'Units') ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($expInfo['status'] === 'expired'): ?>
                                            <span class="badge bg-secondary px-2 py-1">
                                                <i class="bi bi-x-octagon me-1"></i> Expired
                                            </span>
                                        <?php elseif ($expInfo['status'] === 'near_expiry'): ?>
                                            <span class="badge bg-warning text-dark px-2 py-1">
                                                <i class="bi bi-clock-history me-1"></i> Near Expiry
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-check2-circle me-1"></i> Valid
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a 
                                            href="<?= BASE_URL ?>admin/medicine/view_medicine.php?id=<?= $b['medicine_id'] ?>" 
                                            class="btn btn-sm btn-outline-secondary" 
                                            title="View Medicine & Batches"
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
                        Showing <strong><?= count($batches) ?></strong> of <strong><?= $totalItems ?></strong> batch entries
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Batches Pagination">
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
