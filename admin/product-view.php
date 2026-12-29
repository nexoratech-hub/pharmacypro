<?php
// ================================================================
// FILE: admin/product-view.php
// View Product + Batches — PROFESSIONAL GREEN THEME + DARK MODE
// ✅ Product header (hero banner)
// ✅ Stats cards: quantity, batches, buying, selling, profit
// ✅ Batches list — kila batch na details zake
// ✅ Expiry status (days left + date)
// ✅ Actions: Edit (link), Delete (modal), Back
// ✅ Green theme (#05472A) + Dark mode
// ✅ Responsive
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Product Details';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy_code = $current_user['pharmacy_code'] ?? 'PHARM';

// ── Get product name from URL ──────────────────────────────
$product_name = trim($_GET['name'] ?? '');
$product_id = (int) ($_GET['id'] ?? 0);

if ($product_name === '' && $product_id <= 0) {
    $_SESSION['flash_error'] = 'Invalid product.';
    redirect(APP_URL . '/admin/products.php');
}

// ── Fetch product(s) ───────────────────────────────────────
$batches = [];

if ($product_name !== '') {
    // Fetch all batches by name
    $batches = DB::all("
        SELECT * FROM products
        WHERE pharmacy_id = ? AND name = ?
        ORDER BY expiry_date ASC, id ASC
    ", [$pharmacy_id, $product_name]);

    if (empty($batches)) {
        $_SESSION['flash_error'] = 'Product not found.';
        redirect(APP_URL . '/admin/products.php');
    }
} else {
    // Fetch by ID
    $p = DB::one("SELECT * FROM products WHERE id = ? AND pharmacy_id = ?", [$product_id, $pharmacy_id]);
    if (!$p) {
        $_SESSION['flash_error'] = 'Product not found.';
        redirect(APP_URL . '/admin/products.php');
    }
    $product_name = $p['name'];
    $batches = DB::all("
        SELECT * FROM products
        WHERE pharmacy_id = ? AND name = ?
        ORDER BY expiry_date ASC, id ASC
    ", [$pharmacy_id, $product_name]);
}

// ── Product info (from first batch) ────────────────────────
$product = $batches[0];
$category = $product['category'] ?? 'Other';
$unit = $product['unit'] ?? 'pcs';
$buying_price = (float)$product['buying_price'];
$selling_price = (float)$product['selling_price'];
$reorder_level = (int)$product['reorder_level'];
$supplier = $product['supplier'] ?? '';

// ── Category icons ─────────────────────────────────────────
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
$icon_class = $category_icons[$category] ?? 'fa-box';
$is_medicine = ($category === 'Medicines');

// ── Category colors ────────────────────────────────────────
$cat_colors = [
    'Medicines'=>'blue','Cosmetics'=>'purple','Supplements'=>'green',
    'Baby Care'=>'pink','First Aid'=>'red','Sanitizers'=>'green',
    'Medical Supplies'=>'amber','Personal Care'=>'purple','Other'=>'gray',
];
$cat_color = $cat_colors[$category] ?? 'gray';

// ── Calculate totals ───────────────────────────────────────
$total_quantity = 0;
$total_buying_value = 0;
$total_selling_value = 0;
$expired_count = 0;
$expiring_soon_count = 0;
$earliest_expiry = null;
$latest_expiry = null;

foreach ($batches as $b) {
    $total_quantity += (int)$b['quantity'];
    $total_buying_value += ((int)$b['quantity'] * $buying_price);
    $total_selling_value += ((int)$b['quantity'] * $selling_price);

    if (!empty($b['expiry_date'])) {
        $exp_ts = strtotime($b['expiry_date']);
        $days = (int) ceil(($exp_ts - time()) / 86400);

        if ($days < 0) $expired_count++;
        elseif ($days <= 30) $expiring_soon_count++;

        if ($earliest_expiry === null || $exp_ts < strtotime($earliest_expiry)) {
            $earliest_expiry = $b['expiry_date'];
        }
        if ($latest_expiry === null || $exp_ts > strtotime($latest_expiry)) {
            $latest_expiry = $b['expiry_date'];
        }
    }
}

$total_profit = $total_selling_value - $total_buying_value;
$margin = $total_buying_value > 0 ? (($total_profit / $total_buying_value) * 100) : 0;
$batch_count = count($batches);

// ── Stock status ───────────────────────────────────────────
if ($total_quantity === 0) {
    $stock_class = 'out';
    $stock_label = 'Out of Stock';
    $stock_icon = 'fa-times-circle';
} elseif ($total_quantity <= $reorder_level) {
    $stock_class = 'low';
    $stock_label = 'Low Stock';
    $stock_icon = 'fa-triangle-exclamation';
} else {
    $stock_class = 'ok';
    $stock_label = 'In Stock';
    $stock_icon = 'fa-circle-check';
}

// ── Expiry status (earliest) ───────────────────────────────
$expiry_status = 'none';
$expiry_days = 0;
$expiry_label = '';
$expiry_date_label = '';
$expiry_class = '';
if ($earliest_expiry) {
    $exp_ts = strtotime($earliest_expiry);
    $expiry_days = (int) ceil(($exp_ts - time()) / 86400);
    $expiry_date_label = date('d M Y', $exp_ts);

    if ($expiry_days < 0) {
        $expiry_status = 'expired';
        $expiry_class = 'expired';
        $expiry_label = 'Expired ' . abs($expiry_days) . ' days ago';
    } elseif ($expiry_days <= 30) {
        $expiry_status = 'soon';
        $expiry_class = 'soon';
        $expiry_label = 'Expires in ' . $expiry_days . ' days';
    } else {
        $expiry_status = 'ok';
        $expiry_class = 'ok';
        $expiry_label = $expiry_days . ' days left';
    }
}

// ── Initial ────────────────────────────────────────────────
$initial = strtoupper(substr($product_name, 0, 1));

// ── Handle Delete (POST) ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/admin/product-view.php?name=' . urlencode($product_name));
    }

    $action = post('action', '');

    if ($action === 'delete') {
        try {
            DB::run("DELETE FROM products WHERE pharmacy_id = ? AND name = ?", [$pharmacy_id, $product_name]);
            $_SESSION['flash_success'] = "Product '{$product_name}' and all its batches deleted.";
            redirect(APP_URL . '/admin/products.php');
        } catch (Exception $e) {
            error_log("Delete product error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to delete product: ' . $e->getMessage();
            redirect(APP_URL . '/admin/product-view.php?name=' . urlencode($product_name));
        }
    }
}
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
        .sa-content { padding:1.75rem; max-width:1400px; margin:0 auto; width:100%; }

        /* PAGE HEADER */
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

        /* HERO BANNER */
        .hero-banner {
            position:relative;
            background:linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%);
            border-radius:20px;
            padding:1.75rem 2rem;
            margin-bottom:1.5rem;
            color:#fff;
            overflow:hidden;
            box-shadow:0 12px 32px -8px rgba(5,71,42,0.5);
        }
        .hero-banner::before {
            content:'';
            position:absolute;
            inset:0;
            background:
                radial-gradient(circle at 15% 20%, rgba(16,185,129,0.3), transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(52,211,153,0.25), transparent 45%);
            pointer-events:none;
        }
        .hero-banner::after {
            content:'';
            position:absolute;
            top:-50%; right:-10%;
            width:400px; height:400px;
            border-radius:50%;
            background:radial-gradient(circle, rgba(16,185,129,0.15), transparent 70%);
            pointer-events:none;
        }
        .hero-content {
            position:relative;
            z-index:2;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1.5rem;
            flex-wrap:wrap;
        }
        .hero-left {
            display:flex;
            align-items:center;
            gap:1rem;
            min-width:0;
        }
        .hero-avatar {
            width:64px; height:64px;
            border-radius:16px;
            background:rgba(255,255,255,0.2);
            border:2px solid rgba(255,255,255,0.35);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.5rem;
            color:#fff;
            flex-shrink:0;
            backdrop-filter:blur(10px);
        }
        .hero-text { min-width:0; }
        .hero-text h1 {
            font-size:1.5rem;
            font-weight:800;
            color:#fff;
            letter-spacing:-0.02em;
            margin:0 0 0.35rem;
            line-height:1.2;
            word-break:break-word;
        }
        .hero-text p {
            font-size:0.85rem;
            color:rgba(255,255,255,0.85);
            margin:0;
            display:flex;
            align-items:center;
            gap:0.5rem;
            flex-wrap:wrap;
        }
        .hero-badges {
            display:flex;
            gap:0.5rem;
            flex-wrap:wrap;
            margin-top:0.6rem;
        }
        .hero-badge {
            display:inline-flex;
            align-items:center;
            gap:0.35rem;
            padding:0.28rem 0.7rem;
            border-radius:20px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            font-size:0.7rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.04em;
            color:#fff;
        }
        .hero-badge.ok      { background:rgba(16,185,129,0.3); border-color:rgba(16,185,129,0.6); }
        .hero-badge.low     { background:rgba(245,158,11,0.3); border-color:rgba(245,158,11,0.6); }
        .hero-badge.out     { background:rgba(239,68,68,0.3);  border-color:rgba(239,68,68,0.6); }
        .hero-badge.expired { background:rgba(239,68,68,0.35); border-color:rgba(239,68,68,0.7); }
        .hero-badge.soon    { background:rgba(245,158,11,0.35); border-color:rgba(245,158,11,0.7); }

        .hero-right {
            display:flex;
            align-items:center;
            gap:0.6rem;
            flex-wrap:wrap;
        }
        .hero-btn {
            display:inline-flex;
            align-items:center;
            gap:0.5rem;
            padding:0.65rem 1.15rem;
            border-radius:10px;
            background:rgba(255,255,255,0.15);
            border:1px solid rgba(255,255,255,0.3);
            color:#fff;
            font-size:0.82rem;
            font-weight:700;
            text-decoration:none;
            transition:all 0.25s ease;
            backdrop-filter:blur(10px);
            cursor:pointer;
            font-family:inherit;
        }
        .hero-btn:hover {
            background:rgba(255,255,255,0.28);
            color:#fff;
            transform:translateY(-2px);
            box-shadow:0 6px 16px rgba(0,0,0,0.2);
        }
        .hero-btn.danger {
            background:rgba(239,68,68,0.3);
            border-color:rgba(239,68,68,0.5);
        }
        .hero-btn.danger:hover {
            background:rgba(239,68,68,0.5);
            border-color:rgba(239,68,68,0.7);
        }

        /* STATS CARDS */
        .stats-grid {
            display:grid;
            grid-template-columns:repeat(4, 1fr);
            gap:1rem;
            margin-bottom:1.5rem;
        }
        @media (max-width:1199.98px) {
            .stats-grid { grid-template-columns:repeat(2, 1fr); }
        }
        @media (max-width:575.98px) {
            .stats-grid { grid-template-columns:1fr; }
        }

        .stat-card {
            position:relative;
            background:var(--bg-card);
            border-radius:14px;
            padding:1.1rem 1.15rem;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            display:flex;
            flex-direction:column;
            gap:0.4rem;
            transition:all 0.25s ease;
            overflow:hidden;
        }
        .stat-card::before {
            content:'';
            position:absolute;
            top:0; left:0;
            width:100%; height:3px;
            opacity:0;
            transition:opacity 0.25s ease;
        }
        .stat-card:hover {
            transform:translateY(-3px);
            box-shadow:0 8px 24px rgba(15,23,42,0.1);
        }
        .stat-card:hover::before { opacity:1; }

        .stat-card.green::before { background:linear-gradient(90deg, #10B981, #059669); }
        .stat-card.blue::before { background:linear-gradient(90deg, #05472A, #10B981); }
        .stat-card.amber::before { background:linear-gradient(90deg, #F59E0B, #D97706); }
        .stat-card.red::before { background:linear-gradient(90deg, #EF4444, #DC2626); }
        .stat-card.purple::before { background:linear-gradient(90deg, #7C3AED, #A78BFA); }

        .stat-icon {
            width:38px; height:38px;
            border-radius:10px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.95rem;
            flex-shrink:0;
        }
        .stat-icon.green  { background:var(--green-50);  color:var(--green-700); }
        .stat-icon.blue   { background:var(--green-50);  color:var(--primary); }
        .stat-icon.amber  { background:var(--amber-50);  color:var(--amber-600); }
        .stat-icon.red    { background:var(--red-50);    color:var(--red-600); }
        .stat-icon.purple { background:var(--purple-50); color:var(--purple-600); }

        body.dark-mode .stat-icon.green  { color:#6EE7B7; }
        body.dark-mode .stat-icon.blue   { color:#6EE7B7; }
        body.dark-mode .stat-icon.amber  { color:#FBBF24; }
        body.dark-mode .stat-icon.red    { color:#FCA5A5; }
        body.dark-mode .stat-icon.purple { color:#A78BFA; }

        .stat-value {
            font-size:1.25rem;
            font-weight:800;
            color:var(--text-primary);
            line-height:1.1;
            letter-spacing:-0.02em;
            font-variant-numeric:tabular-nums;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .stat-label {
            font-size:0.68rem;
            color:var(--text-secondary);
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:0.03em;
        }
        .stat-sub {
            font-size:0.7rem;
            color:var(--text-muted);
            font-weight:500;
        }

        /* CARD */
        .sa-card {
            background:var(--bg-card);
            border-radius:16px;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            overflow:hidden;
            margin-bottom:1.5rem;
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

        /* PRODUCT INFO CARD */
        .info-grid {
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:1rem;
        }
        @media (max-width:767.98px) {
            .info-grid { grid-template-columns:1fr; }
        }
        .info-item {
            padding:0.85rem 1rem;
            background:var(--slate-50);
            border-radius:10px;
            display:flex;
            align-items:center;
            gap:0.75rem;
        }
        body.dark-mode .info-item { background:#0F172A; }
        .info-item-icon {
            width:38px; height:38px;
            border-radius:10px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.95rem;
            flex-shrink:0;
            background:var(--green-50);
            color:var(--primary);
        }
        body.dark-mode .info-item-icon { color:#6EE7B7; }
        .info-item-body { min-width:0; flex:1; }
        .info-item-label {
            font-size:0.65rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.04em;
            color:var(--text-secondary);
            margin-bottom:0.15rem;
        }
        .info-item-value {
            font-size:0.9rem;
            font-weight:700;
            color:var(--text-primary);
            word-break:break-word;
        }
        .info-item-value.mono {
            font-family:'Courier New', monospace;
            font-size:0.85rem;
        }

        /* BATCHES TABLE */
        .batches-table-wrap {
            overflow-x:auto;
            border-radius:12px;
            border:1px solid var(--border-color);
            background:var(--bg-card);
        }
        .batches-table {
            width:100%;
            border-collapse:separate;
            border-spacing:0;
            font-size:0.85rem;
            min-width:700px;
        }
        .batches-table thead {
            background:var(--slate-50);
        }
        body.dark-mode .batches-table thead { background:#0F172A; }
        .batches-table th {
            text-align:left;
            padding:0.75rem 1rem;
            font-size:0.68rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.05em;
            color:var(--text-secondary);
            border-bottom:2px solid var(--green-500);
            white-space:nowrap;
        }
        .batches-table td {
            padding:0.95rem 1rem;
            border-bottom:1px solid var(--border-color);
            vertical-align:middle;
        }
        .batches-table tbody tr:last-child td {
            border-bottom:none;
        }
        .batches-table tbody tr:hover td {
            background:var(--green-50);
        }
        body.dark-mode .batches-table tbody tr:hover td {
            background:rgba(16,185,129,0.08);
        }

        .batch-number-cell {
            display:inline-flex;
            align-items:center;
            gap:0.4rem;
            font-family:'Courier New', monospace;
            font-weight:700;
            font-size:0.78rem;
            padding:0.25rem 0.6rem;
            background:var(--slate-100);
            border-radius:6px;
            white-space:nowrap;
        }
        .batch-index {
            width:24px; height:24px;
            border-radius:50%;
            background:var(--green-500);
            color:#fff;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            font-size:0.65rem;
            font-weight:800;
            font-family:'Inter', sans-serif;
            flex-shrink:0;
        }

        .qty-badge {
            display:inline-flex;
            align-items:center;
            gap:0.35rem;
            padding:0.28rem 0.7rem;
            border-radius:16px;
            font-size:0.78rem;
            font-weight:800;
            border:1px solid transparent;
            white-space:nowrap;
            font-variant-numeric:tabular-nums;
        }
        .qty-badge.ok  { background:var(--green-50); color:var(--green-700); border-color:var(--green-200); }
        .qty-badge.low { background:var(--amber-50); color:var(--amber-700); border-color:#FDE68A; }
        .qty-badge.out { background:var(--red-50);   color:var(--red-600);   border-color:var(--red-200); }
        body.dark-mode .qty-badge.ok  { color:#6EE7B7; }
        body.dark-mode .qty-badge.low { color:#FBBF24; }
        body.dark-mode .qty-badge.out { color:#FCA5A5; }

        .expiry-cell {
            display:flex;
            flex-direction:column;
            gap:0.2rem;
            line-height:1.2;
        }
        .expiry-days {
            font-size:0.72rem;
            font-weight:800;
            text-transform:uppercase;
            letter-spacing:0.03em;
        }
        .expiry-days.ok      { color:var(--green-700); }
        .expiry-days.soon    { color:var(--amber-600); }
        .expiry-days.expired { color:var(--red-600); }
        body.dark-mode .expiry-days.ok      { color:#6EE7B7; }
        body.dark-mode .expiry-days.soon    { color:#FBBF24; }
        body.dark-mode .expiry-days.expired { color:#FCA5A5; }
        .expiry-date {
            font-size:0.75rem;
            font-weight:600;
            color:var(--text-secondary);
        }
        .expiry-days i {
            font-size:0.65rem;
            margin-right:0.2rem;
        }

        /* DELETE MODAL */
        .sa-modal-backdrop {
            position:fixed; inset:0; background:rgba(15,23,42,0.55);
            backdrop-filter:blur(4px); z-index:2000; display:none;
            align-items:center; justify-content:center; padding:1rem;
        }
        .sa-modal-backdrop.active { display:flex; }
        .sa-modal {
            background:var(--bg-card); border-radius:18px; width:100%; max-width:460px;
            box-shadow:0 25px 50px -12px rgba(0,0,0,0.4);
            animation:modalIn 0.3s cubic-bezier(0.16,1,0.3,1);
            overflow:hidden;
        }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.95) translateY(20px); }
            to   { opacity:1; transform:scale(1) translateY(0); }
        }
        .sa-modal-header {
            padding:1.15rem 1.35rem;
            background:linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            color:#fff;
            display:flex; align-items:center; justify-content:space-between; gap:1rem;
        }
        .sa-modal-header h3 {
            font-size:1.05rem; font-weight:700; margin:0;
            display:flex; align-items:center; gap:0.5rem;
        }
        .sa-modal-close {
            background:rgba(255,255,255,0.2); border:1px solid rgba(255,255,255,0.3);
            width:30px; height:30px; border-radius:8px; color:#fff;
            cursor:pointer; display:flex; align-items:center; justify-content:center;
            transition:all 0.2s ease;
        }
        .sa-modal-close:hover { background:rgba(255,255,255,0.3); }
        .sa-modal-body { padding:1.35rem; text-align:center; }
        .delete-confirm-icon {
            width:64px; height:64px; border-radius:50%;
            background:var(--red-50); color:var(--red-600);
            display:flex; align-items:center; justify-content:center;
            font-size:1.8rem; margin:0 auto 1rem;
            animation:pulseIcon 1.5s ease-in-out infinite;
        }
        body.dark-mode .delete-confirm-icon { color:#FCA5A5; }
        @keyframes pulseIcon {
            0%, 100% { transform:scale(1); box-shadow:0 0 0 0 rgba(239,68,68,0.4); }
            50%      { transform:scale(1.05); box-shadow:0 0 0 12px rgba(239,68,68,0); }
        }
        .delete-confirm-title {
            font-size:1.05rem; font-weight:800; color:var(--text-primary); margin-bottom:0.5rem;
        }
        .delete-confirm-text {
            font-size:0.85rem; color:var(--text-secondary); line-height:1.5;
        }
        .delete-confirm-text strong { color:var(--red-600); font-weight:700; }
        body.dark-mode .delete-confirm-text strong { color:#FCA5A5; }
        .delete-confirm-warning {
            margin-top:1rem; padding:0.65rem 0.85rem;
            background:var(--amber-50); border-left:3px solid var(--amber-500);
            border-radius:8px; font-size:0.78rem; color:var(--amber-700);
            text-align:left;
        }
        body.dark-mode .delete-confirm-warning { color:#FBBF24; }
        .sa-modal-footer {
            padding:0.9rem 1.35rem; border-top:1px solid var(--border-color);
            background:var(--slate-50); display:flex; justify-content:flex-end; gap:0.6rem;
        }
        body.dark-mode .sa-modal-footer { background:#0F172A; }

        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.3rem; }
            .hero-banner { padding:1.25rem 1.25rem; }
            .hero-text h1 { font-size:1.2rem; }
            .hero-avatar { width:52px; height:52px; font-size:1.25rem; }
            .hero-content { flex-direction:column; align-items:flex-start; }
            .hero-right { width:100%; }
            .hero-right .hero-btn { flex:1; justify-content:center; }
            .info-grid { grid-template-columns:1fr; }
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
                    <h1><i class="fas fa-eye"></i> Product Details</h1>
                    <p>View product information and all its batches.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/products.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Products
                </a>
            </div>

            <!-- Flash messages -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="sa-alert success" style="padding:0.9rem 1.1rem;border-radius:14px;margin-bottom:1.25rem;font-size:0.9rem;font-weight:500;display:flex;align-items:center;gap:0.7rem;background:var(--green-50);color:var(--green-700);border-left:4px solid var(--green-500);">
                    <i class="fas fa-circle-check"></i>
                    <span><?= e($_SESSION['flash_success']) ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <!-- HERO BANNER -->
            <div class="hero-banner">
                <div class="hero-content">
                    <div class="hero-left">
                        <div class="hero-avatar">
                            <i class="fas <?= $icon_class ?>"></i>
                        </div>
                        <div class="hero-text">
                            <h1><?= e($product_name) ?></h1>
                            <p>
                                <i class="fas fa-layer-group"></i>
                                <?= e($category) ?>
                                <?php if (!empty($supplier)): ?>
                                    <span style="opacity:0.5;">·</span>
                                    <i class="fas fa-truck"></i>
                                    <?= e($supplier) ?>
                                <?php endif; ?>
                            </p>
                            <div class="hero-badges">
                                <span class="hero-badge <?= $stock_class ?>">
                                    <i class="fas <?= $stock_icon ?>"></i>
                                    <?= e($stock_label) ?>
                                </span>
                                <?php if ($expiry_label): ?>
                                    <span class="hero-badge <?= $expiry_class ?>">
                                        <i class="fas fa-calendar-xmark"></i>
                                        <?= e($expiry_label) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="hero-badge">
                                    <i class="fas fa-layer-group"></i>
                                    <?= $batch_count ?> batch<?= $batch_count > 1 ? 'es' : '' ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="hero-right">
                        <?php if ($batch_count === 1): ?>
                            <a href="<?= APP_URL ?>/admin/product-edit.php?id=<?= (int)$product['id'] ?>" class="hero-btn">
                                <i class="fas fa-pen"></i> Edit
                            </a>
                        <?php else: ?>
                            <a href="<?= APP_URL ?>/admin/product-edit.php?name=<?= urlencode($product_name) ?>" class="hero-btn">
                                <i class="fas fa-pen"></i> Edit Batches
                            </a>
                        <?php endif; ?>
                        <button type="button" class="hero-btn danger" onclick="openDeleteModal()">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            </div>

            <!-- STATS CARDS -->
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-icon blue"><i class="fas fa-boxes-stacked"></i></div>
                    <div class="stat-value"><?= number_format($total_quantity) ?></div>
                    <div class="stat-label">Total Quantity</div>
                    <div class="stat-sub"><?= e($unit) ?> · <?= $batch_count ?> batch<?= $batch_count > 1 ? 'es' : '' ?></div>
                </div>
                <div class="stat-card red">
                    <div class="stat-icon red"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-value">TSh <?= number_format($total_buying_value) ?></div>
                    <div class="stat-label">Buying Value</div>
                    <div class="stat-sub">TSh <?= number_format($buying_price) ?> / unit</div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon green"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div class="stat-value">TSh <?= number_format($total_selling_value) ?></div>
                    <div class="stat-label">Selling Value</div>
                    <div class="stat-sub">TSh <?= number_format($selling_price) ?> / unit</div>
                </div>
                <div class="stat-card purple">
                    <div class="stat-icon purple"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-value">TSh <?= number_format($total_profit) ?></div>
                    <div class="stat-label">Expected Profit</div>
                    <div class="stat-sub"><?= number_format($margin, 1) ?>% margin</div>
                </div>
            </div>

            <!-- PRODUCT INFO -->
            <div class="sa-card">
                <div class="sa-card-header">
                    <div class="sa-card-title">
                        <i class="fas fa-info-circle"></i>
                        Product Information
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-item-icon"><i class="fas fa-layer-group"></i></div>
                            <div class="info-item-body">
                                <div class="info-item-label">Category</div>
                                <div class="info-item-value"><?= e($category) ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-icon"><i class="fas fa-ruler"></i></div>
                            <div class="info-item-body">
                                <div class="info-item-label">Unit</div>
                                <div class="info-item-value"><?= e($unit) ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-icon"><i class="fas fa-bell"></i></div>
                            <div class="info-item-body">
                                <div class="info-item-label">Reorder Level</div>
                                <div class="info-item-value"><?= number_format($reorder_level) ?> <?= e($unit) ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-icon"><i class="fas fa-money-bill"></i></div>
                            <div class="info-item-body">
                                <div class="info-item-label">Buying Price</div>
                                <div class="info-item-value">TSh <?= number_format($buying_price) ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-icon"><i class="fas fa-money-bill-wave"></i></div>
                            <div class="info-item-body">
                                <div class="info-item-label">Selling Price</div>
                                <div class="info-item-value">TSh <?= number_format($selling_price) ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-icon"><i class="fas fa-truck"></i></div>
                            <div class="info-item-body">
                                <div class="info-item-label">Supplier</div>
                                <div class="info-item-value"><?= e($supplier ?: '—') ?></div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-icon"><i class="fas fa-calendar-xmark"></i></div>
                            <div class="info-item-body">
                                <div class="info-item-label">Earliest Expiry</div>
                                <div class="info-item-value">
                                    <?php if ($expiry_date_label): ?>
                                        <?= e($expiry_date_label) ?>
                                        <span style="display:block;font-size:0.72rem;font-weight:600;color:var(--<?= $expiry_class === 'expired' ? 'red-600' : ($expiry_class === 'soon' ? 'amber-600' : 'green-700') ?>);margin-top:2px;">
                                            <?= e($expiry_label) ?>
                                        </span>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-icon"><i class="fas fa-calendar-check"></i></div>
                            <div class="info-item-body">
                                <div class="info-item-label">Latest Expiry</div>
                                <div class="info-item-value">
                                    <?= $latest_expiry ? date('d M Y', strtotime($latest_expiry)) : '—' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- BATCHES LIST -->
            <div class="sa-card">
                <div class="sa-card-header">
                    <div class="sa-card-title">
                        <i class="fas fa-layer-group"></i>
                        Batches
                    </div>
                    <span class="sa-count-badge"><?= $batch_count ?> batch<?= $batch_count > 1 ? 'es' : '' ?></span>
                </div>
                <div class="sa-card-body">
                    <div class="batches-table-wrap">
                        <table class="batches-table">
                            <thead>
                                <tr>
                                    <th style="width:60px;">#</th>
                                    <th>Batch Number</th>
                                    <th>Quantity</th>
                                    <th>Expiry Date</th>
                                    <th>Supplier</th>
                                    <th style="width:100px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($batches as $i => $b):
                                    $qty = (int)$b['quantity'];
                                    $reorder = (int)$b['reorder_level'];
                                    if ($qty === 0) { $q_class = 'out'; $q_label = 'Out'; }
                                    elseif ($qty <= $reorder) { $q_class = 'low'; $q_label = 'Low'; }
                                    else { $q_class = 'ok'; $q_label = 'OK'; }

                                    // Batch expiry
                                    $b_expiry_class = '';
                                    $b_expiry_label = '';
                                    $b_expiry_date = '';
                                    $b_is_expired = false;
                                    if (!empty($b['expiry_date'])) {
                                        $exp_ts = strtotime($b['expiry_date']);
                                        $days = (int) ceil(($exp_ts - time()) / 86400);
                                        $b_expiry_date = date('d M Y', $exp_ts);

                                        if ($days < 0) {
                                            $b_expiry_class = 'expired';
                                            $b_is_expired = true;
                                            $b_expiry_label = 'Expired ' . abs($days) . 'd ago';
                                        } elseif ($days <= 30) {
                                            $b_expiry_class = 'soon';
                                            $b_expiry_label = 'Expires in ' . $days . 'd';
                                        } else {
                                            $b_expiry_class = 'ok';
                                            $b_expiry_label = $days . ' days left';
                                        }
                                    }
                                ?>
                                    <tr>
                                        <td>
                                            <div style="display:flex;align-items:center;gap:0.4rem;">
                                                <span class="batch-index"><?= $i + 1 ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="batch-number-cell">
                                                <i class="fas fa-hashtag" style="color:var(--green-600);font-size:0.7rem;"></i>
                                                <?= e($b['batch_number'] ?: '—') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="qty-badge <?= $q_class ?>">
                                                <i class="fas fa-boxes-stacked"></i>
                                                <?= number_format($qty) ?> <?= e($unit) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($b_expiry_label): ?>
                                                <div class="expiry-cell">
                                                    <span class="expiry-days <?= $b_expiry_class ?>">
                                                        <?php if ($b_is_expired): ?>
                                                            <i class="fas fa-triangle-exclamation"></i>
                                                        <?php endif; ?>
                                                        <?= e($b_expiry_label) ?>
                                                    </span>
                                                    <span class="expiry-date"><?= e($b_expiry_date) ?></span>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);font-size:0.75rem;">No expiry</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span style="font-size:0.82rem;color:var(--text-secondary);font-weight:600;">
                                                <?= e($b['supplier'] ?: '—') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display:flex;gap:0.35rem;justify-content:flex-end;">
                                                <a href="<?= APP_URL ?>/admin/product-edit.php?id=<?= (int)$b['id'] ?>"
                                                   class="sa-action-btn edit" title="Edit batch"
                                                   style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:#F59E0B;color:#fff;text-decoration:none;font-size:0.75rem;transition:all 0.2s;"
                                                   onmouseover="this.style.background='#D97706';this.style.transform='translateY(-2px)';"
                                                   onmouseout="this.style.background='#F59E0B';this.style.transform='';">
                                                    <i class="fas fa-pen"></i>
                                                </a>
                                                <button type="button"
                                                        onclick="deleteBatch(<?= (int)$b['id'] ?>, <?= json_encode($b['batch_number'] ?: 'batch', JSON_HEX_APOS | JSON_HEX_QUOT) ?>)"
                                                        title="Delete batch"
                                                        style="width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;background:#EF4444;color:#fff;border:none;cursor:pointer;font-size:0.75rem;transition:all 0.2s;"
                                                        onmouseover="this.style.background='#DC2626';this.style.transform='translateY(-2px)';"
                                                        onmouseout="this.style.background='#EF4444';this.style.transform='';">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <!-- DELETE MODAL (All Batches) -->
    <div class="sa-modal-backdrop" id="deleteModal">
        <div class="sa-modal">
            <div class="sa-modal-header">
                <h3><i class="fas fa-triangle-exclamation"></i> Delete Product</h3>
                <button type="button" class="sa-modal-close" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="sa-modal-body">
                <div class="delete-confirm-icon">
                    <i class="fas fa-trash-can"></i>
                </div>
                <div class="delete-confirm-title">Are you sure?</div>
                <div class="delete-confirm-text">
                    You are about to delete <strong><?= e($product_name) ?></strong>
                    and <strong><?= $batch_count ?> batch<?= $batch_count > 1 ? 'es' : '' ?></strong>.
                </div>
                <div class="delete-confirm-warning">
                    <i class="fas fa-info-circle"></i>
                    <strong>Warning:</strong> This action cannot be undone. All batches za bidhaa hii zitafutwa.
                </div>
            </div>
            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <form method="post" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="sa-btn sa-btn-danger">
                        <i class="fas fa-trash-can"></i> Yes, Delete All
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- DELETE MODAL (Single Batch) -->
    <div class="sa-modal-backdrop" id="deleteBatchModal">
        <div class="sa-modal">
            <div class="sa-modal-header">
                <h3><i class="fas fa-triangle-exclamation"></i> Delete Batch</h3>
                <button type="button" class="sa-modal-close" onclick="closeDeleteBatchModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="sa-modal-body">
                <div class="delete-confirm-icon">
                    <i class="fas fa-trash-can"></i>
                </div>
                <div class="delete-confirm-title">Are you sure?</div>
                <div class="delete-confirm-text">
                    You are about to delete batch <strong id="deleteBatchName">—</strong>.
                </div>
                <div class="delete-confirm-warning">
                    <i class="fas fa-info-circle"></i>
                    <strong>Warning:</strong> This action cannot be undone.
                </div>
            </div>
            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closeDeleteBatchModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <form method="post" style="display:inline;" id="deleteBatchForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_batch">
                    <input type="hidden" name="batch_id" id="deleteBatchId" value="0">
                    <button type="submit" class="sa-btn sa-btn-danger">
                        <i class="fas fa-trash-can"></i> Yes, Delete
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function openDeleteModal() {
            document.getElementById('deleteModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            document.body.style.overflow = '';
        }
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteModal();
        });

        function deleteBatch(id, batchNumber) {
            document.getElementById('deleteBatchId').value = id;
            document.getElementById('deleteBatchName').textContent = batchNumber;
            document.getElementById('deleteBatchModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        function closeDeleteBatchModal() {
            document.getElementById('deleteBatchModal').classList.remove('active');
            document.body.style.overflow = '';
        }
        document.getElementById('deleteBatchModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteBatchModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDeleteModal();
                closeDeleteBatchModal();
            }
        });
    </script>

</body>
</html>