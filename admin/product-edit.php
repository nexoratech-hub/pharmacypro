<?php
// ================================================================
// FILE: admin/product-edit.php
// Edit Product — FORM MOJA (Basic + Pricing + Batch)
// ✅ Form MOJA kama product-add.php
// ✅ Edit batch moja kwa wakati (click batch → form inajaza)
// ✅ Batch list (juu ya form) — kama batch > 1
// ✅ Delete batch
// ✅ Money format: 1,000,000 (commas auto)
// ✅ Green theme (#05472A) + Dark mode
// ❌ Add New Batch card IMETOLEWA (add batch ipo product-add.php)
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Edit Product';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy_code = $current_user['pharmacy_code'] ?? 'PHARM';
$errors = [];

// ── Product types + icons ──────────────────────────────────
$product_types = [
    'Medicines'        => '💊 Medicines',
    'Cosmetics'        => '🧴 Cosmetics',
    'Supplements'      => '🧪 Supplements',
    'Baby Care'        => '🍼 Baby Care',
    'First Aid'        => '🩹 First Aid',
    'Sanitizers'       => '🧼 Sanitizers',
    'Medical Supplies' => '💉 Medical',
    'Personal Care'    => '🧴 Personal Care',
    'Other'            => '📦 Other',
];

$category_icons = [
    'Medicines'        => 'fa-pills',
    'Cosmetics'        => 'fa-spray-can-sparkles',
    'Supplements'      => 'fa-capsules',
    'Baby Care'        => 'fa-baby',
    'First Aid'        => 'fa-kit-medical',
    'Sanitizers'       => 'fa-pump-soap',
    'Medical Supplies' => 'fa-syringe',
    'Personal Care'    => 'fa-hand-holding-heart',
    'Other'            => 'fa-box',
];

$expiry_optional_types = ['Cosmetics', 'Personal Care', 'Sanitizers', 'Other'];
$unit_options = ['pcs','box','bottle','strip','pack','tube','jar','sachet','sachets','kg','g','ml','ltr'];

// ── Get product name or ID ─────────────────────────────────
$product_name = trim($_GET['name'] ?? '');
$product_id = (int) ($_GET['id'] ?? 0);

if ($product_name === '' && $product_id <= 0) {
    $_SESSION['flash_error'] = 'Invalid product.';
    redirect(APP_URL . '/admin/products.php');
}

