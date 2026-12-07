<?php
// ================================================================
// FILE: super-admin/pharmacy-view.php
// View single pharmacy details
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'View Pharmacy';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Get pharmacy ID ────────────────────────────────────────
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['flash_error'] = 'Invalid pharmacy ID.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

// ── Fetch pharmacy + plan ──────────────────────────────────
$pharmacy = DB::one("
    SELECT p.*, sp.plan_name, sp.plan_code, sp.billing_cycle, sp.price AS plan_price
    FROM pharmacies p
    LEFT JOIN subscription_plans sp ON sp.id = p.subscription_plan_id
    WHERE p.id = ?
", [$id]);

if (!$pharmacy) {
    $_SESSION['flash_error'] = 'Pharmacy not found.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

// ── Fetch related data ─────────────────────────────────────
$branches = DB::all("SELECT * FROM branches WHERE pharmacy_id = ? ORDER BY is_headquarters DESC, branch_name ASC", [$id]);
$users = DB::all("
    SELECT u.*, r.role_name, r.role_code, b.branch_name
    FROM users u
    LEFT JOIN roles r ON r.id = u.role_id
    LEFT JOIN branches b ON b.id = u.branch_id
    WHERE u.pharmacy_id = ?
    ORDER BY u.created_at DESC
", [$id]);
$subscriptions = DB::all("
    SELECT s.*, sp.plan_name
    FROM subscriptions s
    LEFT JOIN subscription_plans sp ON sp.id = s.plan_id
    WHERE s.pharmacy_id = ?
    ORDER BY s.created_at DESC
    LIMIT 10
", [$id]);
$modules = DB::all("
    SELECT m.*, pm.is_enabled, pm.enabled_at
    FROM modules m
    LEFT JOIN pharmacy_modules pm ON pm.module_id = m.id AND pm.pharmacy_id = ?
    ORDER BY m.sort_order ASC
", [$id]);

// Stats
$total_branches = count($branches);
$total_users    = count($users);
$active_modules = 0;
foreach ($modules as $m) {
    if (!empty($m['is_enabled'])) $active_modules++;
}

$status = $pharmacy['status'] ?? 'trial';
$status_class = [
    'active'    => 'green',
    'trial'     => 'amber',
    'expired'   => 'red',
    'suspended' => 'gray',
    'cancelled' => 'gray',
][$status] ?? 'gray';

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($pharmacy['pharmacy_name']) ?></title>

    <!-- FAVICON -->
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           THEME — Blue #007EFF
           ============================================================ */
        :root {
            --primary:    #007EFF;
            --primary-dk: #0066CC;

            --blue-50:    #EFF6FF;
            --blue-100:   #DBEAFE;
            --blue-200:   #BFDBFE;
            --blue-300:   #93C5FD;
            --blue-400:   #60A5FA;
            --blue-500:   #3B82F6;
            --blue-600:   #2563EB;
            --blue-700:   #1D4ED8;
            --blue-800:   #1E40AF;
            --blue-900:   #1E3A8A;
            --blue-950:   #172554;

            --green-50:   #ECFDF5;
            --green-200:  #A7F3D0;
            --green-500:  #10B981;
            --green-600:  #059669;
            --green-700:  #047857;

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

            --sidebar-w: 270px;
            --header-h:  70px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--slate-50);
            background-image:
                radial-gradient(at 0% 0%, rgba(0, 126, 255, 0.06) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(59, 130, 246, 0.05) 0px, transparent 50%);
            background-attachment: fixed;
            color: var(--slate-700);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* ---- SIDEBAR ---- */
        .sa-sidebar {
            position: fixed;
            top: 0; left: 0;
            width: var(--sidebar-w);
            height: 100vh;
            background: linear-gradient(180deg, #1E3A8A 0%, #1E40AF 50%, #172554 100%);
            color: #fff;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 32px rgba(23, 37, 84, 0.3);
            overflow: hidden;
        }

        .sa-sidebar::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 240px;
            background: radial-gradient(ellipse at top, rgba(0, 126, 255, 0.35) 0%, transparent 70%);
            pointer-events: none;
        }

        .sa-logo {
            padding: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            min-height: var(--header-h);
            position: relative;
            z-index: 1;
        }

        .sa-logo-icon {
            width: 44px; height: 44px;
            background: #007EFF;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            box-shadow: 0 4px 14px rgba(0, 126, 255, 0.6);
            color: #fff;
        }

        .sa-logo-text h1 { font-size: 1.1rem; font-weight: 800; color: #fff; letter-spacing: -0.02em; }
        .sa-logo-text p { font-size: 0.68rem; color: rgba(191, 219, 254, 0.9); text-transform: uppercase; letter-spacing: 0.08em; font-weight: 700; margin-top: 2px; }

        .sa-nav { flex: 1; padding: 1rem 0.75rem; overflow-y: auto; position: relative; z-index: 1; }

        .sa-nav-label {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: rgba(191, 219, 254, 0.7);
            font-weight: 700;
            padding: 0.85rem 0.85rem 0.5rem;
        }

        .sa-nav-link {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.72rem 0.85rem;
            color: rgba(219, 234, 254, 0.85);
            text-decoration: none;
            border-radius: 11px;
            font-size: 0.88rem;
            font-weight: 500;
            margin-bottom: 0.2rem;
            transition: all 0.22s ease;
            border: 1px solid transparent;
        }

        .sa-nav-link i { width: 20px; text-align: center; font-size: 1rem; }
        .sa-nav-link:hover { background: rgba(255, 255, 255, 0.1); color: #fff; transform: translateX(2px); }
        .sa-nav-link.active {
            background: #007EFF;
            color: #fff;
            font-weight: 600;
            box-shadow: 0 6px 18px -2px rgba(0, 126, 255, 0.6);
        }

        .sa-sidebar-footer { padding: 1rem; border-top: 1px solid rgba(255, 255, 255, 0.1); position: relative; z-index: 1; display: flex; flex-direction: column; gap: 0.75rem; }

        .sa-user-card {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .sa-user-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: #007EFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            color: #fff;
        }

        .sa-user-info h4 { font-size: 0.83rem; font-weight: 600; color: #fff; }
        .sa-user-info p { font-size: 0.7rem; color: rgba(191, 219, 254, 0.8); }

        .sa-logout-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.72rem 0.85rem;
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.35);
            border-radius: 11px;
            color: #FCA5A5;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
            transition: all 0.22s ease;
        }
        .sa-logout-btn:hover { background: #EF4444; border-color: #EF4444; color: #fff; }

        /* ---- HEADER ---- */
        .sa-header {
            position: fixed;
            top: 0;
            left: var(--sidebar-w);
            right: 0;
            height: var(--header-h);
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            z-index: 999;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
            border-bottom: 1px solid var(--slate-200);
        }

        .sa-header-left { display: flex; align-items: center; gap: 1rem; }

        .sa-toggle-btn {
            background: var(--slate-100);
            border: 1px solid var(--slate-200);
            width: 40px; height: 40px;
            border-radius: 11px;
            color: var(--slate-700);
            font-size: 1.05rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sa-toggle-btn:hover { background: var(--blue-50); color: var(--primary-dk); border-color: var(--blue-200); }

        .sa-page-title { font-size: 1.12rem; font-weight: 700; color: var(--slate-800); }
        .sa-page-title small { display: block; font-size: 0.74rem; color: var(--slate-500); margin-top: 2px; }

        .sa-header-right { display: flex; align-items: center; gap: 0.6rem; }

        .sa-header-btn {
            position: relative;
            width: 42px; height: 42px;
            border-radius: 12px;
            background: var(--slate-100);
            border: 1px solid var(--slate-200);
            color: var(--slate-600);
            font-size: 0.95rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }
        .sa-header-btn:hover { background: var(--blue-50); color: var(--primary-dk); border-color: var(--blue-200); }

        .sa-header-btn .sa-dot {
            position: absolute;
            top: 8px; right: 10px;
            width: 8px; height: 8px;
            background: var(--red-500);
            border-radius: 50%;
            border: 2px solid #fff;
        }

        .sa-header-divider { width: 1px; height: 28px; background: var(--slate-200); }

        .sa-header-user {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.35rem 0.75rem 0.35rem 0.35rem;
            background: var(--slate-100);
            border: 1px solid var(--slate-200);
            border-radius: 12px;
            text-decoration: none;
        }
        .sa-header-user:hover { background: var(--blue-50); border-color: var(--blue-200); }
        .sa-header-user .sa-user-avatar { width: 32px; height: 32px; font-size: 0.75rem; }
        .sa-header-user span { font-size: 0.85rem; font-weight: 600; color: var(--slate-700); }

        /* ---- MAIN ---- */
        .sa-main { margin-left: var(--sidebar-w); padding-top: var(--header-h); min-height: 100vh; }
        .sa-content { padding: 1.75rem; max-width: 1600px; margin: 0 auto; }

        /* ---- PAGE HEADER ---- */
        .sa-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }
        .sa-page-header h1 {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--slate-800);
            letter-spacing: -0.03em;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 0.3rem;
        }
        .sa-page-header h1 i { color: var(--primary); }
        .sa-page-header p { color: var(--slate-500); font-size: 0.875rem; }

        /* ---- BUTTONS ---- */
        .sa-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.7rem 1.15rem;
            border-radius: 11px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .sa-btn-primary { background: #007EFF; color: #fff; box-shadow: 0 4px 14px -2px rgba(0, 126, 255, 0.55); }
        .sa-btn-primary:hover { background: #0066CC; transform: translateY(-2px); color: #fff; }
        .sa-btn-ghost { background: #fff; color: var(--slate-700); border: 1px solid var(--slate-200); }
        .sa-btn-ghost:hover { border-color: var(--blue-300); background: var(--blue-50); color: var(--primary-dk); }

        /* ---- PHARMACY HERO ---- */
        .ph-hero {
            background: linear-gradient(135deg, #1E3A8A 0%, #1E40AF 60%, #172554 100%);
            border-radius: 20px;
            padding: 1.75rem;
            color: #fff;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 12px 32px -8px rgba(23, 37, 84, 0.35);
        }
        .ph-hero::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 280px; height: 280px;
            border-radius: 50%;
            background: rgba(0, 126, 255, 0.18);
        }
        .ph-hero::after {
            content: '';
            position: absolute;
            bottom: -100px; left: 30%;
            width: 220px; height: 220px;
            border-radius: 50%;
            background: rgba(0, 126, 255, 0.1);
        }
        .ph-hero-content { position: relative; z-index: 1; display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; }

        .ph-hero-avatar {
            width: 80px; height: 80px;
            border-radius: 20px;
            background: #007EFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 800;
            box-shadow: 0 8px 24px rgba(0, 126, 255, 0.5);
            border: 3px solid rgba(255, 255, 255, 0.2);
            flex-shrink: 0;
        }

        .ph-hero-info { flex: 1; min-width: 200px; }
        .ph-hero-info h2 { font-size: 1.6rem; font-weight: 800; margin: 0 0 0.4rem; letter-spacing: -0.02em; }
        .ph-hero-code {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 0.25rem 0.7rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            font-family: 'Courier New', monospace;
            margin-bottom: 0.5rem;
        }
        .ph-hero-meta { display: flex; flex-wrap: wrap; gap: 1.25rem; margin-top: 0.5rem; }
        .ph-hero-meta div { display: flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; color: rgba(219, 234, 254, 0.95); }
        .ph-hero-meta div i { color: #60A5FA; font-size: 0.8rem; }

        .ph-hero-status {
            padding: 0.4rem 0.9rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.15);
        }
        .ph-hero-status.green { background: rgba(16, 185, 129, 0.25); border-color: rgba(16, 185, 129, 0.5); color: #6EE7B7; }
        .ph-hero-status.amber { background: rgba(245, 158, 11, 0.25); border-color: rgba(245, 158, 11, 0.5); color: #FCD34D; }
        .ph-hero-status.red   { background: rgba(239, 68, 68, 0.25); border-color: rgba(239, 68, 68, 0.5); color: #FCA5A5; }
        .ph-hero-status.gray  { background: rgba(148, 163, 184, 0.25); border-color: rgba(148, 163, 184, 0.5); color: #CBD5E1; }

        .ph-hero-actions {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            position: relative;
            z-index: 1;
        }
        .ph-hero-actions .sa-btn { width: 100%; justify-content: center; }

        /* ---- STATS ROW ---- */
        .ph-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .ph-stat {
            background: #fff;
            border-radius: 14px;
            padding: 1rem 1.15rem;
            border: 1px solid var(--slate-200);
            display: flex;
            align-items: center;
            gap: 0.85rem;
            transition: all 0.25s ease;
        }
        .ph-stat:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08); }
        .ph-stat-icon {
            width: 44px; height: 44px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }
        .ph-stat-icon.blue  { background: var(--blue-50);  color: var(--primary); }
        .ph-stat-icon.green { background: var(--green-50); color: var(--green-600); }
        .ph-stat-icon.amber { background: var(--amber-50); color: var(--amber-600); }
        .ph-stat-icon.purple { background: var(--purple-50); color: var(--purple-600); }
        .ph-stat-value { font-size: 1.35rem; font-weight: 800; color: var(--slate-800); line-height: 1.1; }
        .ph-stat-label { font-size: 0.75rem; color: var(--slate-500); font-weight: 500; margin-top: 2px; }

        /* ---- TABS ---- */
        .ph-tabs {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        .ph-tabs-nav {
            display: flex;
            border-bottom: 1px solid var(--slate-200);
            background: var(--slate-50);
            overflow-x: auto;
        }
        .ph-tab-btn {
            padding: 1rem 1.25rem;
            background: none;
            border: none;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--slate-500);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
            border-bottom: 2px solid transparent;
            transition: all 0.2s ease;
            font-family: inherit;
        }
        .ph-tab-btn i { font-size: 0.85rem; }
        .ph-tab-btn:hover { color: var(--primary); background: rgba(0, 126, 255, 0.05); }
        .ph-tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
            background: #fff;
        }
        .ph-tab-content { padding: 1.5rem; }
        .ph-tab-panel { display: none; }
        .ph-tab-panel.active { display: block; }

        /* ---- INFO GRID ---- */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
        }
        .info-item {
            padding: 1rem;
            background: var(--slate-50);
            border-radius: 12px;
            border: 1px solid var(--slate-200);
        }
        .info-item-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--slate-500);
            margin-bottom: 0.4rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .info-item-label i { color: var(--primary); font-size: 0.75rem; }
        .info-item-value {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--slate-800);
            word-break: break-word;
        }

        /* ---- TABLE ---- */
        .ph-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        .ph-table thead { background: var(--slate-50); }
        .ph-table th {
            text-align: left;
            padding: 0.85rem 1rem;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--slate-500);
            border-bottom: 1px solid var(--slate-200);
        }
        .ph-table td {
            padding: 0.9rem 1rem;
            border-bottom: 1px solid var(--slate-100);
            color: var(--slate-700);
            vertical-align: middle;
        }
        .ph-table tbody tr:hover { background: rgba(0, 126, 255, 0.05); }

        /* ---- BADGES ---- */
        .ph-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.25rem 0.7rem;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 600;
            border: 1px solid transparent;
        }
        .ph-badge.green { background: var(--green-50); color: var(--green-700); border-color: var(--green-200); }
        .ph-badge.amber { background: var(--amber-50); color: var(--amber-700); border-color: #FDE68A; }
        .ph-badge.red   { background: var(--red-50);   color: var(--red-700);   border-color: var(--red-200); }
        .ph-badge.gray  { background: var(--slate-100); color: var(--slate-600); border-color: var(--slate-200); }
        .ph-badge.blue  { background: var(--blue-50);  color: var(--blue-700);  border-color: var(--blue-200); }

        /* ---- EMPTY ---- */
        .ph-empty {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--slate-500);
        }
        .ph-empty i {
            font-size: 2.5rem;
            color: var(--slate-300);
            margin-bottom: 0.75rem;
            display: block;
        }
        .ph-empty p { font-size: 0.9rem; margin: 0; }

        /* ---- MODULE CHIPS ---- */
        .module-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 0.75rem;
        }
        .module-chip {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.85rem;
            border-radius: 12px;
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            transition: all 0.2s ease;
        }
        .module-chip.enabled {
            border-color: var(--green-200);
            background: var(--green-50);
        }
        .module-chip-icon {
            width: 36px; height: 36px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            color: var(--slate-400);
            font-size: 0.9rem;
            flex-shrink: 0;
            border: 1px solid var(--slate-200);
        }
        .module-chip.enabled .module-chip-icon {
            color: var(--green-600);
            border-color: var(--green-200);
        }
        .module-chip-info { flex: 1; min-width: 0; }
        .module-chip-name {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--slate-800);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .module-chip-status {
            font-size: 0.7rem;
            color: var(--slate-500);
            font-weight: 500;
        }
        .module-chip.enabled .module-chip-status { color: var(--green-600); }

        /* ---- FOOTER ---- */
        .sa-footer {
            margin-top: 2rem;
            padding: 1.15rem 1.5rem;
            border-top: 1px solid var(--slate-200);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
            font-size: 0.82rem;
            color: var(--slate-500);
            background: #fff;
            border-radius: 18px;
        }
        .sa-footer-brand { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: var(--slate-800); }
        .sa-footer-brand i { color: var(--primary); }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 1199.98px) {
            .ph-stats { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 991.98px) {
            .sa-sidebar { display: none; }
            .sa-header { left: 0; }
            .sa-main { margin-left: 0; }
        }
        @media (max-width: 767.98px) {
            .info-grid { grid-template-columns: 1fr; }
            .ph-hero-content { flex-direction: column; text-align: center; }
            .ph-hero-meta { justify-content: center; }
            .ph-hero-actions { width: 100%; flex-direction: row; }
        }
        @media (max-width: 575.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.35rem; }
            .ph-stats { grid-template-columns: 1fr; }
            .ph-hero-info h2 { font-size: 1.3rem; }
            .sa-header-user span { display: none; }
            .sa-footer { flex-direction: column; text-align: center; }
            .ph-hero-actions { flex-direction: column; }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR -->
    <aside class="sa-sidebar">
        <div class="sa-logo">
            <div class="sa-logo-icon"><i class="fas fa-crown"></i></div>
            <div class="sa-logo-text">
                <h1>BismartTech</h1>
                <p>Super Admin</p>
            </div>
        </div>

        <nav class="sa-nav">
            <div class="sa-nav-label">Main</div>
            <a href="<?= APP_URL ?>/super-admin/index.php" class="sa-nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-pie"></i><span>Dashboard</span>
            </a>
            <a href="<?= APP_URL ?>/super-admin/pharmacies.php" class="sa-nav-link <?= $current_page === 'pharmacies.php' || $current_page === 'pharmacy-view.php' ? 'active' : '' ?>">
                <i class="fas fa-hospital"></i><span>Pharmacies</span>
            </a>
            <a href="<?= APP_URL ?>/super-admin/plans.php" class="sa-nav-link <?= $current_page === 'plans.php' ? 'active' : '' ?>">
                <i class="fas fa-box-open"></i><span>Plans</span>
            </a>
            <a href="<?= APP_URL ?>/super-admin/subscriptions.php" class="sa-nav-link <?= $current_page === 'subscriptions.php' ? 'active' : '' ?>">
                <i class="fas fa-rotate"></i><span>Subscriptions</span>
            </a>

            <div class="sa-nav-label">Finance</div>
            <a href="<?= APP_URL ?>/super-admin/payments.php" class="sa-nav-link <?= $current_page === 'payments.php' ? 'active' : '' ?>">
                <i class="fas fa-money-bill-wave"></i><span>Payments</span>
            </a>

            <div class="sa-nav-label">System</div>
            <a href="<?= APP_URL ?>/super-admin/announcements.php" class="sa-nav-link <?= $current_page === 'announcements.php' ? 'active' : '' ?>">
                <i class="fas fa-bullhorn"></i><span>Announcements</span>
            </a>
            <a href="<?= APP_URL ?>/super-admin/tickets.php" class="sa-nav-link <?= $current_page === 'tickets.php' ? 'active' : '' ?>">
                <i class="fas fa-life-ring"></i><span>Support Tickets</span>
            </a>
            <a href="<?= APP_URL ?>/super-admin/activity-logs.php" class="sa-nav-link <?= $current_page === 'activity-logs.php' ? 'active' : '' ?>">
                <i class="fas fa-clipboard-list"></i><span>Activity Logs</span>
            </a>
            <a href="<?= APP_URL ?>/super-admin/settings.php" class="sa-nav-link <?= $current_page === 'settings.php' ? 'active' : '' ?>">
                <i class="fas fa-gear"></i><span>Settings</span>
            </a>
        </nav>

        <div class="sa-sidebar-footer">
            <div class="sa-user-card">
                <div class="sa-user-avatar"><?= strtoupper(substr($super_admin_name, 0, 1)) ?></div>
                <div class="sa-user-info">
                    <h4><?= e($super_admin_name) ?></h4>
                    <p>Super Admin</p>
                </div>
            </div>
            <a href="<?= APP_URL ?>/auth/logout.php" class="sa-logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- HEADER -->
    <header class="sa-header">
        <div class="sa-header-left">
            <button class="sa-toggle-btn"><i class="fas fa-bars"></i></button>
            <div>
                <h2 class="sa-page-title">
                    View Pharmacy
                    <small><?= e($pharmacy['pharmacy_name']) ?></small>
                </h2>
            </div>
        </div>

        <div class="sa-header-right">
            <a href="<?= APP_URL ?>/super-admin/pharmacies.php" class="sa-header-btn" title="Back">
                <i class="fas fa-arrow-left"></i>
            </a>
            <button class="sa-header-btn"><i class="fas fa-bell"></i><span class="sa-dot"></span></button>
            <div class="sa-header-divider"></div>
            <a href="<?= APP_URL ?>/super-admin/settings.php" class="sa-header-user">
                <div class="sa-user-avatar"><?= strtoupper(substr($super_admin_name, 0, 1)) ?></div>
                <span><?= e($super_admin_name) ?></span>
            </a>
            <a href="<?= APP_URL ?>/auth/logout.php" class="sa-header-btn"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </header>

    <!-- MAIN -->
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
                <div style="background:var(--green-50);color:var(--green-700);border-left:4px solid var(--green-500);padding:0.9rem 1.1rem;border-radius:14px;margin-bottom:1.25rem;font-size:0.9rem;font-weight:500;display:flex;align-items:center;gap:0.7rem;">
                    <i class="fas fa-circle-check"></i>
                    <span><?= e($_SESSION['flash_success']) ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div style="background:var(--red-50);color:var(--red-600);border-left:4px solid var(--red-500);padding:0.9rem 1.1rem;border-radius:14px;margin-bottom:1.25rem;font-size:0.9rem;font-weight:500;display:flex;align-items:center;gap:0.7rem;">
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

                    <div style="display:flex;flex-direction:column;gap:0.75rem;align-items:flex-end;">
                        <span class="ph-hero-status <?= $status_class ?>">
                            <i class="fas fa-circle" style="font-size:0.5rem;"></i>
                            <?= e(ucfirst($status)) ?>
                        </span>
                        <?php if ($pharmacy['plan_name']): ?>
                            <span class="ph-hero-code">
                                <i class="fas fa-box-open"></i>
                                <?= e($pharmacy['plan_name']) ?>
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
                        <div class="ph-stat-value"><?= number_format($total_branches) ?></div>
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
                    <button class="ph-tab-btn active" onclick="showTab('overview')">
                        <i class="fas fa-info-circle"></i> Overview
                    </button>
                    <button class="ph-tab-btn" onclick="showTab('branches')">
                        <i class="fas fa-code-branch"></i> Branches (<?= count($branches) ?>)
                    </button>
                    <button class="ph-tab-btn" onclick="showTab('users')">
                        <i class="fas fa-users"></i> Users (<?= count($users) ?>)
                    </button>
                    <button class="ph-tab-btn" onclick="showTab('subscriptions')">
                        <i class="fas fa-rotate"></i> Subscriptions (<?= count($subscriptions) ?>)
                    </button>
                    <button class="ph-tab-btn" onclick="showTab('modules')">
                        <i class="fas fa-th-large"></i> Modules (<?= $active_modules ?>/<?= count($modules) ?>)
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
                                <div class="info-item-label"><i class="fas fa-globe"></i> Website</div>
                                <div class="info-item-value"><?= e($pharmacy['website'] ?: '—') ?></div>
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
                            <?php if ($status === 'trial' && !empty($pharmacy['trial_ends_at'])): ?>
                                <div class="info-item" style="grid-column:1/-1;">
                                    <div class="info-item-label"><i class="fas fa-clock"></i> Trial Ends At</div>
                                    <div class="info-item-value" style="color:var(--amber-600);">
                                        <?= date('d M Y, H:i', strtotime($pharmacy['trial_ends_at'])) ?>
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
                            <div style="overflow-x:auto;border-radius:14px;border:1px solid var(--slate-200);">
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
                                                <td><code style="font-size:0.8rem;background:var(--slate-100);padding:0.15rem 0.4rem;border-radius:5px;"><?= e($b['branch_code']) ?></code></td>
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
                            <div style="overflow-x:auto;border-radius:14px;border:1px solid var(--slate-200);">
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
                                                <td><code style="font-size:0.8rem;background:var(--slate-100);padding:0.15rem 0.4rem;border-radius:5px;"><?= e($u['username']) ?></code></td>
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
                            <div style="overflow-x:auto;border-radius:14px;border:1px solid var(--slate-200);">
                                <table class="ph-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Invoice</th>
                                            <th>Plan</th>
                                            <th>Amount</th>
                                            <th>Period</th>
                                            <th>Status</th>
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
                                        ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><code style="font-size:0.78rem;background:var(--slate-100);padding:0.15rem 0.4rem;border-radius:5px;"><?= e($s['invoice_number']) ?></code></td>
                                                <td><?= e($s['plan_name'] ?? '—') ?></td>
                                                <td><strong>TSh <?= number_format($s['amount']) ?></strong></td>
                                                <td style="font-size:0.8rem;">
                                                    <?= date('d M Y', strtotime($s['period_start'])) ?> — <?= date('d M Y', strtotime($s['period_end'])) ?>
                                                </td>
                                                <td><span class="ph-badge <?= $s_status_class ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- === MODULES === -->
                    <div id="tab-modules" class="ph-tab-panel">
                        <?php if (empty($modules)): ?>
                            <div class="ph-empty">
                                <i class="fas fa-th-large"></i>
                                <p>No modules available.</p>
                            </div>
                        <?php else: ?>
                            <div class="module-grid">
                                <?php foreach ($modules as $m): 
                                    $is_enabled = !empty($m['is_enabled']);
                                ?>
                                    <div class="module-chip <?= $is_enabled ? 'enabled' : '' ?>">
                                        <div class="module-chip-icon">
                                            <i class="fas <?= e($m['icon'] ?: 'fa-cube') ?>"></i>
                                        </div>
                                        <div class="module-chip-info">
                                            <div class="module-chip-name"><?= e($m['module_name']) ?></div>
                                            <div class="module-chip-status">
                                                <?= $is_enabled ? 'Enabled' : 'Disabled' ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

            <!-- Footer -->
            <footer class="sa-footer">
                <div class="sa-footer-brand">
                    <i class="fas fa-crown"></i>
                    <span>&copy; <?= date('Y') ?> BismartTech. All rights reserved.</span>
                </div>
                <div style="display:flex;gap:1.25rem;">
                    <a href="#" style="color:var(--slate-500);text-decoration:none;">Privacy</a>
                    <a href="#" style="color:var(--slate-500);text-decoration:none;">Terms</a>
                    <a href="#" style="color:var(--slate-500);text-decoration:none;">Support</a>
                </div>
            </footer>

        </div>
    </main>

    <script>
        // Tab switching
        function showTab(name) {
            document.querySelectorAll('.ph-tab-panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.ph-tab-btn').forEach(b => b.classList.remove('active'));

            document.getElementById('tab-' + name).classList.add('active');
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>