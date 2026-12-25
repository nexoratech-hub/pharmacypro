<?php
// ================================================================
// FILE: super-admin/payments.php
// GREEN THEME (#05472A) + Dark Mode
// ✅ Green theme sawa na pages zingine
// ✅ Dark mode support
// ✅ Payments — uses subscriptions table
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Payments';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Handle actions ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/payments.php');
    }

    $action = post('action', '');
    $id     = (int) post('id', 0);

    if ($action === 'verify' && $id > 0) {
        try {
            DB::conn()->beginTransaction();

            DB::run("
                UPDATE subscriptions
                SET status = 'paid', paid_at = NOW(), verified_by = ?, updated_at = NOW()
                WHERE id = ?
            ", [(int)$current_user['id'], $id]);

            $sub = DB::one("SELECT * FROM subscriptions WHERE id = ?", [$id]);
            if ($sub) {
                DB::run("
                    UPDATE pharmacies
                    SET status = 'active',
                        subscription_plan_id = ?,
                        subscription_starts_at = ?,
                        subscription_ends_at = ?,
                        last_payment_at = NOW(),
                        total_paid = total_paid + ?,
                        updated_at = NOW()
                    WHERE id = ?
                ", [
                    $sub['plan_id'],
                    $sub['period_start'],
                    $sub['period_end'],
                    $sub['amount'],
                    $sub['pharmacy_id'],
                ]);
            }

            DB::conn()->commit();
            $_SESSION['flash_success'] = 'Payment verified successfully.';
        } catch (Exception $e) {
            if (DB::conn()->inTransaction()) DB::conn()->rollBack();
            error_log("Verify payment error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to verify payment.';
        }
    }

    if ($action === 'reject' && $id > 0) {
        try {
            DB::run("UPDATE subscriptions SET status = 'failed', updated_at = NOW() WHERE id = ?", [$id]);
            $_SESSION['flash_success'] = 'Payment rejected.';
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to reject payment.';
        }
    }

    redirect(APP_URL . '/super-admin/payments.php');
}

// ── Filters ────────────────────────────────────────────────
$status_filter = $_GET['status'] ?? '';
$search_filter = trim($_GET['search'] ?? '');

$where = [];
$params = [];

if (in_array($status_filter, ['pending', 'paid', 'failed', 'cancelled', 'refunded'])) {
    $where[] = "s.status = ?";
    $params[] = $status_filter;
}

