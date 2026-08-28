<?php
/**
 * Customer Directory Management (Admin)
 * Pharmacy Management System - Phase 5
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Filter & Search Parameters
$search = trim($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(c.full_name LIKE :search_name OR c.phone LIKE :search_phone OR c.email LIKE :search_email)";
    $searchWild = '%' . $search . '%';
    $params[':search_name']  = $searchWild;
    $params[':search_phone'] = $searchWild;
    $params[':search_email'] = $searchWild;
}

$whereSql = implode(" AND ", $where);

try {
    // 1. KPI Metrics
    $kpiSql = "
        SELECT 
            COUNT(*) AS total_customers,
            (SELECT COUNT(*) FROM prescriptions) AS total_prescriptions,
            (SELECT COUNT(DISTINCT customer_id) FROM sales WHERE customer_id IS NOT NULL) AS active_buying_customers
        FROM customers
    ";
    $kpi = $pdo->query($kpiSql)->fetch(PDO::FETCH_ASSOC);

    // 2. Count Matching Customers
    $countSql = "SELECT COUNT(*) FROM customers c WHERE {$whereSql}";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalItems = (int)$stmtCount->fetchColumn();
    $totalPages = max(1, ceil($totalItems / $limit));

    // 3. Fetch Paginated Customers with Total Purchases & Spent
    $dataSql = "
        SELECT 
            c.*,
            u.full_name AS created_by_name,
            COUNT(s.id) AS total_purchases,
            COALESCE(SUM(s.grand_total), 0) AS total_spent,
            COUNT(DISTINCT p.id) AS prescription_count
        FROM customers c
        LEFT JOIN sales s ON s.customer_id = c.id
        LEFT JOIN prescriptions p ON p.customer_id = c.id
        LEFT JOIN users u ON u.id = c.created_by
        WHERE {$whereSql}
        GROUP BY c.id, c.full_name, c.phone, c.email, c.address, c.date_of_birth, c.gender, c.notes, c.created_by, c.created_at, u.full_name
        ORDER BY c.id DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    $stmtData = $pdo->prepare($dataSql);
    $stmtData->execute($params);
    $customers = $stmtData->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error querying customers: " . $e->getMessage());
    $customers = [];
    $totalItems = 0;
    $totalPages = 1;
    $kpi = ['total_customers' => 0, 'total_prescriptions' => 0, 'active_buying_customers' => 0];
}

$page_title = 'Customers';
$current_page = 'customers';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Customer & Patient Management</h4>
            <p class="text-muted small mb-0">Manage registered patient profiles, purchase histories, and medical records.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>admin/customer/add_customer.php" class="btn btn-teal btn-sm">
                <i class="bi bi-person-plus me-1"></i> Register New Customer
            </a>
        </div>
    </div>

    <!-- KPI Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Total Customers</div>
                        <h3 class="fw-bold text-navy mb-0"><?= (int)($kpi['total_customers'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-navy text-white rounded-3">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Active Buyers</div>
                        <h3 class="fw-bold text-teal mb-0"><?= (int)($kpi['active_buying_customers'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-primary-subtle text-primary rounded-3">
                        <i class="bi bi-cart-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-sm-6">
            <div class="card card-saas p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Prescriptions Stored</div>
                        <h3 class="fw-bold text-success mb-0"><?= (int)($kpi['total_prescriptions'] ?? 0) ?></h3>
                    </div>
                    <div class="p-3 bg-success-subtle text-success rounded-3">
                        <i class="bi bi-file-earmark-medical fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card card-saas mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>admin/customer/customers.php" class="row g-2 align-items-center">
                <div class="col-lg-6 col-md-8">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                        <input 
                            type="text" 
                            class="form-control" 
                            name="search" 
                            value="<?= htmlspecialchars($search) ?>" 
                            placeholder="Search by customer name, phone number, or email..."
                        >
                    </div>
                </div>

                <div class="col-lg-2 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary-custom w-100">Search</button>
                    <?php if (!empty($search)): ?>
                        <a href="<?= BASE_URL ?>admin/customer/customers.php" class="btn btn-sm btn-outline-secondary" title="Reset Search">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Customers Table Card -->
    <div class="card card-saas">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Customer Name</th>
                            <th class="py-3">Phone & Email</th>
                            <th class="py-3">Address</th>
                            <th class="py-3 text-center">Orders</th>
                            <th class="py-3 text-end">Total Spent</th>
                            <th class="py-3 text-center">Prescriptions</th>
                            <th class="py-3">Registered Date</th>
                            <th class="pe-4 py-3 text-end" style="width: 120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($customers)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-people fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No customer records found matching your search.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($customers as $c): ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <a href="<?= BASE_URL ?>admin/customer/view_customer.php?id=<?= $c['id'] ?>" class="text-decoration-none fw-bold text-navy">
                                            <?= htmlspecialchars($c['full_name']) ?>
                                        </a>
                                        <?php if (!empty($c['gender'])): ?>
                                            <span class="badge bg-light text-secondary border smaller ms-1" style="font-size: 0.7rem;"><?= ucfirst($c['gender']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="small text-navy fw-semibold"><i class="bi bi-telephone me-1 text-teal"></i><?= htmlspecialchars($c['phone']) ?></div>
                                        <?php if (!empty($c['email'])): ?>
                                            <div class="text-muted smaller" style="font-size: 0.75rem;"><?= htmlspecialchars($c['email']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted" style="max-width: 200px;">
                                        <div class="text-truncate"><?= htmlspecialchars($c['address'] ?: '-') ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-navy border px-2 py-1"><?= (int)$c['total_purchases'] ?> orders</span>
                                    </td>
                                    <td class="text-end fw-bold text-navy small">
                                        <?= format_currency($c['total_spent']) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-teal border px-2 py-1"><?= (int)$c['prescription_count'] ?> Rx</span>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><?= date('M d, Y', strtotime($c['created_at'])) ?></span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a href="<?= BASE_URL ?>admin/customer/view_customer.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary me-1" title="View Profile">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="<?= BASE_URL ?>admin/customer/edit_customer.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Edit Profile">
                                            <i class="bi bi-pencil"></i>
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
                        Showing <strong><?= count($customers) ?></strong> of <strong><?= $totalItems ?></strong> customers
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Customers Pagination">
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
