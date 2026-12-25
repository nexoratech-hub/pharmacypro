<?php
// ================================================================
// FILE: super-admin/activity-logs.php
// GREEN THEME (#05472A) + Dark Mode
// ✅ Green theme sawa na pages zingine
// ✅ Dark mode support
// ✅ Delete popup + View modal
// ✅ CSS self-contained
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Activity Logs';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Handle delete ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/activity-logs.php');
    }

    $action = post('action', '');
    $id     = (int) post('id', 0);

    if ($action === 'delete' && $id > 0) {
        try {
            DB::run("DELETE FROM audit_logs WHERE id = ?", [$id]);
            $_SESSION['flash_success'] = 'Activity log deleted.';
        } catch (Exception $e) {
            error_log("Delete log error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to delete activity log.';
        }
    }

    redirect(APP_URL . '/super-admin/activity-logs.php');
}

// ── Filters ────────────────────────────────────────────────
$module_filter = $_GET['module'] ?? '';
$search_filter = trim($_GET['search'] ?? '');
$date_filter   = $_GET['date'] ?? '';

$where = [];
$params = [];

if ($module_filter !== '') {
    $where[] = "a.module = ?";
    $params[] = $module_filter;
}

if ($search_filter !== '') {
    $where[] = "(a.description LIKE ? OR a.user_name LIKE ? OR a.action LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($date_filter !== '') {
    $where[] = "DATE(a.created_at) = ?";
    $params[] = $date_filter;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// ── Fetch activity logs ────────────────────────────────────
$logs = DB::all("
    SELECT a.*,
           p.pharmacy_name,
           p.pharmacy_code
    FROM audit_logs a
    LEFT JOIN pharmacies p ON p.id = a.pharmacy_id
    $where_sql
    ORDER BY a.created_at DESC
    LIMIT 500
", $params);

// ── Fetch available modules ────────────────────────────────
$modules = DB::all("SELECT DISTINCT module FROM audit_logs WHERE module IS NOT NULL ORDER BY module ASC");

// ── Stats ──────────────────────────────────────────────────
$total_logs = count($logs);
$today_count = 0;
$unique_users = [];
$unique_modules = [];

$today = date('Y-m-d');
foreach ($logs as $log) {
    if (date('Y-m-d', strtotime($log['created_at'])) === $today) {
        $today_count++;
    }
    if (!empty($log['user_name'])) {
        $unique_users[$log['user_name']] = true;
    }
    if (!empty($log['module'])) {
        $unique_modules[$log['module']] = true;
    }
}

$unique_user_count = count($unique_users);
$unique_module_count = count($unique_modules);

// ── Module badge colors ────────────────────────────────────
$module_colors = [
    'system'        => 'purple',
    'auth'          => 'blue',
    'pharmacies'    => 'blue',
    'subscriptions' => 'green',
    'payments'      => 'green',
    'plans'         => 'amber',
    'users'         => 'blue',
    'settings'      => 'gray',
    'announcements' => 'amber',
    'tickets'       => 'red',
    'pos'           => 'green',
    'products'      => 'blue',
    'inventory'     => 'amber',
    'sales'         => 'green',
];

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — PharmacyPro SaaS</title>

    <!-- FAVICON -->
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           SELF-CONTAINED CSS — GREEN THEME #05472A + DARK MODE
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
            --purple-700: #6D28D9;

            --blue-50:    #EFF6FF;
            --blue-200:   #BFDBFE;
            --blue-700:   #1D4ED8;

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
            --row-even: #F1F5F9;
            --row-odd: #ffffff;
            --row-hover: rgba(5, 71, 42, 0.04);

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
            --row-even: #263548;
            --row-odd: #1E293B;
            --row-hover: rgba(16, 185, 129, 0.1);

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
            --purple-50: rgba(139, 92, 246, 0.15);
            --blue-50: rgba(59, 130, 246, 0.15);
            --blue-200: rgba(59, 130, 246, 0.3);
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

        /* ---- MAIN ---- */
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

        /* ---- ALERTS ---- */
        .sa-alert {
            padding: 0.85rem 1rem;
            border-radius: 12px;
            margin-bottom: 1.15rem;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            line-height: 1.5;
        }
        .sa-alert.success { background: var(--green-50); color: var(--green-700); border-left: 4px solid var(--green-500); }
        .sa-alert.error   { background: var(--red-50);   color: var(--red-600);   border-left: 4px solid var(--red-500); }
        .sa-alert i { flex-shrink: 0; }
        body.dark-mode .sa-alert.success { color: #6EE7B7; }
        body.dark-mode .sa-alert.error   { color: #FCA5A5; }

        /* ---- STATS MINI ---- */
        .sa-stats-mini {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .sa-mini-card {
            background: var(--bg-card);
            border-radius: 14px;
            padding: 1.1rem 1.25rem;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 0.85rem;
            transition: all 0.25s ease;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            min-width: 0;
            position: relative;
            overflow: hidden;
        }
        .sa-mini-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary);
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        .sa-mini-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -6px rgba(5, 71, 42, 0.15);
            border-color: var(--green-200);
        }
        .sa-mini-card:hover::before { opacity: 1; }
        body.dark-mode .sa-mini-card:hover {
            box-shadow: 0 8px 20px -6px rgba(0, 0, 0, 0.5);
        }

        .sa-mini-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-mini-icon.blue   { background: var(--green-50);  color: var(--primary); }
        .sa-mini-icon.green  { background: var(--green-50);  color: var(--green-600); }
        .sa-mini-icon.amber  { background: var(--amber-50);  color: var(--amber-600); }
        .sa-mini-icon.purple { background: var(--purple-50); color: var(--purple-600); }

        body.dark-mode .sa-mini-icon.blue   { color: var(--primary-lt); }
        body.dark-mode .sa-mini-icon.green  { color: #6EE7B7; }
        body.dark-mode .sa-mini-icon.amber  { color: #FBBF24; }
        body.dark-mode .sa-mini-icon.purple { color: #C4B5FD; }

        .sa-mini-value { font-size: 1.25rem; font-weight: 800; color: var(--text-primary); line-height: 1.15; letter-spacing: -0.02em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sa-mini-label { font-size: 0.72rem; color: var(--text-secondary); font-weight: 600; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.03em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        /* ---- CARD ---- */
        .sa-card {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.5rem;
            overflow: hidden;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        /* ---- TABLE HEADER (GREEN) ---- */
        .sa-table-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding: 1.1rem 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
        }
        .sa-table-title { display: flex; align-items: center; gap: 0.75rem; min-width: 0; }
        .sa-table-title-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-table-title h3 { font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-table-title p { font-size: 0.72rem; color: rgba(255, 255, 255, 0.85); margin: 2px 0 0; }

        /* ---- FILTERS ---- */
        .sa-table-filters {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
        }
        .sa-filter-select,
        .sa-filter-input {
            height: 40px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.35);
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            color: #fff;
            font-size: 0.82rem;
            padding: 0 12px;
            outline: none;
            font-family: inherit;
            transition: all 0.2s ease;
        }
        .sa-filter-select option { color: var(--text-primary); background: var(--bg-card); }
        .sa-filter-select { min-width: 140px; }
        .sa-filter-input { min-width: 200px; }
        .sa-filter-input::placeholder { color: rgba(255, 255, 255, 0.8); }
        .sa-filter-input:focus, .sa-filter-select:focus {
            background: rgba(255, 255, 255, 0.25);
            border-color: #fff;
        }
        .sa-filter-input[type="date"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
            cursor: pointer;
        }

        .sa-filter-btn {
            height: 40px;
            padding: 0 1rem;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.2s ease;
            text-decoration: none;
            font-family: inherit;
            white-space: nowrap;
        }
        .sa-filter-btn:hover { background: rgba(255, 255, 255, 0.3); color: #fff; }
        .sa-filter-btn.clear { background: rgba(255, 255, 255, 0.1); }

        /* ---- TABLE ---- */
        .sa-table-wrap { overflow-x: auto; width: 100%; max-width: 100%; -webkit-overflow-scrolling: touch; }
        .sa-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; min-width: 900px; }
        .sa-table thead { background: var(--slate-100); }
        .sa-table th {
            text-align: left;
            padding: 0.8rem 0.9rem;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }
        .sa-table td {
            padding: 0.9rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        /* ZEBRA ROWS */
        .sa-table tbody tr:nth-child(odd) { background: var(--row-odd); }
        .sa-table tbody tr:nth-child(even) { background: var(--row-even); }
        .sa-table tbody tr { transition: all 0.2s ease; }
        .sa-table tbody tr:hover { background: var(--row-hover); }

        /* ---- ACTION BADGE ---- */
        .sa-action-badge {
            font-family: 'Courier New', monospace;
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--text-primary);
            background: var(--slate-100);
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            display: inline-block;
        }

        /* ---- MODULE BADGES ---- */
        .sa-module-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .sa-module-badge.purple { background: var(--purple-50); color: var(--purple-700); }
        .sa-module-badge.blue   { background: var(--blue-50);   color: var(--blue-700); }
        .sa-module-badge.green  { background: var(--green-50);  color: var(--green-700); }
        .sa-module-badge.amber  { background: var(--amber-50);  color: var(--amber-700); }
        .sa-module-badge.red    { background: var(--red-50);    color: var(--red-700); }
        .sa-module-badge.gray   { background: var(--slate-100); color: var(--slate-600); }

        body.dark-mode .sa-module-badge.purple { color: #C4B5FD; }
        body.dark-mode .sa-module-badge.blue   { color: #93C5FD; }
        body.dark-mode .sa-module-badge.green  { color: #6EE7B7; }
        body.dark-mode .sa-module-badge.amber  { color: #FBBF24; }
        body.dark-mode .sa-module-badge.red    { color: #FCA5A5; }

        /* ---- USER CELL ---- */
        .sa-user-cell { display: flex; align-items: center; gap: 0.55rem; }
        .sa-user-cell-avatar {
            width: 34px; height: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            font-weight: 800;
            flex-shrink: 0;
            box-shadow: 0 3px 8px rgba(16, 185, 129, 0.35);
        }
        .sa-user-cell-info strong { display: block; color: var(--text-primary); font-weight: 700; font-size: 0.85rem; white-space: nowrap; }
        .sa-user-cell-info small { color: var(--text-secondary); font-size: 0.7rem; }

        /* ---- DESCRIPTION ---- */
        .sa-description-text {
            font-size: 0.8rem;
            color: var(--text-secondary);
            line-height: 1.4;
            max-width: 400px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* ---- ENTITY INFO ---- */
        .sa-entity-info { font-size: 0.78rem; color: var(--text-secondary); }
        .sa-entity-info strong { color: var(--text-primary); font-weight: 600; }

        /* ---- DATE CELL ---- */
        .sa-date-cell {
            font-size: 0.78rem;
            color: var(--text-secondary);
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
            white-space: nowrap;
        }
        .sa-date-cell .date { font-weight: 600; color: var(--text-primary); }
        .sa-date-cell .time { font-size: 0.7rem; color: var(--text-muted); }

        /* ---- ACTIONS ---- */
        .sa-actions {
            display: flex;
            gap: 0.35rem;
            align-items: center;
            justify-content: flex-end;
        }
        .sa-action-btn {
            position: relative;
            width: 34px; height: 34px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.22s ease;
            flex-shrink: 0;
        }
        .sa-action-btn::after {
            content: attr(title);
            position: absolute;
            bottom: 120%;
            left: 50%;
            transform: translateX(-50%) translateY(4px);
            background: #05472A;
            color: #fff;
            font-size: 0.68rem;
            font-weight: 600;
            padding: 0.3rem 0.55rem;
            border-radius: 6px;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: all 0.2s ease;
            z-index: 10;
        }
        .sa-action-btn:hover::after { opacity: 1; transform: translateX(-50%) translateY(0); }

        .sa-action-btn.view { background: var(--primary); color: #fff; }
        .sa-action-btn.view:hover { background: var(--primary-dk); transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(5, 71, 42, 0.5); }

        .sa-action-btn.delete { background: #EF4444; color: #fff; }
        .sa-action-btn.delete:hover { background: #DC2626; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(239, 68, 68, 0.55); }

        /* ---- EMPTY STATE ---- */
        .sa-empty { text-align: center; padding: 3rem 1rem; }
        .sa-empty-icon {
            width: 70px; height: 70px;
            margin: 0 auto 1rem;
            border-radius: 18px;
            background: var(--green-50);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            border: 1px solid var(--green-200);
        }
        body.dark-mode .sa-empty-icon { color: var(--primary-lt); }
        .sa-empty h4 { font-size: 1rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem; }
        .sa-empty p { color: var(--text-secondary); font-size: 0.82rem; margin: 0; }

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
        .sa-footer-brand { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: var(--text-primary); }
        .sa-footer-brand i { color: var(--primary); }
        body.dark-mode .sa-footer-brand i { color: var(--primary-lt); }

        /* ============================================================
           MODAL — View Log Details
           ============================================================ */
        .sa-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .sa-modal-backdrop.active { display: flex; }

        .sa-modal {
            background: var(--bg-card);
            border-radius: 18px;
            width: 100%;
            max-width: 640px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            animation: modalIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.95) translateY(20px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }

        .sa-modal-header {
            padding: 1.15rem 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .sa-modal-header h3 { font-size: 0.95rem; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 0.5rem; }
        .sa-modal-close {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            width: 32px; height: 32px;
            border-radius: 8px;
            color: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .sa-modal-close:hover { background: rgba(255, 255, 255, 0.35); transform: rotate(90deg); }

        .sa-modal-body { padding: 1.25rem 1.25rem; }

        .log-detail-row {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 1rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.85rem;
        }
        .log-detail-row:last-child { border-bottom: none; }

        .log-detail-label {
            font-weight: 700;
            color: var(--text-secondary);
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .log-detail-value {
            color: var(--text-primary);
            font-weight: 500;
            word-break: break-word;
        }

        .log-description-box {
            background: var(--slate-100);
            border: 1px solid var(--border-color);
            border-left: 3px solid var(--primary);
            border-radius: 10px;
            padding: 0.9rem;
            font-size: 0.85rem;
            line-height: 1.55;
            color: var(--text-primary);
            white-space: pre-wrap;
            word-break: break-word;
        }

        .log-json-box {
            background: #1E293B;
            color: #E2E8F0;
            border-radius: 10px;
            padding: 0.9rem;
            font-family: 'Courier New', monospace;
            font-size: 0.75rem;
            line-height: 1.5;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-all;
            max-height: 200px;
        }

        /* ============================================================
           DELETE POPUP — GREEN THEME
           ============================================================ */
        .delete-popup-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            z-index: 2500;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            animation: backdropFade 0.2s ease;
        }
        .delete-popup-backdrop.active { display: flex; }

        @keyframes backdropFade {
            from { opacity: 0; }
            to   { opacity: 1; }
        }

        .delete-popup {
            background: var(--bg-card);
            border-radius: 24px;
            width: 100%;
            max-width: 440px;
            box-shadow:
                0 25px 60px -12px rgba(0, 0, 0, 0.5),
                0 0 0 1px rgba(255, 255, 255, 0.1);
            animation: popupSlideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
            position: relative;
        }

        @keyframes popupSlideIn {
            from { opacity: 0; transform: scale(0.9) translateY(30px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }

        .delete-popup::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 6px;
            background: linear-gradient(90deg, #EF4444 0%, #DC2626 50%, #B91C1C 100%);
        }

        .delete-popup-icon-wrap {
            position: relative;
            padding: 2rem 1.5rem 0.5rem;
            display: flex;
            justify-content: center;
        }

        .delete-popup-icon {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FEE2E2 0%, #FECACA 100%);
            color: #DC2626;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.25rem;
            position: relative;
            box-shadow: 0 8px 24px -6px rgba(239, 68, 68, 0.4);
            animation: iconPulse 2s ease-in-out infinite;
        }

        @keyframes iconPulse {
            0%, 100% { box-shadow: 0 8px 24px -6px rgba(239, 68, 68, 0.4), 0 0 0 0 rgba(239, 68, 68, 0.2); }
            50%      { box-shadow: 0 8px 24px -6px rgba(239, 68, 68, 0.5), 0 0 0 12px rgba(239, 68, 68, 0); }
        }

        .delete-popup-icon::before,
        .delete-popup-icon::after {
            content: '';
            position: absolute;
            inset: -8px;
            border-radius: 50%;
            border: 2px solid rgba(239, 68, 68, 0.2);
            animation: ringRotate 3s linear infinite;
        }
        .delete-popup-icon::after {
            inset: -18px;
            border-color: rgba(239, 68, 68, 0.1);
            animation-direction: reverse;
            animation-duration: 4s;
        }
        @keyframes ringRotate {
            from { transform: rotate(0deg); }
            to   { transform: rotate(360deg); }
        }

        .delete-popup-body {
            padding: 0.5rem 1.75rem 1.5rem;
            text-align: center;
        }
        .delete-popup-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-primary);
            margin: 0 0 0.5rem;
            letter-spacing: -0.02em;
        }
        .delete-popup-message {
            font-size: 0.85rem;
            color: var(--text-secondary);
            line-height: 1.6;
            margin: 0 0 1.15rem;
        }
        .delete-popup-message strong { color: var(--text-primary); font-weight: 700; }

        .delete-popup-log-info {
            background: var(--slate-100);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 0.85rem 1rem;
            margin-bottom: 1.25rem;
            text-align: left;
        }
        .delete-popup-log-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.8rem;
            padding: 0.3rem 0;
        }
        .delete-popup-log-row:not(:last-child) {
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.5rem;
        }
        .delete-popup-log-label {
            color: var(--text-secondary);
            font-weight: 700;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            flex-shrink: 0;
        }
        .delete-popup-log-value {
            color: var(--text-primary);
            font-weight: 600;
            text-align: right;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 65%;
        }

        .delete-popup-info {
            background: var(--red-50);
            border: 1px solid var(--red-200);
            border-left: 4px solid var(--red-500);
            border-radius: 12px;
            padding: 0.85rem 0.95rem;
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            margin-bottom: 0.5rem;
            text-align: left;
        }
        .delete-popup-info i {
            color: var(--red-600);
            font-size: 0.95rem;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .delete-popup-info-text {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--red-700);
            line-height: 1.45;
        }
        body.dark-mode .delete-popup-info-text { color: #FCA5A5; }

        .delete-popup-actions {
            display: flex;
            gap: 0.65rem;
            padding: 1.1rem 1.75rem 1.5rem;
            background: var(--slate-100);
            border-top: 1px solid var(--border-color);
        }

        .delete-popup-btn {
            flex: 1;
            padding: 0.8rem 1.1rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            transition: all 0.2s ease;
            font-family: inherit;
        }
        .delete-popup-btn.cancel {
            background: var(--bg-card);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .delete-popup-btn.cancel:hover {
            background: var(--slate-100);
            border-color: var(--slate-300);
            transform: translateY(-1px);
        }

        .delete-popup-btn.confirm {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            color: #fff;
            box-shadow:
                0 4px 16px -2px rgba(239, 68, 68, 0.55),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }
        .delete-popup-btn.confirm::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
            transition: left 0.5s ease;
        }
        .delete-popup-btn.confirm:hover::before { left: 100%; }
        .delete-popup-btn.confirm:hover {
            background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            transform: translateY(-2px);
            box-shadow:
                0 8px 24px -4px rgba(239, 68, 68, 0.65),
                inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 1199.98px) {
            .sa-stats-mini { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 991.98px) {
            .sa-content { padding: 1.25rem; }
            .sa-table-filters { width: 100%; }
            .sa-filter-select, .sa-filter-input { flex: 1; min-width: 0; }
        }
        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .sa-table-header { flex-direction: column; align-items: stretch; }
            .sa-table-filters { justify-content: space-between; }
            .sa-description-text { -webkit-line-clamp: 3; }
        }
        @media (max-width: 575.98px) {
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-action-btn { width: 32px; height: 32px; font-size: 0.74rem; }
            .sa-action-btn::after { display: none; }
            .sa-table th,
            .sa-table td { padding: 0.75rem 0.65rem; font-size: 0.8rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .log-detail-row { grid-template-columns: 1fr; gap: 0.3rem; }
            .delete-popup-actions { flex-direction: column-reverse; }
            .delete-popup-btn { width: 100%; }
            .delete-popup-icon { width: 72px; height: 72px; font-size: 1.75rem; }
            .delete-popup-title { font-size: 1.05rem; }
            .delete-popup-body { padding: 0.5rem 1.25rem 1.25rem; }
            .delete-popup-actions { padding: 1rem 1.25rem 1.25rem; }
        }
    </style>
</head>
<body>

    <!-- SHARED SIDEBAR -->
    <?php require __DIR__ . '/../includes/super-admin-sidebar.php'; ?>

    <!-- SHARED HEADER -->
    <?php require __DIR__ . '/../includes/super-admin-header.php'; ?>

    <!-- MAIN -->
    <main class="sa-main">
        <div class="sa-content">

            <!-- Page Header -->
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-clipboard-list"></i> Activity Logs</h1>
                    <p>Monitor all actions performed across the platform.</p>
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

            <!-- Stats -->
            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-clipboard-list"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_logs) ?></div>
                        <div class="sa-mini-label">Total Logs</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-calendar-day"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($today_count) ?></div>
                        <div class="sa-mini-label">Today</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($unique_user_count) ?></div>
                        <div class="sa-mini-label">Unique Users</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon purple"><i class="fas fa-cube"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($unique_module_count) ?></div>
                        <div class="sa-mini-label">Modules</div>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="sa-card">
                <div class="sa-table-header">
                    <div class="sa-table-title">
                        <div class="sa-table-title-icon"><i class="fas fa-clipboard-list"></i></div>
                        <div>
                            <h3>All Activity</h3>
                            <p><?= number_format($total_logs) ?> log entries</p>
                        </div>
                    </div>
                    <form method="get" class="sa-table-filters">
                        <select name="module" class="sa-filter-select" onchange="this.form.submit()">
                            <option value="">All Modules</option>
                            <?php foreach ($modules as $m): ?>
                                <option value="<?= e($m['module']) ?>" <?= $module_filter === $m['module'] ? 'selected' : '' ?>>
                                    <?= e(ucfirst($m['module'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" name="date" class="sa-filter-input" style="min-width:140px;" value="<?= e($date_filter) ?>">
                        <input type="text" name="search" class="sa-filter-input" placeholder="Search user, action, description..." value="<?= e($search_filter) ?>">
                        <button type="submit" class="sa-filter-btn">
                            <i class="fas fa-search"></i>
                        </button>
                        <?php if ($module_filter || $search_filter || $date_filter): ?>
                            <a href="<?= APP_URL ?>/super-admin/activity-logs.php" class="sa-filter-btn clear">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if (empty($logs)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-clipboard-list"></i></div>
                        <h4>No activity logs yet</h4>
                        <p>Activity will appear here as users interact with the platform.</p>
                    </div>
                <?php else: ?>
                    <div class="sa-table-wrap">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Module</th>
                                    <th>Description</th>
                                    <th>Entity</th>
                                    <th>Date &amp; Time</th>
                                    <th style="width:110px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $i => $log):
                                    $module = $log['module'] ?? 'system';
                                    $module_color = $module_colors[$module] ?? 'gray';
                                    $user_initial = !empty($log['user_name']) ? strtoupper(substr($log['user_name'], 0, 1)) : '?';
                                ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.78rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="sa-user-cell">
                                                <div class="sa-user-cell-avatar"><?= $user_initial ?></div>
                                                <div class="sa-user-cell-info">
                                                    <strong><?= e($log['user_name'] ?? 'System') ?></strong>
                                                    <?php if (!empty($log['pharmacy_name'])): ?>
                                                        <small><?= e($log['pharmacy_name']) ?></small>
                                                    <?php elseif (!empty($log['user_id'])): ?>
                                                        <small>User #<?= (int)$log['user_id'] ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="sa-action-badge"><?= e($log['action']) ?></span>
                                        </td>
                                        <td>
                                            <span class="sa-module-badge <?= $module_color ?>">
                                                <?= e(ucfirst($module)) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="sa-description-text">
                                                <?= e($log['description'] ?? '—') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($log['entity_type'])): ?>
                                                <div class="sa-entity-info">
                                                    <strong><?= e(ucfirst($log['entity_type'])) ?></strong>
                                                    <?php if (!empty($log['entity_id'])): ?>
                                                        #<?= (int)$log['entity_id'] ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);font-size:0.8rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="sa-date-cell">
                                                <span class="date"><?= date('d M Y', strtotime($log['created_at'])) ?></span>
                                                <span class="time"><?= date('H:i:s', strtotime($log['created_at'])) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="sa-actions">
                                                <button type="button"
                                                        class="sa-action-btn view"
                                                        title="View Details"
                                                        onclick="viewLog(<?= htmlspecialchars(json_encode($log), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button"
                                                        class="sa-action-btn delete"
                                                        title="Delete Log"
                                                        data-id="<?= (int)$log['id'] ?>"
                                                        data-user="<?= e($log['user_name'] ?? 'System') ?>"
                                                        data-action="<?= e($log['action'] ?? '—') ?>"
                                                        data-date="<?= e($log['created_at']) ?>"
                                                        onclick="openDeletePopup(this.dataset.id, this.dataset.user, this.dataset.action, this.dataset.date)">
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

            <!-- SHARED FOOTER -->
            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

    <!-- ============================================================
         MODAL — View Log Details
         ============================================================ -->
    <div class="sa-modal-backdrop" id="logModal">
        <div class="sa-modal">
            <div class="sa-modal-header">
                <h3><i class="fas fa-clipboard-list"></i> Log Details</h3>
                <button type="button" class="sa-modal-close" onclick="closeLogModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="sa-modal-body" id="logModalBody">
                <!-- Filled by JS -->
            </div>
        </div>
    </div>

    <!-- ============================================================
         DELETE POPUP
         ============================================================ -->
    <div class="delete-popup-backdrop" id="deletePopup">
        <div class="delete-popup">
            <div class="delete-popup-icon-wrap">
                <div class="delete-popup-icon">
                    <i class="fas fa-trash-alt"></i>
                </div>
            </div>

            <div class="delete-popup-body">
                <h3 class="delete-popup-title">Delete Activity Log?</h3>
                <p class="delete-popup-message">
                    You are about to permanently delete this log entry.
                </p>

                <div class="delete-popup-log-info">
                    <div class="delete-popup-log-row">
                        <span class="delete-popup-log-label">User</span>
                        <span class="delete-popup-log-value" id="popupLogUser">—</span>
                    </div>
                    <div class="delete-popup-log-row">
                        <span class="delete-popup-log-label">Action</span>
                        <span class="delete-popup-log-value" id="popupLogAction">—</span>
                    </div>
                    <div class="delete-popup-log-row">
                        <span class="delete-popup-log-label">Date</span>
                        <span class="delete-popup-log-value" id="popupLogDate">—</span>
                    </div>
                </div>

                <div class="delete-popup-info">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div class="delete-popup-info-text">
                        This action cannot be undone. The log entry will be permanently removed from the audit trail.
                    </div>
                </div>
            </div>

            <div class="delete-popup-actions">
                <button type="button" class="delete-popup-btn cancel" onclick="closeDeletePopup()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="delete-popup-btn confirm" onclick="confirmDeleteLog()">
                    <i class="fas fa-trash"></i> Delete Log
                </button>
            </div>
        </div>
    </div>

    <!-- Hidden delete form -->
    <form id="deleteLogForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteLogId">
    </form>

    <script>
        // ============================================================
        // SIDEBAR TOGGLE
        // ============================================================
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

        // ============================================================
        // VIEW LOG
        // ============================================================
        function viewLog(log) {
            const moduleColors = {
                'system': 'purple',
                'auth': 'blue',
                'pharmacies': 'blue',
                'subscriptions': 'green',
                'payments': 'green',
                'plans': 'amber',
                'users': 'blue',
                'settings': 'gray',
                'announcements': 'amber',
                'tickets': 'red',
                'pos': 'green',
                'products': 'blue',
                'inventory': 'amber',
                'sales': 'green'
            };
            const mod = log.module || 'system';
            const modColor = moduleColors[mod] || 'gray';

            let bodyHtml = '';

            bodyHtml += `
                <div class="log-detail-row">
                    <div class="log-detail-label">User</div>
                    <div class="log-detail-value">
                        <strong>${escapeHtml(log.user_name || 'System')}</strong>
                        ${log.pharmacy_name ? `<br><small style="color: var(--text-secondary);">${escapeHtml(log.pharmacy_name)}</small>` : ''}
                    </div>
                </div>
            `;

            bodyHtml += `
                <div class="log-detail-row">
                    <div class="log-detail-label">Action</div>
                    <div class="log-detail-value">
                        <span class="sa-action-badge">${escapeHtml(log.action || '—')}</span>
                    </div>
                </div>
            `;

            bodyHtml += `
                <div class="log-detail-row">
                    <div class="log-detail-label">Module</div>
                    <div class="log-detail-value">
                        <span class="sa-module-badge ${modColor}">${escapeHtml(mod)}</span>
                    </div>
                </div>
            `;

            if (log.entity_type) {
                bodyHtml += `
                    <div class="log-detail-row">
                        <div class="log-detail-label">Entity</div>
                        <div class="log-detail-value">
                            <strong>${escapeHtml(log.entity_type)}</strong>
                            ${log.entity_id ? ' #' + log.entity_id : ''}
                        </div>
                    </div>
                `;
            }

            if (log.ip_address) {
                bodyHtml += `
                    <div class="log-detail-row">
                        <div class="log-detail-label">IP Address</div>
                        <div class="log-detail-value">
                            <code style="background: var(--slate-100); padding: 0.15rem 0.4rem; border-radius: 5px; font-size: 0.8rem;">${escapeHtml(log.ip_address)}</code>
                        </div>
                    </div>
                `;
            }

            if (log.user_agent) {
                bodyHtml += `
                    <div class="log-detail-row">
                        <div class="log-detail-label">User Agent</div>
                        <div class="log-detail-value" style="font-size: 0.8rem; color: var(--text-secondary);">
                            ${escapeHtml(log.user_agent)}
                        </div>
                    </div>
                `;
            }

            bodyHtml += `
                <div class="log-detail-row">
                    <div class="log-detail-label">Date & Time</div>
                    <div class="log-detail-value">
                        ${formatDateTime(log.created_at)}
                    </div>
                </div>
            `;

            if (log.description) {
                bodyHtml += `
                    <div class="log-detail-row" style="grid-template-columns: 1fr; border-bottom: none;">
                        <div class="log-detail-label" style="margin-bottom: 0.5rem;">Description</div>
                        <div class="log-description-box">${escapeHtml(log.description)}</div>
                    </div>
                `;
            }

            if (log.old_values) {
                bodyHtml += `
                    <div class="log-detail-row" style="grid-template-columns: 1fr; border-bottom: none;">
                        <div class="log-detail-label" style="margin-bottom: 0.5rem;">Old Values</div>
                        <div class="log-json-box">${escapeHtml(log.old_values)}</div>
                    </div>
                `;
            }

            if (log.new_values) {
                bodyHtml += `
                    <div class="log-detail-row" style="grid-template-columns: 1fr; border-bottom: none;">
                        <div class="log-detail-label" style="margin-bottom: 0.5rem;">New Values</div>
                        <div class="log-json-box">${escapeHtml(log.new_values)}</div>
                    </div>
                `;
            }

            document.getElementById('logModalBody').innerHTML = bodyHtml;
            document.getElementById('logModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeLogModal() {
            document.getElementById('logModal').classList.remove('active');
            document.body.style.overflow = '';
        }

        document.getElementById('logModal').addEventListener('click', function(e) {
            if (e.target === this) closeLogModal();
        });

        // ============================================================
        // DELETE POPUP
        // ============================================================
        let pendingDeleteId = null;

        function openDeletePopup(id, userName, action, dateStr) {
            pendingDeleteId = id;
            document.getElementById('deleteLogId').value = id;
            document.getElementById('popupLogUser').textContent = userName || 'System';
            document.getElementById('popupLogAction').textContent = action || '—';
            document.getElementById('popupLogDate').textContent = formatDateShort(dateStr);

            document.getElementById('deletePopup').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeDeletePopup() {
            document.getElementById('deletePopup').classList.remove('active');
            document.body.style.overflow = '';
            pendingDeleteId = null;
        }

        function confirmDeleteLog() {
            if (pendingDeleteId) {
                document.getElementById('deleteLogForm').submit();
            }
        }

        document.getElementById('deletePopup').addEventListener('click', function(e) {
            if (e.target === this) closeDeletePopup();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeDeletePopup();
                closeLogModal();
            }
        });

        // ============================================================
        // HELPERS
        // ============================================================
        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatDateTime(dateStr) {
            if (!dateStr) return '—';
            const d = new Date(dateStr.replace(' ', 'T'));
            if (isNaN(d)) return dateStr;
            return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
                + ', ' + d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }

        function formatDateShort(dateStr) {
            if (!dateStr) return '—';
            const d = new Date(dateStr.replace(' ', 'T'));
            if (isNaN(d)) return dateStr;
            return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
                + ', ' + d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
        }
    </script>

</body>
</html>