if ($search_filter !== '') {
    $where[] = "(p.pharmacy_name LIKE ? OR p.pharmacy_code LIKE ? OR s.invoice_number LIKE ? OR s.payment_reference LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// ── Fetch payments ─────────────────────────────────────────
$payments = DB::all("
    SELECT s.*,
           p.pharmacy_name,
           p.pharmacy_code,
           p.email AS pharmacy_email,
           p.status AS pharmacy_status,
           sp.plan_name,
           sp.plan_code,
           u.full_name AS verified_by_name
    FROM subscriptions s
    LEFT JOIN pharmacies p ON p.id = s.pharmacy_id
    LEFT JOIN subscription_plans sp ON sp.id = s.plan_id
    LEFT JOIN users u ON u.id = s.verified_by
    $where_sql
    ORDER BY s.created_at DESC
", $params);

// ── Stats ──────────────────────────────────────────────────
$total_payments = count($payments);
$pending_count  = 0;
$paid_count     = 0;
$failed_count   = 0;
$total_revenue  = 0;
$pending_amount = 0;

foreach ($payments as $p) {
    if ($p['status'] === 'pending') {
        $pending_count++;
        $pending_amount += (float)$p['amount'];
    }
    if ($p['status'] === 'paid') {
        $paid_count++;
        $total_revenue += (float)$p['amount'];
    }
    if ($p['status'] === 'failed') {
        $failed_count++;
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — PharmacyPro SaaS</title>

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

        /* ============================================================
           STATS MINI — Modern gradient cards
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
            min-width: 0;
        }
        .sa-mini-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0;
            width: 4px;
            height: 100%;
            transition: all 0.3s ease;
        }
        .sa-mini-card.blue::before   { background: var(--primary); }
        .sa-mini-card.green::before  { background: var(--green-500); }
        .sa-mini-card.amber::before  { background: var(--amber-500); }
        .sa-mini-card.purple::before { background: var(--purple-500); }

        .sa-mini-card:hover {
            transform: translateY(-2px);
            border-color: var(--green-200);
            box-shadow: 0 8px 20px -6px rgba(5, 71, 42, 0.15);
        }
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

        .sa-mini-value {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.15;
            letter-spacing: -0.02em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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

        /* ============================================================
           CARD + TABLE HEADER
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
            position: relative;
            overflow: hidden;
        }
        .sa-table-header::before {
            content: '';
            position: absolute;
            top: -50px; right: -50px;
            width: 200px; height: 200px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            pointer-events: none;
        }
        .sa-table-header::after {
            content: '';
            position: absolute;
            bottom: -60px; left: 30%;
            width: 150px; height: 150px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            pointer-events: none;
        }

        .sa-table-title { display: flex; align-items: center; gap: 0.75rem; min-width: 0; position: relative; z-index: 1; }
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
            position: relative;
            z-index: 1;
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
        .sa-filter-input { min-width: 220px; }
        .sa-filter-input::placeholder { color: rgba(255, 255, 255, 0.8); }
        .sa-filter-input:focus, .sa-filter-select:focus {
            background: rgba(255, 255, 255, 0.25);
            border-color: #fff;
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
        .sa-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; min-width: 1000px; }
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

        /* ---- CELLS ---- */
        .sa-invoice-code {
            font-family: 'Courier New', monospace;
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--primary);
            background: var(--green-50);
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            display: inline-block;
            border: 1px solid var(--green-200);
            white-space: nowrap;
        }
        body.dark-mode .sa-invoice-code { color: var(--primary-lt); }

        .sa-pharmacy-info { display: flex; align-items: center; gap: 0.65rem; }
        .sa-pharmacy-avatar {
            width: 36px; height: 36px;
            border-radius: 9px;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
            flex-shrink: 0;
            box-shadow: 0 3px 8px rgba(16, 185, 129, 0.3);
        }
        .sa-pharmacy-info strong {
            display: block;
            color: var(--text-primary);
            font-weight: 700;
            font-size: 0.85rem;
            line-height: 1.3;
            white-space: nowrap;
        }
        .sa-pharmacy-info small {
            color: var(--text-secondary);
            font-size: 0.7rem;
            font-family: 'Courier New', monospace;
            font-weight: 600;
            white-space: nowrap;
        }

        .sa-plan-cell {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-primary);
            line-height: 1.3;
        }
        .sa-plan-cell small {
            display: block;
            font-size: 0.7rem;
            color: var(--text-secondary);
            font-weight: 500;
            margin-top: 2px;
        }

        .sa-amount {
            font-size: 0.92rem;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.02em;
            white-space: nowrap;
        }
        .sa-amount small {
            font-size: 0.68rem;
            color: var(--text-secondary);
            font-weight: 500;
            display: block;
            margin-top: 1px;
        }

        .sa-method-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.3rem 0.65rem;
            border-radius: 8px;
            font-size: 0.72rem;
            font-weight: 600;
            background: var(--slate-100);
            color: var(--text-primary);
            text-transform: capitalize;
            border: 1px solid var(--border-color);
            white-space: nowrap;
        }
        .sa-method-badge i { font-size: 0.72rem; color: var(--primary); }
        body.dark-mode .sa-method-badge i { color: var(--primary-lt); }

        .sa-ref-code {
            font-family: 'Courier New', monospace;
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--text-primary);
            background: var(--slate-100);
            padding: 0.2rem 0.5rem;
            border-radius: 5px;
            display: inline-block;
            white-space: nowrap;
        }

        .sa-date-cell {
            font-size: 0.78rem;
            color: var(--text-secondary);
            font-weight: 500;
            white-space: nowrap;
        }

        /* ---- STATUS BADGES ---- */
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
        .sa-status-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }

        .sa-status-badge.green  { background: var(--green-50); color: var(--green-700); border-color: var(--green-200); }
        .sa-status-badge.green .sa-status-dot { background: var(--green-500); }

        .sa-status-badge.amber  { background: var(--amber-50); color: var(--amber-700); border-color: #FDE68A; }
        .sa-status-badge.amber .sa-status-dot { background: var(--amber-500); }

        .sa-status-badge.red    { background: var(--red-50); color: var(--red-700); border-color: var(--red-200); }
        .sa-status-badge.red .sa-status-dot { background: var(--red-500); }

        .sa-status-badge.gray   { background: var(--slate-100); color: var(--slate-600); border-color: var(--slate-200); }
        .sa-status-badge.gray .sa-status-dot { background: var(--slate-400); }

        body.dark-mode .sa-status-badge.green { color: #6EE7B7; }
        body.dark-mode .sa-status-badge.amber { color: #FBBF24; }
        body.dark-mode .sa-status-badge.red   { color: #FCA5A5; }

        /* ---- ACTION BUTTONS ---- */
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

        .sa-action-btn.verify { background: #10B981; color: #fff; }
        .sa-action-btn.verify:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(16, 185, 129, 0.5); }

        .sa-action-btn.reject { background: #EF4444; color: #fff; }
        .sa-action-btn.reject:hover { background: #DC2626; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(239, 68, 68, 0.55); }

        .sa-action-btn.view { background: var(--primary); color: #fff; }
        .sa-action-btn.view:hover { background: var(--primary-dk); transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(5, 71, 42, 0.5); }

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
        }
        @media (max-width: 575.98px) {
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-action-btn { width: 32px; height: 32px; font-size: 0.74rem; }
            .sa-action-btn::after { display: none; }
            .sa-table th,
            .sa-table td { padding: 0.75rem 0.65rem; font-size: 0.8rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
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
                    <h1><i class="fas fa-money-bill-wave"></i> Payments</h1>
                    <p>Verify and manage pharmacy payments.</p>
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
                <div class="sa-mini-card blue">
                    <div class="sa-mini-icon blue"><i class="fas fa-file-invoice-dollar"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_payments) ?></div>
                        <div class="sa-mini-label">Total Payments</div>
                    </div>
                </div>
                <div class="sa-mini-card green">
                    <div class="sa-mini-icon green"><i class="fas fa-circle-check"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($paid_count) ?></div>
                        <div class="sa-mini-label">Verified</div>
                    </div>
                </div>
                <div class="sa-mini-card amber">
                    <div class="sa-mini-icon amber"><i class="fas fa-clock"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($pending_count) ?></div>
                        <div class="sa-mini-label">Pending</div>
                    </div>
                </div>
                <div class="sa-mini-card purple">
                    <div class="sa-mini-icon purple"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div>
                        <div class="sa-mini-value">TSh <?= number_format($total_revenue) ?></div>
                        <div class="sa-mini-label">Total Revenue</div>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="sa-card">
                <div class="sa-table-header">
                    <div class="sa-table-title">
                        <div class="sa-table-title-icon"><i class="fas fa-money-bill-wave"></i></div>
                        <div>
                            <h3>All Payments</h3>
                            <p><?= number_format($total_payments) ?> payments found</p>
                        </div>
                    </div>
                    <form method="get" class="sa-table-filters">
                        <select name="status" class="sa-filter-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="pending"   <?= $status_filter === 'pending'   ? 'selected' : '' ?>>Pending</option>
                            <option value="paid"      <?= $status_filter === 'paid'      ? 'selected' : '' ?>>Verified (Paid)</option>
                            <option value="failed"    <?= $status_filter === 'failed'    ? 'selected' : '' ?>>Failed</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            <option value="refunded"  <?= $status_filter === 'refunded'  ? 'selected' : '' ?>>Refunded</option>
                        </select>
                        <input type="text" name="search" class="sa-filter-input" placeholder="Search invoice, pharmacy, ref..." value="<?= e($search_filter) ?>">
                        <button type="submit" class="sa-filter-btn">
                            <i class="fas fa-search"></i>
                        </button>
                        <?php if ($status_filter || $search_filter): ?>
                            <a href="<?= APP_URL ?>/super-admin/payments.php" class="sa-filter-btn clear">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if (empty($payments)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-money-bill-wave"></i></div>
                        <h4>No payments yet</h4>
                        <p>Payments will appear here when pharmacies pay for plans.</p>
                    </div>
                <?php else: ?>
                    <div class="sa-table-wrap">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Invoice</th>
                                    <th>Pharmacy</th>
                                    <th>Plan</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Reference</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th style="width:110px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $i => $p):
                                    $status = $p['status'] ?? 'pending';
                                    $status_class = [
                                        'paid'      => 'green',
                                        'pending'   => 'amber',
                                        'failed'    => 'red',
                                        'cancelled' => 'gray',
                                        'refunded'  => 'gray',
                                    ][$status] ?? 'gray';

                                    $method = $p['payment_method'] ?? '';
                                    $method_icon = [
                                        'mobile_money'  => 'fa-mobile-screen',
                                        'bank_transfer' => 'fa-building-columns',
                                        'cash'          => 'fa-money-bill',
                                        'manual'        => 'fa-hand',
                                    ][$method] ?? 'fa-circle';

                                    $pharmacy_initial = !empty($p['pharmacy_name']) ? strtoupper(substr($p['pharmacy_name'], 0, 1)) : '?';
                                ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.78rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <span class="sa-invoice-code"><?= e($p['invoice_number']) ?></span>
                                        </td>
                                        <td>
                                            <div class="sa-pharmacy-info">
                                                <div class="sa-pharmacy-avatar"><?= $pharmacy_initial ?></div>
                                                <div>
                                                    <strong><?= e($p['pharmacy_name'] ?? 'Unknown') ?></strong>
                                                    <small><?= e($p['pharmacy_code'] ?? '—') ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="sa-plan-cell">
                                                <?= e($p['plan_name'] ?? '—') ?>
                                                <?php if ($p['billing_cycle']): ?>
                                                    <small>/ <?= ucfirst($p['billing_cycle']) ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="sa-amount">
                                                TSh <?= number_format($p['amount']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($method): ?>
                                                <span class="sa-method-badge">
                                                    <i class="fas <?= $method_icon ?>"></i>
                                                    <?= ucfirst(str_replace('_', ' ', $method)) ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);font-size:0.8rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($p['payment_reference'])): ?>
                                                <span class="sa-ref-code"><?= e($p['payment_reference']) ?></span>
                                            <?php else: ?>
                                                <span style="color:var(--text-muted);font-size:0.8rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="sa-status-badge <?= $status_class ?>">
                                                <span class="sa-status-dot"></span>
                                                <?= e(ucfirst($status)) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="sa-date-cell">
                                                <?= date('d M Y', strtotime($p['created_at'])) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="sa-actions">
                                                <!-- View subscription -->
                                                <a href="<?= APP_URL ?>/super-admin/subscription-view.php?id=<?= (int)$p['id'] ?>"
                                                   class="sa-action-btn view"
                                                   title="View Subscription">
                                                    <i class="fas fa-eye"></i>
                                                </a>

                                                <?php if ($status === 'pending'): ?>
                                                    <button type="button"
                                                            class="sa-action-btn verify"
                                                            title="Verify Payment"
                                                            onclick="verifyPayment(<?= (int)$p['id'] ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button type="button"
                                                            class="sa-action-btn reject"
                                                            title="Reject Payment"
                                                            onclick="rejectPayment(<?= (int)$p['id'] ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

    <!-- Hidden forms -->
    <form id="verifyForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify">
        <input type="hidden" name="id" id="verifyId">
    </form>

    <form id="rejectForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="reject">
        <input type="hidden" name="id" id="rejectId">
    </form>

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

        function verifyPayment(id) {
            if (confirm('Verify this payment?\n\nThis will activate the pharmacy subscription.')) {
                document.getElementById('verifyId').value = id;
                document.getElementById('verifyForm').submit();
            }
        }

        function rejectPayment(id) {
            if (confirm('Reject this payment?\n\nThis action cannot be undone.')) {
                document.getElementById('rejectId').value = id;
                document.getElementById('rejectForm').submit();
            }
        }
    </script>

</body>
</html>