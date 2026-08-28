<?php
/**
 * View Customer Details, Purchase History & Prescriptions (Admin)
 * Pharmacy Management System - Phase 5
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$customerId = (int)($_GET['id'] ?? 0);
if ($customerId <= 0) {
    set_flash('danger', 'Invalid customer profile specified.');
    redirect('admin/customer/customers.php');
}

try {
    // 1. Fetch Customer Info
    $stmt = $pdo->prepare("
        SELECT 
            c.*,
            u.full_name AS created_by_name
        FROM customers c
        INNER JOIN users u ON u.id = c.created_by
        WHERE c.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $customerId]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        set_flash('danger', 'Customer profile record not found.');
        redirect('admin/customer/customers.php');
    }

    // 2. Fetch Customer Purchase Statistics & Invoices
    $salesStmt = $pdo->prepare("
        SELECT 
            s.*,
            u.full_name AS sold_by_name,
            COUNT(si.id) AS item_count
        FROM sales s
        INNER JOIN users u ON u.id = s.sold_by
        LEFT JOIN sale_items si ON si.sale_id = s.id
        WHERE s.customer_id = :cid
        GROUP BY s.id, s.invoice_number, s.customer_name, s.customer_phone, s.subtotal, s.discount, s.grand_total, s.paid_amount, s.due_amount, s.sold_by, s.sale_date, u.full_name
        ORDER BY s.sale_date DESC
    ");
    $salesStmt->execute([':cid' => $customerId]);
    $purchases = $salesStmt->fetchAll(PDO::FETCH_ASSOC);

    $totalPurchasesCount = count($purchases);
    $totalSpent = 0.00;
    $totalDue = 0.00;
    foreach ($purchases as $p) {
        $totalSpent += (float)$p['grand_total'];
        $totalDue += (float)$p['due_amount'];
    }

    // 3. Fetch Customer Prescriptions
    $rxStmt = $pdo->prepare("
        SELECT 
            p.*,
            u.full_name AS uploaded_by_name
        FROM prescriptions p
        INNER JOIN users u ON u.id = p.uploaded_by
        WHERE p.customer_id = :cid
        ORDER BY p.prescription_date DESC, p.id DESC
    ");
    $rxStmt->execute([':cid' => $customerId]);
    $prescriptions = $rxStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error retrieving customer profile: " . $e->getMessage());
    set_flash('danger', 'Database error retrieving customer details.');
    redirect('admin/customer/customers.php');
}

$page_title = 'Customer - ' . htmlspecialchars($customer['full_name']);
$current_page = 'customers';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1"><?= htmlspecialchars($customer['full_name']) ?></h4>
            <p class="text-muted small mb-0">Patient & retail customer profile, order history, and digital prescriptions.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>admin/prescription/add_prescription.php?customer_id=<?= $customerId ?>" class="btn btn-teal btn-sm">
                <i class="bi bi-file-earmark-plus me-1"></i> Upload Prescription
            </a>
            <a href="<?= BASE_URL ?>admin/customer/edit_customer.php?id=<?= $customerId ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-pencil me-1"></i> Edit Profile
            </a>
            <a href="<?= BASE_URL ?>admin/customer/customers.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> All Customers
            </a>
        </div>
    </div>

    <!-- Customer Demographic Profile Card -->
    <div class="card card-saas mb-4">
        <div class="card-body p-4">
            <div class="row g-4 align-items-center">
                <div class="col-md-7">
                    <div class="d-flex align-items-start gap-3">
                        <div class="p-3 bg-navy text-white rounded-3">
                            <i class="bi bi-person-bounding-box fs-2"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-navy mb-1"><?= htmlspecialchars($customer['full_name']) ?></h5>
                            <div class="text-muted small mb-2">
                                <span class="me-3"><i class="bi bi-telephone me-1 text-teal"></i><strong><?= htmlspecialchars($customer['phone']) ?></strong></span>
                                <?php if (!empty($customer['email'])): ?>
                                    <span><i class="bi bi-envelope me-1 text-muted"></i><?= htmlspecialchars($customer['email']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($customer['address'])): ?>
                                <div class="small text-muted mb-2"><i class="bi bi-geo-alt me-1 text-muted"></i><?= htmlspecialchars($customer['address']) ?></div>
                            <?php endif; ?>

                            <div class="d-flex gap-2 flex-wrap">
                                <?php if (!empty($customer['gender'])): ?>
                                    <span class="badge bg-light text-navy border">Gender: <?= ucfirst($customer['gender']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($customer['date_of_birth'])): ?>
                                    <span class="badge bg-light text-navy border">DOB: <?= date('M d, Y', strtotime($customer['date_of_birth'])) ?></span>
                                <?php endif; ?>
                                <span class="badge bg-light text-muted border">Registered: <?= date('M d, Y', strtotime($customer['created_at'])) ?> by <?= htmlspecialchars($customer['created_by_name']) ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($customer['notes'])): ?>
                        <div class="mt-3 p-3 bg-light rounded border">
                            <div class="small fw-semibold text-secondary mb-1"><i class="bi bi-info-circle text-teal me-1"></i> Medical Notes / Remarks:</div>
                            <div class="small text-navy"><?= nl2br(htmlspecialchars($customer['notes'])) ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Financial Summary KPIs -->
                <div class="col-md-5 border-start-md ps-md-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="text-muted smaller text-uppercase fw-semibold">Total Orders</div>
                                <h4 class="fw-bold text-navy mb-0"><?= $totalPurchasesCount ?></h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="text-muted smaller text-uppercase fw-semibold">Total Spent</div>
                                <h4 class="fw-bold text-teal mb-0"><?= format_currency($totalSpent) ?></h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="text-muted smaller text-uppercase fw-semibold">Prescriptions</div>
                                <h4 class="fw-bold text-navy mb-0"><?= count($prescriptions) ?></h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="text-muted smaller text-uppercase fw-semibold">Due Balance</div>
                                <h4 class="fw-bold <?= ($totalDue > 0) ? 'text-warning-emphasis' : 'text-success' ?> mb-0"><?= format_currency($totalDue) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Purchase History Section -->
    <div class="card card-saas mb-4">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-receipt text-teal me-2"></i> Purchase Order History
            </h6>
            <span class="badge bg-light text-navy border px-2 py-1"><?= $totalPurchasesCount ?> record(s)</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Invoice Number</th>
                            <th class="py-3">Date & Time</th>
                            <th class="py-3 text-center">Items</th>
                            <th class="py-3 text-end">Grand Total</th>
                            <th class="py-3 text-end">Paid Amount</th>
                            <th class="py-3 text-end">Due Balance</th>
                            <th class="py-3">Dispensed By</th>
                            <th class="pe-4 py-3 text-end" style="width: 90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($purchases)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted small">
                                    No sales transactions recorded for this customer yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($purchases as $sale): 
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
                                    <td class="text-center">
                                        <span class="badge bg-light text-navy border px-2 py-1"><?= (int)$sale['item_count'] ?> items</span>
                                    </td>
                                    <td class="text-end fw-bold text-navy">
                                        <?= format_currency($sale['grand_total']) ?>
                                    </td>
                                    <td class="text-end text-success fw-semibold">
                                        <?= format_currency($sale['paid_amount']) ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($isDue): ?>
                                            <span class="badge bg-warning text-dark px-2 py-1">Due: <?= format_currency($sale['due_amount']) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Paid</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><?= htmlspecialchars($sale['sold_by_name']) ?></span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a href="<?= BASE_URL ?>admin/sales/invoice.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View Receipt">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Prescriptions Section (Admin & Pharmacist) -->
    <div class="card card-saas">
        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-navy mb-0">
                <i class="bi bi-file-earmark-medical text-teal me-2"></i> Prescriptions & Doctor Directives
            </h6>
            <a href="<?= BASE_URL ?>admin/prescription/add_prescription.php?customer_id=<?= $customerId ?>" class="btn btn-teal btn-sm py-1 px-2" style="font-size: 0.78rem;">
                <i class="bi bi-plus-lg me-1"></i> Upload New Prescription
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Prescription Date</th>
                            <th class="py-3">Attending Doctor</th>
                            <th class="py-3">Document File</th>
                            <th class="py-3">Notes</th>
                            <th class="py-3">Uploaded By</th>
                            <th class="pe-4 py-3 text-end" style="width: 100px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($prescriptions)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted small">
                                    No prescriptions uploaded for this patient yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($prescriptions as $rx): 
                                $isPdf = (!empty($rx['file_path']) && str_ends_with(strtolower($rx['file_path']), '.pdf'));
                            ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-navy small"><?= date('M d, Y', strtotime($rx['prescription_date'])) ?></div>
                                        <div class="text-muted smaller" style="font-size: 0.72rem;">Uploaded <?= date('M d, Y', strtotime($rx['created_at'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-navy small"><?= htmlspecialchars($rx['doctor_name'] ?: 'Not Specified') ?></div>
                                    </td>
                                    <td>
                                        <?php if (!empty($rx['file_path'])): ?>
                                            <a href="<?= BASE_URL . htmlspecialchars($rx['file_path']) ?>" target="_blank" class="badge bg-light text-navy border text-decoration-none px-2 py-1">
                                                <i class="bi <?= $isPdf ? 'bi-file-earmark-pdf text-danger' : 'bi-file-earmark-image text-teal' ?> me-1"></i>
                                                <?= $isPdf ? 'View PDF' : 'View Image' ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small">No file</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted" style="max-width: 260px;">
                                        <div class="text-truncate"><?= htmlspecialchars($rx['notes'] ?: '-') ?></div>
                                    </td>
                                    <td>
                                        <span class="small text-secondary"><?= htmlspecialchars($rx['uploaded_by_name']) ?></span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a href="<?= BASE_URL ?>admin/prescription/view_prescription.php?id=<?= $rx['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View Prescription">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