// ── Fetch product(s) ───────────────────────────────────────
if ($product_name !== '') {
    $batches = DB::all("
        SELECT * FROM products
        WHERE pharmacy_id = ? AND name = ?
        ORDER BY expiry_date ASC, id ASC
    ", [$pharmacy_id, $product_name]);

    if (empty($batches)) {
        $_SESSION['flash_error'] = 'Product not found.';
        redirect(APP_URL . '/admin/products.php');
    }
    $editing_batch_id = 0;
} else {
    $p = DB::one("SELECT * FROM products WHERE id = ? AND pharmacy_id = ?", [$product_id, $pharmacy_id]);
    if (!$p) {
        $_SESSION['flash_error'] = 'Product not found.';
        redirect(APP_URL . '/admin/products.php');
    }
    $product_name = $p['name'];
    $editing_batch_id = $product_id;
    $batches = DB::all("
        SELECT * FROM products
        WHERE pharmacy_id = ? AND name = ?
        ORDER BY expiry_date ASC, id ASC
    ", [$pharmacy_id, $product_name]);
}

$product = $batches[0];

// ── Batch to edit ──────────────────────────────────────────
$edit_batch = null;
if ($editing_batch_id > 0) {
    foreach ($batches as $b) {
        if ((int)$b['id'] === $editing_batch_id) {
            $edit_batch = $b;
            break;
        }
    }
}
if (!$edit_batch) {
    $edit_batch = $batches[0];
    $editing_batch_id = (int)$edit_batch['id'];
}

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid. Please try again.';
    } else {
        $action = post('action', '');

        // UPDATE BATCH
        if ($action === 'update_batch') {
            $batch_id = (int) post('batch_id', 0);
            $name = trim(post('name', ''));
            $category = trim(post('category', 'Medicines'));
            $unit = trim(post('unit', 'pcs'));
            $unit_custom = trim(post('unit_custom', ''));
            $buying_price = (float) str_replace(',', '', post('buying_price', '0'));
            $selling_price = (float) str_replace(',', '', post('selling_price', '0'));
            $reorder_level = (int) post('reorder_level', 10);
            $supplier = trim(post('supplier', ''));
            $supplier_batch = trim(post('supplier_batch', ''));
            $quantity = (int) post('quantity', 0);
            $expiry_date = post('expiry_date', '') ?: null;
            $batch_number = trim(post('batch_number', ''));

            if ($unit === 'custom') $unit = $unit_custom;
            if ($supplier_batch !== '') $supplier = $supplier_batch;

            if ($name === '')        $errors[] = 'Product name is required.';
            if ($quantity < 0)       $errors[] = 'Quantity cannot be negative.';
            if ($selling_price < 0)  $errors[] = 'Selling price cannot be negative.';
            if ($buying_price < 0)   $errors[] = 'Buying price cannot be negative.';
            if ($unit === '')        $errors[] = 'Unit is required.';
            if (!array_key_exists($category, $product_types)) $errors[] = 'Invalid product type.';

            if (empty($errors)) {
                $is_optional = in_array($category, $expiry_optional_types);
                if (!$is_optional && $expiry_date === null) {
                    $errors[] = 'Expiry date is required for ' . $category . '.';
                }
            }

            if (empty($errors)) {
                try {
                    $b = DB::one("SELECT id FROM products WHERE id = ? AND pharmacy_id = ?", [$batch_id, $pharmacy_id]);
                    if (!$b) throw new Exception('Batch not found.');

                    DB::run("
                        UPDATE products
                        SET name = ?, category = ?, unit = ?, quantity = ?, reorder_level = ?,
                            buying_price = ?, selling_price = ?, supplier = ?, expiry_date = ?,
                            batch_number = ?, updated_at = NOW()
                        WHERE id = ? AND pharmacy_id = ?
                    ", [
                        $name, $category, $unit, $quantity, $reorder_level,
                        $buying_price, $selling_price, $supplier ?: null, $expiry_date,
                        $batch_number ?: null, $batch_id, $pharmacy_id,
                    ]);

                    // Update reorder_level kwa batches zote za product hii
                    DB::run("
                        UPDATE products
                        SET reorder_level = ?, updated_at = NOW()
                        WHERE pharmacy_id = ? AND name = ?
                    ", [$reorder_level, $pharmacy_id, $name]);

                    $_SESSION['flash_success'] = "Batch updated: {$name} (Batch: {$batch_number})";
                    redirect(APP_URL . '/admin/product-edit.php?name=' . urlencode($name));
                } catch (Exception $e) {
                    error_log("Update batch error: " . $e->getMessage());
                    $errors[] = 'Failed to update batch: ' . $e->getMessage();
                }
            }
        }

        // DELETE BATCH
        if ($action === 'delete_batch') {
            $batch_id = (int) post('batch_id', 0);
            if ($batch_id > 0) {
                try {
                    $b = DB::one("SELECT * FROM products WHERE id = ? AND pharmacy_id = ?", [$batch_id, $pharmacy_id]);
                    if ($b) {
                        $count = (int)(DB::one("SELECT COUNT(*) AS c FROM products WHERE pharmacy_id = ? AND name = ?", [$pharmacy_id, $b['name']])['c'] ?? 0);
                        if ($count <= 1) {
                            DB::run("DELETE FROM products WHERE pharmacy_id = ? AND name = ?", [$pharmacy_id, $b['name']]);
                            $_SESSION['flash_success'] = "Product '{$b['name']}' and its last batch deleted.";
                            redirect(APP_URL . '/admin/products.php');
                        } else {
                            DB::run("DELETE FROM products WHERE id = ? AND pharmacy_id = ?", [$batch_id, $pharmacy_id]);
                            $_SESSION['flash_success'] = "Batch deleted successfully.";
                        }
                    } else {
                        $_SESSION['flash_error'] = 'Batch not found.';
                    }
                } catch (Exception $e) {
                    error_log("Delete batch error: " . $e->getMessage());
                    $_SESSION['flash_error'] = 'Failed to delete batch.';
                }
            }
            redirect(APP_URL . '/admin/product-edit.php?name=' . urlencode($product_name));
        }
    }
}

