<?php
/**
 * Process POS Sale Transaction & Stock Deduction (Pharmacist)
 * Pharmacy Management System - Phase 4
 */

$allowed_roles = ['pharmacist', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$currentUser = current_user();
$userId = (int)($currentUser['id'] ?? 1);

// Read JSON input or fallback to $_POST
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data) {
    $data = $_POST;
}

$customerName  = trim($data['customer_name'] ?? 'Walk-in Customer') ?: 'Walk-in Customer';
$customerPhone = trim($data['customer_phone'] ?? '') ?: null;
$customerId    = !empty($data['customer_id']) ? (int)$data['customer_id'] : null;
$discount      = max(0, (float)($data['discount'] ?? 0));
$paidAmount    = max(0, (float)($data['paid_amount'] ?? 0));
$cartItems     = $data['items'] ?? [];

if (empty($cartItems) || !is_array($cartItems)) {
    echo json_encode(['success' => false, 'message' => 'Cart is empty. Please add medicines before checkout.']);
    exit();
}

// Validate Customer ID if supplied
if ($customerId !== null && $customerId > 0) {
    $custCheck = $pdo->prepare("SELECT id, full_name, phone FROM customers WHERE id = :cid LIMIT 1");
    $custCheck->execute([':cid' => $customerId]);
    $custRow = $custCheck->fetch(PDO::FETCH_ASSOC);
    if ($custRow) {
        $customerName = $custRow['full_name'];
        if (empty($customerPhone)) {
            $customerPhone = $custRow['phone'];
        }
    } else {
        $customerId = null;
    }
}

// Begin Atomic Database Transaction
try {
    $pdo->beginTransaction();

    $calculatedSubtotal = 0.00;
    $validatedItems = [];

    // 1. Pessimistic Lock & Batch Stock Verification
    $checkBatchStmt = $pdo->prepare("
        SELECT b.id, b.quantity, b.batch_number, b.medicine_id, m.name AS medicine_name, m.selling_price
        FROM medicine_batches b
        INNER JOIN medicines m ON m.id = b.medicine_id
        WHERE b.id = :bid
        FOR UPDATE
    ");

    foreach ($cartItems as $idx => $item) {
        $batchId    = (int)($item['batch_id'] ?? 0);
        $medicineId = (int)($item['medicine_id'] ?? 0);
        $qty        = (int)($item['quantity'] ?? 0);
        $unitPrice  = (float)($item['unit_price'] ?? 0);

        if ($batchId <= 0 || $medicineId <= 0 || $qty <= 0) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => "Invalid item data at line #" . ($idx + 1) . "."]);
            exit();
        }

        $checkBatchStmt->execute([':bid' => $batchId]);
        $batchRow = $checkBatchStmt->fetch(PDO::FETCH_ASSOC);

        if (!$batchRow) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => "Selected batch for item #".($idx+1)." no longer exists."]);
            exit();
        }

        $availStock = (int)$batchRow['quantity'];
        if ($qty > $availStock) {
            $pdo->rollBack();
            $medName = $batchRow['medicine_name'];
            $bNo = $batchRow['batch_number'];
            echo json_encode([
                'success' => false, 
                'message' => "Insufficient stock for \"{$medName}\" (Batch {$bNo}). Available: {$availStock}, Requested: {$qty}."
            ]);
            exit();
        }

        $lineSubtotal = $qty * $unitPrice;
        $calculatedSubtotal += $lineSubtotal;

        $validatedItems[] = [
            'batch_id'    => $batchId,
            'medicine_id' => $medicineId,
            'quantity'    => $qty,
            'unit_price'  => $unitPrice,
            'subtotal'    => $lineSubtotal
        ];
    }

    $grandTotal = max(0, $calculatedSubtotal - $discount);
    $dueAmount  = max(0, $grandTotal - $paidAmount);

    // 2. Generate Next Invoice Number
    $invoiceNumber = generate_next_sales_invoice();

    // 3. Insert into sales (Header)
    $stmtSale = $pdo->prepare("
        INSERT INTO sales (
            invoice_number, customer_id, customer_name, customer_phone, 
            subtotal, discount, grand_total, paid_amount, due_amount, sold_by
        ) VALUES (
            :inv, :cid, :cname, :cphone, :sub, :disc, :grand, :paid, :due, :sold_by
        )
    ");
    $stmtSale->execute([
        ':inv'     => $invoiceNumber,
        ':cid'     => $customerId,
        ':cname'   => $customerName,
        ':cphone'  => $customerPhone,
        ':sub'     => $calculatedSubtotal,
        ':disc'    => $discount,
        ':grand'   => $grandTotal,
        ':paid'    => $paidAmount,
        ':due'     => $dueAmount,
        ':sold_by' => $userId
    ]);

    $saleId = (int)$pdo->lastInsertId();

    // 4. Insert Line Items & Deduct Stock from Exact Batches
    $stmtItem = $pdo->prepare("
        INSERT INTO sale_items (
            sale_id, medicine_id, batch_id, quantity, unit_price, subtotal
        ) VALUES (
            :sid, :mid, :bid, :qty, :price, :sub
        )
    ");

    $stmtDeductStock = $pdo->prepare("
        UPDATE medicine_batches 
        SET quantity = quantity - :qty, updated_at = CURRENT_TIMESTAMP 
        WHERE id = :bid
    ");

    foreach ($validatedItems as $vItem) {
        $stmtItem->execute([
            ':sid'   => $saleId,
            ':mid'   => $vItem['medicine_id'],
            ':bid'   => $vItem['batch_id'],
            ':qty'   => $vItem['quantity'],
            ':price' => $vItem['unit_price'],
            ':sub'   => $vItem['subtotal']
        ]);

        $stmtDeductStock->execute([
            ':qty' => $vItem['quantity'],
            ':bid' => $vItem['batch_id']
        ]);
    }

    // Commit Transaction
    $pdo->commit();

    echo json_encode([
        'success'        => true,
        'message'        => 'Sale completed successfully!',
        'sale_id'        => $saleId,
        'invoice_number' => $invoiceNumber
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("POS Sale Processing Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'System error during checkout: ' . $e->getMessage()]);
}
