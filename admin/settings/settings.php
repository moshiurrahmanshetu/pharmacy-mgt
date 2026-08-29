<?php
/**
 * System Settings Configuration (Admin Only)
 * Pharmacy Management System - Phase 6
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';

$page_title = 'System Settings';
$current_page = 'settings';

// Process Settings Update on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pharmacyName        = trim($_POST['pharmacy_name'] ?? '');
    $address             = trim($_POST['address'] ?? '');
    $phone               = trim($_POST['phone'] ?? '');
    $invoicePrefix       = trim($_POST['invoice_prefix'] ?? 'INV-');
    $purchasePrefix      = trim($_POST['purchase_invoice_prefix'] ?? 'PUR-');
    $currencySymbol      = trim($_POST['currency_symbol'] ?? '৳');
    $taxPercent          = (float)($_POST['tax_percent'] ?? 0.00);
    $invoiceFooter       = trim($_POST['invoice_footer'] ?? '');

    $errors = [];

    if (empty($pharmacyName)) {
        $errors[] = 'Pharmacy Name cannot be blank.';
    }

    if (empty($currencySymbol)) {
        $errors[] = 'Currency Symbol is required.';
    }

    // Handle Logo Image Upload
    $logoFilename = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['logo'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Error encountered during logo upload.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Logo file size exceeds the maximum limit of 2MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowedMimes = [
                'image/jpeg'    => 'jpg',
                'image/png'     => 'png',
                'image/svg+xml' => 'svg',
                'image/webp'    => 'webp'
            ];

            if (!isset($allowedMimes[$mime])) {
                $errors[] = 'Invalid logo format. Only JPG, PNG, SVG, and WEBP formats are accepted.';
            } else {
                $ext = $allowedMimes[$mime];
                $uniqueLogo = 'logo_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $targetDir = __DIR__ . '/../../assets/images/';
                if (!is_dir($targetDir)) {
                    @mkdir($targetDir, 0755, true);
                }
                if (move_uploaded_file($file['tmp_name'], $targetDir . $uniqueLogo)) {
                    $logoFilename = $uniqueLogo;
                } else {
                    $errors[] = 'Failed to save logo file to assets folder.';
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            if ($logoFilename) {
                $stmt = $pdo->prepare("
                    UPDATE settings 
                    SET pharmacy_name = :pname,
                        address = :addr,
                        phone = :phone,
                        logo = :logo,
                        invoice_prefix = :inv_pre,
                        purchase_invoice_prefix = :pur_pre,
                        currency_symbol = :curr,
                        tax_percent = :tax,
                        invoice_footer = :footer
                    WHERE id = 1
                ");
                $stmt->execute([
                    ':pname'   => $pharmacyName,
                    ':addr'    => $address,
                    ':phone'   => $phone,
                    ':logo'    => $logoFilename,
                    ':inv_pre' => $invoicePrefix,
                    ':pur_pre' => $purchasePrefix,
                    ':curr'    => $currencySymbol,
                    ':tax'     => $taxPercent,
                    ':footer'  => $invoiceFooter
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE settings 
                    SET pharmacy_name = :pname,
                        address = :addr,
                        phone = :phone,
                        invoice_prefix = :inv_pre,
                        purchase_invoice_prefix = :pur_pre,
                        currency_symbol = :curr,
                        tax_percent = :tax,
                        invoice_footer = :footer
                    WHERE id = 1
                ");
                $stmt->execute([
                    ':pname'   => $pharmacyName,
                    ':addr'    => $address,
                    ':phone'   => $phone,
                    ':inv_pre' => $invoicePrefix,
                    ':pur_pre' => $purchasePrefix,
                    ':curr'    => $currencySymbol,
                    ':tax'     => $taxPercent,
                    ':footer'  => $invoiceFooter
                ]);
            }

            set_flash('success', 'System settings updated successfully.');
            redirect('admin/settings/settings.php');

        } catch (PDOException $e) {
            error_log("Settings Update Error: " . $e->getMessage());
            set_flash('danger', 'Database error updating settings: ' . $e->getMessage());
        }
    } else {
        set_flash('danger', implode('<br>', $errors));
    }
}

// Load Current Settings (Row id=1)
try {
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings) {
        // Create initial default row if missing
        $pdo->exec("
            INSERT INTO settings (id, pharmacy_name, address, phone, logo, invoice_prefix, purchase_invoice_prefix, currency_symbol, tax_percent, invoice_footer)
            VALUES (1, 'MediCare Pharmacy', '742 Evergreen Medical Plaza, Dhaka', '+880 1711-000000', 'logo.svg', 'INV-', 'PUR-', '৳', 0.00, 'Thank you for your purchase!')
        ");
        $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log("Settings Fetch Error: " . $e->getMessage());
    $settings = [];
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid px-0">
    <div class="card card-saas p-4 mb-4">
        <div class="d-flex align-items-center">
            <div class="p-3 bg-navy text-white rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                <i class="bi bi-gear fs-4"></i>
            </div>
            <div>
                <h4 class="fw-bold text-navy mb-1">System & Pharmacy Settings</h4>
                <p class="text-muted small mb-0">Configure store branding, receipt formats, currency units, and default invoice parameters</p>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="card card-saas p-4 p-md-5">
                <form method="POST" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <!-- Brand & Contact Section -->
                    <h6 class="fw-bold text-navy border-bottom pb-2 mb-3">
                        <i class="bi bi-shop text-teal me-2"></i> Pharmacy Profile & Branding
                    </h6>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="pharmacy_name" class="form-label small fw-semibold text-secondary">Pharmacy / Business Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="pharmacy_name" name="pharmacy_name" value="<?= htmlspecialchars($settings['pharmacy_name'] ?? '') ?>" required>
                            <div class="invalid-feedback">Please enter the pharmacy business name.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label small fw-semibold text-secondary">Contact Phone Number</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>" placeholder="e.g. +880 1711-000000">
                        </div>

                        <div class="col-12">
                            <label for="address" class="form-label small fw-semibold text-secondary">Physical Store Address</label>
                            <textarea class="form-control" id="address" name="address" rows="2" placeholder="Street, Sector, City, Country"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold text-secondary">Pharmacy Brand Logo</label>
                            <div class="d-flex align-items-center gap-3 p-3 bg-light rounded border">
                                <?php 
                                $currentLogo = $settings['logo'] ?? 'logo.svg';
                                ?>
                                <div class="text-center p-2 bg-white rounded border" style="width: 70px; height: 70px; display: flex; align-items: center; justify-content: center;">
                                    <img src="<?= BASE_URL ?>assets/images/<?= htmlspecialchars($currentLogo) ?>" alt="Current Logo" style="max-width: 54px; max-height: 54px; object-fit: contain;">
                                </div>
                                <div class="flex-grow-1">
                                    <input type="file" class="form-control form-control-sm mb-1" id="logo" name="logo" accept="image/png, image/jpeg, image/svg+xml, image/webp">
                                    <div class="text-muted smaller">Accepted formats: JPG, PNG, SVG, WEBP (Max 2MB). Uploading a new file replaces current logo.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Invoicing & Pricing Preferences -->
                    <h6 class="fw-bold text-navy border-bottom pb-2 mb-3">
                        <i class="bi bi-receipt-cutoff text-teal me-2"></i> Invoicing & Financial Preferences
                    </h6>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-md-3">
                            <label for="currency_symbol" class="form-label small fw-semibold text-secondary">Currency Symbol <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="currency_symbol" name="currency_symbol" value="<?= htmlspecialchars($settings['currency_symbol'] ?? '৳') ?>" placeholder="e.g. ৳ or $" required>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="tax_percent" class="form-label small fw-semibold text-secondary">Default Tax %</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" max="100" class="form-control" id="tax_percent" name="tax_percent" value="<?= htmlspecialchars($settings['tax_percent'] ?? '0.00') ?>">
                                <span class="input-group-text bg-light text-muted">%</span>
                            </div>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="invoice_prefix" class="form-label small fw-semibold text-secondary">Sales Invoice Prefix</label>
                            <input type="text" class="form-control" id="invoice_prefix" name="invoice_prefix" value="<?= htmlspecialchars($settings['invoice_prefix'] ?? 'INV-') ?>" required>
                        </div>

                        <div class="col-sm-6 col-md-3">
                            <label for="purchase_invoice_prefix" class="form-label small fw-semibold text-secondary">Purchase Invoice Prefix</label>
                            <input type="text" class="form-control" id="purchase_invoice_prefix" name="purchase_invoice_prefix" value="<?= htmlspecialchars($settings['purchase_invoice_prefix'] ?? 'PUR-') ?>" required>
                        </div>

                        <div class="col-12">
                            <label for="invoice_footer" class="form-label small fw-semibold text-secondary">Invoice / Receipt Footer Note</label>
                            <textarea class="form-control" id="invoice_footer" name="invoice_footer" rows="2" placeholder="e.g. Thank you for your purchase! Goods once sold can be returned within 7 days."><?= htmlspecialchars($settings['invoice_footer'] ?? '') ?></textarea>
                            <div class="text-muted smaller mt-1">This text appears at the bottom of all customer receipts and invoices.</div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <button type="submit" class="btn btn-primary-custom px-4">
                            <i class="bi bi-check2-circle me-1"></i> Save Configuration Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
