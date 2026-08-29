<?php
/**
 * PharmaCare RMS - Web Installer: Step 6 (Finish & System Lock)
 */

require_once __DIR__ . '/installer_functions.php';

$summary = $_SESSION['install_admin_summary'] ?? [
    'full_name' => 'Administrator',
    'username'  => 'admin',
    'email'     => 'admin@pharmacy.com',
    'db_name'   => 'pharmacy_db'
];

// Create lock file if not already created
if (!is_installed()) {
    create_lock_file($summary);
}

// Purge install-related credentials from session for security
unset(
    $_SESSION['install_db'],
    $_SESSION['install_step'],
    $_SESSION['install_admin_summary']
);

render_installer_header(6, 'Installation Complete');
?>

<div class="text-center mb-4">
    <div class="p-3 bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
        <i class="bi bi-check2-circle fs-1"></i>
    </div>
    <h4 class="fw-bold text-navy mb-1">Installation Successful!</h4>
    <p class="text-muted small mb-0">
        PharmaCare RMS has been installed and configured on your server.
    </p>
</div>

<div class="card bg-light border-0 p-3 mb-4">
    <h6 class="fw-bold text-navy mb-3">
        <i class="bi bi-info-circle text-teal me-2"></i> Installation Summary
    </h6>
    <div class="row g-2 small">
        <div class="col-sm-4 text-muted fw-semibold">Database:</div>
        <div class="col-sm-8 font-monospace-sm text-navy fw-bold"><?= htmlspecialchars($summary['db_name']) ?></div>

        <div class="col-sm-4 text-muted fw-semibold">Admin Username:</div>
        <div class="col-sm-8 font-monospace-sm text-navy fw-bold">@<?= htmlspecialchars($summary['username']) ?></div>

        <div class="col-sm-4 text-muted fw-semibold">Admin Email:</div>
        <div class="col-sm-8 text-navy"><?= htmlspecialchars($summary['email']) ?></div>

        <div class="col-sm-4 text-muted fw-semibold">Security Lock:</div>
        <div class="col-sm-8"><span class="badge bg-success"><i class="bi bi-lock-fill me-1"></i> Locked</span> (<code>config/installed.lock</code>)</div>
    </div>
</div>

<div class="alert alert-info border-0 d-flex align-items-center mb-4 py-2">
    <i class="bi bi-shield-check fs-5 me-3 text-info"></i>
    <div class="smaller">
        <strong>Security Tip:</strong> The web installer is now permanently locked. You can safely delete or keep the <code>/install</code> folder on your server.
    </div>
</div>

<div class="d-flex justify-content-center pt-2">
    <a href="../auth/login.php" class="btn btn-installer-teal px-5 py-2">
        <i class="bi bi-box-arrow-in-right me-2"></i> Go to Sign In
    </a>
</div>

<?php
render_installer_footer();
