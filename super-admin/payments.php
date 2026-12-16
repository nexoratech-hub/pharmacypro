<?php
// ================================================================
// FILE: super-admin/payments.php
// Payments — uses subscriptions table + better CSS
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
                        subscription_starts_at = ?,
                        subscription_ends_at = ?,
                        last_payment_at = NOW(),
                        total_paid = total_paid + ?,
                        updated_at = NOW()
                    WHERE id = ?
                ", [
                    $sub['period_start'],
                    $sub['period_end'],
                    $sub['amount'],
                    $sub['pharmacy_id'],
                ]);
            }

            $_SESSION['flash_success'] = 'Payment verified successfully.';
        } catch (Exception $e) {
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

    <!-- FAVICON -->
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           SELF-CONTAINED CSS — Blue #007EFF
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

            --sidebar-w: 270px;
            --sidebar-w-collapsed: 80px;
            --header-h:  70px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html { scroll-behavior: smooth; }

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
            padding: 1.75rem;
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

        /* ---- ALERTS ---- */
        .sa-alert {
            padding: 0.9rem 1.1rem;
            border-radius: 14px;
            margin-bottom: 1.25rem;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.7rem;
        }
        .sa-alert.success { background: var(--green-50); color: var(--green-700); border-left: 4px solid var(--green-500); }
        .sa-alert.error { background: var(--red-50); color: var(--red-600); border-left: 4px solid var(--red-500); }

        /* ============================================================
           STATS MINI — Modern gradient cards
           ============================================================ */
        .sa-stats-mini {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.75rem;
        }

        .sa-mini-card {
            background: #fff;
            border-radius: 16px;
            padding: 1.25rem 1.35rem;
            border: 1px solid var(--slate-200);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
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
            transition: all 0.3s ease;
        }

        .sa-mini-card.blue::before   { background: linear-gradient(180deg, #007EFF 0%, #0066CC 100%); }
        .sa-mini-card.green::before  { background: linear-gradient(180deg, #10B981 0%, #047857 100%); }
        .sa-mini-card.amber::before  { background: linear-gradient(180deg, #F59E0B 0%, #D97706 100%); }
        .sa-mini-card.purple::before { background: linear-gradient(180deg, #8B5CF6 0%, #6D28D9 100%); }

        .sa-mini-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px -8px rgba(15, 23, 42, 0.12);
            border-color: var(--blue-200);
        }

        .sa-mini-card.blue:hover   { border-color: var(--blue-300); box-shadow: 0 12px 32px -8px rgba(0, 126, 255, 0.25); }
        .sa-mini-card.green:hover  { border-color: var(--green-200); box-shadow: 0 12px 32px -8px rgba(16, 185, 129, 0.25); }
        .sa-mini-card.amber:hover  { border-color: #FDE68A; box-shadow: 0 12px 32px -8px rgba(245, 158, 11, 0.25); }
        .sa-mini-card.purple:hover { border-color: #DDD6FE; box-shadow: 0 12px 32px -8px rgba(139, 92, 246, 0.25); }

        .sa-mini-icon {
            width: 52px; height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
            position: relative;
            transition: transform 0.3s ease;
        }

        .sa-mini-card:hover .sa-mini-icon {
            transform: scale(1.08) rotate(-5deg);
        }

        .sa-mini-icon.blue {
            background: linear-gradient(135deg, #007EFF 0%, #60A5FA 100%);
            color: #fff;
            box-shadow: 0 6px 16px -4px rgba(0, 126, 255, 0.5);
        }
        .sa-mini-icon.green {
            background: linear-gradient(135deg, #10B981 0%, #34D399 100%);
            color: #fff;
            box-shadow: 0 6px 16px -4px rgba(16, 185, 129, 0.5);
        }
        .sa-mini-icon.amber {
            background: linear-gradient(135deg, #F59E0B 0%, #FBBF24 100%);
            color: #fff;
            box-shadow: 0 6px 16px -4px rgba(245, 158, 11, 0.5);
        }
        .sa-mini-icon.purple {
            background: linear-gradient(135deg, #8B5CF6 0%, #A78BFA 100%);
            color: #fff;
            box-shadow: 0 6px 16px -4px rgba(139, 92, 246, 0.5);
        }

        .sa-mini-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--slate-800);
            line-height: 1.1;
            letter-spacing: -0.02em;
        }

        .sa-mini-label {
            font-size: 0.78rem;
            color: var(--slate-500);
            font-weight: 600;
            margin-top: 3px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* ============================================================
           CARD + TABLE HEADER
           ============================================================ */
        .sa-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        .sa-table-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding: 1.35rem 1.5rem;
            background: linear-gradient(135deg, #007EFF 0%, #0066CC 100%);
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

        .sa-table-title {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            position: relative;
            z-index: 1;
        }

        .sa-table-title-icon {
            width: 48px; height: 48px;
            border-radius: 13px;
            background: rgba(255, 255, 255, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
            backdrop-filter: blur(10px);
        }

        .sa-table-title h3 { font-size: 1.1rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-table-title p { font-size: 0.8rem; color: rgba(255, 255, 255, 0.9); margin: 2px 0 0; }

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
            height: 42px;
            border-radius: 11px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(10px);
            color: #fff;
            font-size: 0.85rem;
            padding: 0 14px;
            outline: none;
            transition: all 0.2s ease;
        }

        .sa-filter-select option { color: var(--slate-800); background: #fff; }
        .sa-filter-select { min-width: 150px; }
        .sa-filter-input { min-width: 240px; }
        .sa-filter-input::placeholder { color: rgba(255, 255, 255, 0.75); }

        .sa-filter-input:focus,
        .sa-filter-select:focus {
            background: rgba(255, 255, 255, 0.28);
            border-color: #fff;
            box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.15);
        }

        .sa-filter-btn {
            height: 42px;
            padding: 0 1.15rem;
            border-radius: 11px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.18);
            color: #fff;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.2s ease;
        }

        .sa-filter-btn:hover {
            background: rgba(255, 255, 255, 0.32);
            transform: translateY(-1px);
        }

        .sa-filter-btn.clear {
            background: rgba(255, 255, 255, 0.1);
        }

        /* ---- TABLE ---- */
        .sa-table-wrap { overflow-x: auto; }

        .sa-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }

        .sa-table thead {
            background: linear-gradient(180deg, var(--slate-50) 0%, var(--slate-100) 100%);
        }

        .sa-table th {
            text-align: left;
            padding: 1rem 1rem;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--slate-600);
            border-bottom: 2px solid var(--slate-200);
            white-space: nowrap;
        }

        .sa-table td {
            padding: 1.1rem 1rem;
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        .sa-table tbody tr {
            transition: all 0.2s ease;
            position: relative;
        }

        .sa-table tbody tr:hover {
            background: linear-gradient(90deg, rgba(0, 126, 255, 0.04) 0%, rgba(0, 126, 255, 0.01) 100%);
        }

        .sa-table tbody tr:hover td:first-child {
            box-shadow: inset 3px 0 0 #007EFF;
        }

        /* ---- CELLS ---- */
        .sa-invoice-code {
            font-family: 'Courier New', monospace;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--blue-700);
            background: var(--blue-50);
            padding: 0.25rem 0.55rem;
            border-radius: 6px;
            display: inline-block;
            border: 1px solid var(--blue-200);
        }

        .sa-pharmacy-info { display: flex; align-items: center; gap: 0.65rem; }

        .sa-pharmacy-avatar {
            width: 36px; height: 36px;
            border-radius: 10px;
            background: linear-gradient(135deg, #007EFF 0%, #60A5FA 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
            flex-shrink: 0;
            box-shadow: 0 3px 8px rgba(0, 126, 255, 0.3);
        }

        .sa-pharmacy-info strong {
            display: block;
            color: var(--slate-800);
            font-weight: 700;
            font-size: 0.88rem;
            line-height: 1.3;
        }

        .sa-pharmacy-info small {
            color: var(--slate-500);
            font-size: 0.72rem;
            font-family: 'Courier New', monospace;
            font-weight: 600;
        }

        .sa-plan-cell {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--slate-700);
            line-height: 1.3;
        }

        .sa-plan-cell small {
            display: block;
            font-size: 0.72rem;
            color: var(--slate-500);
            font-weight: 500;
            margin-top: 2px;
        }

        .sa-amount {
            font-size: 1rem;
            font-weight: 800;
            color: var(--slate-800);
            letter-spacing: -0.02em;
        }

        .sa-amount small {
            font-size: 0.7rem;
            color: var(--slate-500);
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
            font-size: 0.73rem;
            font-weight: 600;
            background: var(--slate-100);
            color: var(--slate-700);
            text-transform: capitalize;
            border: 1px solid var(--slate-200);
        }

        .sa-method-badge i { font-size: 0.72rem; color: var(--primary); }

        .sa-ref-code {
            font-family: 'Courier New', monospace;
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--slate-700);
            background: var(--slate-100);
            padding: 0.2rem 0.5rem;
            border-radius: 5px;
            display: inline-block;
        }

        .sa-date-cell {
            font-size: 0.82rem;
            color: var(--slate-600);
            font-weight: 500;
        }

        /* ---- STATUS BADGES ---- */
        .sa-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.38rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            border: 1px solid transparent;
            letter-spacing: 0.01em;
        }

        .sa-status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .sa-status-badge.green {
            background: linear-gradient(135deg, #ECFDF5 0%, #D1FAE5 100%);
            color: var(--green-700);
            border-color: var(--green-200);
        }
        .sa-status-badge.green .sa-status-dot {
            background: var(--green-500);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
        }

        .sa-status-badge.amber {
            background: linear-gradient(135deg, #FFFBEB 0%, #FEF3C7 100%);
            color: var(--amber-700);
            border-color: #FDE68A;
        }
        .sa-status-badge.amber .sa-status-dot {
            background: var(--amber-500);
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.25);
        }

        .sa-status-badge.red {
            background: linear-gradient(135deg, #FEF2F2 0%, #FEE2E2 100%);
            color: var(--red-700);
            border-color: var(--red-200);
        }
        .sa-status-badge.red .sa-status-dot {
            background: var(--red-500);
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.25);
        }

        .sa-status-badge.gray {
            background: linear-gradient(135deg, #F8FAFC 0%, #F1F5F9 100%);
            color: var(--slate-600);
            border-color: var(--slate-200);
        }
        .sa-status-badge.gray .sa-status-dot { background: var(--slate-400); }

        /* ---- ACTION BUTTONS ---- */
        .sa-actions {
            display: flex;
            gap: 0.4rem;
            align-items: center;
            justify-content: flex-end;
        }

        .sa-action-btn {
            position: relative;
            width: 38px; height: 38px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            flex-shrink: 0;
        }

        .sa-action-btn::after {
            content: attr(title);
            position: absolute;
            bottom: 120%;
            left: 50%;
            transform: translateX(-50%) translateY(4px);
            background: #1E293B;
            color: #fff;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.35rem 0.6rem;
            border-radius: 6px;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: all 0.2s ease;
            z-index: 10;
        }

        .sa-action-btn:hover::after { opacity: 1; transform: translateX(-50%) translateY(0); }

        .sa-action-btn.verify {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #fff;
            box-shadow: 0 3px 10px -2px rgba(16, 185, 129, 0.5);
        }
        .sa-action-btn.verify:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px -4px rgba(16, 185, 129, 0.6);
        }

        .sa-action-btn.reject {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            color: #fff;
            box-shadow: 0 3px 10px -2px rgba(239, 68, 68, 0.5);
        }
        .sa-action-btn.reject:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px -4px rgba(239, 68, 68, 0.6);
        }

        /* ---- EMPTY STATE ---- */
        .sa-empty { text-align: center; padding: 4rem 2rem; }

        .sa-empty-icon {
            width: 90px; height: 90px;
            margin: 0 auto 1.25rem;
            border-radius: 26px;
            background: linear-gradient(135deg, rgba(0, 126, 255, 0.1) 0%, rgba(0, 126, 255, 0.05) 100%);
            color: #007EFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.25rem;
            border: 1px solid rgba(0, 126, 255, 0.2);
        }

        .sa-empty h4 { font-size: 1.2rem; font-weight: 800; color: var(--slate-800); margin-bottom: 0.5rem; }
        .sa-empty p { color: var(--slate-500); font-size: 0.9rem; margin: 0; }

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
        .sa-footer-brand i { color: #007EFF; }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 991.98px) {
            .sa-stats-mini { grid-template-columns: repeat(2, 1fr); }
            .sa-table-filters { width: 100%; }
            .sa-filter-select, .sa-filter-input { flex: 1; min-width: 0; }
        }

        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.35rem; }
        }

        @media (max-width: 575.98px) {
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-action-btn { width: 34px; height: 34px; font-size: 0.78rem; }
            .sa-action-btn::after { display: none; }
            .sa-footer { flex-direction: column; text-align: center; }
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
                                        <td style="color:var(--slate-400);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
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
                                                <span style="color:var(--slate-400);font-size:0.8rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($p['payment_reference'])): ?>
                                                <span class="sa-ref-code"><?= e($p['payment_reference']) ?></span>
                                            <?php else: ?>
                                                <span style="color:var(--slate-400);font-size:0.8rem;">—</span>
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
                                                <?php else: ?>
                                                    <span style="font-size:0.75rem;color:var(--slate-400);font-style:italic;">—</span>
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

            <!-- SHARED FOOTER -->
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