<?php
// ================================================================
// FILE: employee/index.php
// GREEN THEME (#05472A) + Dark Mode
// ✅ Dashboard ya mfanyakazi (cashier)
// ✅ Summary cards — mauzo yake, idadi, madeni, collected
// ✅ Table ya mauzo yake (font ndogo)
// ✅ Quick actions
// ✅ Dark mode support
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['cashier', 'store_keeper', 'accountant', 'branch_manager', 'pharmacy_admin', 'pharmacy_owner']);
$full_name    = $current_user['full_name'] ?? 'Employee';
$user_id      = (int) ($current_user['id'] ?? 0);
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Dashboard';
$role_label   = $current_user['role_name'] ?? 'Employee';
$current_page = basename($_SERVER['PHP_SELF']);
$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';

// ── Stats za mfanyakazi huyu ───────────────────────────────
$today = date('Y-m-d');

// Mauzo ya leo (ya mfanyakazi huyu)
$today_sales_count = (int)(DB::one(
    "SELECT COUNT(*) AS c FROM sales WHERE pharmacy_id = ? AND user_id = ? AND DATE(created_at) = CURRENT_DATE()",
    [$pharmacy_id, $user_id]
)['c'] ?? 0);

$today_sales_total = (float)(DB::one(
    "SELECT COALESCE(SUM(total_amount), 0) AS total FROM sales WHERE pharmacy_id = ? AND user_id = ? AND DATE(created_at) = CURRENT_DATE()",
    [$pharmacy_id, $user_id]
)['total'] ?? 0);

// Madeni yake (sales zake zenye debt_amount > 0)
$my_debts = (float)(DB::one(
    "SELECT COALESCE(SUM(debt_amount), 0) AS total FROM sales WHERE pharmacy_id = ? AND user_id = ? AND debt_amount > 0",
    [$pharmacy_id, $user_id]
)['total'] ?? 0);

// Total collected (mauzo yake yote — amount_paid)
$my_collected = (float)(DB::one(
    "SELECT COALESCE(SUM(amount_paid), 0) AS total FROM sales WHERE pharmacy_id = ? AND user_id = ?",
    [$pharmacy_id, $user_id]
)['total'] ?? 0);

// Jumla ya mauzo yake yote (all time)
$my_total_sales = (int)(DB::one(
    "SELECT COUNT(*) AS c FROM sales WHERE pharmacy_id = ? AND user_id = ?",
    [$pharmacy_id, $user_id]
)['c'] ?? 0);

