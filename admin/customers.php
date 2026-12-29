<?php
// ================================================================
// FILE: admin/customers.php
// Customers (derived from sales) — GREEN THEME + DARK MODE
// ✅ Stats cards (green icons)
// ✅ Value cards (green gradients)
// ✅ Grouped by customer_phone / customer_name
// ✅ Search + filters + dark mode
// ✅ View customer detail → customer-view.php
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Customers';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';

// ── Filters ────────────────────────────────────────────────
$search_filter = trim($_GET['search'] ?? '');
$type_filter   = $_GET['type'] ?? '';      // all | phone | name
$sort_filter   = $_GET['sort'] ?? 'recent'; // recent | sales | spent | debt | name

$where = ['s.pharmacy_id = ?', "s.status = 'completed'", "(s.customer_name IS NOT NULL AND s.customer_name <> '' OR s.customer_phone IS NOT NULL AND s.customer_phone <> '')"];
$params = [$pharmacy_id];

if ($search_filter !== '') {
    $where[] = "(s.customer_name LIKE ? OR s.customer_phone LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like; $params[] = $like;
}
if ($type_filter === 'phone') {
    $where[] = "(s.customer_phone IS NOT NULL AND s.customer_phone <> '')";
} elseif ($type_filter === 'name') {
    $where[] = "(s.customer_name IS NOT NULL AND s.customer_name <> '' AND (s.customer_phone IS NULL OR s.customer_phone = ''))";
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

$order_sql = match ($sort_filter) {
    'sales'  => 'sales_count DESC, total_spent DESC',
    'spent'  => 'total_spent DESC, sales_count DESC',
    'debt'   => 'total_debt DESC, total_spent DESC',
    'name'   => 'customer_name ASC',
    default  => 'last_purchase DESC',
};

// ── Fetch grouped customers ────────────────────────────────
$customers = DB::all("
    SELECT
        COALESCE(NULLIF(s.customer_phone, ''), NULLIF(s.customer_name, ''), 'Unknown') AS customer_key,
        MAX(s.customer_name) AS customer_name,
        MAX(s.customer_phone) AS customer_phone,
        COUNT(*) AS sales_count,
        COALESCE(SUM(s.total_amount), 0) AS total_spent,
        COALESCE(SUM(s.debt_amount), 0) AS total_debt,
        COALESCE(SUM(s.amount_paid), 0) AS total_paid,
        MAX(s.created_at) AS last_purchase,
        MIN(s.created_at) AS first_purchase
    FROM sales s
    $where_sql
    GROUP BY customer_key
    ORDER BY $order_sql
    LIMIT 1000
", $params);

// ── Stats (unfiltered, pharmacy-wide) ──────────────────────
$stat_total_customers = (int)(DB::one("
    SELECT COUNT(DISTINCT COALESCE(NULLIF(customer_phone, ''), NULLIF(customer_name, ''), 'Unknown')) AS c
    FROM sales
    WHERE pharmacy_id = ? AND status = 'completed'
      AND (customer_name IS NOT NULL AND customer_name <> ''
           OR customer_phone IS NOT NULL AND customer_phone <> '')
", [$pharmacy_id])['c'] ?? 0);

$stat_with_phone = (int)(DB::one("
    SELECT COUNT(DISTINCT customer_phone) AS c
    FROM sales
    WHERE pharmacy_id = ? AND status = 'completed'
      AND customer_phone IS NOT NULL AND customer_phone <> ''
", [$pharmacy_id])['c'] ?? 0);

$stat_with_debt = (int)(DB::one("
    SELECT COUNT(DISTINCT COALESCE(NULLIF(customer_phone, ''), NULLIF(customer_name, ''), 'Unknown')) AS c
    FROM sales
    WHERE pharmacy_id = ? AND status = 'completed' AND debt_amount > 0
      AND (customer_name IS NOT NULL AND customer_name <> ''
           OR customer_phone IS NOT NULL AND customer_phone <> '')
", [$pharmacy_id])['c'] ?? 0);

$stat_new_this_month = (int)(DB::one("
    SELECT COUNT(*) AS c FROM (
        SELECT COALESCE(NULLIF(customer_phone, ''), NULLIF(customer_name, ''), 'Unknown') AS k,
               MIN(created_at) AS first_at
        FROM sales
        WHERE pharmacy_id = ? AND status = 'completed'
          AND (customer_name IS NOT NULL AND customer_name <> ''
               OR customer_phone IS NOT NULL AND customer_phone <> '')
        GROUP BY k
        HAVING first_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 29 DAY)
    ) t
", [$pharmacy_id])['c'] ?? 0);

$stat_repeat = (int)(DB::one("
    SELECT COUNT(*) AS c FROM (
        SELECT COALESCE(NULLIF(customer_phone, ''), NULLIF(customer_name, ''), 'Unknown') AS k,
               COUNT(*) AS cnt
        FROM sales
        WHERE pharmacy_id = ? AND status = 'completed'
          AND (customer_name IS NOT NULL AND customer_name <> ''
               OR customer_phone IS NOT NULL AND customer_phone <> '')
        GROUP BY k
        HAVING cnt >= 2
    ) t
", [$pharmacy_id])['c'] ?? 0);

$stat_total_revenue = (float)(DB::one("
    SELECT COALESCE(SUM(total_amount), 0) AS total
    FROM sales
    WHERE pharmacy_id = ? AND status = 'completed'
      AND (customer_name IS NOT NULL AND customer_name <> ''
           OR customer_phone IS NOT NULL AND customer_phone <> '')
", [$pharmacy_id])['total'] ?? 0);

$stat_total_debt = (float)(DB::one("
    SELECT COALESCE(SUM(debt_amount), 0) AS total
    FROM sales
    WHERE pharmacy_id = ? AND status = 'completed' AND debt_amount > 0
", [$pharmacy_id])['total'] ?? 0);

$avg_spent = $stat_total_customers > 0 ? $stat_total_revenue / $stat_total_customers : 0;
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
            --green-300:  #6EE7B7;
            --green-500:  #10B981;
            --green-600:  #059669;
            --green-700:  #047857;
            --green-800:  #065F46;
            --green-900:  #064E3B;
            --red-50:     #FEF2F2;
            --red-100:    #FEE2E2;
            --red-200:    #FECACA;
            --red-500:    #EF4444;
            --red-600:    #DC2626;
            --amber-50:   #FFFBEB;
            --amber-100:  #FEF3C7;
            --amber-500:  #F59E0B;
            --amber-600:  #D97706;
            --amber-700:  #B45309;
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

        .sa-alert {
            padding:0.9rem 1.1rem; border-radius:14px; margin-bottom:1.25rem;
            font-size:0.9rem; font-weight:500; display:flex; align-items:center;
            gap:0.7rem; line-height:1.5;
        }
        .sa-alert.success { background:var(--green-50); color:var(--green-700); border-left:4px solid var(--green-500); }
        .sa-alert.error   { background:var(--red-50);   color:var(--red-600);   border-left:4px solid var(--red-500); }
        body.dark-mode .sa-alert.success { color:#6EE7B7; }
        body.dark-mode .sa-alert.error   { color:#FCA5A5; }

        /* STATS */
        .sa-stats-mini {
            display:grid; grid-template-columns:repeat(6, 1fr);
            gap:0.75rem; margin-bottom:1.5rem;
        }
        @media (max-width:1199.98px) { .sa-stats-mini { grid-template-columns:repeat(3, 1fr); } }
        @media (max-width:767.98px)  { .sa-stats-mini { grid-template-columns:repeat(2, 1fr); } }
        @media (max-width:575.98px)  { .sa-stats-mini { grid-template-columns:1fr; } }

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
        .sa-mini-icon.blue   { background:var(--green-50);  color:var(--primary); }
        .sa-mini-icon.green  { background:var(--green-100); color:var(--green-600); }
        .sa-mini-icon.amber  { background:var(--amber-50);  color:var(--amber-600); }
        .sa-mini-icon.red    { background:var(--red-50);    color:var(--red-600); }
        .sa-mini-icon.purple { background:var(--purple-50); color:var(--purple-600); }
        body.dark-mode .sa-mini-icon.blue   { color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.green  { color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.amber  { color:#FBBF24; }
        body.dark-mode .sa-mini-icon.red    { color:#FCA5A5; }
        body.dark-mode .sa-mini-icon.purple { color:#A78BFA; }

        .sa-mini-value {
            font-size:1.05rem; font-weight:800;
            color:var(--text-primary); line-height:1.15;
            letter-spacing:-0.02em;
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
            font-variant-numeric:tabular-nums;
            max-width:100%; width:100%;
        }
        .sa-mini-label {
            font-size:0.66rem; color:var(--text-secondary);
            font-weight:600; text-transform:uppercase;
            letter-spacing:0.03em;
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
            max-width:100%;
        }

        /* VALUE CARDS */
        .value-cards-grid {
            display:grid;
            grid-template-columns:repeat(3, 1fr);
            gap:0.75rem;
            margin-bottom:1.5rem;
        }
        @media (max-width:767.98px) { .value-cards-grid { grid-template-columns:1fr; } }

        .value-card {
            border-radius:14px;
            padding:1rem 1.15rem;
            color:#fff;
            position:relative;
            overflow:hidden;
            transition:all 0.25s ease;
        }
        .value-card:hover {
            transform:translateY(-3px);
            box-shadow:0 12px 28px -6px rgba(5,71,42,0.4);
        }
        .value-card::before {
            content:''; position:absolute;
            top:-50%; right:-20%;
            width:160px; height:160px;
            border-radius:50%;
            background:radial-gradient(circle, rgba(255,255,255,0.2), transparent 70%);
        }
        .value-card-label {
            font-size:0.68rem; font-weight:700;
            text-transform:uppercase; letter-spacing:0.05em;
            opacity:0.85; margin-bottom:0.3rem;
            position:relative; z-index:1;
            display:flex; align-items:center; gap:0.35rem;
        }
        .value-card-amount {
            font-size:1.35rem; font-weight:900;
            letter-spacing:-0.02em;
            font-variant-numeric:tabular-nums;
            position:relative; z-index:1;
        }
        .value-card-sub {
            font-size:0.68rem; opacity:0.75;
            margin-top:0.2rem;
            position:relative; z-index:1;
        }
        .value-card.revenue { background:linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%); }
        .value-card.avg     { background:linear-gradient(135deg, #10B981 0%, #059669 50%, #047857 100%); }
        .value-card.debt    { background:linear-gradient(135deg, #059669 0%, #047857 50%, #065F46 100%); }

        /* TOOLBAR */
        .sa-toolbar {
            display:flex; align-items:center; gap:0.5rem;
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
        .sa-filter-select { min-width:130px; }
        .sa-filter-input  { min-width:200px; flex:1; max-width:300px; }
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
            font-size:0.82rem; font-weight:600;
            cursor:pointer;
            display:inline-flex; align-items:center; gap:0.35rem;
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
            width:100%; max-width:100%;
            margin-bottom:1.5rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }
        .sa-table-header {
            display:flex; align-items:center; justify-content:space-between;
            gap:0.75rem; flex-wrap:wrap;
            padding:0.9rem 1.15rem;
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
        }
        .sa-table-title {
            display:flex; align-items:center; gap:0.7rem;
            min-width:0;
        }
        .sa-table-title-icon {
            width:36px; height:36px;
            border-radius:9px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            display:flex; align-items:center; justify-content:center;
            font-size:0.92rem; flex-shrink:0;
        }
        .sa-table-title h3 {
            font-size:0.95rem; font-weight:700;
            color:#fff; margin:0;
        }
        .sa-table-title p {
            font-size:0.72rem;
            color:rgba(255,255,255,0.85);
            margin:1px 0 0;
        }
        .sa-scroll-group {
            display:flex; align-items:center; gap:0.35rem;
            flex-shrink:0;
        }
        .sa-scroll-btn {
            width:36px; height:36px;
            border-radius:9px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            color:#fff; font-size:0.8rem;
            cursor:pointer;
            display:flex; align-items:center; justify-content:center;
            transition:all 0.2s ease;
            flex-shrink:0;
        }
        .sa-scroll-btn:hover {
            background:rgba(255,255,255,0.35);
            border-color:rgba(255,255,255,0.6);
            transform:scale(1.05);
        }

        .sa-table-wrap {
            overflow-x:auto;
            width:100%; max-width:100%;
            -webkit-overflow-scrolling:touch;
            scroll-behavior:smooth;
        }
        .sa-table-wrap::-webkit-scrollbar { height:8px; }
        .sa-table-wrap::-webkit-scrollbar-track { background:var(--slate-100); }
        .sa-table-wrap::-webkit-scrollbar-thumb {
            background:var(--green-500); border-radius:4px;
        }

        .sa-table {
            width:100%;
            border-collapse:separate;
            border-spacing:0;
            font-size:0.88rem;
            min-width:1100px;
        }
        .sa-table thead {
            background:var(--slate-50);
            position:sticky; top:0; z-index:2;
        }
        .sa-table th {
            text-align:left;
            padding:0.85rem 1rem;
            font-size:0.7rem; font-weight:700;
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
        .sa-table tbody tr { transition:all 0.2s ease; position:relative; }
        .sa-table tbody tr:hover { background:rgba(16, 185, 129, 0.06); }

        .sa-table tbody tr td {
            border-top: 1px solid rgba(5, 71, 42, 0.3);
            border-bottom: 1px solid rgba(5, 71, 42, 0.3);
        }
        .sa-table tbody tr td:first-child { border-left: 4px solid #05472A; }
        .sa-table tbody tr td:last-child { border-right: 1px solid rgba(5, 71, 42, 0.3); }
        .sa-table tbody tr:hover td {
            border-top-color: #10B981;
            border-bottom-color: #10B981;
        }
        .sa-table tbody tr:hover td:first-child { border-left-color: #10B981; }
        .sa-table tbody tr:hover td:last-child  { border-right-color: #10B981; }

        .sa-table tbody tr.row-debt td {
            border-top-color: rgba(239, 68, 68, 0.35);
            border-bottom-color: rgba(239, 68, 68, 0.35);
        }
        .sa-table tbody tr.row-debt td:first-child { border-left-color: #EF4444; }

        body.dark-mode .sa-table tbody tr td {
            border-top-color: rgba(16, 185, 129, 0.25);
            border-bottom-color: rgba(16, 185, 129, 0.25);
        }
        body.dark-mode .sa-table tbody tr td:first-child { border-left-color: #10B981; }
        body.dark-mode .sa-table tbody tr td:last-child  { border-right-color: rgba(16, 185, 129, 0.25); }
        body.dark-mode .sa-table tbody tr:hover td {
            border-top-color: #6EE7B7;
            border-bottom-color: #6EE7B7;
        }
        body.dark-mode .sa-table tbody tr:hover td:first-child { border-left-color: #6EE7B7; }
        body.dark-mode .sa-table tbody tr.row-debt td {
            border-top-color: rgba(239, 68, 68, 0.4);
            border-bottom-color: rgba(239, 68, 68, 0.4);
        }
        body.dark-mode .sa-table tbody tr.row-debt td:first-child { border-left-color: #FCA5A5; }

        /* Customer cell */
        .customer-cell { display:flex; align-items:center; gap:0.85rem; min-width:220px; }
        .customer-avatar {
            width:44px; height:44px; border-radius:12px;
            display:flex; align-items:center; justify-content:center;
            font-size:0.95rem; font-weight:800;
            background:linear-gradient(135deg, #05472A, #10B981);
            color:#fff;
            flex-shrink:0;
            box-shadow:0 4px 10px rgba(5,71,42,0.25);
        }
        .customer-avatar.name {
            background:linear-gradient(135deg, #0F766E, #0E7490);
        }
        .customer-info { min-width:0; flex:1; }
        .customer-name {
            display:block;
            font-size:0.9rem; font-weight:700;
            color:var(--text-primary);
            white-space:nowrap; overflow:hidden;
            text-overflow:ellipsis;
            max-width:220px;
        }
        .customer-phone {
            font-size:0.75rem; color:var(--text-secondary);
            font-weight:500;
            display:flex; align-items:center; gap:0.3rem;
            margin-top:2px;
            font-variant-numeric:tabular-nums;
        }
        .customer-phone i { font-size:0.65rem; }

        .type-badge {
            display:inline-flex; align-items:center; gap:0.3rem;
            padding:0.18rem 0.55rem;
            border-radius:12px;
            font-size:0.65rem; font-weight:700;
            margin-top:3px;
            border:1px solid transparent;
        }
        .type-badge.phone { background:var(--green-50); color:var(--green-700); border-color:var(--green-200); }
        .type-badge.name  { background:var(--amber-50); color:var(--amber-700); border-color:#FDE68A; }
        body.dark-mode .type-badge.phone { color:#6EE7B7; }
        body.dark-mode .type-badge.name  { color:#FBBF24; }

        .price-amount {
            font-size:0.92rem; font-weight:700;
            color:var(--text-primary);
            white-space:nowrap;
            font-variant-numeric:tabular-nums;
        }
        .price-amount.debt { color:var(--red-600); font-weight:800; }
        body.dark-mode .price-amount.debt { color:#FCA5A5; }

        .count-badge {
            display:inline-flex; align-items:center; gap:0.3rem;
            padding:0.18rem 0.55rem;
            border-radius:12px;
            font-size:0.75rem; font-weight:800;
            background:var(--green-50); color:var(--green-700);
            border:1px solid var(--green-200);
            font-variant-numeric:tabular-nums;
        }
        body.dark-mode .count-badge { color:#6EE7B7; }
        .count-badge.repeat {
            background:var(--amber-50); color:var(--amber-700);
            border-color:#FDE68A;
        }
        body.dark-mode .count-badge.repeat { color:#FBBF24; }

        .age-cell { display:flex; flex-direction:column; gap:0.15rem; line-height:1.25; white-space:nowrap; }
        .age-days {
            font-size:0.78rem; font-weight:800;
            text-transform:uppercase; letter-spacing:0.03em;
        }
        .age-days.ok      { color:var(--green-700); }
        .age-days.soon    { color:var(--amber-600); }
        .age-days.old     { color:var(--red-600); }
        body.dark-mode .age-days.ok   { color:#6EE7B7; }
        body.dark-mode .age-days.soon { color:#FBBF24; }
        body.dark-mode .age-days.old  { color:#FCA5A5; }
        .age-date { font-size:0.7rem; color:var(--text-secondary); font-weight:500; }

        .sa-actions { display:flex; gap:0.4rem; align-items:center; justify-content:flex-end; }
        .sa-action-btn {
            position:relative;
            width:36px; height:36px;
            border-radius:10px;
            display:flex; align-items:center; justify-content:center;
            font-size:0.82rem;
            text-decoration:none;
            border:none; cursor:pointer;
            transition:all 0.22s ease;
            color:#fff;
        }
        .sa-action-btn::after {
            content:attr(title);
            position:absolute;
            bottom:120%; left:50%;
            transform:translateX(-50%) translateY(4px);
            background:#1E293B;
            color:#fff;
            font-size:0.7rem; font-weight:600;
            padding:0.3rem 0.55rem;
            border-radius:6px;
            white-space:nowrap;
            opacity:0; pointer-events:none;
            transition:all 0.2s ease;
            z-index:10;
        }
        .sa-action-btn:hover::after { opacity:1; transform:translateX(-50%) translateY(0); }
        .sa-action-btn.view   { background:#05472A; color:#fff; }
        .sa-action-btn.view:hover { background:#043D24; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(5,71,42,0.5); }
        .sa-action-btn.debt   { background:#F59E0B; color:#fff; }
        .sa-action-btn.debt:hover { background:#D97706; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(245,158,11,0.5); }
        .sa-action-btn.sales  { background:#7C3AED; color:#fff; }
        .sa-action-btn.sales:hover { background:#6D28D9; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(124,58,237,0.5); }

        mark.highlight { background:#FEF08A; color:#713F12; padding:0.05rem 0.15rem; border-radius:3px; font-weight:800; }
        body.dark-mode mark.highlight { background:#FACC15; color:#1E293B; }

        .sa-empty {
            text-align:center;
            padding:4rem 2rem;
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:16px;
        }
        .sa-empty-icon {
            width:80px; height:80px;
            margin:0 auto 1rem;
            border-radius:22px;
            background:var(--green-50);
            color:var(--primary);
            display:flex; align-items:center; justify-content:center;
            font-size:2rem;
        }
        body.dark-mode .sa-empty-icon { color:var(--primary-lt); }
        .sa-empty h4 {
            font-size:1.1rem; font-weight:800;
            color:var(--text-primary);
            margin-bottom:0.5rem;
        }
        .sa-empty p {
            color:var(--text-secondary);
            font-size:0.9rem;
            margin-bottom:1.5rem;
        }

        @media (max-width:1199.98px) { .sa-stats-mini { grid-template-columns:repeat(2,1fr); } }
        @media (max-width:991.98px) { .sa-content { padding:1.25rem; } }
        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.35rem; }
            .sa-table-header { flex-direction:column; align-items:stretch; }
            .sa-scroll-group { justify-content:flex-end; }
        }
        @media (max-width:575.98px) {
            .sa-stats-mini { grid-template-columns:1fr; }
            .sa-mini-card { padding:0.75rem 0.85rem; }
            .sa-mini-value { font-size:0.95rem; }
            .sa-mini-label { font-size:0.6rem; }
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
                    <h1><i class="fas fa-users"></i> Customers</h1>
                    <p>Customers derived from sales history. Click a customer to view their purchase history.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/sales.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-receipt"></i> View Sales
                </a>
            </div>

            <!-- STATS -->
            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-users"></i></div>
                    <div class="sa-mini-value"><?= number_format($stat_total_customers) ?></div>
                    <div class="sa-mini-label">Total Customers</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-phone"></i></div>
                    <div class="sa-mini-value"><?= number_format($stat_with_phone) ?></div>
                    <div class="sa-mini-label">With Phone</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-star"></i></div>
                    <div class="sa-mini-value"><?= number_format($stat_new_this_month) ?></div>
                    <div class="sa-mini-label">New This Month</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon purple"><i class="fas fa-repeat"></i></div>
                    <div class="sa-mini-value"><?= number_format($stat_repeat) ?></div>
                    <div class="sa-mini-label">Repeat (2+)</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="sa-mini-value"><?= number_format($stat_with_debt) ?></div>
                    <div class="sa-mini-label">With Debt</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div class="sa-mini-value">TSh <?= number_format($stat_total_revenue) ?></div>
                    <div class="sa-mini-label">Total Revenue</div>
                </div>
            </div>

            <!-- VALUE CARDS -->
            <div class="value-cards-grid">
                <div class="value-card revenue">
                    <div class="value-card-label"><i class="fas fa-money-bill-trend-up"></i> Total Revenue</div>
                    <div class="value-card-amount">TSh <?= number_format($stat_total_revenue) ?></div>
                    <div class="value-card-sub"><?= number_format($stat_total_customers) ?> customers</div>
                </div>
                <div class="value-card avg">
                    <div class="value-card-label"><i class="fas fa-chart-line"></i> Avg Per Customer</div>
                    <div class="value-card-amount">TSh <?= number_format($avg_spent) ?></div>
                    <div class="value-card-sub">Revenue ÷ customers</div>
                </div>
                <div class="value-card debt">
                    <div class="value-card-label"><i class="fas fa-hand-holding-dollar"></i> Outstanding Debt</div>
                    <div class="value-card-amount">TSh <?= number_format($stat_total_debt) ?></div>
                    <div class="value-card-sub"><?= number_format($stat_with_debt) ?> customers with debt</div>
                </div>
            </div>

            <!-- TOOLBAR -->
            <form method="get" class="sa-toolbar">
                <select name="type" class="sa-filter-select" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="phone" <?= $type_filter === 'phone' ? 'selected' : '' ?>>With Phone</option>
                    <option value="name"  <?= $type_filter === 'name'  ? 'selected' : '' ?>>Name Only</option>
                </select>
                <select name="sort" class="sa-filter-select" onchange="this.form.submit()">
                    <option value="recent" <?= $sort_filter === 'recent' ? 'selected' : '' ?>>Most Recent</option>
                    <option value="sales"  <?= $sort_filter === 'sales'  ? 'selected' : '' ?>>Most Sales</option>
                    <option value="spent"  <?= $sort_filter === 'spent'  ? 'selected' : '' ?>>Highest Spent</option>
                    <option value="debt"   <?= $sort_filter === 'debt'   ? 'selected' : '' ?>>Highest Debt</option>
                    <option value="name"   <?= $sort_filter === 'name'   ? 'selected' : '' ?>>Name A–Z</option>
                </select>
                <input type="text" name="search" id="searchInput" class="sa-filter-input"
                       placeholder="Search name or phone..."
                       value="<?= e($search_filter) ?>"
                       autocomplete="off">
                <button type="submit" class="sa-filter-btn">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if ($search_filter || $type_filter || $sort_filter): ?>
                    <a href="<?= APP_URL ?>/admin/customers.php" class="sa-filter-btn">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </form>

            <!-- TABLE -->
            <?php if (empty($customers)): ?>
                <div class="sa-empty">
                    <div class="sa-empty-icon"><i class="fas fa-users"></i></div>
                    <h4>No customers yet</h4>
                    <p>Customers appear here once sales are made with a customer name or phone.</p>
                    <a href="<?= APP_URL ?>/admin/pos.php" class="sa-btn sa-btn-primary">
                        <i class="fas fa-cash-register"></i> Go to POS
                    </a>
                </div>
            <?php else: ?>
                <div class="sa-card">
                    <div class="sa-table-header">
                        <div class="sa-table-title">
                            <div class="sa-table-title-icon"><i class="fas fa-users"></i></div>
                            <div>
                                <h3>Customers List</h3>
                                <p><span id="customerCount"><?= number_format(count($customers)) ?></span> customers · <strong><?= number_format($stat_total_customers) ?></strong> total</p>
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
                        <table class="sa-table" id="customersTable">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Customer</th>
                                    <th>Sales</th>
                                    <th>Total Spent</th>
                                    <th>Total Paid</th>
                                    <th>Debt</th>
                                    <th>Last Purchase</th>
                                    <th>First Purchase</th>
                                    <th style="width:150px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="customersBody">
                                <?php foreach ($customers as $i => $c):
                                    $is_phone = !empty($c['customer_phone']);
                                    $display_name = !empty($c['customer_name']) ? $c['customer_name'] : ($c['customer_phone'] ?? 'Unknown');
                                    $phone = $c['customer_phone'] ?? '';
                                    $initial = strtoupper(substr($display_name, 0, 1));
                                    $has_debt = (float)$c['total_debt'] > 0;
                                    $row_class = $has_debt ? 'row-debt' : '';
                                    $sales_count = (int)$c['sales_count'];

                                    $last_ts = strtotime($c['last_purchase']);
                                    $last_days = (int)floor((time() - $last_ts) / 86400);
                                    if ($last_days === 0) {
                                        $last_label = 'Today';
                                        $last_class = 'ok';
                                    } elseif ($last_days <= 7) {
                                        $last_label = $last_days . 'd ago';
                                        $last_class = 'ok';
                                    } elseif ($last_days <= 30) {
                                        $last_label = $last_days . 'd ago';
                                        $last_class = 'soon';
                                    } else {
                                        $last_label = floor($last_days / 30) . 'mo ago';
                                        $last_class = 'old';
                                    }
                                    $last_date = date('d M Y', $last_ts);
                                    $first_date = date('d M Y', strtotime($c['first_purchase']));
                                ?>
                                    <tr class="<?= $row_class ?>"
                                        data-customer="<?= e(strtolower($display_name)) ?>"
                                        data-phone="<?= e(strtolower($phone)) ?>"
                                        data-sales="<?= $sales_count ?>">
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="customer-cell">
                                                <div class="customer-avatar <?= $is_phone ? '' : 'name' ?>">
                                                    <?= e($initial) ?>
                                                </div>
                                                <div class="customer-info">
                                                    <span class="customer-name" data-original="<?= e($display_name) ?>"><?= e($display_name) ?></span>
                                                    <?php if ($phone): ?>
                                                        <span class="customer-phone" data-original="<?= e($phone) ?>">
                                                            <i class="fas fa-phone"></i> <?= e($phone) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <span class="type-badge <?= $is_phone ? 'phone' : 'name' ?>">
                                                        <i class="fas <?= $is_phone ? 'fa-phone' : 'fa-user' ?>"></i>
                                                        <?= $is_phone ? 'Phone' : 'Name only' ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="count-badge <?= $sales_count >= 2 ? 'repeat' : '' ?>">
                                                <i class="fas fa-receipt"></i> <?= number_format($sales_count) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="price-amount">TSh <?= number_format((float)$c['total_spent']) ?></div>
                                        </td>
                                        <td>
                                            <div class="price-amount">TSh <?= number_format((float)$c['total_paid']) ?></div>
                                        </td>
                                        <td>
                                            <?php if ($has_debt): ?>
                                                <div class="price-amount debt">TSh <?= number_format((float)$c['total_debt']) ?></div>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);font-size:0.82rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="age-cell">
                                                <span class="age-days <?= e($last_class) ?>"><?= e($last_label) ?></span>
                                                <span class="age-date"><?= e($last_date) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span style="font-size:0.82rem;color:var(--text-secondary);font-weight:600;">
                                                <?= e($first_date) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="sa-actions">
                                                <a href="<?= APP_URL ?>/admin/customer-view.php?key=<?= urlencode($c['customer_key']) ?>"
                                                   class="sa-action-btn view" title="View Customer">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ($has_debt): ?>
                                                    <a href="<?= APP_URL ?>/admin/debts.php?search=<?= urlencode($display_name) ?>"
                                                       class="sa-action-btn debt" title="View Debts">
                                                        <i class="fas fa-hand-holding-dollar"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="<?= APP_URL ?>/admin/sales.php?search=<?= urlencode($display_name) ?>"
                                                   class="sa-action-btn sales" title="View Sales">
                                                    <i class="fas fa-receipt"></i>
                                                </a>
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
                    <h4>No customers match your search</h4>
                    <p>Try a different search term.</p>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function scrollTable(delta) {
            const wrap = document.getElementById('tableWrap');
            if (wrap) wrap.scrollBy({ left: delta, behavior: 'smooth' });
        }

        function escapeHtml(s) {
            if (s === null || s === undefined) return '';
            return String(s).replace(/[&<>"']/g, c => ({
                '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
            }[c]));
        }

        function escapeRegex(str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        function highlightText(text, query) {
            if (!query) return escapeHtml(text);
            const safe = escapeHtml(text);
            const regex = new RegExp('(' + escapeRegex(query) + ')', 'gi');
            return safe.replace(regex, '<mark class="highlight">$1</mark>');
        }

        const searchInput = document.getElementById('searchInput');
        const customersBody = document.getElementById('customersBody');
        const noResultsMsg = document.getElementById('noResultsMsg');
        const tableWrap = document.getElementById('tableWrap');
        const customerCountEl = document.getElementById('customerCount');

        function filterRows() {
            if (!searchInput || !customersBody) return;
            const q = searchInput.value.trim().toLowerCase();
            const rows = customersBody.querySelectorAll('tr');
            let visible = 0;

            rows.forEach(row => {
                const customer = row.dataset.customer || '';
                const phone = row.dataset.phone || '';
                const sales = row.dataset.sales || '';

                const match = q === '' ||
                              customer.includes(q) ||
                              phone.includes(q) ||
                              sales.includes(q);

                row.style.display = match ? '' : 'none';
                if (match) visible++;

                const nameEl = row.querySelector('.customer-name');
                if (nameEl) {
                    const orig = nameEl.dataset.original || '';
                    nameEl.innerHTML = q ? highlightText(orig, q) : escapeHtml(orig);
                }
                const phoneEl = row.querySelector('.customer-phone');
                if (phoneEl) {
                    const orig = phoneEl.dataset.original || '';
                    phoneEl.innerHTML = '<i class="fas fa-phone"></i> ' +
                        (q ? highlightText(orig, q) : escapeHtml(orig));
                }
            });

            if (customerCountEl) customerCountEl.textContent = visible;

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

        if (searchInput && searchInput.value) {
            searchInput.focus();
            searchInput.select();
        }
    </script>

</body>
</html>