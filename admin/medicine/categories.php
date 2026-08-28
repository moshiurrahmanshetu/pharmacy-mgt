<?php
/**
 * Category Management (Admin Only)
 * Pharmacy Management System - Phase 2
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Handle AJAX / Form Actions (Add, Edit, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if (empty($name)) {
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Category name is required.']);
                exit();
            }
            set_flash('danger', 'Category name is required.');
            redirect('admin/medicine/categories.php');
        }

        try {
            // Check for duplicate category name
            $chk = $pdo->prepare("SELECT id FROM categories WHERE name = :name LIMIT 1");
            $chk->execute([':name' => $name]);
            if ($chk->fetch()) {
                if ($isAjax) {
                    echo json_encode(['success' => false, 'message' => 'A category with this name already exists.']);
                    exit();
                }
                set_flash('danger', 'A category with this name already exists.');
                redirect('admin/medicine/categories.php');
            }

            $stmt = $pdo->prepare("INSERT INTO categories (name, status) VALUES (:name, :status)");
            $stmt->execute([':name' => $name, ':status' => $status]);

            if ($isAjax) {
                echo json_encode(['success' => true, 'message' => 'Category created successfully!']);
                exit();
            }
            set_flash('success', 'Category "' . htmlspecialchars($name) . '" created successfully.');
            redirect('admin/medicine/categories.php');

        } catch (PDOException $e) {
            error_log("Error adding category: " . $e->getMessage());
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Database error while saving category.']);
                exit();
            }
            set_flash('danger', 'Database error while creating category.');
            redirect('admin/medicine/categories.php');
        }

    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive']) ? $_POST['status'] : 'active';

        if ($id <= 0 || empty($name)) {
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Invalid category ID or empty name.']);
                exit();
            }
            set_flash('danger', 'Invalid category data provided.');
            redirect('admin/medicine/categories.php');
        }

        try {
            // Check duplicate name on another category
            $chk = $pdo->prepare("SELECT id FROM categories WHERE name = :name AND id != :id LIMIT 1");
            $chk->execute([':name' => $name, ':id' => $id]);
            if ($chk->fetch()) {
                if ($isAjax) {
                    echo json_encode(['success' => false, 'message' => 'Another category with this name already exists.']);
                    exit();
                }
                set_flash('danger', 'Another category already exists with that name.');
                redirect('admin/medicine/categories.php');
            }

            $stmt = $pdo->prepare("UPDATE categories SET name = :name, status = :status WHERE id = :id");
            $stmt->execute([':name' => $name, ':status' => $status, ':id' => $id]);

            if ($isAjax) {
                echo json_encode(['success' => true, 'message' => 'Category updated successfully!']);
                exit();
            }
            set_flash('success', 'Category updated successfully.');
            redirect('admin/medicine/categories.php');

        } catch (PDOException $e) {
            error_log("Error updating category: " . $e->getMessage());
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Database error updating category.']);
                exit();
            }
            set_flash('danger', 'Database error updating category.');
            redirect('admin/medicine/categories.php');
        }

    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id <= 0) {
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Invalid category ID.']);
                exit();
            }
            set_flash('danger', 'Invalid category ID.');
            redirect('admin/medicine/categories.php');
        }

        try {
            // Check if any medicines are linked to this category
            $chk = $pdo->prepare("SELECT COUNT(*) FROM medicines WHERE category_id = :id");
            $chk->execute([':id' => $id]);
            $medCount = (int)$chk->fetchColumn();

            if ($medCount > 0) {
                $msg = "Cannot delete: {$medCount} medicine(s) are currently using this category.";
                if ($isAjax) {
                    echo json_encode(['success' => false, 'message' => $msg]);
                    exit();
                }
                set_flash('danger', $msg);
                redirect('admin/medicine/categories.php');
            }

            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = :id");
            $stmt->execute([':id' => $id]);

            if ($isAjax) {
                echo json_encode(['success' => true, 'message' => 'Category deleted successfully!']);
                exit();
            }
            set_flash('success', 'Category deleted successfully.');
            redirect('admin/medicine/categories.php');

        } catch (PDOException $e) {
            error_log("Error deleting category: " . $e->getMessage());
            if ($isAjax) {
                echo json_encode(['success' => false, 'message' => 'Could not delete category due to database constraint.']);
                exit();
            }
            set_flash('danger', 'Could not delete category due to a database constraint.');
            redirect('admin/medicine/categories.php');
        }
    }
}

// Fetch all categories with total medicine counts
try {
    $stmt = $pdo->query("
        SELECT 
            c.id, 
            c.name, 
            c.status, 
            c.created_at,
            COUNT(m.id) AS medicine_count
        FROM categories c
        LEFT JOIN medicines m ON m.category_id = c.id
        GROUP BY c.id, c.name, c.status, c.created_at
        ORDER BY c.name ASC
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching categories: " . $e->getMessage());
    $categories = [];
}

$page_title = 'Medicine Categories';
$current_page = 'categories';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Medicine Categories</h4>
            <p class="text-muted small mb-0">Organize and manage pharmaceutical product categories.</p>
        </div>
        <div>
            <button type="button" class="btn btn-teal" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class="bi bi-plus-lg me-1"></i> Add New Category
            </button>
        </div>
    </div>

    <!-- Categories List Card -->
    <div class="card card-saas">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-secondary small text-uppercase">
                        <tr>
                            <th class="ps-4 py-3" style="width: 70px;">#</th>
                            <th class="py-3">Category Name</th>
                            <th class="py-3 text-center">Medicines</th>
                            <th class="py-3 text-center">Status</th>
                            <th class="py-3">Created Date</th>
                            <th class="pe-4 py-3 text-end" style="width: 140px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-tags fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    No categories found. Click "Add New Category" to create one.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categories as $index => $cat): ?>
                                <tr>
                                    <td class="ps-4 text-muted small"><?= $index + 1 ?></td>
                                    <td>
                                        <div class="fw-semibold text-navy"><?= htmlspecialchars($cat['name']) ?></div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-navy border px-2 py-1">
                                            <i class="bi bi-capsule me-1 text-teal"></i> <?= (int)$cat['medicine_count'] ?> item(s)
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($cat['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted small">
                                        <?= date('M d, Y', strtotime($cat['created_at'])) ?>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <button 
                                            type="button" 
                                            class="btn btn-sm btn-outline-secondary edit-cat-btn me-1" 
                                            data-id="<?= $cat['id'] ?>" 
                                            data-name="<?= htmlspecialchars($cat['name']) ?>" 
                                            data-status="<?= $cat['status'] ?>"
                                            title="Edit Category"
                                        >
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button 
                                            type="button" 
                                            class="btn btn-sm btn-outline-danger delete-cat-btn" 
                                            data-id="<?= $cat['id'] ?>" 
                                            data-name="<?= htmlspecialchars($cat['name']) ?>"
                                            data-count="<?= $cat['medicine_count'] ?>"
                                            title="Delete Category"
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
     Add Category Modal
     ========================================================================= -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-navy" id="addCategoryModalLabel">
                    <i class="bi bi-plus-circle text-teal me-1"></i> Add New Category
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addCategoryForm" action="<?= BASE_URL ?>admin/medicine/categories.php" method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="add">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="addCategoryName" class="form-label small fw-semibold text-secondary">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="addCategoryName" name="name" placeholder="e.g. Antibiotics, Analgesics" required>
                        <div class="invalid-feedback">Please enter a valid category name.</div>
                    </div>
                    <div class="mb-2">
                        <label for="addCategoryStatus" class="form-label small fw-semibold text-secondary">Status</label>
                        <select class="form-select" id="addCategoryStatus" name="status">
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal btn-sm px-3" id="saveAddCatBtn">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================================
     Edit Category Modal
     ========================================================================= -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editCategoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-navy" id="editCategoryModalLabel">
                    <i class="bi bi-pencil-square text-teal me-1"></i> Edit Category
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editCategoryForm" action="<?= BASE_URL ?>admin/medicine/categories.php" method="POST" class="needs-validation" novalidate>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editCategoryId" value="">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="editCategoryName" class="form-label small fw-semibold text-secondary">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editCategoryName" name="name" required>
                        <div class="invalid-feedback">Please enter a valid category name.</div>
                    </div>
                    <div class="mb-2">
                        <label for="editCategoryStatus" class="form-label small fw-semibold text-secondary">Status</label>
                        <select class="form-select" id="editCategoryStatus" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal btn-sm px-3" id="saveEditCatBtn">Update Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================================
     Delete Confirmation Modal
     ========================================================================= -->
<div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom">
                <h6 class="modal-title fw-bold text-danger">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Confirm Delete
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="deleteCategoryForm" action="<?= BASE_URL ?>admin/medicine/categories.php" method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="deleteCategoryId" value="">
                <div class="modal-body p-4">
                    <p class="text-secondary mb-2" id="deleteCategoryPromptText">Are you sure you want to delete this category?</p>
                    <div class="p-3 bg-light rounded text-muted small">
                        <strong>Category:</strong> <span id="deleteCategoryNameDisplay" class="text-navy fw-semibold"></span>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">Delete Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SweetAlert2 CDN for graceful alerts -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Edit Category Modal Setup
    const editButtons = document.querySelectorAll('.edit-cat-btn');
    const editModal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
    
    editButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            const status = btn.getAttribute('data-status');
            
            document.getElementById('editCategoryId').value = id;
            document.getElementById('editCategoryName').value = name;
            document.getElementById('editCategoryStatus').value = status;
            
            editModal.show();
        });
    });

    // 2. Delete Category with Constraint Safeguard
    const deleteButtons = document.querySelectorAll('.delete-cat-btn');
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteCategoryModal'));
    
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-id');
            const name = btn.getAttribute('data-name');
            const medCount = parseInt(btn.getAttribute('data-count') || '0', 10);
            
            if (medCount > 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Cannot Delete Category',
                    text: `Cannot delete "${name}" because ${medCount} medicine(s) are currently assigned to it. Please reassign or delete the medicines first.`,
                    confirmButtonColor: '#0f172a'
                });
                return;
            }
            
            document.getElementById('deleteCategoryId').value = id;
            document.getElementById('deleteCategoryNameDisplay').textContent = name;
            deleteModal.show();
        });
    });

    // 3. AJAX Submission for Add Category Form
    const addCatForm = document.getElementById('addCategoryForm');
    if (addCatForm) {
        addCatForm.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                return;
            }
            e.preventDefault();
            const submitBtn = document.getElementById('saveAddCatBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...';

            const formData = new FormData(this);
            fetch('<?= BASE_URL ?>admin/medicine/categories.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Save Category';
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to save category.',
                        confirmButtonColor: '#0f172a'
                    });
                }
            })
            .catch(() => {
                // Fallback to regular POST submit if fetch fails
                addCatForm.submit();
            });
        });
    }

    // 4. AJAX Submission for Edit Category Form
    const editCatForm = document.getElementById('editCategoryForm');
    if (editCatForm) {
        editCatForm.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                return;
            }
            e.preventDefault();
            const submitBtn = document.getElementById('saveEditCatBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Updating...';

            const formData = new FormData(this);
            fetch('<?= BASE_URL ?>admin/medicine/categories.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.reload();
                } else {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Update Changes';
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Failed to update category.',
                        confirmButtonColor: '#0f172a'
                    });
                }
            })
            .catch(() => {
                editCatForm.submit();
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
