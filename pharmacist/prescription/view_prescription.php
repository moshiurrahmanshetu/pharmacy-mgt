<?php
/**
 * View Prescription Details & Document (Pharmacist)
 * Pharmacy Management System - Phase 5
 */

$allowed_roles = ['pharmacist', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$rxId = (int)($_GET['id'] ?? 0);
if ($rxId <= 0) {
    set_flash('danger', 'Invalid prescription ID specified.');
    redirect('pharmacist/prescription/prescriptions.php');
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            c.full_name AS customer_name,
            c.phone AS customer_phone,
            c.email AS customer_email,
            c.notes AS customer_allergies,
            u.full_name AS uploaded_by_name
        FROM prescriptions p
        INNER JOIN customers c ON c.id = p.customer_id
        INNER JOIN users u ON u.id = p.uploaded_by
        WHERE p.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $rxId]);
    $prescription = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$prescription) {
        set_flash('danger', 'Prescription record not found.');
        redirect('pharmacist/prescription/prescriptions.php');
    }

    $filePath = $prescription['file_path'];
    $isPdf = (!empty($filePath) && str_ends_with(strtolower($filePath), '.pdf'));
    $fileUrl = !empty($filePath) ? BASE_URL . $filePath : null;

} catch (PDOException $e) {
    error_log("Error retrieving prescription (pharmacist): " . $e->getMessage());
    set_flash('danger', 'Database error retrieving prescription record.');
    redirect('pharmacist/prescription/prescriptions.php');
}

$page_title = 'Prescription #' . $prescription['id'];
$current_page = 'prescriptions';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <!-- Header Section -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Prescription Document #<?= (int)$prescription['id'] ?></h4>
            <p class="text-muted small mb-0">Patient: <strong><?= htmlspecialchars($prescription['customer_name']) ?></strong> &bull; Prescribed: <?= date('F d, Y', strtotime($prescription['prescription_date'])) ?></p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>pharmacist/customer/view_customer.php?id=<?= $prescription['customer_id'] ?>" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-person me-1"></i> Patient Profile
            </a>
            <a href="<?= BASE_URL ?>pharmacist/prescription/prescriptions.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> All Prescriptions
            </a>
        </div>
    </div>

    <div class="row g-4">
        
        <!-- Left: Metadata & Medical Notes -->
        <div class="col-lg-5">
            <div class="card card-saas mb-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-info-circle text-teal me-2"></i> Clinical Information
                    </h6>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <span class="text-secondary smaller text-uppercase fw-semibold">Patient / Customer:</span>
                        <div class="fw-bold text-navy fs-6">
                            <a href="<?= BASE_URL ?>pharmacist/customer/view_customer.php?id=<?= $prescription['customer_id'] ?>" class="text-decoration-none text-navy">
                                <?= htmlspecialchars($prescription['customer_name']) ?>
                            </a>
                        </div>
                        <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($prescription['customer_phone']) ?></div>
                    </div>

                    <div class="mb-3">
                        <span class="text-secondary smaller text-uppercase fw-semibold">Prescribing Doctor:</span>
                        <div class="fw-semibold text-navy"><?= htmlspecialchars($prescription['doctor_name'] ?: 'Not Specified') ?></div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <span class="text-secondary smaller text-uppercase fw-semibold">Prescription Date:</span>
                            <div class="small text-navy fw-bold"><?= date('M d, Y', strtotime($prescription['prescription_date'])) ?></div>
                        </div>
                        <div class="col-6">
                            <span class="text-secondary smaller text-uppercase fw-semibold">Uploaded On:</span>
                            <div class="small text-muted"><?= date('M d, Y', strtotime($prescription['created_at'])) ?></div>
                        </div>
                    </div>

                    <div>
                        <span class="text-secondary smaller text-uppercase fw-semibold">Recorded By:</span>
                        <div class="small text-muted"><?= htmlspecialchars($prescription['uploaded_by_name']) ?></div>
                    </div>
                </div>
            </div>

            <!-- Notes & Directives Card -->
            <div class="card card-saas">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-card-text text-teal me-2"></i> Dosage & Instructions
                    </h6>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($prescription['notes'])): ?>
                        <div class="p-3 bg-light rounded border small text-navy">
                            <?= nl2br(htmlspecialchars($prescription['notes'])) ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small mb-0">No additional dosage notes recorded with this file.</p>
                    <?php endif; ?>

                    <?php if (!empty($prescription['customer_allergies'])): ?>
                        <div class="mt-3 p-3 bg-warning-subtle rounded border border-warning-subtle">
                            <div class="small fw-bold text-warning-emphasis mb-1">
                                <i class="bi bi-exclamation-triangle me-1"></i> Patient Known Allergies:
                            </div>
                            <div class="small text-navy"><?= htmlspecialchars($prescription['customer_allergies']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right: Digital Document Preview -->
        <div class="col-lg-7">
            <div class="card card-saas h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-file-earmark-check text-teal me-2"></i> Attached Digital Document
                    </h6>
                    <?php if ($fileUrl): ?>
                        <a href="<?= $fileUrl ?>" target="_blank" download class="btn btn-outline-secondary btn-sm py-1 px-2" style="font-size: 0.78rem;">
                            <i class="bi bi-download me-1"></i> Download
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-4 text-center d-flex align-items-center justify-content-center bg-light rounded-bottom">
                    <?php if (!$fileUrl): ?>
                        <div class="py-5 text-muted">
                            <i class="bi bi-file-earmark-x fs-1 text-secondary opacity-50 d-block mb-2"></i>
                            <h6 class="fw-semibold text-secondary">No Digital File Attached</h6>
                            <p class="small text-muted mb-0">This prescription was recorded with notes only.</p>
                        </div>
                    <?php elseif ($isPdf): ?>
                        <div class="w-100 py-4">
                            <i class="bi bi-file-earmark-pdf fs-1 text-danger d-block mb-3"></i>
                            <h6 class="fw-bold text-navy mb-2">PDF Prescription Document</h6>
                            <p class="small text-muted mb-3">Click below to open or download the full resolution PDF scan.</p>
                            <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-teal btn-sm px-4">
                                <i class="bi bi-box-arrow-up-right me-1"></i> Open PDF Document
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center w-100">
                            <a href="<?= $fileUrl ?>" target="_blank" title="Click to view full image">
                                <img src="<?= $fileUrl ?>" alt="Prescription Document" class="img-fluid rounded border shadow-sm" style="max-height: 520px; object-fit: contain;">
                            </a>
                            <div class="text-muted smaller mt-2">Click image to view in full resolution</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
