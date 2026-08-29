<?php
/**
 * PharmaCare RMS - Installer Router & Lock Guard
 */

require_once __DIR__ . '/installer_functions.php';

if (is_installed()) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Application Installed - PharmaCare RMS</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
        <link href="assets/install-style.css" rel="stylesheet">
    </head>
    <body>
        <div class="installer-wrapper">
            <div class="installer-card">
                <div class="installer-header text-center py-4">
                    <div class="p-3 bg-white bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                        <i class="bi bi-shield-lock-fill text-white fs-3"></i>
                    </div>
                    <h4 class="fw-bold mb-0 text-white">System Already Installed</h4>
                    <div class="small text-white-50">PharmaCare RMS Installer is permanently locked</div>
                </div>
                <div class="installer-body p-4 text-center">
                    <div class="alert alert-warning border-0 d-flex align-items-center mb-4">
                        <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
                        <div class="text-start small">
                            <strong>Security Notice:</strong> The installation wizard has already been completed on this server. To prevent accidental data loss or unauthorized overwrite, this wizard cannot be re-executed.
                        </div>
                    </div>

                    <p class="text-muted small mb-4">
                        If you intentionally need to reinstall the system from scratch, delete the lock file <code>config/installed.lock</code> from your server storage and refresh this page.
                    </p>

                    <div class="d-flex justify-content-center gap-3">
                        <a href="../auth/login.php" class="btn btn-installer-teal px-4">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Go to Sign In
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// If fresh installation, redirect to Step 1
header("Location: step1_welcome.php");
exit();
