<?php
/**
 * Process Purchase Order & Update Batch Inventory
 * Pharmacy Management System - Phase 3
 */

$allowed_roles = ['admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/purchase/add_purchase.php');
}

$currentUser = current_user();
$userId = (int)($currentUser['id'] ?? 1);

// Sanitize Header Fields
$supplierId   = (int)($_POST['supplier_id'] ?? 0);
$purchaseDate = trim($_POST['purchase_date'] ?? '');
$discount     = max(0, (float)($_POST['discount'] ?? 0));
$paidAmount   = max(0, (float)($_POST['paid_amount'] ?? 0));
$items        = $_POST['items'] ?? [];

// Server-side validation
if ($supplierId <= 0) {
    set_flash('danger', 'Please select a valid supplier.');
    redirect('admin/purchase/add_purchase.php');
}

if (empty($purchaseDate)) {
    $purchaseDate = date('Y-m-d');
}

if (empty($items) || !is_array($items)) {
    set_flash('danger', 'At least one medicine item row is required to create a purchase.');
    redirect('admin/purchase/add_purchase.php');
}

// Validate each item
$validatedItems = [];
$calculatedTotal = 0.00;

foreach ($items as $idx => $row) {
    $medicineId  = (int)($row['medicine_id'] ?? 0);
    $batchNumber = trim($row['batch_number'] ?? '');
    $expiryDate  = trim($row['expiry_date'] ?? '');
    $quantity    = (int)($row['quantity'] ?? 0);
    $unitPrice   = (float)($row['purchase_price'] ?? 0);

    if ($medicineId <= 0 || empty($batchNumber) || empty($expiryDate) || $quantity <= 0 || $unitPrice < 0) {
        set_flash('danger', "Invalid or incomplete item data at row #" . ($idx + 1) . ". All item fields must be correctly filled.");
        redirect('admin/purchase/add_purchase.php');
    }

    $subtotal = $quantity * $unitPrice;
    $calculatedTotal += $subtotal;

    $validatedItems[] = [
        'medicine_id'    => $medicineId,
        'batch_number'   => $batchNumber,
        'expiry_date'    => $expiryDate,
        'quantity'       => $quantity,
        'purchase_price' => $unitPrice,
        'subtotal'       => $subtotal
    ];
}

$dueAmount = max(0, $calculatedTotal - $discount - $paidAmount);

// Begin Atomic Database Transaction
try {
    $pdo->beginTransaction();

    // 1. Generate Next Invoice Number inside transaction
    $invoiceNumber = generate_next_purchase_invoice();

    // 2. Insert into purchases table
    $stmtPurchase = $pdo->prepare("
        INSERT INTO purchases (
            invoice_number, supplier_id, purchase_date, 
            total_amount, discount, paid_amount, due_amount, created_by
        ) VALUES (
            :inv, :sid, :pdate, :total, :disc, :paid, :due, :uid
        )
    ");

    $stmtPurchase->execute([
        ':inv'   => $invoiceNumber,
        ':sid'   => $supplierId,
        ':pdate' => $purchaseDate,
        ':total' => $calculatedTotal,
        ':disc'  => $discount,
        ':paid'  => $paidAmount,
        ':due'   => $dueAmount,
        ':uid'   => $userId
    ]);

    $purchaseId = (int)$pdo->lastInsertId();

    // Prepare Line Item & Batch Statements
    $stmtItem = $pdo->prepare("
        INSERT INTO purchase_items (
            purchase_id, medicine_id, batch_number, expiry_date, quantity, purchase_price, subtotal
        ) VALUES (
            :pid, :mid, :bno, :exp, :qty, :price, :sub
        )
    ");

    $stmtCheckBatch = $pdo->prepare("
        SELECT id, quantity FROM medicine_batches 
        WHERE medicine_id = :mid AND batch_number = :bno 
        LIMIT 1
    ");

    $stmtUpdateBatch = $pdo->prepare("
        UPDATE medicine_batches 
        SET quantity = quantity + :qty, expiry_date = :exp, updated_at = CURRENT_TIMESTAMP 
        WHERE id = :bid
    ");

    $stmtInsertBatch = $pdo->prepare("
        INSERT INTO medicine_batches (
            medicine_id, batch_number, expiry_date, quantity
        ) VALUES (
            :mid, :bno, :exp, :qty
        )
    ");

    // 3. Process each line item & update/insert batch stock
    foreach ($validatedItems as $item) {
        // Insert line item
        $stmtItem->execute([
            ':pid'   => $purchaseId,
            ':mid'   => $item['medicine_id'],
            ':bno'   => $item['batch_number'],
            ':exp'   => $item['expiry_date'],
            ':qty'   => $item['quantity'],
            ':price' => $item['purchase_price'],
            ':sub'   => $item['subtotal']
        ]);

        // Check if batch already exists in medicine_batches
        $stmtCheckBatch->execute([
            ':mid' => $item['medicine_id'],
            ':bno' => $item['batch_number']
        ]);
        $existingBatch = $stmtCheckBatch->fetch(PDO::FETCH_ASSOC);

        if ($existingBatch) {
            // Existing batch: increment quantity and update expiry date
            $stmtUpdateBatch->execute([
                ':qty' => $item['quantity'],
                ':exp' => $item['expiry_date'],
                ':bid' => $existingBatch['id']
            ]);
        } else {
            // New batch: insert new batch record
            $stmtInsertBatch->execute([
                ':mid' => $item['medicine_id'],
                ':bno' => $item['batch_number'],
                ':exp' => $item['expiry_date'],
                ':qty' => $item['quantity']
            ]);
        }
    }

    // Commit Transaction
    $pdo->commit();

    set_flash('success', "Purchase invoice {$invoiceNumber} completed successfully! Stock levels have been updated.");
    redirect('admin/purchase/view_purchase.php?id=' . $purchaseId);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Purchase Processing Error: " . $e->getMessage());
    set_flash('danger', 'System error while recording purchase: ' . $e->getMessage());
    redirect('admin/purchase/add_purchase.php');
}
