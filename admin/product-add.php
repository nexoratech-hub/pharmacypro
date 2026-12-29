<?php
// ================================================================
// FILE: admin/product-add.php
// Add Product — FORM MOJA + AUTO-FILL + MULTI-BATCH
// ✅ Summary CHINI ya cart (badala ya sticky right)
// ✅ Cart header GREEN
// ✅ Ondoa "Type Para..." maneno
// ✅ Money format: 1,000,000 (commas auto)
// ✅ Autocomplete → fields ZOTE zinajijazi
// ✅ Form MOJA (basic + pricing + batch)
// ✅ Green theme (#05472A) + Dark mode
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Add Product';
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

// ── Session-based cart ─────────────────────────────────────
if (!isset($_SESSION['product_add_cart'])) {
    $_SESSION['product_add_cart'] = [];
}
$cart = &$_SESSION['product_add_cart'];

// ── Helper: Generate unique batch number ──────────────────
function generate_batch_number(int $pharmacy_id, string $pharmacy_code): string {
    $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $pharmacy_code));
    if ($prefix === '') $prefix = 'PHARM';
    $date = date('Ymd');

    $row = DB::one(
        "SELECT COUNT(*) AS c FROM products
         WHERE pharmacy_id = ? AND batch_number LIKE ?",
        [$pharmacy_id, $prefix . '-' . $date . '-%']
    );
    $next = ((int)($row['c'] ?? 0)) + 1;

    do {
        $batch = $prefix . '-' . $date . '-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
        $exists = DB::one(
            "SELECT id FROM products WHERE pharmacy_id = ? AND batch_number = ?",
            [$pharmacy_id, $batch]
        );
        if ($exists) { $next++; $batch = null; }
    } while ($batch === null);

    return $batch;
}

// ── Fetch existing products ─────────────────────────────────
$existing_products = DB::all("
    SELECT id, name, category, unit, buying_price, selling_price,
           reorder_level, quantity, supplier, batch_number, expiry_date
    FROM products
    WHERE pharmacy_id = ?
    ORDER BY name ASC
    LIMIT 500
", [$pharmacy_id]);

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid. Please try again.';
    } else {
        $action = post('action', '');

        // ADD BATCH TO CART
        if ($action === 'add_batch') {
            $existing_id = (int) post('existing_product_id', 0);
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
            if ($quantity <= 0)      $errors[] = 'Quantity must be > 0.';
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
                if ($batch_number === '') {
                    $batch_number = generate_batch_number($pharmacy_id, $pharmacy_code);
                }

                $cart[] = [
                    'existing_id' => $existing_id,
                    'name' => $name,
                    'category' => $category,
                    'unit' => $unit,
                    'buying_price' => $buying_price,
                    'selling_price' => $selling_price,
                    'reorder_level' => $reorder_level,
                    'supplier' => $supplier,
                    'quantity' => $quantity,
                    'expiry_date' => $expiry_date,
                    'batch_number' => $batch_number,
                ];

                $_SESSION['flash_success'] = "Batch added: {$name} x {$quantity} (Batch: {$batch_number})";
                redirect(APP_URL . '/admin/product-add.php');
            }
        }

        // REMOVE BATCH
        if ($action === 'remove_batch') {
            $idx = (int) post('idx', -1);
            if ($idx >= 0 && isset($cart[$idx])) {
                $removed = $cart[$idx];
                unset($cart[$idx]);
                $cart = array_values($cart);
                $_SESSION['flash_success'] = "Batch removed: {$removed['name']}";
            }
            redirect(APP_URL . '/admin/product-add.php');
        }

        // COMPLETE
        if ($action === 'complete') {
            if (empty($cart)) {
                $errors[] = 'No batches to save. Add at least one batch first.';
            }

            if (empty($errors)) {
                try {
                    DB::conn()->beginTransaction();

                    $total_qty = 0;
                    $reorder_updates = 0;
                    $batches_created = 0;

                    foreach ($cart as $b) {
                        $qty = (int)$b['quantity'];
                        $name = $b['name'];
                        $category = $b['category'];
                        $unit = $b['unit'];
                        $buying = (float)$b['buying_price'];
                        $selling = (float)$b['selling_price'];
                        $reorder = (int)$b['reorder_level'];
                        $supplier = $b['supplier'] ?: null;
                        $expiry = $b['expiry_date'] ?: null;
                        $batch_number = $b['batch_number'];

                        if ($b['existing_id'] > 0) {
                            $existing = DB::one(
                                "SELECT name, reorder_level FROM products WHERE id = ? AND pharmacy_id = ?",
                                [$b['existing_id'], $pharmacy_id]
                            );
                            if ($existing && (int)$existing['reorder_level'] !== $reorder) {
                                DB::run("
                                    UPDATE products
                                    SET reorder_level = ?, updated_at = NOW()
                                    WHERE pharmacy_id = ? AND name = ?
                                ", [$reorder, $pharmacy_id, $existing['name']]);
                                $reorder_updates++;
                            }
                        }

                        DB::run("
                            INSERT INTO products
                            (pharmacy_id, name, category, unit, quantity, reorder_level,
                             buying_price, selling_price, supplier, expiry_date, batch_number,
                             created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                        ", [
                            $pharmacy_id, $name, $category, $unit, $qty, $reorder,
                            $buying, $selling, $supplier, $expiry, $batch_number,
                        ]);

                        $total_qty += $qty;
                        $batches_created++;
                    }

                    DB::conn()->commit();
                    $cart = [];

                    $_SESSION['flash_success'] = "Product added! {$batches_created} batch" . ($batches_created > 1 ? 'es' : '') . " created (Total qty: {$total_qty})." .
                        ($reorder_updates > 0 ? " Reorder level updated for {$reorder_updates} product(s)." : "");
                    redirect(APP_URL . '/admin/products.php');

                } catch (Exception $e) {
                    if (DB::conn()->inTransaction()) DB::conn()->rollBack();
                    error_log("Add product error: " . $e->getMessage());
                    $errors[] = 'Failed to save product: ' . $e->getMessage();
                }
            }
        }
    }
}

