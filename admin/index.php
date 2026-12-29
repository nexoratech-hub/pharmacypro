<?php
// ================================================================
// FILE: admin/index.php
// Pharmacy Admin Dashboard — GREEN THEME + DARK MODE
// ✅ Compact trial banner
// ✅ Value cards (3) — green gradients
// ✅ Summary cards (6) — WHITE cards, COLORED icons only
// ✅ Daily sales chart (7 days, Canvas)
// ✅ Expenses card (graceful fallback)
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Dashboard';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

// ── Pharmacy info ──────────────────────────────────────────
$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy = null;
try {
    $pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);
    if ($pharmacy && !empty($pharmacy['pharmacy_name'])) {
        $pharmacy_name = $pharmacy['pharmacy_name'];
    }
} catch (Throwable $e) {
    error_log("Pharmacy fetch error: " . $e->getMessage());
}

// ── Helper: does table exist? ──────────────────────────────
function table_exists(string $table): bool {
    static $cache = [];
    if (isset($cache[$table])) return $cache[$table];
    try {
        $row = DB::one("SHOW TABLES LIKE ?", [$table]);
        $cache[$table] = !empty($row);
    } catch (Throwable $e) {
        $cache[$table] = false;
    }
    return $cache[$table];
}
$has_expenses = table_exists('expenses');

// ── Stats ──────────────────────────────────────────────────
$total_products     = 0;
$low_stock_count    = 0;
$sales_count_today  = 0;
$sales_amount_today = 0;
$expenses_today     = 0;
$sales_week         = 0;
$sales_month        = 0;
$expenses_month     = 0;
$total_customers    = 0;
$total_employees    = 0;

try {
    $total_products = (int)(DB::one(
        "SELECT COUNT(*) AS c FROM products WHERE pharmacy_id = ?",
        [$pharmacy_id]
    )['c'] ?? 0);

    $low_stock_count = (int)(DB::one(
        "SELECT COUNT(*) AS c FROM products WHERE pharmacy_id = ? AND quantity <= reorder_level",
        [$pharmacy_id]
    )['c'] ?? 0);

    $today = DB::one(
        "SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS total
         FROM sales
         WHERE pharmacy_id = ? AND status = 'completed' AND DATE(created_at) = CURRENT_DATE()",
        [$pharmacy_id]
    );
    $sales_count_today  = (int)($today['c'] ?? 0);
    $sales_amount_today = (float)($today['total'] ?? 0);

    $sales_week = (float)(DB::one(
        "SELECT COALESCE(SUM(total_amount), 0) AS total
         FROM sales
         WHERE pharmacy_id = ? AND status = 'completed'
           AND created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 DAY)",
        [$pharmacy_id]
    )['total'] ?? 0);

    $sales_month = (float)(DB::one(
        "SELECT COALESCE(SUM(total_amount), 0) AS total
         FROM sales
         WHERE pharmacy_id = ? AND status = 'completed'
           AND created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 29 DAY)",
        [$pharmacy_id]
    )['total'] ?? 0);

    $total_customers = (int)(DB::one(
        "SELECT COUNT(DISTINCT COALESCE(customer_phone, customer_name)) AS c
         FROM sales
         WHERE pharmacy_id = ? AND status = 'completed'
           AND (customer_phone IS NOT NULL AND customer_phone <> ''
                OR customer_name IS NOT NULL AND customer_name <> '')",
        [$pharmacy_id]
    )['c'] ?? 0);

    $total_employees = (int)(DB::one(
        "SELECT COUNT(*) AS c FROM users
         WHERE pharmacy_id = ? AND role_id NOT IN (2, 3)",
        [$pharmacy_id]
    )['c'] ?? 0);

    if ($has_expenses) {
        $expenses_today = (float)(DB::one(
            "SELECT COALESCE(SUM(amount), 0) AS total
             FROM expenses
             WHERE pharmacy_id = ? AND DATE(expense_date) = CURRENT_DATE()",
            [$pharmacy_id]
        )['total'] ?? 0);

        $expenses_month = (float)(DB::one(
            "SELECT COALESCE(SUM(amount), 0) AS total
             FROM expenses
             WHERE pharmacy_id = ? AND expense_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 29 DAY)",
            [$pharmacy_id]
        )['total'] ?? 0);
    }
} catch (Throwable $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
}

$net_today = $sales_amount_today - $expenses_today;