// ── Mauzo yake ya hivi karibuni (10) ───────────────────────
$recent_sales = DB::all("
    SELECT id, invoice_number, customer_name, total_amount, amount_paid, debt_amount,
           payment_method, status, created_at
    FROM sales
    WHERE pharmacy_id = ? AND user_id = ?
    ORDER BY created_at DESC
    LIMIT 10
", [$pharmacy_id, $user_id]);

$current_page = basename($_SERVER['PHP_SELF']);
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
        /* ============================================================
           GREEN THEME #05472A + DARK MODE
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
            --input-bg: #F8FAFC;
            --input-bg-focus: #ffffff;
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
            --input-bg: #0F172A;
            --input-bg-focus: #1E293B;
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
            font-family: inherit;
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

        /* ============================================================
           SUMMARY CARDS — GREEN FAMILY
           ============================================================ */
        .emp-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .emp-stat-card {
            position: relative;
            border-radius: 18px;
            padding: 1.5rem 1.25rem 1.25rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 0.75rem;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 16px -4px rgba(15, 23, 42, 0.12),
                        0 1px 3px rgba(15, 23, 42, 0.05);
            min-width: 0;
            color: #fff;
            text-decoration: none;
        }

        .emp-stat-card.green   { background: linear-gradient(135deg, #05472A 0%, #043D24 100%); }
        .emp-stat-card.emerald { background: linear-gradient(135deg, #10B981 0%, #059669 100%); }
        .emp-stat-card.teal    { background: linear-gradient(135deg, #0F766E 0%, #0E7490 100%); }
        .emp-stat-card.lime    { background: linear-gradient(135deg, #65A30D 0%, #4D7C0F 100%); }

        .emp-stat-card::before {
            content: '';
            position: absolute;
            top: -50%; right: -30%;
            width: 200px; height: 200px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.12);
            pointer-events: none;
        }
        .emp-stat-card::after {
            content: '';
            position: absolute;
            bottom: -40%; left: -20%;
            width: 140px; height: 140px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            pointer-events: none;
        }
        .emp-stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 40px -8px rgba(15, 23, 42, 0.25),
                        0 4px 12px rgba(15, 23, 42, 0.1);
        }

        .emp-stat-icon {
            position: relative;
            z-index: 1;
            width: 56px; height: 56px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(10px);
            border: 1.5px solid rgba(255, 255, 255, 0.35);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.35rem;
            flex-shrink: 0;
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transition: transform 0.3s ease;
        }
        .emp-stat-card:hover .emp-stat-icon {
            transform: scale(1.08) rotate(-5deg);
        }

        .emp-stat-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.95);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            position: relative;
            z-index: 1;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
        }
        .emp-stat-sublabel {
            font-size: 0.65rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.75);
            margin-top: 2px;
            position: relative;
            z-index: 1;
        }
        .emp-stat-value {
            font-size: 1.3rem;
            font-weight: 900;
            color: #fff;
            line-height: 1.1;
            position: relative;
            z-index: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }

        /* ============================================================
           QUICK ACTIONS
           ============================================================ */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .quick-action-card {
            background: var(--bg-card);
            border-radius: 14px;
            border: 1px solid var(--border-color);
            padding: 1.15rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
            transition: all 0.25s ease;
            text-decoration: none;
            color: var(--text-primary);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .quick-action-card:hover {
            transform: translateY(-3px);
            border-color: var(--green-300);
            box-shadow: 0 8px 20px -6px rgba(5, 71, 42, 0.15);
        }
        .quick-action-icon {
            width: 44px; height: 44px;
            border-radius: 11px;
            background: var(--green-50);
            color: var(--primary);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        body.dark-mode .quick-action-icon { color: var(--primary-lt); }
        .quick-action-info { flex: 1; min-width: 0; }
        .quick-action-title {
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.15rem;
        }
        .quick-action-desc {
            font-size: 0.72rem;
            color: var(--text-secondary);
        }
        .quick-action-arrow {
            color: var(--text-muted);
            font-size: 0.75rem;
            transition: transform 0.2s ease;
        }
        .quick-action-card:hover .quick-action-arrow {
            transform: translateX(3px);
            color: var(--primary);
        }

        /* ============================================================
           TABLE — FONT NDOGO (sawa na tables zetu)
           ============================================================ */
        .sa-card {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.5rem;
            overflow: hidden;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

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
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-table-title h3 { font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-table-title p { font-size: 0.72rem; color: rgba(255, 255, 255, 0.85); margin: 2px 0 0; }

        .sa-table-wrap {
            overflow-x: auto;
            width: 100%;
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
        }

        /* ✅ TABLE YENYE FONT NDOGO */
        .sa-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.78rem;
            min-width: 700px;
        }
        .sa-table thead { background: var(--slate-100); }
        .sa-table th {
            text-align: left;
            padding: 0.7rem 0.75rem;
            font-size: 0.64rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }
        .sa-table td {
            padding: 0.7rem 0.75rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .sa-table tbody tr:nth-child(odd) { background: var(--row-odd); }
        .sa-table tbody tr:nth-child(even) { background: var(--row-even); }
        .sa-table tbody tr { transition: all 0.2s ease; }
        .sa-table tbody tr:hover { background: var(--row-hover); }

        /* Cells */
        .sa-invoice-code {
            font-family: 'Courier New', monospace;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--primary);
            background: var(--green-50);
            padding: 0.15rem 0.4rem;
            border-radius: 5px;
            display: inline-block;
            border: 1px solid var(--green-200);
            white-space: nowrap;
        }
        body.dark-mode .sa-invoice-code { color: var(--primary-lt); }

        .sa-customer-cell {
            display: flex; align-items: center; gap: 0.5rem;
        }
        .sa-customer-avatar {
            width: 28px; height: 28px;
            border-radius: 7px;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.65rem;
            font-weight: 800;
            flex-shrink: 0;
        }
        .sa-customer-cell strong {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-primary);
            white-space: nowrap;
        }

        .sa-amount {
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--text-primary);
            white-space: nowrap;
        }
        .sa-amount.paid { color: var(--green-700); }
        .sa-amount.debt { color: var(--red-600); }
        body.dark-mode .sa-amount.paid { color: #6EE7B7; }
        body.dark-mode .sa-amount.debt { color: #FCA5A5; }

        .sa-method-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            font-size: 0.62rem;
            font-weight: 600;
            background: var(--slate-100);
            color: var(--text-primary);
            text-transform: capitalize;
            border: 1px solid var(--border-color);
            white-space: nowrap;
        }
        .sa-method-badge i { font-size: 0.6rem; color: var(--primary); }
        body.dark-mode .sa-method-badge i { color: var(--primary-lt); }

        .sa-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.2rem 0.55rem;
            border-radius: 20px;
            font-size: 0.62rem;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .sa-status-dot { width: 5px; height: 5px; border-radius: 50%; }
        .sa-status-badge.green { background: var(--green-50); color: var(--green-700); border-color: var(--green-200); }
        .sa-status-badge.green .sa-status-dot { background: var(--green-500); }
        .sa-status-badge.amber { background: var(--amber-50); color: var(--amber-700); border-color: #FDE68A; }
        .sa-status-badge.amber .sa-status-dot { background: var(--amber-500); }
        .sa-status-badge.red   { background: var(--red-50); color: var(--red-700); border-color: var(--red-200); }
        .sa-status-badge.red .sa-status-dot { background: var(--red-500); }
        body.dark-mode .sa-status-badge.green { color: #6EE7B7; }
        body.dark-mode .sa-status-badge.amber { color: #FBBF24; }
        body.dark-mode .sa-status-badge.red   { color: #FCA5A5; }

        .sa-date-cell {
            font-size: 0.7rem;
            color: var(--text-secondary);
            font-weight: 500;
            white-space: nowrap;
        }

        /* Empty */
        .sa-empty { text-align: center; padding: 2.5rem 1rem; }
        .sa-empty-icon {
            width: 64px; height: 64px;
            margin: 0 auto 0.75rem;
            border-radius: 16px;
            background: var(--green-50);
            color: var(--primary);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            border: 1px solid var(--green-200);
        }
        body.dark-mode .sa-empty-icon { color: var(--primary-lt); }
        .sa-empty h4 { font-size: 0.92rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.3rem; }
        .sa-empty p { color: var(--text-secondary); font-size: 0.78rem; margin: 0; }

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

        /* ---- RESPONSIVE ---- */
        @media (max-width: 1199.98px) {
            .emp-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .quick-actions { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 991.98px) {
            .sa-content { padding: 1.25rem; }
        }
        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .quick-actions { grid-template-columns: 1fr; }
        }
        @media (max-width: 575.98px) {
            .emp-stats-grid { grid-template-columns: 1fr; }
            .sa-page-header-actions { width: 100%; }
            .sa-page-header-actions .sa-btn { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/employee-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/employee-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <!-- Page Header -->
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-house"></i> Dashboard</h1>
                    <p>Karibu, <strong><?= e($full_name) ?></strong> — <?= e($role_label) ?></p>
                </div>
                <a href="<?= APP_URL ?>/employee/pos.php" class="sa-btn sa-btn-primary">
                    <i class="fas fa-cash-register"></i> New Sale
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

            <!-- Summary Cards -->
            <div class="emp-stats-grid">
                <div class="emp-stat-card emerald">
                    <div class="emp-stat-icon"><i class="fas fa-sack-dollar"></i></div>
                    <div class="emp-stat-label">Mauzo ya Leo</div>
                    <div class="emp-stat-value">TSh <?= number_format($today_sales_total) ?></div>
                </div>
                <div class="emp-stat-card teal">
                    <div class="emp-stat-icon"><i class="fas fa-receipt"></i></div>
                    <div class="emp-stat-label">Idadi ya Mauzo</div>
                    <div class="emp-stat-sublabel">Leo</div>
                    <div class="emp-stat-value"><?= number_format($today_sales_count) ?></div>
                </div>
                <div class="emp-stat-card lime">
                    <div class="emp-stat-icon"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="emp-stat-label">Madeni Yangu</div>
                    <div class="emp-stat-sublabel">Total</div>
                    <div class="emp-stat-value">TSh <?= number_format($my_debts) ?></div>
                </div>
                <div class="emp-stat-card green">
                    <div class="emp-stat-icon"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div class="emp-stat-label">Total Collected</div>
                    <div class="emp-stat-sublabel">Yangu yote</div>
                    <div class="emp-stat-value">TSh <?= number_format($my_collected) ?></div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="<?= APP_URL ?>/employee/pos.php" class="quick-action-card">
                    <div class="quick-action-icon"><i class="fas fa-cash-register"></i></div>
                    <div class="quick-action-info">
                        <div class="quick-action-title">POS — New Sale</div>
                        <div class="quick-action-desc">Uza bidhaa na pata malipo</div>
                    </div>
                    <i class="fas fa-arrow-right quick-action-arrow"></i>
                </a>

                <a href="<?= APP_URL ?>/employee/sales.php" class="quick-action-card">
                    <div class="quick-action-icon"><i class="fas fa-receipt"></i></div>
                    <div class="quick-action-info">
                        <div class="quick-action-title">My Sales</div>
                        <div class="quick-action-desc">Ona mauzo yako yote</div>
                    </div>
                    <i class="fas fa-arrow-right quick-action-arrow"></i>
                </a>

                <a href="<?= APP_URL ?>/employee/debts.php" class="quick-action-card">
                    <div class="quick-action-icon"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="quick-action-info">
                        <div class="quick-action-title">My Debts</div>
                        <div class="quick-action-desc">Ona madeni yako</div>
                    </div>
                    <i class="fas fa-arrow-right quick-action-arrow"></i>
                </a>
            </div>

            <!-- Recent Sales -->
            <div class="sa-card">
                <div class="sa-table-header">
                    <div class="sa-table-title">
                        <div class="sa-table-title-icon"><i class="fas fa-receipt"></i></div>
                        <div>
                            <h3>Recent Sales</h3>
                            <p><?= number_format(count($recent_sales)) ?> recent sales</p>
                        </div>
                    </div>
                    <a href="<?= APP_URL ?>/employee/sales.php" class="sa-btn sa-btn-ghost" style="padding:0.4rem 0.85rem;font-size:0.78rem;">
                        <i class="fas fa-eye"></i> View All
                    </a>
                </div>

                <?php if (empty($recent_sales)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-receipt"></i></div>
                        <h4>No sales yet</h4>
                        <p>Sales will appear here when you make them.</p>
                    </div>
                <?php else: ?>
                    <div class="sa-table-wrap">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th>Invoice</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                    <th>Paid</th>
                                    <th>Debt</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_sales as $i => $s):
                                    $total = (float)$s['total_amount'];
                                    $paid  = (float)$s['amount_paid'];
                                    $debt  = (float)$s['debt_amount'];

                                    if ($debt <= 0) {
                                        $status = 'paid';
                                        $status_class = 'green';
                                        $status_label = 'Paid';
                                    } elseif ($paid > 0) {
                                        $status = 'partial';
                                        $status_class = 'amber';
                                        $status_label = 'Partial';
                                    } else {
                                        $status = 'unpaid';
                                        $status_class = 'red';
                                        $status_label = 'Unpaid';
                                    }

                                    $method = $s['payment_method'] ?? '';
                                    $method_icon = [
                                        'mobile_money'  => 'fa-mobile-screen',
                                        'bank_transfer' => 'fa-building-columns',
                                        'cash'          => 'fa-money-bill',
                                        'manual'        => 'fa-hand',
                                    ][$method] ?? 'fa-circle';

                                    $name = $s['customer_name'] ?? 'OTC Customer';
                                    $initial = strtoupper(substr($name, 0, 1));
                                ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.7rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <span class="sa-invoice-code"><?= e($s['invoice_number']) ?></span>
                                        </td>
                                        <td>
                                            <div class="sa-customer-cell">
                                                <div class="sa-customer-avatar"><?= $initial ?></div>
                                                <strong><?= e($name) ?></strong>
                                            </div>
                                        </td>
                                        <td><div class="sa-amount">TSh <?= number_format($total) ?></div></td>
                                        <td><div class="sa-amount paid">TSh <?= number_format($paid) ?></div></td>
                                        <td><div class="sa-amount <?= $debt > 0 ? 'debt' : 'paid' ?>">TSh <?= number_format($debt) ?></div></td>
                                        <td>
                                            <?php if ($method): ?>
                                                <span class="sa-method-badge">
                                                    <i class="fas <?= $method_icon ?>"></i>
                                                    <?= ucfirst(str_replace('_', ' ', $method)) ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);font-size:0.72rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="sa-status-badge <?= $status_class ?>">
                                                <span class="sa-status-dot"></span>
                                                <?= e($status_label) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="sa-date-cell"><?= date('d M Y', strtotime($s['created_at'])) ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php require __DIR__ . '/../includes/employee-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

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
    </script>

</body>
</html>