<?php
// ================================================================
// FILE: admin/products.php
// Manage Pharmacy Products (List / Add / Edit / View / Delete)
// ✅ Scroll buttons < > JUU kwenye header
// ✅ Filters nyembamba (All Types, Stock, Search)
// ✅ View / Edit / Delete buttons
// ✅ Beautiful delete confirmation modal
// ✅ Live search + highlight matches
// ✅ Default Product Type = Medicines
// ✅ Unit: dropdown + manual input
// ✅ Expiry Date: optional for Cosmetics, required for Medicines
// ✅ Batch Number: Auto-generate (unique per pharmacy)
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Products';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy_code = $current_user['pharmacy_code'] ?? 'PHARM';
$errors = [];

// ── Product types ──────────────────────────────────────────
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

$expiry_optional_types = ['Cosmetics', 'Personal Care', 'Sanitizers', 'Other'];

// ── Helper: Generate unique batch number per pharmacy ─────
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

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/admin/products.php');
    }

    $action = post('action', '');

    if ($action === 'delete') {
        $id = (int) post('id', 0);
        if ($id > 0) {
            try {
                $prod = DB::one("SELECT id FROM products WHERE id = ? AND pharmacy_id = ?", [$id, $pharmacy_id]);
                if ($prod) {
                    DB::run("DELETE FROM products WHERE id = ? AND pharmacy_id = ?", [$id, $pharmacy_id]);
                    $_SESSION['flash_success'] = 'Product deleted successfully.';
                } else {
                    $_SESSION['flash_error'] = 'Product not found.';
                }
            } catch (Exception $e) {
                error_log("Delete product error: " . $e->getMessage());
                $_SESSION['flash_error'] = 'Failed to delete product.';
            }
        }
        redirect(APP_URL . '/admin/products.php');
    }

    $id             = (int) post('id', 0);
    $name           = trim(post('name', ''));
    $category       = trim(post('category', 'Medicines'));
    $unit           = trim(post('unit', 'pcs'));
    $quantity       = (int) post('quantity', 0);
    $reorder_level  = (int) post('reorder_level', 10);
    $buying_price   = (float) post('buying_price', 0);
    $selling_price  = (float) post('selling_price', 0);
    $supplier       = trim(post('supplier', ''));
    $expiry_date    = post('expiry_date', '') ?: null;
    $batch_number   = trim(post('batch_number', ''));

    if ($name === '')           $errors[] = 'Product name is required.';
    if ($category === '')       $errors[] = 'Product type is required.';
    if ($selling_price < 0)     $errors[] = 'Selling price cannot be negative.';
    if ($buying_price < 0)      $errors[] = 'Buying price cannot be negative.';
    if ($quantity < 0)          $errors[] = 'Quantity cannot be negative.';
    if ($unit === '')           $errors[] = 'Unit is required.';
    if (!array_key_exists($category, $product_types)) $errors[] = 'Invalid product type.';

    if (empty($errors)) {
        $is_optional = in_array($category, $expiry_optional_types);
        if (!$is_optional && $expiry_date === null) {
            $errors[] = 'Expiry date is required for ' . $category . '.';
        }
    }

    if (empty($errors) && $id === 0) {
        if ($batch_number === '') {
            $batch_number = generate_batch_number($pharmacy_id, $pharmacy_code);
        } else {
            $exists = DB::one(
                "SELECT id FROM products WHERE pharmacy_id = ? AND batch_number = ?",
                [$pharmacy_id, $batch_number]
            );
            if ($exists) $errors[] = 'Batch number already exists.';
        }
    }

    if (empty($errors)) {
        try {
            if ($id > 0) {
                $prod = DB::one("SELECT id FROM products WHERE id = ? AND pharmacy_id = ?", [$id, $pharmacy_id]);
                if (!$prod) throw new Exception('Product not found.');

                DB::run("
                    UPDATE products
                    SET name = ?, category = ?, unit = ?, quantity = ?, reorder_level = ?,
                        buying_price = ?, selling_price = ?, supplier = ?, expiry_date = ?,
                        batch_number = ?, updated_at = NOW()
                    WHERE id = ? AND pharmacy_id = ?
                ", [
                    $name, $category, $unit, $quantity, $reorder_level,
                    $buying_price, $selling_price, $supplier ?: null, $expiry_date,
                    $batch_number ?: null, $id, $pharmacy_id,
                ]);
                $_SESSION['flash_success'] = "Product '{$name}' updated.";
            } else {
                DB::run("
                    INSERT INTO products
                    (pharmacy_id, name, category, unit, quantity, reorder_level,
                     buying_price, selling_price, supplier, expiry_date, batch_number,
                     created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ", [
                    $pharmacy_id, $name, $category, $unit, $quantity, $reorder_level,
                    $buying_price, $selling_price, $supplier ?: null, $expiry_date, $batch_number,
                ]);
                $_SESSION['flash_success'] = "Product '{$name}' created. Batch: {$batch_number}";
            }
            redirect(APP_URL . '/admin/products.php');
        } catch (Exception $e) {
            error_log("Save product error: " . $e->getMessage());
            $errors[] = 'Failed to save product: ' . $e->getMessage();
        }
    }
}

// ── Filters ────────────────────────────────────────────────
$search_filter   = trim($_GET['search'] ?? '');
$category_filter = trim($_GET['category'] ?? '');
$stock_filter    = $_GET['stock'] ?? '';

$where = ['pharmacy_id = ?'];
$params = [$pharmacy_id];

