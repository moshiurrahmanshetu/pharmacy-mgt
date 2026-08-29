<?php
/**
 * PharmaCare RMS - Web Installer: Step 5 (Create Master Administrator Account)
 */

require_once __DIR__ . '/installer_functions.php';

if (is_installed()) {
    header("Location: index.php");
    exit();
}

require_step(4);

$dbConfig = $_SESSION['install_db'] ?? null;
if (!$dbConfig) {
    header("Location: step3_database.php");
    exit();
}

$errors = [];
$fullName = trim($_POST['full_name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($fullName)) {
        $errors[] = 'Full Name is required.';
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (empty($username) || strlen($username) < 4) {
        $errors[] = 'Username must be at least 4 characters in length.';
    }
    if (empty($password) || strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters in length.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password and confirmation do not match.';
    }

    if (empty($errors)) {
        try {
            // 1. Connect to MySQL Target Database
            $host = $dbConfig['host'];
            $port = (int)$dbConfig['port'];
            $name = $dbConfig['name'];
            $user = $dbConfig['user'];
            $pass = $dbConfig['pass'];

            $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false
            ]);

            // 2. Hash Password
            $hash = password_hash($password, PASSWORD_BCRYPT);

            // 3. Insert Master Administrator User
            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, username, email, password, role, avatar, status)
                VALUES (:fname, :uname, :email, :pass, 'admin', 'default_avatar.svg', 'active')
                ON DUPLICATE KEY UPDATE 
                    full_name = VALUES(full_name),
                    password = VALUES(password),
                    role = 'admin',
                    status = 'active'
            ");
            $stmt->execute([
                ':fname' => $fullName,
                ':uname' => $username,
                ':email' => $email,
                ':pass'  => $hash
            ]);

            // 4. Generate & write final config/db.php
            $configWritten = write_db_config($host, $port, $name, $user, $pass);
            if (!$configWritten) {
                $errors[] = 'Failed to write config/db.php. Please verify that the config/ directory is writable.';
            } else {
                // 5. Store installation summary and advance step
                $_SESSION['install_admin_summary'] = [
                    'full_name' => $fullName,
                    'username'  => $username,
                    'email'     => $email,
                    'db_name'   => $name
                ];
                $_SESSION['install_step'] = 5;

                header("Location: step6_finish.php");
                exit();
            }

        } catch (PDOException $e) {
            error_log("Installer Admin Creation Error: " . $e->getMessage());
            $errors[] = 'Database error creating admin account: ' . htmlspecialchars($e->getMessage());
        }
    }
}

render_installer_header(5, 'Create Admin Account');
?>

<div class="mb-4">
    <h5 class="fw-bold text-navy mb-1">Create Master Administrator</h5>
    <p class="text-muted small mb-0">
        This account will have full access to system configuration, inventory, reports, and staff management.
    </p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger border-0 p-3 mb-3">
        <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please resolve the following:</h6>
        <ul class="smaller text-danger mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= $err ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="" class="needs-validation" novalidate>
    <div class="row g-3 mb-4">
        <div class="col-12">
            <label for="full_name" class="form-label small fw-semibold text-secondary">Full Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= htmlspecialchars($fullName) ?>" placeholder="e.g. Dr. John Doe" required autofocus>
        </div>

        <div class="col-md-6">
            <label for="email" class="form-label small fw-semibold text-secondary">Admin Email Address <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="admin@pharmacy.com" required>
        </div>

        <div class="col-md-6">
            <label for="username" class="form-label small fw-semibold text-secondary">Admin Username <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="username" name="username" value="<?= htmlspecialchars($username) ?>" placeholder="e.g. admin" minlength="4" required>
            <div class="text-muted smaller">Minimum 4 characters.</div>
        </div>

        <div class="col-md-6">
            <label for="password" class="form-label small fw-semibold text-secondary">Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="password" name="password" minlength="8" placeholder="Minimum 8 characters" required>
        </div>

        <div class="col-md-6">
            <label for="confirm_password" class="form-label small fw-semibold text-secondary">Confirm Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" placeholder="Re-enter password" required>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
        <a href="step4_import.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back
        </a>

        <button type="submit" class="btn btn-installer-teal px-4">
            Complete Installation <i class="bi bi-check2-circle ms-2"></i>
        </button>
    </div>
</form>

<?php
render_installer_footer();
