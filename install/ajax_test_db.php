<?php
/**
 * PharmaCare RMS - Web Installer AJAX Endpoint: Test Database Connection
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/installer_functions.php';

if (is_installed()) {
    echo json_encode([
        'success' => false,
        'message' => 'Security Notice: System is already installed. Re-testing is disabled.'
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit();
}

$host = trim($_POST['db_host'] ?? 'localhost');
$port = (int)($_POST['db_port'] ?? 3306);
$name = trim($_POST['db_name'] ?? '');
$user = trim($_POST['db_user'] ?? '');
$pass = $_POST['db_pass'] ?? '';

if (empty($host) || empty($name) || empty($user)) {
    echo json_encode([
        'success' => false,
        'message' => 'Please provide Database Host, Database Name, and Database Username.'
    ]);
    exit();
}

try {
    // Attempt PDO connection to MySQL Server
    $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
    $testPdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5
    ]);

    // Test whether database exists or can be accessed
    $stmt = $testPdo->query("SHOW DATABASES LIKE " . $testPdo->quote($name));
    $dbExists = ($stmt->fetch() !== false);

    // Store verified credentials in session
    $_SESSION['install_db'] = [
        'host'      => $host,
        'port'      => $port,
        'name'      => $name,
        'user'      => $user,
        'pass'      => $pass,
        'db_exists' => $dbExists
    ];
    $_SESSION['install_step'] = 3;

    $infoMsg = $dbExists 
        ? "Connected successfully! Database <strong>" . htmlspecialchars($name) . "</strong> is ready for import."
        : "Connected successfully! Database <strong>" . htmlspecialchars($name) . "</strong> will be created automatically during import.";

    echo json_encode([
        'success'   => true,
        'message'   => $infoMsg,
        'db_exists' => $dbExists
    ]);

} catch (PDOException $e) {
    error_log("Installer DB Test Error: " . $e->getMessage());
    
    // Provide clean, secure error message without leaking sensitive credentials
    $errMsg = $e->getMessage();
    if (str_contains($errMsg, 'Access denied')) {
        $errMsg = 'Access denied: Please verify your database username and password.';
    } elseif (str_contains($errMsg, 'Connection refused') || str_contains($errMsg, 'actively refused')) {
        $errMsg = 'Connection refused: Please verify that MySQL server is running on ' . htmlspecialchars($host) . ':' . $port;
    } else {
        $errMsg = 'Connection failed: ' . htmlspecialchars($errMsg);
    }

    echo json_encode([
        'success' => false,
        'message' => $errMsg
    ]);
}
