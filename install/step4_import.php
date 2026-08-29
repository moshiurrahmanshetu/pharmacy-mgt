<?php
/**
 * PharmaCare RMS - Web Installer: Step 4 (Database Schema Import)
 */

require_once __DIR__ . '/installer_functions.php';

if (is_installed()) {
    header("Location: index.php");
    exit();
}

require_step(3);

$dbConfig = $_SESSION['install_db'] ?? [];
$dbName   = $dbConfig['name'] ?? 'pharmacy_db';
$isImported = ((int)($_SESSION['install_step'] ?? 0) >= 4);

render_installer_header(4, 'Database Import');
?>

<div class="mb-4">
    <h5 class="fw-bold text-navy mb-1">Initialize Database Schema</h5>
    <p class="text-muted small mb-0">
        Deploy core relational tables, indexes, foreign keys, and default configuration.
    </p>
</div>

<div class="card bg-light border-0 p-3 mb-4">
    <div class="d-flex align-items-center mb-2">
        <i class="bi bi-filetype-sql text-teal fs-4 me-2"></i>
        <div>
            <div class="fw-bold text-navy small">Bundled Schema: <code>database/full_installation.sql</code></div>
            <div class="text-muted smaller">Target Database: <strong><?= htmlspecialchars($dbName) ?></strong></div>
        </div>
    </div>
    <ul class="text-muted smaller mb-0 ps-3">
        <li>12 relational tables (Users, Inventory, Purchases, Sales, Customers, Prescriptions, Settings).</li>
        <li>Cascade and Restrict relational foreign-key integrity constraints.</li>
        <li>Standard initial medicine categories, demo catalog, and default pharmacy branding.</li>
    </ul>
</div>

<!-- Dynamic Import Feedback Container -->
<div id="importFeedback" class="mb-3 <?= $isImported ? '' : 'd-none' ?>">
    <div id="importAlert" class="alert <?= $isImported ? 'alert-success' : 'alert-info' ?> border-0 d-flex align-items-center py-2 mb-0">
        <i id="importIcon" class="bi <?= $isImported ? 'bi-check-circle-fill text-success' : 'bi-info-circle text-info' ?> fs-5 me-3"></i>
        <div id="importMsg" class="small">
            <?= $isImported ? 'Database schema has already been imported. You can proceed to create your administrator account.' : '' ?>
        </div>
    </div>
</div>

<div id="errorDetailsContainer" class="mb-3 d-none">
    <div class="alert alert-danger border-0 p-3">
        <h6 class="fw-bold mb-1"><i class="bi bi-x-octagon me-1"></i> Import Errors:</h6>
        <div id="errorList" class="font-monospace-sm smaller text-danger" style="max-height: 150px; overflow-y: auto;"></div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center pt-3 border-top">
    <a href="step3_database.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>

    <div class="d-flex gap-2">
        <button type="button" id="btnRunImport" class="btn btn-installer-primary btn-sm">
            <span id="importSpinner" class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
            <i id="importBtnIcon" class="bi bi-play-circle me-1"></i> <?= $isImported ? 'Re-Import Database' : 'Import Database Now' ?>
        </button>

        <a href="step5_admin.php" id="btnNextAdmin" class="btn btn-installer-teal <?= $isImported ? '' : 'disabled' ?>">
            Continue to Admin Account <i class="bi bi-arrow-right ms-2"></i>
        </a>
    </div>
</div>

<script>
document.getElementById('btnRunImport').addEventListener('click', function() {
    const btn = document.getElementById('btnRunImport');
    const spinner = document.getElementById('importSpinner');
    const btnIcon = document.getElementById('importBtnIcon');
    const btnNext = document.getElementById('btnNextAdmin');
    const feedback = document.getElementById('importFeedback');
    const alertBox = document.getElementById('importAlert');
    const alertIcon = document.getElementById('importIcon');
    const alertMsg = document.getElementById('importMsg');
    const errContainer = document.getElementById('errorDetailsContainer');
    const errList = document.getElementById('errorList');

    // UI Loading state
    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    feedback.classList.remove('d-none');
    errContainer.classList.add('d-none');

    alertBox.className = 'alert alert-info border-0 d-flex align-items-center py-2 mb-0';
    alertIcon.className = 'spinner-border spinner-border-sm me-3 text-info';
    alertMsg.innerHTML = 'Executing database statements... Please do not close this window.';

    fetch('ajax_import_sql.php', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');

        if (data.success) {
            alertBox.className = 'alert alert-success border-0 d-flex align-items-center py-2 mb-0';
            alertIcon.className = 'bi bi-check-circle-fill fs-5 me-3 text-success';
            alertMsg.innerHTML = data.message;
            btnNext.classList.remove('disabled');
        } else {
            alertBox.className = 'alert alert-danger border-0 d-flex align-items-center py-2 mb-0';
            alertIcon.className = 'bi bi-exclamation-triangle-fill fs-5 me-3 text-danger';
            alertMsg.innerHTML = data.message || 'Import failed.';
            btnNext.classList.add('disabled');

            if (data.errors && data.errors.length > 0) {
                errContainer.classList.remove('d-none');
                errList.innerHTML = data.errors.map(err => '<div>• ' + err + '</div>').join('');
            }
        }
    })
    .catch(err => {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        alertBox.className = 'alert alert-danger border-0 d-flex align-items-center py-2 mb-0';
        alertIcon.className = 'bi bi-exclamation-triangle-fill fs-5 me-3 text-danger';
        alertMsg.innerHTML = 'Network or server error executing SQL import.';
        btnNext.classList.add('disabled');
    });
});
</script>

<?php
render_installer_footer();
