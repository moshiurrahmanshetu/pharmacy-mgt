<?php
/**
 * View Customer Details & Purchase History (Cashier)
 * Pharmacy Management System - Phase 5
 */

$allowed_roles = ['cashier', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$customerId = (int)($_GET['id'] ?? 0);
if ($customerId <= 0) {
    set_flash('danger', 'Invalid customer profile specified.');
    redirect('cashier/customer/customers.php');
}

try {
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
        redirect('cashier/customer/customers.php');
    }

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

} catch (PDOException $e) {
    error_log("Error retrieving customer profile (cashier): " . $e->getMessage());
    set_flash('danger', 'Database error retrieving customer details.');
    redirect('cashier/customer/customers.php');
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
            <p class="text-muted small mb-0">Retail customer overview and previous sales order history.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>cashier/customer/customers.php" class="btn btn-outline-secondary btn-sm">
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
                                <span class="badge bg-light text-muted border">Registered: <?= date('M d, Y', strtotime($customer['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($customer['notes'])): ?>
                        <div class="mt-3 p-3 bg-light rounded border">
                            <div class="small fw-semibold text-secondary mb-1"><i class="bi bi-info-circle text-teal me-1"></i> Customer Notes:</div>
                            <div class="small text-navy"><?= nl2br(htmlspecialchars($customer['notes'])) ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-5 border-start-md ps-md-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="text-muted smaller text-uppercase fw-semibold">Total Purchases</div>
                                <h4 class="fw-bold text-navy mb-0"><?= $totalPurchasesCount ?></h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="text-muted smaller text-uppercase fw-semibold">Total Spent</div>
                                <h4 class="fw-bold text-teal mb-0"><?= format_currency($totalSpent) ?></h4>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="p-3 bg-light rounded text-center">
                                <div class="text-muted smaller text-uppercase fw-semibold">Outstanding Due</div>
                                <h4 class="fw-bold <?= ($totalDue > 0) ? 'text-warning-emphasis' : 'text-success' ?> mb-0"><?= format_currency($totalDue) ?></h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Purchase History Section -->
    <div class="card card-saas">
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
                            <th class="pe-4 py-3 text-end" style="width: 90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($purchases)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted small">
                                    No sales transactions recorded for this customer yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($purchases as $sale): 
                                $isDue = ((float)$sale['due_amount'] > 0);
                            ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <a href="<?= BASE_URL ?>cashier/pos/invoice.php?id=<?= $sale['id'] ?>" class="text-decoration-none fw-bold font-monospace-sm text-navy">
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
                                    <td class="pe-4 text-end">
                                        <a href="<?= BASE_URL ?>cashier/pos/invoice.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-secondary" title="View Receipt">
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
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