// ── Re-fetch batches (after POST) ──────────────────────────
$batches = DB::all("
    SELECT * FROM products
    WHERE pharmacy_id = ? AND name = ?
    ORDER BY expiry_date ASC, id ASC
", [$pharmacy_id, $product_name]);

if (empty($batches)) {
    redirect(APP_URL . '/admin/products.php');
}

$product = $batches[0];
$edit_batch = $batches[0];
foreach ($batches as $b) {
    if ((int)$b['id'] === $editing_batch_id) {
        $edit_batch = $b;
        break;
    }
}

$category = $edit_batch['category'] ?? 'Other';
$unit = $edit_batch['unit'] ?? 'pcs';
$is_custom_unit = !in_array($unit, $unit_options);
$cat_icon = $category_icons[$category] ?? 'fa-box';
$initial = strtoupper(substr($edit_batch['name'], 0, 1));
$batch_count = count($batches);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($product_name) ?></title>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary:    #05472A;
            --primary-dk: #043D24;
            --primary-lt: #10B981;
            --green-50:   #ECFDF5;
            --green-100:  #D1FAE5;
            --green-200:  #A7F3D0;
            --green-500:  #10B981;
            --green-600:  #059669;
            --green-700:  #047857;
            --red-50:     #FEF2F2;
            --red-100:    #FEE2E2;
            --red-200:    #FECACA;
            --red-500:    #EF4444;
            --red-600:    #DC2626;
            --amber-50:   #FFFBEB;
            --amber-100:  #FEF3C7;
            --amber-500:  #F59E0B;
            --amber-600:  #D97706;
            --purple-50:  #F5F3FF;
            --purple-100: #EDE9FE;
            --purple-600: #7C3AED;
            --slate-50:   #F8FAFC;
            --slate-100:  #F1F5F9;
            --slate-200:  #E2E8F0;
            --slate-300:  #CBD5E1;
            --slate-400:  #94A3B8;
            --slate-500:  #64748B;
            --slate-600:  #475569;
            --slate-700:  #334155;
            --slate-800:  #1E293B;
            --slate-900:  #0F172A;

            --bg-body: #F8FAFC;
            --bg-card: #ffffff;
            --text-primary: #1E293B;
            --text-secondary: #64748B;
            --text-muted: #94A3B8;
            --border-color: #E2E8F0;
            --card-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        body.dark-mode {
            --bg-body: #0F172A;
            --bg-card: #1E293B;
            --text-primary: #F1F5F9;
            --text-secondary: #94A3B8;
            --text-muted: #64748B;
            --border-color: #334155;
            --card-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);

            --slate-50: #0F172A;
            --slate-100: #1E293B;
            --slate-200: #334155;
            --slate-300: #475569;
            --slate-400: #94A3B8;
            --slate-500: #CBD5E1;
            --slate-600: #E2E8F0;
            --slate-700: #F1F5F9;
            --slate-800: #F8FAFC;
            --slate-900: #ffffff;

            --green-50: rgba(16, 185, 129, 0.15);
            --green-100: rgba(16, 185, 129, 0.2);
            --green-200: rgba(16, 185, 129, 0.3);
            --red-50: rgba(239, 68, 68, 0.15);
            --red-100: rgba(239, 68, 68, 0.2);
            --red-200: rgba(239, 68, 68, 0.3);
            --amber-50: rgba(245, 158, 11, 0.15);
            --amber-100: rgba(245, 158, 11, 0.2);
            --purple-50: rgba(124, 58, 237, 0.15);
            --purple-100: rgba(124, 58, 237, 0.2);
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        html, body { width:100%; overflow-x:hidden; }

        body {
            font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;
            background:var(--bg-body);
            background-image:
                radial-gradient(at 0% 0%, rgba(5,71,42,0.08) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16,185,129,0.06) 0px, transparent 50%);
            background-attachment:fixed;
            color:var(--text-primary);
            min-height:100vh;
            -webkit-font-smoothing:antialiased;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .sa-main {
            margin-left:270px; padding-top:70px; min-height:100vh;
            width:calc(100% - 270px); max-width:calc(100% - 270px);
            transition:margin-left 0.3s cubic-bezier(0.16,1,0.3,1),
                        width 0.3s cubic-bezier(0.16,1,0.3,1);
            position:relative; z-index:1; overflow-x:hidden;
        }
        body.sidebar-collapsed .sa-main {
            margin-left:80px; width:calc(100% - 80px); max-width:calc(100% - 80px);
        }
        @media (max-width:991.98px) {
            .sa-main { margin-left:0; width:100%; max-width:100%; }
        }
        .sa-content { padding:1.75rem; max-width:1200px; margin:0 auto; width:100%; }

        .sa-page-header {
            display:flex; align-items:center; justify-content:space-between;
            gap:1rem; flex-wrap:wrap; margin-bottom:1.5rem;
        }
        .sa-page-header h1 {
            font-size:1.5rem; font-weight:800; color:var(--text-primary);
            letter-spacing:-0.03em; display:flex; align-items:center;
            gap:0.6rem; margin-bottom:0.3rem;
        }
        .sa-page-header h1 i { color:var(--primary); }
        body.dark-mode .sa-page-header h1 i { color:var(--primary-lt); }
        .sa-page-header p { color:var(--text-secondary); font-size:0.875rem; margin:0; }

        .sa-btn {
            display:inline-flex; align-items:center; gap:0.5rem;
            padding:0.7rem 1.15rem; border-radius:11px; font-size:0.88rem;
            font-weight:600; cursor:pointer; border:none; text-decoration:none;
            transition:all 0.2s ease; font-family:inherit;
        }
        .sa-btn-primary {
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
            box-shadow:0 4px 14px -2px rgba(5,71,42,0.55);
        }
        .sa-btn-primary:hover {
            background:linear-gradient(135deg, #043D24 0%, #032E1B 100%);
            transform:translateY(-2px);
            color:#fff;
            box-shadow:0 6px 18px -2px rgba(5,71,42,0.65);
        }
        .sa-btn-ghost {
            background:var(--bg-card); color:var(--text-primary);
            border:1px solid var(--border-color);
        }
        .sa-btn-ghost:hover {
            border-color:var(--green-300); background:var(--green-50);
            color:var(--green-700);
        }
        .sa-btn-danger { background:#EF4444; color:#fff; }
        .sa-btn-danger:hover { background:#DC2626; color:#fff; }

        .sa-alert {
            padding:0.9rem 1.1rem; border-radius:14px; margin-bottom:1.25rem;
            font-size:0.9rem; font-weight:500; display:flex; align-items:center;
            gap:0.7rem; line-height:1.5;
        }
        .sa-alert.success { background:var(--green-50); color:var(--green-700); border-left:4px solid var(--green-500); }
        .sa-alert.error   { background:var(--red-50);   color:var(--red-600);   border-left:4px solid var(--red-500); }
        body.dark-mode .sa-alert.success { color:#6EE7B7; }
        body.dark-mode .sa-alert.error   { color:#FCA5A5; }
        .sa-alert ul { margin:0; padding-left:1.2rem; }
        .sa-alert i { flex-shrink:0; }

        /* CARD */
        .sa-card {
            background:var(--bg-card);
            border-radius:16px;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            overflow:hidden;
            margin-bottom:1.25rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }
        .sa-card-header {
            padding:1rem 1.25rem;
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            flex-wrap:wrap;
        }
        .sa-card-header.batches {
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
        }
        .sa-card-title {
            display:flex;
            align-items:center;
            gap:0.6rem;
            font-size:0.92rem;
            font-weight:700;
            color:#fff;
        }
        .sa-card-title i {
            width:30px; height:30px;
            border-radius:8px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.8rem;
        }
        .sa-card-body { padding:1.25rem; }

        .sa-count-badge {
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            padding:0.25rem 0.65rem;
            border-radius:20px;
            font-size:0.7rem;
            font-weight:700;
            color:#fff;
        }

        /* FORM */
        .form-grid {
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:1rem;
        }
        .form-field { display:flex; flex-direction:column; gap:0.35rem; }
        .form-field.full { grid-column:1 / -1; }
        .form-field label {
            font-size:0.78rem;
            font-weight:700;
            color:var(--text-primary);
            display:flex;
            align-items:center;
            gap:0.35rem;
        }
        .form-field label i {
            color:var(--primary);
            font-size:0.7rem;
        }
        body.dark-mode .form-field label i { color:var(--primary-lt); }
        .form-field label .required { color:var(--red-500); }
        .form-field label .optional {
            font-size:0.65rem;
            color:var(--text-secondary);
            font-weight:500;
            background:var(--slate-100);
            padding:0.1rem 0.45rem;
            border-radius:5px;
            margin-left:auto;
        }

        .form-input, .form-select {
            width:100%;
            height:44px;
            padding:0 14px;
            border-radius:11px;
            border:1.5px solid var(--border-color);
            background:var(--slate-50);
            color:var(--text-primary);
            font-size:0.86rem;
            font-family:inherit;
            outline:none;
            transition:all 0.2s ease;
        }
        .form-input::placeholder { color:var(--text-muted); }
        .form-input:focus, .form-select:focus {
            border-color:var(--primary);
            background:var(--bg-card);
            box-shadow:0 0 0 4px rgba(5,71,42,0.1);
        }
        .form-input[readonly] {
            background:var(--slate-100);
            color:var(--text-secondary);
            cursor:not-allowed;
        }
        .form-input.money-input {
            font-family:'JetBrains Mono', monospace;
            font-weight:600;
            text-align:right;
        }
        .form-help {
            font-size:0.72rem;
            color:var(--text-secondary);
            margin-top:2px;
            display:flex;
            align-items:center;
            gap:0.3rem;
        }
        .form-help i { font-size:0.65rem; }

        .unit-manual-wrap { display:none; margin-top:0.4rem; }
        .unit-manual-wrap.show { display:block; }

        /* Batch list */
        .batch-list {
            display:flex;
            flex-direction:column;
            gap:0.5rem;
        }
        .batch-list-item {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            padding:0.75rem 1rem;
            background:var(--slate-50);
            border:1.5px solid var(--border-color);
            border-radius:11px;
            transition:all 0.2s ease;
            text-decoration:none;
            color:inherit;
            cursor:pointer;
        }
        body.dark-mode .batch-list-item { background:#0F172A; }
        .batch-list-item:hover {
            border-color:var(--green-500);
            background:var(--green-50);
            transform:translateX(3px);
        }
        body.dark-mode .batch-list-item:hover {
            background:rgba(16,185,129,0.1);
        }
        .batch-list-item.active {
            border-color:var(--green-500);
            background:var(--green-50);
            box-shadow:0 0 0 2px rgba(16,185,129,0.2);
        }
        body.dark-mode .batch-list-item.active {
            background:rgba(16,185,129,0.15);
        }
        .batch-list-left {
            display:flex;
            align-items:center;
            gap:0.75rem;
            min-width:0;
        }
        .batch-list-icon {
            width:34px; height:34px;
            border-radius:9px;
            background:var(--green-50);
            color:var(--primary);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.85rem;
            flex-shrink:0;
        }
        body.dark-mode .batch-list-icon { color:#6EE7B7; }
        .batch-list-item.active .batch-list-icon {
            background:var(--primary);
            color:#fff;
        }
        .batch-list-info { min-width:0; flex:1; }
        .batch-list-title {
            font-size:0.85rem;
            font-weight:700;
            color:var(--text-primary);
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .batch-list-meta {
            font-size:0.7rem;
            color:var(--text-secondary);
            display:flex;
            align-items:center;
            gap:0.35rem;
            flex-wrap:wrap;
            margin-top:2px;
        }
        .batch-list-right {
            display:flex;
            align-items:center;
            gap:0.5rem;
            flex-shrink:0;
        }
        .batch-list-qty {
            font-size:0.78rem;
            font-weight:800;
            padding:0.2rem 0.55rem;
            border-radius:12px;
            background:var(--green-100);
            color:var(--green-700);
            font-variant-numeric:tabular-nums;
            white-space:nowrap;
        }
        .batch-list-qty.out { background:var(--red-100); color:var(--red-600); }
        .batch-list-qty.low { background:var(--amber-100); color:var(--amber-700); }
        body.dark-mode .batch-list-qty { background:rgba(16,185,129,0.2); color:#6EE7B7; }
        body.dark-mode .batch-list-qty.out { background:rgba(239,68,68,0.2); color:#FCA5A5; }
        body.dark-mode .batch-list-qty.low { background:rgba(245,158,11,0.2); color:#FBBF24; }

        /* Form actions */
        .form-actions {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            flex-wrap:wrap;
            padding:1rem 1.25rem;
            background:var(--slate-50);
            border-top:1px solid var(--border-color);
            border-radius:0 0 16px 16px;
        }
        body.dark-mode .form-actions { background:#0F172A; }
        .form-actions-left {
            display:flex;
            gap:0.5rem;
            flex-wrap:wrap;
        }
        .form-actions-right {
            display:flex;
            gap:0.5rem;
            flex-wrap:wrap;
        }

        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.3rem; }
            .form-grid { grid-template-columns:1fr; }
            .form-actions { flex-direction:column-reverse; align-items:stretch; }
            .form-actions-left, .form-actions-right { width:100%; }
            .form-actions .sa-btn { width:100%; justify-content:center; }
            .batch-list-item { flex-wrap:wrap; }
            .batch-list-right { width:100%; justify-content:space-between; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <!-- PAGE HEADER -->
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-pen-to-square"></i> Edit Product</h1>
                    <p>Update product details — basic info, pricing, batches.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/products.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Products
                </a>
            </div>

            <!-- Flash -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="sa-alert success">
                    <i class="fas fa-circle-check"></i>
                    <span><?= e($_SESSION['flash_success']) ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <div>
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- BATCHES LIST (batches to edit) -->
            <?php if ($batch_count > 1): ?>
                <div class="sa-card">
                    <div class="sa-card-header batches">
                        <div class="sa-card-title">
                            <i class="fas fa-layer-group"></i>
                            Select Batch to Edit
                        </div>
                        <span class="sa-count-badge"><?= $batch_count ?> batch<?= $batch_count > 1 ? 'es' : '' ?></span>
                    </div>
                    <div class="sa-card-body">
                        <div class="batch-list">
                            <?php foreach ($batches as $b):
                                $b_qty = (int)$b['quantity'];
                                $b_reorder = (int)$b['reorder_level'];
                                if ($b_qty === 0) { $q_class = 'out'; }
                                elseif ($b_qty <= $b_reorder) { $q_class = 'low'; }
                                else { $q_class = ''; }

                                $b_is_active = ((int)$b['id'] === $editing_batch_id);
                                $b_icon = $category_icons[$b['category'] ?? 'Other'] ?? 'fa-box';

                                $b_expiry_text = 'No expiry';
                                if (!empty($b['expiry_date'])) {
                                    $b_expiry_text = date('d M Y', strtotime($b['expiry_date']));
                                }
                            ?>
                                <a href="<?= APP_URL ?>/admin/product-edit.php?id=<?= (int)$b['id'] ?>"
                                   class="batch-list-item <?= $b_is_active ? 'active' : '' ?>">
                                    <div class="batch-list-left">
                                        <div class="batch-list-icon">
                                            <i class="fas <?= $b_icon ?>"></i>
                                        </div>
                                        <div class="batch-list-info">
                                            <div class="batch-list-title">
                                                <?= e($b['batch_number'] ?: 'No batch number') ?>
                                                <?php if ($b_is_active): ?>
                                                    <span style="font-size:0.6rem;font-weight:800;color:var(--green-700);margin-left:4px;">● EDITING</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="batch-list-meta">
                                                <span><i class="fas fa-calendar-xmark"></i> <?= e($b_expiry_text) ?></span>
                                                <?php if (!empty($b['supplier'])): ?>
                                                    <span><i class="fas fa-truck"></i> <?= e($b['supplier']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="batch-list-right">
                                        <span class="batch-list-qty <?= $q_class ?>">
                                            <?= number_format($b_qty) ?> <?= e($b['unit'] ?? 'pcs') ?>
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- FORM MOJA (basic + pricing + batch) -->
            <form method="post" id="editForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_batch">
                <input type="hidden" name="batch_id" value="<?= (int)$edit_batch['id'] ?>">

                <div class="sa-card">
                    <div class="sa-card-header">
                        <div class="sa-card-title">
                            <i class="fas fa-tag"></i>
                            Product & Batch Details
                            <?php if ($batch_count > 1): ?>
                                <span style="font-size:0.65rem;font-weight:600;background:rgba(255,255,255,0.2);padding:0.15rem 0.5rem;border-radius:8px;margin-left:0.5rem;">
                                    Editing batch #<?= array_search($edit_batch['id'], array_column($batches, 'id')) + 1 ?> of <?= $batch_count ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="sa-card-body">
                        <div class="form-grid">

                            <!-- Product Name -->
                            <div class="form-field full">
                                <label><i class="fas fa-tag"></i> Product Name <span class="required">*</span></label>
                                <input type="text" name="name" id="name" class="form-input"
                                       value="<?= e($edit_batch['name']) ?>"
                                       autocomplete="off" required>
                            </div>

                            <!-- Category -->
                            <div class="form-field">
                                <label><i class="fas fa-layer-group"></i> Product Type <span class="required">*</span></label>
                                <select name="category" id="category" class="form-select" required onchange="handleCategoryChange()">
                                    <?php foreach ($product_types as $key => $label): ?>
                                        <option value="<?= e($key) ?>" <?= $category === $key ? 'selected' : '' ?>>
                                            <?= e($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Unit -->
                            <div class="form-field">
                                <label><i class="fas fa-ruler"></i> Unit <span class="required">*</span></label>
                                <select name="unit" id="unit" class="form-select" required onchange="handleUnitChange()">
                                    <?php foreach ($unit_options as $u): ?>
                                        <option value="<?= e($u) ?>" <?= (!$is_custom_unit && $unit === $u) ? 'selected' : '' ?>>
                                            <?= e(ucfirst($u)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <option value="custom" <?= $is_custom_unit ? 'selected' : '' ?>>✏️ Custom</option>
                                </select>
                                <div class="unit-manual-wrap <?= $is_custom_unit ? 'show' : '' ?>" id="unitManualWrap">
                                    <input type="text" name="unit_custom" id="unit_custom" class="form-input"
                                           placeholder="Type custom unit"
                                           value="<?= $is_custom_unit ? e($unit) : '' ?>">
                                </div>
                            </div>

                            <!-- Buying -->
                            <div class="form-field">
                                <label><i class="fas fa-money-bill"></i> Buying Price (TSh) <span class="required">*</span></label>
                                <input type="text" name="buying_price" id="buying_price" class="form-input money-input"
                                       inputmode="numeric" required
                                       value="<?= number_format((float)$edit_batch['buying_price']) ?>"
                                       autocomplete="off">
                            </div>

                            <!-- Selling -->
                            <div class="form-field">
                                <label><i class="fas fa-money-bill-wave"></i> Selling Price (TSh) <span class="required">*</span></label>
                                <input type="text" name="selling_price" id="selling_price" class="form-input money-input"
                                       inputmode="numeric" required
                                       value="<?= number_format((float)$edit_batch['selling_price']) ?>"
                                       autocomplete="off">
                            </div>

                            <!-- Reorder Level -->
                            <div class="form-field">
                                <label><i class="fas fa-bell"></i> Reorder Level <span class="required">*</span></label>
                                <input type="number" name="reorder_level" id="reorder_level" class="form-input"
                                       min="0" required value="<?= (int)$edit_batch['reorder_level'] ?>">
                                <span class="form-help">
                                    <i class="fas fa-info-circle"></i>
                                    Reorder level moja kwa batches zote.
                                </span>
                            </div>

                            <!-- Supplier -->
                            <div class="form-field">
                                <label><i class="fas fa-truck"></i> Supplier (default)</label>
                                <input type="text" name="supplier" id="supplier" class="form-input"
                                       placeholder="e.g., GSK Tanzania"
                                       value="<?= e($edit_batch['supplier'] ?? '') ?>">
                            </div>

                            <!-- Quantity -->
                            <div class="form-field">
                                <label><i class="fas fa-boxes-stacked"></i> Quantity <span class="required">*</span></label>
                                <input type="number" name="quantity" id="quantity" class="form-input"
                                       min="0" required value="<?= (int)$edit_batch['quantity'] ?>">
                            </div>

                            <!-- Expiry -->
                            <div class="form-field">
                                <label><i class="fas fa-calendar-xmark"></i> Expiry Date
                                    <span class="required" id="expiryRequired" style="<?= in_array($category, $expiry_optional_types) ? 'display:none;' : '' ?>">*</span>
                                    <span class="optional" id="expiryOptional" style="<?= in_array($category, $expiry_optional_types) ? '' : 'display:none;' ?>">Optional</span>
                                </label>
                                <input type="date" name="expiry_date" id="expiry_date" class="form-input"
                                       value="<?= e($edit_batch['expiry_date'] ?? '') ?>"
                                       <?= in_array($category, $expiry_optional_types) ? '' : 'required' ?>>
                            </div>

                            <!-- Supplier (batch) -->
                            <div class="form-field">
                                <label><i class="fas fa-truck"></i> Supplier (batch)</label>
                                <input type="text" name="supplier_batch" id="supplier_batch" class="form-input"
                                       placeholder="Optional"
                                       value="<?= e($edit_batch['supplier'] ?? '') ?>">
                            </div>

                            <!-- Batch Number -->
                            <div class="form-field">
                                <label>
                                    <i class="fas fa-hashtag"></i> Batch Number
                                    <span style="font-size:0.65rem;color:var(--green-600);font-weight:600;background:var(--green-50);padding:0.15rem 0.5rem;border-radius:6px;margin-left:auto;">
                                        <i class="fas fa-lock"></i> LOCKED
                                    </span>
                                </label>
                                <input type="text" name="batch_number" id="batch_number" class="form-input"
                                       readonly value="<?= e($edit_batch['batch_number'] ?? '') ?>">
                                <span class="form-help">
                                    <i class="fas fa-info-circle"></i>
                                    Batch number haibadiliki kwa bidhaa iliyopo.
                                </span>
                            </div>

                        </div>

                        <div class="form-actions" style="background:transparent;padding:0.75rem 0 0;margin-top:0.75rem;border-top:1px dashed var(--border-color);border-radius:0;">
                            <div class="form-actions-left">
                                <a href="<?= APP_URL ?>/admin/products.php" class="sa-btn sa-btn-ghost">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                            <div class="form-actions-right">
                                <button type="submit" class="sa-btn sa-btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const CATEGORY_ICONS = <?= json_encode($category_icons) ?>;
        const EXPIRY_OPTIONAL_TYPES = <?= json_encode($expiry_optional_types) ?>;

        // ============================================================
        // MONEY FORMAT — 1,000,000 (commas auto)
        // ============================================================
        function formatMoneyInput(el) {
            let value = el.value.replace(/[^\d.]/g, '');
            const parts = value.split('.');
            if (parts.length > 2) value = parts[0] + '.' + parts.slice(1).join('');
            const intPart = parts[0] || '0';
            const decPart = parts.length > 1 ? '.' + parts[1] : '';
            el.value = Number(intPart).toLocaleString('en-US') + decPart;
        }

        function cleanMoneyValue(el) {
            el.value = el.value.replace(/,/g, '');
        }

        ['buying_price', 'selling_price'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', () => formatMoneyInput(el));
                el.addEventListener('blur', () => cleanMoneyValue(el));
                el.addEventListener('focus', () => {
                    const v = el.value.replace(/,/g, '');
                    el.value = v;
                });
            }
        });

        // ============================================================
        // CATEGORY / UNIT
        // ============================================================
        function handleCategoryChange() {
            const cat = document.getElementById('category').value;
            const isOptional = EXPIRY_OPTIONAL_TYPES.includes(cat);
            const expiryInput = document.getElementById('expiry_date');
            const requiredMark = document.getElementById('expiryRequired');
            const optionalMark = document.getElementById('expiryOptional');

            if (isOptional) {
                expiryInput.removeAttribute('required');
                requiredMark.style.display = 'none';
                optionalMark.style.display = 'inline-block';
            } else {
                expiryInput.setAttribute('required', 'required');
                requiredMark.style.display = 'inline';
                optionalMark.style.display = 'none';
            }
        }

        function handleUnitChange() {
            const val = document.getElementById('unit').value;
            const wrap = document.getElementById('unitManualWrap');
            const manual = document.getElementById('unit_custom');
            if (val === 'custom') {
                wrap.classList.add('show');
                manual.setAttribute('required', 'required');
                manual.focus();
            } else {
                wrap.classList.remove('show');
                manual.removeAttribute('required');
                manual.value = '';
            }
        }

        // ============================================================
        // INIT
        // ============================================================
        document.addEventListener('DOMContentLoaded', function() {
            handleCategoryChange();
        });
    </script>

</body>
</html>