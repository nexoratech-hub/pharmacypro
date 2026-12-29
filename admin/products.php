<?php
// ================================================================
// FILE: admin/products.php
// Products — GROUPED BY NAME (batches chini)
// ✅ View = link to product-view.php?name=X
// ✅ Edit = link to product-edit.php?id=X (au ?name=X kwa multi-batch)
// ✅ Delete = modal (sawa)
// ✅ Kila row green border (sawa na sidebar)
// ✅ Expiry: days left JUU, date CHINI
// ✅ Reorder Level column (NEW)
// ✅ Search = auto-filter + light yellow highlight
// ✅ Dark mode support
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

$raw_products = DB::all("
    SELECT * FROM products
    $where_sql
    ORDER BY name ASC, expiry_date ASC
    LIMIT 1000
", $params);

// ── GROUP BY ───────────────────────────────────────────────
$grouped = [];
foreach ($raw_products as $p) {
    $key = strtolower(trim($p['name'])) . '|' .
           strtolower(trim($p['category'] ?? '')) . '|' .
           strtolower(trim($p['unit'] ?? '')) . '|' .
           number_format((float)$p['buying_price'], 2, '.', '') . '|' .
           number_format((float)$p['selling_price'], 2, '.', '');

    if (!isset($grouped[$key])) {
        $grouped[$key] = [
            'name' => $p['name'],
            'category' => $p['category'],
            'unit' => $p['unit'],
            'buying_price' => $p['buying_price'],
            'selling_price' => $p['selling_price'],
            'reorder_level' => $p['reorder_level'],
            'supplier' => $p['supplier'],
            'batches' => [],
            'total_quantity' => 0,
            'earliest_expiry' => null,
            'latest_expiry' => null,
            'is_expired' => false,
            'has_expired' => false,
        ];
    }

    $grouped[$key]['batches'][] = [
        'id' => $p['id'],
        'batch_number' => $p['batch_number'],
        'quantity' => (int)$p['quantity'],
        'expiry_date' => $p['expiry_date'],
        'supplier' => $p['supplier'],
        'reorder_level' => $p['reorder_level'],
    ];

    $grouped[$key]['total_quantity'] += (int)$p['quantity'];

    if (!empty($p['expiry_date'])) {
        if ($grouped[$key]['earliest_expiry'] === null ||
            strtotime($p['expiry_date']) < strtotime($grouped[$key]['earliest_expiry'])) {
            $grouped[$key]['earliest_expiry'] = $p['expiry_date'];
        }
        if ($grouped[$key]['latest_expiry'] === null ||
            strtotime($p['expiry_date']) > strtotime($grouped[$key]['latest_expiry'])) {
            $grouped[$key]['latest_expiry'] = $p['expiry_date'];
        }
        if ($p['expiry_date'] < date('Y-m-d')) {
            $grouped[$key]['has_expired'] = true;
        }
    }

    $grouped[$key]['reorder_level'] = max((int)$grouped[$key]['reorder_level'], (int)$p['reorder_level']);
}

usort($grouped, function($a, $b) {
    return strcmp(strtolower($a['name']), strtolower($b['name']));
});

// ── Stats ─────────────────────────────────────────────────
$total_products = count($grouped);
$total_batches = 0;
$low_stock = 0; $out_of_stock = 0; $expired_count = 0; $total_value = 0;
foreach ($grouped as $g) {
    $total_batches += count($g['batches']);
    $qty = $g['total_quantity'];
    $reorder = $g['reorder_level'];

    if ($qty === 0) $out_of_stock++;
    elseif ($qty <= $reorder) $low_stock++;
    if ($g['has_expired']) $expired_count++;

    $total_value += ((float)$g['selling_price'] * $qty);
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

            --row-medicines-bg: rgba(80, 70, 60, 0.06);
            --row-medicines-hover: rgba(80, 70, 60, 0.12);
            --row-other-bg: rgba(203, 193, 174, 0.1);
            --row-other-hover: rgba(203, 193, 174, 0.2);
            --row-medicines-icon-bg: rgba(80, 70, 60, 0.9);
            --row-other-icon-bg: rgba(203, 193, 174, 0.9);
            --row-green-border: #05472A;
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

            --row-medicines-bg: rgba(80, 70, 60, 0.15);
            --row-medicines-hover: rgba(80, 70, 60, 0.25);
            --row-other-bg: rgba(203, 193, 174, 0.06);
            --row-other-hover: rgba(203, 193, 174, 0.12);
            --row-medicines-icon-bg: rgba(80, 70, 60, 0.95);
            --row-other-icon-bg: rgba(160, 150, 135, 0.85);
            --row-green-border: #10B981;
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
        .sa-content { padding:1.75rem; max-width:1600px; margin:0 auto; width:100%; }

        .sa-page-header {
            display:flex; align-items:center; justify-content:space-between;
            gap:1rem; flex-wrap:wrap; margin-bottom:1.5rem;
        }
        .sa-page-header h1 {
            font-size:1.6rem; font-weight:800; color:var(--text-primary);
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
        .sa-btn-danger:hover { background:#DC2626; color:#fff; transform:translateY(-2px); }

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

        /* STATS */
        .sa-stats-mini {
            display:grid; grid-template-columns:repeat(4,1fr);
            gap:0.85rem; margin-bottom:1.5rem;
        }
        .sa-mini-card {
            background:var(--bg-card);
            border-radius:14px;
            padding:0.95rem 1rem;
            border:1px solid var(--border-color);
            display:flex;
            flex-direction:column;
            align-items:flex-start;
            gap:0.4rem;
            transition:all 0.25s ease;
            box-shadow:var(--card-shadow);
            min-width:0;
            overflow:hidden;
        }
        .sa-mini-card:hover {
            transform:translateY(-3px);
            box-shadow:0 8px 24px rgba(15,23,42,0.1);
            border-color:var(--green-200);
        }
        body.dark-mode .sa-mini-card:hover { box-shadow:0 8px 24px rgba(0,0,0,0.4); }
        .sa-mini-icon {
            width:32px; height:32px; border-radius:9px;
            display:flex; align-items:center; justify-content:center;
            font-size:0.85rem; flex-shrink:0;
        }
        .sa-mini-icon.blue   { background:var(--green-50); color:var(--primary); }
        .sa-mini-icon.green  { background:var(--green-50); color:var(--green-600); }
        .sa-mini-icon.amber  { background:var(--amber-50); color:var(--amber-600); }
        .sa-mini-icon.red    { background:var(--red-50);   color:var(--red-600); }

        body.dark-mode .sa-mini-icon.blue   { color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.green  { color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.amber  { color:#FBBF24; }
        body.dark-mode .sa-mini-icon.red    { color:#FCA5A5; }

        .sa-mini-value {
            font-size:1.05rem;
            font-weight:800;
            color:var(--text-primary);
            line-height:1.15;
            letter-spacing:-0.02em;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            font-variant-numeric:tabular-nums;
            max-width:100%;
            width:100%;
        }
        .sa-mini-label {
            font-size:0.66rem;
            color:var(--text-secondary);
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:0.03em;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            max-width:100%;
        }

        /* TOOLBAR */
        .sa-toolbar {
            display:flex;
            align-items:center;
            gap:0.5rem;
            flex-wrap:wrap;
            padding:0.85rem 1rem;
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:14px;
            margin-bottom:1.25rem;
            box-shadow:var(--card-shadow);
        }
        .sa-filter-select,
        .sa-filter-input {
            height:38px;
            border-radius:10px;
            border:1px solid var(--border-color);
            background:var(--slate-50);
            color:var(--text-primary);
            font-size:0.82rem;
            padding:0 12px;
            outline:none;
            font-family:inherit;
            transition:all 0.2s ease;
        }
        .sa-filter-select { min-width:120px; }
        .sa-filter-input { min-width:200px; flex:1; max-width:300px; }
        .sa-filter-input::placeholder { color:var(--text-muted); }
        .sa-filter-input:focus,
        .sa-filter-select:focus {
            background:var(--bg-card);
            border-color:var(--primary);
            box-shadow:0 0 0 3px rgba(5,71,42,0.1);
        }
        body.dark-mode .sa-filter-input:focus,
        body.dark-mode .sa-filter-select:focus {
            border-color:var(--primary-lt);
            box-shadow:0 0 0 3px rgba(16,185,129,0.15);
        }
        .sa-filter-btn {
            height:38px;
            padding:0 0.85rem;
            border-radius:10px;
            border:1px solid var(--border-color);
            background:var(--bg-card);
            color:var(--text-primary);
            font-size:0.82rem;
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
        .sa-filter-btn:hover {
            background:var(--green-50);
            border-color:var(--green-300);
            color:var(--green-700);
        }

        /* TABLE CARD */
        .sa-card {
            background:var(--bg-card);
            border-radius:18px;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            overflow:hidden;
            width:100%;
            max-width:100%;
            margin-bottom:1.5rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        .sa-table-header {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            flex-wrap:wrap;
            padding:0.9rem 1.15rem;
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
        }
        .sa-table-title {
            display:flex;
            align-items:center;
            gap:0.7rem;
            min-width:0;
        }
        .sa-table-title-icon {
            width:36px; height:36px;
            border-radius:9px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.92rem;
            flex-shrink:0;
        }
        .sa-table-title h3 {
            font-size:0.95rem;
            font-weight:700;
            color:#fff;
            margin:0;
        }
        .sa-table-title p {
            font-size:0.72rem;
            color:rgba(255,255,255,0.85);
            margin:1px 0 0;
        }

        .sa-scroll-group {
            display:flex;
            align-items:center;
            gap:0.35rem;
            flex-shrink:0;
        }
        .sa-scroll-btn {
            width:36px; height:36px;
            border-radius:9px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            color:#fff;
            font-size:0.8rem;
            cursor:pointer;
            display:flex;
            align-items:center;
            justify-content:center;
            transition:all 0.2s ease;
            flex-shrink:0;
        }
        .sa-scroll-btn:hover {
            background:rgba(255,255,255,0.35);
            border-color:rgba(255,255,255,0.6);
            transform:scale(1.05);
        }
        .sa-scroll-btn:active { transform:scale(0.95); }

        .sa-table-wrap {
            overflow-x:auto;
            width:100%;
            max-width:100%;
            -webkit-overflow-scrolling:touch;
            scroll-behavior:smooth;
        }
        .sa-table-wrap::-webkit-scrollbar { height:8px; }
        .sa-table-wrap::-webkit-scrollbar-track { background:var(--slate-100); }
        .sa-table-wrap::-webkit-scrollbar-thumb {
            background:var(--green-500); border-radius:4px;
        }
        .sa-table-wrap::-webkit-scrollbar-thumb:hover { background:var(--green-600); }

        .sa-table {
            width:100%;
            border-collapse:separate;
            border-spacing:0;
            font-size:0.88rem;
            min-width:1150px;   /* ✅ Ongeza kwa sababu ya Reorder column */
        }
        .sa-table thead {
            background:var(--slate-50);
            position:sticky;
            top:0;
            z-index:2;
        }
        .sa-table th {
            text-align:left;
            padding:0.85rem 1rem;
            font-size:0.7rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.06em;
            color:var(--text-secondary);
            border-bottom:2px solid var(--row-green-border);
            white-space:nowrap;
            background:var(--slate-50);
        }
        body.dark-mode .sa-table th {
            background:#0F172A;
            color:#94A3B8;
        }

        .sa-table td {
            padding:1.15rem 1rem;
            vertical-align:middle;
        }
        .sa-table tbody tr {
            transition:all 0.2s ease;
            position:relative;
        }

        .sa-table tbody tr.row-medicines { background:var(--row-medicines-bg); }
        .sa-table tbody tr.row-medicines:hover { background:var(--row-medicines-hover); }
        .sa-table tbody tr.row-other { background:var(--row-other-bg); }
        .sa-table tbody tr.row-other:hover { background:var(--row-other-hover); }

        /* KILA ROW — GREEN BORDER */
        .sa-table tbody tr td {
            border-top: 1px solid rgba(5, 71, 42, 0.3);
            border-bottom: 1px solid rgba(5, 71, 42, 0.3);
        }
        .sa-table tbody tr td:first-child {
            border-left: 4px solid #05472A;
        }
        .sa-table tbody tr td:last-child {
            border-right: 1px solid rgba(5, 71, 42, 0.3);
        }
        .sa-table tbody tr:hover td {
            border-top-color: #10B981;
            border-bottom-color: #10B981;
        }
        .sa-table tbody tr:hover td:first-child {
            border-left-color: #10B981;
        }
        .sa-table tbody tr:hover td:last-child {
            border-right-color: #10B981;
        }
        .sa-table tbody tr.expired-row td {
            border-top-color: rgba(239, 68, 68, 0.4);
            border-bottom-color: rgba(239, 68, 68, 0.4);
        }
        .sa-table tbody tr.expired-row td:first-child {
            border-left-color: #EF4444;
        }
        .sa-table tbody tr.expired-row td:last-child {
            border-right-color: rgba(239, 68, 68, 0.4);
        }

        body.dark-mode .sa-table tbody tr td {
            border-top-color: rgba(16, 185, 129, 0.25);
            border-bottom-color: rgba(16, 185, 129, 0.25);
        }
        body.dark-mode .sa-table tbody tr td:first-child {
            border-left-color: #10B981;
        }
        body.dark-mode .sa-table tbody tr td:last-child {
            border-right-color: rgba(16, 185, 129, 0.25);
        }
        body.dark-mode .sa-table tbody tr:hover td {
            border-top-color: #6EE7B7;
            border-bottom-color: #6EE7B7;
        }
        body.dark-mode .sa-table tbody tr:hover td:first-child {
            border-left-color: #6EE7B7;
        }
        body.dark-mode .sa-table tbody tr.expired-row td {
            border-top-color: rgba(239, 68, 68, 0.4);
            border-bottom-color: rgba(239, 68, 68, 0.4);
        }
        body.dark-mode .sa-table tbody tr.expired-row td:first-child {
            border-left-color: #FCA5A5;
        }

        /* Product cell */
        .product-cell {
            display:flex;
            align-items:center;
            gap:0.85rem;
            min-width:240px;
        }
        .product-icon {
            width:48px;
            height:48px;
            border-radius:12px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.15rem;
            flex-shrink:0;
            box-shadow:0 2px 8px rgba(0,0,0,0.15);
        }
        .row-medicines .product-icon {
            background:var(--row-medicines-icon-bg);
            color:#F1F5F9;
            border:1px solid rgba(80, 70, 60, 0.9);
        }
        .row-other .product-icon {
            background:var(--row-other-icon-bg);
            color:#1E293B;
            border:1px solid rgba(184, 174, 154, 0.9);
        }
        body.dark-mode .row-medicines .product-icon {
            color:#F1F5F9;
            border-color:rgba(107, 95, 82, 0.9);
        }
        body.dark-mode .row-other .product-icon {
            color:#1E293B;
            border-color:rgba(160, 150, 135, 0.9);
        }

        .product-info { min-width:0; flex:1; }
        .product-info strong {
            display:block;
            font-size:0.92rem;
            color:var(--text-primary);
            font-weight:700;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            max-width:260px;
        }
        .product-info small {
            font-size:0.72rem;
            color:var(--text-secondary);
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            max-width:260px;
            display:block;
            margin-top:2px;
        }

        .batch-count-badge {
            display:inline-flex;
            align-items:center;
            gap:0.3rem;
            padding:0.15rem 0.55rem;
            border-radius:12px;
            background:var(--green-100);
            color:var(--green-700);
            font-size:0.65rem;
            font-weight:700;
            margin-top:3px;
            border:1px solid var(--green-200);
            white-space:nowrap;
        }
        body.dark-mode .batch-count-badge {
            background:rgba(16,185,129,0.2);
            color:#6EE7B7;
            border-color:rgba(16,185,129,0.4);
        }
        .batch-count-badge.multi {
            background:var(--amber-100);
            color:var(--amber-700);
            border-color:#FDE68A;
        }
        body.dark-mode .batch-count-badge.multi {
            background:rgba(245,158,11,0.2);
            color:#FBBF24;
            border-color:rgba(245,158,11,0.4);
        }
        .batch-count-badge i { font-size:0.6rem; }

        .cat-badge {
            display:inline-flex;
            align-items:center;
            gap:0.35rem;
            padding:0.28rem 0.65rem;
            border-radius:16px;
            font-size:0.7rem;
            font-weight:700;
            white-space:nowrap;
            border:1px solid transparent;
        }
        .cat-badge i { font-size:0.65rem; }
        .cat-badge.blue   { background:var(--green-50);  color:var(--primary-dk);  border-color:var(--green-200); }
        .cat-badge.purple { background:#F5F3FF;          color:#7C3AED;             border-color:#DDD6FE; }
        .cat-badge.green  { background:var(--green-50);  color:var(--green-700);    border-color:var(--green-200); }
        .cat-badge.pink   { background:#FDF2F8;          color:#BE185D;             border-color:#FBCFE8; }
        .cat-badge.red    { background:var(--red-50);    color:var(--red-600);      border-color:var(--red-200); }
        .cat-badge.amber  { background:var(--amber-50);  color:var(--amber-700);    border-color:#FDE68A; }
        .cat-badge.gray   { background:var(--slate-100); color:var(--slate-600);    border-color:var(--slate-200); }

        body.dark-mode .cat-badge.blue   { background:rgba(16,185,129,0.15); color:#6EE7B7; border-color:rgba(16,185,129,0.3); }
        body.dark-mode .cat-badge.green  { background:rgba(16,185,129,0.15); color:#6EE7B7; border-color:rgba(16,185,129,0.3); }
        body.dark-mode .cat-badge.purple { background:rgba(124,58,237,0.15); color:#A78BFA; border-color:rgba(124,58,237,0.3); }
        body.dark-mode .cat-badge.red    { background:rgba(239,68,68,0.15);  color:#FCA5A5; border-color:rgba(239,68,68,0.3); }
        body.dark-mode .cat-badge.amber  { background:rgba(245,158,11,0.15); color:#FBBF24; border-color:rgba(245,158,11,0.3); }
        body.dark-mode .cat-badge.pink   { background:rgba(236,72,153,0.15); color:#F9A8D4; border-color:rgba(236,72,153,0.3); }
        body.dark-mode .cat-badge.gray   { background:#334155; color:#CBD5E1; border-color:#475569; }

        .price-amount {
            font-size:0.92rem;
            font-weight:700;
            color:var(--text-primary);
            white-space:nowrap;
            font-variant-numeric:tabular-nums;
        }
        .price-amount.buying {
            color:var(--text-secondary);
            font-weight:600;
        }

        /* ✅ Reorder cell (NEW) */
        .reorder-cell {
            display:flex;
            flex-direction:column;
            gap:0.1rem;
            line-height:1.2;
            white-space:nowrap;
        }
        .reorder-value {
            font-size:0.95rem;
            font-weight:800;
            color:var(--text-primary);
            font-variant-numeric:tabular-nums;
        }
        .reorder-unit {
            font-size:0.65rem;
            color:var(--text-secondary);
            font-weight:600;
        }

        .stock-badge {
            display:inline-flex;
            align-items:center;
            gap:0.35rem;
            padding:0.28rem 0.65rem;
            border-radius:16px;
            font-size:0.72rem;
            font-weight:700;
            border:1px solid transparent;
            white-space:nowrap;
        }
        .stock-badge.ok  { background:var(--green-50); color:var(--green-700); border-color:var(--green-200); }
        .stock-badge.low { background:var(--amber-50); color:var(--amber-700); border-color:#FDE68A; }
        .stock-badge.out { background:var(--red-50);   color:var(--red-600);   border-color:var(--red-200); }
        body.dark-mode .stock-badge.ok  { color:#6EE7B7; }
        body.dark-mode .stock-badge.low { color:#FBBF24; }
        body.dark-mode .stock-badge.out { color:#FCA5A5; }

        .stock-qty-big {
            font-size:1.05rem;
            font-weight:800;
            color:var(--text-primary);
            font-variant-numeric:tabular-nums;
            white-space:nowrap;
        }
        .stock-qty-big small {
            font-size:0.65rem;
            color:var(--text-secondary);
            font-weight:600;
            display:block;
        }

        .batch-code {
            font-family:'Courier New', monospace;
            font-size:0.75rem;
            font-weight:700;
            color:var(--text-primary);
            background:var(--slate-100);
            padding:0.22rem 0.55rem;
            border-radius:6px;
            display:inline-block;
            white-space:nowrap;
        }

        /* EXPIRY */
        .expiry-cell {
            display:flex;
            flex-direction:column;
            gap:0.25rem;
            line-height:1.2;
            white-space:nowrap;
        }
        .expiry-days {
            font-size:0.72rem;
            font-weight:800;
            text-transform:uppercase;
            letter-spacing:0.03em;
        }
        .expiry-days.ok       { color:var(--green-700); }
        .expiry-days.soon     { color:var(--amber-600); }
        .expiry-days.expired  { color:var(--red-600); }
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

        .sa-actions {
            display:flex;
            gap:0.4rem;
            align-items:center;
            justify-content:flex-end;
        }
        .sa-action-btn {
            position:relative;
            width:36px;
            height:36px;
            border-radius:10px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.82rem;
            text-decoration:none;
            border:none;
            cursor:pointer;
            transition:all 0.22s ease;
            color:#fff;
        }
        .sa-action-btn::after {
            content:attr(title);
            position:absolute;
            bottom:120%;
            left:50%;
            transform:translateX(-50%) translateY(4px);
            background:#1E293B;
            color:#fff;
            font-size:0.7rem;
            font-weight:600;
            padding:0.3rem 0.55rem;
            border-radius:6px;
            white-space:nowrap;
            opacity:0;
            pointer-events:none;
            transition:all 0.2s ease;
            z-index:10;
        }
        .sa-action-btn:hover::after { opacity:1; transform:translateX(-50%) translateY(0); }
        .sa-action-btn.view   { background:#05472A; color:#fff; }
        .sa-action-btn.view:hover { background:#043D24; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(5,71,42,0.5); }
        .sa-action-btn.edit   { background:#F59E0B; color:#fff; }
        .sa-action-btn.edit:hover { background:#D97706; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(245,158,11,0.5); }
        .sa-action-btn.delete { background:#EF4444; color:#fff; }
        .sa-action-btn.delete:hover { background:#DC2626; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(239,68,68,0.5); }

        mark.highlight {
            background:#FEF08A;
            color:#713F12;
            padding:0.05rem 0.15rem;
            border-radius:3px;
            font-weight:800;
        }
        body.dark-mode mark.highlight {
            background:#FACC15;
            color:#1E293B;
        }

        .sa-empty {
            text-align:center;
            padding:4rem 2rem;
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:16px;
        }
        .sa-empty-icon {
            width:80px; height:80px; margin:0 auto 1rem; border-radius:22px;
            background:var(--green-50); color:var(--primary);
            display:flex; align-items:center; justify-content:center; font-size:2rem;
        }
        body.dark-mode .sa-empty-icon { color:var(--primary-lt); }
        .sa-empty h4 { font-size:1.1rem; font-weight:800; color:var(--text-primary); margin-bottom:0.5rem; }
        .sa-empty p { color:var(--text-secondary); font-size:0.9rem; margin-bottom:1.5rem; }

        /* DELETE MODAL */
        .sa-modal-backdrop {
            position:fixed; inset:0; background:rgba(15,23,42,0.55);
            backdrop-filter:blur(4px); z-index:2000; display:none;
            align-items:center; justify-content:center; padding:1rem;
        }
        .sa-modal-backdrop.active { display:flex; }
        .sa-modal {
            background:var(--bg-card); border-radius:18px; width:100%; max-width:460px;
            max-height:90vh; overflow-y:auto;
            box-shadow:0 25px 50px -12px rgba(0,0,0,0.4);
            animation:modalIn 0.3s cubic-bezier(0.16,1,0.3,1);
        }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.95) translateY(20px); }
            to   { opacity:1; transform:scale(1) translateY(0); }
        }
        .sa-modal-header {
            padding:1.25rem 1.4rem;
            background:linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            color:#fff;
            display:flex; align-items:center; justify-content:space-between; gap:1rem;
        }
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
            padding:1rem 1.4rem; border-top:1px solid var(--border-color);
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
        body.dark-mode .delete-confirm-icon { color:#FCA5A5; }
        @keyframes pulseIcon {
            0%, 100% { transform:scale(1); box-shadow:0 0 0 0 rgba(239,68,68,0.4); }
            50%      { transform:scale(1.05); box-shadow:0 0 0 12px rgba(239,68,68,0); }
        }
        .delete-confirm-title {
            font-size:1.1rem; font-weight:800; color:var(--text-primary); margin-bottom:0.5rem;
        }
        .delete-confirm-text {
            font-size:0.88rem; color:var(--text-secondary); line-height:1.5;
        }
        .delete-confirm-text strong { color:var(--red-600); font-weight:700; }
        body.dark-mode .delete-confirm-text strong { color:#FCA5A5; }
        .delete-confirm-warning {
            margin-top:1rem; padding:0.75rem 1rem;
            background:var(--amber-50); border-left:3px solid var(--amber-500);
            border-radius:8px; font-size:0.8rem; color:var(--amber-700);
            text-align:left;
        }

        @media (max-width:1199.98px) {
            .sa-stats-mini { grid-template-columns:repeat(2,1fr); }
        }
        @media (max-width:991.98px) {
            .sa-content { padding:1.25rem; }
        }
        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.35rem; }
            .sa-table-header { flex-direction:column; align-items:stretch; }
            .sa-scroll-group { justify-content:flex-end; }
        }
        @media (max-width:575.98px) {
            .sa-stats-mini { grid-template-columns:repeat(2,1fr); }
            .sa-mini-card { padding:0.75rem 0.85rem; }
            .sa-mini-value { font-size:0.95rem; }
            .sa-mini-label { font-size:0.6rem; }
            .sa-modal-footer { flex-direction:column-reverse; }
            .sa-modal-footer .sa-btn { width:100%; justify-content:center; }
            .sa-action-btn::after { display:none; }
            .sa-toolbar { padding:0.65rem; }
            .sa-filter-input { min-width:0; max-width:none; }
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
                    <p>Manage all products — batches grouped kwa bidhaa.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/product-add.php" class="sa-btn sa-btn-primary">
                    <i class="fas fa-plus"></i> Add Product
                </a>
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

            <!-- STATS -->
            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-pills"></i></div>
                    <div class="sa-mini-value"><?= number_format($total_products) ?></div>
                    <div class="sa-mini-label">Total Products</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-triangle-exclamation"></i></div>
                    <div class="sa-mini-value"><?= number_format($low_stock) ?></div>
                    <div class="sa-mini-label">Low Stock</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-times-circle"></i></div>
                    <div class="sa-mini-value"><?= number_format($out_of_stock) ?></div>
                    <div class="sa-mini-label">Out of Stock</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div class="sa-mini-value">TSh <?= number_format($total_value) ?></div>
                    <div class="sa-mini-label">Inventory Value</div>
                </div>
            </div>

            <!-- TOOLBAR -->
            <form method="get" class="sa-toolbar">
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
                       placeholder="Search products, suppliers, batch..."
                       value="<?= e($search_filter) ?>"
                       autocomplete="off">
                <button type="submit" class="sa-filter-btn">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if ($search_filter || $category_filter || $stock_filter): ?>
                    <a href="<?= APP_URL ?>/admin/products.php" class="sa-filter-btn">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </form>

            <!-- TABLE -->
            <?php if (empty($grouped)): ?>
                <div class="sa-empty">
                    <div class="sa-empty-icon"><i class="fas fa-pills"></i></div>
                    <h4>No products yet</h4>
                    <p>Start by adding your first product — medicine, cosmetic, or anything else.</p>
                    <a href="<?= APP_URL ?>/admin/product-add.php" class="sa-btn sa-btn-primary">
                        <i class="fas fa-plus"></i> Add First Product
                    </a>
                </div>
            <?php else: ?>
                <div class="sa-card">
                    <div class="sa-table-header">
                        <div class="sa-table-title">
                            <div class="sa-table-title-icon"><i class="fas fa-pills"></i></div>
                            <div>
                                <h3>All Products</h3>
                                <p><span id="productCount"><?= number_format(count($grouped)) ?></span> products · <strong><?= number_format($total_batches) ?></strong> batches</p>
                            </div>
                        </div>
                        <div class="sa-scroll-group" title="Scroll table left/right">
                            <button type="button" class="sa-scroll-btn" onclick="scrollTable(-300)" title="Scroll left">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <button type="button" class="sa-scroll-btn" onclick="scrollTable(300)" title="Scroll right">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>

                    <div class="sa-table-wrap" id="tableWrap">
                        <table class="sa-table" id="productsTable">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Product</th>
                                    <th>Type</th>
                                    <th>Buying</th>
                                    <th>Selling</th>
                                    <th>Reorder</th>
                                    <th>Stock</th>
                                    <th>Expiry (Earliest)</th>
                                    <th style="width:150px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="productsBody">
                                <?php foreach ($grouped as $i => $g):
                                    $qty = (int)$g['total_quantity'];
                                    $reorder = (int)$g['reorder_level'];
                                    if ($qty === 0) { $stock_class = 'out'; $stock_label = 'Out of Stock'; }
                                    elseif ($qty <= $reorder) { $stock_class = 'low'; $stock_label = 'Low'; }
                                    else { $stock_class = 'ok'; $stock_label = 'In Stock'; }

                                    $cat = $g['category'] ?? 'Other';
                                    $is_medicine = ($cat === 'Medicines');
                                    $row_class = $is_medicine ? 'row-medicines' : 'row-other';
                                    $icon_class = $category_icons[$cat] ?? 'fa-box';

                                    $cat_colors = [
                                        'Medicines'=>'blue','Cosmetics'=>'purple','Supplements'=>'green',
                                        'Baby Care'=>'pink','First Aid'=>'red','Sanitizers'=>'green',
                                        'Medical Supplies'=>'amber','Personal Care'=>'purple','Other'=>'gray',
                                    ];
                                    $cat_color = $cat_colors[$cat] ?? 'gray';

                                    $expiry_days_class = '';
                                    $expiry_days_label = '';
                                    $expiry_date_label = '';
                                    $is_expired = false;
                                    if (!empty($g['earliest_expiry'])) {
                                        $exp_ts = strtotime($g['earliest_expiry']);
                                        $days_to_exp = (int) ceil(($exp_ts - time()) / 86400);
                                        $expiry_date_label = date('d M Y', $exp_ts);

                                        if ($days_to_exp < 0) {
                                            $expiry_days_class = 'expired';
                                            $is_expired = true;
                                            $expiry_days_label = 'Expired ' . abs($days_to_exp) . 'd ago';
                                        } elseif ($days_to_exp <= 30) {
                                            $expiry_days_class = 'soon';
                                            $expiry_days_label = 'Expires in ' . $days_to_exp . 'd';
                                        } else {
                                            $expiry_days_class = 'ok';
                                            $expiry_days_label = $days_to_exp . ' days left';
                                        }
                                    }

                                    $batch_count = count($g['batches']);
                                    $batch_count_class = $batch_count > 1 ? 'multi' : '';
                                    $main_product_id = $g['batches'][0]['id'] ?? 0;
                                ?>
                                    <tr class="<?= $row_class ?> <?= $is_expired ? 'expired-row' : '' ?>"
                                        data-name="<?= e(strtolower($g['name'])) ?>"
                                        data-category="<?= e(strtolower($cat)) ?>"
                                        data-supplier="<?= e(strtolower($g['supplier'] ?? '')) ?>"
                                        data-batches="<?= $batch_count ?>"
                                        data-reorder="<?= (int)$reorder ?>">
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="product-cell">
                                                <div class="product-icon">
                                                    <i class="fas <?= $icon_class ?>"></i>
                                                </div>
                                                <div class="product-info">
                                                    <strong class="product-name" data-original="<?= e($g['name']) ?>"><?= e($g['name']) ?></strong>
                                                    <?php if (!empty($g['supplier'])): ?>
                                                        <small class="product-supplier" data-original="<?= e($g['supplier']) ?>"><?= e($g['supplier']) ?></small>
                                                    <?php endif; ?>
                                                    <div>
                                                        <span class="batch-count-badge <?= $batch_count_class ?>" title="<?= $batch_count ?> batch(es)">
                                                            <i class="fas fa-layer-group"></i>
                                                            <?= $batch_count ?> batch<?= $batch_count > 1 ? 'es' : '' ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($cat)): ?>
                                                <span class="cat-badge <?= $cat_color ?>" data-original="<?= e($cat) ?>">
                                                    <i class="fas <?= $icon_class ?>"></i>
                                                    <span class="cat-text"><?= e($cat) ?></span>
                                                </span>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><div class="price-amount buying">TSh <?= number_format((float)$g['buying_price']) ?></div></td>
                                        <td><div class="price-amount">TSh <?= number_format((float)$g['selling_price']) ?></div></td>
                                        <!-- ✅ REORDER COLUMN (NEW) -->
                                        <td>
                                            <div class="reorder-cell">
                                                <span class="reorder-value"><?= number_format($reorder) ?></span>
                                                <small class="reorder-unit"><?= e($g['unit'] ?? 'pcs') ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="stock-qty-big">
                                                <?= number_format($qty) ?>
                                                <small><?= e($g['unit'] ?? 'pcs') ?></small>
                                            </div>
                                            <span class="stock-badge <?= $stock_class ?>" style="margin-top:4px;">
                                                <?= e($stock_label) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($expiry_days_label): ?>
                                                <div class="expiry-cell">
                                                    <span class="expiry-days <?= $expiry_days_class ?>">
                                                        <?php if ($is_expired): ?>
                                                            <i class="fas fa-triangle-exclamation"></i>
                                                        <?php endif; ?>
                                                        <?= e($expiry_days_label) ?>
                                                    </span>
                                                    <span class="expiry-date"><?= e($expiry_date_label) ?></span>
                                                </div>
                                            <?php elseif (in_array($cat, $expiry_optional_types)): ?>
                                                <span style="color:var(--text-muted);font-size:0.75rem;">No expiry</span>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="sa-actions">
                                                <a href="<?= APP_URL ?>/admin/product-view.php?name=<?= urlencode($g['name']) ?>"
                                                   class="sa-action-btn view" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($batch_count === 1): ?>
                                                    <a href="<?= APP_URL ?>/admin/product-edit.php?id=<?= (int)$main_product_id ?>"
                                                       class="sa-action-btn edit" title="Edit">
                                                        <i class="fas fa-pen"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?= APP_URL ?>/admin/product-edit.php?name=<?= urlencode($g['name']) ?>"
                                                       class="sa-action-btn edit" title="Edit (<?= $batch_count ?> batches)">
                                                        <i class="fas fa-pen"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <button type="button" class="sa-action-btn delete" title="Delete All Batches"
                                                        onclick='confirmDeleteGrouped(<?= json_encode($g['name'], JSON_HEX_APOS | JSON_HEX_QUOT) ?>, <?= json_encode(array_column($g['batches'], 'id')) ?>)'>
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

                <div class="sa-empty" id="noResultsMsg" style="display:none;">
                    <div class="sa-empty-icon"><i class="fas fa-search"></i></div>
                    <h4>No products match your search</h4>
                    <p>Try a different search term.</p>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <!-- MODAL — Delete Confirmation -->
    <div class="sa-modal-backdrop" id="deleteModal">
        <div class="sa-modal">
            <div class="sa-modal-header">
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
                        You are about to delete <strong id="deleteProductName">—</strong>
                        and <strong id="deleteBatchCount">all batches</strong>.
                    </div>
                    <div class="delete-confirm-warning">
                        <i class="fas fa-info-circle"></i>
                        <strong>Warning:</strong> This action cannot be undone. All batches za bidhaa hii zitafutwa.
                    </div>
                </div>
            </div>
            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="sa-btn sa-btn-danger" id="confirmDeleteBtn">
                    <i class="fas fa-trash-can"></i> Yes, Delete All
                </button>
            </div>
        </div>
    </div>

    <form id="deleteProductForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteProductId">
        <input type="hidden" name="ids" id="deleteProductIds">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const EXPIRY_OPTIONAL_TYPES = <?= json_encode($expiry_optional_types) ?>;
        const CATEGORY_ICONS = <?= json_encode($category_icons) ?>;

        function scrollTable(delta) {
            const wrap = document.getElementById('tableWrap');
            if (wrap) wrap.scrollBy({ left: delta, behavior: 'smooth' });
        }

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

        // ============================================================
        // DELETE GROUPED (all batches)
        // ============================================================
        let pendingDeleteIds = [];

        function confirmDeleteGrouped(name, ids) {
            pendingDeleteIds = ids || [];
            document.getElementById('deleteProductName').textContent = name;
            document.getElementById('deleteBatchCount').textContent =
                pendingDeleteIds.length > 1 ? pendingDeleteIds.length + ' batches' : '1 batch';
            document.getElementById('deleteModal').classList.add('active');
        }
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            pendingDeleteIds = [];
        }
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteModal();
        });
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (pendingDeleteIds.length === 0) return;
            document.getElementById('deleteProductIds').value = JSON.stringify(pendingDeleteIds);
            document.getElementById('deleteProductForm').submit();
        });

        // ============================================================
        // LIVE SEARCH — AUTO-FILTER + LIGHT YELLOW HIGHLIGHT
        // ============================================================
        const searchInput = document.getElementById('searchInput');
        const productsBody = document.getElementById('productsBody');
        const noResultsMsg = document.getElementById('noResultsMsg');
        const tableWrap = document.getElementById('tableWrap');
        const productCountEl = document.getElementById('productCount');

        function escapeRegex(str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        function highlightText(text, query) {
            if (!query) return escapeHtml(text);
            const safe = escapeHtml(text);
            const regex = new RegExp('(' + escapeRegex(query) + ')', 'gi');
            return safe.replace(regex, '<mark class="highlight">$1</mark>');
        }

        function filterRows() {
            if (!searchInput || !productsBody) return;
            const q = searchInput.value.trim().toLowerCase();
            const rows = productsBody.querySelectorAll('tr');
            let visible = 0;

            rows.forEach(row => {
                const name = row.dataset.name || '';
                const category = row.dataset.category || '';
                const supplier = row.dataset.supplier || '';
                const batches = row.dataset.batches || '';
                const reorder = row.dataset.reorder || '';

                const match = q === '' ||
                              name.includes(q) ||
                              category.includes(q) ||
                              supplier.includes(q) ||
                              batches.includes(q) ||
                              reorder.includes(q);

                row.style.display = match ? '' : 'none';
                if (match) visible++;

                const nameEl = row.querySelector('.product-name');
                if (nameEl) {
                    const orig = nameEl.dataset.original || '';
                    nameEl.innerHTML = q ? highlightText(orig, q) : escapeHtml(orig);
                }
                const supplierEl = row.querySelector('.product-supplier');
                if (supplierEl) {
                    const orig = supplierEl.dataset.original || '';
                    supplierEl.innerHTML = q ? highlightText(orig, q) : escapeHtml(orig);
                }
                const catEl = row.querySelector('.cat-badge');
                if (catEl) {
                    const orig = catEl.dataset.original || '';
                    const catText = catEl.querySelector('.cat-text');
                    if (catText) {
                        catText.innerHTML = q ? highlightText(orig, q) : escapeHtml(orig);
                    }
                }
            });

            if (productCountEl) productCountEl.textContent = visible;

            if (visible === 0 && q !== '') {
                if (tableWrap) tableWrap.style.display = 'none';
                if (noResultsMsg) noResultsMsg.style.display = 'block';
            } else {
                if (tableWrap) tableWrap.style.display = '';
                if (noResultsMsg) noResultsMsg.style.display = 'none';
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', filterRows);
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    this.value = '';
                    filterRows();
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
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