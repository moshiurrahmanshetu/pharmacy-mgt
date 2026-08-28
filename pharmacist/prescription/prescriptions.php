<?php
/**
 * Prescriptions Repository (Pharmacist)
 * Pharmacy Management System - Phase 5
 */

$allowed_roles = ['pharmacist', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Filter & Search Parameters
$search     = trim($_GET['search'] ?? '');
$customerId = (int)($_GET['customer_id'] ?? 0);
$fromDate   = trim($_GET['from_date'] ?? '');
$toDate     = trim($_GET['to_date'] ?? '');
$page       = max(1, (int)($_GET['page'] ?? 1));
$limit      = 15;
$offset     = ($page - 1) * $limit;

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(c.full_name LIKE :s_name OR p.doctor_name LIKE :s_doc OR p.notes LIKE :s_notes)";
    $searchWild = '%' . $search . '%';
    $params[':s_name']  = $searchWild;
    $params[':s_doc']   = $searchWild;
    $params[':s_notes'] = $searchWild;
}

if ($customerId > 0) {
    $where[] = "p.customer_id = :cid";
    $params[':cid'] = $customerId;
}

if (!empty($fromDate)) {
    $where[] = "p.prescription_date >= :from_date";
    $params[':from_date'] = $fromDate;
}

if (!empty($toDate)) {
    $where[] = "p.prescription_date <= :to_date";
    $params[':to_date'] = $toDate;
}

$whereSql = implode(" AND ", $where);

try {
    $countSql = "
        SELECT COUNT(*) 
        FROM prescriptions p
        INNER JOIN customers c ON c.id = p.customer_id
        WHERE {$whereSql}
    ";
    $stmtCount = $pdo->prepare($countSql);
    $stmtCount->execute($params);
    $totalItems = (int)$stmtCount->fetchColumn();
    $totalPages = max(1, ceil($totalItems / $limit));

    $dataSql = "
        SELECT 
            p.*,
            c.full_name AS customer_name,
            c.phone AS customer_phone,
            u.full_name AS uploaded_by_name
        FROM prescriptions p
        INNER JOIN customers c ON c.id = p.customer_id
        INNER JOIN users u ON u.id = p.uploaded_by
        WHERE {$whereSql}
        ORDER BY p.prescription_date DESC, p.id DESC
        LIMIT {$limit} OFFSET {$offset}
    ";
    $stmtData = $pdo->prepare($dataSql);
    $stmtData->execute($params);
    $prescriptions = $stmtData->fetchAll(PDO::FETCH_ASSOC);

    $custList = $pdo->query("SELECT id, full_name FROM customers ORDER BY full_name ASC")->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error querying prescriptions (pharmacist): " . $e->getMessage());
    $prescriptions = [];
    $totalItems = 0;
    $totalPages = 1;
    $custList = [];
}

$page_title = 'Prescriptions';
$current_page = 'prescriptions';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Prescription Documents Repository</h4>
            <p class="text-muted small mb-0">Browse digital prescriptions, dosage records, and physician orders.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>pharmacist/prescription/add_prescription.php" class="btn btn-teal btn-sm">
                <i class="bi bi-file-earmark-plus me-1"></i> Upload Prescription
            </a>
        </div>
    </div>

    <!-- Search & Filter Card -->
    <div class="card card-saas mb-4">
        <div class="card-body p-3">
            <form method="GET" action="<?= BASE_URL ?>pharmacist/prescription/prescriptions.php" class="row g-2 align-items-center">
                <div class="col-lg-3 col-md-6">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Doctor name or patient...">
                    </div>
                </div>

                <div class="col-lg-3 col-md-6">
                    <select class="form-select form-select-sm" name="customer_id">
                        <option value="0">All Patients / Customers</option>
                        <?php foreach ($custList as $cu): ?>
                            <option value="<?= $cu['id'] ?>" <?= ($customerId === (int)$cu['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cu['full_name']) ?>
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
                    <?php if (!empty($search) || $customerId > 0 || !empty($fromDate) || !empty($toDate)): ?>
                        <a href="<?= BASE_URL ?>pharmacist/prescription/prescriptions.php" class="btn btn-sm btn-outline-secondary" title="Reset Filters">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Prescriptions Table Card -->
    <div class="card card-saas">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Patient / Customer</th>
                            <th class="py-3">Prescription Date</th>
                            <th class="py-3">Attending Doctor</th>
                            <th class="py-3">Attached File</th>
                            <th class="py-3">Dosage Notes</th>
                            <th class="py-3">Uploaded By</th>
                            <th class="pe-4 py-3 text-end" style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($prescriptions)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-file-earmark-medical fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No prescription documents found matching the filter.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($prescriptions as $rx): 
                                $isPdf = (!empty($rx['file_path']) && str_ends_with(strtolower($rx['file_path']), '.pdf'));
                            ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-navy">
                                            <a href="<?= BASE_URL ?>pharmacist/customer/view_customer.php?id=<?= $rx['customer_id'] ?>" class="text-decoration-none text-navy">
                                                <?= htmlspecialchars($rx['customer_name']) ?>
                                            </a>
                                        </div>
                                        <div class="text-muted smaller" style="font-size: 0.75rem;"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($rx['customer_phone']) ?></div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-navy"><?= date('M d, Y', strtotime($rx['prescription_date'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="small text-secondary fw-medium"><?= htmlspecialchars($rx['doctor_name'] ?: 'Not Specified') ?></div>
                                    </td>
                                    <td>
                                        <?php if (!empty($rx['file_path'])): ?>
                                            <a href="<?= BASE_URL . htmlspecialchars($rx['file_path']) ?>" target="_blank" class="badge bg-light text-navy border text-decoration-none px-2 py-1">
                                                <i class="bi <?= $isPdf ? 'bi-file-earmark-pdf text-danger' : 'bi-file-earmark-image text-teal' ?> me-1"></i>
                                                <?= $isPdf ? 'PDF File' : 'Image Scan' ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-light text-muted border px-2 py-1">Notes Only</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted" style="max-width: 260px;">
                                        <div class="text-truncate"><?= htmlspecialchars($rx['notes'] ?: '-') ?></div>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><?= htmlspecialchars($rx['uploaded_by_name']) ?></span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a href="<?= BASE_URL ?>pharmacist/prescription/view_prescription.php?id=<?= $rx['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View Prescription">
                                            <i class="bi bi-eye"></i> View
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
                        Showing <strong><?= count($prescriptions) ?></strong> of <strong><?= $totalItems ?></strong> prescriptions
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <nav aria-label="Prescriptions Pagination">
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