// ── Daily sales (7 days) ───────────────────────────────────
$daily_sales = [];
try {
    $rows = DB::all("
        SELECT DATE(created_at) AS d,
               COUNT(*) AS cnt,
               COALESCE(SUM(total_amount), 0) AS total
        FROM sales
        WHERE pharmacy_id = ? AND status = 'completed'
          AND created_at >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 DAY)
        GROUP BY DATE(created_at)
        ORDER BY d ASC
    ", [$pharmacy_id]);

    $by_date = [];
    foreach ($rows as $r) {
        $by_date[$r['d']] = [
            'count' => (int)$r['cnt'],
            'total' => (float)$r['total'],
        ];
    }

    for ($i = 6; $i >= 0; $i--) {
        $ts = strtotime("-$i day", strtotime('today'));
        $key = date('Y-m-d', $ts);
        $label = date('D', $ts);
        $short = date('d M', $ts);
        $day = $by_date[$key] ?? ['count' => 0, 'total' => 0];
        $daily_sales[] = [
            'date'   => $key,
            'label'  => $label,
            'short'  => $short,
            'count'  => $day['count'],
            'total'  => $day['total'],
        ];
    }
} catch (Throwable $e) {
    error_log("Daily sales error: " . $e->getMessage());
}

// ── Recent sales ──────────────────────────────────────────
$recent_sales = [];
try {
    $recent_sales = DB::all("
        SELECT s.*, u.full_name AS cashier_name
        FROM sales s
        LEFT JOIN users u ON u.id = s.user_id
        WHERE s.pharmacy_id = ?
        ORDER BY s.created_at DESC
        LIMIT 5
    ", [$pharmacy_id]);
} catch (Throwable $e) {}

// ── Subscription info ─────────────────────────────────────
$subscription_status = 'trial';
$days_left = 0;
$trial_ends_at = null;
$sub_ends_at = null;

if ($pharmacy) {
    $subscription_status = $pharmacy['status'] ?? 'trial';
    $trial_ends_at = $pharmacy['trial_ends_at'] ?? null;
    $sub_ends_at   = $pharmacy['subscription_ends_at'] ?? null;

    if ($subscription_status === 'trial' && !empty($trial_ends_at)) {
        $days_left = max(0, (int)ceil((strtotime($trial_ends_at) - time()) / 86400));
    } elseif (!empty($sub_ends_at)) {
        $days_left = max(0, (int)ceil((strtotime($sub_ends_at) - time()) / 86400));
    } elseif (!empty($trial_ends_at)) {
        $days_left = max(0, (int)ceil((strtotime($trial_ends_at) - time()) / 86400));
    }
}

$initial = strtoupper(substr($full_name, 0, 1));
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
        }
        body.dark-mode {
            --bg-body: #0F172A;
            --bg-card: #1E293B;
            --text-primary: #F1F5F9;
            --text-secondary: #94A3B8;
            --text-muted: #64748B;
            --border-color: #334155;
            --card-shadow: 0 1px 2px rgba(0,0,0,0.3);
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
            --green-50: rgba(16,185,129,0.15);
            --green-100: rgba(16,185,129,0.2);
            --green-200: rgba(16,185,129,0.3);
            --red-50: rgba(239,68,68,0.15);
            --red-100: rgba(239,68,68,0.2);
            --red-200: rgba(239,68,68,0.3);
            --amber-50: rgba(245,158,11,0.15);
            --amber-100: rgba(245,158,11,0.2);
            --purple-50: rgba(124,58,237,0.15);
            --purple-100: rgba(124,58,237,0.2);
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

        /* ── HERO ───────────────────────────────────────────── */
        .hero-banner {
            position:relative;
            background:linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%);
            border-radius:20px;
            padding:1.35rem 1.75rem;
            margin-bottom:1.25rem;
            color:#fff;
            overflow:hidden;
            box-shadow:0 12px 32px -8px rgba(5,71,42,0.5);
        }
        .hero-banner::before {
            content:''; position:absolute; inset:0;
            background:
                radial-gradient(circle at 15% 20%, rgba(16,185,129,0.3), transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(52,211,153,0.25), transparent 45%);
            pointer-events:none;
        }
        .hero-content {
            position:relative; z-index:2;
            display:flex; align-items:center; justify-content:space-between;
            gap:1rem; flex-wrap:wrap;
        }
        .hero-left { display:flex; align-items:center; gap:0.9rem; }
        .hero-avatar {
            width:52px; height:52px; border-radius:14px;
            background:rgba(255,255,255,0.2);
            border:2px solid rgba(255,255,255,0.35);
            display:flex; align-items:center; justify-content:center;
            font-size:1.3rem; font-weight:800; color:#fff;
            flex-shrink:0;
            backdrop-filter:blur(10px);
        }
        .hero-text h1 {
            font-size:1.35rem; font-weight:800; color:#fff;
            letter-spacing:-0.02em; margin:0 0 0.2rem;
            line-height:1.2;
        }
        .hero-text p {
            font-size:0.82rem; color:rgba(255,255,255,0.85);
            margin:0; display:flex; align-items:center; gap:0.35rem;
        }
        .hero-badge {
            display:inline-flex; align-items:center; gap:0.3rem;
            padding:0.2rem 0.55rem; border-radius:16px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            font-size:0.65rem; font-weight:700;
            text-transform:uppercase; letter-spacing:0.05em;
            color:#fff; margin-top:0.35rem;
        }
        .hero-right { display:flex; align-items:center; gap:0.6rem; }
        .hero-btn {
            display:inline-flex; align-items:center; gap:0.45rem;
            padding:0.55rem 1rem; border-radius:10px;
            background:rgba(255,255,255,0.15);
            border:1px solid rgba(255,255,255,0.3);
            color:#fff; font-size:0.78rem; font-weight:700;
            text-decoration:none; transition:all 0.25s ease;
            backdrop-filter:blur(10px);
        }
        .hero-btn:hover {
            background:rgba(255,255,255,0.28); color:#fff;
            transform:translateY(-2px);
            box-shadow:0 6px 16px rgba(0,0,0,0.2);
        }
        .hero-btn.primary {
            background:#fff; color:#05472A; border-color:#fff;
        }
        .hero-btn.primary:hover { color:#043D24; }

        /* ── COMPACT TRIAL BANNER ──────────────────────────── */
        .sub-bar {
            display:flex; align-items:center; gap:0.75rem;
            padding:0.7rem 1rem;
            border-radius:12px;
            margin-bottom:1.25rem;
            font-size:0.82rem;
            font-weight:600;
            flex-wrap:wrap;
            position:relative;
            overflow:hidden;
        }
        .sub-bar::before {
            content:''; position:absolute; top:0; left:0;
            width:4px; height:100%;
        }
        .sub-bar.trial {
            background:linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%);
            color:#78350F; border:1px solid #FDE68A;
        }
        .sub-bar.trial::before { background:#F59E0B; }
        .sub-bar.active {
            background:linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
            color:#064E3B; border:1px solid #A7F3D0;
        }
        .sub-bar.active::before { background:#10B981; }
        .sub-bar.expired {
            background:linear-gradient(135deg, #FEF2F2 0%, #FEE2E2 100%);
            color:#7F1D1D; border:1px solid #FECACA;
        }
        .sub-bar.expired::before { background:#EF4444; }
        body.dark-mode .sub-bar.trial {
            background:linear-gradient(135deg, rgba(245,158,11,0.15), rgba(245,158,11,0.08));
            color:#FBBF24; border-color:rgba(245,158,11,0.3);
        }
        body.dark-mode .sub-bar.active {
            background:linear-gradient(135deg, rgba(16,185,129,0.15), rgba(16,185,129,0.08));
            color:#6EE7B7; border-color:rgba(16,185,129,0.3);
        }
        body.dark-mode .sub-bar.expired {
            background:linear-gradient(135deg, rgba(239,68,68,0.15), rgba(239,68,68,0.08));
            color:#FCA5A5; border-color:rgba(239,68,68,0.3);
        }
        .sub-bar-icon {
            width:32px; height:32px; border-radius:9px;
            display:flex; align-items:center; justify-content:center;
            font-size:0.92rem; flex-shrink:0;
            background:rgba(255,255,255,0.6);
        }
        .sub-bar.trial .sub-bar-icon { color:#D97706; }
        .sub-bar.active .sub-bar-icon { color:#059669; }
        .sub-bar.expired .sub-bar-icon { color:#DC2626; }
        .sub-bar-text { flex:1; min-width:0; }
        .sub-bar-text strong { font-weight:800; }
        .sub-bar-text span { opacity:0.85; font-weight:500; }
        .sub-bar-btn {
            display:inline-flex; align-items:center; gap:0.35rem;
            padding:0.4rem 0.8rem; border-radius:8px;
            font-size:0.75rem; font-weight:700;
            text-decoration:none; white-space:nowrap;
            transition:all 0.2s ease;
        }
        .sub-bar.trial .sub-bar-btn {
            background:linear-gradient(135deg, #F59E0B, #D97706);
            color:#fff;
        }
        .sub-bar.active .sub-bar-btn {
            background:linear-gradient(135deg, #10B981, #059669);
            color:#fff;
        }
        .sub-bar.expired .sub-bar-btn {
            background:linear-gradient(135deg, #EF4444, #DC2626);
            color:#fff;
        }
        .sub-bar-btn:hover { transform:translateY(-1px); color:#fff; }

        /* ── VALUE CARDS (green gradients) ─────────────────── */
        .value-cards-grid {
            display:grid;
            grid-template-columns:repeat(3, 1fr);
            gap:0.75rem;
            margin-bottom:1rem;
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
        .value-card.week     { background:linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%); }
        .value-card.month    { background:linear-gradient(135deg, #10B981 0%, #059669 50%, #047857 100%); }
        .value-card.expenses { background:linear-gradient(135deg, #059669 0%, #047857 50%, #065F46 100%); }

        /* ── SUMMARY CARDS — WHITE CARD, COLORED ICONS ─────── */
        .sa-stats-grid {
            display:grid;
            grid-template-columns:repeat(6, 1fr);
            gap:0.6rem;
            margin-bottom:1.25rem;
        }
        @media (max-width:1199.98px) { .sa-stats-grid { grid-template-columns:repeat(3, 1fr); } }
        @media (max-width:767.98px)  { .sa-stats-grid { grid-template-columns:repeat(2, 1fr); } }
        @media (max-width:575.98px)  { .sa-stats-grid { grid-template-columns:1fr; } }

        .sa-mini-card {
            background:var(--bg-card);
            border-radius:12px;
            padding:0.7rem 0.75rem;
            border:1px solid var(--border-color);
            display:flex;
            flex-direction:column;
            align-items:flex-start;
            gap:0.3rem;
            transition:all 0.25s ease;
            box-shadow:var(--card-shadow);
            min-width:0;
            overflow:hidden;
            text-decoration:none;
            color:inherit;
        }
        .sa-mini-card:hover {
            transform:translateY(-3px);
            box-shadow:0 8px 24px rgba(15,23,42,0.1);
            border-color:var(--green-200);
        }
        body.dark-mode .sa-mini-card:hover { box-shadow:0 8px 24px rgba(0,0,0,0.4); }

        /* Colored icons — green, amber, teal, lime, red, purple */
        .sa-mini-icon {
            width:28px; height:28px; border-radius:8px;
            display:flex; align-items:center; justify-content:center;
            font-size:0.78rem; flex-shrink:0;
        }
        .sa-mini-icon.blue   { background:var(--green-50);  color:var(--primary); }
        .sa-mini-icon.amber  { background:var(--amber-50);  color:var(--amber-600); }
        .sa-mini-icon.teal   { background:var(--green-100); color:var(--green-700); }
        .sa-mini-icon.lime   { background:#F7FEE7;          color:#65A30D; }
        .sa-mini-icon.red    { background:var(--red-50);    color:var(--red-600); }
        .sa-mini-icon.purple { background:var(--purple-50); color:var(--purple-600); }
        body.dark-mode .sa-mini-icon.blue   { background:rgba(16,185,129,0.15); color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.amber  { background:rgba(245,158,11,0.15); color:#FBBF24; }
        body.dark-mode .sa-mini-icon.teal   { background:rgba(16,185,129,0.2);  color:#6EE7B7; }
        body.dark-mode .sa-mini-icon.lime   { background:rgba(101,163,13,0.15); color:#A3E635; }
        body.dark-mode .sa-mini-icon.red    { background:rgba(239,68,68,0.15);  color:#FCA5A5; }
        body.dark-mode .sa-mini-icon.purple { background:rgba(124,58,237,0.15); color:#A78BFA; }

        .sa-mini-label {
            font-size:0.6rem;
            color:var(--text-secondary);
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.03em;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            max-width:100%;
            width:100%;
        }
        .sa-mini-value {
            font-size:0.88rem;
            font-weight:900;
            color:var(--text-primary);
            line-height:1.1;
            letter-spacing:-0.02em;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            font-variant-numeric:tabular-nums;
            max-width:100%;
            width:100%;
        }

        /* ── CHART + DAILY TABLE ───────────────────────────── */
        .sa-card {
            background:var(--bg-card);
            border-radius:18px;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            overflow:hidden;
            width:100%;
            margin-bottom:1.25rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }
        .sa-card-header {
            padding:0.9rem 1.15rem;
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
            display:flex; align-items:center; justify-content:space-between;
            gap:0.75rem; flex-wrap:wrap;
        }
        .sa-card-header h3 {
            font-size:0.95rem; font-weight:700; margin:0;
            display:flex; align-items:center; gap:0.5rem;
        }
        .sa-card-header h3 i { opacity:0.9; }
        .sa-card-link {
            color:rgba(255,255,255,0.9);
            font-size:0.78rem; font-weight:600;
            text-decoration:none;
            display:inline-flex; align-items:center; gap:0.3rem;
        }
        .sa-card-link:hover { color:#fff; }

        .chart-wrap { padding:1rem 1.15rem 1.15rem; }
        .chart-canvas { width:100%; height:220px; display:block; }

        .daily-table {
            width:100%;
            border-collapse:collapse;
            font-size:0.82rem;
        }
        .daily-table th {
            text-align:left;
            padding:0.5rem 0.75rem;
            font-size:0.65rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.05em;
            color:var(--text-secondary);
            border-bottom:1px solid var(--border-color);
        }
        .daily-table td {
            padding:0.55rem 0.75rem;
            border-bottom:1px solid var(--border-color);
        }
        .daily-table tr:last-child td { border-bottom:none; }
        .daily-table .num {
            text-align:right;
            font-variant-numeric:tabular-nums;
            font-weight:700;
        }
        .daily-table .total { color:var(--green-700); }
        body.dark-mode .daily-table .total { color:#6EE7B7; }

        /* ── CONTENT GRID ──────────────────────────────────── */
        .sa-content-grid {
            display:grid;
            grid-template-columns:2fr 1fr;
            gap:1.25rem;
            margin-bottom:1.25rem;
        }
        @media (max-width:991.98px) { .sa-content-grid { grid-template-columns:1fr; } }

        .sa-section-header {
            padding:0.9rem 1.15rem;
            border-bottom:1px solid var(--border-color);
            display:flex; align-items:center; justify-content:space-between;
        }
        .sa-section-header h3 {
            font-size:0.95rem; font-weight:800; margin:0;
            display:flex; align-items:center; gap:0.5rem;
            color:var(--text-primary);
        }
        .sa-section-header h3 i {
            width:30px; height:30px; border-radius:8px;
            background:var(--green-50); color:var(--primary);
            display:flex; align-items:center; justify-content:center;
            font-size:0.8rem;
        }
        body.dark-mode .sa-section-header h3 i { color:#6EE7B7; }
        .sa-section-link {
            font-size:0.78rem; font-weight:700;
            color:var(--primary); text-decoration:none;
            display:inline-flex; align-items:center; gap:0.3rem;
        }
        .sa-section-link:hover { color:var(--primary-dk); }
        body.dark-mode .sa-section-link { color:#6EE7B7; }

        .sale-item {
            display:flex; align-items:center; gap:0.8rem;
            padding:0.75rem 1rem;
            transition:background 0.2s ease;
        }
        .sale-item:hover { background:var(--green-50); }
        body.dark-mode .sale-item:hover { background:rgba(16,185,129,0.1); }
        .sale-item:not(:last-child) { border-bottom:1px solid var(--border-color); }
        .sale-avatar {
            width:38px; height:38px; border-radius:10px;
            background:linear-gradient(135deg, #05472A, #10B981);
            color:#fff;
            display:flex; align-items:center; justify-content:center;
            font-size:0.85rem; flex-shrink:0;
        }
        .sale-info { flex:1; min-width:0; }
        .sale-info strong {
            display:block;
            font-size:0.85rem; font-weight:700;
            color:var(--text-primary);
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
        }
        .sale-info small {
            font-size:0.7rem; color:var(--text-secondary);
            display:flex; align-items:center; gap:0.3rem;
            margin-top:2px;
        }
        .sale-amount {
            font-size:0.9rem; font-weight:800;
            color:var(--green-700);
            white-space:nowrap;
            font-variant-numeric:tabular-nums;
        }
        body.dark-mode .sale-amount { color:#6EE7B7; }

        .info-row {
            display:flex; align-items:center; gap:0.7rem;
            padding:0.7rem 1rem;
            border-bottom:1px solid var(--border-color);
        }
        .info-row:last-child { border-bottom:none; }
        .info-row-icon {
            width:34px; height:34px; border-radius:9px;
            background:var(--green-50); color:var(--primary);
            display:flex; align-items:center; justify-content:center;
            font-size:0.85rem; flex-shrink:0;
        }
        body.dark-mode .info-row-icon { color:#6EE7B7; }
        .info-row-content { flex:1; min-width:0; }
        .info-row-label {
            font-size:0.65rem;
            color:var(--text-secondary);
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.05em;
            margin-bottom:0.1rem;
        }
        .info-row-value {
            font-size:0.88rem;
            font-weight:700;
            color:var(--text-primary);
            white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
        }
        .info-row-value.mono {
            font-family:'Courier New', monospace;
            font-size:0.84rem;
        }

        .sa-empty {
            text-align:center;
            padding:2.5rem 1.25rem;
            color:var(--text-secondary);
        }
        .sa-empty-icon {
            width:64px; height:64px;
            margin:0 auto 0.85rem;
            border-radius:16px;
            background:var(--green-50);
            color:var(--primary);
            display:flex; align-items:center; justify-content:center;
            font-size:1.5rem;
        }
        body.dark-mode .sa-empty-icon { color:#6EE7B7; }
        .sa-empty h4 {
            font-size:0.92rem; font-weight:800;
            color:var(--text-primary);
            margin-bottom:0.3rem;
        }
        .sa-empty p { font-size:0.8rem; margin-bottom:1rem; }
        .sa-empty-btn {
            display:inline-flex; align-items:center; gap:0.4rem;
            padding:0.55rem 1rem; border-radius:9px;
            background:linear-gradient(135deg, #05472A, #10B981);
            color:#fff; font-size:0.8rem; font-weight:700;
            text-decoration:none;
            box-shadow:0 4px 12px rgba(5,71,42,0.35);
        }
        .sa-empty-btn:hover { color:#fff; transform:translateY(-2px); }

        /* ── RESPONSIVE ────────────────────────────────────── */
        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .hero-banner { padding:1rem 1.15rem; }
            .hero-text h1 { font-size:1.1rem; }
            .hero-avatar { width:44px; height:44px; font-size:1.1rem; }
            .hero-right { width:100%; }
            .hero-btn { flex:1; justify-content:center; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <!-- HERO -->
            <div class="hero-banner">
                <div class="hero-content">
                    <div class="hero-left">
                        <div class="hero-avatar"><?= e($initial) ?></div>
                        <div class="hero-text">
                            <h1>Welcome back, <?= e($full_name) ?>! 👋</h1>
                            <p><i class="fas fa-store"></i> <?= e($pharmacy_name) ?></p>
                            <span class="hero-badge">
                                <i class="fas fa-user-shield"></i> <?= e($role_label) ?>
                            </span>
                        </div>
                    </div>
                    <div class="hero-right">
                        <a href="<?= APP_URL ?>/admin/pos.php" class="hero-btn primary">
                            <i class="fas fa-cash-register"></i> New Sale
                        </a>
                        <a href="<?= APP_URL ?>/admin/reports.php" class="hero-btn">
                            <i class="fas fa-chart-line"></i> Reports
                        </a>
                    </div>
                </div>
            </div>

            <!-- COMPACT TRIAL BANNER -->
            <?php if ($subscription_status === 'trial'): ?>
                <div class="sub-bar trial">
                    <div class="sub-bar-icon"><i class="fas fa-gift"></i></div>
                    <div class="sub-bar-text">
                        <strong>Trial Account</strong>
                        <span> — <?= $days_left > 0 ? $days_left . ' day' . ($days_left !== 1 ? 's' : '') . ' remaining' : 'expired' ?></span>
                    </div>
                    <a href="<?= APP_URL ?>/admin/subscription.php" class="sub-bar-btn">
                        <i class="fas fa-arrow-up-right-from-square"></i> Upgrade
                    </a>
                </div>
            <?php elseif ($subscription_status === 'active'): ?>
                <div class="sub-bar active">
                    <div class="sub-bar-icon"><i class="fas fa-circle-check"></i></div>
                    <div class="sub-bar-text">
                        <strong>Active Subscription</strong>
                        <span> — <?= $days_left > 0 ? $days_left . ' day' . ($days_left !== 1 ? 's' : '') . ' remaining' : 'active' ?></span>
                    </div>
                    <a href="<?= APP_URL ?>/admin/subscription.php" class="sub-bar-btn">
                        <i class="fas fa-cog"></i> Manage
                    </a>
                </div>
            <?php elseif (in_array($subscription_status, ['expired','suspended','cancelled'])): ?>
                <div class="sub-bar expired">
                    <div class="sub-bar-icon"><i class="fas fa-triangle-exclamation"></i></div>
                    <div class="sub-bar-text">
                        <strong>Subscription <?= e(ucfirst($subscription_status)) ?></strong>
                        <span> — renew to continue</span>
                    </div>
                    <a href="<?= APP_URL ?>/admin/subscription.php" class="sub-bar-btn">
                        <i class="fas fa-rotate-right"></i> Renew
                    </a>
                </div>
            <?php endif; ?>

            <!-- VALUE CARDS — GREEN GRADIENTS (kwanza) -->
            <div class="value-cards-grid">
                <div class="value-card week">
                    <div class="value-card-label"><i class="fas fa-calendar-week"></i> Sales This Week</div>
                    <div class="value-card-amount">TSh <?= number_format($sales_week) ?></div>
                    <div class="value-card-sub">Last 7 days</div>
                </div>
                <div class="value-card month">
                    <div class="value-card-label"><i class="fas fa-calendar-days"></i> Sales This Month</div>
                    <div class="value-card-amount">TSh <?= number_format($sales_month) ?></div>
                    <div class="value-card-sub">Last 30 days</div>
                </div>
                <div class="value-card expenses">
                    <div class="value-card-label"><i class="fas fa-money-bill-wave"></i> Expenses This Month</div>
                    <div class="value-card-amount">TSh <?= number_format($expenses_month) ?></div>
                    <div class="value-card-sub">Last 30 days</div>
                </div>
            </div>

            <!-- SUMMARY CARDS — WHITE CARDS, COLORED ICONS ONLY -->
            <div class="sa-stats-grid">
                <a href="<?= APP_URL ?>/admin/products.php" class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-pills"></i></div>
                    <div class="sa-mini-label">Total Products</div>
                    <div class="sa-mini-value"><?= number_format($total_products) ?></div>
                </a>
                <a href="<?= APP_URL ?>/admin/inventory.php?stock=low" class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-triangle-exclamation"></i></div>
                    <div class="sa-mini-label">Low Stock</div>
                    <div class="sa-mini-value"><?= number_format($low_stock_count) ?></div>
                </a>
                <a href="<?= APP_URL ?>/admin/sales.php" class="sa-mini-card">
                    <div class="sa-mini-icon teal"><i class="fas fa-receipt"></i></div>
                    <div class="sa-mini-label">Sales Today</div>
                    <div class="sa-mini-value"><?= number_format($sales_count_today) ?></div>
                </a>
                <a href="<?= APP_URL ?>/admin/sales.php" class="sa-mini-card">
                    <div class="sa-mini-icon lime"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div class="sa-mini-label">Revenue Today</div>
                    <div class="sa-mini-value">TSh <?= number_format($sales_amount_today) ?></div>
                </a>
                <a href="<?= APP_URL ?>/admin/expenses.php" class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="sa-mini-label">Expenses Today</div>
                    <div class="sa-mini-value">TSh <?= number_format($expenses_today) ?></div>
                </a>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon purple"><i class="fas fa-chart-line"></i></div>
                    <div class="sa-mini-label">Net Today</div>
                    <div class="sa-mini-value">TSh <?= number_format($net_today) ?></div>
                </div>
            </div>

            <!-- DAILY SALES TREND -->
            <div class="sa-card">
                <div class="sa-card-header">
                    <h3><i class="fas fa-chart-bar"></i> Daily Sales — Last 7 Days</h3>
                    <a href="<?= APP_URL ?>/admin/sales.php" class="sa-card-link">
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="chart-wrap">
                    <canvas id="dailyChart" class="chart-canvas"></canvas>
                </div>
                <div style="padding:0 0.5rem 0.5rem;">
                    <table class="daily-table">
                        <thead>
                            <tr>
                                <th>Day</th>
                                <th>Date</th>
                                <th style="text-align:right;">Sales</th>
                                <th style="text-align:right;">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_reverse($daily_sales) as $d): ?>
                                <tr>
                                    <td><strong><?= e($d['label']) ?></strong></td>
                                    <td style="color:var(--text-secondary);"><?= e($d['short']) ?></td>
                                    <td class="num"><?= number_format($d['count']) ?></td>
                                    <td class="num total">TSh <?= number_format($d['total']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- RECENT SALES + PHARMACY INFO -->
            <div class="sa-content-grid">
                <div class="sa-card">
                    <div class="sa-section-header">
                        <h3><i class="fas fa-receipt"></i> Recent Sales</h3>
                        <a href="<?= APP_URL ?>/admin/sales.php" class="sa-section-link">
                            View All <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    <?php if (empty($recent_sales)): ?>
                        <div class="sa-empty">
                            <div class="sa-empty-icon"><i class="fas fa-receipt"></i></div>
                            <h4>No sales yet</h4>
                            <p>Start selling by creating your first sale.</p>
                            <a href="<?= APP_URL ?>/admin/pos.php" class="sa-empty-btn">
                                <i class="fas fa-cash-register"></i> Create First Sale
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_sales as $sale): ?>
                            <div class="sale-item">
                                <div class="sale-avatar"><i class="fas fa-receipt"></i></div>
                                <div class="sale-info">
                                    <strong>Invoice #<?= e($sale['invoice_number'] ?? $sale['id'] ?? '—') ?></strong>
                                    <small>
                                        <i class="fas fa-user"></i> <?= e($sale['cashier_name'] ?? 'Cashier') ?>
                                        · <i class="fas fa-clock"></i>
                                        <?= date('d M Y, H:i', strtotime($sale['created_at'])) ?>
                                    </small>
                                </div>
                                <div class="sale-amount">TSh <?= number_format($sale['total_amount'] ?? 0) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="sa-card">
                    <div class="sa-section-header">
                        <h3><i class="fas fa-circle-info"></i> Pharmacy Info</h3>
                    </div>
                    <div>
                        <div class="info-row">
                            <div class="info-row-icon"><i class="fas fa-store"></i></div>
                            <div class="info-row-content">
                                <div class="info-row-label">Pharmacy Name</div>
                                <div class="info-row-value"><?= e($pharmacy_name) ?></div>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-row-icon"><i class="fas fa-barcode"></i></div>
                            <div class="info-row-content">
                                <div class="info-row-label">Pharmacy Code</div>
                                <div class="info-row-value mono"><?= e($pharmacy['pharmacy_code'] ?? '—') ?></div>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-row-icon"><i class="fas fa-users"></i></div>
                            <div class="info-row-content">
                                <div class="info-row-label">Customers</div>
                                <div class="info-row-value"><?= number_format($total_customers) ?></div>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-row-icon"><i class="fas fa-user-tie"></i></div>
                            <div class="info-row-content">
                                <div class="info-row-label">Team Members</div>
                                <div class="info-row-value"><?= number_format($total_employees) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        (function() {
            const data = <?= json_encode(array_map(fn($d) => [
                'label' => $d['label'],
                'total' => $d['total'],
                'short' => $d['short'],
            ], $daily_sales)) ?>;

            const canvas = document.getElementById('dailyChart');
            if (!canvas) return;

            function draw() {
                const dpr = window.devicePixelRatio || 1;
                const rect = canvas.getBoundingClientRect();
                canvas.width = rect.width * dpr;
                canvas.height = rect.height * dpr;
                const ctx = canvas.getContext('2d');
                ctx.scale(dpr, dpr);

                const W = rect.width;
                const H = rect.height;
                const padding = { top: 20, right: 16, bottom: 36, left: 56 };
                const chartW = W - padding.left - padding.right;
                const chartH = H - padding.top - padding.bottom;

                ctx.clearRect(0, 0, W, H);

                const maxVal = Math.max(...data.map(d => d.total), 1);
                const niceMax = Math.ceil(maxVal / 1000) * 1000 || 1000;

                ctx.strokeStyle = 'rgba(148, 163, 184, 0.2)';
                ctx.lineWidth = 1;
                const gridLines = 4;
                for (let i = 0; i <= gridLines; i++) {
                    const y = padding.top + (chartH / gridLines) * i;
                    ctx.beginPath();
                    ctx.moveTo(padding.left, y);
                    ctx.lineTo(W - padding.right, y);
                    ctx.stroke();

                    const val = niceMax - (niceMax / gridLines) * i;
                    ctx.fillStyle = '#94A3B8';
                    ctx.font = '10px Inter, sans-serif';
                    ctx.textAlign = 'right';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(val >= 1000 ? (val / 1000).toFixed(0) + 'k' : val, padding.left - 8, y);
                }

                const barCount = data.length;
                const gap = 12;
                const barW = (chartW - gap * (barCount - 1)) / barCount;

                data.forEach((d, i) => {
                    const barH = (d.total / niceMax) * chartH;
                    const x = padding.left + i * (barW + gap);
                    const y = padding.top + chartH - barH;

                    const grad = ctx.createLinearGradient(0, y, 0, y + barH);
                    grad.addColorStop(0, '#10B981');
                    grad.addColorStop(1, '#05472A');
                    ctx.fillStyle = grad;

                    const radius = Math.min(6, barW / 2, barH);
                    ctx.beginPath();
                    ctx.moveTo(x, y + barH);
                    ctx.lineTo(x, y + radius);
                    ctx.quadraticCurveTo(x, y, x + radius, y);
                    ctx.lineTo(x + barW - radius, y);
                    ctx.quadraticCurveTo(x + barW, y, x + barW, y + radius);
                    ctx.lineTo(x + barW, y + barH);
                    ctx.closePath();
                    ctx.fill();

                    if (d.total > 0) {
                        ctx.fillStyle = '#047857';
                        ctx.font = 'bold 10px Inter, sans-serif';
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'bottom';
                        const label = d.total >= 1000 ? (d.total / 1000).toFixed(1) + 'k' : d.total;
                        ctx.fillText(label, x + barW / 2, y - 4);
                    }

                    ctx.fillStyle = '#64748B';
                    ctx.font = 'bold 11px Inter, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'top';
                    ctx.fillText(d.label, x + barW / 2, padding.top + chartH + 8);
                });
            }

            draw();
            window.addEventListener('resize', draw);
        })();
    </script>

</body>
</html>