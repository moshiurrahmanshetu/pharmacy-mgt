<?php
/**
 * PharmaCare RMS - Web Installer Helper Functions
 * Marketplace Distribution Engine
 */

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

define('INSTALL_ROOT', dirname(__DIR__));
define('INSTALL_LOCK_FILE', INSTALL_ROOT . '/config/installed.lock');
define('INSTALL_CONFIG_FILE', INSTALL_ROOT . '/config/db.php');

/**
 * Checks if the system is already installed.
 */
function is_installed(): bool {
    return file_exists(INSTALL_LOCK_FILE);
}

/**
 * Enforces step completion prerequisite.
 */
function require_step(int $requiredStep): void {
    if (is_installed()) {
        header("Location: index.php");
        exit();
    }

    $currentProgress = (int)($_SESSION['install_step'] ?? 1);
    if ($currentProgress < $requiredStep) {
        $stepFiles = [
            1 => 'step1_welcome.php',
            2 => 'step2_requirements.php',
            3 => 'step3_database.php',
            4 => 'step4_import.php',
            5 => 'step5_admin.php',
            6 => 'step6_finish.php'
        ];
        $target = $stepFiles[$currentProgress] ?? 'step1_welcome.php';
        header("Location: " . $target);
        exit();
    }
}

/**
 * Checks server software requirements and folder write permissions.
 */
function check_requirements(): array {
    $checks = [];
    $allPassed = true;

    // 1. PHP Version
    $phpMin = '8.0.0';
    $phpCurrent = PHP_VERSION;
    $phpPass = version_compare($phpCurrent, $phpMin, '>=');
    $checks[] = [
        'name'        => 'PHP Version',
        'requirement' => '>= 8.0.0 (Recommended 8.1+)',
        'current'     => 'v' . $phpCurrent,
        'pass'        => $phpPass
    ];
    if (!$phpPass) $allPassed = false;

    // 2. PHP Extensions
    $requiredExtensions = [
        'pdo'        => 'PDO Database Driver',
        'pdo_mysql'  => 'MySQL PDO Driver',
        'mbstring'   => 'Multibyte String Extension',
        'fileinfo'   => 'Fileinfo Extension (MIME inspection)'
    ];

    foreach ($requiredExtensions as $ext => $label) {
        $loaded = extension_loaded($ext);
        $checks[] = [
            'name'        => $label,
            'requirement' => 'Enabled',
            'current'     => $loaded ? 'Enabled' : 'Disabled / Missing',
            'pass'        => $loaded
        ];
        if (!$loaded) $allPassed = false;
    }

    // 3. Image Library (GD or Imagick)
    $hasImageLib = extension_loaded('gd') || extension_loaded('imagick');
    $checks[] = [
        'name'        => 'Image Processing (GD or Imagick)',
        'requirement' => 'Enabled (For Logo/Avatar Uploads)',
        'current'     => $hasImageLib ? 'Enabled' : 'Missing',
        'pass'        => $hasImageLib
    ];
    if (!$hasImageLib) $allPassed = false;

    // 4. Folder Write Permissions
    $directories = [
        'config'                        => INSTALL_ROOT . '/config',
        'assets/uploads/prescriptions'  => INSTALL_ROOT . '/assets/uploads/prescriptions',
        'assets/images'                 => INSTALL_ROOT . '/assets/images',
        'assets/images/avatars'         => INSTALL_ROOT . '/assets/images/avatars'
    ];

    foreach ($directories as $relPath => $absPath) {
        if (!is_dir($absPath)) {
            @mkdir($absPath, 0755, true);
        }
        $isWritable = is_writable($absPath);
        $checks[] = [
            'name'        => 'Directory: /' . $relPath,
            'requirement' => 'Writable (0755 / 0775)',
            'current'     => $isWritable ? 'Writable' : 'Read-only (Check CHMOD)',
            'pass'        => $isWritable
        ];
        if (!$isWritable) $allPassed = false;
    }

    return [
        'all_passed' => $allPassed,
        'checks'     => $checks
    ];
}

/**
 * Generates and writes the final config/db.php file.
 */
