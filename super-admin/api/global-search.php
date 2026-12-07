<?php
// ================================================================
// FILE: super-admin/api/global-search.php
// Global search API — returns JSON
// ================================================================

require_once __DIR__ . '/../../core/guard.php';

require_role('super_admin');

header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode([
        'pharmacies'    => [],
        'plans'         => [],
        'subscriptions' => [],
        'tickets'       => [],
        'users'         => [],
    ]);
    exit;
}

$like = '%' . $q . '%';
$limit = 5;

try {
    // Pharmacies
    $pharmacies = DB::all("
        SELECT id, pharmacy_name, pharmacy_code, owner_name, email, status
        FROM pharmacies
        WHERE pharmacy_name LIKE ? 
           OR pharmacy_code LIKE ? 
           OR owner_name LIKE ? 
           OR email LIKE ?
        ORDER BY pharmacy_name ASC
        LIMIT $limit
    ", [$like, $like, $like, $like]);

    // Plans
    $plans = DB::all("
        SELECT id, plan_name, plan_code, billing_cycle, price
        FROM subscription_plans
        WHERE plan_name LIKE ? OR plan_code LIKE ?
        ORDER BY price ASC
        LIMIT $limit
    ", [$like, $like]);

    // Tickets
    $tickets = DB::all("
        SELECT t.id, t.ticket_number, t.subject, t.status, t.priority, p.pharmacy_name
        FROM support_tickets t
        LEFT JOIN pharmacies p ON p.id = t.pharmacy_id
        WHERE t.ticket_number LIKE ? OR t.subject LIKE ? OR p.pharmacy_name LIKE ?
        ORDER BY t.created_at DESC
        LIMIT $limit
    ", [$like, $like, $like]);

    // Users (pharmacy owners/admins)
    $users = DB::all("
        SELECT u.id, u.full_name, u.email, u.username, r.role_name, p.pharmacy_name
        FROM users u
        LEFT JOIN roles r ON r.id = u.role_id
        LEFT JOIN pharmacies p ON p.id = u.pharmacy_id
        WHERE u.full_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?
        ORDER BY u.full_name ASC
        LIMIT $limit
    ", [$like, $like, $like]);

    echo json_encode([
        'pharmacies'    => $pharmacies,
        'plans'         => $plans,
        'subscriptions' => [],
        'tickets'       => $tickets,
        'users'         => $users,
    ]);

} catch (Exception $e) {
    error_log("Global search error: " . $e->getMessage());
    echo json_encode([
        'pharmacies'    => [],
        'plans'         => [],
        'subscriptions' => [],
        'tickets'       => [],
        'users'         => [],
        'error'         => $e->getMessage(),
    ]);
}