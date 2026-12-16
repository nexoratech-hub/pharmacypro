<?php
// ================================================================
// FILE: admin/api/global-search.php
// Global search API for admin (pharmacy-scoped)
// ================================================================

require_once __DIR__ . '/../../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);

header('Content-Type: application/json');

if ($pharmacy_id <= 0) {
    echo json_encode(['error' => 'No pharmacy assigned']);
    exit;
}

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode([
        'products'  => [],
        'customers' => [],
        'suppliers' => [],
        'employees' => [],
        'sales'     => [],
        'branches'  => [],
    ]);
    exit;
}

$like  = '%' . $q . '%';
$limit = 5;

try {
    // Products
    $products = DB::all("
        SELECT id, name, sku, barcode, selling_price
        FROM products
        WHERE pharmacy_id = ?
          AND (name LIKE ? OR sku LIKE ? OR barcode LIKE ?)
        ORDER BY name ASC
        LIMIT $limit
    ", [$pharmacy_id, $like, $like, $like]);

    // Customers
    $customers = DB::all("
        SELECT id, full_name, phone, email
        FROM customers
        WHERE pharmacy_id = ?
          AND (full_name LIKE ? OR phone LIKE ? OR email LIKE ?)
        ORDER BY full_name ASC
        LIMIT $limit
    ", [$pharmacy_id, $like, $like, $like]);

    // Suppliers
    $suppliers = DB::all("
        SELECT id, name, phone, email
        FROM suppliers
        WHERE pharmacy_id = ?
          AND (name LIKE ? OR phone LIKE ? OR email LIKE ?)
        ORDER BY name ASC
        LIMIT $limit
    ", [$pharmacy_id, $like, $like, $like]);

    // Employees (users)
    $employees = DB::all("
        SELECT u.id, u.full_name, u.username, u.email, r.role_name
        FROM users u
        LEFT JOIN roles r ON r.id = u.role_id
        WHERE u.pharmacy_id = ?
          AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)
        ORDER BY u.full_name ASC
        LIMIT $limit
    ", [$pharmacy_id, $like, $like, $like]);

    // Sales
    $sales = DB::all("
        SELECT s.id, s.invoice_number, s.total_amount, s.created_at, c.full_name AS customer_name
        FROM sales s
        LEFT JOIN customers c ON c.id = s.customer_id
        WHERE s.pharmacy_id = ?
          AND (s.invoice_number LIKE ? OR c.full_name LIKE ?)
        ORDER BY s.created_at DESC
        LIMIT $limit
    ", [$pharmacy_id, $like, $like]);

    // Branches
    $branches = DB::all("
        SELECT id, branch_name, branch_code
        FROM branches
        WHERE pharmacy_id = ?
          AND (branch_name LIKE ? OR branch_code LIKE ?)
        ORDER BY branch_name ASC
        LIMIT $limit
    ", [$pharmacy_id, $like, $like]);

    echo json_encode([
        'products'  => $products,
        'customers' => $customers,
        'suppliers' => $suppliers,
        'employees' => $employees,
        'sales'     => $sales,
        'branches'  => $branches,
    ]);

} catch (Exception $e) {
    error_log("Admin global search error: " . $e->getMessage());
    echo json_encode([
        'products'  => [],
        'customers' => [],
        'suppliers' => [],
        'employees' => [],
        'sales'     => [],
        'branches'  => [],
        'error'     => $e->getMessage(),
    ]);
}