function write_db_config(string $host, int $port, string $name, string $user, string $pass): bool {
    $escapedHost = addcslashes($host, "'\\");
    $escapedName = addcslashes($name, "'\\");
    $escapedUser = addcslashes($user, "'\\");
    $escapedPass = addcslashes($pass, "'\\");

    $code = "<?php\n"
          . "/**\n"
          . " * Database Connection Handler (PDO)\n"
          . " * Generated automatically by PharmaCare RMS Web Installer\n"
          . " * Date: " . date('Y-m-d H:i:s') . "\n"
          . " */\n\n"
          . "require_once __DIR__ . '/constants.php';\n\n"
          . "/**\n"
          . " * Returns a shared PDO database connection instance.\n"
          . " *\n"
          . " * @return PDO\n"
          . " * @throws PDOException\n"
          . " */\n"
          . "function getDBConnection(): PDO {\n"
          . "    static \$pdo = null;\n\n"
          . "    if (\$pdo === null) {\n"
          . "        \$host = '{$escapedHost}';\n"
          . "        \$port = {$port};\n"
          . "        \$db   = '{$escapedName}';\n"
          . "        \$user = '{$escapedUser}';\n"
          . "        \$pass = '{$escapedPass}';\n"
          . "        \$charset = 'utf8mb4';\n\n"
          . "        \$dsn = \"mysql:host=\" . \$host . \";port=\" . \$port . \";dbname=\" . \$db . \";charset=\" . \$charset;\n"
          . "        \n"
          . "        \$options = [\n"
          . "            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,\n"
          . "            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,\n"
          . "            PDO::ATTR_EMULATE_PREPARES   => false,\n"
          . "            PDO::MYSQL_ATTR_INIT_COMMAND => \"SET NAMES \" . \$charset\n"
          . "        ];\n\n"
          . "        try {\n"
          . "            \$pdo = new PDO(\$dsn, \$user, \$pass, \$options);\n"
          . "        } catch (PDOException \$e) {\n"
          . "            error_log(\"Database Connection Error: \" . \$e->getMessage());\n"
          . "            die(\"Database connection failed. Please ensure MySQL is running and credentials in config/db.php are correct.\");\n"
          . "        }\n"
          . "    }\n\n"
          . "    return \$pdo;\n"
          . "}\n\n"
          . "// Global PDO instance for application includes\n"
          . "\$pdo = getDBConnection();\n";

    $written = @file_put_contents(INSTALL_CONFIG_FILE, $code);
    return ($written !== false);
}

/**
 * Creates the installed.lock lockfile to permanently lock the installer.
 */
function create_lock_file(array $meta = []): bool {
    $content = "PharmaCare RMS - Installation Lock File\n"
             . "Installed On: " . date('Y-m-d H:i:s') . "\n"
             . "PHP Version: " . PHP_VERSION . "\n"
             . "Database: " . ($meta['db_name'] ?? 'N/A') . "\n"
             . "Admin Email: " . ($meta['email'] ?? 'N/A') . "\n"
             . "Lock Status: PERMANENTLY LOCKED\n\n"
             . "To reinstall, delete this installed.lock file manually from your server.\n";

    return (@file_put_contents(INSTALL_LOCK_FILE, $content) !== false);
}

/**
 * Safely parses SQL content into individual executable statements.
 * Correctly respects string literals ('...', "...") and SQL comments.
 */
