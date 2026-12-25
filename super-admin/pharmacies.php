<?php
// ================================================================
// FILE: super-admin/pharmacies.php
// Search right + scroll buttons + delete modal
// ✅ GREEN THEME (#05472A) — sawa na sidebar
// ✅ Dark mode support
// ✅ Zebra rows (white/grey alternating)
// ✅ Classic cards
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Pharmacies';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Query halisi ───────────────────────────────────────────
$pharmacies = DB::all("
    SELECT p.*, sp.plan_name
    FROM pharmacies p
    LEFT JOIN subscription_plans sp ON sp.id = p.subscription_plan_id
    ORDER BY p.created_at DESC
");

$total_pharmacies = count($pharmacies);

$trial_count = $active_count = $expired_count = 0;
foreach ($pharmacies as $p) {
    if ($p['status'] === 'trial')   $trial_count++;
    if ($p['status'] === 'active')  $active_count++;
    if ($p['status'] === 'expired') $expired_count++;
}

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
            --row-even: #F1F5F9;
            --row-odd: #ffffff;
            --row-hover: rgba(5, 71, 42, 0.04);

            --sidebar-w: 280px;
            --sidebar-w-collapsed: 76px;
            --header-h:  70px;
        }

        /* DARK MODE */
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

        /* ---- BUTTONS ---- */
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
            box-shadow: 0 6px 16px -2px rgba(5, 71, 42, 0.6);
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
        }
        .sa-alert.success { background: var(--green-50); color: var(--green-700); border-left: 4px solid var(--green-500); }
        .sa-alert.error { background: var(--red-50); color: var(--red-600); border-left: 4px solid var(--red-500); }
        body.dark-mode .sa-alert.success { color: #6EE7B7; }
        body.dark-mode .sa-alert.error { color: #FCA5A5; }

        /* ============================================================
           STATS — Classic, small icons
           ============================================================ */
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
        .sa-mini-icon.blue  { background: var(--green-50); color: var(--primary); }
        .sa-mini-icon.green { background: var(--green-50); color: var(--green-600); }
        .sa-mini-icon.amber { background: var(--amber-50); color: var(--amber-600); }
        .sa-mini-icon.red   { background: var(--red-50);   color: var(--red-600); }

        body.dark-mode .sa-mini-icon.blue  { color: var(--primary-lt); }
        body.dark-mode .sa-mini-icon.green { color: #6EE7B7; }
        body.dark-mode .sa-mini-icon.amber { color: #FBBF24; }
        body.dark-mode .sa-mini-icon.red   { color: #FCA5A5; }

        .sa-mini-content { min-width: 0; flex: 1; }
        .sa-mini-value {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.15;
            letter-spacing: -0.02em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-variant-numeric: tabular-nums;
        }
        .sa-mini-label {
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

        /* ============================================================
           TABLE HEADER — GREEN #05472A
           ============================================================ */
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

        .sa-table-title { display: flex; align-items: center; gap: 0.75rem; }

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

        /* Search — RIGHT SIDE */
        .sa-table-header-right {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .sa-search { position: relative; width: 300px; max-width: 100%; }

        .sa-search-input {
            width: 100%;
            height: 40px;
            padding: 0 40px 0 40px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.35);
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            color: #fff;
            font-size: 0.82rem;
            outline: none;
            font-family: inherit;
            transition: all 0.2s ease;
        }
        .sa-search-input::placeholder { color: rgba(255, 255, 255, 0.8); }
        .sa-search-input:focus {
            background: rgba(255, 255, 255, 0.25);
            border-color: #fff;
            box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.15);
        }

        .sa-search-icon {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.85rem;
            pointer-events: none;
        }

        .sa-search-clear {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 28px; height: 28px;
            border-radius: 7px;
            border: none;
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
        }
        .sa-search-clear:hover { background: rgba(255, 255, 255, 0.35); }

        /* ---- SCROLL BUTTONS ---- */
        .sa-scroll-buttons { display: flex; gap: 0.3rem; }

        .sa-scroll-btn {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: rgba(255, 255, 255, 0.12);
            color: #fff;
            font-size: 0.82rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .sa-scroll-btn:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: scale(1.05);
        }
        .sa-scroll-btn:active { transform: scale(0.95); }
        .sa-scroll-btn:disabled { opacity: 0.35; cursor: not-allowed; }

        /* ============================================================
           TABLE — ZEBRA ROWS (white/grey alternating)
           ============================================================ */
        .sa-table-wrap {
            overflow-x: auto;
            scroll-behavior: smooth;
            position: relative;
        }

        .sa-table-wrap::-webkit-scrollbar { height: 8px; }
        .sa-table-wrap::-webkit-scrollbar-track { background: var(--slate-100); border-radius: 4px; }
        .sa-table-wrap::-webkit-scrollbar-thumb { background: var(--slate-300); border-radius: 4px; }
        .sa-table-wrap::-webkit-scrollbar-thumb:hover { background: var(--slate-400); }

        .sa-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }
        .sa-table thead {
            background: var(--slate-100);
        }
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

        /* ✅ ZEBRA ROWS — white/grey alternating */
        .sa-table tbody tr:nth-child(odd) {
            background: var(--row-odd);
        }
        .sa-table tbody tr:nth-child(even) {
            background: var(--row-even);
        }
        .sa-table tbody tr {
            transition: all 0.2s ease;
        }
        .sa-table tbody tr:hover {
            background: var(--row-hover);
        }

        /* Cells */
        .sa-pharmacy-cell { display: flex; align-items: center; gap: 0.7rem; }

        .sa-pharmacy-avatar {
            width: 40px; height: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.95rem;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.35);
            flex-shrink: 0;
        }

        .sa-pharmacy-info strong {
            display: block;
            color: var(--text-primary);
            font-weight: 700;
            font-size: 0.85rem;
        }
        .sa-pharmacy-info small {
            color: var(--text-secondary);
            font-size: 0.7rem;
            font-weight: 600;
            font-family: 'Courier New', monospace;
        }

        .sa-contact-cell, .sa-location-cell {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            font-size: 0.78rem;
            color: var(--text-secondary);
        }
        .sa-contact-cell > div, .sa-location-cell > div {
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .sa-contact-cell i, .sa-location-cell i {
            color: var(--text-muted);
            font-size: 0.7rem;
            width: 12px;
        }

        .sa-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.3rem 0.65rem;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .sa-status-dot { width: 6px; height: 6px; border-radius: 50%; }
        .sa-status-badge.green { background: var(--green-50); color: var(--green-700); border-color: var(--green-200); }
        .sa-status-badge.green .sa-status-dot { background: var(--green-500); }
        .sa-status-badge.amber { background: var(--amber-50); color: var(--amber-700); border-color: #FDE68A; }
        .sa-status-badge.amber .sa-status-dot { background: var(--amber-500); }
        .sa-status-badge.red { background: var(--red-50); color: var(--red-700); border-color: var(--red-200); }
        .sa-status-badge.red .sa-status-dot { background: var(--red-500); }
        .sa-status-badge.gray { background: var(--slate-100); color: var(--slate-600); border-color: var(--slate-200); }
        .sa-status-badge.gray .sa-status-dot { background: var(--slate-400); }

        body.dark-mode .sa-status-badge.green { color: #6EE7B7; }
        body.dark-mode .sa-status-badge.amber { color: #FBBF24; }
        body.dark-mode .sa-status-badge.red   { color: #FCA5A5; }

        /* ---- ACTION BUTTONS ---- */
        .sa-actions { display: flex; gap: 0.35rem; align-items: center; justify-content: flex-end; }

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
        .sa-action-btn i { transition: transform 0.22s ease; }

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

        .sa-action-btn.view { background: #05472A; color: #fff; }
        .sa-action-btn.view:hover { background: #043D24; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(5, 71, 42, 0.5); }
        .sa-action-btn.view:hover i { transform: scale(1.15); }

        .sa-action-btn.edit { background: #F59E0B; color: #fff; }
        .sa-action-btn.edit:hover { background: #D97706; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(245, 158, 11, 0.55); }
        .sa-action-btn.edit:hover i { transform: scale(1.15) rotate(-8deg); }

        .sa-action-btn.delete { background: #EF4444; color: #fff; }
        .sa-action-btn.delete:hover { background: #DC2626; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(239, 68, 68, 0.55); }
        .sa-action-btn.delete:hover i { transform: scale(1.15); }

        /* ---- SEARCH HIGHLIGHT ---- */
        mark.sa-highlight {
            background: #FEF08A;
            color: #854D0E;
            padding: 1px 3px;
            border-radius: 3px;
            font-weight: 700;
        }
        body.dark-mode mark.sa-highlight {
            background: rgba(254, 240, 138, 0.3);
            color: #FEF08A;
        }

        /* ---- EMPTY / NO RESULTS ---- */
        .sa-empty, .sa-no-results { text-align: center; padding: 3rem 1rem; }
        .sa-empty-icon, .sa-no-results-icon {
            width: 70px; height: 70px;
            margin: 0 auto 1rem;
            border-radius: 18px;
            background: var(--green-50);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            color: var(--primary);
            border: 1px solid var(--green-200);
        }
        body.dark-mode .sa-empty-icon,
        body.dark-mode .sa-no-results-icon {
            color: var(--primary-lt);
        }
        .sa-empty h4, .sa-no-results h4 { font-size: 1rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem; }
        .sa-empty p, .sa-no-results p { font-size: 0.82rem; color: var(--text-secondary); margin-bottom: 1.25rem; }

        /* ============================================================
           DELETE MODAL
           ============================================================ */
        .sa-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 3000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            animation: backdropIn 0.2s ease;
        }
        .sa-modal-backdrop.active { display: flex; }
        @keyframes backdropIn {
            from { opacity: 0; }
            to   { opacity: 1; }
        }

        .sa-modal {
            background: var(--bg-card);
            border-radius: 18px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            animation: modalIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
        }
        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.92) translateY(20px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }

        .sa-modal-icon {
            width: 68px;
            height: 68px;
            margin: 1.75rem auto 1.15rem;
            border-radius: 50%;
            background: var(--red-50);
            color: var(--red-500);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            animation: iconPulse 1.5s ease infinite;
        }
        @keyframes iconPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.3); }
            50%      { box-shadow: 0 0 0 14px rgba(239, 68, 68, 0); }
        }

        .sa-modal-body {
            padding: 0 1.5rem 1.25rem;
            text-align: center;
        }

        .sa-modal-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-primary);
            margin: 0 0 0.5rem;
            letter-spacing: -0.02em;
        }

        .sa-modal-message {
            font-size: 0.85rem;
            color: var(--text-secondary);
            line-height: 1.6;
            margin: 0 0 1.15rem;
        }

        .sa-modal-message strong {
            color: var(--text-primary);
            font-weight: 700;
            display: block;
            margin-top: 0.5rem;
            padding: 0.5rem 0.85rem;
            background: var(--slate-100);
            border-radius: 9px;
            border-left: 3px solid var(--red-500);
            text-align: left;
            word-break: break-word;
        }

        .sa-modal-warning {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--red-700);
            background: var(--red-50);
            border: 1px solid var(--red-200);
            padding: 0.65rem 0.85rem;
            border-radius: 9px;
            margin-bottom: 1.25rem;
            text-align: left;
        }
        body.dark-mode .sa-modal-warning { color: #FCA5A5; }

        .sa-modal-actions {
            display: flex;
            gap: 0.6rem;
            padding: 1.1rem 1.5rem;
            background: var(--slate-100);
            border-top: 1px solid var(--border-color);
        }

        .sa-modal-btn {
            flex: 1;
            padding: 0.75rem 1.1rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            transition: all 0.2s ease;
            font-family: inherit;
        }

        .sa-modal-btn.cancel {
            background: var(--bg-card);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .sa-modal-btn.cancel:hover {
            background: var(--slate-100);
            border-color: var(--slate-300);
        }

        .sa-modal-btn.delete {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            color: #fff;
            box-shadow: 0 4px 14px -2px rgba(239, 68, 68, 0.55);
        }
        .sa-modal-btn.delete:hover {
            background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 22px -4px rgba(239, 68, 68, 0.6);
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
        @media (max-width: 991.98px) {
            .sa-stats-mini { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 767.98px) {
            .sa-action-btn { width: 32px; height: 32px; font-size: 0.74rem; }
            .sa-action-btn::after { display: none; }
            .sa-table-header { flex-direction: column; align-items: stretch; }
            .sa-table-header-right { width: 100%; justify-content: space-between; }
            .sa-search { flex: 1; width: auto; }
        }
        @media (max-width: 575.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-modal-actions { flex-direction: column-reverse; }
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
                    <h1><i class="fas fa-hospital"></i> Pharmacies</h1>
                    <p>Manage all pharmacies registered on the platform.</p>
                </div>
                <a href="<?= APP_URL ?>/super-admin/pharmacy-add.php" class="sa-btn sa-btn-primary">
                    <i class="fas fa-plus"></i> Add Pharmacy
                </a>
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

            <!-- Stats — Classic -->
            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-hospital"></i></div>
                    <div class="sa-mini-content">
                        <div class="sa-mini-value"><?= number_format($total_pharmacies) ?></div>
                        <div class="sa-mini-label">Total</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-circle-check"></i></div>
                    <div class="sa-mini-content">
                        <div class="sa-mini-value"><?= number_format($active_count) ?></div>
                        <div class="sa-mini-label">Active</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-clock"></i></div>
                    <div class="sa-mini-content">
                        <div class="sa-mini-value"><?= number_format($trial_count) ?></div>
                        <div class="sa-mini-label">Trial</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-circle-xmark"></i></div>
                    <div class="sa-mini-content">
                        <div class="sa-mini-value"><?= number_format($expired_count) ?></div>
                        <div class="sa-mini-label">Expired</div>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="sa-card">
                <div class="sa-table-header">
                    <div class="sa-table-title">
                        <div class="sa-table-title-icon"><i class="fas fa-hospital"></i></div>
                        <div>
                            <h3>All Pharmacies</h3>
                            <p><span id="visibleCount"><?= number_format($total_pharmacies) ?></span> of <?= number_format($total_pharmacies) ?> pharmacies</p>
                        </div>
                    </div>
                    <div class="sa-table-header-right">
                        <div class="sa-search">
                            <i class="fas fa-search sa-search-icon"></i>
                            <input type="text" id="pharmacySearch" class="sa-search-input" placeholder="Search pharmacies..." autocomplete="off">
                            <button type="button" class="sa-search-clear" id="searchClear" style="display:none;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="sa-scroll-buttons">
                            <button type="button" class="sa-scroll-btn" id="scrollLeftBtn" title="Scroll left">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <button type="button" class="sa-scroll-btn" id="scrollRightBtn" title="Scroll right">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <?php if (empty($pharmacies)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-hospital"></i></div>
                        <h4>No pharmacies yet</h4>
                        <p>Start by adding your first pharmacy to the platform.</p>
                        <a href="<?= APP_URL ?>/super-admin/pharmacy-add.php" class="sa-btn sa-btn-primary">
                            <i class="fas fa-plus"></i> Add First Pharmacy
                        </a>
                    </div>
                <?php else: ?>
                    <div class="sa-table-wrap" id="tableWrap">
                        <table class="sa-table" id="pharmaciesTable">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Pharmacy</th>
                                    <th>Owner</th>
                                    <th>Contact</th>
                                    <th>Location</th>
                                    <th>Plan</th>
                                    <th>Status</th>
                                    <th>Registered</th>
                                    <th style="width:130px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="pharmaciesBody">
                                <?php foreach ($pharmacies as $i => $p):
                                    $status = $p['status'] ?? 'trial';
                                    $status_class = [
                                        'active'    => 'green',
                                        'trial'     => 'amber',
                                        'expired'   => 'red',
                                        'suspended' => 'gray',
                                    ][$status] ?? 'gray';

                                    $search_text = strtolower(
                                        $p['pharmacy_name'] . ' ' .
                                        $p['pharmacy_code'] . ' ' .
                                        $p['owner_name'] . ' ' .
                                        $p['email'] . ' ' .
                                        $p['phone'] . ' ' .
                                        ($p['district'] ?? '') . ' ' .
                                        ($p['region'] ?? '') . ' ' .
                                        ($p['plan_name'] ?? '') . ' ' .
                                        $status
                                    );
                                ?>
                                    <tr data-search="<?= e($search_text) ?>">
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.78rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="sa-pharmacy-cell">
                                                <div class="sa-pharmacy-avatar"><?= strtoupper(substr($p['pharmacy_name'], 0, 1)) ?></div>
                                                <div class="sa-pharmacy-info">
                                                    <strong class="sa-searchable"><?= e($p['pharmacy_name']) ?></strong>
                                                    <small class="sa-searchable"><?= e($p['pharmacy_code']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="sa-searchable" style="font-weight:600;color:var(--text-primary);"><?= e($p['owner_name']) ?></span></td>
                                        <td>
                                            <div class="sa-contact-cell">
                                                <div><i class="fas fa-envelope"></i> <span class="sa-searchable"><?= e($p['email']) ?></span></div>
                                                <div><i class="fas fa-phone"></i> <span class="sa-searchable"><?= e($p['phone']) ?></span></div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="sa-location-cell">
                                                <div><i class="fas fa-location-dot"></i> <span class="sa-searchable"><?= e($p['district']) ?></span></div>
                                                <div><i class="fas fa-map"></i> <span class="sa-searchable"><?= e($p['region']) ?></span></div>
                                            </div>
                                        </td>
                                        <td><span class="sa-searchable" style="font-size:0.8rem;font-weight:600;"><?= e($p['plan_name'] ?? '—') ?></span></td>
                                        <td>
                                            <span class="sa-status-badge <?= $status_class ?>">
                                                <span class="sa-status-dot"></span>
                                                <?= e(ucfirst($status)) ?>
                                            </span>
                                        </td>
                                        <td style="font-size:0.78rem;color:var(--text-secondary);"><?= date('d M Y', strtotime($p['created_at'])) ?></td>
                                        <td>
                                            <div class="sa-actions">
                                                <a href="<?= APP_URL ?>/super-admin/pharmacy-view.php?id=<?= (int)$p['id'] ?>"
                                                   class="sa-action-btn view" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="<?= APP_URL ?>/super-admin/pharmacy-edit.php?id=<?= (int)$p['id'] ?>"
                                                   class="sa-action-btn edit" title="Edit">
                                                    <i class="fas fa-pen"></i>
                                                </a>
                                                <button type="button"
                                                        class="sa-action-btn delete"
                                                        title="Delete"
                                                        onclick="openDeleteModal(<?= (int)$p['id'] ?>, '<?= e(addslashes($p['pharmacy_name'])) ?>', '<?= e(addslashes($p['pharmacy_code'])) ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <div class="sa-no-results" id="noResults" style="display:none;">
                            <div class="sa-no-results-icon"><i class="fas fa-search"></i></div>
                            <h4>No pharmacies found</h4>
                            <p>Try a different search term.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SHARED FOOTER -->
            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

    <!-- DELETE MODAL -->
    <div class="sa-modal-backdrop" id="deleteModal">
        <div class="sa-modal">
            <div class="sa-modal-icon">
                <i class="fas fa-trash-alt"></i>
            </div>
            <div class="sa-modal-body">
                <h3 class="sa-modal-title">Delete Pharmacy?</h3>
                <p class="sa-modal-message">
                    You are about to permanently delete:
                    <strong id="deleteModalName">Pharmacy Name</strong>
                </p>
                <div class="sa-modal-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>This action cannot be undone. All data associated with this pharmacy will be lost.</span>
                </div>
            </div>
            <div class="sa-modal-actions">
                <button type="button" class="sa-modal-btn cancel" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="sa-modal-btn delete" onclick="confirmDelete()">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    </div>

    <!-- Hidden delete form -->
    <form id="deleteForm" method="post" action="<?= APP_URL ?>/super-admin/pharmacy-delete.php" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="deleteId">
    </form>

    <script>
        // Sidebar toggle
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

        // Table scroll buttons
        (function () {
            const tableWrap = document.getElementById('tableWrap');
            const leftBtn   = document.getElementById('scrollLeftBtn');
            const rightBtn  = document.getElementById('scrollRightBtn');

            if (!tableWrap || !leftBtn || !rightBtn) return;

            const scrollAmount = 300;
            leftBtn.addEventListener('click', () => tableWrap.scrollBy({ left: -scrollAmount, behavior: 'smooth' }));
            rightBtn.addEventListener('click', () => tableWrap.scrollBy({ left: scrollAmount, behavior: 'smooth' }));

            function updateScrollButtons() {
                const maxScroll = tableWrap.scrollWidth - tableWrap.clientWidth;
                leftBtn.disabled = tableWrap.scrollLeft <= 1;
                rightBtn.disabled = tableWrap.scrollLeft >= maxScroll - 1;
            }
            tableWrap.addEventListener('scroll', updateScrollButtons);
            window.addEventListener('resize', updateScrollButtons);
            setTimeout(updateScrollButtons, 100);
        })();

        // Live search
        (function () {
            const input      = document.getElementById('pharmacySearch');
            const clearBtn   = document.getElementById('searchClear');
            const tbody      = document.getElementById('pharmaciesBody');
            const noResults  = document.getElementById('noResults');
            const visibleCnt = document.getElementById('visibleCount');
            const table      = document.getElementById('pharmaciesTable');

            if (!input || !tbody) return;

            const rows = Array.from(tbody.querySelectorAll('tr'));
            tbody.querySelectorAll('.sa-searchable').forEach(span => {
                span.dataset.original = span.textContent;
            });

            function escapeRegex(str) { return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }
            function escapeHtml(str) {
                return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            }
            function highlight(text, query) {
                if (!query) return escapeHtml(text);
                const safe = escapeHtml(text);
                const regex = new RegExp('(' + escapeRegex(query) + ')', 'gi');
                return safe.replace(regex, '<mark class="sa-highlight">$1</mark>');
            }

            function filterRows() {
                const q = input.value.toLowerCase().trim();
                let visible = 0;

                rows.forEach(row => {
                    const haystack = row.getAttribute('data-search') || '';
                    const match = q === '' || haystack.includes(q);
                    row.style.display = match ? '' : 'none';
                    if (match) visible++;

                    row.querySelectorAll('.sa-searchable').forEach(span => {
                        const original = span.dataset.original || '';
                        span.innerHTML = highlight(original, q);
                    });
                });

                visibleCnt.textContent = visible;
                clearBtn.style.display = q.length > 0 ? 'flex' : 'none';

                if (visible === 0) {
                    noResults.style.display = 'block';
                    table.style.display = 'none';
                } else {
                    noResults.style.display = 'none';
                    table.style.display = '';
                }
            }

            input.addEventListener('input', filterRows);
            clearBtn.addEventListener('click', () => { input.value = ''; input.focus(); filterRows(); });
            input.addEventListener('keydown', (e) => { if (e.key === 'Escape') { input.value = ''; filterRows(); } });
        })();

        // Delete modal
        let pendingDeleteId = null;

        function openDeleteModal(id, name, code) {
            pendingDeleteId = id;
            document.getElementById('deleteId').value = id;
            document.getElementById('deleteModalName').textContent = name + ' (' + code + ')';
            document.getElementById('deleteModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            document.body.style.overflow = '';
            pendingDeleteId = null;
        }

        function confirmDelete() {
            if (pendingDeleteId) {
                document.getElementById('deleteForm').submit();
            }
        }

        document.getElementById('deleteModal').addEventListener('click', function (e) {
            if (e.target === this) closeDeleteModal();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDeleteModal();
        });
    </script>
</body>
</html>