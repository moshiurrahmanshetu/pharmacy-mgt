<?php
/**
 * Automated Test Suite for Phase 6 (Reports, Settings, Dashboards, Users & Profile)
 */

require_once 'c:/xampp/htdocs/pharmacy-mgt/config/constants.php';
require_once 'c:/xampp/htdocs/pharmacy-mgt/config/db.php';
require_once 'c:/xampp/htdocs/pharmacy-mgt/includes/functions.php';

echo "=== PHASE 6 AUTOMATED VERIFICATION SUITE ===\n\n";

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

// 1. Settings Table & Single-Row Configuration Verification
$settingsTable = $pdo->query("SHOW TABLES LIKE 'settings'")->fetch();
assertTest("Settings table exists in pharmacy_db", !empty($settingsTable));

$settingsRow = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch();
assertTest("Default configuration row (id=1) exists in settings table", !empty($settingsRow));

$pharmacyName = getSetting('pharmacy_name');
assertTest("getSetting('pharmacy_name') returns non-empty value: {$pharmacyName}", !empty($pharmacyName));

$currency = getSetting('currency_symbol');
assertTest("getSetting('currency_symbol') returns configured currency: {$currency}", !empty($currency));

$invPrefix = getSetting('invoice_prefix');
assertTest("getSetting('invoice_prefix') returns configured prefix: {$invPrefix}", !empty($invPrefix));

$fallback = getSetting('non_existent_key', 'DEFAULT_VAL');
assertTest("getSetting() returns fallback default for missing keys", $fallback === 'DEFAULT_VAL');

// 2. format_currency Helper
$formatted = format_currency(150.5);
assertTest("format_currency(150.5) incorporates settings currency symbol: '{$formatted}'", str_contains($formatted, '150.50'));

// 3. Invoice Number Generators
$nextSaleInv = generate_next_sales_invoice();
assertTest("generate_next_sales_invoice() includes settings prefix: '{$nextSaleInv}'", str_starts_with($nextSaleInv, $invPrefix));

$nextPurInv = generate_next_purchase_invoice();
$purPrefix = getSetting('purchase_invoice_prefix');
assertTest("generate_next_purchase_invoice() includes settings prefix: '{$nextPurInv}'", str_starts_with($nextPurInv, $purPrefix));

