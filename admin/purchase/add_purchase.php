<?php
/**
 * New Purchase Entry (Admin Only)
 * Pharmacy Management System - Phase 3
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$nextInvoiceNo = generate_next_purchase_invoice();
$suppliersList = getSupplierList(true);

// Fetch all active medicines with default purchase prices
try {
    $medStmt = $pdo->query("
        SELECT id, name, generic_name, purchase_price, unit, strength 
        FROM medicines 
        WHERE status = 'active' 
        ORDER BY name ASC
    ");
    $medicinesList = $medStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching medicines for purchase: " . $e->getMessage());
    $medicinesList = [];
}

$page_title = 'New Purchase Entry';
$current_page = 'add_purchase';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">New Purchase Entry</h4>
            <p class="text-muted small mb-0">Record incoming stock from suppliers and automatically update batch inventory.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>admin/purchase/purchases.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> All Purchases
            </a>
        </div>
    </div>

    <!-- Purchase Form -->
    <form action="<?= BASE_URL ?>admin/purchase/process_purchase.php" method="POST" id="purchaseForm" class="needs-validation" novalidate>
        
        <!-- Header Information Card -->
        <div class="card card-saas mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="fw-bold text-navy mb-0">
                    <i class="bi bi-receipt text-teal me-2"></i> Invoice Information
                </h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="invoice_number" class="form-label small fw-semibold text-secondary">Invoice Number</label>
                        <input 
                            type="text" 
                            class="form-control font-monospace-sm fw-bold bg-light" 
                            id="invoice_number" 
                            name="invoice_number" 
                            value="<?= $nextInvoiceNo ?>" 
                            readonly
                        >
                        <div class="form-text text-muted small">Auto-generated sequential purchase reference.</div>
                    </div>

                    <div class="col-md-4">
                        <label for="supplier_id" class="form-label small fw-semibold text-secondary">Supplier / Vendor <span class="text-danger">*</span></label>
                        <select class="form-select" id="supplier_id" name="supplier_id" required>
                            <option value="">-- Choose Supplier --</option>
                            <?php foreach ($suppliersList as $sup): ?>
                                <option value="<?= $sup['id'] ?>">
                                    <?= htmlspecialchars($sup['supplier_name']) ?> <?= !empty($sup['company_name']) ? '(' . htmlspecialchars($sup['company_name']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select a supplier.</div>
                    </div>

                    <div class="col-md-4">
                        <label for="purchase_date" class="form-label small fw-semibold text-secondary">Purchase Date <span class="text-danger">*</span></label>
                        <input 
                            type="date" 
                            class="form-control" 
                            id="purchase_date" 
                            name="purchase_date" 
                            value="<?= date('Y-m-d') ?>" 
                            required
                        >
                        <div class="invalid-feedback">Please provide a valid purchase date.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Dynamic Line Items Table Card -->
        <div class="card card-saas mb-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-boxes text-teal me-2"></i> Purchase Line Items
                    </h6>
                    <span class="text-muted smaller" style="font-size: 0.78rem;">Select medicines, batch numbers, expiry dates, and unit quantities</span>
                </div>
                <button type="button" class="btn btn-teal btn-sm" id="addItemRowBtn">
                    <i class="bi bi-plus-lg me-1"></i> Add Medicine Row
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0" id="purchaseItemsTable">
                        <thead class="bg-light text-secondary small text-uppercase">
                            <tr>
                                <th class="ps-3 py-3" style="min-width: 250px;">Medicine</th>
                                <th class="py-3" style="min-width: 140px;">Batch / Lot No.</th>
                                <th class="py-3" style="min-width: 140px;">Expiry Date</th>
                                <th class="py-3" style="width: 120px;">Qty</th>
                                <th class="py-3" style="width: 140px;">Unit Cost ($)</th>
                                <th class="py-3 text-end" style="width: 140px;">Subtotal ($)</th>
                                <th class="pe-3 py-3 text-center" style="width: 60px;"></th>
                            </tr>
                        </thead>
                        <tbody id="itemsTableBody">
                            <!-- Initial First Row -->
                            <tr class="item-row" data-row-index="0">
                                <td class="ps-3 py-2">
                                    <select class="form-select form-select-sm med-select" name="items[0][medicine_id]" required>
                                        <option value="">-- Select Medicine --</option>
                                        <?php foreach ($medicinesList as $m): ?>
                                            <option 
                                                value="<?= $m['id'] ?>" 
                                                data-price="<?= $m['purchase_price'] ?>"
                                                data-unit="<?= htmlspecialchars($m['unit'] ?? 'Units') ?>"
                                            >
                                                <?= htmlspecialchars($m['name']) ?> (<?= htmlspecialchars($m['strength'] ?? '') ?> - <?= htmlspecialchars($m['unit'] ?? 'Box') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="py-2">
                                    <input type="text" class="form-control form-control-sm font-monospace-sm batch-input" name="items[0][batch_number]" placeholder="e.g. B2026-01" required>
                                </td>
                                <td class="py-2">
                                    <input type="date" class="form-control form-control-sm expiry-input" name="items[0][expiry_date]" min="<?= date('Y-m-d') ?>" required>
                                </td>
                                <td class="py-2">
                                    <input type="number" min="1" step="1" class="form-control form-control-sm text-center qty-input" name="items[0][quantity]" value="10" required>
                                </td>
                                <td class="py-2">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-light">$</span>
                                        <input type="number" min="0" step="0.01" class="form-control form-control-sm price-input" name="items[0][purchase_price]" value="0.00" required>
                                    </div>
                                </td>
                                <td class="py-2 text-end">
                                    <span class="fw-bold text-navy subtotal-display">$0.00</span>
                                </td>
                                <td class="pe-3 py-2 text-center">
                                    <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove item" disabled>
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Totals & Payment Summary Card -->
        <div class="row justify-content-end mb-4">
            <div class="col-lg-5 col-md-7">
                <div class="card card-saas p-4">
                    <h6 class="fw-bold text-navy border-bottom pb-2 mb-3">
                        <i class="bi bi-calculator text-teal me-1"></i> Payment Summary
                    </h6>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-secondary small fw-semibold">Gross Total Amount:</span>
                        <span class="fw-bold text-navy fs-5" id="grossTotalDisplay">$0.00</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <label for="discount" class="text-secondary small fw-semibold mb-0">Discount Amount ($):</label>
                        <div class="input-group input-group-sm" style="width: 140px;">
                            <span class="input-group-text bg-light text-muted">$</span>
                            <input type="number" min="0" step="0.01" class="form-control text-end" id="discount" name="discount" value="0.00">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <label for="paid_amount" class="text-secondary small fw-semibold mb-0">Paid Amount ($):</label>
                        <div class="input-group input-group-sm" style="width: 140px;">
                            <span class="input-group-text bg-light text-muted">$</span>
                            <input type="number" min="0" step="0.01" class="form-control text-end" id="paid_amount" name="paid_amount" value="0.00">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mb-4">
                        <span class="fw-bold text-navy">Net Due Balance:</span>
                        <span class="fw-bold fs-5 text-danger" id="dueAmountDisplay">$0.00</span>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-teal py-2 fw-semibold" id="submitPurchaseBtn">
                            <i class="bi bi-check-circle me-1"></i> Confirm & Save Purchase Order
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </form>
</div>

<!-- JavaScript for Dynamic Line Items & Live Calculation -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tableBody = document.getElementById('itemsTableBody');
    const addRowBtn = document.getElementById('addItemRowBtn');
    const grossTotalDisplay = document.getElementById('grossTotalDisplay');
    const discountInput = document.getElementById('discount');
    const paidInput = document.getElementById('paid_amount');
    const dueAmountDisplay = document.getElementById('dueAmountDisplay');

    // Medicines list options template
    const medicinesOptions = `
        <option value="">-- Select Medicine --</option>
        <?php foreach ($medicinesList as $m): ?>
            <option value="<?= $m['id'] ?>" data-price="<?= $m['purchase_price'] ?>" data-unit="<?= htmlspecialchars($m['unit'] ?? 'Units') ?>">
                <?= htmlspecialchars($m['name']) ?> (<?= htmlspecialchars($m['strength'] ?? '') ?> - <?= htmlspecialchars($m['unit'] ?? 'Box') ?>)
            </option>
        <?php endforeach; ?>
    `;

    let rowIndex = 0;

    // Recalculate row subtotal and grand totals
    function recalculateAll() {
        let grossTotal = 0;
        const rows = document.querySelectorAll('.item-row');

        rows.forEach(row => {
            const qtyInput = row.querySelector('.qty-input');
            const priceInput = row.querySelector('.price-input');
            const subtotalDisplay = row.querySelector('.subtotal-display');

            const qty = parseFloat(qtyInput.value) || 0;
            const price = parseFloat(priceInput.value) || 0;
            const subtotal = qty * price;

            subtotalDisplay.textContent = '$' + subtotal.toFixed(2);
            grossTotal += subtotal;
        });

        const discount = parseFloat(discountInput.value) || 0;
        const paid = parseFloat(paidInput.value) || 0;
        const due = Math.max(0, grossTotal - discount - paid);

        grossTotalDisplay.textContent = '$' + grossTotal.toFixed(2);
        dueAmountDisplay.textContent = '$' + due.toFixed(2);

        if (due > 0) {
            dueAmountDisplay.className = 'fw-bold fs-5 text-warning-emphasis';
        } else {
            dueAmountDisplay.className = 'fw-bold fs-5 text-success';
        }

        // Toggle delete button disabled state if only 1 row
        const deleteButtons = document.querySelectorAll('.remove-row-btn');
        deleteButtons.forEach(btn => {
            btn.disabled = (rows.length === 1);
        });
    }

    // Attach row events
    function attachRowEvents(row) {
        const medSelect = row.querySelector('.med-select');
        const priceInput = row.querySelector('.price-input');
        const qtyInput = row.querySelector('.qty-input');
        const removeBtn = row.querySelector('.remove-row-btn');

        // Auto prefill price when medicine is selected
        medSelect.addEventListener('change', () => {
            const selectedOpt = medSelect.options[medSelect.selectedIndex];
            const defaultPrice = selectedOpt ? selectedOpt.getAttribute('data-price') : 0;
            if (defaultPrice !== null && defaultPrice !== undefined) {
                priceInput.value = parseFloat(defaultPrice).toFixed(2);
            }
            recalculateAll();
        });

        qtyInput.addEventListener('input', recalculateAll);
        priceInput.addEventListener('input', recalculateAll);

        removeBtn.addEventListener('click', () => {
            if (document.querySelectorAll('.item-row').length > 1) {
                row.remove();
                recalculateAll();
            }
        });
    }

    // Add new repeatable row
    addRowBtn.addEventListener('click', () => {
        rowIndex++;
        const newRow = document.createElement('tr');
        newRow.className = 'item-row';
        newRow.setAttribute('data-row-index', rowIndex);

        newRow.innerHTML = `
            <td class="ps-3 py-2">
                <select class="form-select form-select-sm med-select" name="items[${rowIndex}][medicine_id]" required>
                    ${medicinesOptions}
                </select>
            </td>
            <td class="py-2">
                <input type="text" class="form-control form-control-sm font-monospace-sm batch-input" name="items[${rowIndex}][batch_number]" placeholder="e.g. B2026-0${rowIndex + 1}" required>
            </td>
            <td class="py-2">
                <input type="date" class="form-control form-control-sm expiry-input" name="items[${rowIndex}][expiry_date]" min="<?= date('Y-m-d') ?>" required>
            </td>
            <td class="py-2">
                <input type="number" min="1" step="1" class="form-control form-control-sm text-center qty-input" name="items[${rowIndex}][quantity]" value="10" required>
            </td>
            <td class="py-2">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light">$</span>
                    <input type="number" min="0" step="0.01" class="form-control form-control-sm price-input" name="items[${rowIndex}][purchase_price]" value="0.00" required>
                </div>
            </td>
            <td class="py-2 text-end">
                <span class="fw-bold text-navy subtotal-display">$0.00</span>
            </td>
            <td class="pe-3 py-2 text-center">
                <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove item">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        tableBody.appendChild(newRow);
        attachRowEvents(newRow);
        recalculateAll();
    });

    // Attach initial events to first row
    document.querySelectorAll('.item-row').forEach(row => attachRowEvents(row));

    discountInput.addEventListener('input', recalculateAll);
    paidInput.addEventListener('input', recalculateAll);

    // Initial calculation
    recalculateAll();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
