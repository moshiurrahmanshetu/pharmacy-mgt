<?php
/**
 * Point of Sale (POS) Terminal (Cashier)
 * Pharmacy Management System - Phase 4
 */

$allowed_roles = ['cashier', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$page_title = 'POS Terminal';
$current_page = 'pos';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Top POS Action Header -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
        <div>
            <h4 class="fw-bold text-navy mb-1">
                <i class="bi bi-calculator text-teal me-2"></i>Point of Sale (POS)
            </h4>
            <p class="text-muted small mb-0">Search medicines, pick batches with FEFO priority, and process retail sales.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-navy border px-3 py-2">
                <i class="bi bi-person-badge text-teal me-1"></i> Cashier: <strong><?= htmlspecialchars($user['full_name'] ?? 'Cashier') ?></strong>
            </span>
            <a href="<?= BASE_URL ?>cashier/pos/sales_history.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-clock-history me-1"></i> My Sales
            </a>
        </div>
    </div>

    <!-- Main POS Workspace: Two-Column Layout -->
    <div class="row g-3">
        
        <!-- LEFT COLUMN: Search & Medicine Catalogue -->
        <div class="col-lg-6 col-xl-7">
            <div class="card card-saas h-100">
                <div class="card-header bg-white border-bottom p-3">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted">
                            <i class="bi bi-search"></i>
                        </span>
                        <input 
                            type="text" 
                            id="medicineSearchInput" 
                            class="form-control border-start-0 ps-0" 
                            placeholder="Type medicine name, generic name, or brand..." 
                            autofocus
                        >
                        <button class="btn btn-outline-secondary" type="button" id="clearSearchBtn" title="Clear search">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>

                <div class="card-body p-3 overflow-auto" style="max-height: 620px;">
                    <!-- Loading Indicator -->
                    <div id="searchLoading" class="text-center py-4 d-none">
                        <div class="spinner-border spinner-border-sm text-teal me-2" role="status"></div>
                        <span class="text-muted small">Loading catalogue...</span>
                    </div>

                    <!-- Medicine Cards Grid / List -->
                    <div id="medicineListContainer" class="row g-2">
                        <!-- Populated via JavaScript -->
                    </div>

                    <!-- No Results Placeholder -->
                    <div id="noResultsState" class="text-center py-5 text-muted d-none">
                        <i class="bi bi-capsule fs-1 text-secondary opacity-50 d-block mb-2"></i>
                        <h6 class="fw-semibold text-secondary">No matching in-stock medicines found</h6>
                        <p class="small text-muted mb-0">Try searching with a different brand or generic keyword.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Dynamic Cart & Checkout -->
        <div class="col-lg-6 col-xl-5">
            <div class="card card-saas h-100 d-flex flex-column">
                
                <!-- Cart Header -->
                <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-cart3 text-teal fs-5"></i>
                        <h6 class="fw-bold text-navy mb-0">Current Order</h6>
                        <span class="badge bg-navy text-white rounded-pill px-2" id="cartItemCountBadge">0 items</span>
                    </div>
                    <button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" id="clearCartBtn" title="Reset Cart">
                        <i class="bi bi-trash me-1"></i> Clear Cart
                    </button>
                </div>

                <!-- Cart Items Table Container -->
                <div class="card-body p-0 flex-grow-1 overflow-auto" style="max-height: 280px; min-height: 180px;">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="cartTable">
                            <thead class="bg-light text-secondary smaller text-uppercase" style="font-size: 0.72rem;">
                                <tr>
                                    <th class="ps-3 py-2">Item / Batch</th>
                                    <th class="py-2 text-center" style="width: 100px;">Qty</th>
                                    <th class="py-2 text-end" style="width: 80px;">Price</th>
                                    <th class="py-2 text-end" style="width: 90px;">Subtotal</th>
                                    <th class="pe-3 py-2 text-center" style="width: 40px;"></th>
                                </tr>
                            </thead>
                            <tbody id="cartTableBody">
                                <!-- Cart Items Injected Here -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty Cart State -->
                    <div id="emptyCartState" class="text-center py-5 text-muted">
                        <i class="bi bi-cart-x fs-1 text-secondary opacity-50 d-block mb-2"></i>
                        <p class="small mb-0">Cart is empty. Select medicines from the left panel to begin sale.</p>
                    </div>
                </div>

                <!-- Cart Summary & Checkout Footer -->
                <div class="card-footer bg-light border-top p-3">
                    
                    <!-- Customer Information & Selection Section -->
                    <div class="mb-3 p-2 bg-white rounded border">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label smaller fw-bold text-navy mb-0">
                                <i class="bi bi-person text-teal me-1"></i> Patient / Customer
                            </label>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-xs btn-outline-teal py-0 px-2" style="font-size: 0.72rem;" id="quickAddCustModalBtn">
                                    <i class="bi bi-plus-lg me-1"></i> New
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;" id="walkInCustBtn">
                                    Walk-in
                                </button>
                            </div>
                        </div>

                        <!-- Selected Customer Display Box -->
                        <div id="selectedCustDisplay" class="d-flex justify-content-between align-items-center p-2 bg-light rounded mb-2 border border-teal-subtle">
                            <div class="overflow-hidden me-2">
                                <div class="fw-bold text-navy small text-truncate" id="selectedCustName">Walk-in Customer</div>
                                <div class="text-muted smaller" style="font-size: 0.72rem;" id="selectedCustPhone">Retail Walk-in</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-link text-secondary p-0 text-decoration-none" id="changeCustBtn" title="Change Customer">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                        </div>

                        <!-- Searchable Customer Input with Dropdown (Hidden when selected) -->
                        <div id="custSearchWrapper" class="position-relative d-none">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" class="form-control" id="custSearchInput" placeholder="Search patient name or phone..." autocomplete="off">
                                <button class="btn btn-outline-secondary" type="button" id="closeCustSearchBtn"><i class="bi bi-x"></i></button>
                            </div>
                            <!-- Autocomplete Dropdown List -->
                            <div id="custSearchResults" class="list-group position-absolute w-100 shadow-sm mt-1 d-none" style="z-index: 1050; max-height: 180px; overflow-y: auto;">
                            </div>
                        </div>

                        <!-- Hidden Inputs -->
                        <input type="hidden" id="customerIdInput" value="">
                        <input type="hidden" id="customerNameInput" value="Walk-in Customer">
                        <input type="hidden" id="customerPhoneInput" value="">
                    </div>

                    <!-- Totals & Payment Calculations -->
                    <div class="bg-white p-3 rounded border mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small text-secondary">Subtotal:</span>
                            <span class="fw-bold text-navy" id="posSubtotalDisplay">$0.00</span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="posDiscountInput" class="small text-secondary mb-0">Discount ($):</label>
                            <div class="input-group input-group-sm" style="width: 120px;">
                                <span class="input-group-text bg-light text-muted">$</span>
                                <input type="number" min="0" step="0.01" class="form-control text-end" id="posDiscountInput" value="0.00">
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top mb-2">
                            <span class="fw-bold text-navy">Grand Total:</span>
                            <span class="fw-bold fs-5 text-navy" id="posGrandTotalDisplay">$0.00</span>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="posPaidInput" class="small text-secondary fw-semibold mb-0">Paid Amount ($):</label>
                            <div class="input-group input-group-sm" style="width: 120px;">
                                <span class="input-group-text bg-light text-muted">$</span>
                                <input type="number" min="0" step="0.01" class="form-control text-end" id="posPaidInput" value="0.00">
                            </div>
                        </div>

                        <!-- Quick Cash Shortcuts -->
                        <div class="d-flex gap-1 justify-content-end mb-2">
                            <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" style="font-size: 0.72rem;" id="quickExactPayBtn">Exact</button>
                            <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" style="font-size: 0.72rem;" id="quick10Btn">$10</button>
                            <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" style="font-size: 0.72rem;" id="quick20Btn">$20</button>
                            <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" style="font-size: 0.72rem;" id="quick50Btn">$50</button>
                            <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" style="font-size: 0.72rem;" id="quick100Btn">$100</button>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <span class="small fw-semibold text-secondary">Due Balance:</span>
                            <span class="fw-bold" id="posDueDisplay">$0.00</span>
                        </div>
                    </div>

                    <!-- Checkout Action Button -->
                    <button type="button" class="btn btn-teal w-100 py-2 fw-semibold shadow-sm" id="completeSaleBtn" disabled>
                        <i class="bi bi-check2-circle me-1"></i> Complete & Print Invoice
                    </button>

                </div>

            </div>
        </div>

    </div>
</div>

<!-- =========================================================================
     Quick Add Customer Modal
     ========================================================================= -->
<div class="modal fade" id="quickAddCustomerModal" tabindex="-1" aria-labelledby="quickAddCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-navy" id="quickAddCustomerModalLabel">
                    <i class="bi bi-person-plus text-teal me-1"></i> Quick Register Patient / Customer
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form id="quickAddCustomerForm">
                    <input type="hidden" name="ajax" value="1">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="quickCustName" class="form-label small fw-semibold text-secondary">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="quickCustName" name="full_name" placeholder="e.g. Jane Doe" required>
                        </div>
                        <div class="col-md-6">
                            <label for="quickCustPhone" class="form-label small fw-semibold text-secondary">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="quickCustPhone" name="phone" placeholder="e.g. 555-0192" required>
                        </div>
                        <div class="col-md-6">
                            <label for="quickCustEmail" class="form-label small fw-semibold text-secondary">Email</label>
                            <input type="email" class="form-control form-control-sm" id="quickCustEmail" name="email" placeholder="Optional email">
                        </div>
                        <div class="col-12">
                            <label for="quickCustAddress" class="form-label small fw-semibold text-secondary">Address / Notes</label>
                            <input type="text" class="form-control form-control-sm" id="quickCustAddress" name="address" placeholder="Address or medical remarks">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-teal btn-sm px-3" id="saveQuickCustBtn">
                            <i class="bi bi-check2 me-1"></i> Save & Select
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     FEFO Batch Selection Modal
     ========================================================================= -->
<div class="modal fade" id="batchSelectModal" tabindex="-1" aria-labelledby="batchSelectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <div>
                    <h6 class="modal-title fw-bold text-navy" id="batchSelectModalLabel">
                        <i class="bi bi-box-seam text-teal me-1"></i> Select Batch & Quantity
                    </h6>
                    <div class="text-muted smaller" id="modalMedicineNameHeader">Medicine Name</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                
                <!-- Batch Choice Options (FEFO Highlighted) -->
                <label class="form-label small fw-semibold text-secondary mb-2">Available Batches (FEFO First-Expiry-First-Out):</label>
                <div class="list-group mb-3" id="modalBatchListGroup">
                    <!-- Batch radios injected dynamically -->
                </div>

                <!-- Quantity Selection -->
                <div class="mb-3">
                    <label for="modalItemQty" class="form-label small fw-semibold text-secondary">Quantity to Sell:</label>
                    <div class="input-group">
                        <button class="btn btn-outline-secondary" type="button" id="qtyMinusBtn">-</button>
                        <input type="number" class="form-control text-center fw-bold" id="modalItemQty" value="1" min="1" max="100">
                        <button class="btn btn-outline-secondary" type="button" id="qtyPlusBtn">+</button>
                    </div>
                    <div class="form-text small text-muted" id="modalStockHelper">Max available: 0</div>
                </div>

                <div class="p-3 bg-light rounded border d-flex justify-content-between align-items-center">
                    <span class="small text-secondary">Unit Price: <strong class="text-navy" id="modalUnitPriceDisplay">$0.00</strong></span>
                    <span class="small text-secondary">Item Subtotal: <strong class="text-teal fs-6" id="modalSubtotalDisplay">$0.00</strong></span>
                </div>

            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-teal btn-sm px-3" id="confirmAddToCartBtn">
                    <i class="bi bi-cart-plus me-1"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>
</div>

<!-- SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // --- State Variables ---
    let medicinesCatalogue = [];
    let cart = []; // Array of { medicine_id, medicine_name, batch_id, batch_number, expiry_date, unit_price, quantity, max_stock, unit }
    let currentSelectedMedicine = null;
    let currentSelectedBatch = null;

    // --- DOM Elements ---
    const searchInput = document.getElementById('medicineSearchInput');
    const clearSearchBtn = document.getElementById('clearSearchBtn');
    const loadingEl = document.getElementById('searchLoading');
    const medicineListContainer = document.getElementById('medicineListContainer');
    const noResultsState = document.getElementById('noResultsState');

    const cartTableBody = document.getElementById('cartTableBody');
    const emptyCartState = document.getElementById('emptyCartState');
    const cartCountBadge = document.getElementById('cartItemCountBadge');
    const clearCartBtn = document.getElementById('clearCartBtn');

    const customerIdInput = document.getElementById('customerIdInput');
    const customerNameInput = document.getElementById('customerNameInput');
    const customerPhoneInput = document.getElementById('customerPhoneInput');
    const selectedCustDisplay = document.getElementById('selectedCustDisplay');
    const selectedCustName = document.getElementById('selectedCustName');
    const selectedCustPhone = document.getElementById('selectedCustPhone');
    const changeCustBtn = document.getElementById('changeCustBtn');
    const custSearchWrapper = document.getElementById('custSearchWrapper');
    const custSearchInput = document.getElementById('custSearchInput');
    const custSearchResults = document.getElementById('custSearchResults');
    const closeCustSearchBtn = document.getElementById('closeCustSearchBtn');
    const walkInCustBtn = document.getElementById('walkInCustBtn');
    const quickAddCustModalBtn = document.getElementById('quickAddCustModalBtn');
    const quickAddCustomerModal = new bootstrap.Modal(document.getElementById('quickAddCustomerModal'));
    const quickAddCustomerForm = document.getElementById('quickAddCustomerForm');

    const posSubtotalDisplay = document.getElementById('posSubtotalDisplay');
    const posDiscountInput = document.getElementById('posDiscountInput');
    const posGrandTotalDisplay = document.getElementById('posGrandTotalDisplay');
    const posPaidInput = document.getElementById('posPaidInput');
    const posDueDisplay = document.getElementById('posDueDisplay');
    const completeSaleBtn = document.getElementById('completeSaleBtn');

    // Customer Selection Logic
    function selectCustomer(id, name, phone) {
        if (id) {
            customerIdInput.value = id;
            customerNameInput.value = name;
            customerPhoneInput.value = phone || '';
            selectedCustName.textContent = name;
            selectedCustPhone.textContent = phone ? `Phone: ${phone}` : 'Registered Patient';
        } else {
            customerIdInput.value = '';
            customerNameInput.value = 'Walk-in Customer';
            customerPhoneInput.value = '';
            selectedCustName.textContent = 'Walk-in Customer';
            selectedCustPhone.textContent = 'Retail Walk-in';
        }

        custSearchWrapper.classList.add('d-none');
        selectedCustDisplay.classList.remove('d-none');
        custSearchResults.classList.add('d-none');
        custSearchInput.value = '';
    }

    changeCustBtn.addEventListener('click', () => {
        selectedCustDisplay.classList.add('d-none');
        custSearchWrapper.classList.remove('d-none');
        custSearchInput.focus();
    });

    closeCustSearchBtn.addEventListener('click', () => {
        custSearchWrapper.classList.add('d-none');
        selectedCustDisplay.classList.remove('d-none');
        custSearchResults.classList.add('d-none');
    });

    walkInCustBtn.addEventListener('click', () => {
        selectCustomer(null, 'Walk-in Customer', '');
    });

    quickAddCustModalBtn.addEventListener('click', () => {
        quickAddCustomerForm.reset();
        quickAddCustomerModal.show();
    });

    // Quick-Add Form AJAX Submit
    quickAddCustomerForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(quickAddCustomerForm);
        formData.append('ajax', '1');

        const saveBtn = document.getElementById('saveQuickCustBtn');
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...';

        fetch('<?= BASE_URL ?>cashier/customer/add_customer.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="bi bi-check2 me-1"></i> Save & Select';
            if (data.success) {
                quickAddCustomerModal.hide();
                selectCustomer(data.customer_id, data.full_name, data.phone);
                Swal.fire({
                    icon: 'success',
                    title: 'Customer Registered',
                    text: `Customer ${data.full_name} registered and selected for this sale.`,
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Registration Error',
                    text: data.message || 'Could not register customer.'
                });
            }
        })
        .catch(err => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = '<i class="bi bi-check2 me-1"></i> Save & Select';
            console.error(err);
            Swal.fire({ icon: 'error', title: 'Network Error', text: 'Error connecting to server.' });
        });
    });

    // Live Customer Search Autocomplete
    let custSearchTimeout = null;
    custSearchInput.addEventListener('input', () => {
        clearTimeout(custSearchTimeout);
        const q = custSearchInput.value.trim();
        if (q.length < 1) {
            custSearchResults.classList.add('d-none');
            custSearchResults.innerHTML = '';
            return;
        }

        custSearchTimeout = setTimeout(() => {
            fetch(`<?= BASE_URL ?>cashier/pos/ajax_search_customer.php?q=${encodeURIComponent(q)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.customers && data.customers.length > 0) {
                        custSearchResults.innerHTML = '';
                        data.customers.forEach(c => {
                            const a = document.createElement('a');
                            a.href = '#';
                            a.className = 'list-group-item list-group-item-action py-2 px-3';
                            a.innerHTML = `
                                <div class="d-flex justify-content-between align-items-center">
                                    <strong class="text-navy small">${c.full_name}</strong>
                                    <span class="badge bg-light text-secondary border font-monospace-sm smaller">${c.phone}</span>
                                </div>
                                ${c.address ? `<div class="smaller text-muted text-truncate" style="font-size: 0.72rem;">${c.address}</div>` : ''}
                            `;
                            a.addEventListener('click', (ev) => {
                                ev.preventDefault();
                                selectCustomer(c.id, c.full_name, c.phone);
                            });
                            custSearchResults.appendChild(a);
                        });
                        custSearchResults.classList.remove('d-none');
                    } else {
                        custSearchResults.innerHTML = `
                            <div class="list-group-item text-muted small py-2 px-3">
                                No matching customers found. 
                                <button type="button" class="btn btn-link btn-xs p-0 text-teal" id="inlineQuickAddBtn">Quick Add?</button>
                            </div>
                        `;
                        const inlineAdd = document.getElementById('inlineQuickAddBtn');
                        if (inlineAdd) {
                            inlineAdd.addEventListener('click', () => {
                                custSearchResults.classList.add('d-none');
                                quickAddCustomerForm.reset();
                                document.getElementById('quickCustName').value = q;
                                quickAddCustomerModal.show();
                            });
                        }
                        custSearchResults.classList.remove('d-none');
                    }
                })
                .catch(err => {
                    console.error("Customer search error:", err);
                });
        }, 250);
    });

    // Batch Modal Elements
    const batchModalEl = document.getElementById('batchSelectModal');
    const batchModal = new bootstrap.Modal(batchModalEl);
    const modalMedHeader = document.getElementById('modalMedicineNameHeader');
    const modalBatchListGroup = document.getElementById('modalBatchListGroup');
    const modalItemQty = document.getElementById('modalItemQty');
    const modalStockHelper = document.getElementById('modalStockHelper');
    const modalUnitPriceDisplay = document.getElementById('modalUnitPriceDisplay');
    const modalSubtotalDisplay = document.getElementById('modalSubtotalDisplay');
    const confirmAddToCartBtn = document.getElementById('confirmAddToCartBtn');
    const qtyMinusBtn = document.getElementById('qtyMinusBtn');
    const qtyPlusBtn = document.getElementById('qtyPlusBtn');

    // 1. Fetch & Render Medicines
    function fetchMedicines(query = '') {
        loadingEl.classList.remove('d-none');
        noResultsState.classList.add('d-none');
        medicineListContainer.innerHTML = '';

        fetch(`<?= BASE_URL ?>cashier/pos/ajax_search_medicine.php?q=${encodeURIComponent(query)}`)
            .then(res => res.json())
            .then(data => {
                loadingEl.classList.add('d-none');
                if (data.success && data.medicines && data.medicines.length > 0) {
                    medicinesCatalogue = data.medicines;
                    renderMedicineList(data.medicines);
                } else {
                    medicinesCatalogue = [];
                    noResultsState.classList.remove('d-none');
                }
            })
            .catch(err => {
                loadingEl.classList.add('d-none');
                console.error("Search error:", err);
            });
    }

    function renderMedicineList(medicines) {
        medicineListContainer.innerHTML = '';
        medicines.forEach(m => {
            const col = document.createElement('div');
            col.className = 'col-md-6 col-12';

            col.innerHTML = `
                <div class="card card-hover border p-3 cursor-pointer medicine-card h-100" data-med-id="${m.id}">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <h6 class="fw-bold text-navy mb-0 text-truncate" title="${m.name}">${m.name}</h6>
                        <span class="badge bg-light text-teal border font-monospace-sm">$${parseFloat(m.selling_price).toFixed(2)}</span>
                    </div>
                    <div class="text-muted smaller mb-2 text-truncate" style="font-size: 0.78rem;">
                        ${m.generic_name} &bull; <span class="text-secondary">${m.strength} (${m.unit})</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge bg-success-subtle text-success border border-success-subtle smaller" style="font-size: 0.72rem;">
                            <i class="bi bi-box-seam me-1"></i>Stock: ${m.total_stock}
                        </span>
                        <button type="button" class="btn btn-sm btn-outline-teal py-0 px-2 select-med-btn" style="font-size: 0.75rem;">
                            Select <i class="bi bi-plus"></i>
                        </button>
                    </div>
                </div>
            `;

            col.querySelector('.medicine-card').addEventListener('click', () => {
                openBatchModal(m);
            });

            medicineListContainer.appendChild(col);
        });
    }

    // Live Debounced Search
    let searchTimeout = null;
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            fetchMedicines(searchInput.value.trim());
        }, 300);
    });

    clearSearchBtn.addEventListener('click', () => {
        searchInput.value = '';
        fetchMedicines('');
    });

    // 2. FEFO Batch Selection Modal
    function openBatchModal(medicine) {
        currentSelectedMedicine = medicine;
        modalMedHeader.textContent = `${medicine.name} (${medicine.strength} - ${medicine.unit}) - $${parseFloat(medicine.selling_price).toFixed(2)}`;
        modalUnitPriceDisplay.textContent = `$${parseFloat(medicine.selling_price).toFixed(2)}`;
        
        modalBatchListGroup.innerHTML = '';
        if (!medicine.batches || medicine.batches.length === 0) {
            Swal.fire({ icon: 'warning', title: 'No Available Stock', text: 'No active batches with stock found for this medicine.' });
            return;
        }

        medicine.batches.forEach((b, idx) => {
            const isFirst = (idx === 0);
            const itemLabel = document.createElement('label');
            itemLabel.className = `list-group-item list-group-item-action d-flex justify-content-between align-items-center p-3 ${isFirst ? 'active-batch-choice' : ''}`;
            
            const fefoTag = isFirst ? '<span class="badge bg-teal text-white ms-2">Recommended (FEFO)</span>' : '';
            
            itemLabel.innerHTML = `
                <div class="d-flex align-items-center gap-2">
                    <input class="form-check-input me-1 batch-radio" type="radio" name="batchRadioChoice" value="${b.id}" ${isFirst ? 'checked' : ''}>
                    <div>
                        <div class="fw-bold text-navy small">Batch: ${b.batch_number} ${fefoTag}</div>
                        <div class="smaller text-muted" style="font-size: 0.75rem;">Expiry: ${b.expiry_date} (${b.expiry_status.label})</div>
                    </div>
                </div>
                <span class="badge bg-light text-navy border font-monospace-sm">${b.quantity} in stock</span>
            `;

            itemLabel.addEventListener('click', () => {
                const radio = itemLabel.querySelector('.batch-radio');
                radio.checked = true;
                currentSelectedBatch = b;
                updateModalCalculations();
            });

            modalBatchListGroup.appendChild(itemLabel);

            if (isFirst) {
                currentSelectedBatch = b;
            }
        });

        modalItemQty.value = 1;
        updateModalCalculations();
        batchModal.show();
    }

    function updateModalCalculations() {
        if (!currentSelectedBatch || !currentSelectedMedicine) return;
        
        const maxStock = currentSelectedBatch.quantity;
        modalItemQty.max = maxStock;
        modalStockHelper.textContent = `Max available in this batch: ${maxStock}`;

        let qty = parseInt(modalItemQty.value, 10) || 1;
        if (qty > maxStock) qty = maxStock;
        if (qty < 1) qty = 1;
        modalItemQty.value = qty;

        const subtotal = qty * parseFloat(currentSelectedMedicine.selling_price);
        modalSubtotalDisplay.textContent = `$${subtotal.toFixed(2)}`;
    }

    modalItemQty.addEventListener('input', updateModalCalculations);
    qtyMinusBtn.addEventListener('click', () => {
        let q = parseInt(modalItemQty.value, 10) || 1;
        if (q > 1) {
            modalItemQty.value = q - 1;
            updateModalCalculations();
        }
    });
    qtyPlusBtn.addEventListener('click', () => {
        let q = parseInt(modalItemQty.value, 10) || 1;
        const maxStock = currentSelectedBatch ? currentSelectedBatch.quantity : 1;
        if (q < maxStock) {
            modalItemQty.value = q + 1;
            updateModalCalculations();
        }
    });

    // 3. Add to Cart
    confirmAddToCartBtn.addEventListener('click', () => {
        if (!currentSelectedMedicine || !currentSelectedBatch) return;

        const qty = parseInt(modalItemQty.value, 10) || 1;
        const batchId = currentSelectedBatch.id;

        const existingIdx = cart.findIndex(c => c.batch_id === batchId);
        if (existingIdx !== -1) {
            const newTotalQty = cart[existingIdx].quantity + qty;
            if (newTotalQty > currentSelectedBatch.quantity) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Stock Exceeded',
                    text: `Cannot add more than available batch stock (${currentSelectedBatch.quantity}). You already have ${cart[existingIdx].quantity} in cart.`
                });
                return;
            }
            cart[existingIdx].quantity = newTotalQty;
        } else {
            cart.push({
                medicine_id: currentSelectedMedicine.id,
                medicine_name: currentSelectedMedicine.name,
                unit: currentSelectedMedicine.unit,
                batch_id: currentSelectedBatch.id,
                batch_number: currentSelectedBatch.batch_number,
                expiry_date: currentSelectedBatch.expiry_date,
                unit_price: parseFloat(currentSelectedMedicine.selling_price),
                quantity: qty,
                max_stock: currentSelectedBatch.quantity
            });
        }

        batchModal.hide();
        renderCart();
    });

    // 4. Render Cart & Live Calculation
    function renderCart() {
        cartTableBody.innerHTML = '';
        if (cart.length === 0) {
            emptyCartState.classList.remove('d-none');
            cartCountBadge.textContent = '0 items';
            completeSaleBtn.disabled = true;
        } else {
            emptyCartState.classList.add('d-none');
            cartCountBadge.textContent = `${cart.length} item(s)`;
            completeSaleBtn.disabled = false;

            cart.forEach((item, index) => {
                const tr = document.createElement('tr');
                const lineSubtotal = item.quantity * item.unit_price;

                tr.innerHTML = `
                    <td class="ps-3 py-2">
                        <div class="fw-bold text-navy text-truncate small" style="max-width: 140px;" title="${item.medicine_name}">${item.medicine_name}</div>
                        <span class="badge bg-light text-secondary border font-monospace-sm smaller" style="font-size: 0.68rem;">
                            Batch: ${item.batch_number}
                        </span>
                    </td>
                    <td class="py-2 text-center">
                        <input 
                            type="number" 
                            class="form-control form-control-sm text-center cart-qty-input" 
                            value="${item.quantity}" 
                            min="1" 
                            max="${item.max_stock}" 
                            data-index="${index}"
                            style="width: 65px; margin: 0 auto;"
                        >
                    </td>
                    <td class="py-2 text-end small">$${item.unit_price.toFixed(2)}</td>
                    <td class="py-2 text-end fw-bold text-navy small">$${lineSubtotal.toFixed(2)}</td>
                    <td class="pe-3 py-2 text-center">
                        <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-cart-item-btn" data-index="${index}" title="Remove item">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    </td>
                `;

                tr.querySelector('.cart-qty-input').addEventListener('change', (e) => {
                    let val = parseInt(e.target.value, 10) || 1;
                    if (val > item.max_stock) {
                        val = item.max_stock;
                        e.target.value = val;
                        Swal.fire({ icon: 'warning', title: 'Max Stock Reached', text: `Only ${item.max_stock} units available in this batch.` });
                    }
                    if (val < 1) val = 1;
                    cart[index].quantity = val;
                    renderCart();
                });

                tr.querySelector('.remove-cart-item-btn').addEventListener('click', () => {
                    cart.splice(index, 1);
                    renderCart();
                });

                cartTableBody.appendChild(tr);
            });
        }

        recalculateCartTotals();
    }

    function recalculateCartTotals() {
        let subtotal = 0;
        cart.forEach(item => {
            subtotal += item.quantity * item.unit_price;
        });

        const discount = Math.max(0, parseFloat(posDiscountInput.value) || 0);
        const grandTotal = Math.max(0, subtotal - discount);
        const paid = Math.max(0, parseFloat(posPaidInput.value) || 0);
        const due = Math.max(0, grandTotal - paid);

        posSubtotalDisplay.textContent = `$${subtotal.toFixed(2)}`;
        posGrandTotalDisplay.textContent = `$${grandTotal.toFixed(2)}`;
        posDueDisplay.textContent = `$${due.toFixed(2)}`;

        if (due > 0) {
            posDueDisplay.className = 'fw-bold text-warning-emphasis';
        } else {
            posDueDisplay.className = 'fw-bold text-success';
        }
    }

    posDiscountInput.addEventListener('input', recalculateCartTotals);
    posPaidInput.addEventListener('input', recalculateCartTotals);

    // Quick Pay Buttons
    document.getElementById('quickExactPayBtn').addEventListener('click', () => {
        let subtotal = 0;
        cart.forEach(item => { subtotal += item.quantity * item.unit_price; });
        const discount = Math.max(0, parseFloat(posDiscountInput.value) || 0);
        posPaidInput.value = Math.max(0, subtotal - discount).toFixed(2);
        recalculateCartTotals();
    });

    ['10', '20', '50', '100'].forEach(amt => {
        document.getElementById(`quick${amt}Btn`).addEventListener('click', () => {
            posPaidInput.value = parseFloat(amt).toFixed(2);
            recalculateCartTotals();
        });
    });

    clearCartBtn.addEventListener('click', () => {
        if (cart.length > 0) {
            cart = [];
            renderCart();
        }
    });

    // 5. Complete Sale via AJAX Post
    completeSaleBtn.addEventListener('click', () => {
        if (cart.length === 0) {
            Swal.fire({ icon: 'warning', title: 'Cart Empty', text: 'Please add items to cart before proceeding.' });
            return;
        }

        const customerId = customerIdInput.value ? parseInt(customerIdInput.value, 10) : null;
        const customerName = customerNameInput.value.trim() || 'Walk-in Customer';
        const customerPhone = customerPhoneInput.value.trim();
        const discount = Math.max(0, parseFloat(posDiscountInput.value) || 0);
        const paidAmount = Math.max(0, parseFloat(posPaidInput.value) || 0);

        const payload = {
            customer_id: customerId,
            customer_name: customerName,
            customer_phone: customerPhone,
            discount: discount,
            paid_amount: paidAmount,
            items: cart.map(c => ({
                medicine_id: c.medicine_id,
                batch_id: c.batch_id,
                quantity: c.quantity,
                unit_price: c.unit_price
            }))
        };

        completeSaleBtn.disabled = true;
        completeSaleBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Processing Sale...';

        fetch('<?= BASE_URL ?>cashier/pos/process_sale.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.href = `<?= BASE_URL ?>cashier/pos/invoice.php?id=${data.sale_id}`;
            } else {
                completeSaleBtn.disabled = false;
                completeSaleBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Complete & Print Invoice';
                Swal.fire({
                    icon: 'error',
                    title: 'Sale Failed',
                    text: data.message || 'An unexpected error occurred during sale processing.',
                    confirmButtonColor: '#0f172a'
                });
            }
        })
        .catch(err => {
            completeSaleBtn.disabled = false;
            completeSaleBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Complete & Print Invoice';
            Swal.fire({
                icon: 'error',
                title: 'Network Error',
                text: 'Could not connect to server to process sale.',
                confirmButtonColor: '#0f172a'
            });
        });
    });

    // Initial Load
    fetchMedicines('');
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

