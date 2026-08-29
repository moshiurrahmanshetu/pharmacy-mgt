<?php
/**
 * PharmaCare RMS - Web Installer AJAX Endpoint: Import SQL Schema
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/installer_functions.php';

if (is_installed()) {
    echo json_encode([
        'success' => false,
        'message' => 'Security Notice: System is already installed. Re-import is disabled.'
    ]);
    exit();
}

$dbConfig = $_SESSION['install_db'] ?? null;
if (!$dbConfig || empty($dbConfig['host']) || empty($dbConfig['name']) || empty($dbConfig['user'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection parameters missing from session. Please complete Step 3 first.'
    ]);
    exit();
}

$host = $dbConfig['host'];
$port = (int)$dbConfig['port'];
$name = $dbConfig['name'];
$user = $dbConfig['user'];
$pass = $dbConfig['pass'];

try {
    // 1. Connect to MySQL Server
    $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false
    ]);

    // 2. Create Database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    // 3. Select Target Database
    $pdo->exec("USE `{$name}`");

    // 4. Execute Full Installation SQL Schema
    $sqlPath = INSTALL_ROOT . '/database/full_installation.sql';
    $importResult = execute_sql_file($pdo, $sqlPath);

    if (!$importResult['success']) {
        echo json_encode([
            'success' => false,
            'message' => 'Database import encountered errors.',
            'errors'  => $importResult['errors']
        ]);
        exit();
    }

    // 5. Update session step
    $_SESSION['install_step'] = 4;

    echo json_encode([
        'success'    => true,
        'message'    => "Database <strong>" . htmlspecialchars($name) . "</strong> created and initialized successfully with all tables and catalog seed data.",
        'statements' => $importResult['count']
    ]);

} catch (PDOException $e) {
    error_log("Installer SQL Import Exception: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Failed to initialize database: ' . htmlspecialchars($e->getMessage())
    ]);
}
