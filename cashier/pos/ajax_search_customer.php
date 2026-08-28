<?php
/**
 * AJAX Live Customer Search Endpoint (Cashier POS)
 * Pharmacy Management System - Phase 5
 */

$allowed_roles = ['cashier', 'pharmacist', 'admin'];
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim($_GET['q'] ?? '');

try {
    $customers = searchCustomers($query, 15);
    echo json_encode(['success' => true, 'customers' => $customers]);
} catch (Throwable $e) {
    error_log("Error in ajax_search_customer: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error searching customers.']);
}
