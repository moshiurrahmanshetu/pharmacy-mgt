<?php
/**
 * Upload New Prescription (Pharmacist)
 * Pharmacy Management System - Phase 5
 */

$allowed_roles = ['pharmacist', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$currentUser = current_user();
$userId = (int)($currentUser['id'] ?? 1);
$preSelectedCustId = (int)($_GET['customer_id'] ?? 0);

try {
    $custStmt = $pdo->query("SELECT id, full_name, phone FROM customers ORDER BY full_name ASC");
    $customersList = $custStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error fetching customers for prescription (pharmacist): " . $e->getMessage());
    $customersList = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerId = (int)($_POST['customer_id'] ?? 0);
    $doctorName = trim($_POST['doctor_name'] ?? '');
    $rxDate     = trim($_POST['prescription_date'] ?? '');
    $notes      = trim($_POST['notes'] ?? '');

    if ($customerId <= 0) {
        set_flash('danger', 'Please select a registered customer/patient.');
        redirect('pharmacist/prescription/add_prescription.php');
    }

    if (empty($rxDate)) {
        $rxDate = date('Y-m-d');
    }

    $uploadedFilePath = null;
    if (isset($_FILES['prescription_file']) && $_FILES['prescription_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadPrescriptionFile($_FILES['prescription_file']);
        if (!$uploadResult['success']) {
            set_flash('danger', $uploadResult['error'] ?? 'File upload failed.');
            redirect('pharmacist/prescription/add_prescription.php' . ($customerId ? '?customer_id=' . $customerId : ''));
        }
        $uploadedFilePath = $uploadResult['file_path'];
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO prescriptions (
                customer_id, doctor_name, prescription_date, file_path, notes, uploaded_by
            ) VALUES (
                :cid, :doctor, :rxdate, :fpath, :notes, :uid
            )
        ");
        $stmt->execute([
            ':cid'    => $customerId,
            ':doctor' => $doctorName ?: null,
            ':rxdate' => $rxDate,
            ':fpath'  => $uploadedFilePath,
            ':notes'  => $notes ?: null,
            ':uid'    => $userId
        ]);

        $rxId = (int)$pdo->lastInsertId();
        set_flash('success', 'Prescription document uploaded and recorded successfully.');
        redirect('pharmacist/prescription/view_prescription.php?id=' . $rxId);

    } catch (PDOException $e) {
        error_log("Error saving prescription (pharmacist): " . $e->getMessage());
        set_flash('danger', 'Database error saving prescription details.');
        redirect('pharmacist/prescription/add_prescription.php');
    }
}

$page_title = 'Upload Prescription';
$current_page = 'prescriptions';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-navy mb-1">Upload Digital Prescription</h4>
            <p class="text-muted small mb-0">Record doctor prescriptions, directives, and attach medical file copies.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>pharmacist/prescription/prescriptions.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> All Prescriptions
            </a>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-saas">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold text-navy mb-0">
                        <i class="bi bi-file-earmark-medical text-teal me-2"></i> Prescription Information
                    </h6>
                </div>
                <div class="card-body p-4">
                    <form action="<?= BASE_URL ?>pharmacist/prescription/add_prescription.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="customer_id" class="form-label small fw-semibold text-secondary">Patient / Customer <span class="text-danger">*</span></label>
                                <select class="form-select" id="customer_id" name="customer_id" required>
                                    <option value="">-- Choose Customer --</option>
                                    <?php foreach ($customersList as $cust): ?>
                                        <option value="<?= $cust['id'] ?>" <?= ($preSelectedCustId === (int)$cust['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cust['full_name']) ?> (<?= htmlspecialchars($cust['phone']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Please select a patient.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="doctor_name" class="form-label small fw-semibold text-secondary">Prescribing Physician / Doctor</label>
                                <input type="text" class="form-control" id="doctor_name" name="doctor_name" placeholder="e.g. Dr. Robert Chen, MD">
                            </div>

                            <div class="col-md-6">
                                <label for="prescription_date" class="form-label small fw-semibold text-secondary">Prescription Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="prescription_date" name="prescription_date" value="<?= date('Y-m-d') ?>" required>
                                <div class="invalid-feedback">Please select the prescription date.</div>
                            </div>

                            <div class="col-md-6">
                                <label for="prescription_file" class="form-label small fw-semibold text-secondary">Prescription Document / Scan</label>
                                <input type="file" class="form-control" id="prescription_file" name="prescription_file" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                <div class="form-text smaller text-muted">Accepted formats: JPG, PNG, WEBP, PDF (Max 5MB).</div>
                            </div>

                            <div class="col-12">
                                <label for="notes" class="form-label small fw-semibold text-secondary">Prescription Dosage Notes / Instructions</label>
                                <textarea class="form-control" id="notes" name="notes" rows="4" placeholder="List prescribed medicines, dosage schedule, refills allowed..."></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <a href="<?= BASE_URL ?>pharmacist/prescription/prescriptions.php" class="btn btn-outline-secondary btn-sm px-3">Cancel</a>
                            <button type="submit" class="btn btn-teal btn-sm px-4">Save Prescription</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