function split_sql_file(string $sql): array {
    $statements = [];
    $buffer = '';
    $inSingleQuote = false;
    $inDoubleQuote = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $char = $sql[$i];
        $nextChar = ($i + 1 < $len) ? $sql[$i + 1] : '';

        // Handle string quotes
        if (!$inSingleQuote && !$inDoubleQuote) {
            // Check single line comment --
            if ($char === '-' && $nextChar === '-') {
                // Skip to end of line
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
            // Check single line comment #
            if ($char === '#') {
                while ($i < $len && $sql[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
            // Check multi-line comment /* ... */
            if ($char === '/' && $nextChar === '*') {
                $i += 2;
                while ($i + 1 < $len && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                    $i++;
                }
                $i++; // skip /
                continue;
            }
        }

        // Toggle single quotes
        if ($char === "'" && !$inDoubleQuote) {
            // Check if escaped with backslash
            $backslashCount = 0;
            $j = $i - 1;
            while ($j >= 0 && $sql[$j] === '\\') {
                $backslashCount++;
                $j--;
            }
            if ($backslashCount % 2 === 0) {
                $inSingleQuote = !$inSingleQuote;
            }
        }

        // Toggle double quotes
        if ($char === '"' && !$inSingleQuote) {
            $backslashCount = 0;
            $j = $i - 1;
            while ($j >= 0 && $sql[$j] === '\\') {
                $backslashCount++;
                $j--;
            }
            if ($backslashCount % 2 === 0) {
                $inDoubleQuote = !$inDoubleQuote;
            }
        }

        // Check statement delimiter ;
        if ($char === ';' && !$inSingleQuote && !$inDoubleQuote) {
            $trimmed = trim($buffer);
            if (!empty($trimmed)) {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $char;
    }

    $finalTrim = trim($buffer);
    if (!empty($finalTrim)) {
        $statements[] = $finalTrim;
    }

    return $statements;
}

/**
 * Executes a full SQL file via PDO statement by statement.
 */
function execute_sql_file(PDO $pdo, string $filePath): array {
    if (!file_exists($filePath)) {
        return [
            'success' => false,
            'errors'  => ["SQL schema file not found at: {$filePath}"]
        ];
    }

    $sqlContent = file_get_contents($filePath);
    $statements = split_sql_file($sqlContent);
    $errors = [];
    $executedCount = 0;

    foreach ($statements as $index => $statement) {
        try {
            $pdo->exec($statement);
            $executedCount++;
        } catch (PDOException $e) {
            $snippet = substr($statement, 0, 80) . '...';
            $errors[] = "Statement #" . ($index + 1) . " failed: " . $e->getMessage() . " (Near: {$snippet})";
        }
    }

    if (!empty($errors)) {
        return [
            'success' => false,
            'count'   => $executedCount,
            'errors'  => $errors
        ];
    }

    return [
        'success' => true,
        'count'   => $executedCount
    ];
}

/**
 * Renders the HTML header and Step Progress Bar.
 */
function render_installer_header(int $currentStep, string $stepTitle): void {
    $steps = [
        1 => 'Welcome',
        2 => 'Requirements',
        3 => 'Database',
        4 => 'Import',
        5 => 'Admin User',
        6 => 'Finish'
    ];
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($stepTitle) ?> - PharmaCare RMS Installer</title>
        <!-- Bootstrap 5 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
        <!-- Installer Styles -->
        <link href="assets/install-style.css" rel="stylesheet">
    </head>
    <body>
        <div class="installer-wrapper">
            <div class="installer-card">
                <div class="installer-header">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="p-2 bg-white bg-opacity-10 rounded-3 me-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                <i class="bi bi-capsule-pill text-white fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 text-white">PharmaCare RMS</h5>
                                <div class="small text-white-50">Web Installation Wizard</div>
                            </div>
                        </div>
                        <div class="badge bg-white bg-opacity-10 text-white px-2 py-1 font-monospace-sm">
                            Step <?= $currentStep ?> of 6
                        </div>
                    </div>

                    <!-- Progress Step Dots -->
                    <div class="installer-steps">
                        <?php foreach ($steps as $num => $name): ?>
                            <?php 
                            $class = '';
                            if ($num < $currentStep) $class = 'completed';
                            elseif ($num === $currentStep) $class = 'active';
                            ?>
                            <div class="step-item <?= $class ?>">
                                <div class="step-circle">
                                    <?php if ($num < $currentStep): ?>
                                        <i class="bi bi-check"></i>
                                    <?php else: ?>
                                        <?= $num ?>
                                    <?php endif; ?>
                                </div>
                                <span class="d-none d-sm-inline"><?= $name ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="installer-body">
    <?php
}

/**
 * Renders the HTML footer and scripts.
 */
function render_installer_footer(): void {
    ?>
                </div>
            </div>
        </div>
        <!-- Bootstrap 5 JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}
