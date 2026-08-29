<?php
/**
 * PharmaCare RMS - Web Installer: Step 1 (Welcome)
 */

require_once __DIR__ . '/installer_functions.php';

if (is_installed()) {
    header("Location: index.php");
    exit();
}

$_SESSION['install_step'] = 1;

render_installer_header(1, 'Welcome & Overview');
?>

<div class="text-center mb-4">
    <h4 class="fw-bold text-navy mb-2">Welcome to PharmaCare RMS!</h4>
    <p class="text-muted small mb-0">
        Thank you for purchasing PharmaCare Role-Based Pharmacy Management System. This quick 5-minute setup wizard will configure your database, create the master administrator account, and prepare the system for operation.
    </p>
</div>

<div class="card bg-light border-0 p-3 mb-4">
    <h6 class="fw-bold text-navy mb-2">
        <i class="bi bi-card-checklist text-teal me-2"></i> Before You Begin:
    </h6>
    <ul class="text-muted small mb-0 ps-3">
        <li class="mb-1">A MySQL / MariaDB database and user credentials (Host, Name, User, Password).</li>
        <li class="mb-1">Web server running PHP 8.0 or higher with standard extensions enabled.</li>
        <li>Write permissions enabled for the <code>config/</code> and <code>assets/</code> folders.</li>
    </ul>
</div>

<div class="d-flex justify-content-between align-items-center pt-2">
    <span class="text-muted smaller"><i class="bi bi-clock me-1"></i> Estimated setup time: ~2 minutes</span>
    <a href="step2_requirements.php" class="btn btn-installer-teal px-4">
        Start Installation <i class="bi bi-arrow-right ms-2"></i>
    </a>
</div>

<?php
render_installer_footer();
