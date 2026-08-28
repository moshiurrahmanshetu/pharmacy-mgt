<?php
/**
 * AJAX Live Medicine & Batch Search Endpoint (POS)
 * Pharmacy Management System - Phase 4
 */

$allowed_roles = ['cashier', 'pharmacist', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim($_GET['q'] ?? '');

try {
    if (empty($query)) {
        // Return top 20 active medicines with stock if no search term provided
        $medStmt = $pdo->prepare("
            SELECT 
                m.id,
                m.name,
                m.generic_name,
                m.selling_price,
                m.unit,
                m.strength,
                c.name AS category_name,
                COALESCE(SUM(b.quantity), 0) AS total_stock
            FROM medicines m
            LEFT JOIN categories c ON c.id = m.category_id
            INNER JOIN medicine_batches b ON b.medicine_id = m.id AND b.quantity > 0
            WHERE m.status = 'active'
            GROUP BY m.id, m.name, m.generic_name, m.selling_price, m.unit, m.strength, c.name
            HAVING total_stock > 0
            ORDER BY m.name ASC
            LIMIT 20
        ");
        $medStmt->execute();
    } else {
        $medStmt = $pdo->prepare("
            SELECT 
                m.id,
                m.name,
                m.generic_name,
                m.selling_price,
                m.unit,
                m.strength,
                c.name AS category_name,
                COALESCE(SUM(b.quantity), 0) AS total_stock
            FROM medicines m
            LEFT JOIN categories c ON c.id = m.category_id
            INNER JOIN medicine_batches b ON b.medicine_id = m.id AND b.quantity > 0
            WHERE m.status = 'active' 
              AND (m.name LIKE :q1 OR m.generic_name LIKE :q2 OR m.manufacturer LIKE :q3)
            GROUP BY m.id, m.name, m.generic_name, m.selling_price, m.unit, m.strength, c.name
            HAVING total_stock > 0
            ORDER BY m.name ASC
            LIMIT 25
        ");
        $searchWild = '%' . $query . '%';
        $medStmt->execute([
            ':q1' => $searchWild,
            ':q2' => $searchWild,
            ':q3' => $searchWild
        ]);
    }

    $medicines = $medStmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch FEFO ordered batches for each medicine
    $batchStmt = $pdo->prepare("
        SELECT 
            id,
            batch_number,
            expiry_date,
            quantity
        FROM medicine_batches
        WHERE medicine_id = :mid AND quantity > 0
        ORDER BY expiry_date ASC, id ASC
    ");

    $result = [];
    foreach ($medicines as $med) {
        $batchStmt->execute([':mid' => $med['id']]);
        $rawBatches = $batchStmt->fetchAll(PDO::FETCH_ASSOC);

        $batches = [];
        foreach ($rawBatches as $b) {
            $expStatus = getBatchExpiryStatus($b['expiry_date']);
            $batches[] = [
                'id'            => (int)$b['id'],
                'batch_number'  => $b['batch_number'],
                'expiry_date'   => $b['expiry_date'],
                'quantity'      => (int)$b['quantity'],
                'expiry_status' => $expStatus
            ];
        }

        $result[] = [
            'id'            => (int)$med['id'],
            'name'          => $med['name'],
            'generic_name'  => $med['generic_name'],
            'category_name' => $med['category_name'] ?? 'General',
            'selling_price' => (float)$med['selling_price'],
            'unit'          => $med['unit'] ?? 'Units',
            'strength'      => $med['strength'] ?? '',
            'total_stock'   => (int)$med['total_stock'],
            'batches'       => $batches
        ];
    }

    echo json_encode(['success' => true, 'medicines' => $result]);

} catch (PDOException $e) {
    error_log("AJAX search medicine error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error querying medicine catalogue.']);
}