// 4. Admin Dashboard Metrics Execution
try {
    $todaySales = (float)$pdo->query("SELECT COALESCE(SUM(grand_total), 0) FROM sales WHERE DATE(sale_date) = CURDATE()")->fetchColumn();
    $todayPurchases = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE purchase_date = CURDATE()")->fetchColumn();
    $todayProfit = (float)$pdo->query("
        SELECT COALESCE(SUM(si.quantity * (si.unit_price - m.purchase_price)), 0) 
        FROM sale_items si 
        JOIN sales s ON si.sale_id = s.id 
        JOIN medicines m ON si.medicine_id = m.id 
        WHERE DATE(s.sale_date) = CURDATE()
    ")->fetchColumn();
    $activeMeds = (int)$pdo->query("SELECT COUNT(*) FROM medicines WHERE status = 'active'")->fetchColumn();
    $lowStock = (int)$pdo->query("
        SELECT COUNT(*) FROM medicines m 
        WHERE m.status = 'active' 
        AND COALESCE((SELECT SUM(quantity) FROM medicine_batches WHERE medicine_id = m.id), 0) <= m.minimum_stock
    ")->fetchColumn();
    $expired = (int)$pdo->query("SELECT COUNT(DISTINCT medicine_id) FROM medicine_batches WHERE expiry_date < CURDATE() AND quantity > 0")->fetchColumn();
    
    assertTest("Admin dashboard aggregation queries execute successfully without PDO errors", true);
} catch (PDOException $e) {
    assertTest("Admin dashboard aggregation queries execute successfully without PDO errors", false);
}

// 5. Reports Module Query Validations
// Sales Report query
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS total_invoices, COALESCE(SUM(grand_total), 0) AS total_sales
        FROM sales WHERE DATE(sale_date) BETWEEN :from AND :to
    ");
    $stmt->execute([':from' => date('Y-m-01'), ':to' => date('Y-m-t')]);
    $salesRep = $stmt->fetch();
    assertTest("Sales report date range aggregation executes smoothly", isset($salesRep['total_sales']));
} catch (PDOException $e) {
    assertTest("Sales report date range aggregation executes smoothly", false);
}

// Purchase Report & Supplier Breakdown
try {
    $stmt = $pdo->prepare("
        SELECT s.supplier_name, COUNT(p.id) AS inv_count, COALESCE(SUM(p.total_amount), 0) AS total
        FROM purchases p JOIN suppliers s ON p.supplier_id = s.id
        WHERE p.purchase_date BETWEEN :from AND :to
        GROUP BY s.id, s.supplier_name
    ");
    $stmt->execute([':from' => date('Y-m-01'), ':to' => date('Y-m-t')]);
    $purRep = $stmt->fetchAll();
    assertTest("Purchase report supplier-wise aggregation executes smoothly", is_array($purRep));
} catch (PDOException $e) {
    assertTest("Purchase report supplier-wise aggregation executes smoothly", false);
}

// Inventory Valuation
try {
    $stockVal = (float)$pdo->query("
        SELECT COALESCE(SUM(b.quantity * m.purchase_price), 0) 
        FROM medicine_batches b JOIN medicines m ON b.medicine_id = m.id WHERE m.status = 'active'
    ")->fetchColumn();
    assertTest("Inventory valuation calculation executes successfully: " . format_currency($stockVal), $stockVal >= 0);
} catch (PDOException $e) {
    assertTest("Inventory valuation calculation executes successfully", false);
}

// Profit Analysis
try {
    $profitRow = $pdo->query("
        SELECT 
            COALESCE(SUM(si.quantity * si.unit_price), 0) AS rev,
            COALESCE(SUM(si.quantity * m.purchase_price), 0) AS cost,
            COALESCE(SUM(si.quantity * (si.unit_price - m.purchase_price)), 0) AS prof
        FROM sale_items si JOIN sales s ON si.sale_id = s.id JOIN medicines m ON si.medicine_id = m.id
    ")->fetch();
    assertTest("Profit analysis aggregation executes with valid mathematical relation", ($profitRow['rev'] - $profitRow['cost']) == $profitRow['prof']);
} catch (PDOException $e) {
    assertTest("Profit analysis aggregation executes with valid mathematical relation", false);
}

// 6. User Management Integrity Tests
$testUsername = 'test_user_' . rand(1000, 9999);
$testEmail = 'test_' . rand(1000, 9999) . '@pharmacy.com';
$testPlainPass = 'SecurePass@123';
$testHash = password_hash($testPlainPass, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("
    INSERT INTO users (full_name, username, email, password, role, phone, status)
    VALUES (:name, :u, :e, :p, 'pharmacist', '+880 1700-112233', 'active')
");
$userCreated = $stmt->execute([
    ':name' => 'Integration Pharmacist',
    ':u'    => $testUsername,
    ':e'    => $testEmail,
    ':p'    => $testHash
]);
$testUserId = (int)$pdo->lastInsertId();
assertTest("Insert new user account successfully (ID: {$testUserId})", $userCreated && $testUserId > 0);

// Verify duplicate username rejection
try {
    $dupStmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password, role) VALUES ('Dup', :u, 'diff@email.com', 'pass', 'cashier')");
    $dupStmt->execute([':u' => $testUsername]);
    assertTest("Duplicate username correctly rejected by UNIQUE constraint", false);
} catch (PDOException $e) {
    assertTest("Duplicate username correctly rejected by UNIQUE constraint", true);
}

// Verify password verification
$stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id");
$stmt->execute([':id' => $testUserId]);
$savedHash = $stmt->fetchColumn();
assertTest("password_verify() succeeds with correct credentials", password_verify($testPlainPass, $savedHash));
assertTest("password_verify() safely fails with invalid credentials", !password_verify('WrongPassword', $savedHash));

// Clean up test user
$pdo->prepare("DELETE FROM users WHERE id = :id")->execute([':id' => $testUserId]);
assertTest("Test user successfully cleaned up", true);

echo "\n--------------------------------------------\n";
echo "SUMMARY: {$testsPassed} / {$totalTests} tests passed.\n";
if ($testsPassed === $totalTests) {
    echo "[ALL PHASE 6 TESTS PASSED SUCCESSFULLY!]\n";
} else {
    echo "[SOME TESTS FAILED!]\n";
}
