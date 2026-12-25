<?php
// ================================================================
// FILE: super-admin/subscription-view.php
// GREEN THEME (#05472A) + Dark Mode
// ✅ View subscription peke yake
// ✅ Delete button — inafuta subscription tu, pharmacy inabaki
// ✅ Link ya pharmacy-view.php
// ✅ Link ya edit (subscriptions.php#edit)
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'View Subscription';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

$cycle_labels = [
    'monthly'     => 'Monthly',
    'quarterly'   => '3 Months',
    'semi_annual' => '6 Months',
    'annual'      => 'Annual',
];

$status_labels = [
    'pending'   => 'Pending',
    'paid'      => 'Paid',
    'failed'    => 'Failed',
    'cancelled' => 'Cancelled',
    'refunded'  => 'Refunded',
];

$status_classes = [
    'pending'   => 'amber',
    'paid'      => 'green',
    'failed'    => 'red',
    'cancelled' => 'gray',
    'refunded'  => 'gray',
];

// ── Get subscription ID ────────────────────────────────────
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['flash_error'] = 'Invalid subscription ID.';
    redirect(APP_URL . '/super-admin/subscriptions.php');
}

// ── Handle POST (DELETE) ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/subscription-view.php?id=' . $id);
    }

    $action = post('action', '');

    if ($action === 'delete') {
        // Fetch kwanza ili kujua pharmacy_id (kwa redirect / flash)
        $sub = DB::one("SELECT * FROM subscriptions WHERE id = ?", [$id]);
        if (!$sub) {
            $_SESSION['flash_error'] = 'Subscription not found.';
            redirect(APP_URL . '/super-admin/subscriptions.php');
        }

        try {
            DB::conn()->beginTransaction();

            // Futa subscription peke yake — pharmacy HAIHUSIKI
            DB::run("DELETE FROM subscriptions WHERE id = ?", [$id]);

            // Kama pharmacy haina subscription nyingine yoyote, weka status = trial
            // (hiari — inaondoa dangling state)
            $remaining = DB::one(
                "SELECT COUNT(*) AS cnt FROM subscriptions WHERE pharmacy_id = ?",
                [$sub['pharmacy_id']]
            );
            if ((int)($remaining['cnt'] ?? 0) === 0) {
                DB::run("
                    UPDATE pharmacies
                    SET status = 'trial',
                        subscription_starts_at = NULL,
                        subscription_ends_at = NULL,
                        updated_at = NOW()
                    WHERE id = ? AND status = 'active'
                ", [$sub['pharmacy_id']]);
            }

            DB::conn()->commit();

            $_SESSION['flash_success'] = "Subscription {$sub['invoice_number']} imefutwa. Pharmacy haijahusika.";
            redirect(APP_URL . '/super-admin/subscriptions.php');

        } catch (Exception $e) {
            if (DB::conn()->inTransaction()) DB::conn()->rollBack();
            error_log("Delete subscription error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to delete subscription: ' . $e->getMessage();
            redirect(APP_URL . '/super-admin/subscription-view.php?id=' . $id);
        }
    }
}

// ── Fetch subscription + related ───────────────────────────
$subscription = DB::one("
    SELECT s.*,
           sp.plan_name,
           sp.plan_code,
           sp.billing_cycle AS plan_billing_cycle,
           sp.price AS plan_price,
           sp.trial_days,
           sp.grace_days,
           sp.max_employees,
           sp.max_products,
           sp.max_branches,
           p.pharmacy_name,
           p.pharmacy_code,
           p.email AS pharmacy_email,
           p.phone AS pharmacy_phone,
           p.status AS pharmacy_status,
           p.subscription_plan_id AS pharmacy_current_plan_id,
           u.full_name AS verified_by_name
    FROM subscriptions s
    LEFT JOIN subscription_plans sp ON sp.id = s.plan_id
    LEFT JOIN pharmacies p ON p.id = s.pharmacy_id
    LEFT JOIN users u ON u.id = s.verified_by
    WHERE s.id = ?
", [$id]);

if (!$subscription) {
    $_SESSION['flash_error'] = 'Subscription not found.';
    redirect(APP_URL . '/super-admin/subscriptions.php');
}

// ── Fetch other subscriptions of this pharmacy (history) ───
$other_subs = DB::all("
    SELECT id, invoice_number, status, amount, period_start, period_end, created_at
    FROM subscriptions
    WHERE pharmacy_id = ? AND id != ?
    ORDER BY created_at DESC
    LIMIT 5
", [$subscription['pharmacy_id'], $id]);

$status        = $subscription['status'] ?? 'pending';
$status_class  = $status_classes[$status] ?? 'gray';
$status_label  = $status_labels[$status] ?? ucfirst($status);
$cycle_label   = $cycle_labels[$subscription['billing_cycle'] ?? 'monthly'] ?? ucfirst($subscription['billing_cycle'] ?? 'monthly');

$is_paid     = ($status === 'paid');
$is_pending  = ($status === 'pending');
$is_cancelled= in_array($status, ['cancelled', 'refunded'], true);

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($subscription['invoice_number']) ?></title>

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
            max-width: 1200px;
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
        .sa-page-header-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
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
        .sa-btn-danger {
            background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
            color: #fff;
            box-shadow: 0 4px 14px -2px rgba(239, 68, 68, 0.55);
        }
        .sa-btn-danger:hover {
            background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            transform: translateY(-2px);
            color: #fff;
            box-shadow: 0 8px 22px -4px rgba(239, 68, 68, 0.6);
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
           HERO — Subscription header
           ============================================================ */
        .sub-hero {
            background: linear-gradient(135deg, #05472A 0%, #043D24 60%, #032E1B 100%);
            border-radius: 18px;
            padding: 1.5rem;
            color: #fff;
            margin-bottom: 1.5rem;
            position: relative;
            overflow: hidden;
            box-shadow: 0 12px 32px -8px rgba(5, 71, 42, 0.5);
        }
        .sub-hero::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 280px; height: 280px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.15);
        }
        .sub-hero::after {
            content: '';
            position: absolute;
            bottom: -100px; left: 30%;
            width: 220px; height: 220px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.1);
        }
        .sub-hero-content {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 1.25rem;
            flex-wrap: wrap;
        }
        .sub-hero-icon {
            width: 72px; height: 72px;
            border-radius: 16px;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.5);
            border: 3px solid rgba(255, 255, 255, 0.2);
            flex-shrink: 0;
        }
        .sub-hero-info { flex: 1; min-width: 200px; }
        .sub-hero-invoice {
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
        .sub-hero-info h2 {
            font-size: 1.4rem;
            font-weight: 800;
            margin: 0 0 0.4rem;
            letter-spacing: -0.02em;
        }
        .sub-hero-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        .sub-hero-meta div {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.8rem;
            color: rgba(209, 250, 229, 0.95);
        }
        .sub-hero-meta div i { color: #6EE7B7; font-size: 0.75rem; }

        .sub-hero-status {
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
        .sub-hero-status.green { background: rgba(16, 185, 129, 0.25); border-color: rgba(16, 185, 129, 0.5); color: #6EE7B7; }
        .sub-hero-status.amber { background: rgba(245, 158, 11, 0.25); border-color: rgba(245, 158, 11, 0.5); color: #FCD34D; }
        .sub-hero-status.red   { background: rgba(239, 68, 68, 0.25); border-color: rgba(239, 68, 68, 0.5); color: #FCA5A5; }
        .sub-hero-status.gray  { background: rgba(148, 163, 184, 0.25); border-color: rgba(148, 163, 184, 0.5); color: #CBD5E1; }

        /* ============================================================
           AMOUNT CARD
           ============================================================ */
        .sub-amount-card {
            background: var(--bg-card);
            border-radius: 18px;
            border: 1px solid var(--border-color);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .sub-amount-label {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-secondary);
            margin-bottom: 0.35rem;
        }
        .sub-amount-value {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.03em;
            line-height: 1;
        }
        body.dark-mode .sub-amount-value { color: var(--primary-lt); }
        .sub-amount-cycle {
            font-size: 0.82rem;
            color: var(--text-secondary);
            font-weight: 600;
            margin-top: 0.25rem;
        }
        .sub-amount-meta {
            text-align: right;
            font-size: 0.82rem;
            color: var(--text-secondary);
        }
        .sub-amount-meta strong {
            display: block;
            font-size: 0.95rem;
            color: var(--text-primary);
            font-weight: 700;
        }

        /* ============================================================
           CARD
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

        .sa-card-header {
            padding: 1rem 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sa-card-header-icon {
            width: 38px; height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }
        .sa-card-header h3 {
            font-size: 0.9rem;
            font-weight: 700;
            margin: 0;
        }
        .sa-card-header p {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.85);
            margin: 2px 0 0;
        }

        .sa-card-body { padding: 1.25rem; }

        /* ---- INFO GRID ---- */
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

        /* ---- BADGES ---- */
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

        /* ---- TABLE ---- */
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
        .ph-table tbody tr:hover { background: var(--green-50); }

        /* ---- EMPTY ---- */
        .ph-empty {
            text-align: center;
            padding: 2rem 1rem;
            color: var(--text-secondary);
        }
        .ph-empty i {
            font-size: 2rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            display: block;
        }
        .ph-empty p { font-size: 0.85rem; margin: 0; }

        /* ---- LINK ---- */
        .link-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.7rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            background: var(--primary);
            color: #fff;
            transition: all 0.2s ease;
        }
        .link-btn:hover {
            background: var(--primary-dk);
            transform: translateY(-1px);
            color: #fff;
        }

        /* ============================================================
           DELETE SECTION — chini ya ukurasa
           ============================================================ */
        .delete-section {
            background: var(--red-50);
            border: 1px solid var(--red-200);
            border-radius: 16px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .delete-section-info {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            flex: 1;
            min-width: 220px;
        }
        .delete-section-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            background: rgba(239, 68, 68, 0.15);
            color: var(--red-600);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .delete-section-info h4 {
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--red-700);
            margin: 0 0 0.2rem;
        }
        .delete-section-info p {
            font-size: 0.78rem;
            color: var(--red-600);
            margin: 0;
            line-height: 1.5;
        }
        body.dark-mode .delete-section-info h4 { color: #FCA5A5; }
        body.dark-mode .delete-section-info p { color: #FCA5A5; }

        /* ============================================================
           DELETE MODAL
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
            max-width: 440px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            animation: modalIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
        }
        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.92) translateY(20px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }
        .sa-modal-icon {
            width: 68px; height: 68px;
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
        .sa-footer-brand { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: var(--text-primary); }
        .sa-footer-brand i { color: var(--primary); }
        body.dark-mode .sa-footer-brand i { color: var(--primary-lt); }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 767.98px) {
            .info-grid { grid-template-columns: 1fr; }
            .sub-hero-content { flex-direction: column; text-align: center; }
            .sub-hero-meta { justify-content: center; }
            .sub-amount-card { flex-direction: column; align-items: flex-start; text-align: left; }
            .sub-amount-meta { text-align: left; }
        }
        @media (max-width: 575.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .sa-page-header-actions { width: 100%; }
            .sa-page-header-actions .sa-btn { flex: 1; justify-content: center; }
            .sub-hero-info h2 { font-size: 1.15rem; }
            .sub-amount-value { font-size: 1.5rem; }
            .delete-section { flex-direction: column; align-items: stretch; }
            .delete-section .sa-btn { width: 100%; justify-content: center; }
            .sa-modal-actions { flex-direction: column-reverse; }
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
                    <h1><i class="fas fa-file-invoice"></i> Subscription Details</h1>
                    <p>Viewing <strong><?= e($subscription['invoice_number']) ?></strong></p>
                </div>
                <div class="sa-page-header-actions">
                    <a href="<?= APP_URL ?>/super-admin/subscriptions.php" class="sa-btn sa-btn-ghost">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <?php if (!empty($subscription['pharmacy_id'])): ?>
                        <a href="<?= APP_URL ?>/super-admin/pharmacy-view.php?id=<?= (int)$subscription['pharmacy_id'] ?>" class="sa-btn sa-btn-ghost">
                            <i class="fas fa-hospital"></i> View Pharmacy
                        </a>
                    <?php endif; ?>
                </div>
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

            <!-- HERO -->
            <div class="sub-hero">
                <div class="sub-hero-content">
                    <div class="sub-hero-icon">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="sub-hero-info">
                        <div class="sub-hero-invoice">
                            <i class="fas fa-hashtag"></i>
                            <?= e($subscription['invoice_number']) ?>
                        </div>
                        <h2><?= e($subscription['pharmacy_name'] ?? 'Unknown Pharmacy') ?></h2>
                        <div class="sub-hero-meta">
                            <?php if (!empty($subscription['pharmacy_code'])): ?>
                                <div><i class="fas fa-hashtag"></i> <?= e($subscription['pharmacy_code']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($subscription['plan_name'])): ?>
                                <div><i class="fas fa-box-open"></i> <?= e($subscription['plan_name']) ?></div>
                            <?php endif; ?>
                            <div><i class="fas fa-calendar-check"></i> <?= date('d M Y', strtotime($subscription['period_start'])) ?> — <?= date('d M Y', strtotime($subscription['period_end'])) ?></div>
                        </div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:0.6rem;align-items:flex-end;">
                        <span class="sub-hero-status <?= $status_class ?>">
                            <i class="fas fa-circle" style="font-size:0.5rem;"></i>
                            <?= e($status_label) ?>
                        </span>
                        <span class="sub-hero-invoice" style="margin-bottom:0;">
                            <i class="fas fa-rotate"></i>
                            <?= e($cycle_label) ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- AMOUNT CARD -->
            <div class="sub-amount-card">
                <div>
                    <div class="sub-amount-label">Amount</div>
                    <div class="sub-amount-value">TSh <?= number_format($subscription['amount']) ?></div>
                    <div class="sub-amount-cycle">/ <?= e($cycle_label) ?></div>
                </div>
                <div class="sub-amount-meta">
                    <?php if ($is_paid && !empty($subscription['paid_at'])): ?>
                        <strong>Paid <?= date('d M Y', strtotime($subscription['paid_at'])) ?></strong>
                        <?php if (!empty($subscription['verified_by_name'])): ?>
                            Verified by <?= e($subscription['verified_by_name']) ?>
                        <?php endif; ?>
                    <?php elseif ($is_pending): ?>
                        <strong style="color:var(--amber-600);">Pending Payment</strong>
                        Subiri malipo (Lipa Namba)
                    <?php elseif ($is_cancelled): ?>
                        <strong style="color:var(--slate-500);"><?= e($status_label) ?></strong>
                        Subscription haifanyi kazi
                    <?php else: ?>
                        <strong><?= e($status_label) ?></strong>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SUBSCRIPTION INFO -->
            <div class="sa-card">
                <div class="sa-card-header">
                    <div class="sa-card-header-icon"><i class="fas fa-info-circle"></i></div>
                    <div>
                        <h3>Subscription Information</h3>
                        <p>Invoice, period, payment, and plan details</p>
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-hashtag"></i> Invoice Number</div>
                            <div class="info-item-value"><code style="font-size:0.8rem;"><?= e($subscription['invoice_number']) ?></code></div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-toggle-on"></i> Status</div>
                            <div class="info-item-value">
                                <span class="ph-badge <?= $status_class ?>"><?= e($status_label) ?></span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-calendar-check"></i> Period Start</div>
                            <div class="info-item-value"><?= date('d M Y, H:i', strtotime($subscription['period_start'])) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-calendar-xmark"></i> Period End</div>
                            <div class="info-item-value"><?= date('d M Y, H:i', strtotime($subscription['period_end'])) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-money-bill"></i> Amount</div>
                            <div class="info-item-value">TSh <?= number_format($subscription['amount']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-rotate"></i> Billing Cycle</div>
                            <div class="info-item-value"><?= e($cycle_label) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-clock"></i> Created</div>
                            <div class="info-item-value"><?= date('d M Y, H:i', strtotime($subscription['created_at'])) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-check-circle"></i> Paid At</div>
                            <div class="info-item-value">
                                <?= !empty($subscription['paid_at']) ? date('d M Y, H:i', strtotime($subscription['paid_at'])) : '—' ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-user-check"></i> Verified By</div>
                            <div class="info-item-value"><?= e($subscription['verified_by_name'] ?? '—') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-item-label"><i class="fas fa-box-open"></i> Plan</div>
                            <div class="info-item-value">
                                <?php if (!empty($subscription['plan_name'])): ?>
                                    <span class="ph-badge blue"><?= e($subscription['plan_name']) ?></span>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (!empty($subscription['notes'])): ?>
                            <div class="info-item" style="grid-column:1/-1;">
                                <div class="info-item-label"><i class="fas fa-sticky-note"></i> Notes</div>
                                <div class="info-item-value" style="font-weight:500;"><?= nl2br(e($subscription['notes'])) ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- PHARMACY INFO -->
            <?php if (!empty($subscription['pharmacy_id'])): ?>
                <div class="sa-card">
                    <div class="sa-card-header">
                        <div class="sa-card-header-icon"><i class="fas fa-hospital"></i></div>
                        <div>
                            <h3>Pharmacy Information</h3>
                            <p>Pharmacy inayohusiana na subscription hii</p>
                        </div>
                    </div>
                    <div class="sa-card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-hospital"></i> Pharmacy Name</div>
                                <div class="info-item-value"><?= e($subscription['pharmacy_name'] ?? '—') ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-hashtag"></i> Code</div>
                                <div class="info-item-value"><code style="font-size:0.8rem;"><?= e($subscription['pharmacy_code'] ?? '—') ?></code></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-envelope"></i> Email</div>
                                <div class="info-item-value"><?= e($subscription['pharmacy_email'] ?? '—') ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-phone"></i> Phone</div>
                                <div class="info-item-value"><?= e($subscription['pharmacy_phone'] ?? '—') ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-toggle-on"></i> Pharmacy Status</div>
                                <div class="info-item-value">
                                    <?php
                                    $ph_status = $subscription['pharmacy_status'] ?? 'trial';
                                    $ph_status_class = [
                                        'active'    => 'green',
                                        'trial'     => 'amber',
                                        'expired'   => 'red',
                                        'suspended' => 'gray',
                                        'cancelled' => 'gray',
                                    ][$ph_status] ?? 'gray';
                                    ?>
                                    <span class="ph-badge <?= $ph_status_class ?>"><?= e(ucfirst($ph_status)) ?></span>
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-item-label"><i class="fas fa-external-link-alt"></i> Actions</div>
                                <div class="info-item-value">
                                    <a href="<?= APP_URL ?>/super-admin/pharmacy-view.php?id=<?= (int)$subscription['pharmacy_id'] ?>"
                                       class="link-btn">
                                        <i class="fas fa-eye"></i> View Pharmacy
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- OTHER SUBSCRIPTIONS (history) -->
            <?php if (!empty($other_subs)): ?>
                <div class="sa-card">
                    <div class="sa-card-header">
                        <div class="sa-card-header-icon"><i class="fas fa-history"></i></div>
                        <div>
                            <h3>Other Subscriptions</h3>
                            <p>Subscriptions nyingine za pharmacy hii</p>
                        </div>
                    </div>
                    <div class="sa-card-body">
                        <div class="ph-table-wrap">
                            <table class="ph-table">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Status</th>
                                        <th>Amount</th>
                                        <th>Period</th>
                                        <th style="text-align:right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($other_subs as $os):
                                        $os_status_class = $status_classes[$os['status']] ?? 'gray';
                                        $os_status_label = $status_labels[$os['status']] ?? ucfirst($os['status']);
                                    ?>
                                        <tr>
                                            <td><code style="font-size:0.76rem;"><?= e($os['invoice_number']) ?></code></td>
                                            <td><span class="ph-badge <?= $os_status_class ?>"><?= e($os_status_label) ?></span></td>
                                            <td><strong>TSh <?= number_format($os['amount']) ?></strong></td>
                                            <td style="font-size:0.78rem;">
                                                <?= date('d M Y', strtotime($os['period_start'])) ?> — <?= date('d M Y', strtotime($os['period_end'])) ?>
                                            </td>
                                            <td style="text-align:right;">
                                                <a href="<?= APP_URL ?>/super-admin/subscription-view.php?id=<?= (int)$os['id'] ?>"
                                                   class="link-btn">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ============================================================
                 DELETE SECTION — chini ya ukurasa
                 ============================================================ -->
            <div class="delete-section">
                <div class="delete-section-info">
                    <div class="delete-section-icon"><i class="fas fa-triangle-exclamation"></i></div>
                    <div>
                        <h4>Delete Subscription</h4>
                        <p>
                            Futa subscription hii peke yake. <strong>Pharmacy haitafutwa</strong> — itabaki kwenye mfumo.
                            Kama pharmacy haina subscription nyingine yoyote na ilikuwa <code>active</code>, itarudi kuwa <code>trial</code>.
                        </p>
                    </div>
                </div>
                <button type="button" class="sa-btn sa-btn-danger" onclick="openDeleteModal()">
                    <i class="fas fa-trash"></i> Delete Subscription
                </button>
            </div>

            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

    <!-- ============================================================
         DELETE MODAL
         ============================================================ -->
    <div class="sa-modal-backdrop" id="deleteModal">
        <div class="sa-modal">
            <div class="sa-modal-icon">
                <i class="fas fa-trash-alt"></i>
            </div>
            <div class="sa-modal-body">
                <h3 class="sa-modal-title">Delete Subscription?</h3>
                <p class="sa-modal-message">
                    You are about to permanently delete:
                    <strong><?= e($subscription['invoice_number']) ?> — <?= e($subscription['pharmacy_name'] ?? 'Unknown') ?></strong>
                </p>
                <div class="sa-modal-warning">
                    <i class="fas fa-info-circle"></i>
                    <span>
                        <strong>Pharmacy haitafutwa.</strong> Subscription hii peke yake itafutwa.
                        Kama pharmacy haina subscription nyingine, itarudi kuwa <code>trial</code>.
                    </span>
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
    <form id="deleteForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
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

        // Delete modal
        function openDeleteModal() {
            document.getElementById('deleteModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            document.body.style.overflow = '';
        }
        function confirmDelete() {
            document.getElementById('deleteForm').submit();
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