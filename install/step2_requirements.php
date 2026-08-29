<?php
/**
 * PharmaCare RMS - Web Installer: Step 2 (Server Requirements & Permissions)
 */

require_once __DIR__ . '/installer_functions.php';

if (is_installed()) {
    header("Location: index.php");
    exit();
}

require_step(1);

$reqResults = check_requirements();
$allPassed = $reqResults['all_passed'];

if ($allPassed) {
    $_SESSION['install_step'] = 2;
}

render_installer_header(2, 'Server Requirements');
?>

<div class="mb-4">
    <h5 class="fw-bold text-navy mb-1">System Environment Verification</h5>
    <p class="text-muted small mb-0">
        Checking server PHP modules and directory write permissions required for seamless operation.
    </p>
</div>

<div class="requirement-list mb-4">
    <?php foreach ($reqResults['checks'] as $check): ?>
        <div class="requirement-row <?= $check['pass'] ? 'pass' : 'fail' ?>">
            <div>
                <div class="fw-semibold text-navy small"><?= htmlspecialchars($check['name']) ?></div>
                <div class="text-muted smaller">Required: <?= htmlspecialchars($check['requirement']) ?></div>
            </div>
            <div class="text-end">
                <span class="badge <?= $check['pass'] ? 'bg-success' : 'bg-danger' ?> px-2 py-1">
                    <?php if ($check['pass']): ?>
                        <i class="bi bi-check-circle me-1"></i> <?= htmlspecialchars($check['current']) ?>
                    <?php else: ?>
                        <i class="bi bi-x-circle me-1"></i> <?= htmlspecialchars($check['current']) ?>
                    <?php endif; ?>
                </span>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if (!$allPassed): ?>
    <div class="alert alert-danger border-0 d-flex align-items-center mb-4">
        <i class="bi bi-exclamation-octagon-fill fs-4 me-3 text-danger"></i>
        <div class="small">
            <strong>Action Required:</strong> One or more system checks failed. Please enable the missing PHP extensions or grant write permissions (CHMOD 755/775) on the specified folders before continuing.
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-success border-0 d-flex align-items-center mb-4 py-2">
        <i class="bi bi-check-circle-fill fs-5 me-3 text-success"></i>
        <div class="small">
            <strong>All Checks Passed!</strong> Your server meets all requirements for PharmaCare RMS.
        </div>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center pt-2 border-top">
    <a href="step1_welcome.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
    
    <?php if ($allPassed): ?>
        <a href="step3_database.php" class="btn btn-installer-teal px-4">
            Continue to Database Setup <i class="bi bi-arrow-right ms-2"></i>
        </a>
    <?php else: ?>
        <button class="btn btn-secondary px-4" disabled title="Please satisfy all requirements first">
            Continue to Database Setup <i class="bi bi-arrow-right ms-2"></i>
        </button>
    <?php endif; ?>
</div>

<?php
render_installer_footer();
