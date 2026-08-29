<?php
/**
 * PharmaCare RMS - Web Installer: Step 3 (Database Setup & Connection Test)
 */

require_once __DIR__ . '/installer_functions.php';

if (is_installed()) {
    header("Location: index.php");
    exit();
}

require_step(2);

$savedDb = $_SESSION['install_db'] ?? [];
$dbHost  = $savedDb['host'] ?? 'localhost';
$dbPort  = $savedDb['port'] ?? 3306;
$dbName  = $savedDb['name'] ?? 'pharmacy_db';
$dbUser  = $savedDb['user'] ?? 'root';
$dbPass  = $savedDb['pass'] ?? '';
$isTested = !empty($savedDb);

render_installer_header(3, 'Database Configuration');
?>

<div class="mb-4">
    <h5 class="fw-bold text-navy mb-1">Database Connection Setup</h5>
    <p class="text-muted small mb-0">
        Enter your MySQL or MariaDB database parameters. Test the connection to proceed.
    </p>
</div>

<form id="dbConfigForm" class="needs-validation" novalidate>
    <div class="row g-3 mb-3">
        <div class="col-md-8">
            <label for="db_host" class="form-label small fw-semibold text-secondary">Database Host <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="db_host" name="db_host" value="<?= htmlspecialchars($dbHost) ?>" required>
            <div class="text-muted smaller">Usually <code>localhost</code> or an IP address.</div>
        </div>

        <div class="col-md-4">
            <label for="db_port" class="form-label small fw-semibold text-secondary">Port <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="db_port" name="db_port" value="<?= htmlspecialchars($dbPort) ?>" required>
            <div class="text-muted smaller">Default MySQL port: <code>3306</code></div>
        </div>

        <div class="col-12">
            <label for="db_name" class="form-label small fw-semibold text-secondary">Database Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="db_name" name="db_name" value="<?= htmlspecialchars($dbName) ?>" required>
            <div class="text-muted smaller">If the database does not exist, the installer will create it automatically.</div>
        </div>

        <div class="col-md-6">
            <label for="db_user" class="form-label small fw-semibold text-secondary">Database Username <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="db_user" name="db_user" value="<?= htmlspecialchars($dbUser) ?>" required>
        </div>

        <div class="col-md-6">
            <label for="db_pass" class="form-label small fw-semibold text-secondary">Database Password</label>
            <input type="password" class="form-control" id="db_pass" name="db_pass" value="<?= htmlspecialchars($dbPass) ?>" placeholder="Leave blank if none">
        </div>
    </div>

    <!-- Inline Feedback Container -->
    <div id="testResultContainer" class="mb-3 <?= $isTested ? '' : 'd-none' ?>">
        <div id="testResultAlert" class="alert <?= $isTested ? 'alert-success' : 'alert-info' ?> border-0 d-flex align-items-center py-2 mb-0">
            <i id="testResultIcon" class="bi <?= $isTested ? 'bi-check-circle-fill text-success' : 'bi-info-circle text-info' ?> fs-5 me-3"></i>
            <div id="testResultMsg" class="small">
                <?= $isTested ? 'Previous test succeeded. You can proceed or re-test with new credentials.' : '' ?>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
        <a href="step2_requirements.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>

        <div class="d-flex gap-2">
            <button type="button" id="btnTestDb" class="btn btn-outline-primary btn-sm">
                <span id="btnTestSpinner" class="spinner-border spinner-border-sm me-1 d-none" role="status"></span>
                <i id="btnTestIcon" class="bi bi-lightning-charge me-1"></i> Test Connection
            </button>

            <a href="step4_import.php" id="btnNextStep" class="btn btn-installer-teal <?= $isTested ? '' : 'disabled' ?>">
                Continue to Database Import <i class="bi bi-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</form>

<script>
document.getElementById('btnTestDb').addEventListener('click', function() {
    const form = document.getElementById('dbConfigForm');
    const btnTest = document.getElementById('btnTestDb');
    const btnSpinner = document.getElementById('btnTestSpinner');
    const btnIcon = document.getElementById('btnTestIcon');
    const btnNext = document.getElementById('btnNextStep');
    const container = document.getElementById('testResultContainer');
    const alertBox = document.getElementById('testResultAlert');
    const alertIcon = document.getElementById('testResultIcon');
    const alertMsg = document.getElementById('testResultMsg');

    const formData = new FormData(form);

    // Show loading state
    btnTest.disabled = true;
    btnSpinner.classList.remove('d-none');
    btnIcon.classList.add('d-none');
    container.classList.remove('d-none');
    alertBox.className = 'alert alert-info border-0 d-flex align-items-center py-2 mb-0';
    alertIcon.className = 'bi bi-arrow-repeat spin fs-5 me-3 text-info';
    alertMsg.innerHTML = 'Connecting to database server...';

    fetch('ajax_test_db.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        btnTest.disabled = false;
        btnSpinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');

        if (data.success) {
            alertBox.className = 'alert alert-success border-0 d-flex align-items-center py-2 mb-0';
            alertIcon.className = 'bi bi-check-circle-fill fs-5 me-3 text-success';
            alertMsg.innerHTML = data.message;
            btnNext.classList.remove('disabled');
        } else {
            alertBox.className = 'alert alert-danger border-0 d-flex align-items-center py-2 mb-0';
            alertIcon.className = 'bi bi-exclamation-triangle-fill fs-5 me-3 text-danger';
            alertMsg.innerHTML = '<strong>Connection Failed:</strong> ' + data.message;
            btnNext.classList.add('disabled');
        }
    })
    .catch(err => {
        btnTest.disabled = false;
        btnSpinner.classList.add('d-none');
        btnIcon.classList.remove('d-none');
        alertBox.className = 'alert alert-danger border-0 d-flex align-items-center py-2 mb-0';
        alertIcon.className = 'bi bi-exclamation-triangle-fill fs-5 me-3 text-danger';
        alertMsg.innerHTML = 'Network or server error executing test request.';
        btnNext.classList.add('disabled');
    });
});
</script>

<?php
render_installer_footer();