if ($search_filter !== '') {
    $where[] = "(name LIKE ? OR category LIKE ? OR supplier LIKE ? OR batch_number LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($category_filter !== '') {
    $where[] = "category = ?";
    $params[] = $category_filter;
}
if ($stock_filter === 'low') {
    $where[] = "quantity <= reorder_level AND quantity > 0";
} elseif ($stock_filter === 'out') {
    $where[] = "quantity = 0";
} elseif ($stock_filter === 'in') {
    $where[] = "quantity > reorder_level";
} elseif ($stock_filter === 'expired') {
    $where[] = "expiry_date IS NOT NULL AND expiry_date < CURRENT_DATE()";
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

$products = DB::all("
    SELECT * FROM products
    $where_sql
    ORDER BY name ASC
    LIMIT 500
", $params);

// ── Stats (zote za pharmacy) ──────────────────────────────
$all_products = DB::all("SELECT * FROM products WHERE pharmacy_id = ?", [$pharmacy_id]);
$total_products = count($all_products);
$low_stock = 0; $out_of_stock = 0; $expired_count = 0; $total_value = 0;
$today = date('Y-m-d');
foreach ($all_products as $p) {
    $qty = (int)$p['quantity'];
    if ($qty === 0) $out_of_stock++;
    elseif ($qty <= (int)$p['reorder_level']) $low_stock++;
    if (!empty($p['expiry_date']) && $p['expiry_date'] < $today) $expired_count++;
    $total_value += ((float)$p['selling_price'] * $qty);
}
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
            --primary:#007EFF; --primary-dk:#0066CC;
            --blue-50:#EFF6FF; --blue-100:#DBEAFE; --blue-200:#BFDBFE; --blue-300:#93C5FD;
            --green-50:#ECFDF5; --green-200:#A7F3D0; --green-500:#10B981; --green-600:#059669; --green-700:#047857;
            --red-50:#FEF2F2; --red-200:#FECACA; --red-500:#EF4444; --red-600:#DC2626; --red-700:#B91C1C;
            --amber-50:#FFFBEB; --amber-500:#F59E0B; --amber-600:#D97706; --amber-700:#B45309;
            --purple-50:#F5F3FF; --purple-600:#7C3AED;
            --slate-50:#F8FAFC; --slate-100:#F1F5F9; --slate-200:#E2E8F0; --slate-300:#CBD5E1;
            --slate-400:#94A3B8; --slate-500:#64748B; --slate-600:#475569; --slate-700:#334155;
            --slate-800:#1E293B; --slate-900:#0F172A;
            --sidebar-w:270px; --header-h:70px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        html, body { width:100%; overflow-x:hidden; }
        body {
            font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;
            background:var(--slate-50);
            background-image:
                radial-gradient(at 0% 0%, rgba(0,126,255,0.06) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(59,130,246,0.05) 0px, transparent 50%);
            background-attachment:fixed;
            color:var(--slate-700); min-height:100vh; -webkit-font-smoothing:antialiased;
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
        .sa-content { padding:1.75rem; max-width:1600px; margin:0 auto; width:100%; }

        .sa-page-header {
            display:flex; align-items:center; justify-content:space-between;
            gap:1rem; flex-wrap:wrap; margin-bottom:1.5rem;
        }
        .sa-page-header h1 {
            font-size:1.6rem; font-weight:800; color:var(--slate-800);
            letter-spacing:-0.03em; display:flex; align-items:center;
            gap:0.6rem; margin-bottom:0.3rem;
        }
        .sa-page-header h1 i { color:var(--primary); }
        .sa-page-header p { color:var(--slate-500); font-size:0.875rem; margin:0; }

        .sa-btn {
            display:inline-flex; align-items:center; gap:0.5rem;
            padding:0.7rem 1.15rem; border-radius:11px; font-size:0.88rem;
            font-weight:600; cursor:pointer; border:none; text-decoration:none;
            transition:all 0.2s ease; font-family:inherit;
        }
        .sa-btn-primary {
            background:#007EFF; color:#fff;
            box-shadow:0 4px 14px -2px rgba(0,126,255,0.55);
        }
        .sa-btn-primary:hover { background:#0066CC; transform:translateY(-2px); color:#fff; }
        .sa-btn-ghost { background:#fff; color:var(--slate-700); border:1px solid var(--slate-200); }
        .sa-btn-ghost:hover { border-color:var(--blue-300); background:var(--blue-50); color:var(--primary-dk); }
        .sa-btn-danger { background:#EF4444; color:#fff; }
        .sa-btn-danger:hover { background:#DC2626; color:#fff; transform:translateY(-2px); }

        .sa-alert {
            padding:0.9rem 1.1rem; border-radius:14px; margin-bottom:1.25rem;
            font-size:0.9rem; font-weight:500; display:flex; align-items:center;
            gap:0.7rem; line-height:1.5;
        }
        .sa-alert.success { background:var(--green-50); color:var(--green-700); border-left:4px solid var(--green-500); }
        .sa-alert.error   { background:var(--red-50);   color:var(--red-600);   border-left:4px solid var(--red-500); }
        .sa-alert ul { margin:0; padding-left:1.2rem; }
        .sa-alert i { flex-shrink:0; }

        .sa-stats-mini {
            display:grid; grid-template-columns:repeat(4,1fr);
            gap:1rem; margin-bottom:1.5rem;
        }
        .sa-mini-card {
            background:#fff; border-radius:14px; padding:1rem 1.15rem;
            border:1px solid var(--slate-200); display:flex; align-items:center;
            gap:0.85rem; transition:all 0.25s ease;
            box-shadow:0 1px 2px rgba(15,23,42,0.04); min-width:0;
        }
        .sa-mini-card:hover { transform:translateY(-3px); box-shadow:0 8px 24px rgba(15,23,42,0.08); }
        .sa-mini-icon {
            width:44px; height:44px; border-radius:11px;
            display:flex; align-items:center; justify-content:center;
            font-size:1.05rem; flex-shrink:0;
        }
        .sa-mini-icon.blue   { background:rgba(0,126,255,0.1); color:#007EFF; }
        .sa-mini-icon.green  { background:#ECFDF5; color:#059669; }
        .sa-mini-icon.amber  { background:#FFFBEB; color:#D97706; }
        .sa-mini-icon.red    { background:#FEF2F2; color:#DC2626; }
        .sa-mini-value { font-size:1.35rem; font-weight:800; color:var(--slate-800); line-height:1.1; letter-spacing:-0.02em; white-space:nowrap; }
        .sa-mini-label { font-size:0.75rem; color:var(--slate-500); font-weight:500; margin-top:2px; white-space:nowrap; }

        .sa-card {
            background:#fff; border-radius:18px; border:1px solid var(--slate-200);
            box-shadow:0 1px 2px rgba(15,23,42,0.04); margin-bottom:1.5rem;
            overflow:hidden; width:100%; max-width:100%;
        }

        /* ============================================================
           HEADER — Title + Scroll buttons + Filters (compact)
           ============================================================ */
        .sa-table-header {
            display:flex; align-items:center; justify-content:space-between;
            gap:0.75rem; flex-wrap:wrap; padding:1rem 1.25rem;
            background:#007EFF; color:#fff;
        }
        .sa-table-title {
            display:flex; align-items:center; gap:0.75rem; min-width:0;
            flex-shrink:0;
        }
        .sa-table-title-icon {
            width:40px; height:40px; border-radius:11px;
            background:rgba(255,255,255,0.22); border:1px solid rgba(255,255,255,0.3);
            display:flex; align-items:center; justify-content:center;
            font-size:1rem; flex-shrink:0;
        }
        .sa-table-title h3 { font-size:1rem; font-weight:700; color:#fff; margin:0; }
        .sa-table-title p { font-size:0.72rem; color:rgba(255,255,255,0.9); margin:1px 0 0; }

        /* Scroll buttons + filters (zote kwenye header) */
        .sa-header-controls {
            display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;
            flex:1; justify-content:flex-end;
        }

        /* Scroll buttons — JUU kwenye header */
        .sa-scroll-group {
            display:flex; align-items:center; gap:0.25rem;
            flex-shrink:0;
        }
        .sa-scroll-btn {
            width:34px; height:34px; border-radius:9px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            color:#fff; font-size:0.78rem; cursor:pointer;
            display:flex; align-items:center; justify-content:center;
            transition:all 0.2s ease;
            flex-shrink:0;
        }
        .sa-scroll-btn:hover {
            background:rgba(255,255,255,0.35);
            border-color:rgba(255,255,255,0.6);
            transform:scale(1.05);
        }
        .sa-scroll-btn:active { transform:scale(0.95); }

        /* Filters — NYEMBAMBA */
        .sa-table-filters {
            display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;
        }
        .sa-filter-select,
        .sa-filter-input {
            height:36px;
            border-radius:9px;
            border:1px solid rgba(255,255,255,0.3);
            background:rgba(255,255,255,0.2);
            color:#fff;
            font-size:0.8rem;
            padding:0 10px;
            outline:none;
            font-family:inherit;
            transition:all 0.2s ease;
        }
        .sa-filter-select option { color:var(--slate-800); background:#fff; }
        .sa-filter-select { min-width:100px; max-width:130px; }
        .sa-filter-input { min-width:150px; max-width:190px; }
        .sa-filter-input::placeholder { color:rgba(255,255,255,0.8); }
        .sa-filter-input:focus,
        .sa-filter-select:focus {
            background:rgba(255,255,255,0.3);
            border-color:#fff;
            box-shadow:0 0 0 3px rgba(255,255,255,0.15);
        }
        .sa-filter-btn {
            height:36px;
            padding:0 0.75rem;
            border-radius:9px;
            border:1px solid rgba(255,255,255,0.3);
            background:rgba(255,255,255,0.15);
            color:#fff;
            font-size:0.8rem;
            font-weight:600;
            cursor:pointer;
            display:inline-flex;
            align-items:center;
            gap:0.35rem;
            transition:all 0.2s ease;
            text-decoration:none;
            font-family:inherit;
            white-space:nowrap;
        }
        .sa-filter-btn:hover { background:rgba(255,255,255,0.3); color:#fff; }
        .sa-filter-btn.clear { background:rgba(255,255,255,0.1); }

        /* ---- Table wrap ---- */
        .sa-table-wrap {
            overflow-x:auto; width:100%; max-width:100%;
            -webkit-overflow-scrolling:touch;
            scroll-behavior:smooth;
            scrollbar-width:thin;
        }
        .sa-table-wrap::-webkit-scrollbar { height:8px; }
        .sa-table-wrap::-webkit-scrollbar-track { background:var(--slate-100); }
        .sa-table-wrap::-webkit-scrollbar-thumb {
            background:var(--slate-300); border-radius:4px;
        }
        .sa-table-wrap::-webkit-scrollbar-thumb:hover { background:var(--slate-400); }

        .sa-table {
            width:100%; border-collapse:collapse; font-size:0.875rem;
            min-width:1100px;
        }
        .sa-table thead { background:var(--slate-50); position:sticky; top:0; z-index:2; }
        .sa-table th {
            text-align:left; padding:0.85rem 1rem; font-size:0.7rem;
            font-weight:700; text-transform:uppercase; letter-spacing:0.06em;
            color:var(--slate-500); border-bottom:1px solid var(--slate-200); white-space:nowrap;
        }
        .sa-table td {
            padding:0.95rem 1rem; border-bottom:1px solid var(--slate-100); vertical-align:middle;
        }
        .sa-table tbody tr { transition:all 0.2s ease; }
        .sa-table tbody tr:hover { background:rgba(0,126,255,0.05); }
        .sa-table tbody tr.expired-row { background:rgba(239,68,68,0.03); }
        .sa-table tbody tr.expired-row:hover { background:rgba(239,68,68,0.07); }

        mark.highlight, mark {
            background:#FEF08A; color:#713F12;
            padding:0.05rem 0.2rem; border-radius:3px; font-weight:700;
        }

        .product-cell { display:flex; align-items:center; gap:0.6rem; min-width:180px; }
        .product-avatar {
            width:38px; height:38px; border-radius:10px;
            background:var(--blue-50); color:var(--primary);
            display:flex; align-items:center; justify-content:center;
            font-size:0.95rem; font-weight:700; flex-shrink:0;
        }
        .product-info strong {
            display:block; font-size:0.85rem; color:var(--slate-800);
            font-weight:600; white-space:nowrap; overflow:hidden;
            text-overflow:ellipsis; max-width:200px;
        }
        .product-info small {
            font-size:0.72rem; color:var(--slate-500);
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
            max-width:200px; display:block;
        }

        .price-amount { font-size:0.9rem; font-weight:700; color:var(--slate-800); white-space:nowrap; }

        .stock-badge {
            display:inline-flex; align-items:center; gap:0.35rem;
            padding:0.25rem 0.65rem; border-radius:20px; font-size:0.75rem;
            font-weight:600; border:1px solid transparent; white-space:nowrap;
        }
        .stock-badge.ok  { background:var(--green-50); color:var(--green-700); border-color:var(--green-200); }
        .stock-badge.low { background:var(--amber-50); color:var(--amber-700); border-color:#FDE68A; }
        .stock-badge.out { background:var(--red-50);   color:var(--red-600);   border-color:var(--red-200); }

        .cat-badge {
            display:inline-flex; align-items:center;
            padding:0.25rem 0.65rem; border-radius:20px;
            font-size:0.72rem; font-weight:600; white-space:nowrap;
            border:1px solid transparent;
        }
        .cat-badge.blue   { background:var(--blue-50);   color:var(--primary-dk);   border-color:var(--blue-200); }
        .cat-badge.purple { background:#F5F3FF;          color:#7C3AED;              border-color:#DDD6FE; }
        .cat-badge.green  { background:var(--green-50);  color:var(--green-700);     border-color:var(--green-200); }
        .cat-badge.pink   { background:#FDF2F8;          color:#BE185D;              border-color:#FBCFE8; }
        .cat-badge.red    { background:var(--red-50);    color:var(--red-600);       border-color:var(--red-200); }
        .cat-badge.amber  { background:var(--amber-50);  color:var(--amber-700);     border-color:#FDE68A; }
        .cat-badge.gray   { background:var(--slate-100); color:var(--slate-600);     border-color:var(--slate-200); }

        .batch-code {
            font-family:'Courier New', monospace; font-size:0.78rem;
            font-weight:600; color:var(--slate-800);
            background:var(--slate-100); padding:0.2rem 0.5rem;
            border-radius:6px; display:inline-block; white-space:nowrap;
        }

        .expiry-text { font-size:0.8rem; color:var(--slate-600); white-space:nowrap; }
        .expiry-text.expired { color:var(--red-600); font-weight:600; }
        .expiry-text.soon    { color:var(--amber-600); font-weight:600; }

        .sa-actions { display:flex; gap:0.35rem; align-items:center; justify-content:flex-end; }
        .sa-action-btn {
            position:relative; width:36px; height:36px; border-radius:10px;
            display:flex; align-items:center; justify-content:center;
            font-size:0.82rem; text-decoration:none; border:none; cursor:pointer;
            transition:all 0.22s ease;
        }
        .sa-action-btn::after {
            content:attr(title); position:absolute; bottom:120%; left:50%;
            transform:translateX(-50%) translateY(4px); background:#1E293B;
            color:#fff; font-size:0.7rem; font-weight:600; padding:0.3rem 0.55rem;
            border-radius:6px; white-space:nowrap; opacity:0; pointer-events:none;
            transition:all 0.2s ease; z-index:10;
        }
        .sa-action-btn:hover::after { opacity:1; transform:translateX(-50%) translateY(0); }
        .sa-action-btn.view   { background:#007EFF; color:#fff; }
        .sa-action-btn.view:hover { background:#0066CC; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(0,126,255,0.5); }
        .sa-action-btn.edit   { background:#F59E0B; color:#fff; }
        .sa-action-btn.edit:hover { background:#D97706; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(245,158,11,0.5); }
        .sa-action-btn.delete { background:#EF4444; color:#fff; }
        .sa-action-btn.delete:hover { background:#DC2626; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(239,68,68,0.5); }

        .sa-empty { text-align:center; padding:4rem 2rem; }
        .sa-empty-icon {
            width:80px; height:80px; margin:0 auto 1rem; border-radius:22px;
            background:rgba(0,126,255,0.1); color:#007EFF;
            display:flex; align-items:center; justify-content:center; font-size:2rem;
        }
        .sa-empty h4 { font-size:1.1rem; font-weight:800; color:var(--slate-800); margin-bottom:0.5rem; }
        .sa-empty p { color:var(--slate-500); font-size:0.9rem; margin-bottom:1.5rem; }

        .sa-modal-backdrop {
            position:fixed; inset:0; background:rgba(15,23,42,0.55);
            backdrop-filter:blur(4px); z-index:2000; display:none;
            align-items:center; justify-content:center; padding:1rem;
        }
        .sa-modal-backdrop.active { display:flex; }
        .sa-modal {
            background:#fff; border-radius:18px; width:100%; max-width:680px;
            max-height:90vh; overflow-y:auto;
            box-shadow:0 25px 50px -12px rgba(0,0,0,0.4);
            animation:modalIn 0.3s cubic-bezier(0.16,1,0.3,1);
        }
        .sa-modal.small { max-width:460px; }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.95) translateY(20px); }
            to   { opacity:1; transform:scale(1) translateY(0); }
        }
        .sa-modal-header {
            padding:1.25rem 1.4rem; background:#007EFF; color:#fff;
            display:flex; align-items:center; justify-content:space-between; gap:1rem;
        }
        .sa-modal-header.danger { background:#DC2626; }
        .sa-modal-header h3 {
            font-size:1.1rem; font-weight:700; margin:0;
            display:flex; align-items:center; gap:0.5rem;
        }
        .sa-modal-close {
            background:rgba(255,255,255,0.2); border:1px solid rgba(255,255,255,0.3);
            width:32px; height:32px; border-radius:8px; color:#fff;
            cursor:pointer; display:flex; align-items:center; justify-content:center;
            transition:all 0.2s ease;
        }
        .sa-modal-close:hover { background:rgba(255,255,255,0.3); }
        .sa-modal-body { padding:1.5rem 1.4rem; }
        .sa-modal-footer {
            padding:1rem 1.4rem; border-top:1px solid var(--slate-200);
            background:var(--slate-50); display:flex; justify-content:flex-end; gap:0.75rem;
        }

        .delete-confirm-body { text-align:center; padding:1rem 0.5rem 0.5rem; }
        .delete-confirm-icon {
            width:72px; height:72px; border-radius:50%;
            background:var(--red-50); color:var(--red-600);
            display:flex; align-items:center; justify-content:center;
            font-size:2rem; margin:0 auto 1rem;
            animation:pulseIcon 1.5s ease-in-out infinite;
        }
        @keyframes pulseIcon {
            0%, 100% { transform:scale(1); box-shadow:0 0 0 0 rgba(239,68,68,0.4); }
            50%      { transform:scale(1.05); box-shadow:0 0 0 12px rgba(239,68,68,0); }
        }
        .delete-confirm-title {
            font-size:1.1rem; font-weight:800; color:var(--slate-800); margin-bottom:0.5rem;
        }
        .delete-confirm-text {
            font-size:0.88rem; color:var(--slate-600); line-height:1.5;
        }
        .delete-confirm-text strong { color:var(--red-600); font-weight:700; }
        .delete-confirm-warning {
            margin-top:1rem; padding:0.75rem 1rem;
            background:var(--amber-50); border-left:3px solid var(--amber-500);
            border-radius:8px; font-size:0.8rem; color:var(--amber-700);
            text-align:left;
        }

        .view-detail-row {
            display:flex; padding:0.85rem 0;
            border-bottom:1px solid var(--slate-100); gap:1rem;
        }
        .view-detail-row:last-child { border-bottom:none; }
        .view-detail-label {
            font-size:0.78rem; font-weight:600; color:var(--slate-500);
            width:140px; flex-shrink:0; display:flex; align-items:center; gap:0.4rem;
        }
        .view-detail-label i { color:var(--primary); font-size:0.75rem; }
        .view-detail-value {
            font-size:0.88rem; color:var(--slate-800); font-weight:600;
            flex:1; word-break:break-word;
        }

        .form-grid { display:grid; grid-template-columns:repeat(2,1fr); gap:1rem; }
        .form-field { display:flex; flex-direction:column; gap:0.35rem; }
        .form-field.full { grid-column:1 / -1; }
        .form-field label {
            font-size:0.78rem; font-weight:600; color:var(--slate-700);
            display:flex; align-items:center; gap:0.3rem;
        }
        .form-field label i { color:var(--primary); font-size:0.7rem; }
        .form-field label .required { color:var(--red-500); }
        .form-field label .optional {
            font-size:0.65rem; color:var(--slate-500); font-weight:500;
            background:var(--slate-100); padding:0.1rem 0.45rem; border-radius:5px;
            margin-left:auto;
        }
        .form-input, .form-select, .form-textarea {
            width:100%; padding:0 12px; border-radius:10px;
            border:1px solid var(--slate-200); background:var(--slate-50);
            color:var(--slate-800); font-size:0.85rem; font-family:inherit;
            outline:none; transition:all 0.2s ease;
        }
        .form-input, .form-select { height:42px; }
        .form-textarea { min-height:80px; padding:10px 12px; resize:vertical; }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            background:#fff; border-color:var(--primary);
            box-shadow:0 0 0 4px rgba(0,126,255,0.12);
        }
        .form-input[readonly] {
            background:var(--slate-100); color:var(--slate-600); cursor:not-allowed;
        }
        .form-help { font-size:0.72rem; color:var(--slate-500); margin-top:2px; }

        .expiry-hint {
            display:none; font-size:0.7rem;
            color:var(--amber-700); background:var(--amber-50);
            padding:0.35rem 0.55rem; border-radius:6px;
            margin-top:0.3rem; border-left:3px solid var(--amber-500);
        }
        .expiry-hint.show { display:block; }

        .unit-manual-wrap { display:none; margin-top:0.4rem; }
        .unit-manual-wrap.show { display:block; }

        @media (max-width:1199.98px) {
            .sa-stats-mini { grid-template-columns:repeat(2,1fr); }
        }
        @media (max-width:991.98px) {
            .sa-content { padding:1.25rem; }
            .sa-table-header { flex-direction:column; align-items:stretch; }
            .sa-header-controls { justify-content:space-between; }
            .sa-table-filters { width:100%; }
            .sa-filter-select,
            .sa-filter-input { flex:1; min-width:0; max-width:none; }
        }
        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.35rem; }
            .form-grid { grid-template-columns:1fr; }
            .view-detail-row { flex-direction:column; gap:0.25rem; }
            .view-detail-label { width:auto; }
        }
        @media (max-width:575.98px) {
            .sa-stats-mini { grid-template-columns:1fr; }
            .sa-modal-footer { flex-direction:column-reverse; }
            .sa-modal-footer .sa-btn { width:100%; justify-content:center; }
            .sa-action-btn::after { display:none; }
            .sa-header-controls { flex-direction:column; align-items:stretch; }
            .sa-scroll-group { justify-content:flex-end; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-pills"></i> Products</h1>
                    <p>Manage all products — medicines, cosmetics, and more.</p>
                </div>
                <button type="button" class="sa-btn sa-btn-primary" onclick="openProductModal()">
                    <i class="fas fa-plus"></i> Add Product
                </button>
            </div>

            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="sa-alert success">
                    <i class="fas fa-circle-check"></i>
                    <span><?= e($_SESSION['flash_success']) ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?= e($_SESSION['flash_error']) ?></span>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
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

            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-pills"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_products) ?></div>
                        <div class="sa-mini-label">Total Products</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-triangle-exclamation"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($low_stock) ?></div>
                        <div class="sa-mini-label">Low Stock</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-times-circle"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($out_of_stock) ?></div>
                        <div class="sa-mini-label">Out of Stock</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div>
                        <div class="sa-mini-value">TSh <?= number_format($total_value) ?></div>
                        <div class="sa-mini-label">Inventory Value</div>
                    </div>
                </div>
            </div>

            <div class="sa-card">
                <!-- ============================================================
                     HEADER — Title + Scroll buttons + Filters (zote kwenye header)
                     ============================================================ -->
                <div class="sa-table-header">
                    <div class="sa-table-title">
                        <div class="sa-table-title-icon"><i class="fas fa-pills"></i></div>
                        <div>
                            <h3>All Products</h3>
                            <p><span id="productCount"><?= number_format(count($products)) ?></span> products found</p>
                        </div>
                    </div>

                    <div class="sa-header-controls">
                        <!-- Scroll buttons — JUU -->
                        <div class="sa-scroll-group" title="Scroll table left/right">
                            <button type="button" class="sa-scroll-btn" onclick="scrollTable(-300)" title="Scroll left">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <button type="button" class="sa-scroll-btn" onclick="scrollTable(300)" title="Scroll right">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>

                        <!-- Filters -->
                        <form method="get" class="sa-table-filters" id="filterForm">
                            <select name="category" class="sa-filter-select" onchange="this.form.submit()">
                                <option value="">All Types</option>
                                <?php foreach ($product_types as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $category_filter === $key ? 'selected' : '' ?>>
                                        <?= e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <select name="stock" class="sa-filter-select" onchange="this.form.submit()">
                                <option value="">All Stock</option>
                                <option value="in"  <?= $stock_filter === 'in'  ? 'selected' : '' ?>>In Stock</option>
                                <option value="low" <?= $stock_filter === 'low' ? 'selected' : '' ?>>Low Stock</option>
                                <option value="out" <?= $stock_filter === 'out' ? 'selected' : '' ?>>Out of Stock</option>
                                <option value="expired" <?= $stock_filter === 'expired' ? 'selected' : '' ?>>Expired</option>
                            </select>
                            <input type="text" name="search" id="searchInput" class="sa-filter-input"
                                   placeholder="Type to search..." value="<?= e($search_filter) ?>"
                                   autocomplete="off">
                            <button type="submit" class="sa-filter-btn" title="Search">
                                <i class="fas fa-search"></i>
                            </button>
                            <?php if ($search_filter || $category_filter || $stock_filter): ?>
                                <a href="<?= APP_URL ?>/admin/products.php" class="sa-filter-btn clear" title="Clear filters">
                                    <i class="fas fa-times"></i>
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <?php if (empty($products)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-pills"></i></div>
                        <h4>No products yet</h4>
                        <p>Start by adding your first product — medicine, cosmetic, or anything else.</p>
                        <button type="button" class="sa-btn sa-btn-primary" onclick="openProductModal()">
                            <i class="fas fa-plus"></i> Add First Product
                        </button>
                    </div>
                <?php else: ?>
                    <div class="sa-table-wrap" id="tableWrap">
                        <table class="sa-table" id="productsTable">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Product</th>
                                    <th>Type</th>
                                    <th>Buying</th>
                                    <th>Selling</th>
                                    <th>Stock</th>
                                    <th>Batch</th>
                                    <th>Expiry</th>
                                    <th style="width:150px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="productsBody">
                                <?php foreach ($products as $i => $p):
                                    $qty = (int)$p['quantity'];
                                    $reorder = (int)$p['reorder_level'];
                                    if ($qty === 0) { $stock_class = 'out'; $stock_label = 'Out of Stock'; }
                                    elseif ($qty <= $reorder) { $stock_class = 'low'; $stock_label = 'Low: ' . $qty; }
                                    else { $stock_class = 'ok'; $stock_label = $qty . ' ' . ($p['unit'] ?? 'pcs'); }
                                    $initial = strtoupper(substr($p['name'] ?? 'P', 0, 1));

                                    $cat_colors = [
                                        'Medicines'=>'blue','Cosmetics'=>'purple','Supplements'=>'green',
                                        'Baby Care'=>'pink','First Aid'=>'red','Sanitizers'=>'green',
                                        'Medical Supplies'=>'amber','Personal Care'=>'purple','Other'=>'gray',
                                    ];
                                    $cat_color = $cat_colors[$p['category'] ?? 'Other'] ?? 'gray';

                                    $expiry_class = '';
                                    $is_expired = false;
                                    if (!empty($p['expiry_date'])) {
                                        $exp_ts = strtotime($p['expiry_date']);
                                        $days_to_exp = (int) ceil(($exp_ts - time()) / 86400);
                                        if ($days_to_exp < 0) { $expiry_class = 'expired'; $is_expired = true; }
                                        elseif ($days_to_exp <= 30) { $expiry_class = 'soon'; }
                                    }
                                ?>
                                    <tr class="<?= $is_expired ? 'expired-row' : '' ?>"
                                        data-name="<?= e($p['name']) ?>"
                                        data-category="<?= e($p['category'] ?? '') ?>"
                                        data-supplier="<?= e($p['supplier'] ?? '') ?>"
                                        data-batch="<?= e($p['batch_number'] ?? '') ?>">
                                        <td style="color:var(--slate-400);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="product-cell">
                                                <div class="product-avatar"><?= $initial ?></div>
                                                <div class="product-info">
                                                    <strong class="product-name"><?= e($p['name']) ?></strong>
                                                    <?php if (!empty($p['supplier'])): ?>
                                                        <small class="product-supplier"><?= e($p['supplier']) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($p['category'])): ?>
                                                <span class="cat-badge <?= $cat_color ?>"><?= e($p['category']) ?></span>
                                            <?php else: ?>
                                                <span style="color:var(--slate-400);">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><div class="price-amount">TSh <?= number_format((float)$p['buying_price']) ?></div></td>
                                        <td><div class="price-amount">TSh <?= number_format((float)$p['selling_price']) ?></div></td>
                                        <td><span class="stock-badge <?= $stock_class ?>"><?= e($stock_label) ?></span></td>
                                        <td>
                                            <?php if (!empty($p['batch_number'])): ?>
                                                <span class="batch-code"><?= e($p['batch_number']) ?></span>
                                            <?php else: ?>
                                                <span style="color:var(--slate-400);font-size:0.8rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($p['expiry_date'])): ?>
                                                <span class="expiry-text <?= $expiry_class ?>">
                                                    <?= date('d M Y', strtotime($p['expiry_date'])) ?>
                                                    <?php if ($is_expired): ?>
                                                        <i class="fas fa-triangle-exclamation" style="margin-left:0.25rem;"></i>
                                                    <?php endif; ?>
                                                </span>
                                            <?php elseif (in_array($p['category'] ?? '', $expiry_optional_types)): ?>
                                                <span style="color:var(--slate-400);font-size:0.75rem;">No expiry</span>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="sa-actions">
                                                <button type="button" class="sa-action-btn view" title="View"
                                                        onclick='viewProduct(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="sa-action-btn edit" title="Edit"
                                                        onclick='openProductModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <button type="button" class="sa-action-btn delete" title="Delete"
                                                        onclick='confirmDelete(<?= (int)$p['id'] ?>, <?= json_encode($p['name'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <!-- ============================================================
         MODAL — Add/Edit Product
         ============================================================ -->
    <div class="sa-modal-backdrop" id="productModal">
        <div class="sa-modal">
            <form method="post" id="productForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="productAction" value="add">
                <input type="hidden" name="id" id="productId" value="0">

                <div class="sa-modal-header">
                    <h3><i class="fas fa-pills"></i> <span id="productModalTitle">Add Product</span></h3>
                    <button type="button" class="sa-modal-close" onclick="closeProductModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="sa-modal-body">
                    <div class="form-grid">

                        <div class="form-field full">
                            <label><i class="fas fa-tag"></i> Product Name <span class="required">*</span></label>
                            <input type="text" name="name" id="pName" class="form-input" required placeholder="e.g., Paracetamol 500mg, Skin Cream, Soap...">
                        </div>

                        <div class="form-field full">
                            <label><i class="fas fa-layer-group"></i> Product Type <span class="required">*</span></label>
                            <select name="category" id="pCategory" class="form-select" required onchange="handleCategoryChange()">
                                <?php foreach ($product_types as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $key === 'Medicines' ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-field full">
                            <label><i class="fas fa-ruler"></i> Unit <span class="required">*</span></label>
                            <select name="unit" id="pUnit" class="form-select" required onchange="handleUnitChange()">
                                <option value="pcs">Pieces (pcs)</option>
                                <option value="box">Box</option>
                                <option value="bottle">Bottle</option>
                                <option value="strip">Strip</option>
                                <option value="pack">Pack</option>
                                <option value="tube">Tube</option>
                                <option value="jar">Jar</option>
                                <option value="sachet">Sachet</option>
                                <option value="sachets">Sachets</option>
                                <option value="kg">Kilogram (kg)</option>
                                <option value="g">Gram (g)</option>
                                <option value="ml">Milliliter (ml)</option>
                                <option value="ltr">Liter (L)</option>
                                <option value="custom">✏️ Custom (type manually)</option>
                            </select>
                            <div class="unit-manual-wrap" id="unitManualWrap">
                                <input type="text" id="pUnitManual" class="form-input" placeholder="Type unit (e.g., roll, pair, dozen)">
                            </div>
                            <span class="form-help" id="unitHelp">Chagua unit. Kama haipo, chagua "Custom" na utype.</span>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-boxes-stacked"></i> Quantity <span class="required">*</span></label>
                            <input type="number" name="quantity" id="pQty" class="form-input" min="0" value="0" required>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-bell"></i> Reorder Level <span class="required">*</span></label>
                            <input type="number" name="reorder_level" id="pReorder" class="form-input" min="0" value="10" required>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-money-bill"></i> Buying Price (TSh) <span class="required">*</span></label>
                            <input type="number" name="buying_price" id="pBuying" class="form-input" min="0" step="0.01" value="0" required>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-money-bill-wave"></i> Selling Price (TSh) <span class="required">*</span></label>
                            <input type="number" name="selling_price" id="pSelling" class="form-input" min="0" step="0.01" value="0" required>
                        </div>

                        <div class="form-field full">
                            <label><i class="fas fa-truck"></i> Supplier</label>
                            <input type="text" name="supplier" id="pSupplier" class="form-input" placeholder="e.g., GSK Tanzania">
                        </div>

                        <div class="form-field">
                            <label>
                                <i class="fas fa-calendar-xmark"></i> Expiry Date
                                <span class="required" id="expiryRequired">*</span>
                                <span class="optional" id="expiryOptional" style="display:none;">Optional</span>
                            </label>
                            <input type="date" name="expiry_date" id="pExpiry" class="form-input">
                            <div class="expiry-hint" id="expiryHint">
                                <i class="fas fa-info-circle"></i> Cosmetics/products hizi hazihitaji expiry date. Acha wazi kama haina.
                            </div>
                        </div>

                        <div class="form-field">
                            <label>
                                <i class="fas fa-hashtag"></i> Batch Number
                                <span style="font-size:0.65rem;color:var(--green-600);font-weight:600;background:var(--green-50);padding:0.15rem 0.5rem;border-radius:6px;margin-left:auto;">AUTO</span>
                            </label>
                            <input type="text" name="batch_number" id="pBatch" class="form-input" readonly
                                   placeholder="Auto-generated">
                            <span class="form-help" id="batchHelp">
                                Auto-generated kwa pharmacy yako. Acha wazi ili itengenezwe.
                            </span>
                        </div>

                    </div>
                </div>

                <div class="sa-modal-footer">
                    <button type="button" class="sa-btn sa-btn-ghost" onclick="closeProductModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="sa-btn sa-btn-primary">
                        <i class="fas fa-save"></i> Save Product
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================
         MODAL — View Product Details
         ============================================================ -->
    <div class="sa-modal-backdrop" id="viewModal">
        <div class="sa-modal">
            <div class="sa-modal-header">
                <h3><i class="fas fa-eye"></i> Product Details</h3>
                <button type="button" class="sa-modal-close" onclick="closeViewModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="sa-modal-body" id="viewModalBody"></div>
            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closeViewModal()">
                    <i class="fas fa-times"></i> Close
                </button>
                <button type="button" class="sa-btn sa-btn-primary" id="viewEditBtn">
                    <i class="fas fa-pen"></i> Edit Product
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================
         MODAL — Delete Confirmation
         ============================================================ -->
    <div class="sa-modal-backdrop" id="deleteModal">
        <div class="sa-modal small">
            <div class="sa-modal-header danger">
                <h3><i class="fas fa-triangle-exclamation"></i> Delete Product</h3>
                <button type="button" class="sa-modal-close" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="sa-modal-body">
                <div class="delete-confirm-body">
                    <div class="delete-confirm-icon">
                        <i class="fas fa-trash-can"></i>
                    </div>
                    <div class="delete-confirm-title">Are you sure?</div>
                    <div class="delete-confirm-text">
                        You are about to delete <strong id="deleteProductName">—</strong> from your inventory.
                    </div>
                    <div class="delete-confirm-warning">
                        <i class="fas fa-info-circle"></i>
                        <strong>Warning:</strong> This action cannot be undone. The product and all its data will be permanently removed.
                    </div>
                </div>
            </div>
            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="sa-btn sa-btn-danger" id="confirmDeleteBtn">
                    <i class="fas fa-trash-can"></i> Yes, Delete Product
                </button>
            </div>
        </div>
    </div>

    <form id="deleteProductForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteProductId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const EXPIRY_OPTIONAL_TYPES = <?= json_encode($expiry_optional_types) ?>;
        const CAT_COLORS = {
            'Medicines':'blue','Cosmetics':'purple','Supplements':'green','Baby Care':'pink',
            'First Aid':'red','Sanitizers':'green','Medical Supplies':'amber',
            'Personal Care':'purple','Other':'gray'
        };
        const UNIT_OPTIONS = ['pcs','box','bottle','strip','pack','tube','jar','sachet','sachets','kg','g','ml','ltr'];

        // Category change
        function handleCategoryChange() {
            const cat = document.getElementById('pCategory').value;
            const expiryInput = document.getElementById('pExpiry');
            const requiredMark = document.getElementById('expiryRequired');
            const optionalMark = document.getElementById('expiryOptional');
            const hint = document.getElementById('expiryHint');

            if (EXPIRY_OPTIONAL_TYPES.includes(cat)) {
                expiryInput.removeAttribute('required');
                requiredMark.style.display = 'none';
                optionalMark.style.display = 'inline-block';
                hint.classList.add('show');
            } else {
                expiryInput.setAttribute('required', 'required');
                requiredMark.style.display = 'inline';
                optionalMark.style.display = 'none';
                hint.classList.remove('show');
            }
        }

        // Unit change
        function handleUnitChange() {
            const val = document.getElementById('pUnit').value;
            const wrap = document.getElementById('unitManualWrap');
            const manual = document.getElementById('pUnitManual');
            const help = document.getElementById('unitHelp');

            if (val === 'custom') {
                wrap.classList.add('show');
                manual.setAttribute('required', 'required');
                manual.focus();
                help.textContent = 'Andika unit yako hapa.';
            } else {
                wrap.classList.remove('show');
                manual.removeAttribute('required');
                manual.value = '';
                help.textContent = 'Chagua unit. Kama haipo, chagua "Custom" na utype.';
            }
        }

        // Add/Edit Modal
        function openProductModal(product) {
            const modal = document.getElementById('productModal');
            const title = document.getElementById('productModalTitle');
            const action = document.getElementById('productAction');
            const form = document.getElementById('productForm');
            const batchField = document.getElementById('pBatch');
            const batchHelp = document.getElementById('batchHelp');

            if (product && product.id) {
                title.textContent = 'Edit Product';
                action.value = 'edit';
                document.getElementById('productId').value = product.id;
                document.getElementById('pName').value = product.name || '';
                document.getElementById('pCategory').value = product.category || 'Medicines';
                document.getElementById('pQty').value = product.quantity || 0;
                document.getElementById('pReorder').value = product.reorder_level || 10;
                document.getElementById('pBuying').value = product.buying_price || 0;
                document.getElementById('pSelling').value = product.selling_price || 0;
                document.getElementById('pSupplier').value = product.supplier || '';
                document.getElementById('pExpiry').value = product.expiry_date || '';
                document.getElementById('pBatch').value = product.batch_number || '';

                const unitSel = document.getElementById('pUnit');
                const unitManual = document.getElementById('pUnitManual');
                const unitWrap = document.getElementById('unitManualWrap');
                const unit = product.unit || 'pcs';
                if (UNIT_OPTIONS.includes(unit)) {
                    unitSel.value = unit;
                    unitWrap.classList.remove('show');
                    unitManual.removeAttribute('required');
                    unitManual.value = '';
                } else {
                    unitSel.value = 'custom';
                    unitWrap.classList.add('show');
                    unitManual.value = unit;
                }

                batchField.setAttribute('readonly', true);
                batchHelp.textContent = 'Batch number haibadiliki kwa bidhaa iliyopo.';
            } else {
                title.textContent = 'Add Product';
                action.value = 'add';
                form.reset();
                document.getElementById('productId').value = 0;
                document.getElementById('pCategory').value = 'Medicines';
                document.getElementById('pUnit').value = 'pcs';
                document.getElementById('unitManualWrap').classList.remove('show');
                document.getElementById('pQty').value = 0;
                document.getElementById('pReorder').value = 10;
                document.getElementById('pBuying').value = 0;
                document.getElementById('pSelling').value = 0;
                document.getElementById('pBatch').value = '';
                batchField.setAttribute('readonly', true);
                batchHelp.textContent = 'Auto-generated kwa pharmacy yako. Acha wazi ili itengenezwe.';
            }

            handleCategoryChange();
            modal.classList.add('active');
        }
        function closeProductModal() {
            document.getElementById('productModal').classList.remove('active');
        }
        document.getElementById('productModal').addEventListener('click', function(e) {
            if (e.target === this) closeProductModal();
        });

        // View Modal
        function viewProduct(p) {
            const body = document.getElementById('viewModalBody');
            const catColor = CAT_COLORS[p.category] || 'gray';

            let expiryHtml = '—';
            if (p.expiry_date) {
                const expTs = new Date(p.expiry_date).getTime();
                const days = Math.ceil((expTs - Date.now()) / 86400000);
                let cls = 'expiry-text';
                if (days < 0) cls += ' expired';
                else if (days <= 30) cls += ' soon';
                expiryHtml = `<span class="${cls}">${formatDate(p.expiry_date)}</span>`;
                if (days < 0) expiryHtml += ` <span style="color:var(--red-600);font-weight:600;">(Expired ${Math.abs(days)}d ago)</span>`;
                else if (days <= 30) expiryHtml += ` <span style="color:var(--amber-600);font-weight:600;">(Expires in ${days}d)</span>`;
            } else if (EXPIRY_OPTIONAL_TYPES.includes(p.category)) {
                expiryHtml = '<span style="color:var(--slate-400);">No expiry</span>';
            }

            const qty = parseInt(p.quantity) || 0;
            const reorder = parseInt(p.reorder_level) || 0;
            let stockClass, stockLabel;
            if (qty === 0) { stockClass = 'out'; stockLabel = 'Out of Stock'; }
            else if (qty <= reorder) { stockClass = 'low'; stockLabel = 'Low Stock (' + qty + ')'; }
            else { stockClass = 'ok'; stockLabel = 'In Stock (' + qty + ' ' + (p.unit || 'pcs') + ')'; }

            body.innerHTML = `
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-tag"></i> Product Name</div>
                    <div class="view-detail-value">${escapeHtml(p.name || '—')}</div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-layer-group"></i> Product Type</div>
                    <div class="view-detail-value"><span class="cat-badge ${catColor}">${escapeHtml(p.category || '—')}</span></div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-ruler"></i> Unit</div>
                    <div class="view-detail-value">${escapeHtml(p.unit || '—')}</div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-boxes-stacked"></i> Quantity</div>
                    <div class="view-detail-value">${qty}</div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-bell"></i> Reorder Level</div>
                    <div class="view-detail-value">${reorder}</div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-money-bill"></i> Buying Price</div>
                    <div class="view-detail-value">TSh ${Number(p.buying_price).toLocaleString()}</div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-money-bill-wave"></i> Selling Price</div>
                    <div class="view-detail-value">TSh ${Number(p.selling_price).toLocaleString()}</div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-truck"></i> Supplier</div>
                    <div class="view-detail-value">${escapeHtml(p.supplier || '—')}</div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-hashtag"></i> Batch Number</div>
                    <div class="view-detail-value">${p.batch_number ? `<span class="batch-code">${escapeHtml(p.batch_number)}</span>` : '—'}</div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-calendar-xmark"></i> Expiry Date</div>
                    <div class="view-detail-value">${expiryHtml}</div>
                </div>
                <div class="view-detail-row">
                    <div class="view-detail-label"><i class="fas fa-circle-info"></i> Stock Status</div>
                    <div class="view-detail-value"><span class="stock-badge ${stockClass}">${escapeHtml(stockLabel)}</span></div>
                </div>
            `;
            document.getElementById('viewEditBtn').onclick = function() {
                closeViewModal();
                openProductModal(p);
            };
            document.getElementById('viewModal').classList.add('active');
        }
        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('active');
        }
        document.getElementById('viewModal').addEventListener('click', function(e) {
            if (e.target === this) closeViewModal();
        });

        function formatDate(dateStr) {
            const d = new Date(dateStr);
            const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            return d.getDate().toString().padStart(2,'0') + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
        }
        function escapeHtml(s) {
            if (s === null || s === undefined) return '';
            return String(s).replace(/[&<>"']/g, c => ({
                '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
            }[c]));
        }

        // Delete confirmation
        let pendingDeleteId = null;
        function confirmDelete(id, name) {
            pendingDeleteId = id;
            document.getElementById('deleteProductName').textContent = name;
            document.getElementById('deleteModal').classList.add('active');
        }
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            pendingDeleteId = null;
        }
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteModal();
        });
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (pendingDeleteId === null) return;
            document.getElementById('deleteProductId').value = pendingDeleteId;
            document.getElementById('deleteProductForm').submit();
        });

        // Scroll buttons
        function scrollTable(delta) {
            const wrap = document.getElementById('tableWrap');
            if (wrap) wrap.scrollBy({ left: delta, behavior: 'smooth' });
        }

        // Live search + highlight
        const searchInput = document.getElementById('searchInput');
        const productsBody = document.getElementById('productsBody');
        const productCountEl = document.getElementById('productCount');

        const originalRows = new Map();
        if (productsBody) {
            document.querySelectorAll('#productsBody tr').forEach(tr => {
                originalRows.set(tr, tr.innerHTML);
            });
        }

        let searchTimer = null;
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const q = this.value.trim().toLowerCase();
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => filterRows(q), 120);
            });
        }

        function filterRows(query) {
            if (!productsBody) return;
            const rows = Array.from(productsBody.querySelectorAll('tr'));
            let visibleCount = 0;

            rows.forEach(tr => {
                const name = (tr.dataset.name || '').toLowerCase();
                const category = (tr.dataset.category || '').toLowerCase();
                const supplier = (tr.dataset.supplier || '').toLowerCase();
                const batch = (tr.dataset.batch || '').toLowerCase();

                const match = query === '' ||
                              name.includes(query) ||
                              category.includes(query) ||
                              supplier.includes(query) ||
                              batch.includes(query);

                if (match) {
                    tr.style.display = '';
                    visibleCount++;
                    if (originalRows.has(tr)) tr.innerHTML = originalRows.get(tr);
                    if (query !== '') highlightInRow(tr, query);
                } else {
                    tr.style.display = 'none';
                }
            });

            if (productCountEl) productCountEl.textContent = visibleCount;

            let noResults = document.getElementById('noResultsMsg');
            if (visibleCount === 0 && query !== '') {
                if (!noResults) {
                    noResults = document.createElement('div');
                    noResults.id = 'noResultsMsg';
                    noResults.className = 'sa-empty';
                    noResults.style.padding = '2rem';
                    noResults.innerHTML = `
                        <div class="sa-empty-icon"><i class="fas fa-search"></i></div>
                        <h4>No products match "${escapeHtml(query)}"</h4>
                        <p>Try a different search term.</p>
                    `;
                    document.getElementById('tableWrap').appendChild(noResults);
                }
            } else if (noResults) {
                noResults.remove();
            }
        }

        function highlightInRow(tr, query) {
            const targets = tr.querySelectorAll('.product-name, .product-supplier, .batch-code, .cat-badge');
            targets.forEach(el => {
                const original = el.textContent;
                const lower = original.toLowerCase();
                const idx = lower.indexOf(query);
                if (idx === -1) return;
                const before = original.slice(0, idx);
                const match  = original.slice(idx, idx + query.length);
                const after  = original.slice(idx + query.length);
                el.innerHTML = escapeHtml(before) + '<mark>' + escapeHtml(match) + '</mark>' + escapeHtml(after);
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeProductModal();
                closeViewModal();
                closeDeleteModal();
            }
        });

        if (searchInput && searchInput.value) {
            searchInput.focus();
            searchInput.select();
        }
    </script>

</body>
</html>