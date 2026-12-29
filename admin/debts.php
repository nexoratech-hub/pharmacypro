<?php
// ================================================================
// FILE: admin/debts.php
// Debts Management — GREEN THEME + DARK MODE
// ✅ Stats cards — GREEN icons (sawa na inventory)
// ✅ Value cards — GREEN gradients
// ✅ Sales with debt_amount > 0
// ✅ Filters: status, payment method, date range, search
// ✅ Live search with highlight
// ✅ Collect payment modal → debt-collect.php
// ✅ Payment history inline (debt_payments)
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Debts';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy_code = $current_user['pharmacy_code'] ?? 'PHARM';

// ── Filters ────────────────────────────────────────────────
$search_filter   = trim($_GET['search'] ?? '');
$status_filter   = $_GET['status'] ?? '';      // unpaid | partial | paid | overdue
$method_filter   = $_GET['method'] ?? '';      // cash | mobile_money | card | bank
$range_filter    = $_GET['range'] ?? '';       // today | week | month | year

$where = ['s.pharmacy_id = ?', 's.status = "completed"'];
$params = [$pharmacy_id];

if ($search_filter !== '') {
    $where[] = "(s.invoice_number LIKE ? OR s.customer_name LIKE ? OR s.customer_phone LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}

if ($status_filter === 'unpaid') {
    $where[] = "s.debt_amount > 0 AND s.amount_paid = 0";
} elseif ($status_filter === 'partial') {
    $where[] = "s.debt_amount > 0 AND s.amount_paid > 0";
} elseif ($status_filter === 'paid') {
    $where[] = "s.debt_amount = 0 AND s.total_amount > 0";
} elseif ($status_filter === 'overdue') {
    $where[] = "s.debt_amount > 0 AND DATEDIFF(NOW(), s.created_at) > 30";
}

if ($method_filter !== '' && in_array($method_filter, ['cash','mobile_money','card','bank'])) {
    $where[] = "s.payment_method = ?";
    $params[] = $method_filter;
}

if ($range_filter === 'today') {
    $where[] = "DATE(s.created_at) = CURRENT_DATE()";
} elseif ($range_filter === 'week') {
    $where[] = "s.created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 7 DAY)";
} elseif ($range_filter === 'month') {
    $where[] = "s.created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 30 DAY)";
} elseif ($range_filter === 'year') {
    $where[] = "s.created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 365 DAY)";
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

// ── Fetch debts ────────────────────────────────────────────
$debts = DB::all("
    SELECT s.*,
           u.full_name AS cashier_name,
           (SELECT COUNT(*) FROM debt_payments dp WHERE dp.sale_id = s.id) AS payment_count,
           (SELECT COALESCE(SUM(dp.amount), 0) FROM debt_payments dp WHERE dp.sale_id = s.id) AS collected_via_payments
    FROM sales s
    LEFT JOIN users u ON u.id = s.user_id
    $where_sql
    ORDER BY s.debt_amount DESC, s.created_at DESC
    LIMIT 1000
", $params);

// ── Stats (unfiltered, pharmacy-wide) ──────────────────────
$stats_total = DB::one("
    SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS billed,
           COALESCE(SUM(amount_paid), 0) AS paid,
           COALESCE(SUM(debt_amount), 0) AS debt
    FROM sales
    WHERE pharmacy_id = ? AND status = 'completed' AND debt_amount > 0
", [$pharmacy_id]);

$stat_total_debts    = (int)($stats_total['c'] ?? 0);
$stat_total_billed   = (float)($stats_total['billed'] ?? 0);
$stat_total_paid     = (float)($stats_total['paid'] ?? 0);
$stat_total_debt     = (float)($stats_total['debt'] ?? 0);

$stat_unpaid = (int)(DB::one("
    SELECT COUNT(*) AS c FROM sales
    WHERE pharmacy_id = ? AND status = 'completed' AND debt_amount > 0 AND amount_paid = 0
", [$pharmacy_id])['c'] ?? 0);

$stat_partial = (int)(DB::one("
    SELECT COUNT(*) AS c FROM sales
    WHERE pharmacy_id = ? AND status = 'completed' AND debt_amount > 0 AND amount_paid > 0
", [$pharmacy_id])['c'] ?? 0);

$stat_overdue = (int)(DB::one("
    SELECT COUNT(*) AS c FROM sales
    WHERE pharmacy_id = ? AND status = 'completed' AND debt_amount > 0
      AND DATEDIFF(NOW(), created_at) > 30
", [$pharmacy_id])['c'] ?? 0);

$stat_collected_today = (float)(DB::one("
    SELECT COALESCE(SUM(amount), 0) AS total FROM debt_payments
    WHERE pharmacy_id = ? AND DATE(paid_at) = CURRENT_DATE()
", [$pharmacy_id])['total'] ?? 0);

$stat_payment_history_total = (float)(DB::one("
    SELECT COALESCE(SUM(amount), 0) AS total FROM debt_payments
    WHERE pharmacy_id = ?
", [$pharmacy_id])['total'] ?? 0);

$collection_rate = ($stat_total_billed + $stat_payment_history_total) > 0
    ? (($stat_total_paid + $stat_payment_history_total) / ($stat_total_billed + $stat_payment_history_total)) * 100
    : 0;

// ── Status helpers ─────────────────────────────────────────
function debt_status(array $s): array {
    $debt = (float)$s['debt_amount'];
    $paid = (float)$s['amount_paid'];
    $total = (float)$s['total_amount'];
    $age = (int)floor((time() - strtotime($s['created_at'])) / 86400);

    if ($debt <= 0 && $total > 0) {
        return ['class' => 'paid', 'label' => 'Paid', 'icon' => 'fa-circle-check'];
    }
    if ($paid <= 0) {
        if ($age > 30) return ['class' => 'overdue', 'label' => 'Overdue', 'icon' => 'fa-triangle-exclamation'];
        return ['class' => 'unpaid', 'label' => 'Unpaid', 'icon' => 'fa-circle-exclamation'];
    }
    if ($age > 30) return ['class' => 'overdue', 'label' => 'Overdue', 'icon' => 'fa-triangle-exclamation'];
    return ['class' => 'partial', 'label' => 'Partial', 'icon' => 'fa-circle-half-stroke'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($pharmacy_name) ?></title>

    <?= csrf_meta() ?>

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
            --input-bg: #F8FAFC;
            --input-bg-focus: #ffffff;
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
            --input-bg: #0F172A;
            --input-bg-focus: #1E293B;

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
        .sa-btn-success {
            background:linear-gradient(135deg, #10B981, #059669);
            color:#fff;
            box-shadow:0 4px 12px -2px rgba(16,185,129,0.5);
        }
        .sa-btn-success:hover { color:#fff; transform:translateY(-2px); }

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
        .sa-mini-icon.amber  { background:var(--green-200); color:var(--green-700); }
        .sa-mini-icon.red    { background:var(--green-50);  color:var(--primary-dk); }
        .sa-mini-icon.purple { background:var(--green-100); color:var(--green-700); }
        body.dark-mode .sa-mini-icon.blue   { color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.green  { color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.amber  { color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.red    { color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.purple { color:#6EE7B7; }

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
            content:'';
            position:absolute;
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
        .value-card.billed    { background:linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%); }
        .value-card.collected { background:linear-gradient(135deg, #10B981 0%, #059669 50%, #047857 100%); }
        .value-card.rate      { background:linear-gradient(135deg, #059669 0%, #047857 50%, #065F46 100%); }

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
            min-width:1200px;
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

        /* Row borders */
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

        .sa-table tbody tr.row-overdue td {
            border-top-color: rgba(239, 68, 68, 0.4);
            border-bottom-color: rgba(239, 68, 68, 0.4);
        }
        .sa-table tbody tr.row-overdue td:first-child { border-left-color: #EF4444; }
        .sa-table tbody tr.row-overdue td:last-child  { border-right-color: rgba(239, 68, 68, 0.4); }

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
        body.dark-mode .sa-table tbody tr.row-overdue td {
            border-top-color: rgba(239, 68, 68, 0.4);
            border-bottom-color: rgba(239, 68, 68, 0.4);
        }
        body.dark-mode .sa-table tbody tr.row-overdue td:first-child { border-left-color: #FCA5A5; }

        /* Invoice cell */
        .invoice-cell { display:flex; align-items:center; gap:0.85rem; min-width:200px; }
        .invoice-icon {
            width:44px; height:44px; border-radius:12px;
            display:flex; align-items:center; justify-content:center;
            font-size:1rem; flex-shrink:0;
            background:var(--green-50);
            color:var(--primary);
            border:1px solid var(--green-200);
            box-shadow:0 2px 8px rgba(0,0,0,0.08);
        }
        body.dark-mode .invoice-icon {
            background:rgba(16,185,129,0.15);
            color:#6EE7B7;
            border-color:rgba(16,185,129,0.3);
        }
        .invoice-info { min-width:0; flex:1; }
        .invoice-number {
            display:block;
            font-size:0.88rem; font-weight:700;
            color:var(--text-primary);
            white-space:nowrap; overflow:hidden;
            text-overflow:ellipsis;
            max-width:220px;
            font-family:'Inter', monospace;
        }
        .invoice-date {
            font-size:0.72rem;
            color:var(--text-secondary);
            font-weight:500;
            display:block; margin-top:2px;
        }

        .customer-cell { min-width:180px; }
        .customer-name {
            font-size:0.88rem; font-weight:700;
            color:var(--text-primary);
            white-space:nowrap; overflow:hidden;
            text-overflow:ellipsis;
            max-width:200px; display:block;
        }
        .customer-phone {
            font-size:0.75rem; color:var(--text-secondary);
            font-weight:500;
            display:block; margin-top:2px;
            font-variant-numeric:tabular-nums;
        }
        .customer-phone i { font-size:0.65rem; margin-right:3px; }

        .price-amount {
            font-size:0.92rem; font-weight:700;
            color:var(--text-primary);
            white-space:nowrap;
            font-variant-numeric:tabular-nums;
        }
        .price-amount.paid  { color:var(--green-700); }
        .price-amount.debt  { color:var(--red-600); font-weight:800; }
        body.dark-mode .price-amount.paid { color:#6EE7B7; }
        body.dark-mode .price-amount.debt { color:#FCA5A5; }

        .status-badge {
            display:inline-flex; align-items:center; gap:0.35rem;
            padding:0.28rem 0.65rem;
            border-radius:16px;
            font-size:0.72rem; font-weight:700;
            border:1px solid transparent;
            white-space:nowrap;
        }
        .status-badge i { font-size:0.65rem; }
        .status-badge.paid    { background:var(--green-50); color:var(--green-700); border-color:var(--green-200); }
        .status-badge.partial { background:var(--amber-50); color:var(--amber-700); border-color:#FDE68A; }
        .status-badge.unpaid  { background:var(--red-50);   color:var(--red-600);   border-color:var(--red-200); }
        .status-badge.overdue { background:var(--red-50);   color:var(--red-600);   border-color:var(--red-200); }
        body.dark-mode .status-badge.paid    { color:#6EE7B7; }
        body.dark-mode .status-badge.partial { color:#FBBF24; }
        body.dark-mode .status-badge.unpaid  { color:#FCA5A5; }
        body.dark-mode .status-badge.overdue { color:#FCA5A5; }

        .age-cell { display:flex; flex-direction:column; gap:0.2rem; line-height:1.2; white-space:nowrap; }
        .age-days { font-size:0.78rem; font-weight:800; text-transform:uppercase; letter-spacing:0.03em; }
        .age-days.ok      { color:var(--green-700); }
        .age-days.soon    { color:var(--amber-600); }
        .age-days.overdue { color:var(--red-600); }
        body.dark-mode .age-days.ok      { color:#6EE7B7; }
        body.dark-mode .age-days.soon    { color:#FBBF24; }
        body.dark-mode .age-days.overdue { color:#FCA5A5; }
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
        .sa-action-btn.collect { background:#F59E0B; color:#fff; }
        .sa-action-btn.collect:hover { background:#D97706; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(245,158,11,0.5); }
        .sa-action-btn.print { background:#7C3AED; color:#fff; }
        .sa-action-btn.print:hover { background:#6D28D9; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(124,58,237,0.5); }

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

        /* ============================================================
           COLLECT MODAL
           ============================================================ */
        .sa-modal-backdrop {
            position:fixed; inset:0;
            background:rgba(15, 23, 42, 0.55);
            backdrop-filter:blur(4px);
            z-index:2000;
            display:none;
            align-items:center; justify-content:center;
            padding:1rem;
        }
        .sa-modal-backdrop.active { display:flex; }
        .sa-modal {
            background:var(--bg-card);
            border-radius:18px;
            width:100%; max-width:560px;
            max-height:90vh;
            overflow-y:auto;
            box-shadow:0 25px 50px -12px rgba(0,0,0,0.4);
            animation:modalIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.95) translateY(20px); }
            to   { opacity:1; transform:scale(1) translateY(0); }
        }
        .sa-modal-header {
            padding:1.15rem 1.25rem;
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
            display:flex; align-items:center; justify-content:space-between;
            gap:1rem;
        }
        .sa-modal-header.green { background:linear-gradient(135deg, #10B981, #059669); }
        .sa-modal-header h3 {
            font-size:0.95rem; font-weight:700;
            margin:0;
            display:flex; align-items:center; gap:0.5rem;
        }
        .sa-modal-close {
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            width:32px; height:32px;
            border-radius:8px;
            color:#fff;
            cursor:pointer;
            display:flex; align-items:center; justify-content:center;
        }
        .sa-modal-close:hover { background:rgba(255,255,255,0.3); }
        .sa-modal-body { padding:1.25rem; }
        .sa-modal-footer {
            padding:1rem 1.25rem;
            border-top:1px solid var(--border-color);
            background:var(--slate-100);
            display:flex; justify-content:flex-end; gap:0.65rem;
        }

        .debt-summary {
            background:var(--green-50);
            border:1px solid var(--green-200);
            border-radius:12px;
            padding:1rem;
            margin-bottom:1rem;
        }
        .debt-summary-row {
            display:flex; justify-content:space-between;
            font-size:0.85rem;
            margin-bottom:0.35rem;
            color:var(--text-primary);
        }
        .debt-summary-row.total {
            font-size:1.05rem; font-weight:800;
            margin-top:0.5rem; padding-top:0.5rem;
            border-top:1px dashed var(--green-300);
        }
        .debt-summary-row .value { font-weight:700; }
        .debt-summary-row.total .value { color:var(--primary); font-size:1.2rem; }
        body.dark-mode .debt-summary-row.total .value { color:var(--primary-lt); }

        .pay-method-group {
            display:grid;
            grid-template-columns:repeat(4, 1fr);
            gap:0.5rem;
            margin-bottom:1rem;
        }
        .pay-method-card {
            position:relative;
            cursor:pointer;
            border:2px solid var(--border-color);
            border-radius:11px;
            padding:0.75rem 0.5rem;
            text-align:center;
            background:var(--bg-card);
            transition:all 0.2s ease;
        }
        .pay-method-card:hover { border-color:var(--primary); }
        .pay-method-card.selected {
            border-color:var(--primary);
            background:var(--green-50);
            box-shadow:0 0 0 3px rgba(5,71,42,0.15);
        }
        body.dark-mode .pay-method-card.selected { border-color:var(--primary-lt); }
        .pay-method-card input { position:absolute; opacity:0; }
        .pay-method-card .pm-icon { font-size:1.3rem; margin-bottom:0.25rem; display:block; }
        .pay-method-card .pm-label { font-size:0.75rem; font-weight:700; color:var(--text-primary); }
        .pay-method-card.cash .pm-icon { color:var(--green-600); }
        .pay-method-card.mobile_money .pm-icon { color:var(--amber-600); }
        .pay-method-card.card .pm-icon { color:var(--primary); }
        .pay-method-card.bank .pm-icon { color:var(--purple-600); }

        .pay-field {
            display:flex; flex-direction:column; gap:0.35rem;
            margin-bottom:0.85rem;
        }
        .pay-field label {
            font-size:0.8rem; font-weight:600;
            color:var(--text-primary);
            display:flex; align-items:center; gap:0.35rem;
        }
        .pay-field label i { color:var(--primary); font-size:0.75rem; }
        body.dark-mode .pay-field label i { color:var(--primary-lt); }
        .pay-field input,
        .pay-field textarea {
            width:100%;
            padding:0 12px;
            border-radius:10px;
            border:1px solid var(--border-color);
            background:var(--input-bg);
            font-size:0.9rem;
            font-family:inherit;
            color:var(--text-primary);
            outline:none;
        }
        .pay-field input { height:44px; }
        .pay-field textarea { min-height:60px; padding:10px 12px; resize:vertical; }
        .pay-field input:focus,
        .pay-field textarea:focus {
            border-color:var(--primary);
            background:var(--input-bg-focus);
            box-shadow:0 0 0 4px rgba(5,71,42,0.12);
        }
        body.dark-mode .pay-field input:focus,
        body.dark-mode .pay-field textarea:focus {
            border-color:var(--primary-lt);
            box-shadow:0 0 0 4px rgba(16,185,129,0.15);
        }

        .pay-remaining-box {
            background:var(--amber-50);
            border:1px solid #FDE68A;
            border-radius:10px;
            padding:0.85rem 1rem;
            display:flex; align-items:center; justify-content:space-between;
            margin-bottom:0.85rem;
        }
        .pay-remaining-box .label { font-size:0.82rem; font-weight:600; color:var(--amber-700); }
        .pay-remaining-box .value { font-size:1.25rem; font-weight:900; color:var(--amber-700); }
        body.dark-mode .pay-remaining-box .label,
        body.dark-mode .pay-remaining-box .value { color:#FBBF24; }
        .pay-remaining-box.done {
            background:var(--green-50);
            border-color:var(--green-200);
        }
        .pay-remaining-box.done .label,
        .pay-remaining-box.done .value { color:var(--green-700); }
        body.dark-mode .pay-remaining-box.done .label,
        body.dark-mode .pay-remaining-box.done .value { color:#6EE7B7; }

        /* Toast */
        .toast-notification {
            position:fixed;
            top:80px; right:20px;
            z-index:9999;
            padding:0.9rem 1.2rem;
            border-radius:12px;
            font-size:0.88rem; font-weight:600;
            box-shadow:0 10px 30px -6px rgba(0,0,0,0.25);
            color:#fff;
            max-width:400px;
            animation:toastIn 0.3s ease;
        }
        @keyframes toastIn {
            from { opacity:0; transform:translateX(50px); }
            to   { opacity:1; transform:translateX(0); }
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
            .pay-method-group { grid-template-columns:repeat(2, 1fr); }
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
                    <h1><i class="fas fa-hand-holding-dollar"></i> Debts</h1>
                    <p>Monitor outstanding balances, collect payments, and track collection history.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/sales.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-receipt"></i> View Sales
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
                    <div class="sa-mini-icon blue"><i class="fas fa-file-invoice-dollar"></i></div>
                    <div class="sa-mini-value"><?= number_format($stat_total_debts) ?></div>
                    <div class="sa-mini-label">Total Debts</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-sack-dollar"></i></div>
                    <div class="sa-mini-value">TSh <?= number_format($stat_total_debt) ?></div>
                    <div class="sa-mini-label">Outstanding</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-circle-exclamation"></i></div>
                    <div class="sa-mini-value"><?= number_format($stat_unpaid) ?></div>
                    <div class="sa-mini-label">Unpaid</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-circle-half-stroke"></i></div>
                    <div class="sa-mini-value"><?= number_format($stat_partial) ?></div>
                    <div class="sa-mini-label">Partially Paid</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-triangle-exclamation"></i></div>
                    <div class="sa-mini-value"><?= number_format($stat_overdue) ?></div>
                    <div class="sa-mini-label">Overdue (&gt;30d)</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="sa-mini-value">TSh <?= number_format($stat_collected_today) ?></div>
                    <div class="sa-mini-label">Collected Today</div>
                </div>
            </div>

            <!-- VALUE CARDS -->
            <div class="value-cards-grid">
                <div class="value-card billed">
                    <div class="value-card-label">
                        <i class="fas fa-file-invoice"></i> Total Billed
                    </div>
                    <div class="value-card-amount">
                        TSh <?= number_format($stat_total_billed) ?>
                    </div>
                    <div class="value-card-sub">
                        <?= number_format($stat_total_debts) ?> sales with debt
                    </div>
                </div>
                <div class="value-card collected">
                    <div class="value-card-label">
                        <i class="fas fa-money-bill-trend-up"></i> Total Collected
                    </div>
                    <div class="value-card-amount">
                        TSh <?= number_format($stat_total_paid + $stat_payment_history_total) ?>
                    </div>
                    <div class="value-card-sub">
                        <?= number_format($stat_payment_history_total) ?> via payments
                    </div>
                </div>
                <div class="value-card rate">
                    <div class="value-card-label">
                        <i class="fas fa-chart-line"></i> Collection Rate
                    </div>
                    <div class="value-card-amount">
                        <?= number_format($collection_rate, 1) ?>%
                    </div>
                    <div class="value-card-sub">
                        Collected / Billed
                    </div>
                </div>
            </div>

            <!-- TOOLBAR -->
            <form method="get" class="sa-toolbar">
                <select name="status" class="sa-filter-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="unpaid"  <?= $status_filter === 'unpaid'  ? 'selected' : '' ?>>Unpaid</option>
                    <option value="partial" <?= $status_filter === 'partial' ? 'selected' : '' ?>>Partially Paid</option>
                    <option value="overdue" <?= $status_filter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                    <option value="paid"    <?= $status_filter === 'paid'    ? 'selected' : '' ?>>Paid</option>
                </select>
                <select name="method" class="sa-filter-select" onchange="this.form.submit()">
                    <option value="">All Methods</option>
                    <option value="cash"         <?= $method_filter === 'cash'         ? 'selected' : '' ?>>Cash</option>
                    <option value="mobile_money" <?= $method_filter === 'mobile_money' ? 'selected' : '' ?>>Mobile Money</option>
                    <option value="card"         <?= $method_filter === 'card'         ? 'selected' : '' ?>>Card</option>
                    <option value="bank"         <?= $method_filter === 'bank'         ? 'selected' : '' ?>>Bank</option>
                </select>
                <select name="range" class="sa-filter-select" onchange="this.form.submit()">
                    <option value="">All Time</option>
                    <option value="today" <?= $range_filter === 'today' ? 'selected' : '' ?>>Today</option>
                    <option value="week"  <?= $range_filter === 'week'  ? 'selected' : '' ?>>Last 7 Days</option>
                    <option value="month" <?= $range_filter === 'month' ? 'selected' : '' ?>>Last 30 Days</option>
                    <option value="year"  <?= $range_filter === 'year'  ? 'selected' : '' ?>>Last 365 Days</option>
                </select>
                <input type="text" name="search" id="searchInput" class="sa-filter-input"
                       placeholder="Search invoice, customer, phone..."
                       value="<?= e($search_filter) ?>"
                       autocomplete="off">
                <button type="submit" class="sa-filter-btn">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if ($search_filter || $status_filter || $method_filter || $range_filter): ?>
                    <a href="<?= APP_URL ?>/admin/debts.php" class="sa-filter-btn">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </form>

            <!-- TABLE -->
            <?php if (empty($debts)): ?>
                <div class="sa-empty">
                    <div class="sa-empty-icon"><i class="fas fa-hand-holding-dollar"></i></div>
                    <h4>No debts found</h4>
                    <p>All sales are fully paid, or no sales match your filters.</p>
                    <a href="<?= APP_URL ?>/admin/pos.php" class="sa-btn sa-btn-primary">
                        <i class="fas fa-cash-register"></i> Go to POS
                    </a>
                </div>
            <?php else: ?>
                <div class="sa-card">
                    <div class="sa-table-header">
                        <div class="sa-table-title">
                            <div class="sa-table-title-icon"><i class="fas fa-hand-holding-dollar"></i></div>
                            <div>
                                <h3>Debts List</h3>
                                <p><span id="debtCount"><?= number_format(count($debts)) ?></span> debts · <strong><?= number_format($stat_total_debts) ?></strong> total</p>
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
                        <table class="sa-table" id="debtsTable">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Invoice</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Paid</th>
                                    <th>Debt</th>
                                    <th>Status</th>
                                    <th>Age</th>
                                    <th>Cashier</th>
                                    <th style="width:150px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="debtsBody">
                                <?php foreach ($debts as $i => $d):
                                    $st = debt_status($d);
                                    $is_overdue = ($st['class'] === 'overdue');
                                    $row_class = $is_overdue ? 'row-overdue' : '';

                                    $age = (int)floor((time() - strtotime($d['created_at'])) / 86400);
                                    if ($age === 0) {
                                        $age_label = 'Today';
                                        $age_class = 'ok';
                                    } elseif ($age <= 7) {
                                        $age_label = $age . 'd ago';
                                        $age_class = 'ok';
                                    } elseif ($age <= 30) {
                                        $age_label = $age . 'd ago';
                                        $age_class = 'soon';
                                    } else {
                                        $age_label = $age . 'd ago';
                                        $age_class = 'overdue';
                                    }
                                    $created_date = date('d M Y', strtotime($d['created_at']));

                                    $customer_display = !empty($d['customer_name']) ? $d['customer_name'] : 'OTC Customer';
                                    $phone_display = !empty($d['customer_phone']) ? $d['customer_phone'] : '';
                                ?>
                                    <tr class="<?= $row_class ?>"
                                        data-invoice="<?= e(strtolower($d['invoice_number'])) ?>"
                                        data-customer="<?= e(strtolower($customer_display)) ?>"
                                        data-phone="<?= e(strtolower($phone_display)) ?>"
                                        data-status="<?= e($st['class']) ?>">
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="invoice-cell">
                                                <div class="invoice-icon">
                                                    <i class="fas fa-file-invoice"></i>
                                                </div>
                                                <div class="invoice-info">
                                                    <span class="invoice-number"><?= e($d['invoice_number']) ?></span>
                                                    <span class="invoice-date"><?= e($created_date) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="customer-cell">
                                                <span class="customer-name" data-original="<?= e($customer_display) ?>"><?= e($customer_display) ?></span>
                                                <?php if ($phone_display): ?>
                                                    <span class="customer-phone" data-original="<?= e($phone_display) ?>">
                                                        <i class="fas fa-phone"></i><?= e($phone_display) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="price-amount">TSh <?= number_format((float)$d['total_amount']) ?></div>
                                        </td>
                                        <td>
                                            <div class="price-amount paid">TSh <?= number_format((float)$d['amount_paid']) ?></div>
                                        </td>
                                        <td>
                                            <div class="price-amount debt">TSh <?= number_format((float)$d['debt_amount']) ?></div>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= e($st['class']) ?>">
                                                <i class="fas <?= e($st['icon']) ?>"></i>
                                                <?= e($st['label']) ?>
                                            </span>
                                            <?php if ((int)$d['payment_count'] > 0): ?>
                                                <div style="font-size:0.65rem;color:var(--text-secondary);margin-top:3px;font-weight:600;">
                                                    <i class="fas fa-coins"></i> <?= (int)$d['payment_count'] ?> payment(s)
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="age-cell">
                                                <span class="age-days <?= e($age_class) ?>"><?= e($age_label) ?></span>
                                                <span class="age-date"><?= e($created_date) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span style="font-size:0.82rem;color:var(--text-secondary);font-weight:600;">
                                                <?= e($d['cashier_name'] ?? '—') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="sa-actions">
                                                <a href="<?= APP_URL ?>/admin/sale-view.php?id=<?= (int)$d['id'] ?>"
                                                   class="sa-action-btn view" title="View Sale">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if ((float)$d['debt_amount'] > 0): ?>
                                                    <button type="button"
                                                            class="sa-action-btn collect"
                                                            title="Collect Payment"
                                                            onclick='openCollectModal(<?= json_encode([
                                                                "id" => (int)$d['id'],
                                                                "invoice" => $d['invoice_number'],
                                                                "customer" => $customer_display,
                                                                "phone" => $phone_display,
                                                                "total" => (float)$d['total_amount'],
                                                                "paid" => (float)$d['amount_paid'],
                                                                "debt" => (float)$d['debt_amount'],
                                                                "date" => $created_date,
                                                            ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                        <i class="fas fa-hand-holding-dollar"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <a href="<?= APP_URL ?>/admin/invoice-pdf.php?id=<?= (int)$d['id'] ?>"
                                                   target="_blank"
                                                   class="sa-action-btn print" title="Print / PDF">
                                                    <i class="fas fa-file-pdf"></i>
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
                    <h4>No debts match your search</h4>
                    <p>Try a different search term.</p>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <!-- ============================================================
         COLLECT PAYMENT MODAL
         ============================================================ -->
    <div class="sa-modal-backdrop" id="collectModal">
        <div class="sa-modal">
            <div class="sa-modal-header green">
                <h3><i class="fas fa-hand-holding-dollar"></i> Collect Payment</h3>
                <button type="button" class="sa-modal-close" onclick="closeCollectModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="sa-modal-body">

                <div class="debt-summary">
                    <div class="debt-summary-row">
                        <span>Invoice</span>
                        <span class="value" id="colInvoice">—</span>
                    </div>
                    <div class="debt-summary-row">
                        <span>Customer</span>
                        <span class="value" id="colCustomer">—</span>
                    </div>
                    <div class="debt-summary-row">
                        <span>Total</span>
                        <span class="value" id="colTotal">TSh 0</span>
                    </div>
                    <div class="debt-summary-row">
                        <span>Paid</span>
                        <span class="value" id="colPaid">TSh 0</span>
                    </div>
                    <div class="debt-summary-row total">
                        <span>Outstanding Debt</span>
                        <span class="value" id="colDebt">TSh 0</span>
                    </div>
                </div>

                <div class="pay-field">
                    <label><i class="fas fa-money-bill"></i> Amount to Collect (TSh)</label>
                    <input type="number" id="colAmount" min="0" step="100" value="0" oninput="updateCollectRemaining()">
                </div>

                <div class="pay-field">
                    <label><i class="fas fa-credit-card"></i> Payment Method</label>
                    <div class="pay-method-group">
                        <label class="pay-method-card cash selected" onclick="setColMethod('cash', this)">
                            <input type="radio" name="col_method" value="cash" checked>
                            <span class="pm-icon"><i class="fas fa-money-bill-wave"></i></span>
                            <span class="pm-label">Cash</span>
                        </label>
                        <label class="pay-method-card mobile_money" onclick="setColMethod('mobile_money', this)">
                            <input type="radio" name="col_method" value="mobile_money">
                            <span class="pm-icon"><i class="fas fa-mobile-screen-button"></i></span>
                            <span class="pm-label">Mobile</span>
                        </label>
                        <label class="pay-method-card card" onclick="setColMethod('card', this)">
                            <input type="radio" name="col_method" value="card">
                            <span class="pm-icon"><i class="fas fa-credit-card"></i></span>
                            <span class="pm-label">Card</span>
                        </label>
                        <label class="pay-method-card bank" onclick="setColMethod('bank', this)">
                            <input type="radio" name="col_method" value="bank">
                            <span class="pm-icon"><i class="fas fa-building-columns"></i></span>
                            <span class="pm-label">Bank</span>
                        </label>
                    </div>
                </div>

                <div class="pay-field">
                    <label><i class="fas fa-hashtag"></i> Reference (Optional)</label>
                    <input type="text" id="colReference" placeholder="e.g., M-Pesa code, receipt #">
                </div>

                <div class="pay-field">
                    <label><i class="fas fa-sticky-note"></i> Notes (Optional)</label>
                    <textarea id="colNotes" placeholder="e.g., Customer paid partial..."></textarea>
                </div>

                <div class="pay-remaining-box" id="remainingBox">
                    <span class="label">Remaining After Payment</span>
                    <span class="value" id="colRemaining">TSh 0</span>
                </div>

            </div>
            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closeCollectModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="sa-btn sa-btn-success" id="collectBtn" onclick="submitCollect()">
                    <i class="fas fa-check"></i> Record Payment
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const APP_URL = '<?= APP_URL ?>';
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

        let currentDebt = null;
        let colMethod = 'cash';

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

        // ── Live search ─────────────────────────────────────
        const searchInput = document.getElementById('searchInput');
        const debtsBody = document.getElementById('debtsBody');
        const noResultsMsg = document.getElementById('noResultsMsg');
        const tableWrap = document.getElementById('tableWrap');
        const debtCountEl = document.getElementById('debtCount');

        function filterRows() {
            if (!searchInput || !debtsBody) return;
            const q = searchInput.value.trim().toLowerCase();
            const rows = debtsBody.querySelectorAll('tr');
            let visible = 0;

            rows.forEach(row => {
                const invoice = row.dataset.invoice || '';
                const customer = row.dataset.customer || '';
                const phone = row.dataset.phone || '';
                const status = row.dataset.status || '';

                const match = q === '' ||
                              invoice.includes(q) ||
                              customer.includes(q) ||
                              phone.includes(q) ||
                              status.includes(q);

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
                    phoneEl.innerHTML = '<i class="fas fa-phone"></i>' +
                        (q ? highlightText(orig, q) : escapeHtml(orig));
                }
                const invEl = row.querySelector('.invoice-number');
                if (invEl) {
                    if (!invEl.dataset.original) invEl.dataset.original = invEl.textContent;
                    const orig = invEl.dataset.original;
                    invEl.innerHTML = q ? highlightText(orig, q) : escapeHtml(orig);
                }
            });

            if (debtCountEl) debtCountEl.textContent = visible;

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

        // ── Collect modal ──────────────────────────────────
        function openCollectModal(debt) {
            currentDebt = debt;
            document.getElementById('colInvoice').textContent = debt.invoice;
            document.getElementById('colCustomer').textContent = debt.customer;
            document.getElementById('colTotal').textContent = 'TSh ' + Number(debt.total).toLocaleString();
            document.getElementById('colPaid').textContent = 'TSh ' + Number(debt.paid).toLocaleString();
            document.getElementById('colDebt').textContent = 'TSh ' + Number(debt.debt).toLocaleString();

            document.getElementById('colAmount').value = debt.debt;
            document.getElementById('colAmount').max = debt.debt;
            document.getElementById('colReference').value = '';
            document.getElementById('colNotes').value = '';

            colMethod = 'cash';
            document.querySelectorAll('#collectModal .pay-method-card').forEach(c => c.classList.remove('selected'));
            document.querySelector('#collectModal .pay-method-card.cash').classList.add('selected');
            document.querySelector('#collectModal input[name="col_method"][value="cash"]').checked = true;

            updateCollectRemaining();
            document.getElementById('collectModal').classList.add('active');
            setTimeout(() => document.getElementById('colAmount').focus(), 100);
        }

        function closeCollectModal() {
            document.getElementById('collectModal').classList.remove('active');
            currentDebt = null;
        }
        document.getElementById('collectModal').addEventListener('click', function(e) {
            if (e.target === this) closeCollectModal();
        });

        function setColMethod(method, el) {
            colMethod = method;
            document.querySelectorAll('#collectModal .pay-method-card').forEach(c => c.classList.remove('selected'));
            el.classList.add('selected');
            el.querySelector('input[type="radio"]').checked = true;
        }

        function updateCollectRemaining() {
            if (!currentDebt) return;
            const amount = parseFloat(document.getElementById('colAmount').value) || 0;
            const debt = Number(currentDebt.debt);
            const remaining = Math.max(0, debt - amount);
            const box = document.getElementById('remainingBox');
            box.querySelector('.value').textContent = 'TSh ' + remaining.toLocaleString();

            if (remaining <= 0) {
                box.classList.add('done');
                box.querySelector('.label').textContent = 'Paid in Full';
            } else {
                box.classList.remove('done');
                box.querySelector('.label').textContent = 'Remaining After Payment';
            }
        }

        function submitCollect() {
            if (!currentDebt) return;
            const amount = parseFloat(document.getElementById('colAmount').value) || 0;
            if (amount <= 0) {
                showToast('Amount must be greater than 0', 'error');
                return;
            }
            if (amount > currentDebt.debt + 0.01) {
                showToast('Amount exceeds outstanding debt', 'error');
                return;
            }

            const btn = document.getElementById('collectBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

            const formData = new FormData();
            formData.append('action', 'collect_payment');
            formData.append('_csrf', CSRF_TOKEN);
            formData.append('sale_id', currentDebt.id);
            formData.append('amount', amount);
            formData.append('payment_method', colMethod);
            formData.append('reference', document.getElementById('colReference').value.trim());
            formData.append('notes', document.getElementById('colNotes').value.trim());

            fetch(APP_URL + '/admin/debt-collect.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': CSRF_TOKEN
                }
            })
            .then(r => r.text())
            .then(text => {
                try { return JSON.parse(text); }
                catch (e) { throw new Error('Server returned: ' + text.substring(0, 300)); }
            })
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check"></i> Record Payment';
                if (!data.ok) {
                    showToast(data.error || 'Failed to record payment.', 'error');
                    console.error('Collect error:', data);
                    return;
                }
                closeCollectModal();
                showToast('Payment recorded successfully!', 'success');
                setTimeout(() => location.reload(), 800);
            })
            .catch(e => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check"></i> Record Payment';
                showToast('Error: ' + e.message, 'error');
                console.error('Collect error:', e);
            });
        }

        // ── Toast ──────────────────────────────────────────
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = 'toast-notification';
            toast.style.background = type === 'success' ? '#10B981'
                                  : type === 'error'   ? '#EF4444'
                                  : type === 'warning' ? '#F59E0B'
                                  : '#05472A';
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(50px)';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeCollectModal();
        });
    </script>

</body>
</html>