// ── Cart totals ────────────────────────────────────────────
$cart_total_qty = 0;
$cart_total_buying = 0;
$cart_total_selling = 0;
$cart_batches = count($cart);
foreach ($cart as $b) {
    $cart_total_qty += (int)$b['quantity'];
    $cart_total_buying += ((int)$b['quantity'] * (float)$b['buying_price']);
    $cart_total_selling += ((int)$b['quantity'] * (float)$b['selling_price']);
}
$cart_margin = $cart_total_buying > 0 ? (($cart_total_selling - $cart_total_buying) / $cart_total_buying * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($pharmacy_name) ?></title>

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
            font-size:1.55rem; font-weight:800; color:var(--text-primary);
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
        .sa-btn-success {
            background:linear-gradient(135deg, #10B981 0%, #059669 100%);
            color:#fff;
            box-shadow:0 4px 14px -2px rgba(16,185,129,0.55);
        }
        .sa-btn-success:hover {
            background:linear-gradient(135deg, #059669 0%, #047857 100%);
            transform:translateY(-2px);
            color:#fff;
        }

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
        .form-input.auto-filled {
            background:var(--green-50) !important;
            border-color:var(--green-500) !important;
            color:var(--green-700) !important;
            font-weight:700;
        }
        body.dark-mode .form-input.auto-filled {
            background:rgba(16,185,129,0.15) !important;
            color:#6EE7B7 !important;
            border-color:var(--green-500) !important;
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

        /* Autocomplete */
        .autocomplete-wrap { position:relative; }
        .autocomplete-input {
            width:100%;
            height:44px;
            padding:0 40px 0 40px;
            border-radius:11px;
            border:1.5px solid var(--border-color);
            background:var(--slate-50);
            color:var(--text-primary);
            font-size:0.86rem;
            font-family:inherit;
            outline:none;
            transition:all 0.2s ease;
        }
        .autocomplete-input:focus {
            border-color:var(--primary);
            background:var(--bg-card);
            box-shadow:0 0 0 4px rgba(5,71,42,0.1);
        }
        .autocomplete-icon {
            position:absolute;
            left:14px;
            top:50%;
            transform:translateY(-50%);
            color:var(--primary);
            font-size:0.85rem;
            pointer-events:none;
        }
        .autocomplete-clear {
            position:absolute;
            right:8px;
            top:50%;
            transform:translateY(-50%);
            width:28px; height:28px;
            border-radius:7px;
            border:none;
            background:var(--slate-200);
            color:var(--text-secondary);
            cursor:pointer;
            display:none;
            align-items:center;
            justify-content:center;
            font-size:0.7rem;
        }
        .autocomplete-clear.show { display:flex; }
        .autocomplete-clear:hover { background:var(--red-200); color:var(--red-600); }

        .autocomplete-dropdown {
            position:absolute;
            top:calc(100% + 6px);
            left:0;
            right:0;
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:12px;
            box-shadow:0 12px 32px -8px rgba(0,0,0,0.2);
            max-height:320px;
            overflow-y:auto;
            z-index:100;
            display:none;
        }
        .autocomplete-dropdown.show { display:block; }
        .autocomplete-item {
            display:flex;
            align-items:center;
            gap:0.75rem;
            padding:0.75rem 1rem;
            cursor:pointer;
            transition:all 0.15s ease;
            border-bottom:1px solid var(--border-color);
        }
        .autocomplete-item:last-child { border-bottom:none; }
        .autocomplete-item:hover,
        .autocomplete-item.active {
            background:var(--green-50);
        }
        body.dark-mode .autocomplete-item:hover,
        body.dark-mode .autocomplete-item.active {
            background:rgba(16,185,129,0.15);
        }
        .autocomplete-item-icon {
            width:36px; height:36px;
            border-radius:9px;
            background:var(--green-50);
            color:var(--primary);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.85rem;
            flex-shrink:0;
        }
        body.dark-mode .autocomplete-item-icon { color:#6EE7B7; }
        .autocomplete-item-info { flex:1; min-width:0; }
        .autocomplete-item-name {
            font-size:0.85rem;
            font-weight:700;
            color:var(--text-primary);
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .autocomplete-item-meta {
            font-size:0.7rem;
            color:var(--text-secondary);
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .autocomplete-item-meta mark {
            background:#FEF08A;
            color:#713F12;
            padding:0 2px;
            border-radius:3px;
            font-weight:700;
        }
        body.dark-mode .autocomplete-item-meta mark {
            background:#FACC15;
            color:#1E293B;
        }
        .autocomplete-empty {
            padding:1.5rem 1rem;
            text-align:center;
            color:var(--text-secondary);
            font-size:0.82rem;
        }

        /* Auto-fill banner */
        .autofill-banner {
            display:none;
            padding:0.65rem 0.85rem;
            background:var(--green-50);
            border:1px solid var(--green-200);
            border-radius:9px;
            margin-top:0.5rem;
            font-size:0.75rem;
            color:var(--green-700);
            align-items:center;
            gap:0.5rem;
            font-weight:600;
        }
        .autofill-banner.show { display:flex; }
        body.dark-mode .autofill-banner {
            background:rgba(16,185,129,0.1);
            color:#6EE7B7;
            border-color:rgba(16,185,129,0.3);
        }
        .autofill-banner i { font-size:0.8rem; }

        /* Cart list */
        .cart-list {
            display:flex;
            flex-direction:column;
            gap:0.75rem;
        }
        .cart-item {
            padding:0.85rem;
            background:var(--slate-50);
            border:1.5px solid var(--border-color);
            border-radius:11px;
            transition:all 0.2s ease;
        }
        body.dark-mode .cart-item { background:#0F172A; }
        .cart-item:hover { border-color:var(--green-300); }
        .cart-item-header {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.5rem;
            margin-bottom:0.5rem;
        }
        .cart-item-title {
            display:flex;
            align-items:center;
            gap:0.5rem;
            font-size:0.85rem;
            font-weight:800;
            color:var(--text-primary);
        }
        .cart-item-title i {
            color:var(--primary);
            font-size:0.8rem;
        }
        body.dark-mode .cart-item-title i { color:var(--primary-lt); }
        .cart-item-meta {
            font-size:0.7rem;
            color:var(--text-secondary);
            display:flex;
            align-items:center;
            gap:0.4rem;
            flex-wrap:wrap;
        }
        .cart-item-remove {
            width:28px; height:28px;
            border-radius:7px;
            border:none;
            background:var(--red-50);
            color:var(--red-600);
            cursor:pointer;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.7rem;
            transition:all 0.2s ease;
        }
        .cart-item-remove:hover {
            background:var(--red-500);
            color:#fff;
            transform:scale(1.05);
        }
        .cart-item-prices {
            display:grid;
            grid-template-columns:repeat(3, 1fr);
            gap:0.5rem;
            margin-top:0.5rem;
        }
        .cart-price-box {
            padding:0.4rem 0.6rem;
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:8px;
            font-size:0.7rem;
        }
        .cart-price-label {
            font-size:0.6rem;
            font-weight:700;
            text-transform:uppercase;
            color:var(--text-secondary);
            margin-bottom:2px;
        }
        .cart-price-value {
            font-size:0.82rem;
            font-weight:800;
            color:var(--text-primary);
            font-variant-numeric:tabular-nums;
        }
        .cart-price-value.buying { color:var(--red-600); }
        .cart-price-value.selling { color:var(--green-700); }
        body.dark-mode .cart-price-value.selling { color:#6EE7B7; }

        /* Summary (CHINI ya cart) */
        .summary-card {
            background:var(--bg-card);
            border-radius:16px;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            overflow:hidden;
            margin-bottom:1.25rem;
        }
        .summary-header {
            padding:0.85rem 1.15rem;
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
            display:flex;
            align-items:center;
            gap:0.6rem;
            font-size:0.85rem;
            font-weight:700;
        }
        .summary-body { padding:1rem; }

        .value-cards-row {
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:0.75rem;
            margin-bottom:0.75rem;
        }
        @media (max-width:575.98px) {
            .value-cards-row { grid-template-columns:1fr; }
        }

        .value-card {
            border-radius:14px;
            padding:1rem;
            color:#fff;
            position:relative;
            overflow:hidden;
        }
        .value-card::before {
            content:'';
            position:absolute;
            top:-50%; right:-20%;
            width:180px; height:180px;
            border-radius:50%;
            background:radial-gradient(circle, rgba(16,185,129,0.3), transparent 70%);
        }
        .value-card-label {
            font-size:0.68rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.05em;
            opacity:0.85;
            margin-bottom:0.25rem;
            display:flex;
            align-items:center;
            gap:0.35rem;
            position:relative;
            z-index:1;
        }
        .value-card-amount {
            font-size:1.35rem;
            font-weight:900;
            letter-spacing:-0.02em;
            font-variant-numeric:tabular-nums;
            position:relative;
            z-index:1;
        }
        .value-card-sub {
            font-size:0.68rem;
            opacity:0.75;
            margin-top:0.25rem;
            position:relative;
            z-index:1;
        }
        .value-card.buying {
            background:linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
        }
        .value-card.buying::before {
            background:radial-gradient(circle, rgba(255,255,255,0.2), transparent 70%);
        }
        .value-card.selling {
            background:linear-gradient(135deg, #10B981 0%, #059669 100%);
        }
        .value-card.selling::before {
            background:radial-gradient(circle, rgba(255,255,255,0.25), transparent 70%);
        }

        .value-info {
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:0.4rem;
        }
        @media (max-width:575.98px) {
            .value-info { grid-template-columns:1fr; }
        }
        .value-info-row {
            display:flex;
            align-items:center;
            justify-content:space-between;
            padding:0.5rem 0.75rem;
            background:var(--slate-50);
            border-radius:9px;
            font-size:0.8rem;
        }
        body.dark-mode .value-info-row { background:#0F172A; }
        .value-info-label {
            color:var(--text-secondary);
            font-weight:600;
            display:flex;
            align-items:center;
            gap:0.35rem;
        }
        .value-info-label i {
            font-size:0.7rem;
            color:var(--primary);
        }
        body.dark-mode .value-info-label i { color:var(--primary-lt); }
        .value-info-value {
            color:var(--text-primary);
            font-weight:800;
            font-variant-numeric:tabular-nums;
        }

        .action-bar {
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
        body.dark-mode .action-bar { background:#0F172A; }
        .action-info {
            font-size:0.82rem;
            color:var(--text-secondary);
            display:flex;
            align-items:center;
            gap:0.4rem;
        }
        .action-buttons {
            display:flex;
            gap:0.5rem;
            flex-wrap:wrap;
        }

        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.3rem; }
            .form-grid { grid-template-columns:1fr; }
            .cart-item-prices { grid-template-columns:1fr; }
            .action-bar { flex-direction:column-reverse; align-items:stretch; }
            .action-buttons { width:100%; }
            .action-buttons .sa-btn { width:100%; justify-content:center; }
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
                    <h1><i class="fas fa-plus-circle"></i> Add Product</h1>
                    <p>Add batches one by one — autocomplete fills basic info for existing products.</p>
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

            <!-- FORM MOJA -->
            <form method="post" id="addBatchForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_batch">
                <input type="hidden" name="existing_product_id" id="existingProductId" value="0">

                <div class="sa-card">
                    <div class="sa-card-header">
                        <div class="sa-card-title">
                            <i class="fas fa-tag"></i>
                            Product & Batch Details
                        </div>
                    </div>
                    <div class="sa-card-body">
                        <div class="form-grid">

                            <!-- Product Name with Autocomplete -->
                            <div class="form-field full">
                                <label><i class="fas fa-tag"></i> Product Name <span class="required">*</span></label>
                                <div class="autocomplete-wrap">
                                    <i class="fas fa-search autocomplete-icon"></i>
                                    <input type="text" name="name" id="name" class="autocomplete-input"
                                           placeholder="Type product name..."
                                           autocomplete="off" required>
                                    <button type="button" class="autocomplete-clear" id="autocompleteClear" onclick="clearExistingSearch()">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <div class="autocomplete-dropdown" id="autocompleteDropdown"></div>
                                </div>
                                <div class="autofill-banner" id="autofillBanner">
                                    <i class="fas fa-check-circle"></i>
                                    Existing product selected — basic info auto-filled.
                                </div>
                            </div>

                            <!-- Category -->
                            <div class="form-field">
                                <label><i class="fas fa-layer-group"></i> Product Type <span class="required">*</span></label>
                                <select name="category" id="category" class="form-select" required onchange="handleCategoryChange()">
                                    <?php foreach ($product_types as $key => $label): ?>
                                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Unit -->
                            <div class="form-field">
                                <label><i class="fas fa-ruler"></i> Unit <span class="required">*</span></label>
                                <select name="unit" id="unit" class="form-select" required onchange="handleUnitChange()">
                                    <?php foreach ($unit_options as $u): ?>
                                        <option value="<?= e($u) ?>"><?= e(ucfirst($u)) ?></option>
                                    <?php endforeach; ?>
                                    <option value="custom">✏️ Custom</option>
                                </select>
                                <div class="unit-manual-wrap" id="unitManualWrap">
                                    <input type="text" name="unit_custom" id="unit_custom" class="form-input" placeholder="Type custom unit">
                                </div>
                            </div>

                            <!-- Buying -->
                            <div class="form-field">
                                <label><i class="fas fa-money-bill"></i> Buying Price (TSh) <span class="required">*</span></label>
                                <input type="text" name="buying_price" id="buying_price" class="form-input money-input"
                                       inputmode="numeric" required value="0" autocomplete="off">
                            </div>

                            <!-- Selling -->
                            <div class="form-field">
                                <label><i class="fas fa-money-bill-wave"></i> Selling Price (TSh) <span class="required">*</span></label>
                                <input type="text" name="selling_price" id="selling_price" class="form-input money-input"
                                       inputmode="numeric" required value="0" autocomplete="off">
                            </div>

                            <!-- Reorder Level -->
                            <div class="form-field">
                                <label><i class="fas fa-bell"></i> Reorder Level <span class="required">*</span></label>
                                <input type="number" name="reorder_level" id="reorder_level" class="form-input"
                                       min="0" required value="10">
                            </div>

                            <!-- Supplier -->
                            <div class="form-field">
                                <label><i class="fas fa-truck"></i> Supplier (default)</label>
                                <input type="text" name="supplier" id="supplier" class="form-input"
                                       placeholder="e.g., GSK Tanzania">
                            </div>

                            <!-- Quantity -->
                            <div class="form-field">
                                <label><i class="fas fa-boxes-stacked"></i> Quantity <span class="required">*</span></label>
                                <input type="number" name="quantity" id="quantity" class="form-input"
                                       min="1" required value="0">
                            </div>

                            <!-- Expiry -->
                            <div class="form-field">
                                <label><i class="fas fa-calendar-xmark"></i> Expiry Date
                                    <span class="required" id="expiryRequired">*</span>
                                    <span class="optional" id="expiryOptional" style="display:none;">Optional</span>
                                </label>
                                <input type="date" name="expiry_date" id="expiry_date" class="form-input">
                            </div>

                            <!-- Supplier (batch) -->
                            <div class="form-field">
                                <label><i class="fas fa-truck"></i> Supplier (batch)</label>
                                <input type="text" name="supplier_batch" id="supplier_batch" class="form-input"
                                       placeholder="Optional">
                            </div>

                            <!-- Batch Number -->
                            <div class="form-field">
                                <label><i class="fas fa-hashtag"></i> Batch Number</label>
                                <input type="text" name="batch_number" id="batch_number" class="form-input"
                                       placeholder="Auto-generated">
                            </div>

                        </div>

                        <div class="action-bar" style="background:transparent;padding:0.75rem 0 0;margin-top:0.75rem;border-top:1px dashed var(--border-color);border-radius:0;">
                            <div class="action-info">
                                <i class="fas fa-info-circle"></i>
                                Add batch — itaingizwa kwenye cart chini.
                            </div>
                            <div class="action-buttons">
                                <button type="submit" class="sa-btn sa-btn-primary">
                                    <i class="fas fa-plus"></i> Add Batch
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <!-- CART: BATCHES ADDED (header GREEN) -->
            <div class="sa-card">
                <div class="sa-card-header batches">
                    <div class="sa-card-title">
                        <i class="fas fa-shopping-cart"></i>
                        Batches to Save
                    </div>
                    <span class="sa-count-badge"><?= count($cart) ?> batch<?= count($cart) !== 1 ? 'es' : '' ?></span>
                </div>
                <div class="sa-card-body">
                    <?php if (empty($cart)): ?>
                        <div style="text-align:center;padding:2rem 1rem;color:var(--text-secondary);">
                            <i class="fas fa-inbox" style="font-size:2.5rem;color:var(--slate-300);display:block;margin-bottom:0.75rem;"></i>
                            <p style="font-size:0.9rem;font-weight:600;">No batches added yet</p>
                            <p style="font-size:0.78rem;margin-top:0.25rem;">Add batches using the form above.</p>
                        </div>
                    <?php else: ?>
                        <div class="cart-list">
                            <?php foreach ($cart as $idx => $b):
                                $cat = $b['category'] ?? 'Other';
                                $icon = $category_icons[$cat] ?? 'fa-box';
                            ?>
                                <div class="cart-item">
                                    <div class="cart-item-header">
                                        <div class="cart-item-title">
                                            <i class="fas <?= $icon ?>"></i>
                                            <?= e($b['name']) ?>
                                        </div>
                                        <form method="post" style="display:inline;" onsubmit="return confirm('Remove batch?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="remove_batch">
                                            <input type="hidden" name="idx" value="<?= $idx ?>">
                                            <button type="submit" class="cart-item-remove" title="Remove">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                    </div>
                                    <div class="cart-item-meta">
                                        <span><i class="fas fa-layer-group"></i> <?= e($cat) ?></span>
                                        <span><i class="fas fa-ruler"></i> <?= e($b['unit']) ?></span>
                                        <?php if (!empty($b['expiry_date'])): ?>
                                            <span><i class="fas fa-calendar-xmark"></i> <?= date('d M Y', strtotime($b['expiry_date'])) ?></span>
                                        <?php endif; ?>
                                        <span><i class="fas fa-hashtag"></i> <?= e($b['batch_number']) ?></span>
                                    </div>
                                    <div class="cart-item-prices">
                                        <div class="cart-price-box">
                                            <div class="cart-price-label">Quantity</div>
                                            <div class="cart-price-value"><?= (int)$b['quantity'] ?></div>
                                        </div>
                                        <div class="cart-price-box">
                                            <div class="cart-price-label">Buying</div>
                                            <div class="cart-price-value buying">TSh <?= number_format((float)$b['buying_price']) ?></div>
                                        </div>
                                        <div class="cart-price-box">
                                            <div class="cart-price-label">Selling</div>
                                            <div class="cart-price-value selling">TSh <?= number_format((float)$b['selling_price']) ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- COMPLETE FORM -->
                        <form method="post" style="margin-top:1rem;padding-top:1rem;border-top:2px solid var(--border-color);" onsubmit="return confirm('Complete and save <?= count($cart) ?> batch(es) to products?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="complete">
                            <div class="action-bar" style="background:transparent;padding:0;border:none;border-radius:0;">
                                <div class="action-info">
                                    <i class="fas fa-check-circle"></i>
                                    <strong><?= count($cart) ?></strong> batch(es) · <strong><?= number_format($cart_total_qty) ?></strong> units
                                </div>
                                <div class="action-buttons">
                                    <button type="submit" class="sa-btn sa-btn-success">
                                        <i class="fas fa-check-circle"></i> Complete & Save All
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SUMMARY (CHINI ya cart) -->
            <div class="summary-card">
                <div class="summary-header">
                    <i class="fas fa-calculator"></i>
                    Summary
                </div>
                <div class="summary-body">

                    <div class="value-cards-row">
                        <div class="value-card buying">
                            <div class="value-card-label"><i class="fas fa-shopping-cart"></i> Total Buying Value</div>
                            <div class="value-card-amount">TSh <?= number_format($cart_total_buying) ?></div>
                            <div class="value-card-sub"><?= number_format($cart_total_qty) ?> units × buying</div>
                        </div>

                        <div class="value-card selling">
                            <div class="value-card-label"><i class="fas fa-money-bill-trend-up"></i> Total Selling Value</div>
                            <div class="value-card-amount">TSh <?= number_format($cart_total_selling) ?></div>
                            <div class="value-card-sub"><?= number_format($cart_total_qty) ?> units × selling</div>
                        </div>
                    </div>

                    <div class="value-info">
                        <div class="value-info-row">
                            <span class="value-info-label"><i class="fas fa-boxes-stacked"></i> Total Quantity</span>
                            <span class="value-info-value"><?= number_format($cart_total_qty) ?></span>
                        </div>
                        <div class="value-info-row">
                            <span class="value-info-label"><i class="fas fa-layer-group"></i> Batches</span>
                            <span class="value-info-value"><?= $cart_batches ?></span>
                        </div>
                        <div class="value-info-row">
                            <span class="value-info-label"><i class="fas fa-percent"></i> Margin</span>
                            <span class="value-info-value"><?= number_format($cart_margin, 1) ?>%</span>
                        </div>
                        <div class="value-info-row" style="background:<?= $cart_total_selling - $cart_total_buying >= 0 ? 'var(--green-50)' : 'var(--red-50)' ?>;">
                            <span class="value-info-label" style="color:<?= $cart_total_selling - $cart_total_buying >= 0 ? 'var(--green-700)' : 'var(--red-600)' ?>;">
                                <i class="fas fa-chart-line"></i> Expected Profit
                            </span>
                            <span class="value-info-value" style="color:<?= $cart_total_selling - $cart_total_buying >= 0 ? 'var(--green-700)' : 'var(--red-600)' ?>;">
                                TSh <?= number_format($cart_total_selling - $cart_total_buying) ?>
                            </span>
                        </div>
                    </div>

                </div>
            </div>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const EXISTING_PRODUCTS = <?= json_encode($existing_products) ?>;
        const CATEGORY_ICONS = <?= json_encode($category_icons) ?>;
        const EXPIRY_OPTIONAL_TYPES = <?= json_encode($expiry_optional_types) ?>;

        // ============================================================
        // MONEY FORMAT — 1,000,000 (commas auto)
        // ============================================================
        function formatMoneyInput(el) {
            let value = el.value.replace(/[^\d.]/g, '');
            // Only one decimal point
            const parts = value.split('.');
            if (parts.length > 2) value = parts[0] + '.' + parts.slice(1).join('');
            // Format integer part with commas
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
                    // Remove commas on focus for easier editing
                    const v = el.value.replace(/,/g, '');
                    el.value = v;
                });
            }
        });

        // ============================================================
        // AUTOCOMPLETE SEARCH
        // ============================================================
        const searchInput = document.getElementById('name');
        const dropdown = document.getElementById('autocompleteDropdown');
        const clearBtn = document.getElementById('autocompleteClear');
        const autofillBanner = document.getElementById('autofillBanner');
        let activeIndex = -1;
        let filteredResults = [];

        function escapeRegex(str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        function highlightMatch(text, query) {
            if (!query) return escapeHtml(text);
            const safe = escapeHtml(text);
            const regex = new RegExp('(' + escapeRegex(query) + ')', 'gi');
            return safe.replace(regex, '<mark>$1</mark>');
        }

        function escapeHtml(s) {
            if (s === null || s === undefined) return '';
            return String(s).replace(/[&<>"']/g, c => ({
                '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
            }[c]));
        }

        function renderAutocomplete(query) {
            const q = query.trim().toLowerCase();
            if (q === '') {
                dropdown.classList.remove('show');
                clearBtn.classList.remove('show');
                return;
            }

            clearBtn.classList.add('show');
            filteredResults = EXISTING_PRODUCTS.filter(p =>
                (p.name || '').toLowerCase().includes(q)
            ).slice(0, 10);

            if (filteredResults.length === 0) {
                dropdown.innerHTML = `
                    <div class="autocomplete-empty">
                        <i class="fas fa-search" style="font-size:1.5rem;color:var(--slate-300);display:block;margin-bottom:0.5rem;"></i>
                        No products match "<strong>${escapeHtml(query)}</strong>"
                    </div>
                `;
                dropdown.classList.add('show');
                return;
            }

            dropdown.innerHTML = filteredResults.map((p, i) => {
                const cat = p.category || 'Other';
                const icon = CATEGORY_ICONS[cat] || 'fa-box';
                return `
                    <div class="autocomplete-item" data-index="${i}" onclick="selectExisting(${p.id})">
                        <div class="autocomplete-item-icon">
                            <i class="fas ${icon}"></i>
                        </div>
                        <div class="autocomplete-item-info">
                            <div class="autocomplete-item-name">${highlightMatch(p.name, query)}</div>
                            <div class="autocomplete-item-meta">
                                ${highlightMatch(cat, query)} · Qty: ${p.quantity} · TSh ${Number(p.selling_price).toLocaleString()}
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
            dropdown.classList.add('show');
            activeIndex = -1;
        }

        function selectExisting(id) {
            const p = EXISTING_PRODUCTS.find(x => x.id == id);
            if (!p) return;

            document.getElementById('existingProductId').value = p.id;
            searchInput.value = p.name;
            document.getElementById('category').value = p.category || 'Medicines';

            const unitSel = document.getElementById('unit');
            const unitVal = p.unit || 'pcs';
            if ([...unitSel.options].some(opt => opt.value === unitVal)) {
                unitSel.value = unitVal;
                document.getElementById('unitManualWrap').classList.remove('show');
                document.getElementById('unit_custom').removeAttribute('required');
            } else {
                unitSel.value = 'custom';
                document.getElementById('unitManualWrap').classList.add('show');
                document.getElementById('unit_custom').value = unitVal;
                document.getElementById('unit_custom').setAttribute('required', 'required');
            }

            // Money values — format with commas
            const buying = parseFloat(p.buying_price) || 0;
            const selling = parseFloat(p.selling_price) || 0;
            document.getElementById('buying_price').value = Number(buying).toLocaleString('en-US');
            document.getElementById('selling_price').value = Number(selling).toLocaleString('en-US');

            document.getElementById('reorder_level').value = p.reorder_level || 10;
            document.getElementById('supplier').value = p.supplier || '';

            // Highlight
            ['category', 'unit', 'buying_price', 'selling_price', 'reorder_level', 'supplier'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.add('auto-filled');
                    setTimeout(() => el.classList.remove('auto-filled'), 2000);
                }
            });

            autofillBanner.classList.add('show');
            dropdown.classList.remove('show');
            handleCategoryChange();
            document.getElementById('quantity').focus();
        }

        function clearExistingSearch() {
            document.getElementById('existingProductId').value = 0;
            searchInput.value = '';
            dropdown.classList.remove('show');
            clearBtn.classList.remove('show');
            autofillBanner.classList.remove('show');

            document.getElementById('name').value = '';
            document.getElementById('category').value = 'Medicines';
            document.getElementById('unit').value = 'pcs';
            document.getElementById('buying_price').value = 0;
            document.getElementById('selling_price').value = 0;
            document.getElementById('reorder_level').value = 10;
            document.getElementById('supplier').value = '';
            document.getElementById('quantity').value = 0;
            document.getElementById('expiry_date').value = '';
            document.getElementById('supplier_batch').value = '';
            document.getElementById('batch_number').value = '';

            searchInput.focus();
        }

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                if (this.value === '') {
                    clearExistingSearch();
                } else {
                    document.getElementById('existingProductId').value = 0;
                    autofillBanner.classList.remove('show');
                }
                renderAutocomplete(this.value);
            });

            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    dropdown.classList.remove('show');
                } else if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    const items = dropdown.querySelectorAll('.autocomplete-item');
                    if (items.length === 0) return;
                    activeIndex = (activeIndex + 1) % items.length;
                    items.forEach((el, i) => el.classList.toggle('active', i === activeIndex));
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    const items = dropdown.querySelectorAll('.autocomplete-item');
                    if (items.length === 0) return;
                    activeIndex = (activeIndex - 1 + items.length) % items.length;
                    items.forEach((el, i) => el.classList.toggle('active', i === activeIndex));
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (activeIndex >= 0 && filteredResults[activeIndex]) {
                        selectExisting(filteredResults[activeIndex].id);
                    } else if (filteredResults.length > 0) {
                        selectExisting(filteredResults[0].id);
                    }
                }
            });
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.autocomplete-wrap')) {
                dropdown.classList.remove('show');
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

        // Init
        document.addEventListener('DOMContentLoaded', function() {
            handleCategoryChange();
        });
    </script>

</body>
</html>