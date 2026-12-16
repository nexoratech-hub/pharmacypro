<?php
// ================================================================
// FILE: super-admin/pharmacy-delete.php
// Delete pharmacy — CASCADE inafuta kila kitu
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');

// Validate
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash_error'] = 'Invalid request method.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

if (!csrf_verify()) {
    $_SESSION['flash_error'] = 'Security token invalid.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

$id = (int) post('id', 0);

if ($id <= 0) {
    $_SESSION['flash_error'] = 'Invalid pharmacy ID.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

// Check exists
$pharmacy = DB::one("SELECT id, pharmacy_code, pharmacy_name FROM pharmacies WHERE id = ?", [$id]);

if (!$pharmacy) {
    $_SESSION['flash_error'] = 'Pharmacy not found.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

// Delete (CASCADE inafuta branches, users, modules, n.k.)
try {
    DB::run("DELETE FROM pharmacies WHERE id = ?", [$id]);
    $_SESSION['flash_success'] = "Pharmacy '{$pharmacy['pharmacy_name']}' ({$pharmacy['pharmacy_code']}) deleted successfully.";
} catch (Exception $e) {
    error_log("Delete pharmacy error: " . $e->getMessage());
    $_SESSION['flash_error'] = 'Failed to delete pharmacy. It may have related records.';
}

redirect(APP_URL . '/super-admin/pharmacies.php');