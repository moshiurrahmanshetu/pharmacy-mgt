<?php
/**
 * Medicine List & Inventory Table (Admin Only)
 * Pharmacy Management System - Phase 2
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Handle Delete Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $delId = (int)($_POST['id'] ?? 0);
    if ($delId > 0) {
        try {
            $delStmt = $pdo->prepare("DELETE FROM medicines WHERE id = :id");
            $delStmt->execute([':id' => $delId]);
            set_flash('success', 'Medicine and all associated batches deleted successfully.');
        } catch (PDOException $e) {
            error_log("Error deleting medicine: " . $e->getMessage());
            set_flash('danger', 'Error deleting medicine. Please check foreign key associations.');
        }
    }
    redirect('admin/medicine/medicines.php');
}

// Search & Filter Parameters
$search     = trim($_GET['search'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);
$status     = trim($_GET['status'] ?? '');
$stockAlert = trim($_GET['stock_alert'] ?? ''); // 'low', 'out', 'all'
$page       = max(1, (int)($_GET['page'] ?? 1));
$limit      = 15;
$offset     = ($page - 1) * $limit;

// Build Dynamic SQL Query with Prepared Statements
$whereClauses = ["1=1"];
$params = [];

if (!empty($search)) {
    $whereClauses[] = "(m.name LIKE :search_name OR m.generic_name LIKE :search_gen OR m.manufacturer LIKE :search_man)";
    $searchWildcard = '%' . $search . '%';
    $params[':search_name'] = $searchWildcard;
    $params[':search_gen']  = $searchWildcard;
    $params[':search_man']  = $searchWildcard;
}

if ($categoryId > 0) {
    $whereClauses[] = "m.category_id = :cat_id";
    $params[':cat_id'] = $categoryId;
}

if (in_array($status, ['active', 'inactive'])) {
    $whereClauses[] = "m.status = :status";
    $params[':status'] = $status;
}

$whereSql = implode(" AND ", $whereClauses);

// Having clause for stock filtering if requested
$havingSql = "";
if ($stockAlert === 'low') {
    $havingSql = "HAVING total_stock <= m.minimum_stock AND total_stock > 0";
} elseif ($stockAlert === 'out') {
    $havingSql = "HAVING total_stock = 0";
}

// Count total records for pagination
try {
    if (empty($havingSql)) {
        $countQuery = "SELECT COUNT(*) FROM medicines m WHERE {$whereSql}";
        $stmtCount = $pdo->prepare($countQuery);
        $stmtCount->execute($params);
        $totalItems = (int)$stmtCount->fetchColumn();
    } else {
        // Query with HAVING needs subquery for exact total count
        $countQuery = "
            SELECT COUNT(*) FROM (
                SELECT m.id, COALESCE(SUM(b.quantity), 0) AS total_stock 
                FROM medicines m 
                LEFT JOIN medicine_batches b ON b.medicine_id = m.id 
                WHERE {$whereSql} 
                GROUP BY m.id 
                {$havingSql}
            ) AS tmp
        ";
        $stmtCount = $pdo->prepare($countQuery);
        $stmtCount->execute($params);
        $totalItems = (int)$stmtCount->fetchColumn();
    }

    $totalPages = max(1, ceil($totalItems / $limit));

    // Fetch paginated medicine records with calculated total stock
    $dataQuery = "
        SELECT 
            m.id,
            m.name,
            m.generic_name,
            m.category_id,
            c.name AS category_name,
            m.manufacturer,
            m.medicine_type,
            m.strength,
            m.unit,
            m.purchase_price,
            m.selling_price,
            m.minimum_stock,
            m.status,
            COALESCE(SUM(b.quantity), 0) AS total_stock
        FROM medicines m
        LEFT JOIN categories c ON c.id = m.category_id
        LEFT JOIN medicine_batches b ON b.medicine_id = m.id
        WHERE {$whereSql}
        GROUP BY 
            m.id, m.name, m.generic_name, m.category_id, c.name, 
            m.manufacturer, m.medicine_type, m.strength, m.unit, 
            m.purchase_price, m.selling_price, m.minimum_stock, m.status
        {$havingSql}
        ORDER BY m.name ASC
        LIMIT {$limit} OFFSET {$offset}
    ";

    $stmtData = $pdo->prepare($dataQuery);
    $stmtData->execute($params);
    $medicines = $stmtData->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error querying medicines: " . $e->getMessage());
    $medicines = [];
    $totalItems = 0;
    $totalPages = 1;
}

$categoriesList = getAllCategories(false);

$page_title = 'All Medicines';
$current_page = 'medicines';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Page Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Medicines & Inventory</h4>
            <p class="text-muted small mb-0">Manage pharmaceutical inventory, track batch stock, and monitor price points.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>admin/medicine/batches.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-calendar2-week me-1"></i> Batches & Expiry
            </a>
            <a href="<?= BASE_URL ?>admin/medicine/add_medicine.php" class="btn btn-teal btn-sm">
                <i class="bi bi-plus-lg me-1"></i> Add New Medicine
            </a>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="card card-saas mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>admin/medicine/medicines.php" class="row g-2 align-items-center">
                <div class="col-lg-4 col-md-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                        <input 
                            type="text" 
                            class="form-control" 
                            name="search" 
                            value="<?= htmlspecialchars($search) ?>" 
                            placeholder="Search by brand, generic, manufacturer..."
                        >
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <select class="form-select form-select-sm" name="category">
                        <option value="0">All Categories</option>
                        <?php foreach ($categoriesList as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($categoryId === (int)$c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <select class="form-select form-select-sm" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" <?= ($status === 'active') ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($status === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4">
                    <select class="form-select form-select-sm" name="stock_alert">
                        <option value="">All Stock Levels</option>
                        <option value="low" <?= ($stockAlert === 'low') ? 'selected' : '' ?>>Low Stock</option>
                        <option value="out" <?= ($stockAlert === 'out') ? 'selected' : '' ?>>Out of Stock</option>
                    </select>
                </div>

                <div class="col-lg-1 col-md-4 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary-custom w-100" title="Apply Filters">Filter</button>
                    <?php if (!empty($search) || $categoryId > 0 || !empty($status) || !empty($stockAlert)): ?>
                        <a href="<?= BASE_URL ?>admin/medicine/medicines.php" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Medicines Table Card -->
    <div class="card card-saas">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Medicine Info</th>
                            <th class="py-3">Category</th>
                            <th class="py-3">Type & Strength</th>
                            <th class="py-3 text-center">Total Stock</th>
                            <th class="py-3 text-end">Price</th>
                            <th class="py-3 text-center">Status</th>
                            <th class="pe-4 py-3 text-end" style="width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($medicines)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-capsule fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No medicines found matching your criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($medicines as $med): 
                                $totalStock = (int)$med['total_stock'];
                                $minStock   = (int)$med['minimum_stock'];
                                $isOutOfStock = ($totalStock === 0);
                                $isLowStock   = (!$isOutOfStock && $totalStock <= $minStock);
                                
                                // Low stock row visual accent: subtle warm tone
                                $rowClass = '';
                                if ($isOutOfStock) {
                                    $rowClass = 'table-light opacity-75';
                                } elseif ($isLowStock) {
                                    $rowClass = 'bg-warning-subtle';
                                }
                            ?>
                                <tr class="<?= $rowClass ?>">
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-navy">
                                            <a href="<?= BASE_URL ?>admin/medicine/view_medicine.php?id=<?= $med['id'] ?>" class="text-decoration-none text-navy">
                                                <?= htmlspecialchars($med['name']) ?>
                                            </a>
                                        </div>
                                        <?php if (!empty($med['generic_name'])): ?>
                                            <div class="text-muted smaller" style="font-size: 0.8rem;"><?= htmlspecialchars($med['generic_name']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($med['manufacturer'])): ?>
                                            <div class="text-muted smaller" style="font-size: 0.75rem;">
                                                <i class="bi bi-building me-1"></i><?= htmlspecialchars($med['manufacturer']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-navy border">
                                            <?= htmlspecialchars($med['category_name'] ?? 'Uncategorized') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="small text-secondary fw-medium"><?= htmlspecialchars($med['medicine_type'] ?? 'Tablet') ?></div>
                                        <div class="text-muted smaller" style="font-size: 0.78rem;">
                                            <?= htmlspecialchars($med['strength'] ?? '-') ?> &bull; <?= htmlspecialchars($med['unit'] ?? 'Box') ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($isOutOfStock): ?>
                                            <span class="badge bg-secondary px-2 py-1">
                                                <i class="bi bi-x-circle me-1"></i> Out of Stock
                                            </span>
                                        <?php elseif ($isLowStock): ?>
                                            <span class="badge bg-warning text-dark px-2 py-1" title="Threshold: <?= $minStock ?>">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= $totalStock ?> (Low)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                <i class="bi bi-check-circle me-1"></i> <?= $totalStock ?> in stock
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="fw-semibold text-navy"><?= format_currency($med['selling_price']) ?></div>
                                        <div class="text-muted smaller" style="font-size: 0.75rem;">Cost: <?= format_currency($med['purchase_price']) ?></div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($med['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <div class="btn-group btn-group-sm">
                                            <a 
                                                href="<?= BASE_URL ?>admin/medicine/view_medicine.php?id=<?= $med['id'] ?>" 
                                                class="btn btn-outline-secondary" 
                                                title="View Batches & Stock"
                                            >
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a 
                                                href="<?= BASE_URL ?>admin/medicine/edit_medicine.php?id=<?= $med['id'] ?>" 
                                                class="btn btn-outline-secondary" 
                                                title="Edit Medicine"
                                            >
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button 
                                                type="button" 
                                                class="btn btn-outline-danger delete-med-btn" 
                                                data-id="<?= $med['id'] ?>" 
                                                data-name="<?= htmlspecialchars($med['name']) ?>"
                                                title="Delete Medicine"
                                            >
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination & Summary Footer -->
            <?php if ($totalPages > 1 || $totalItems > 0): ?>
                <div class="p-3 bg-light border-top d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                    <div class="small text-muted">
                        Showing <strong><?= count($medicines) ?></strong> of <strong><?= $totalItems ?></strong> medicines
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Medicines Pagination">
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

<!-- =========================================================================
     Delete Confirmation Modal
     ========================================================================= -->
<div class="modal fade" id="deleteMedicineModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-danger">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Delete Medicine
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= BASE_URL ?>admin/medicine/medicines.php" method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteMedId" value="">
                <div class="modal-body p-4">
                    <p class="text-secondary mb-2">Are you sure you want to permanently delete this medicine?</p>
                    <div class="p-3 bg-light rounded text-muted small mb-2">
                        <strong>Medicine:</strong> <span id="deleteMedNameDisplay" class="text-navy fw-semibold"></span>
                    </div>
                    <div class="alert alert-warning py-2 px-3 small mb-0">
                        <i class="bi bi-info-circle me-1"></i> All associated batch records and stock entries will also be permanently deleted.
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">Confirm Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const deleteButtons = document.querySelectorAll('.delete-med-btn');
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteMedicineModal'));

    deleteButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            document.getElementById('deleteMedId').value = id;
            document.getElementById('deleteMedNameDisplay').textContent = name;
            deleteModal.show();
        });
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
