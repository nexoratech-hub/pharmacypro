<?php
// ================================================================
// FILE: super-admin/subscriptions.php
// GREEN THEME (#05472A) + Dark Mode + Manual Subscription Flow
// ✅ Dropdown ya pharmacies + package selector kwa kila pharmacy
// ✅ Default package = plan aliyojaza wakati wa kuregister
// ✅ billing_cycle inalingana moja kwa moja na plan (hakuna mapping)
// ✅ View subscription (subscription-view.php)
// ✅ Edit subscription (modal)
// ✅ Mark Paid / Cancel actions
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Subscriptions';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// Allowed billing cycles (sawa na subscription_plans.billing_cycle)
$allowed_cycles = ['monthly', 'quarterly', 'semi_annual', 'annual'];

// Cycle labels kwa display
$cycle_labels = [
    'monthly'     => 'Monthly',
    'quarterly'   => '3 Months',
    'semi_annual' => '6 Months',
    'annual'      => 'Annual',
];

// Period days kwa kila cycle
$cycle_period_days = [
    'monthly'     => 30,
    'quarterly'   => 90,
    'semi_annual' => 180,
    'annual'      => 365,
];

// ── Handle POST actions ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/subscriptions.php');
    }

    $action = post('action', '');
    $id     = (int) post('id', 0);

    // ============================================================
    // ACTION: CREATE SUBSCRIPTION
    // ============================================================
    if ($action === 'create_subscription') {
        $pharmacy_id = (int) post('pharmacy_id', 0);
        $plan_id     = (int) post('plan_id', 0);
        $amount_raw  = post('amount', '0');
        $amount      = (float) str_replace([',', ' '], '', $amount_raw);
        $status      = post('status', 'pending');
        $notes       = trim(post('notes', ''));

        if (!in_array($status, ['pending', 'paid'], true)) $status = 'pending';

        if ($pharmacy_id <= 0) {
            $_SESSION['flash_error'] = 'Please select a pharmacy.';
            redirect(APP_URL . '/super-admin/subscriptions.php');
        }

        $pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);
        if (!$pharmacy) {
            $_SESSION['flash_error'] = 'Pharmacy not found.';
            redirect(APP_URL . '/super-admin/subscriptions.php');
        }

        if ($plan_id <= 0) {
            $_SESSION['flash_error'] = 'Please select a subscription plan.';
            redirect(APP_URL . '/super-admin/subscriptions.php');
        }

        $plan = DB::one("SELECT * FROM subscription_plans WHERE id = ?", [$plan_id]);
        if (!$plan) {
            $_SESSION['flash_error'] = 'Subscription plan not found.';
            redirect(APP_URL . '/super-admin/subscriptions.php');
        }

        if ($amount <= 0) $amount = (float)$plan['price'];

        // billing_cycle — inalingana moja kwa moja na plan
        $cycle = $plan['billing_cycle'] ?? 'monthly';
        if (!in_array($cycle, $allowed_cycles, true)) $cycle = 'monthly';

        $period_days = $cycle_period_days[$cycle] ?? 30;

        $period_start = date('Y-m-d H:i:s');
        $period_end   = date('Y-m-d H:i:s', strtotime("+{$period_days} days"));

        // billing_cycle ya subscription = ile ya plan (hakuna mapping)
        $sub_billing_cycle = $cycle;

        try {
            DB::conn()->beginTransaction();

            $invoice = 'INV-' . date('Ymd') . '-' . str_pad((string)$pharmacy_id, 4, '0', STR_PAD_LEFT);
            $exists = DB::one("SELECT id FROM subscriptions WHERE invoice_number = ?", [$invoice]);
            if ($exists) $invoice .= '-' . substr(uniqid(), -4);

            DB::run("
                INSERT INTO subscriptions
                (pharmacy_id, plan_id, invoice_number, billing_cycle, amount, status,
                 period_start, period_end, paid_at, verified_by, notes,
                 created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ", [
                $pharmacy_id,
                $plan_id,
                $invoice,
                $sub_billing_cycle,
                $amount,
                $status,
                $period_start,
                $period_end,
                $status === 'paid' ? date('Y-m-d H:i:s') : null,
                $status === 'paid' ? (int)$current_user['id'] : null,
                $notes ?: null,
            ]);

            // Kama paid → activate pharmacy + assign modules
            if ($status === 'paid') {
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
                ", [$plan_id, $period_start, $period_end, $amount, $pharmacy_id]);

                $existing_modules = DB::one(
                    "SELECT COUNT(*) AS cnt FROM pharmacy_modules WHERE pharmacy_id = ?",
                    [$pharmacy_id]
                );
                if ((int)($existing_modules['cnt'] ?? 0) === 0) {
                    $plan_modules = DB::all(
                        "SELECT module_id FROM plan_modules WHERE plan_id = ? AND is_enabled = 1",
                        [$plan_id]
                    );
                    if (empty($plan_modules)) {
                        $plan_modules = DB::all("SELECT id AS module_id FROM modules ORDER BY sort_order ASC");
                    }
                    $trial_days = (int)($plan['trial_days'] ?? 14);
                    if ($trial_days <= 0) $trial_days = 14;
                    $trial_ends = date('Y-m-d H:i:s', strtotime("+{$trial_days} days"));
                    foreach ($plan_modules as $pm) {
                        DB::run("
                            INSERT INTO pharmacy_modules
                            (pharmacy_id, module_id, is_enabled, enabled_at, trial_ends_at, enabled_by, created_at, updated_at)
                            VALUES (?, ?, 1, NOW(), ?, ?, NOW(), NOW())
                        ", [$pharmacy_id, (int)$pm['module_id'], $trial_ends, (int)$current_user['id']]);
                    }
                }
            }

            DB::conn()->commit();
            $_SESSION['flash_success'] = "Subscription {$invoice} created for {$pharmacy['pharmacy_name']}"
                . ($status === 'paid' ? ' and pharmacy activated.' : ' (pending).');

        } catch (Exception $e) {
            if (DB::conn()->inTransaction()) DB::conn()->rollBack();
            error_log("Create subscription error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to create subscription: ' . $e->getMessage();
        }

        redirect(APP_URL . '/super-admin/subscriptions.php');
    }

    // ============================================================
    // ACTION: EDIT SUBSCRIPTION
    // ============================================================
    if ($action === 'edit_subscription' && $id > 0) {
        $plan_id    = (int) post('plan_id', 0);
        $amount_raw = post('amount', '0');
        $amount     = (float) str_replace([',', ' '], '', $amount_raw);
        $status     = post('status', 'pending');
        $period_start = trim(post('period_start', ''));
        $period_end   = trim(post('period_end', ''));
        $notes      = trim(post('notes', ''));

        $allowed_statuses = ['pending', 'paid', 'failed', 'cancelled', 'refunded'];
        if (!in_array($status, $allowed_statuses, true)) {
            $_SESSION['flash_error'] = 'Invalid status.';
            redirect(APP_URL . '/super-admin/subscriptions.php');
        }

        $sub = DB::one("SELECT * FROM subscriptions WHERE id = ?", [$id]);
        if (!$sub) {
            $_SESSION['flash_error'] = 'Subscription not found.';
            redirect(APP_URL . '/super-admin/subscriptions.php');
        }

        if ($plan_id <= 0) $plan_id = (int)$sub['plan_id'];
        $plan = DB::one("SELECT * FROM subscription_plans WHERE id = ?", [$plan_id]);
        if (!$plan) {
            $_SESSION['flash_error'] = 'Subscription plan not found.';
            redirect(APP_URL . '/super-admin/subscriptions.php');
        }

        // Period: kama hayakuwekwa, tumia zilizopo
        if ($period_start === '') $period_start = $sub['period_start'];
        if ($period_end === '')   $period_end   = $sub['period_end'];

        // billing_cycle — inalingana moja kwa moja na plan
        $cycle = $plan['billing_cycle'] ?? 'monthly';
        if (!in_array($cycle, $allowed_cycles, true)) $cycle = 'monthly';

        $period_days = $cycle_period_days[$cycle] ?? 30;

        // Kama user hakuweka period_end, hesabu kutoka period_start
        if (trim(post('period_end', '')) === '') {
            $period_end = date('Y-m-d H:i:s', strtotime($period_start . " +{$period_days} days"));
        }

        // billing_cycle ya subscription = ile ya plan (hakuna mapping)
        $sub_billing_cycle = $cycle;

        if ($amount <= 0) $amount = (float)$plan['price'];

        try {
            DB::conn()->beginTransaction();

            $was_paid = ($sub['status'] === 'paid');

            DB::run("
                UPDATE subscriptions
                SET plan_id = ?, billing_cycle = ?, amount = ?, status = ?,
                    period_start = ?, period_end = ?, notes = ?,
                    paid_at = CASE WHEN ? = 'paid' AND paid_at IS NULL THEN NOW() ELSE paid_at END,
                    verified_by = CASE WHEN ? = 'paid' THEN ? ELSE verified_by END,
                    updated_at = NOW()
                WHERE id = ?
            ", [
                $plan_id, $sub_billing_cycle, $amount, $status,
                $period_start, $period_end, $notes ?: null,
                $status, $status, (int)$current_user['id'], $id,
            ]);

            // Kama status imebadilika kuwa paid (na ilikuwa pending), activate pharmacy
            if ($status === 'paid' && !$was_paid) {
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
                ", [$plan_id, $period_start, $period_end, $amount, $sub['pharmacy_id']]);
            }

            DB::conn()->commit();
            $_SESSION['flash_success'] = 'Subscription updated successfully.';

        } catch (Exception $e) {
            if (DB::conn()->inTransaction()) DB::conn()->rollBack();
            error_log("Edit subscription error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to update subscription: ' . $e->getMessage();
        }

        redirect(APP_URL . '/super-admin/subscriptions.php');
    }

    // ============================================================
    // ACTION: MARK AS PAID
    // ============================================================
    if ($action === 'mark_paid' && $id > 0) {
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
            $_SESSION['flash_success'] = 'Subscription marked as paid. Pharmacy activated.';
        } catch (Exception $e) {
            if (DB::conn()->inTransaction()) DB::conn()->rollBack();
            error_log("Mark paid error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to update subscription.';
        }

        redirect(APP_URL . '/super-admin/subscriptions.php');
    }

    // ============================================================
    // ACTION: CANCEL
    // ============================================================
    if ($action === 'cancel' && $id > 0) {
        try {
            DB::run("UPDATE subscriptions SET status = 'cancelled', updated_at = NOW() WHERE id = ?", [$id]);
            $_SESSION['flash_success'] = 'Subscription cancelled.';
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to cancel subscription.';
        }

        redirect(APP_URL . '/super-admin/subscriptions.php');
    }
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
    $where[] = "(p.pharmacy_name LIKE ? OR p.pharmacy_code LIKE ? OR s.invoice_number LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// ── Fetch subscriptions ────────────────────────────────────
$subscriptions = DB::all("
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

// ── Pharmacies + Plans kwa dropdown ────────────────────────
$all_pharmacies = DB::all("
    SELECT id, pharmacy_code, pharmacy_name, email, phone, status, subscription_plan_id
    FROM pharmacies
    ORDER BY pharmacy_name ASC
");

$all_plans = DB::all("
    SELECT id, plan_name, plan_code, billing_cycle, price, trial_days
    FROM subscription_plans
    WHERE is_active = 1
    ORDER BY price ASC
");

// ── Stats ──────────────────────────────────────────────────
$total_subs    = count($subscriptions);
$paid_subs     = 0;
$pending_subs  = 0;
$total_revenue = 0;

foreach ($subscriptions as $s) {
    if ($s['status'] === 'paid') {
        $paid_subs++;
        $total_revenue += (float)$s['amount'];
    }
    if ($s['status'] === 'pending') $pending_subs++;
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

        /* ---- MINI STATS ---- */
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

        /* ---- TABLE HEADER ---- */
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
        .sa-table-filters { display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; }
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
        .sa-filter-input:focus,
        .sa-filter-select:focus {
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
        .sa-table-wrap {
            overflow-x: auto;
            width: 100%;
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
        }
        .sa-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
            min-width: 900px;
        }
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

        .sa-table tbody tr:nth-child(odd) { background: var(--row-odd); }
        .sa-table tbody tr:nth-child(even) { background: var(--row-even); }
        .sa-table tbody tr { transition: all 0.2s ease; }
        .sa-table tbody tr:hover { background: var(--row-hover); }

        /* ---- CELLS ---- */
        .sa-invoice-code {
            font-family: 'Courier New', monospace;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-primary);
            background: var(--slate-100);
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            display: inline-block;
            white-space: nowrap;
        }

        .sa-pharmacy-info strong { display: block; color: var(--text-primary); font-weight: 700; font-size: 0.85rem; white-space: nowrap; }
        .sa-pharmacy-info small { color: var(--text-secondary); font-size: 0.7rem; font-family: 'Courier New', monospace; font-weight: 600; white-space: nowrap; }

        .sa-amount { font-size: 0.92rem; font-weight: 800; color: var(--text-primary); white-space: nowrap; }

        .sa-period { font-size: 0.78rem; color: var(--text-secondary); display: flex; flex-direction: column; gap: 0.15rem; white-space: nowrap; }
        .sa-period i { color: var(--text-muted); font-size: 0.7rem; margin-right: 0.25rem; }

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
        .sa-status-dot { width: 6px; height: 6px; border-radius: 50%; }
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

        /* ---- ACTIONS ---- */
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

        .sa-action-btn.pay { background: #10B981; color: #fff; }
        .sa-action-btn.pay:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(16, 185, 129, 0.5); }

        .sa-action-btn.cancel { background: #F59E0B; color: #fff; }
        .sa-action-btn.cancel:hover { background: #D97706; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(245, 158, 11, 0.5); }

        .sa-action-btn.view { background: var(--primary); color: #fff; }
        .sa-action-btn.view:hover { background: var(--primary-dk); transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(5, 71, 42, 0.5); }

        .sa-action-btn.edit { background: #3B82F6; color: #fff; }
        .sa-action-btn.edit:hover { background: #2563EB; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(59, 130, 246, 0.5); }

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
        .sa-empty p { color: var(--text-secondary); font-size: 0.82rem; margin: 0 0 1.25rem; }

        /* ============================================================
           DROPDOWN — New Subscription
           ============================================================ */
        .sa-dropdown { position: relative; }
        .sa-dropdown-toggle {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.65rem 1.1rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            background: #05472A;
            color: #fff;
            box-shadow: 0 4px 12px -2px rgba(5, 71, 42, 0.5);
            transition: all 0.2s ease;
            font-family: inherit;
            white-space: nowrap;
        }
        .sa-dropdown-toggle:hover { background: #043D24; transform: translateY(-2px); }
        .sa-dropdown-toggle .caret { font-size: 0.7rem; transition: transform 0.2s ease; }
        .sa-dropdown.open .sa-dropdown-toggle .caret { transform: rotate(180deg); }

        .sa-dropdown-menu {
            position: absolute;
            top: calc(100% + 0.5rem);
            right: 0;
            min-width: 360px;
            max-width: 420px;
            max-height: 480px;
            overflow-y: auto;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 12px 32px -8px rgba(15, 23, 42, 0.25);
            z-index: 100;
            display: none;
            animation: dropIn 0.2s ease;
        }
        .sa-dropdown.open .sa-dropdown-menu { display: block; }
        @keyframes dropIn {
            from { opacity: 0; transform: translateY(-6px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .sa-dropdown-header {
            padding: 0.75rem 1rem;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .sa-dropdown-header i { color: var(--primary); font-size: 0.7rem; }
        body.dark-mode .sa-dropdown-header i { color: var(--primary-lt); }

        .sa-dropdown-search { padding: 0.5rem 0.75rem; border-bottom: 1px solid var(--border-color); }
        .sa-dropdown-search input {
            width: 100%;
            height: 36px;
            padding: 0 10px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 0.8rem;
            outline: none;
            font-family: inherit;
        }
        .sa-dropdown-search input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .sa-dropdown-search input:focus {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }

        .sa-dropdown-list { max-height: 360px; overflow-y: auto; }
        .sa-dropdown-list::-webkit-scrollbar { width: 6px; }
        .sa-dropdown-list::-webkit-scrollbar-thumb { background: var(--slate-300); border-radius: 3px; }

        .sa-dropdown-item {
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--border-color);
            transition: background 0.15s ease;
            background: transparent;
        }
        .sa-dropdown-item:last-child { border-bottom: none; }
        .sa-dropdown-item:hover { background: var(--green-50); }
        body.dark-mode .sa-dropdown-item:hover { background: rgba(16, 185, 129, 0.15); }

        .sa-dropdown-item-top {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }
        .sa-dropdown-item-avatar {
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
        }
        .sa-dropdown-item-info { flex: 1; min-width: 0; }
        .sa-dropdown-item-name {
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sa-dropdown-item-meta {
            font-size: 0.68rem;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 0.35rem;
            margin-top: 2px;
        }
        .sa-dropdown-item-meta code {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--text-secondary);
        }
        .sa-dropdown-item-meta .status-dot {
            width: 5px; height: 5px;
            border-radius: 50%;
            display: inline-block;
        }
        .sa-dropdown-item-meta .status-dot.active    { background: #10B981; }
        .sa-dropdown-item-meta .status-dot.trial     { background: #F59E0B; }
        .sa-dropdown-item-meta .status-dot.expired   { background: #EF4444; }
        .sa-dropdown-item-meta .status-dot.suspended { background: #94A3B8; }

        /* Package selector + Go button */
        .sa-dropdown-item-package {
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .sa-dropdown-package-select {
            flex: 1;
            height: 34px;
            padding: 0 8px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--bg-card);
            color: var(--text-primary);
            font-size: 0.78rem;
            font-family: inherit;
            outline: none;
            cursor: pointer;
            min-width: 0;
        }
        .sa-dropdown-package-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .sa-dropdown-package-select:focus {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
        }

        .sa-dropdown-go-btn {
            height: 34px;
            padding: 0 0.85rem;
            border-radius: 8px;
            border: none;
            background: #05472A;
            color: #fff;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: all 0.2s ease;
            font-family: inherit;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .sa-dropdown-go-btn:hover {
            background: #043D24;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px -2px rgba(5, 71, 42, 0.5);
        }

        .sa-dropdown-empty {
            padding: 1.5rem 1rem;
            text-align: center;
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        .sa-dropdown-empty i {
            font-size: 1.5rem;
            color: var(--text-muted);
            display: block;
            margin-bottom: 0.4rem;
        }

        /* ============================================================
           MODAL — Create / Edit Subscription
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
            max-width: 560px;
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
        .sa-modal-close:hover { background: rgba(255, 255, 255, 0.3); }

        .sa-modal-body { padding: 1.25rem; }

        .sa-modal-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid var(--border-color);
            background: var(--slate-100);
            display: flex;
            justify-content: flex-end;
            gap: 0.65rem;
        }

        .sa-modal-pharmacy {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.85rem 1rem;
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-radius: 11px;
            margin-bottom: 1.15rem;
        }
        .sa-modal-pharmacy-avatar {
            width: 44px; height: 44px;
            border-radius: 11px;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-modal-pharmacy-info strong { display: block; font-size: 0.88rem; font-weight: 700; color: var(--text-primary); }
        .sa-modal-pharmacy-info small { font-size: 0.72rem; color: var(--text-secondary); font-family: 'Courier New', monospace; font-weight: 600; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        .form-field { display: flex; flex-direction: column; gap: 0.35rem; }
        .form-field.full { grid-column: 1 / -1; }
        .form-field label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .form-field label i { color: var(--primary); font-size: 0.7rem; }
        body.dark-mode .form-field label i { color: var(--primary-lt); }
        .form-field label .required { color: var(--red-500); }

        .form-input, .form-select, .form-textarea {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 0.85rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
        }
        .form-textarea { height: auto; min-height: 70px; padding: 10px 12px; resize: vertical; }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            background: var(--input-bg-focus);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .form-input:focus,
        body.dark-mode .form-select:focus,
        body.dark-mode .form-textarea:focus {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
        }
        .form-help { font-size: 0.72rem; color: var(--text-secondary); margin-top: 2px; }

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
            .sa-filter-select,
            .sa-filter-input { flex: 1; min-width: 0; }
        }
        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .sa-table-header { flex-direction: column; align-items: stretch; }
            .sa-table-filters { justify-content: space-between; }
            .form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 575.98px) {
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-action-btn { width: 32px; height: 32px; font-size: 0.74rem; }
            .sa-action-btn::after { display: none; }
            .sa-table th,
            .sa-table td { padding: 0.75rem 0.65rem; font-size: 0.8rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .sa-page-header-actions { width: 100%; }
            .sa-dropdown { width: 100%; }
            .sa-dropdown-toggle { width: 100%; justify-content: center; }
            .sa-dropdown-menu {
                left: 0;
                right: auto;
                width: 100%;
                max-width: 100%;
                min-width: 0;
            }
            .sa-modal-footer { flex-direction: column-reverse; }
            .sa-modal-footer .sa-btn { width: 100%; justify-content: center; }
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
                    <h1><i class="fas fa-rotate"></i> Subscriptions</h1>
                    <p>Manage pharmacy subscriptions and manual payments (Lipa Namba).</p>
                </div>
                <div class="sa-page-header-actions">
                    <!-- DROPDOWN: New Subscription -->
                    <div class="sa-dropdown" id="newSubDropdown">
                        <button type="button" class="sa-dropdown-toggle" onclick="toggleNewSubDropdown(event)">
                            <i class="fas fa-plus"></i>
                            New Subscription
                            <i class="fas fa-chevron-down caret"></i>
                        </button>

                        <div class="sa-dropdown-menu">
                            <div class="sa-dropdown-header">
                                <i class="fas fa-hand-pointer"></i>
                                Chagua pharmacy + package
                            </div>
                            <div class="sa-dropdown-search">
                                <input type="text" id="subPharmacySearch" placeholder="Tafuta jina au code..." autocomplete="off">
                            </div>
                            <div class="sa-dropdown-list" id="subPharmacyList">
                                <?php if (empty($all_pharmacies)): ?>
                                    <div class="sa-dropdown-empty">
                                        <i class="fas fa-hospital"></i>
                                        Hakuna pharmacy bado. <br>
                                        <a href="<?= APP_URL ?>/super-admin/pharmacy-add.php" class="sa-btn sa-btn-primary" style="margin-top:0.75rem;padding:0.5rem 0.9rem;font-size:0.78rem;">
                                            <i class="fas fa-plus"></i> Add Pharmacy
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($all_pharmacies as $ph):
                                        $ph_status = $ph['status'] ?? 'trial';
                                        $ph_search = strtolower($ph['pharmacy_name'] . ' ' . $ph['pharmacy_code'] . ' ' . ($ph['email'] ?? ''));
                                        $default_plan_id = (int)($ph['subscription_plan_id'] ?? 0);
                                    ?>
                                        <div class="sa-dropdown-item"
                                             data-search="<?= e($ph_search) ?>"
                                             data-id="<?= (int)$ph['id'] ?>"
                                             data-name="<?= e($ph['pharmacy_name']) ?>"
                                             data-code="<?= e($ph['pharmacy_code']) ?>"
                                             data-status="<?= e($ph_status) ?>"
                                             data-default-plan="<?= $default_plan_id ?>">

                                            <div class="sa-dropdown-item-top">
                                                <div class="sa-dropdown-item-avatar">
                                                    <?= strtoupper(substr($ph['pharmacy_name'], 0, 1)) ?>
                                                </div>
                                                <div class="sa-dropdown-item-info">
                                                    <div class="sa-dropdown-item-name"><?= e($ph['pharmacy_name']) ?></div>
                                                    <div class="sa-dropdown-item-meta">
                                                        <code><?= e($ph['pharmacy_code']) ?></code>
                                                        <span>·</span>
                                                        <span class="status-dot <?= e($ph_status) ?>"></span>
                                                        <span><?= e(ucfirst($ph_status)) ?></span>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Package selector + Go -->
                                            <div class="sa-dropdown-item-package">
                                                <select class="sa-dropdown-package-select"
                                                        onclick="event.stopPropagation()"
                                                        onchange="onPackageSelectChange(this)">
                                                    <option value="">— Chagua package —</option>
                                                    <?php foreach ($all_plans as $p):
                                                        $cycle_label = $cycle_labels[$p['billing_cycle']] ?? ucfirst($p['billing_cycle']);
                                                    ?>
                                                        <option value="<?= (int)$p['id'] ?>"
                                                                data-price="<?= (float)$p['price'] ?>"
                                                                data-cycle="<?= e($p['billing_cycle']) ?>"
                                                                <?= $default_plan_id === (int)$p['id'] ? 'selected' : '' ?>>
                                                            <?= e($p['plan_name']) ?> — TSh <?= number_format($p['price']) ?> / <?= e($cycle_label) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="button"
                                                        class="sa-dropdown-go-btn"
                                                        onclick="proceedToCreate(this)">
                                                    <i class="fas fa-arrow-right"></i>
                                                    Go
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="sa-dropdown-empty" id="subPharmacyNoResults" style="display:none;">
                                        <i class="fas fa-search"></i>
                                        Hakuna pharmacy inayolingana.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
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
                    <div class="sa-mini-icon blue"><i class="fas fa-file-invoice"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_subs) ?></div>
                        <div class="sa-mini-label">Total</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-circle-check"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($paid_subs) ?></div>
                        <div class="sa-mini-label">Paid</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-clock"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($pending_subs) ?></div>
                        <div class="sa-mini-label">Pending</div>
                    </div>
                </div>
                <div class="sa-mini-card">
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
                        <div class="sa-table-title-icon"><i class="fas fa-rotate"></i></div>
                        <div>
                            <h3>All Subscriptions</h3>
                            <p><?= number_format($total_subs) ?> subscriptions found</p>
                        </div>
                    </div>
                    <form method="get" class="sa-table-filters">
                        <select name="status" class="sa-filter-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="pending"   <?= $status_filter === 'pending'   ? 'selected' : '' ?>>Pending</option>
                            <option value="paid"      <?= $status_filter === 'paid'      ? 'selected' : '' ?>>Paid</option>
                            <option value="failed"    <?= $status_filter === 'failed'    ? 'selected' : '' ?>>Failed</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            <option value="refunded"  <?= $status_filter === 'refunded'  ? 'selected' : '' ?>>Refunded</option>
                        </select>
                        <input type="text" name="search" class="sa-filter-input" placeholder="Search invoice or pharmacy..." value="<?= e($search_filter) ?>">
                        <button type="submit" class="sa-filter-btn">
                            <i class="fas fa-search"></i>
                        </button>
                        <?php if ($status_filter || $search_filter): ?>
                            <a href="<?= APP_URL ?>/super-admin/subscriptions.php" class="sa-filter-btn clear">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if (empty($subscriptions)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-rotate"></i></div>
                        <h4>No subscriptions yet</h4>
                        <p>Chagua pharmacy na package kwenye "New Subscription" juu ili kuunda subscription ya kwanza.</p>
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
                                    <th>Period</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th style="width:170px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subscriptions as $i => $s):
                                    $status = $s['status'] ?? 'pending';
                                    $status_class = [
                                        'paid'      => 'green',
                                        'pending'   => 'amber',
                                        'failed'    => 'red',
                                        'cancelled' => 'gray',
                                        'refunded'  => 'gray',
                                    ][$status] ?? 'gray';

                                    $cycle_label = $cycle_labels[$s['billing_cycle'] ?? 'monthly'] ?? ucfirst($s['billing_cycle'] ?? 'monthly');
                                ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.78rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <span class="sa-invoice-code"><?= e($s['invoice_number']) ?></span>
                                        </td>
                                        <td>
                                            <div class="sa-pharmacy-info">
                                                <strong><?= e($s['pharmacy_name'] ?? 'Unknown') ?></strong>
                                                <small><?= e($s['pharmacy_code'] ?? '—') ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span style="font-size:0.82rem;font-weight:600;color:var(--text-primary);"><?= e($s['plan_name'] ?? '—') ?></span>
                                            <?php if ($s['billing_cycle']): ?>
                                                <div style="font-size:0.7rem;color:var(--text-secondary);">/ <?= e($cycle_label) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="sa-amount">
                                                TSh <?= number_format($s['amount']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="sa-period">
                                                <span><i class="fas fa-calendar-check"></i><?= date('d M Y', strtotime($s['period_start'])) ?></span>
                                                <span><i class="fas fa-calendar-xmark"></i><?= date('d M Y', strtotime($s['period_end'])) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="sa-status-badge <?= $status_class ?>">
                                                <span class="sa-status-dot"></span>
                                                <?= e(ucfirst($status)) ?>
                                            </span>
                                        </td>
                                        <td style="font-size:0.78rem;color:var(--text-secondary);white-space:nowrap;"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                                        <td>
                                            <div class="sa-actions">
                                                <!-- VIEW SUBSCRIPTION -->
                                                <a href="<?= APP_URL ?>/super-admin/subscription-view.php?id=<?= (int)$s['id'] ?>"
                                                   class="sa-action-btn view"
                                                   title="View Subscription">
                                                    <i class="fas fa-eye"></i>
                                                </a>

                                                <!-- EDIT SUBSCRIPTION -->
                                                <button type="button"
                                                        class="sa-action-btn edit"
                                                        title="Edit Subscription"
                                                        data-id="<?= (int)$s['id'] ?>"
                                                        data-pharmacy="<?= e($s['pharmacy_name'] ?? 'Unknown') ?>"
                                                        data-code="<?= e($s['pharmacy_code'] ?? '') ?>"
                                                        data-plan-id="<?= (int)$s['plan_id'] ?>"
                                                        data-amount="<?= (float)$s['amount'] ?>"
                                                        data-status="<?= e($status) ?>"
                                                        data-period-start="<?= e($s['period_start']) ?>"
                                                        data-period-end="<?= e($s['period_end']) ?>"
                                                        data-notes="<?= e($s['notes'] ?? '') ?>"
                                                        onclick="openEditSubModal(this)">
                                                    <i class="fas fa-pen"></i>
                                                </button>

                                                <?php if ($status === 'pending'): ?>
                                                    <button type="button"
                                                            class="sa-action-btn pay"
                                                            title="Mark as Paid"
                                                            onclick="markPaid(<?= (int)$s['id'] ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>

                                                <?php if (in_array($status, ['pending', 'paid'])): ?>
                                                    <button type="button"
                                                            class="sa-action-btn cancel"
                                                            title="Cancel"
                                                            onclick="cancelSub(<?= (int)$s['id'] ?>)">
                                                        <i class="fas fa-ban"></i>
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

    <!-- ============================================================
         MODAL — Create Subscription
         ============================================================ -->
    <div class="sa-modal-backdrop" id="createSubModal">
        <div class="sa-modal">
            <form method="post" id="createSubForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_subscription">
                <input type="hidden" name="pharmacy_id" id="csPharmacyId" value="0">

                <div class="sa-modal-header">
                    <h3><i class="fas fa-plus-circle"></i> New Subscription</h3>
                    <button type="button" class="sa-modal-close" onclick="closeCreateSubModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="sa-modal-body">
                    <div class="sa-modal-pharmacy">
                        <div class="sa-modal-pharmacy-avatar" id="csPharmacyAvatar">?</div>
                        <div class="sa-modal-pharmacy-info">
                            <strong id="csPharmacyName">Pharmacy Name</strong>
                            <small id="csPharmacyCode">PHARM-XXX</small>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-field full">
                            <label><i class="fas fa-box-open"></i> Subscription Plan <span class="required">*</span></label>
                            <select name="plan_id" id="csPlanId" class="form-select" required onchange="onCreatePlanChange()">
                                <option value="">— Chagua plan —</option>
                                <?php foreach ($all_plans as $p):
                                    $cycle_label = $cycle_labels[$p['billing_cycle']] ?? ucfirst($p['billing_cycle']);
                                ?>
                                    <option value="<?= (int)$p['id'] ?>"
                                            data-price="<?= (float)$p['price'] ?>"
                                            data-cycle="<?= e($p['billing_cycle']) ?>">
                                        <?= e($p['plan_name']) ?> — TSh <?= number_format($p['price']) ?> / <?= e($cycle_label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-money-bill"></i> Amount (TSh) <span class="required">*</span></label>
                            <input type="text"
                                   name="amount"
                                   id="csAmount"
                                   class="form-input"
                                   inputmode="numeric"
                                   required
                                   placeholder="0"
                                   oninput="formatMoneyInput(this)">
                            <span class="form-help">Auto-filled kutoka plan. Unaweza kubadilisha.</span>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-toggle-on"></i> Status <span class="required">*</span></label>
                            <select name="status" id="csStatus" class="form-select" required>
                                <option value="pending">Pending (subiri malipo)</option>
                                <option value="paid">Paid (activate mara moja)</option>
                            </select>
                        </div>

                        <div class="form-field full">
                            <label><i class="fas fa-sticky-note"></i> Notes (optional)</label>
                            <textarea name="notes" id="csNotes" class="form-textarea" placeholder="Mfano: Lipa Namba ref 123456..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="sa-modal-footer">
                    <button type="button" class="sa-btn sa-btn-ghost" onclick="closeCreateSubModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="sa-btn sa-btn-primary">
                        <i class="fas fa-save"></i> Create Subscription
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ============================================================
         MODAL — Edit Subscription
         ============================================================ -->
    <div class="sa-modal-backdrop" id="editSubModal">
        <div class="sa-modal">
            <form method="post" id="editSubForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_subscription">
                <input type="hidden" name="id" id="esId" value="0">

                <div class="sa-modal-header">
                    <h3><i class="fas fa-pen"></i> Edit Subscription</h3>
                    <button type="button" class="sa-modal-close" onclick="closeEditSubModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="sa-modal-body">
                    <div class="sa-modal-pharmacy">
                        <div class="sa-modal-pharmacy-avatar" id="esPharmacyAvatar">?</div>
                        <div class="sa-modal-pharmacy-info">
                            <strong id="esPharmacyName">Pharmacy Name</strong>
                            <small id="esPharmacyCode">PHARM-XXX</small>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-field full">
                            <label><i class="fas fa-box-open"></i> Subscription Plan <span class="required">*</span></label>
                            <select name="plan_id" id="esPlanId" class="form-select" required onchange="onEditPlanChange()">
                                <option value="">— Chagua plan —</option>
                                <?php foreach ($all_plans as $p):
                                    $cycle_label = $cycle_labels[$p['billing_cycle']] ?? ucfirst($p['billing_cycle']);
                                ?>
                                    <option value="<?= (int)$p['id'] ?>"
                                            data-price="<?= (float)$p['price'] ?>"
                                            data-cycle="<?= e($p['billing_cycle']) ?>">
                                        <?= e($p['plan_name']) ?> — TSh <?= number_format($p['price']) ?> / <?= e($cycle_label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-money-bill"></i> Amount (TSh) <span class="required">*</span></label>
                            <input type="text"
                                   name="amount"
                                   id="esAmount"
                                   class="form-input"
                                   inputmode="numeric"
                                   required
                                   placeholder="0"
                                   oninput="formatMoneyInput(this)">
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-toggle-on"></i> Status <span class="required">*</span></label>
                            <select name="status" id="esStatus" class="form-select" required>
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="failed">Failed</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="refunded">Refunded</option>
                            </select>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-calendar-check"></i> Period Start <span class="required">*</span></label>
                            <input type="datetime-local" name="period_start" id="esPeriodStart" class="form-input" required>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-calendar-xmark"></i> Period End <span class="required">*</span></label>
                            <input type="datetime-local" name="period_end" id="esPeriodEnd" class="form-input" required>
                        </div>

                        <div class="form-field full">
                            <label><i class="fas fa-sticky-note"></i> Notes (optional)</label>
                            <textarea name="notes" id="esNotes" class="form-textarea" placeholder="Mfano: Lipa Namba ref 123456..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="sa-modal-footer">
                    <button type="button" class="sa-btn sa-btn-ghost" onclick="closeEditSubModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="sa-btn sa-btn-primary">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden forms -->
    <form id="markPaidForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_paid">
        <input type="hidden" name="id" id="markPaidId">
    </form>

    <form id="cancelSubForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <input type="hidden" name="id" id="cancelSubId">
    </form>

    <script>
        // ============================================================
        // SIDEBAR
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
        // MONEY FORMAT
        // ============================================================
        function formatMoneyInput(input) {
            let raw = input.value.replace(/\D/g, '');
            if (raw === '') { input.value = '0'; return; }
            raw = raw.replace(/^0+(?=\d)/, '');
            input.value = raw.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }
        function setMoneyInput(input, value) {
            const num = Math.round(Number(value) || 0);
            input.value = num.toLocaleString('en-US');
        }

        // ============================================================
        // DROPDOWN — New Subscription
        // ============================================================
        function toggleNewSubDropdown(e) {
            e.stopPropagation();
            const dd = document.getElementById('newSubDropdown');
            dd.classList.toggle('open');
            if (dd.classList.contains('open')) {
                document.getElementById('subPharmacySearch').focus();
            }
        }

        document.addEventListener('click', function(e) {
            const dd = document.getElementById('newSubDropdown');
            if (dd && !dd.contains(e.target)) {
                dd.classList.remove('open');
            }
        });

        (function() {
            const search = document.getElementById('subPharmacySearch');
            const list = document.getElementById('subPharmacyList');
            if (!search || !list) return;

            search.addEventListener('input', function() {
                const q = this.value.toLowerCase().trim();
                let visible = 0;
                list.querySelectorAll('.sa-dropdown-item').forEach(item => {
                    const hay = item.getAttribute('data-search') || '';
                    const match = q === '' || hay.includes(q);
                    item.style.display = match ? '' : 'none';
                    if (match) visible++;
                });
                const noRes = document.getElementById('subPharmacyNoResults');
                if (noRes) noRes.style.display = visible === 0 ? 'block' : 'none';
            });
        })();

        function onPackageSelectChange(sel) {
            // Just visual feedback; actual selection read on Go button
        }

        function proceedToCreate(btn) {
            const item = btn.closest('.sa-dropdown-item');
            if (!item) return;

            const pharmacyId   = parseInt(item.dataset.id, 10);
            const pharmacyName = item.dataset.name || '';
            const pharmacyCode = item.dataset.code || '';
            const sel          = item.querySelector('.sa-dropdown-package-select');
            const chosenPlan   = sel ? parseInt(sel.value || '0', 10) : 0;

            if (chosenPlan <= 0) {
                alert('Tafadhali chagua package kwanza kabla ya kuendelea.');
                if (sel) sel.focus();
                return;
            }

            // Set modal fields
            document.getElementById('csPharmacyId').value = pharmacyId;
            document.getElementById('csPharmacyName').textContent = pharmacyName;
            document.getElementById('csPharmacyCode').textContent = pharmacyCode;
            document.getElementById('csPharmacyAvatar').textContent = (pharmacyName || '?').charAt(0).toUpperCase();

            // Pre-select plan in modal
            const planSelect = document.getElementById('csPlanId');
            planSelect.value = chosenPlan;
            onCreatePlanChange();

            // Default status: pending
            document.getElementById('csStatus').value = 'pending';
            document.getElementById('csNotes').value = '';

            // Close dropdown
            document.getElementById('newSubDropdown').classList.remove('open');

            // Open modal
            document.getElementById('createSubModal').classList.add('active');
        }

        function closeCreateSubModal() {
            document.getElementById('createSubModal').classList.remove('active');
        }

        function onCreatePlanChange() {
            const sel = document.getElementById('csPlanId');
            const opt = sel.options[sel.selectedIndex];
            if (opt && opt.dataset.price !== undefined) {
                setMoneyInput(document.getElementById('csAmount'), opt.dataset.price);
            }
        }

        document.getElementById('createSubModal').addEventListener('click', function(e) {
            if (e.target === this) closeCreateSubModal();
        });

        // ============================================================
        // EDIT SUBSCRIPTION MODAL
        // ============================================================
        function toDatetimeLocal(str) {
            // "2026-12-25 14:03:00" → "2026-12-25T14:03"
            if (!str) return '';
            return str.replace(' ', 'T').substring(0, 16);
        }

        function openEditSubModal(btn) {
            const id          = btn.dataset.id;
            const pharmacy    = btn.dataset.pharmacy || '';
            const code        = btn.dataset.code || '';
            const planId      = btn.dataset.planId || '';
            const amount      = btn.dataset.amount || 0;
            const status      = btn.dataset.status || 'pending';
            const periodStart = btn.dataset.periodStart || '';
            const periodEnd   = btn.dataset.periodEnd || '';
            const notes       = btn.dataset.notes || '';

            document.getElementById('esId').value = id;
            document.getElementById('esPharmacyName').textContent = pharmacy;
            document.getElementById('esPharmacyCode').textContent = code;
            document.getElementById('esPharmacyAvatar').textContent = (pharmacy || '?').charAt(0).toUpperCase();

            document.getElementById('esPlanId').value = planId;
            setMoneyInput(document.getElementById('esAmount'), amount);
            document.getElementById('esStatus').value = status;
            document.getElementById('esPeriodStart').value = toDatetimeLocal(periodStart);
            document.getElementById('esPeriodEnd').value   = toDatetimeLocal(periodEnd);
            document.getElementById('esNotes').value = notes;

            document.getElementById('editSubModal').classList.add('active');
        }

        function closeEditSubModal() {
            document.getElementById('editSubModal').classList.remove('active');
        }

        function onEditPlanChange() {
            // Don't auto-change amount on edit (user might want to keep custom amount)
        }

        document.getElementById('editSubModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditSubModal();
        });

        // ============================================================
        // GLOBAL KEYDOWN
        // ============================================================
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCreateSubModal();
                closeEditSubModal();
                document.getElementById('newSubDropdown').classList.remove('open');
            }
        });

        // ============================================================
        // MARK AS PAID / CANCEL
        // ============================================================
        function markPaid(id) {
            if (confirm('Mark this subscription as PAID?\n\nThis will activate the pharmacy subscription.')) {
                document.getElementById('markPaidId').value = id;
                document.getElementById('markPaidForm').submit();
            }
        }

        function cancelSub(id) {
            if (confirm('Cancel this subscription?\n\nThis action cannot be undone.')) {
                document.getElementById('cancelSubId').value = id;
                document.getElementById('cancelSubForm').submit();
            }
        }
    </script>

</body>
</html>