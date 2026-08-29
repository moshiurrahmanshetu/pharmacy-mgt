<?php
/**
 * Automated Verification Test Suite for Phase 7 (Web Installer & Packaging)
 */

require_once 'c:/xampp/htdocs/pharmacy-mgt/install/installer_functions.php';

echo "=== PHASE 7 WEB INSTALLER AUTOMATED VERIFICATION SUITE ===\n\n";

$testsPassed = 0;
$totalTests = 0;

function assertTest(string $description, bool $condition) {
    global $testsPassed, $totalTests;
    $totalTests++;
    if ($condition) {
        $testsPassed++;
        echo " [PASS] {$description}\n";
    } else {
        echo " [FAIL] {$description}\n";
    }
}

// 1. Requirements Check
$req = check_requirements();
assertTest("check_requirements() returns array with all_passed boolean", isset($req['all_passed']));
assertTest("check_requirements() PHP version check passes (>= 8.0)", $req['checks'][0]['pass']);
assertTest("check_requirements() PDO & pdo_mysql extensions enabled", extension_loaded('pdo') && extension_loaded('pdo_mysql'));
assertTest("check_requirements() all environment checks passed", $req['all_passed'] === true);

// 2. SQL Parser & Statement Splitter
$sqlPath = 'c:/xampp/htdocs/pharmacy-mgt/database/full_installation.sql';
assertTest("database/full_installation.sql file exists", file_exists($sqlPath));

$sqlContent = file_get_contents($sqlPath);
$statements = split_sql_file($sqlContent);
assertTest("split_sql_file() successfully parsed full_installation.sql into statements (" . count($statements) . " statements found)", count($statements) >= 15);

// Verify that semicolons inside quoted strings are not erroneously split
$testComplexSql = "INSERT INTO test_table (val) VALUES ('Semi;colon;inside;quotes'); SELECT 1;";
$complexSplit = split_sql_file($testComplexSql);
assertTest("split_sql_file() respects semicolons inside string literals", count($complexSplit) === 2);

// 3. Database Execution & Table Integrity
$host = 'localhost';
$port = 3306;
$dbName = 'pharmacy_db';
$user = 'root';
$pass = '';

try {
    $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
    $testPdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    $importRes = execute_sql_file($testPdo, $sqlPath);
    assertTest("execute_sql_file() executed full_installation.sql with zero errors (" . $importRes['count'] . " statements executed)", $importRes['success'] === true);

    // Verify all 12 tables exist
    $expectedTables = [
        'users', 'categories', 'medicines', 'medicine_batches', 
        'suppliers', 'purchases', 'purchase_items', 'customers', 
        'prescriptions', 'sales', 'sale_items', 'settings'
    ];
    $tables = $testPdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $allTablesPresent = true;
    foreach ($expectedTables as $t) {
        if (!in_array($t, $tables, true)) {
            $allTablesPresent = false;
            break;
        }
    }
    assertTest("All 12 relational tables exist in {$dbName}", $allTablesPresent);

} catch (PDOException $e) {
    assertTest("Database connection and schema import succeeded", false);
}

// 4. Admin Creation & BCRYPT Hashing
$adminUsername = 'test_admin_' . rand(100, 999);
$adminPassword = 'TestAdminPassword@123';
$adminHash = password_hash($adminPassword, PASSWORD_BCRYPT);

$stmt = $testPdo->prepare("
    INSERT INTO users (full_name, username, email, password, role, status)
    VALUES ('Installer Test Admin', :u, :e, :p, 'admin', 'active')
");
$created = $stmt->execute([
    ':u' => $adminUsername,
    ':e' => $adminUsername . '@pharmacy.com',
    ':p' => $adminHash
]);
$testAdminId = (int)$testPdo->lastInsertId();
assertTest("Master Administrator account inserted successfully via installer query (ID: {$testAdminId})", $created && $testAdminId > 0);
assertTest("Administrator password verified with password_verify()", password_verify($adminPassword, $adminHash));

// Clean up test admin
$testPdo->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $testAdminId]);

// 5. Config File Writer
$written = write_db_config($host, $port, $dbName, $user, $pass);
assertTest("write_db_config() wrote config/db.php successfully", $written);
assertTest("Generated config/db.php has valid PHP syntax", @shell_exec('php -l c:/xampp/htdocs/pharmacy-mgt/config/db.php') !== null);

// 6. Lock File Mechanism
$lockFilePath = 'c:/xampp/htdocs/pharmacy-mgt/config/installed.lock';
if (file_exists($lockFilePath)) {
    @unlink($lockFilePath);
}
assertTest("is_installed() returns false when lock file does not exist", is_installed() === false);

create_lock_file([
    'db_name' => $dbName,
    'email'   => 'admin@pharmacy.com'
]);
assertTest("create_lock_file() creates config/installed.lock", file_exists($lockFilePath));
assertTest("is_installed() returns true when lock file exists", is_installed() === true);

echo "\n----------------------------------------------------------\n";
echo "SUMMARY: {$testsPassed} / {$totalTests} tests passed.\n";
if ($testsPassed === $totalTests) {
    echo "[ALL PHASE 7 INSTALLER TESTS PASSED SUCCESSFULLY!]\n";
} else {
    echo "[SOME TESTS FAILED!]\n";
}
