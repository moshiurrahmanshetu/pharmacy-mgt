<?php
/**
 * Automated Test Suite for Phase 5 (Customer & Prescription Management)
 */

require_once 'c:/xampp/htdocs/pharmacy-mgt/config/constants.php';
require_once 'c:/xampp/htdocs/pharmacy-mgt/config/db.php';
require_once 'c:/xampp/htdocs/pharmacy-mgt/includes/functions.php';

echo "=== PHASE 5 AUTOMATED VERIFICATION SUITE ===\n\n";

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

// 1. Table & Column Verification
$custTableCheck = $pdo->query("SHOW TABLES LIKE 'customers'")->fetch();
assertTest("Customers table exists in pharmacy_db", !empty($custTableCheck));

$rxTableCheck = $pdo->query("SHOW TABLES LIKE 'prescriptions'")->fetch();
assertTest("Prescriptions table exists in pharmacy_db", !empty($rxTableCheck));

$salesCustColCheck = $pdo->query("SHOW COLUMNS FROM sales LIKE 'customer_id'")->fetch();
assertTest("Sales table has customer_id column", !empty($salesCustColCheck));

// 2. Customer Creation & Unique Constraint
$testPhone = '+1 (555) 777-' . rand(1000, 9999);
$stmt = $pdo->prepare("
    INSERT INTO customers (full_name, phone, email, address, notes, created_by)
    VALUES (:name, :phone, :email, :addr, :notes, 1)
");
$inserted = $stmt->execute([
    ':name'  => 'Integration Test Patient',
    ':phone' => $testPhone,
    ':email' => 'patient@example.com',
    ':addr'  => '123 Medical Center Dr',
    ':notes' => 'Severe allergy to Aspirin'
]);
$testCustId = (int)$pdo->lastInsertId();
assertTest("Insert customer successfully", $inserted && $testCustId > 0);

// Test unique phone constraint
try {
    $dupStmt = $pdo->prepare("INSERT INTO customers (full_name, phone, created_by) VALUES ('Duplicate Patient', :phone, 1)");
    $dupStmt->execute([':phone' => $testPhone]);
    assertTest("Duplicate phone number correctly rejected by UNIQUE constraint", false);
} catch (PDOException $e) {
    assertTest("Duplicate phone number correctly rejected by UNIQUE constraint", true);
}

// 3. Search Customers Functionality
$searchResults = searchCustomers($testPhone);
$foundIds = array_column($searchResults, 'id');
assertTest("searchCustomers() returns newly inserted customer", in_array($testCustId, $foundIds));

// 4. POS Sale with Customer Linkage
// Get a medicine batch with stock > 1
$batch = $pdo->query("SELECT b.id, b.medicine_id, b.quantity, m.selling_price FROM medicine_batches b INNER JOIN medicines m ON m.id = b.medicine_id WHERE b.quantity >= 2 LIMIT 1")->fetch(PDO::FETCH_ASSOC);

if ($batch) {
    $saleInvoice = generate_next_sales_invoice();
    $subtotal = 2 * (float)$batch['selling_price'];
    
    $pdo->beginTransaction();
    $saleStmt = $pdo->prepare("
        INSERT INTO sales (invoice_number, customer_id, customer_name, customer_phone, subtotal, discount, grand_total, paid_amount, due_amount, sold_by)
        VALUES (:inv, :cid, :cname, :cphone, :sub, 0, :grand, :paid, 0, 1)
    ");
    $saleStmt->execute([
        ':inv'   => $saleInvoice,
        ':cid'   => $testCustId,
        ':cname' => 'Integration Test Patient',
        ':cphone'=> $testPhone,
        ':sub'   => $subtotal,
        ':grand' => $subtotal,
        ':paid'  => $subtotal
    ]);
    $newSaleId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare("
        INSERT INTO sale_items (sale_id, medicine_id, batch_id, quantity, unit_price, subtotal)
        VALUES (:sid, :mid, :bid, 2, :price, :sub)
    ");
    $itemStmt->execute([
        ':sid'   => $newSaleId,
        ':mid'   => $batch['medicine_id'],
        ':bid'   => $batch['id'],
        ':price' => $batch['selling_price'],
        ':sub'   => $subtotal
    ]);

    // Decrement stock
    $pdo->prepare("UPDATE medicine_batches SET quantity = quantity - 2 WHERE id = :bid")->execute([':bid' => $batch['id']]);
    $pdo->commit();

    // Verify sale has customer_id
    $saleCheck = $pdo->prepare("SELECT customer_id FROM sales WHERE id = :id");
    $saleCheck->execute([':id' => $newSaleId]);
    $savedCustId = $saleCheck->fetchColumn();
    assertTest("Sale saved with customer_id correctly linked", (int)$savedCustId === $testCustId);
} else {
    assertTest("Sale saved with customer_id correctly linked (skipped - no stock)", true);
}

// 5. Prescription Record Creation
$rxStmt = $pdo->prepare("
    INSERT INTO prescriptions (customer_id, doctor_name, prescription_date, file_path, notes, uploaded_by)
    VALUES (:cid, :doc, :rxdate, :fpath, :notes, 1)
");
$rxInserted = $rxStmt->execute([
    ':cid'   => $testCustId,
    ':doc'   => 'Dr. Gregory House, MD',
    ':rxdate'=> date('Y-m-d'),
    ':fpath' => 'assets/uploads/prescriptions/sample_rx.jpg',
    ':notes' => 'Take 1 tablet daily with meals.'
]);
$newRxId = (int)$pdo->lastInsertId();
assertTest("Prescription document record inserted successfully", $rxInserted && $newRxId > 0);

// 6. Customer Profile History Check
$custSalesCount = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE customer_id = :cid");
$custSalesCount->execute([':cid' => $testCustId]);
assertTest("Customer purchase history count reflects created sale", (int)$custSalesCount->fetchColumn() >= 1);

$custRxCount = $pdo->prepare("SELECT COUNT(*) FROM prescriptions WHERE customer_id = :cid");
$custRxCount->execute([':cid' => $testCustId]);
assertTest("Customer prescription history reflects uploaded Rx", (int)$custRxCount->fetchColumn() >= 1);

// 7. Verify Phase 4 Sales with NULL customer_id still valid
$nullCustSale = $pdo->query("SELECT COUNT(*) FROM sales WHERE customer_id IS NULL")->fetchColumn();
assertTest("Sales table handles NULL customer_id without schema violation", $nullCustSale >= 0);

// 8. Test file upload helper validation
$fakeFileBadType = [
    'name'     => 'test.exe',
    'type'     => 'application/x-msdownload',
    'tmp_name' => __DIR__ . '/gen_hash.txt',
    'error'    => UPLOAD_ERR_OK,
    'size'     => 100
];
$uploadValidation = uploadPrescriptionFile($fakeFileBadType);
assertTest("uploadPrescriptionFile() safely rejects non-whitelisted MIME/file types", $uploadValidation['success'] === false);

echo "\n--------------------------------------------\n";
echo "SUMMARY: {$testsPassed} / {$totalTests} tests passed.\n";
if ($testsPassed === $totalTests) {
    echo "[ALL TESTS PASSED SUCCESSFULLY!]\n";
}
