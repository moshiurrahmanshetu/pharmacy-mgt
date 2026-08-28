<?php
/**
 * Supplier Management (Admin Only)
 * Pharmacy Management System - Phase 3
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Handle Form / AJAX Actions (Add, Edit, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    if ($action === 'add') {
        $supplier_name  = trim($_POST['supplier_name'] ?? '');
        $company_name   = trim($_POST['company_name'] ?? '');
        $phone          = trim($_POST['phone'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $address        = trim($_POST['address'] ?? '');
        $contact_person = trim($_POST['contact_person'] ?? '');
        $status         = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if (empty($supplier_name)) {
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Supplier name is required.']);
                exit();
            }
            set_flash('danger', 'Supplier name is required.');
            redirect('admin/supplier/suppliers.php');
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO suppliers (
                    supplier_name, company_name, phone, email, address, contact_person, status
                ) VALUES (
                    :sname, :cname, :phone, :email, :address, :contact, :status
                )
            ");
            $stmt->execute([
                ':sname'   => $supplier_name,
                ':cname'   => $company_name ?: null,
                ':phone'   => $phone ?: null,
                ':email'   => $email ?: null,
                ':address' => $address ?: null,
                ':contact' => $contact_person ?: null,
                ':status'  => $status
            ]);

            if ($isAjax) {
                echo json_encode(['success' => true, 'message' => 'Supplier registered successfully!']);
                exit();
            }
            set_flash('success', 'Supplier "' . htmlspecialchars($supplier_name) . '" added successfully.');
            redirect('admin/supplier/suppliers.php');

        } catch (PDOException $e) {
            error_log("Error adding supplier: " . $e->getMessage());
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Database error creating supplier.']);
                exit();
            }
            set_flash('danger', 'Database error creating supplier.');
            redirect('admin/supplier/suppliers.php');
        }

    } elseif ($action === 'edit') {
        $id             = (int)($_POST['id'] ?? 0);
        $supplier_name  = trim($_POST['supplier_name'] ?? '');
        $company_name   = trim($_POST['company_name'] ?? '');
        $phone          = trim($_POST['phone'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $address        = trim($_POST['address'] ?? '');
        $contact_person = trim($_POST['contact_person'] ?? '');
        $status         = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if ($id <= 0 || empty($supplier_name)) {
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Invalid supplier ID or empty supplier name.']);
                exit();
            }
            set_flash('danger', 'Invalid supplier data.');
            redirect('admin/supplier/suppliers.php');
        }

        try {
            $stmt = $pdo->prepare("
                UPDATE suppliers SET
                    supplier_name  = :sname,
                    company_name   = :cname,
                    phone          = :phone,
                    email          = :email,
                    address        = :address,
                    contact_person = :contact,
                    status         = :status
                WHERE id = :id
            ");
            $stmt->execute([
                ':sname'   => $supplier_name,
                ':cname'   => $company_name ?: null,
                ':phone'   => $phone ?: null,
                ':email'   => $email ?: null,
                ':address' => $address ?: null,
                ':contact' => $contact_person ?: null,
                ':status'  => $status,
                ':id'      => $id
            ]);

            if ($isAjax) {
                echo json_encode(['success' => true, 'message' => 'Supplier updated successfully!']);
                exit();
            }
            set_flash('success', 'Supplier updated successfully.');
            redirect('admin/supplier/suppliers.php');

        } catch (PDOException $e) {
            error_log("Error updating supplier: " . $e->getMessage());
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Database error updating supplier.']);
                exit();
            }
            set_flash('danger', 'Database error updating supplier.');
            redirect('admin/supplier/suppliers.php');
        }

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Invalid supplier ID.']);
                exit();
            }
            set_flash('danger', 'Invalid supplier ID.');
            redirect('admin/supplier/suppliers.php');
        }

        try {
            // Check if any purchase orders/invoices exist for this supplier
            $chk = $pdo->prepare("SELECT COUNT(*) FROM purchases WHERE supplier_id = :id");
            $chk->execute([':id' => $id]);
            $purCount = (int)$chk->fetchColumn();

            if ($purCount > 0) {
                $msg = "Cannot delete: {$purCount} purchase invoice(s) are linked to this supplier. Deletion is restricted to preserve financial records.";
                if ($isAjax) {
                    echo json_encode(['success' => false, 'message' => $msg]);
                    exit();
                }
                set_flash('danger', $msg);
                redirect('admin/supplier/suppliers.php');
            }

            $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id = :id");
            $stmt->execute([':id' => $id]);

            if ($isAjax) {
                echo json_encode(['success' => true, 'message' => 'Supplier removed successfully!']);
                exit();
            }
            set_flash('success', 'Supplier deleted successfully.');
            redirect('admin/supplier/suppliers.php');

        } catch (PDOException $e) {
            error_log("Error deleting supplier: " . $e->getMessage());
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Database constraint prevented supplier deletion.']);
                exit();
            }
            set_flash('danger', 'Cannot delete supplier due to a database constraint.');
            redirect('admin/supplier/suppliers.php');
        }
    }
}

// Fetch all suppliers with purchase counts
try {
    $stmt = $pdo->query("
        SELECT 
            s.*,
            COUNT(p.id) AS purchase_count,
            COALESCE(SUM(p.total_amount), 0) AS total_purchased
        FROM suppliers s
        LEFT JOIN purchases p ON p.supplier_id = s.id
        GROUP BY s.id, s.supplier_name, s.company_name, s.phone, s.email, s.address, s.contact_person, s.status, s.created_at
        ORDER BY s.supplier_name ASC
    ");
    $suppliers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching suppliers: " . $e->getMessage());
    $suppliers = [];
}

$page_title = 'Suppliers';
$current_page = 'suppliers';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Pharmaceutical Suppliers</h4>
            <p class="text-muted small mb-0">Manage authorized medicine vendors, manufacturers, and supply partners.</p>
        </div>
        <div>
            <button type="button" class="btn btn-teal" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
                <i class="bi bi-plus-lg me-1"></i> Add New Supplier
            </button>
        </div>
    </div>

    <!-- Suppliers Table Card -->
    <div class="card card-saas">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3">Supplier & Company</th>
                            <th class="py-3">Contact Person</th>
                            <th class="py-3">Phone & Email</th>
                            <th class="py-3">Address</th>
                            <th class="py-3 text-center">Invoices</th>
                            <th class="py-3 text-center">Status</th>
                            <th class="pe-4 py-3 text-end" style="width: 130px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($suppliers)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-truck fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No suppliers registered yet. Click "Add New Supplier" to create one.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($suppliers as $s): ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="fw-bold text-navy"><?= htmlspecialchars($s['supplier_name']) ?></div>
                                        <?php if (!empty($s['company_name'])): ?>
                                            <div class="text-muted smaller" style="font-size: 0.78rem;">
                                                <i class="bi bi-building me-1"></i><?= htmlspecialchars($s['company_name']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="small text-secondary fw-medium">
                                            <?= htmlspecialchars($s['contact_person'] ?: 'N/A') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($s['phone'])): ?>
                                            <div class="small text-navy"><i class="bi bi-telephone me-1 text-muted"></i><?= htmlspecialchars($s['phone']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($s['email'])): ?>
                                            <div class="text-muted smaller" style="font-size: 0.78rem;"><i class="bi bi-envelope me-1 text-muted"></i><?= htmlspecialchars($s['email']) ?></div>
                                        <?php endif; ?>
                                        <?php if (empty($s['phone']) && empty($s['email'])): ?>
                                            <span class="text-muted small">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted" style="max-width: 220px;">
                                        <div class="text-truncate"><?= htmlspecialchars($s['address'] ?: 'N/A') ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-navy border px-2 py-1">
                                            <i class="bi bi-receipt me-1 text-teal"></i> <?= (int)$s['purchase_count'] ?> orders
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($s['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <button 
                                            type="button" 
                                            class="btn btn-sm btn-outline-secondary edit-supplier-btn me-1" 
                                            data-id="<?= $s['id'] ?>" 
                                            data-name="<?= htmlspecialchars($s['supplier_name']) ?>" 
                                            data-company="<?= htmlspecialchars($s['company_name'] ?? '') ?>"
                                            data-phone="<?= htmlspecialchars($s['phone'] ?? '') ?>"
                                            data-email="<?= htmlspecialchars($s['email'] ?? '') ?>"
                                            data-address="<?= htmlspecialchars($s['address'] ?? '') ?>"
                                            data-contact="<?= htmlspecialchars($s['contact_person'] ?? '') ?>"
                                            data-status="<?= $s['status'] ?>"
                                            title="Edit Supplier"
                                        >
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button 
                                            type="button" 
                                            class="btn btn-sm btn-outline-danger delete-supplier-btn" 
                                            data-id="<?= $s['id'] ?>" 
                                            data-name="<?= htmlspecialchars($s['supplier_name']) ?>"
                                            data-count="<?= $s['purchase_count'] ?>"
                                            title="Delete Supplier"
                                        >
                                            <i class="bi bi-trash"></i>
                                        </button>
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

<!-- =========================================================================
     Add Supplier Modal
     ========================================================================= -->
<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-labelledby="addSupplierModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-navy" id="addSupplierModalLabel">
                    <i class="bi bi-plus-circle text-teal me-1"></i> Register New Supplier
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addSupplierForm" action="<?= BASE_URL ?>admin/supplier/suppliers.php" method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="add">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="addSupplierName" class="form-label small fw-semibold text-secondary">Supplier Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="addSupplierName" name="supplier_name" placeholder="e.g. Apex Pharma" required>
                            <div class="invalid-feedback">Please enter supplier name.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="addCompanyName" class="form-label small fw-semibold text-secondary">Company / Organization</label>
                            <input type="text" class="form-control" id="addCompanyName" name="company_name" placeholder="e.g. Apex Pharmaceuticals Ltd.">
                        </div>

                        <div class="col-md-6">
                            <label for="addContactPerson" class="form-label small fw-semibold text-secondary">Contact Person</label>
                            <input type="text" class="form-control" id="addContactPerson" name="contact_person" placeholder="e.g. John Doe (Account Rep)">
                        </div>

                        <div class="col-md-6">
                            <label for="addPhone" class="form-label small fw-semibold text-secondary">Phone Number</label>
                            <input type="text" class="form-control" id="addPhone" name="phone" placeholder="e.g. +1 (555) 019-2834">
                        </div>

                        <div class="col-md-6">
                            <label for="addEmail" class="form-label small fw-semibold text-secondary">Email Address</label>
                            <input type="email" class="form-control" id="addEmail" name="email" placeholder="e.g. orders@apexpharma.com">
                        </div>

                        <div class="col-md-6">
                            <label for="addStatus" class="form-label small fw-semibold text-secondary">Status</label>
                            <select class="form-select" id="addStatus" name="status">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="addAddress" class="form-label small fw-semibold text-secondary">Physical Address / Notes</label>
                            <textarea class="form-control" id="addAddress" name="address" rows="2" placeholder="Street, Building, City, State..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal btn-sm px-3" id="saveAddSupplierBtn">Save Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================================
     Edit Supplier Modal
     ========================================================================= -->
<div class="modal fade" id="editSupplierModal" tabindex="-1" aria-labelledby="editSupplierModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-navy" id="editSupplierModalLabel">
                    <i class="bi bi-pencil-square text-teal me-1"></i> Edit Supplier Information
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editSupplierForm" action="<?= BASE_URL ?>admin/supplier/suppliers.php" method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editSupplierId" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="editSupplierName" class="form-label small fw-semibold text-secondary">Supplier Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="editSupplierName" name="supplier_name" required>
                            <div class="invalid-feedback">Please enter supplier name.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="editCompanyName" class="form-label small fw-semibold text-secondary">Company / Organization</label>
                            <input type="text" class="form-control" id="editCompanyName" name="company_name">
                        </div>

                        <div class="col-md-6">
                            <label for="editContactPerson" class="form-label small fw-semibold text-secondary">Contact Person</label>
                            <input type="text" class="form-control" id="editContactPerson" name="contact_person">
                        </div>

                        <div class="col-md-6">
                            <label for="editPhone" class="form-label small fw-semibold text-secondary">Phone Number</label>
                            <input type="text" class="form-control" id="editPhone" name="phone">
                        </div>

                        <div class="col-md-6">
                            <label for="editEmail" class="form-label small fw-semibold text-secondary">Email Address</label>
                            <input type="email" class="form-control" id="editEmail" name="email">
                        </div>

                        <div class="col-md-6">
                            <label for="editStatus" class="form-label small fw-semibold text-secondary">Status</label>
                            <select class="form-select" id="editStatus" name="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="editAddress" class="form-label small fw-semibold text-secondary">Physical Address / Notes</label>
                            <textarea class="form-control" id="editAddress" name="address" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal btn-sm px-3" id="saveEditSupplierBtn">Update Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================================
     Delete Supplier Confirmation Modal
     ========================================================================= -->
<div class="modal fade" id="deleteSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-danger">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Delete Supplier
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= BASE_URL ?>admin/supplier/suppliers.php" method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteSupplierId" value="">
                <div class="modal-body p-4">
                    <p class="text-secondary mb-2">Are you sure you want to delete this supplier profile?</p>
                    <div class="p-3 bg-light rounded text-muted small">
                        <strong>Supplier:</strong> <span id="deleteSupplierNameDisplay" class="text-navy fw-semibold"></span>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">Delete Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Edit Supplier Modal Setup
    const editBtns = document.querySelectorAll('.edit-supplier-btn');
    const editModal = new bootstrap.Modal(document.getElementById('editSupplierModal'));

    editBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('editSupplierId').value = btn.getAttribute('data-id');
            document.getElementById('editSupplierName').value = btn.getAttribute('data-name');
            document.getElementById('editCompanyName').value = btn.getAttribute('data-company');
            document.getElementById('editPhone').value = btn.getAttribute('data-phone');
            document.getElementById('editEmail').value = btn.getAttribute('data-email');
            document.getElementById('editAddress').value = btn.getAttribute('data-address');
            document.getElementById('editContactPerson').value = btn.getAttribute('data-contact');
            document.getElementById('editStatus').value = btn.getAttribute('data-status');
            
            editModal.show();
        });
    });

    // 2. Delete Supplier with Transaction Check Safeguard
    const deleteBtns = document.querySelectorAll('.delete-supplier-btn');
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteSupplierModal'));

    deleteBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            const purCount = parseInt(btn.getAttribute('data-count') || '0', 10);

            if (purCount > 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Cannot Delete Supplier',
                    text: `Cannot delete "${name}" because ${purCount} purchase invoice(s) are associated with this vendor. Historical procurement records cannot be broken.`,
                    confirmButtonColor: '#0f172a'
                });
                return;
            }

            document.getElementById('deleteSupplierId').value = id;
            document.getElementById('deleteSupplierNameDisplay').textContent = name;
            deleteModal.show();
        });
    });

    // 3. AJAX Submission for Add Supplier
    const addForm = document.getElementById('addSupplierForm');
    if (addForm) {
        addForm.addEventListener('submit', function(e) {
            if (!this.checkValidity()) return;
            e.preventDefault();
            const btn = document.getElementById('saveAddSupplierBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...';

            const formData = new FormData(this);
            fetch('<?= BASE_URL ?>admin/supplier/suppliers.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    btn.disabled = false;
                    btn.textContent = 'Save Supplier';
                    Swal.fire({ icon: 'error', title: 'Error', text: data.message, confirmButtonColor: '#0f172a' });
                }
            })
            .catch(() => addForm.submit());
        });
    }

    // 4. AJAX Submission for Edit Supplier
    const editForm = document.getElementById('editSupplierForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            if (!this.checkValidity()) return;
            e.preventDefault();
            const btn = document.getElementById('saveEditSupplierBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Updating...';

            const formData = new FormData(this);
            fetch('<?= BASE_URL ?>admin/supplier/suppliers.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    btn.disabled = false;
                    btn.textContent = 'Update Supplier';
                    Swal.fire({ icon: 'error', title: 'Error', text: data.message, confirmButtonColor: '#0f172a' });
                }
            })
            .catch(() => editForm.submit());
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
