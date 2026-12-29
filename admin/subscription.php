<?php
// ================================================================
// FILE: admin/subscription.php
// Pharmacy Subscription — PROFESSIONAL GREEN THEME + DARK MODE
// ✅ Current subscription status (hero banner)
// ✅ Subscription info (plan, cycle, dates, days left)
// ✅ Plan comparison (packages zote)
// ✅ Payment history (invoices)
// ✅ Pending subscriptions
// ✅ Actions: request upgrade, view invoice, contact support
// ✅ Green theme (#05472A) + Dark mode
// ✅ Responsive
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Subscription';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy_code = $current_user['pharmacy_code'] ?? 'PHARM';
$errors = [];

// ── Fetch pharmacy + plan ──────────────────────────────────
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);
if (!$pharmacy) {
    $_SESSION['flash_error'] = 'Pharmacy not found.';
    redirect(APP_URL . '/admin/index.php');
}

$pharmacy_name = $pharmacy['pharmacy_name'] ?? $pharmacy_name;

$current_plan = null;
if (!empty($pharmacy['subscription_plan_id'])) {
    $current_plan = DB::one("SELECT * FROM subscription_plans WHERE id = ?", [$pharmacy['subscription_plan_id']]);
}

// ── Fetch all active plans ─────────────────────────────────
$plans = DB::all("
    SELECT * FROM subscription_plans
    WHERE is_active = 1
    ORDER BY price ASC
");

// ── Fetch subscriptions (invoices) for this pharmacy ───────
$subscriptions = DB::all("
    SELECT s.*, sp.plan_name, sp.plan_code, sp.billing_cycle AS plan_cycle,
           sp.max_employees, sp.max_products, sp.max_branches
    FROM subscriptions s
    LEFT JOIN subscription_plans sp ON sp.id = s.plan_id
    WHERE s.pharmacy_id = ?
    ORDER BY s.created_at DESC
    LIMIT 50
", [$pharmacy_id]);

// ── Current subscription (pending) ─────────────────────────
$pending_subscriptions = array_filter($subscriptions, fn($s) => $s['status'] === 'pending');
$paid_subscriptions = array_filter($subscriptions, fn($s) => $s['status'] === 'paid');

// ── Subscription status ────────────────────────────────────
$status = $pharmacy['status'] ?? 'trial';
$trial_ends = $pharmacy['trial_ends_at'] ?? null;
$sub_ends = $pharmacy['subscription_ends_at'] ?? null;
$sub_starts = $pharmacy['subscription_starts_at'] ?? null;

$days_left = 0;
$days_total = 0;
$progress_pct = 0;
$expiry_date = null;

if ($status === 'trial' && $trial_ends) {
    $days_left = max(0, (int) ceil((strtotime($trial_ends) - time()) / 86400));
    $days_total = 14;
    $expiry_date = $trial_ends;
} elseif ($sub_ends) {
    $days_left = max(0, (int) ceil((strtotime($sub_ends) - time()) / 86400));
    $days_total = 30;
    $expiry_date = $sub_ends;
} elseif ($trial_ends) {
    $days_left = max(0, (int) ceil((strtotime($trial_ends) - time()) / 86400));
    $days_total = 14;
    $expiry_date = $trial_ends;
}
if ($days_total > 0) {
    $progress_pct = min(100, round(($days_left / $days_total) * 100));
}

// ── Status color ───────────────────────────────────────────
if ($status === 'active') {
    $status_class = 'active';
    $status_label = 'Active';
    $status_icon = 'fa-circle-check';
} elseif ($status === 'trial') {
    $status_class = 'trial';
    $status_label = 'Trial';
    $status_icon = 'fa-gift';
} elseif ($status === 'expired') {
    $status_class = 'expired';
    $status_label = 'Expired';
    $status_icon = 'fa-triangle-exclamation';
} elseif ($status === 'suspended') {
    $status_class = 'suspended';
    $status_label = 'Suspended';
    $status_icon = 'fa-ban';
} elseif ($status === 'cancelled') {
    $status_class = 'cancelled';
    $status_label = 'Cancelled';
    $status_icon = 'fa-circle-xmark';
} else {
    $status_class = 'trial';
    $status_label = ucfirst($status);
    $status_icon = 'fa-circle-info';
}

// ── Stats ──────────────────────────────────────────────────
$total_paid = (float)($pharmacy['total_paid'] ?? 0);
$last_payment = $pharmacy['last_payment_at'] ?? null;
$total_invoices = count($subscriptions);
$pending_count = count($pending_subscriptions);

// ── Initial ────────────────────────────────────────────────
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
        .sa-btn-soft {
            background:var(--green-50); color:var(--green-700);
            border:1px solid var(--green-200);
        }
        .sa-btn-soft:hover {
            background:var(--green-100); color:var(--green-700);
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
        .sa-alert.info    { background:var(--green-50); color:var(--green-700); border-left:4px solid var(--green-500); }
        body.dark-mode .sa-alert.success,
        body.dark-mode .sa-alert.info { color:#6EE7B7; }
        body.dark-mode .sa-alert.error { color:#FCA5A5; }
        .sa-alert ul { margin:0; padding-left:1.2rem; }
        .sa-alert i { flex-shrink:0; }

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
        .hero-banner.active { background:linear-gradient(135deg, #059669 0%, #047857 50%, #065F46 100%); }
        .hero-banner.trial { background:linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%); }
        .hero-banner.expired,
        .hero-banner.suspended,
        .hero-banner.cancelled { background:linear-gradient(135deg, #DC2626 0%, #B91C1C 50%, #991B1B 100%); }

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
        .hero-text h1 {
            font-size:1.5rem;
            font-weight:800;
            color:#fff;
            letter-spacing:-0.02em;
            margin:0 0 0.35rem;
            line-height:1.2;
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

        /* STATS */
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
        body.dark-mode .stat-icon.green { color:#6EE7B7; }
        body.dark-mode .stat-icon.blue  { color:#6EE7B7; }
        body.dark-mode .stat-icon.amber { color:#FBBF24; }
        body.dark-mode .stat-icon.red   { color:#FCA5A5; }
        body.dark-mode .stat-icon.purple{ color:#A78BFA; }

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
        .sa-card-header.pricing { background:linear-gradient(135deg, #10B981 0%, #059669 100%); }
        .sa-card-header.warning { background:linear-gradient(135deg, #F59E0B 0%, #D97706 100%); }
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

        /* CURRENT PLAN CARD */
        .plan-current-card {
            background:linear-gradient(135deg, var(--green-50) 0%, var(--bg-card) 50%);
            border:2px solid var(--green-200);
            border-radius:16px;
            padding:1.5rem;
            position:relative;
            overflow:hidden;
        }
        body.dark-mode .plan-current-card {
            background:linear-gradient(135deg, rgba(16,185,129,0.1) 0%, var(--bg-card) 50%);
            border-color:rgba(16,185,129,0.3);
        }
        .plan-current-card::before {
            content:'';
            position:absolute;
            top:0; left:0;
            width:100%; height:4px;
            background:linear-gradient(90deg, #05472A, #10B981);
        }

        .plan-current-grid {
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:1rem;
            margin-top:1rem;
        }
        @media (max-width:575.98px) {
            .plan-current-grid { grid-template-columns:1fr; }
        }
        .plan-info-item {
            padding:0.75rem 0.9rem;
            background:var(--bg-card);
            border-radius:10px;
            border:1px solid var(--border-color);
            display:flex;
            align-items:center;
            gap:0.65rem;
        }
        .plan-info-icon {
            width:34px; height:34px;
            border-radius:9px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.85rem;
            flex-shrink:0;
            background:var(--green-50);
            color:var(--primary);
        }
        body.dark-mode .plan-info-icon { color:#6EE7B7; }
        .plan-info-body { min-width:0; flex:1; }
        .plan-info-label {
            font-size:0.65rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.04em;
            color:var(--text-secondary);
            margin-bottom:0.15rem;
        }
        .plan-info-value {
            font-size:0.88rem;
            font-weight:700;
            color:var(--text-primary);
        }

        /* PROGRESS BAR */
        .plan-progress {
            margin-top:1rem;
        }
        .plan-progress-label {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:0.5rem;
            font-size:0.78rem;
            font-weight:600;
        }
        .plan-progress-label span:first-child { color:var(--text-secondary); }
        .plan-progress-label span:last-child { color:var(--primary); font-weight:700; }
        body.dark-mode .plan-progress-label span:last-child { color:#6EE7B7; }

        .plan-progress-bar {
            height:8px;
            background:var(--slate-200);
            border-radius:4px;
            overflow:hidden;
        }
        body.dark-mode .plan-progress-bar { background:#334155; }
        .plan-progress-fill {
            height:100%;
            border-radius:4px;
            background:linear-gradient(90deg, #05472A, #10B981);
            transition:width 0.5s ease;
        }
        .plan-progress-fill.warning { background:linear-gradient(90deg, #F59E0B, #D97706); }
        .plan-progress-fill.danger { background:linear-gradient(90deg, #EF4444, #DC2626); }

        /* PLANS COMPARISON */
        .plans-grid {
            display:grid;
            grid-template-columns:repeat(auto-fill, minmax(240px, 1fr));
            gap:1rem;
        }
        @media (max-width:575.98px) {
            .plans-grid { grid-template-columns:1fr; }
        }

        .plan-card {
            position:relative;
            background:var(--bg-card);
            border:2px solid var(--border-color);
            border-radius:14px;
            padding:1.25rem 1rem;
            transition:all 0.25s cubic-bezier(0.16,1,0.3,1);
            display:flex;
            flex-direction:column;
            gap:0.15rem;
            overflow:hidden;
        }
        .plan-card::before {
            content:'';
            position:absolute;
            top:0; left:0; right:0;
            height:4px;
            background:linear-gradient(90deg, #10B981, #059669);
            opacity:0;
            transition:opacity 0.25s ease;
        }
        .plan-card:hover {
            border-color:var(--green-200);
            transform:translateY(-4px);
            box-shadow:0 14px 30px rgba(5,71,42,0.15);
        }
        .plan-card:hover::before { opacity:1; }
        .plan-card.current {
            border-color:var(--primary);
            background:linear-gradient(180deg, var(--green-50) 0%, var(--bg-card) 100%);
            box-shadow:0 0 0 3px rgba(5,71,42,0.15), 0 10px 26px rgba(5,71,42,0.15);
        }
        body.dark-mode .plan-card.current {
            border-color:var(--primary-lt);
            background:linear-gradient(180deg, rgba(16,185,129,0.1) 0%, var(--bg-card) 100%);
            box-shadow:0 0 0 3px rgba(16,185,129,0.2), 0 10px 26px rgba(0,0,0,0.4);
        }
        .plan-card.current::before { opacity:1; }

        .plan-card-badge {
            position:absolute;
            top:10px; right:10px;
            background:linear-gradient(135deg, #05472A, #10B981);
            color:#fff;
            font-size:0.6rem;
            font-weight:800;
            padding:0.2rem 0.55rem;
            border-radius:12px;
            text-transform:uppercase;
            letter-spacing:0.05em;
            box-shadow:0 2px 8px rgba(5,71,42,0.4);
        }
        .plan-card-name {
            font-size:0.95rem;
            font-weight:800;
            color:var(--text-primary);
            line-height:1.2;
            margin-bottom:0.2rem;
            padding-right:4rem;
        }
        .plan-card-code {
            font-size:0.65rem;
            font-weight:700;
            color:var(--text-secondary);
            text-transform:uppercase;
            letter-spacing:0.05em;
            margin-bottom:0.5rem;
        }
        .plan-card-price {
            font-size:1.4rem;
            font-weight:900;
            color:var(--primary);
            letter-spacing:-0.02em;
            line-height:1.1;
            margin-bottom:0.2rem;
        }
        body.dark-mode .plan-card-price { color:#6EE7B7; }
        .plan-card-cycle {
            font-size:0.7rem;
            color:var(--text-secondary);
            font-weight:600;
            margin-bottom:0.75rem;
        }
        .plan-card-divider {
            height:1px;
            background:repeating-linear-gradient(to right, var(--border-color) 0, var(--border-color) 4px, transparent 4px, transparent 8px);
            margin:0.5rem 0;
        }
        .plan-card-features {
            display:flex;
            flex-direction:column;
            gap:0.35rem;
            margin-top:0.5rem;
            margin-bottom:0.75rem;
        }
        .plan-card-feature {
            display:flex;
            align-items:center;
            gap:0.4rem;
            font-size:0.75rem;
            color:var(--text-secondary);
            font-weight:500;
        }
        .plan-card-feature i {
            color:var(--green-600);
            font-size:0.65rem;
            flex-shrink:0;
        }
        body.dark-mode .plan-card-feature i { color:#6EE7B7; }
        .plan-card-action {
            margin-top:auto;
        }

        /* PAYMENT HISTORY TABLE */
        .table-wrap {
            overflow-x:auto;
            border-radius:10px;
            border:1px solid var(--border-color);
            background:var(--bg-card);
        }
        .table-wrap::-webkit-scrollbar { height:8px; }
        .table-wrap::-webkit-scrollbar-track { background:var(--slate-100); }
        .table-wrap::-webkit-scrollbar-thumb { background:var(--green-500); border-radius:4px; }

        .data-table {
            width:100%;
            border-collapse:separate;
            border-spacing:0;
            font-size:0.82rem;
            min-width:700px;
        }
        .data-table thead { background:var(--slate-50); }
        body.dark-mode .data-table thead { background:#0F172A; }
        .data-table th {
            text-align:left;
            padding:0.75rem 1rem;
            font-size:0.65rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.05em;
            color:var(--text-secondary);
            border-bottom:2px solid var(--green-500);
            white-space:nowrap;
        }
        .data-table td {
            padding:0.85rem 1rem;
            border-bottom:1px solid var(--border-color);
            vertical-align:middle;
            color:var(--text-primary);
        }
        .data-table tbody tr:last-child td { border-bottom:none; }
        .data-table tbody tr:hover td { background:var(--green-50); }
        body.dark-mode .data-table tbody tr:hover td { background:rgba(16,185,129,0.08); }

        .invoice-code {
            font-family:'Courier New', monospace;
            font-size:0.75rem;
            font-weight:700;
            color:var(--text-primary);
            background:var(--slate-100);
            padding:0.2rem 0.5rem;
            border-radius:6px;
            display:inline-block;
            white-space:nowrap;
        }

        .badge {
            display:inline-flex;
            align-items:center;
            gap:0.3rem;
            padding:0.22rem 0.6rem;
            border-radius:16px;
            font-size:0.65rem;
            font-weight:700;
            border:1px solid transparent;
            white-space:nowrap;
        }
        .badge.pending  { background:var(--amber-50); color:var(--amber-700); border-color:#FDE68A; }
        .badge.paid     { background:var(--green-50); color:var(--green-700); border-color:var(--green-200); }
        .badge.failed   { background:var(--red-50);   color:var(--red-600);   border-color:var(--red-200); }
        .badge.cancelled{ background:var(--slate-100); color:var(--slate-600); border-color:var(--slate-200); }
        body.dark-mode .badge.pending  { color:#FBBF24; }
        body.dark-mode .badge.paid     { color:#6EE7B7; }
        body.dark-mode .badge.failed   { color:#FCA5A5; }

        /* EMPTY STATE */
        .sa-empty {
            text-align:center;
            padding:3rem 1rem;
            color:var(--text-secondary);
        }
        .sa-empty-icon {
            width:64px; height:64px;
            margin:0 auto 1rem;
            border-radius:18px;
            background:var(--green-50);
            color:var(--primary);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.5rem;
        }
        body.dark-mode .sa-empty-icon { color:var(--primary-lt); }
        .sa-empty h4 { font-size:1rem; font-weight:800; color:var(--text-primary); margin-bottom:0.35rem; }
        .sa-empty p { font-size:0.85rem; }

        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.3rem; }
            .hero-banner { padding:1.25rem 1.25rem; }
            .hero-text h1 { font-size:1.2rem; }
            .hero-avatar { width:52px; height:52px; font-size:1.25rem; }
            .hero-content { flex-direction:column; align-items:flex-start; }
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
                    <h1><i class="fas fa-rotate"></i> Subscription</h1>
                    <p>Manage your pharmacy subscription — plan, invoices, and payments.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/index.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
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

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <span><?= e($_SESSION['flash_error']) ?></span>
                </div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

            <!-- HERO BANNER -->
            <div class="hero-banner <?= $status_class ?>">
                <div class="hero-content">
                    <div class="hero-left">
                        <div class="hero-avatar">
                            <i class="fas <?= $status_icon ?>"></i>
                        </div>
                        <div class="hero-text">
                            <h1><?= e($current_plan['plan_name'] ?? 'No Plan') ?></h1>
                            <p>
                                <i class="fas fa-store"></i>
                                <?= e($pharmacy_name) ?>
                                <?php if ($current_plan): ?>
                                    <span style="opacity:0.5;">·</span>
                                    <i class="fas fa-box-open"></i>
                                    <?= e(ucfirst($current_plan['billing_cycle'])) ?>
                                <?php endif; ?>
                            </p>
                            <div class="hero-badges">
                                <span class="hero-badge">
                                    <i class="fas <?= $status_icon ?>"></i>
                                    <?= e($status_label) ?>
                                </span>
                                <?php if ($days_left > 0): ?>
                                    <span class="hero-badge">
                                        <i class="fas fa-clock"></i>
                                        <?= $days_left ?> day<?= $days_left !== 1 ? 's' : '' ?> left
                                    </span>
                                <?php endif; ?>
                                <?php if ($current_plan): ?>
                                    <span class="hero-badge">
                                        <i class="fas fa-money-bill-wave"></i>
                                        TSh <?= number_format((float)$current_plan['price']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="hero-right">
                        <?php if ($status !== 'active'): ?>
                            <a href="#plans-section" class="sa-btn sa-btn-primary" style="background:rgba(255,255,255,0.2);border:1px solid rgba(255,255,255,0.3);">
                                <i class="fas fa-arrow-up"></i> Upgrade Plan
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card green">
                    <div class="stat-icon green"><i class="fas fa-circle-check"></i></div>
                    <div class="stat-value"><?= e(ucfirst($status)) ?></div>
                    <div class="stat-label">Current Status</div>
                    <div class="stat-sub"><?= e($current_plan['plan_name'] ?? 'No plan') ?></div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-icon blue"><i class="fas fa-clock"></i></div>
                    <div class="stat-value"><?= number_format($days_left) ?></div>
                    <div class="stat-label">Days Left</div>
                    <div class="stat-sub"><?= $expiry_date ? date('d M Y', strtotime($expiry_date)) : 'No expiry' ?></div>
                </div>
                <div class="stat-card amber">
                    <div class="stat-icon amber"><i class="fas fa-file-invoice"></i></div>
                    <div class="stat-value"><?= number_format($total_invoices) ?></div>
                    <div class="stat-label">Total Invoices</div>
                    <div class="stat-sub"><?= $pending_count ?> pending</div>
                </div>
                <div class="stat-card purple">
                    <div class="stat-icon purple"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div class="stat-value">TSh <?= number_format($total_paid) ?></div>
                    <div class="stat-label">Total Paid</div>
                    <div class="stat-sub"><?= $last_payment ? date('d M Y', strtotime($last_payment)) : 'No payment yet' ?></div>
                </div>
            </div>

            <!-- CURRENT PLAN CARD -->
            <div class="sa-card">
                <div class="sa-card-header">
                    <div class="sa-card-title">
                        <i class="fas fa-crown"></i>
                        Current Plan Details
                    </div>
                    <span class="sa-count-badge"><?= e($status_label) ?></span>
                </div>
                <div class="sa-card-body">
                    <?php if ($current_plan): ?>
                        <div class="plan-current-card">
                            <h3 style="font-size:1.15rem;font-weight:800;color:var(--text-primary);margin-bottom:0.35rem;">
                                <?= e($current_plan['plan_name']) ?>
                                <span style="font-size:0.7rem;font-weight:600;color:var(--text-secondary);margin-left:0.5rem;">
                                    (<?= e($current_plan['plan_code']) ?>)
                                </span>
                            </h3>
                            <p style="font-size:0.85rem;color:var(--text-secondary);margin-bottom:0.5rem;">
                                <?= e(ucfirst($current_plan['billing_cycle'])) ?> billing cycle
                                <?php if ($current_plan['features']): ?>
                                    · <?php $feat = json_decode($current_plan['features'], true); echo e($feat['desc'] ?? ''); ?>
                                <?php endif; ?>
                            </p>

                            <div class="plan-current-grid">
                                <div class="plan-info-item">
                                    <div class="plan-info-icon"><i class="fas fa-money-bill-wave"></i></div>
                                    <div class="plan-info-body">
                                        <div class="plan-info-label">Price</div>
                                        <div class="plan-info-value">TSh <?= number_format((float)$current_plan['price']) ?></div>
                                    </div>
                                </div>
                                <div class="plan-info-item">
                                    <div class="plan-info-icon"><i class="fas fa-calendar-check"></i></div>
                                    <div class="plan-info-body">
                                        <div class="plan-info-label">Billing Cycle</div>
                                        <div class="plan-info-value"><?= e(ucfirst($current_plan['billing_cycle'])) ?></div>
                                    </div>
                                </div>
                                <div class="plan-info-item">
                                    <div class="plan-info-icon"><i class="fas fa-users"></i></div>
                                    <div class="plan-info-body">
                                        <div class="plan-info-label">Max Employees</div>
                                        <div class="plan-info-value"><?= $current_plan['max_employees'] >= 999 ? '∞' : number_format($current_plan['max_employees']) ?></div>
                                    </div>
                                </div>
                                <div class="plan-info-item">
                                    <div class="plan-info-icon"><i class="fas fa-pills"></i></div>
                                    <div class="plan-info-body">
                                        <div class="plan-info-label">Max Products</div>
                                        <div class="plan-info-value"><?= $current_plan['max_products'] >= 999 ? '∞' : number_format($current_plan['max_products']) ?></div>
                                    </div>
                                </div>
                                <div class="plan-info-item">
                                    <div class="plan-info-icon"><i class="fas fa-code-branch"></i></div>
                                    <div class="plan-info-body">
                                        <div class="plan-info-label">Max Branches</div>
                                        <div class="plan-info-value"><?= $current_plan['max_branches'] >= 999 ? '∞' : number_format($current_plan['max_branches']) ?></div>
                                    </div>
                                </div>
                                <div class="plan-info-item">
                                    <div class="plan-info-icon"><i class="fas fa-gift"></i></div>
                                    <div class="plan-info-body">
                                        <div class="plan-info-label">Trial Period</div>
                                        <div class="plan-info-value"><?= (int)$current_plan['trial_days'] ?> days</div>
                                    </div>
                                </div>
                            </div>

                            <?php if ($expiry_date): ?>
                                <div class="plan-progress">
                                    <div class="plan-progress-label">
                                        <span>Time remaining</span>
                                        <span><?= $progress_pct ?>%</span>
                                    </div>
                                    <div class="plan-progress-bar">
                                        <div class="plan-progress-fill <?= $progress_pct < 20 ? 'danger' : ($progress_pct < 50 ? 'warning' : '') ?>" style="width:<?= $progress_pct ?>%"></div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($pending_count > 0): ?>
                                <div style="margin-top:1rem;padding:0.85rem 1rem;background:var(--amber-50);border-left:4px solid var(--amber-500);border-radius:10px;font-size:0.82rem;color:var(--amber-700);font-weight:600;display:flex;align-items:center;gap:0.5rem;">
                                    <i class="fas fa-triangle-exclamation"></i>
                                    <span>You have <strong><?= $pending_count ?></strong> pending invoice<?= $pending_count > 1 ? 's' : '' ?>. Please complete payment to keep your account active.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="sa-empty">
                            <div class="sa-empty-icon"><i class="fas fa-crown"></i></div>
                            <h4>No plan selected</h4>
                            <p>Contact support to set up your subscription plan.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PLANS COMPARISON -->
            <div class="sa-card" id="plans-section">
                <div class="sa-card-header pricing">
                    <div class="sa-card-title">
                        <i class="fas fa-box-open"></i>
                        Available Plans
                    </div>
                    <span class="sa-count-badge"><?= count($plans) ?> plan<?= count($plans) !== 1 ? 's' : '' ?></span>
                </div>
                <div class="sa-card-body">
                    <?php if (empty($plans)): ?>
                        <div class="sa-empty">
                            <div class="sa-empty-icon"><i class="fas fa-box-open"></i></div>
                            <h4>No plans available</h4>
                            <p>Contact support for subscription options.</p>
                        </div>
                    <?php else: ?>
                        <div class="plans-grid">
                            <?php foreach ($plans as $plan):
                                $is_current = ($current_plan && (int)$plan['id'] === (int)$current_plan['id']);
                                $cycle_labels = [
                                    'monthly' => 'Monthly',
                                    'quarterly' => '3 Months',
                                    'semi_annual' => '6 Months',
                                    'annual' => 'Annual',
                                ];
                                $cycle_label = $cycle_labels[$plan['billing_cycle']] ?? ucfirst($plan['billing_cycle']);
                                $features = json_decode($plan['features'] ?? '{}', true);
                            ?>
                                <div class="plan-card <?= $is_current ? 'current' : '' ?>">
                                    <?php if ($is_current): ?>
                                        <span class="plan-card-badge">
                                            <i class="fas fa-check"></i> Current
                                        </span>
                                    <?php endif; ?>
                                    <div class="plan-card-name"><?= e($plan['plan_name']) ?></div>
                                    <div class="plan-card-code"><?= e($plan['plan_code']) ?></div>
                                    <div class="plan-card-price">TSh <?= number_format((float)$plan['price']) ?></div>
                                    <div class="plan-card-cycle">/ <?= e($cycle_label) ?></div>
                                    <div class="plan-card-divider"></div>
                                    <div class="plan-card-features">
                                        <div class="plan-card-feature">
                                            <i class="fas fa-users"></i>
                                            <?= $plan['max_employees'] >= 999 ? 'Unlimited' : number_format($plan['max_employees']) ?> employees
                                        </div>
                                        <div class="plan-card-feature">
                                            <i class="fas fa-pills"></i>
                                            <?= $plan['max_products'] >= 999 ? 'Unlimited' : number_format($plan['max_products']) ?> products
                                        </div>
                                        <div class="plan-card-feature">
                                            <i class="fas fa-code-branch"></i>
                                            <?= $plan['max_branches'] >= 999 ? 'Unlimited' : number_format($plan['max_branches']) ?> branch<?= $plan['max_branches'] > 1 ? 'es' : '' ?>
                                        </div>
                                        <div class="plan-card-feature">
                                            <i class="fas fa-gift"></i>
                                            <?= (int)$plan['trial_days'] ?> days trial
                                        </div>
                                        <?php if (!empty($features['support'])): ?>
                                            <div class="plan-card-feature">
                                                <i class="fas fa-headset"></i>
                                                <?= e(ucfirst($features['support'])) ?> support
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="plan-card-action">
                                        <?php if ($is_current): ?>
                                            <button type="button" class="sa-btn sa-btn-soft" style="width:100%;justify-content:center;" disabled>
                                                <i class="fas fa-check"></i> Current Plan
                                            </button>
                                        <?php else: ?>
                                            <a href="<?= APP_URL ?>/admin/subscription-request.php?plan=<?= (int)$plan['id'] ?>"
                                               class="sa-btn sa-btn-primary" style="width:100%;justify-content:center;">
                                                <i class="fas fa-arrow-up"></i> Request Upgrade
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PAYMENT HISTORY -->
            <div class="sa-card">
                <div class="sa-card-header">
                    <div class="sa-card-title">
                        <i class="fas fa-file-invoice"></i>
                        Payment History
                    </div>
                    <span class="sa-count-badge"><?= count($subscriptions) ?> invoice<?= count($subscriptions) !== 1 ? 's' : '' ?></span>
                </div>
                <div class="sa-card-body">
                    <?php if (empty($subscriptions)): ?>
                        <div class="sa-empty">
                            <div class="sa-empty-icon"><i class="fas fa-file-invoice"></i></div>
                            <h4>No invoices yet</h4>
                            <p>Your payment history will appear here once you have invoices.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Plan</th>
                                        <th>Cycle</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Period</th>
                                        <th>Paid At</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subscriptions as $s):
                                        $s_status = $s['status'] ?? 'pending';
                                        $s_cycle = $s['billing_cycle'] ?? 'monthly';
                                        $cycle_labels = [
                                            'monthly' => 'Monthly',
                                            'quarterly' => '3 Months',
                                            'semi_annual' => '6 Months',
                                            'annual' => 'Annual',
                                        ];
                                    ?>
                                        <tr>
                                            <td>
                                                <span class="invoice-code"><?= e($s['invoice_number'] ?? '—') ?></span>
                                            </td>
                                            <td>
                                                <strong style="font-size:0.82rem;"><?= e($s['plan_name'] ?? '—') ?></strong>
                                            </td>
                                            <td style="font-size:0.78rem;color:var(--text-secondary);font-weight:600;">
                                                <?= e($cycle_labels[$s_cycle] ?? ucfirst($s_cycle)) ?>
                                            </td>
                                            <td>
                                                <strong style="font-variant-numeric:tabular-nums;">TSh <?= number_format((float)$s['amount']) ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge <?= e($s_status) ?>">
                                                    <i class="fas <?= $s_status === 'paid' ? 'fa-circle-check' : ($s_status === 'pending' ? 'fa-clock' : ($s_status === 'failed' ? 'fa-times-circle' : 'fa-circle-xmark')) ?>"></i>
                                                    <?= e(ucfirst($s_status)) ?>
                                                </span>
                                            </td>
                                            <td style="font-size:0.75rem;color:var(--text-secondary);white-space:nowrap;">
                                                <?= $s['period_start'] ? date('d M Y', strtotime($s['period_start'])) : '—' ?>
                                                <?= $s['period_start'] && $s['period_end'] ? ' → ' : '' ?>
                                                <?= $s['period_end'] ? date('d M Y', strtotime($s['period_end'])) : '' ?>
                                            </td>
                                            <td style="font-size:0.75rem;color:var(--text-secondary);white-space:nowrap;">
                                                <?= $s['paid_at'] ? date('d M Y, H:i', strtotime($s['paid_at'])) : '—' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SUPPORT CARD -->
            <div class="sa-card">
                <div class="sa-card-body">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
                        <div style="display:flex;align-items:center;gap:0.85rem;min-width:0;flex:1;">
                            <div style="width:48px;height:48px;border-radius:12px;background:linear-gradient(135deg,var(--primary),var(--primary-lt));display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.1rem;flex-shrink:0;">
                                <i class="fas fa-headset"></i>
                            </div>
                            <div>
                                <h3 style="font-size:0.95rem;font-weight:800;color:var(--text-primary);margin-bottom:0.2rem;">
                                    Need help with your subscription?
                                </h3>
                                <p style="font-size:0.82rem;color:var(--text-secondary);margin:0;">
                                    Contact support for billing questions, plan changes, or payment issues.
                                </p>
                            </div>
                        </div>
                        <a href="<?= APP_URL ?>/admin/support.php" class="sa-btn sa-btn-primary">
                            <i class="fas fa-life-ring"></i> Contact Support
                        </a>
                    </div>
                </div>
            </div>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>