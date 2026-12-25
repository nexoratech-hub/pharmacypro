<?php
// ================================================================
// FILE: super-admin/pharmacy-view.php
// GREEN THEME (#05472A) + Dynamic Modules
// ✅ Green theme sawa na sidebar
// ✅ Modules zinasomwa kutoka pharmacy_modules (source of truth)
// ✅ Trial status inaonyeshwa (trial_ends_at, is_enabled, disabled_at)
// ✅ Subscription billing_cycle inaonyeshwa kwa label nzuri
// ✅ Link ya subscription-view.php kwenye subscriptions
// ✅ Dark mode support
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'View Pharmacy';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Cycle labels ──────────────────────────────────────────
$cycle_labels = [
    'monthly'     => 'Monthly',
    'quarterly'   => '3 Months',
    'semi_annual' => '6 Months',
    'annual'      => 'Annual',
];

// ── Get pharmacy ID ────────────────────────────────────────
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['flash_error'] = 'Invalid pharmacy ID.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

// ── Fetch pharmacy + plan ──────────────────────────────────
$pharmacy = DB::one("
    SELECT p.*, sp.plan_name, sp.plan_code, sp.billing_cycle, sp.price AS plan_price,
           sp.max_branches, sp.max_employees, sp.max_products, sp.trial_days
    FROM pharmacies p
    LEFT JOIN subscription_plans sp ON sp.id = p.subscription_plan_id
    WHERE p.id = ?
", [$id]);

if (!$pharmacy) {
    $_SESSION['flash_error'] = 'Pharmacy not found.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

// ── Fetch related data ─────────────────────────────────────
$branches = DB::all("
    SELECT * FROM branches
    WHERE pharmacy_id = ?
    ORDER BY is_headquarters DESC, branch_name ASC
", [$id]);

$users = DB::all("
    SELECT u.*, r.role_name, r.role_code, b.branch_name
    FROM users u
    LEFT JOIN roles r ON r.id = u.role_id
    LEFT JOIN branches b ON b.id = u.branch_id
    WHERE u.pharmacy_id = ?
    ORDER BY u.created_at DESC
", [$id]);

$subscriptions = DB::all("
    SELECT s.*, sp.plan_name, sp.plan_code
    FROM subscriptions s
    LEFT JOIN subscription_plans sp ON sp.id = s.plan_id
    WHERE s.pharmacy_id = ?
    ORDER BY s.created_at DESC
    LIMIT 10
", [$id]);

// Latest subscription (kwa overview)
$latest_sub = $subscriptions[0] ?? null;

// ── Fetch modules KUTOKA pharmacy_modules ──────────────────
// Source of truth ni pharmacy_modules (zilizojazwa na add/edit).
$modules = DB::all("
    SELECT m.*,
           pm.is_enabled,
           pm.enabled_at,
           pm.trial_ends_at,
           pm.disabled_at,
           pm.enabled_by,
           pm.notes
    FROM pharmacy_modules pm
    INNER JOIN modules m ON m.id = pm.module_id
    WHERE pm.pharmacy_id = ?
    ORDER BY m.sort_order ASC
", [$id]);

// ── Stats ──────────────────────────────────────────────────
$total_branches  = count($branches);
$total_users     = count($users);
$total_modules   = count($modules);
$active_modules  = 0;
$trial_active    = 0;
$trial_expired   = 0;

foreach ($modules as $m) {
    $is_enabled = !empty($m['is_enabled']);
    $trial_ends = $m['trial_ends_at'] ?? null;
    $trial_exp  = $trial_ends && strtotime($trial_ends) < time();

    if ($is_enabled) {
        $active_modules++;
        if ($trial_ends && !$trial_exp) {
            $trial_active++;
        }
    }
    if ($trial_exp) {
        $trial_expired++;
    }
}

$status = $pharmacy['status'] ?? 'trial';
$status_class = [
    'active'    => 'green',
    'trial'     => 'amber',
    'expired'   => 'red',
    'suspended' => 'gray',
    'cancelled' => 'gray',
][$status] ?? 'gray';

// Subscription status ya latest (kwa overview)
$sub_status = $latest_sub['status'] ?? null;
$sub_status_class = [
    'paid'      => 'green',
    'pending'   => 'amber',
    'failed'    => 'red',
    'cancelled' => 'gray',
    'refunded'  => 'gray',
][$sub_status] ?? 'gray';

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($pharmacy['pharmacy_name']) ?></title>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           SELF-CONTAINED CSS — GREEN THEME #05472A
           ============================================================ */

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
            --red-200:    #FECACA;
            --red-500:    #EF4444;
            --red-600:    #DC2626;
            --red-700:    #B91C1C;

            --amber-50:   #FFFBEB;
            --amber-500:  #F59E0B;
            --amber-600:  #D97706;
            --amber-700:  #B45309;

            --purple-50:  #F5F3FF;
            --purple-500: #8B5CF6;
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

            /* Dark mode vars */
            --bg-body: #F8FAFC;
            --bg-card: #ffffff;
            --text-primary: #1E293B;
            --text-secondary: #64748B;
            --text-muted: #94A3B8;
            --border-color: #E2E8F0;

            --sidebar-w: 280px;
            --sidebar-w-collapsed: 76px;
            --header-h:  70px;
        }

        body.dark-mode {
            --bg-body: #0F172A;
            --bg-card: #1E293B;
            --text-primary: #F1F5F9;
            --text-secondary: #94A3B8;
            --text-muted: #64748B;
            --border-color: #334155;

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
            --red-200: rgba(239, 68, 68, 0.3);
            --amber-50: rgba(245, 158, 11, 0.15);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-body);
            background-image:
                radial-gradient(at 0% 0%, rgba(5, 71, 42, 0.06) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16, 185, 129, 0.05) 0px, transparent 50%);
            background-attachment: fixed;
            color: var(--text-primary);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            transition: background 0.3s ease, color 0.3s ease;
        }

        a { text-decoration: none; }
        button { font-family: inherit; }

        .sa-main {
            margin-left: var(--sidebar-w);
            padding-top: var(--header-h);
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        body.sidebar-collapsed .sa-main { margin-left: var(--sidebar-w-collapsed); }
        @media (max-width: 991.98px) {
            .sa-main { margin-left: 0; }
        }

        .sa-content {
            padding: 1.5rem;
            max-width: 1600px;
            margin: 0 auto;
            width: 100%;
        }

        /* ---- PAGE HEADER ---- */
        .sa-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.25rem;
        }
        .sa-page-header h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.25rem;
        }
        .sa-page-header h1 i {
            color: var(--primary);
            font-size: 1rem;
        }
        body.dark-mode .sa-page-header h1 i { color: var(--primary-lt); }
        .sa-page-header p {
            color: var(--text-secondary);
            font-size: 0.82rem;
            margin: 0;
        }

        .sa-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.65rem 1.1rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .sa-btn-primary {
            background: #05472A;
            color: #fff;
            box-shadow: 0 4px 12px -2px rgba(5, 71, 42, 0.5);
        }
        .sa-btn-primary:hover {
            background: #043D24;
            transform: translateY(-2px);
            color: #fff;
        }
        .sa-btn-ghost {
            background: var(--bg-card);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .sa-btn-ghost:hover {
            border-color: var(--green-300);
            background: var(--green-50);
            color: var(--green-700);
        }

        .sa-alert {
            padding: 0.85rem 1rem;
            border-radius: 12px;
            margin-bottom: 1.15rem;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }
        .sa-alert.success { background: var(--green-50); color: var(--green-700); border-left: 4px solid var(--green-500); }
        .sa-alert.error { background: var(--red-50); color: var(--red-600); border-left: 4px solid var(--red-500); }
        body.dark-mode .sa-alert.success { color: #6EE7B7; }
        body.dark-mode .sa-alert.error { color: #FCA5A5; }

        /* ============================================================
           HERO — GREEN GRADIENT
           ============================================================ */
        .ph-hero {
            background: linear-gradient(135deg, #05472A 0%, #043D24 60%, #032E1B 100%);
            border-radius: 18px;
            padding: 1.5rem;
            color: #fff;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 12px 32px -8px rgba(5, 71, 42, 0.5);
        }
        .ph-hero::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 280px; height: 280px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.15);
        }
        .ph-hero::after {
            content: '';
            position: absolute;
            bottom: -100px; left: 30%;
            width: 220px; height: 220px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.1);
        }
        .ph-hero-content {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 1.25rem;
            flex-wrap: wrap;
        }
        .ph-hero-avatar {
            width: 72px; height: 72px;
            border-radius: 16px;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            font-weight: 800;
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.5);
            border: 3px solid rgba(255, 255, 255, 0.2);
            flex-shrink: 0;
        }
        .ph-hero-info { flex: 1; min-width: 200px; }
        .ph-hero-info h2 {
            font-size: 1.4rem;
            font-weight: 800;
            margin: 0 0 0.4rem;
            letter-spacing: -0.02em;
        }
        .ph-hero-code {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 0.2rem 0.65rem;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 600;
            font-family: 'Courier New', monospace;
            margin-bottom: 0.4rem;
        }
        .ph-hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        .ph-hero-meta div {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.8rem;
            color: rgba(209, 250, 229, 0.95);
        }
        .ph-hero-meta div i { color: #6EE7B7; font-size: 0.75rem; }

        .ph-hero-status {
            padding: 0.35rem 0.85rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.15);
        }
        .ph-hero-status.green { background: rgba(16, 185, 129, 0.25); border-color: rgba(16, 185, 129, 0.5); color: #6EE7B7; }
        .ph-hero-status.amber { background: rgba(245, 158, 11, 0.25); border-color: rgba(245, 158, 11, 0.5); color: #FCD34D; }
        .ph-hero-status.red   { background: rgba(239, 68, 68, 0.25); border-color: rgba(239, 68, 68, 0.5); color: #FCA5A5; }
        .ph-hero-status.gray  { background: rgba(148, 163, 184, 0.25); border-color: rgba(148, 163, 184, 0.5); color: #CBD5E1; }

        /* ============================================================
           STATS
           ============================================================ */
        .ph-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .ph-stat {
            background: var(--bg-card);
            border-radius: 14px;
            padding: 1rem 1.15rem;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 0.85rem;
            transition: all 0.25s ease;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            position: relative;
            overflow: hidden;
        }
        .ph-stat::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary);
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        .ph-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -6px rgba(5, 71, 42, 0.15);
            border-color: var(--green-200);
        }
        .ph-stat:hover::before { opacity: 1; }
        body.dark-mode .ph-stat:hover {
            box-shadow: 0 8px 20px -6px rgba(0, 0, 0, 0.5);
        }

        .ph-stat-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .ph-stat-icon.blue   { background: var(--green-50);  color: var(--primary); }
        .ph-stat-icon.green  { background: var(--green-50);  color: var(--green-600); }
        .ph-stat-icon.amber  { background: var(--amber-50);  color: var(--amber-600); }
        .ph-stat-icon.purple { background: var(--purple-50); color: var(--purple-600); }

        body.dark-mode .ph-stat-icon.blue   { color: var(--primary-lt); }
        body.dark-mode .ph-stat-icon.green  { color: #6EE7B7; }
        body.dark-mode .ph-stat-icon.amber  { color: #FBBF24; }
        body.dark-mode .ph-stat-icon.purple { color: #C4B5FD; }

        .ph-stat-value {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ph-stat-label {
            font-size: 0.72rem;
            color: var(--text-secondary);
            font-weight: 600;
            margin-top: 2px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ============================================================
           TABS
           ============================================================ */
        .ph-tabs {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            margin-bottom: 1.5rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }
        .ph-tabs-nav {
            display: flex;
            border-bottom: 1px solid var(--border-color);
            background: var(--slate-100);
            overflow-x: auto;
        }
        .ph-tabs-nav::-webkit-scrollbar { height: 4px; }
        .ph-tabs-nav::-webkit-scrollbar-thumb { background: var(--slate-300); border-radius: 2px; }

        .ph-tab-btn {
            padding: 0.85rem 1.1rem;
            background: none;
            border: none;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-secondary);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.45rem;
            white-space: nowrap;
            border-bottom: 2px solid transparent;
            transition: all 0.2s ease;
            font-family: inherit;
        }
        .ph-tab-btn i { font-size: 0.8rem; }
        .ph-tab-btn:hover { color: var(--primary); background: var(--green-50); }
        .ph-tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: var(--bg-card);
            font-weight: 700;
        }
        body.dark-mode .ph-tab-btn.active { color: var(--primary-lt); border-bottom-color: var(--primary-lt); }

        .ph-tab-content { padding: 1.25rem; }
        .ph-tab-panel { display: none; }
        .ph-tab-panel.active { display: block; animation: tabFade 0.25s ease; }
        @keyframes tabFade {
            from { opacity: 0; transform: translateY(4px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ============================================================
           INFO GRID
           ============================================================ */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        .info-item {
            padding: 0.9rem 1rem;
            background: var(--slate-100);
            border-radius: 11px;
            border: 1px solid var(--border-color);
        }
        .info-item-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-secondary);
            margin-bottom: 0.35rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .info-item-label i { color: var(--primary); font-size: 0.72rem; }
        body.dark-mode .info-item-label i { color: var(--primary-lt); }

        .info-item-value {
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--text-primary);
            word-break: break-word;
        }

        /* ============================================================
           TABLE — ZEBRA
           ============================================================ */
        .ph-table-wrap {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid var(--border-color);
        }
        .ph-table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
        .ph-table thead { background: var(--slate-100); }
        .ph-table th {
            text-align: left;
            padding: 0.75rem 0.9rem;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }
        .ph-table td {
            padding: 0.8rem 0.9rem;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
            vertical-align: middle;
        }
        .ph-table tbody tr:last-child td { border-bottom: none; }
        .ph-table tbody tr:nth-child(odd) { background: var(--bg-card); }
        .ph-table tbody tr:nth-child(even) { background: var(--slate-100); }
        .ph-table tbody tr { transition: background 0.15s ease; }
        .ph-table tbody tr:hover { background: var(--green-50); }

        /* ============================================================
           BADGES
           ============================================================ */
        .ph-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.22rem 0.6rem;
            border-radius: 20px;
            font-size: 0.68rem;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .ph-badge.green { background: var(--green-50); color: var(--green-700); border-color: var(--green-200); }
        .ph-badge.amber { background: var(--amber-50); color: var(--amber-700); border-color: #FDE68A; }
        .ph-badge.red   { background: var(--red-50);   color: var(--red-700);   border-color: var(--red-200); }
        .ph-badge.gray  { background: var(--slate-100); color: var(--slate-600); border-color: var(--slate-200); }
        .ph-badge.blue  { background: rgba(5, 71, 42, 0.1); color: var(--primary); border-color: rgba(5, 71, 42, 0.2); }

        body.dark-mode .ph-badge.green { color: #6EE7B7; }
        body.dark-mode .ph-badge.amber { color: #FBBF24; }
        body.dark-mode .ph-badge.red   { color: #FCA5A5; }
        body.dark-mode .ph-badge.blue  { color: var(--primary-lt); }

        /* ============================================================
           EMPTY
           ============================================================ */
        .ph-empty {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--text-secondary);
        }
        .ph-empty i {
            font-size: 2.2rem;
            color: var(--text-muted);
            margin-bottom: 0.65rem;
            display: block;
        }
        .ph-empty p { font-size: 0.85rem; margin: 0; }

        /* ============================================================
           MODULE CHIPS — Kutoka pharmacy_modules
           ============================================================ */
        .module-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
            gap: 0.75rem;
        }
        .module-chip {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.8rem;
            border-radius: 11px;
            border: 1px solid var(--border-color);
            background: var(--slate-100);
            transition: all 0.2s ease;
        }
        .module-chip.enabled {
            border-color: var(--green-200);
            background: var(--green-50);
        }
        .module-chip.expired {
            border-color: var(--red-200);
            background: var(--red-50);
        }
        .module-chip-icon {
            width: 34px; height: 34px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-card);
            color: var(--text-muted);
            font-size: 0.85rem;
            flex-shrink: 0;
            border: 1px solid var(--border-color);
        }
        .module-chip.enabled .module-chip-icon {
            color: var(--green-600);
            border-color: var(--green-200);
        }
        .module-chip.expired .module-chip-icon {
            color: var(--red-600);
            border-color: var(--red-200);
        }
        .module-chip-info { flex: 1; min-width: 0; }
        .module-chip-name {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .module-chip-status {
            font-size: 0.68rem;
            color: var(--text-secondary);
            font-weight: 500;
            margin-top: 2px;
        }
        .module-chip.enabled .module-chip-status { color: var(--green-600); }
        .module-chip.expired .module-chip-status { color: var(--red-600); }
        body.dark-mode .module-chip.enabled .module-chip-status { color: #6EE7B7; }
        body.dark-mode .module-chip.expired .module-chip-status { color: #FCA5A5; }

        /* ============================================================
           MODULE STATS BAR
           ============================================================ */
        .module-stats-bar {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
            padding: 0.75rem 0.9rem;
            background: var(--slate-100);
            border-radius: 10px;
            border: 1px solid var(--border-color);
        }
        .module-stat {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .module-stat i { font-size: 0.85rem; }
        .module-stat.green { color: var(--green-700); }
        .module-stat.green i { color: var(--green-600); }
        .module-stat.amber { color: var(--amber-700); }
        .module-stat.amber i { color: var(--amber-600); }
        .module-stat.red   { color: var(--red-600); }
        .module-stat.red i { color: var(--red-500); }
        .module-stat.muted { color: var(--text-secondary); }
        .module-stat.muted i { color: var(--text-muted); }

        body.dark-mode .module-stat.green { color: #6EE7B7; }
        body.dark-mode .module-stat.amber { color: #FBBF24; }
        body.dark-mode .module-stat.red   { color: #FCA5A5; }

        /* ============================================================
           SUBSCRIPTION LINK
           ============================================================ */
        .sub-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.3rem 0.6rem;
            border-radius: 7px;
            font-size: 0.72rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            background: var(--primary);
            color: #fff;
            border: none;
        }
        .sub-action-btn:hover {
            background: var(--primary-dk);
            transform: translateY(-1px);
            box-shadow: 0 4px 10px -2px rgba(5, 71, 42, 0.5);
            color: #fff;
        }

        /* ---- FOOTER ---- */
        .sa-footer {
            margin-top: 2rem;
            padding: 1.15rem 1.5rem;
            border-top: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
            font-size: 0.82rem;
            color: var(--text-secondary);
            background: var(--bg-card);
            border-radius: 18px;
        }
        .sa-footer-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .sa-footer-brand i { color: var(--primary); }
        body.dark-mode .sa-footer-brand i { color: var(--primary-lt); }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 1199.98px) {
            .ph-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 991.98px) {
            .ph-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 767.98px) {
            .info-grid { grid-template-columns: 1fr; }
            .ph-hero-content { flex-direction: column; text-align: center; }
            .ph-hero-meta { justify-content: center; }
        }
        @media (max-width: 575.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .ph-stats { grid-template-columns: 1fr; }
            .ph-hero-info h2 { font-size: 1.2rem; }
            .sa-footer { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/super-admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/super-admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <!-- Page Header -->
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-hospital"></i> Pharmacy Details</h1>
                    <p>Viewing <strong><?= e($pharmacy['pharmacy_name']) ?></strong></p>
                </div>
                <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                    <a href="<?= APP_URL ?>/super-admin/pharmacies.php" class="sa-btn sa-btn-ghost">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <a href="<?= APP_URL ?>/super-admin/pharmacy-edit.php?id=<?= $id ?>" class="sa-btn sa-btn-primary">
                        <i class="fas fa-pen"></i> Edit
                    </a>
                </div>
            </div>

            <!-- Flash Alerts -->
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

            <!-- HERO -->
            <div class="ph-hero">
                <div class="ph-hero-content">
                    <div class="ph-hero-avatar"><?= strtoupper(substr($pharmacy['pharmacy_name'], 0, 1)) ?></div>

                    <div class="ph-hero-info">
                        <div class="ph-hero-code">
                            <i class="fas fa-hashtag"></i>
                            <?= e($pharmacy['pharmacy_code']) ?>
                        </div>
                        <h2><?= e($pharmacy['pharmacy_name']) ?></h2>
                        <div class="ph-hero-meta">
                            <div><i class="fas fa-user-tie"></i> <?= e($pharmacy['owner_name']) ?></div>
                            <div><i class="fas fa-envelope"></i> <?= e($pharmacy['email']) ?></div>
                            <div><i class="fas fa-phone"></i> <?= e($pharmacy['phone']) ?></div>
                            <div><i class="fas fa-location-dot"></i> <?= e($pharmacy['district']) ?>, <?= e($pharmacy['region']) ?></div>
                        </div>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:0.6rem;align-items:flex-end;">
                        <span class="ph-hero-status <?= $status_class ?>">
                            <i class="fas fa-circle" style="font-size:0.5rem;"></i>
                            <?= e(ucfirst($status)) ?>
                        </span>
                        <?php if ($pharmacy['plan_name']): ?>
                            <span class="ph-hero-code">
                                <i class="fas fa-box-open"></i>
                                <?= e($pharmacy['plan_name']) ?>
                            </span>
                        <?php else: ?>
                            <span class="ph-hero-code">
                                <i class="fas fa-gift"></i>
                                Trial
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- STATS -->
            <div class="ph-stats">
                <div class="ph-stat">
                    <div class="ph-stat-icon blue"><i class="fas fa-code-branch"></i></div>
                    <div>
                        <div class="ph-stat-value">
                            <?= number_format($total_branches) ?>
                            <?php if ($pharmacy['max_branches']): ?>
                                <span style="font-size:0.7rem;color:var(--text-secondary);font-weight:600;">
                                    / <?= $pharmacy['max_branches'] >= 999 ? '∞' : $pharmacy['max_branches'] ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="ph-stat-label">Branches</div>
                    </div>
                </div>
                <div class="ph-stat">
                    <div class="ph-stat-icon green"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="ph-stat-value"><?= number_format($total_users) ?></div>
                        <div class="ph-stat-label">Users</div>
                    </div>
                </div>
                <div class="ph-stat">
                    <div class="ph-stat-icon amber"><i class="fas fa-th-large"></i></div>
                    <div>
                        <div class="ph-stat-value"><?= number_format($active_modules) ?></div>
                        <div class="ph-stat-label">Active Modules</div>
                    </div>
                </div>
                <div class="ph-stat">
                    <div class="ph-stat-icon purple"><i class="fas fa-rotate"></i></div>
                    <div>
                        <div class="ph-stat-value"><?= number_format(count($subscriptions)) ?></div>
                        <div class="ph-stat-label">Subscriptions</div>
                    </div>
                </div>
            </div>

            <!-- TABS -->
            <div class="ph-tabs">
                <div class="ph-tabs-nav">
                    <button class="ph-tab-btn active" onclick="showTab('overview', this)">
                        <i class="fas fa-info-circle"></i> Overview
                    </button>
                    <button class="ph-tab-btn" onclick="showTab('branches', this)">
                        <i class="fas fa-code-branch"></i> Branches (<?= count($branches) ?>)
                    </button>
                    <button class="ph-tab-btn" onclick="showTab('users', this)">
                        <i class="fas fa-users"></i> Users (<?= count($users) ?>)
                    </button>
                    <button class="ph-tab-btn" onclick="showTab('subscriptions', this)">
                        <i class="fas fa-rotate"></i> Subscriptions (<?= count($subscriptions) ?>)
                    </button>
                    <button class="ph-tab-btn" onclick="showTab('modules', this)">
                        <i class="fas fa-th-large"></i> Modules (<?= $active_modules ?>/<?= $total_modules ?>)
                    </button>
                </div>

                <div class="ph-tab-content">

                    <!-- === OVERVIEW === -->
                    <div id="tab-overview" class="ph-tab-panel active">
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-hashtag"></i> Pharmacy Code</div>
                                <div class="info-item-value"><?= e($pharmacy['pharmacy_code']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-hospital"></i> Pharmacy Name</div>
                                <div class="info-item-value"><?= e($pharmacy['pharmacy_name']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-user-tie"></i> Owner Name</div>
                                <div class="info-item-value"><?= e($pharmacy['owner_name']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-envelope"></i> Email</div>
                                <div class="info-item-value"><?= e($pharmacy['email']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-phone"></i> Phone</div>
                                <div class="info-item-value"><?= e($pharmacy['phone']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-phone-volume"></i> Alternative Phone</div>
                                <div class="info-item-value"><?= e($pharmacy['alt_phone'] ?: '—') ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fab fa-whatsapp"></i> WhatsApp</div>
                                <div class="info-item-value"><?= e($pharmacy['whatsapp'] ?: '—') ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-map"></i> Region</div>
                                <div class="info-item-value"><?= e($pharmacy['region']) ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-location-dot"></i> District</div>
                                <div class="info-item-value"><?= e($pharmacy['district']) ?></div>
                            </div>
                            <div class="info-item" style="grid-column:1/-1;">
                                <div class="info-item-label"><i class="fas fa-map-pin"></i> Address</div>
                                <div class="info-item-value"><?= e($pharmacy['address'] ?: '—') ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-toggle-on"></i> Status</div>
                                <div class="info-item-value">
                                    <span class="ph-badge <?= $status_class ?>"><?= e(ucfirst($status)) ?></span>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-calendar"></i> Registered</div>
                                <div class="info-item-value"><?= date('d M Y, H:i', strtotime($pharmacy['created_at'])) ?></div>
                            </div>

                            <?php if ($pharmacy['plan_name']): ?>
                                <div class="info-item">
                                    <div class="info-item-label"><i class="fas fa-box-open"></i> Subscription Plan</div>
                                    <div class="info-item-value">
                                        <span class="ph-badge blue"><?= e($pharmacy['plan_name']) ?></span>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-item-label"><i class="fas fa-money-bill"></i> Plan Price</div>
                                    <div class="info-item-value">
                                        TSh <?= number_format($pharmacy['plan_price'] ?? 0) ?>
                                        / <?= e($cycle_labels[$pharmacy['billing_cycle'] ?? 'monthly'] ?? ucfirst($pharmacy['billing_cycle'] ?? 'monthly')) ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($latest_sub): ?>
                                <div class="info-item">
                                    <div class="info-item-label"><i class="fas fa-file-invoice"></i> Latest Subscription</div>
                                    <div class="info-item-value" style="display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                                        <span class="ph-badge <?= $sub_status_class ?>"><?= e(ucfirst($latest_sub['status'])) ?></span>
                                        <code style="font-size:0.72rem;background:var(--slate-100);padding:0.1rem 0.35rem;border-radius:4px;"><?= e($latest_sub['invoice_number']) ?></code>
                                        <a href="<?= APP_URL ?>/super-admin/subscription-view.php?id=<?= (int)$latest_sub['id'] ?>"
                                           class="sub-action-btn">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-item-label"><i class="fas fa-calendar-day"></i> Subscription Period</div>
                                    <div class="info-item-value" style="font-size:0.82rem;">
                                        <?= date('d M Y', strtotime($latest_sub['period_start'])) ?>
                                        — <?= date('d M Y', strtotime($latest_sub['period_end'])) ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($pharmacy['trial_ends_at'])): ?>
                                <div class="info-item" style="grid-column:1/-1;">
                                    <div class="info-item-label"><i class="fas fa-clock"></i> Trial Ends At</div>
                                    <div class="info-item-value" style="color:var(--amber-600);">
                                        <?= date('d M Y, H:i', strtotime($pharmacy['trial_ends_at'])) ?>
                                        <?php
                                        $trial_ts = strtotime($pharmacy['trial_ends_at']);
                                        $diff = $trial_ts - time();
                                        if ($diff > 0) {
                                            $days_left = (int)ceil($diff / 86400);
                                            echo " <span style=\"font-size:0.72rem;font-weight:600;\">({$days_left}d left)</span>";
                                        } else {
                                            echo " <span style=\"font-size:0.72rem;font-weight:600;color:var(--red-600);\">(expired)</span>";
                                        }
                                        ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- === BRANCHES === -->
                    <div id="tab-branches" class="ph-tab-panel">
                        <?php if (empty($branches)): ?>
                            <div class="ph-empty">
                                <i class="fas fa-code-branch"></i>
                                <p>No branches yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="ph-table-wrap">
                                <table class="ph-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Branch Name</th>
                                            <th>Code</th>
                                            <th>Manager</th>
                                            <th>Phone</th>
                                            <th>Location</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($branches as $i => $b): ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td>
                                                    <strong><?= e($b['branch_name']) ?></strong>
                                                    <?php if ($b['is_headquarters']): ?>
                                                        <span class="ph-badge blue" style="margin-left:0.3rem;font-size:0.65rem;">HQ</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><code style="font-size:0.78rem;background:var(--slate-100);padding:0.15rem 0.4rem;border-radius:5px;"><?= e($b['branch_code']) ?></code></td>
                                                <td><?= e($b['manager_name'] ?: '—') ?></td>
                                                <td><?= e($b['phone'] ?: '—') ?></td>
                                                <td><?= e($b['district']) ?>, <?= e($b['region']) ?></td>
                                                <td>
                                                    <span class="ph-badge <?= $b['status'] === 'active' ? 'green' : 'gray' ?>">
                                                        <?= e(ucfirst($b['status'])) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- === USERS === -->
                    <div id="tab-users" class="ph-tab-panel">
                        <?php if (empty($users)): ?>
                            <div class="ph-empty">
                                <i class="fas fa-users"></i>
                                <p>No users yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="ph-table-wrap">
                                <table class="ph-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Name</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Branch</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $i => $u):
                                            $u_status_class = [
                                                'active'    => 'green',
                                                'inactive'  => 'gray',
                                                'suspended' => 'red',
                                            ][$u['status']] ?? 'gray';
                                        ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><strong><?= e($u['full_name']) ?></strong></td>
                                                <td><code style="font-size:0.78rem;background:var(--slate-100);padding:0.15rem 0.4rem;border-radius:5px;"><?= e($u['username']) ?></code></td>
                                                <td><?= e($u['email']) ?></td>
                                                <td><span class="ph-badge blue"><?= e($u['role_name'] ?? '—') ?></span></td>
                                                <td><?= e($u['branch_name'] ?: 'All branches') ?></td>
                                                <td><span class="ph-badge <?= $u_status_class ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- === SUBSCRIPTIONS === -->
                    <div id="tab-subscriptions" class="ph-tab-panel">
                        <?php if (empty($subscriptions)): ?>
                            <div class="ph-empty">
                                <i class="fas fa-rotate"></i>
                                <p>No subscriptions yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="ph-table-wrap">
                                <table class="ph-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Invoice</th>
                                            <th>Plan</th>
                                            <th>Cycle</th>
                                            <th>Amount</th>
                                            <th>Period</th>
                                            <th>Status</th>
                                            <th style="text-align:right;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($subscriptions as $i => $s):
                                            $s_status_class = [
                                                'paid'      => 'green',
                                                'pending'   => 'amber',
                                                'failed'    => 'red',
                                                'cancelled' => 'gray',
                                                'refunded'  => 'gray',
                                            ][$s['status']] ?? 'gray';

                                            $s_cycle_label = $cycle_labels[$s['billing_cycle'] ?? 'monthly'] ?? ucfirst($s['billing_cycle'] ?? 'monthly');
                                        ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><code style="font-size:0.76rem;background:var(--slate-100);padding:0.15rem 0.4rem;border-radius:5px;"><?= e($s['invoice_number']) ?></code></td>
                                                <td><?= e($s['plan_name'] ?? '—') ?></td>
                                                <td><span style="font-size:0.78rem;color:var(--text-secondary);"><?= e($s_cycle_label) ?></span></td>
                                                <td><strong>TSh <?= number_format($s['amount']) ?></strong></td>
                                                <td style="font-size:0.78rem;">
                                                    <?= date('d M Y', strtotime($s['period_start'])) ?> — <?= date('d M Y', strtotime($s['period_end'])) ?>
                                                </td>
                                                <td><span class="ph-badge <?= $s_status_class ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                                                <td style="text-align:right;">
                                                    <a href="<?= APP_URL ?>/super-admin/subscription-view.php?id=<?= (int)$s['id'] ?>"
                                                       class="sub-action-btn">
                                                        <i class="fas fa-eye"></i> View
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- === MODULES (Kutoka pharmacy_modules) === -->
                    <div id="tab-modules" class="ph-tab-panel">
                        <?php if (empty($modules)): ?>
                            <div class="ph-empty">
                                <i class="fas fa-th-large"></i>
                                <p>No modules assigned to this pharmacy yet.</p>
                            </div>
                        <?php else: ?>
                            <div style="margin-bottom:1rem;padding:0.75rem 1rem;background:var(--green-50);border:1px solid var(--green-200);border-radius:10px;display:flex;align-items:center;gap:0.6rem;font-size:0.8rem;color:var(--green-700);font-weight:600;">
                                <i class="fas fa-info-circle"></i>
                                <span>
                                    Modules zinaonyeshwa kutoka <strong>pharmacy_modules</strong> — hali halisi ya pharmacy hii
                                    <?php if ($pharmacy['plan_name']): ?>
                                        (Plan: <?= e($pharmacy['plan_name']) ?>)
                                    <?php else: ?>
                                        (Trial)
                                    <?php endif; ?>.
                                </span>
                            </div>

                            <div class="module-stats-bar">
                                <div class="module-stat green">
                                    <i class="fas fa-check-circle"></i>
                                    <span>Enabled: <?= $active_modules ?></span>
                                </div>
                                <div class="module-stat amber">
                                    <i class="fas fa-hourglass-half"></i>
                                    <span>Trial Active: <?= $trial_active ?></span>
                                </div>
                                <div class="module-stat red">
                                    <i class="fas fa-times-circle"></i>
                                    <span>Trial Expired: <?= $trial_expired ?></span>
                                </div>
                                <div class="module-stat muted">
                                    <i class="fas fa-cube"></i>
                                    <span>Total: <?= $total_modules ?></span>
                                </div>
                            </div>

                            <div class="module-grid">
                                <?php foreach ($modules as $m):
                                    $is_enabled = !empty($m['is_enabled']);
                                    $trial_ends = $m['trial_ends_at'] ?? null;
                                    $trial_exp  = $trial_ends && strtotime($trial_ends) < time();
                                    $days_left  = $trial_ends
                                        ? max(0, (int)ceil((strtotime($trial_ends) - time()) / 86400))
                                        : null;

                                    $chip_class = '';
                                    if ($is_enabled && !$trial_exp) $chip_class = 'enabled';
                                    elseif ($trial_exp)             $chip_class = 'expired';
                                ?>
                                    <div class="module-chip <?= $chip_class ?>">
                                        <div class="module-chip-icon">
                                            <i class="fas <?= e($m['icon'] ?: 'fa-cube') ?>"></i>
                                        </div>
                                        <div class="module-chip-info">
                                            <div class="module-chip-name"><?= e($m['module_name']) ?></div>
                                            <div class="module-chip-status">
                                                <?php if ($is_enabled): ?>
                                                    <?php if ($trial_ends && !$trial_exp): ?>
                                                        Trial: <?= $days_left ?>d left
                                                    <?php elseif ($trial_exp): ?>
                                                        Trial expired
                                                    <?php else: ?>
                                                        Enabled
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    Disabled
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

    <script>
        function toggleSidebar() {
            if (window.innerWidth < 992) {
                document.body.classList.toggle('sidebar-open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sa_sidebar_collapsed',
                    document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
            }
        }

        (function() {
            if (localStorage.getItem('sa_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
                document.body.classList.add('sidebar-collapsed');
            }
        })();

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 992) {
                document.body.classList.remove('sidebar-open');
            }
        });

        function showTab(name, btn) {
            document.querySelectorAll('.ph-tab-panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.ph-tab-btn').forEach(b => b.classList.remove('active'));

            document.getElementById('tab-' + name).classList.add('active');
            btn.classList.add('active');
        }
    </script>

</body>
</html>