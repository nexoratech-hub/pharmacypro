<?php
// ================================================================
// FILE: admin/subscription-request.php
// Request Subscription Upgrade — GREEN THEME + DARK MODE
// ✅ Plan details (kutoka ?plan=X)
// ✅ Payment instructions
// ✅ Request form (payment method, reference, notes)
// ✅ Existing pending request check
// ✅ exit; baada ya kila redirect() — FIX undefined array key
// ✅ Defensive guard: $plan guaranteed non-null before rendering
// ✅ Title: "Request Upgrade" tu (bila jina la plan)
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Request Upgrade';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$errors = [];

// ── Helper: redirect + exit ────────────────────────────────
function sr_redirect(string $url): void {
    if (function_exists('redirect')) {
        redirect($url);
    } else {
        header('Location: ' . $url);
    }
    exit;
}

// ── Get plan ID ────────────────────────────────────────────
$plan_id = (int) ($_GET['plan'] ?? 0);
if ($plan_id <= 0) {
    $_SESSION['flash_error'] = 'Invalid plan selected. Please choose a plan first.';
    sr_redirect(APP_URL . '/admin/subscription.php');
}

// ── Fetch plan ─────────────────────────────────────────────
$plan = DB::one("SELECT * FROM subscription_plans WHERE id = ? AND is_active = 1", [$plan_id]);
if (!$plan || !is_array($plan) || empty($plan['id'])) {
    $_SESSION['flash_error'] = 'Plan not found or inactive.';
    sr_redirect(APP_URL . '/admin/subscription.php');
}

// ── Fetch pharmacy ─────────────────────────────────────────
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);
if (!$pharmacy || !is_array($pharmacy)) {
    $_SESSION['flash_error'] = 'Pharmacy not found.';
    sr_redirect(APP_URL . '/admin/index.php');
}
$pharmacy_name = $pharmacy['pharmacy_name'] ?? $pharmacy_name;

// ── Current plan ───────────────────────────────────────────
$current_plan = null;
if (!empty($pharmacy['subscription_plan_id'])) {
    $current_plan = DB::one("SELECT * FROM subscription_plans WHERE id = ?", [$pharmacy['subscription_plan_id']]);
}

// ── Same plan? ─────────────────────────────────────────────
$is_same_plan = ($current_plan && (int)$current_plan['id'] === (int)$plan['id']);

// ── Existing pending request ───────────────────────────────
$pending_request = DB::one("
    SELECT * FROM subscriptions
    WHERE pharmacy_id = ? AND plan_id = ? AND status = 'pending'
    ORDER BY created_at DESC
    LIMIT 1
", [$pharmacy_id, $plan_id]);

// ── Billing cycle labels ───────────────────────────────────
$cycle_labels = [
    'monthly'     => 'Monthly',
    'quarterly'   => '3 Months',
    'semi_annual' => '6 Months',
    'annual'      => 'Annual',
];
$cycle_label = $cycle_labels[$plan['billing_cycle'] ?? 'monthly'] ?? ucfirst($plan['billing_cycle'] ?? 'monthly');

// ── Payment methods ────────────────────────────────────────
$payment_methods = [
    'mobile_money' => [
        'label' => 'Mobile Money',
        'icon' => 'fa-mobile-screen-button',
        'desc' => 'M-Pesa, Tigo Pesa, Airtel Money',
    ],
    'bank_transfer' => [
        'label' => 'Bank Transfer',
        'icon' => 'fa-building-columns',
        'desc' => 'NMB, CRDB, NBC',
    ],
    'cash' => [
        'label' => 'Cash',
        'icon' => 'fa-money-bill',
        'desc' => 'Pay at our office',
    ],
];

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid. Please try again.';
    } else {
        $action = post('action', '');

        if ($action === 'request_upgrade') {
            $payment_method    = trim((string)post('payment_method', ''));
            $payment_reference = trim((string)post('payment_reference', ''));
            $notes             = trim((string)post('notes', ''));

            if ($payment_method === '') {
                $errors[] = 'Please select a payment method.';
            } elseif (!array_key_exists($payment_method, $payment_methods)) {
                $errors[] = 'Invalid payment method.';
            }

            if ($payment_reference === '') {
                $errors[] = 'Payment reference is required.';
            } elseif (strlen($payment_reference) < 4) {
                $errors[] = 'Payment reference must be at least 4 characters.';
            }

            if (empty($errors)) {
                try {
                    DB::beginTransaction();

                    $invoice = 'INV-' . date('Ymd') . '-' . str_pad((string)$pharmacy_id, 4, '0', STR_PAD_LEFT);
                    $inv_exists = DB::one("SELECT id FROM subscriptions WHERE invoice_number = ?", [$invoice]);
                    if ($inv_exists) {
                        $invoice .= '-' . substr(uniqid(), -4);
                    }

                    $period_days_map = [
                        'monthly'     => 30,
                        'quarterly'   => 90,
                        'semi_annual' => 180,
                        'annual'      => 365,
                    ];
                    $period_days  = $period_days_map[$plan['billing_cycle'] ?? 'monthly'] ?? 30;
                    $period_start = date('Y-m-d H:i:s');
                    $period_end   = date('Y-m-d H:i:s', strtotime("+{$period_days} days"));

                    DB::run("
                        INSERT INTO subscriptions
                        (pharmacy_id, plan_id, invoice_number, billing_cycle, amount, status,
                         payment_method, payment_reference, period_start, period_end,
                         notes, created_at, updated_at)
                        VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, NOW(), NOW())
                    ", [
                        $pharmacy_id,
                        $plan_id,
                        $invoice,
                        $plan['billing_cycle'] ?? 'monthly',
                        (float)($plan['price'] ?? 0),
                        $payment_method,
                        $payment_reference,
                        $period_start,
                        $period_end,
                        $notes !== '' ? $notes : null,
                    ]);

                    DB::commit();

                    $_SESSION['flash_success'] = "Request submitted! Invoice <strong>{$invoice}</strong>. Our team will verify your payment and activate your plan soon.";
                    sr_redirect(APP_URL . '/admin/subscription.php');

                } catch (Throwable $e) {
                    try { DB::rollBack(); } catch (Throwable $ignored) {}
                    error_log("Request upgrade error: " . $e->getMessage());
                    $errors[] = 'Failed to submit request: ' . $e->getMessage();
                }
            }
        }
    }
}

// ── Old values ─────────────────────────────────────────────
$old_method    = $_POST['payment_method'] ?? '';
$old_reference = $_POST['payment_reference'] ?? '';
$old_notes     = $_POST['notes'] ?? '';

// ── Defensive defaults ─────────────────────────────────────
$plan_name      = $plan['plan_name']      ?? 'Plan';
$plan_code      = $plan['plan_code']      ?? '—';
$plan_price     = (float)($plan['price']  ?? 0);
$plan_cycle     = $plan['billing_cycle']  ?? 'monthly';
$plan_employees = (int)($plan['max_employees'] ?? 0);
$plan_products  = (int)($plan['max_products']  ?? 0);
$plan_branches  = (int)($plan['max_branches']  ?? 0);
$plan_trial     = (int)($plan['trial_days']    ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Upgrade — <?= e($pharmacy_name) ?></title>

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
        .sa-content { padding:1.75rem; max-width:1200px; margin:0 auto; width:100%; }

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
        .sa-btn-primary:disabled {
            opacity:0.5; cursor:not-allowed; box-shadow:none;
        }
        .sa-btn-ghost {
            background:var(--bg-card); color:var(--text-primary);
            border:1px solid var(--border-color);
        }
        .sa-btn-ghost:hover {
            border-color:var(--green-300); background:var(--green-50);
            color:var(--green-700);
        }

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
            width:60px; height:60px;
            border-radius:16px;
            background:rgba(255,255,255,0.2);
            border:2px solid rgba(255,255,255,0.35);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.4rem;
            color:#fff;
            flex-shrink:0;
            backdrop-filter:blur(10px);
        }
        .hero-text h1 {
            font-size:1.4rem;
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
        .sa-card-header.payment { background:linear-gradient(135deg, #F59E0B 0%, #D97706 100%); }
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

        /* PLAN DETAILS */
        .plan-detail-grid {
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:0.85rem;
        }
        @media (max-width:575.98px) {
            .plan-detail-grid { grid-template-columns:1fr; }
        }
        .plan-detail-item {
            display:flex;
            align-items:center;
            gap:0.75rem;
            padding:0.75rem 0.9rem;
            background:var(--slate-50);
            border-radius:10px;
        }
        body.dark-mode .plan-detail-item { background:#0F172A; }
        .plan-detail-icon {
            width:36px; height:36px;
            border-radius:9px;
            background:var(--green-50);
            color:var(--primary);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.85rem;
            flex-shrink:0;
        }
        body.dark-mode .plan-detail-icon { color:#6EE7B7; }
        .plan-detail-body { min-width:0; flex:1; }
        .plan-detail-label {
            font-size:0.65rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.04em;
            color:var(--text-secondary);
            margin-bottom:0.15rem;
        }
        .plan-detail-value {
            font-size:0.88rem;
            font-weight:700;
            color:var(--text-primary);
        }

        /* PRICE BOX */
        .price-box {
            background:linear-gradient(135deg, var(--green-50) 0%, var(--bg-card) 100%);
            border:2px solid var(--green-200);
            border-radius:14px;
            padding:1.25rem;
            text-align:center;
            margin-bottom:1rem;
        }
        body.dark-mode .price-box {
            background:linear-gradient(135deg, rgba(16,185,129,0.1) 0%, var(--bg-card) 100%);
            border-color:rgba(16,185,129,0.3);
        }
        .price-box-label {
            font-size:0.72rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.05em;
            color:var(--text-secondary);
            margin-bottom:0.35rem;
        }
        .price-box-amount {
            font-size:2rem;
            font-weight:900;
            color:var(--primary);
            letter-spacing:-0.02em;
            line-height:1.1;
        }
        body.dark-mode .price-box-amount { color:#6EE7B7; }
        .price-box-cycle {
            font-size:0.78rem;
            color:var(--text-secondary);
            font-weight:600;
            margin-top:0.25rem;
        }

        /* PAYMENT METHODS */
        .payment-methods-grid {
            display:grid;
            grid-template-columns:repeat(3, 1fr);
            gap:0.75rem;
        }
        @media (max-width:767.98px) {
            .payment-methods-grid { grid-template-columns:1fr; }
        }
        .payment-method-card {
            position:relative;
            cursor:pointer;
            border:2px solid var(--border-color);
            border-radius:12px;
            padding:1rem 0.85rem;
            text-align:center;
            transition:all 0.25s cubic-bezier(0.16,1,0.3,1);
            background:var(--bg-card);
        }
        .payment-method-card:hover {
            border-color:var(--green-300);
            transform:translateY(-2px);
            box-shadow:0 8px 20px rgba(5,71,42,0.1);
        }
        .payment-method-card.selected {
            border-color:var(--primary);
            background:var(--green-50);
            box-shadow:0 0 0 3px rgba(5,71,42,0.15);
        }
        body.dark-mode .payment-method-card.selected {
            border-color:var(--primary-lt);
            background:rgba(16,185,129,0.1);
            box-shadow:0 0 0 3px rgba(16,185,129,0.2);
        }
        .payment-method-card input {
            position:absolute;
            opacity:0;
            pointer-events:none;
        }
        .payment-method-icon {
            width:44px; height:44px;
            margin:0 auto 0.5rem;
            border-radius:11px;
            background:var(--green-50);
            color:var(--primary);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.05rem;
            transition:all 0.2s ease;
        }
        body.dark-mode .payment-method-icon { color:#6EE7B7; }
        .payment-method-card.selected .payment-method-icon {
            background:var(--primary);
            color:#fff;
        }
        body.dark-mode .payment-method-card.selected .payment-method-icon {
            background:var(--primary-lt);
            color:#fff;
        }
        .payment-method-label {
            font-size:0.82rem;
            font-weight:700;
            color:var(--text-primary);
            margin-bottom:0.15rem;
        }
        .payment-method-desc {
            font-size:0.68rem;
            color:var(--text-secondary);
            font-weight:500;
        }

        /* FORM */
        .form-field { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
        .form-field:last-child { margin-bottom:0; }
        .form-field label {
            font-size:0.78rem;
            font-weight:700;
            color:var(--text-primary);
            display:flex;
            align-items:center;
            gap:0.35rem;
        }
        .form-field label i {
            color:var(--primary);
            font-size:0.7rem;
        }
        body.dark-mode .form-field label i { color:var(--primary-lt); }
        .form-field label .required { color:var(--red-500); }

        .form-input, .form-textarea {
            width:100%;
            height:44px;
            padding:0 14px;
            border-radius:11px;
            border:1.5px solid var(--border-color);
            background:var(--slate-50);
            color:var(--text-primary);
            font-size:0.86rem;
            font-family:inherit;
            outline:none;
            transition:all 0.2s ease;
        }
        .form-textarea {
            height:auto;
            min-height:85px;
            padding:10px 14px;
            resize:vertical;
        }
        .form-input::placeholder, .form-textarea::placeholder {
            color:var(--text-muted);
        }
        .form-input:focus, .form-textarea:focus {
            border-color:var(--primary);
            background:var(--bg-card);
            box-shadow:0 0 0 4px rgba(5,71,42,0.1);
        }
        body.dark-mode .form-input:focus,
        body.dark-mode .form-textarea:focus {
            border-color:var(--primary-lt);
            box-shadow:0 0 0 4px rgba(16,185,129,0.15);
        }
        .form-help {
            font-size:0.72rem;
            color:var(--text-secondary);
            margin-top:2px;
            display:flex;
            align-items:center;
            gap:0.3rem;
        }
        .form-help i { font-size:0.65rem; }

        /* INSTRUCTIONS */
        .instructions-list {
            display:flex;
            flex-direction:column;
            gap:0.65rem;
        }
        .instruction-item {
            display:flex;
            align-items:flex-start;
            gap:0.65rem;
            padding:0.75rem 0.9rem;
            background:var(--slate-50);
            border-radius:10px;
            font-size:0.82rem;
            line-height:1.5;
        }
        body.dark-mode .instruction-item { background:#0F172A; }
        .instruction-number {
            width:26px; height:26px;
            border-radius:50%;
            background:var(--primary);
            color:#fff;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.72rem;
            font-weight:800;
            flex-shrink:0;
        }
        .instruction-text {
            flex:1;
            color:var(--text-primary);
            font-weight:500;
        }
        .instruction-text strong { color:var(--primary); }
        body.dark-mode .instruction-text strong { color:#6EE7B7; }

        /* PENDING / WARNING */
        .pending-warning {
            padding:1rem 1.15rem;
            background:var(--amber-50);
            border-left:4px solid var(--amber-500);
            border-radius:10px;
            margin-bottom:1.25rem;
            display:flex;
            align-items:center;
            gap:0.7rem;
            font-size:0.85rem;
            color:var(--amber-700);
            font-weight:600;
            line-height:1.5;
        }
        body.dark-mode .pending-warning { color:#FBBF24; }
        .pending-warning i { font-size:1.1rem; flex-shrink:0; }

        /* FORM ACTIONS */
        .form-actions {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            flex-wrap:wrap;
            padding:1rem 1.25rem;
            background:var(--slate-50);
            border-top:1px solid var(--border-color);
            border-radius:0 0 16px 16px;
        }
        body.dark-mode .form-actions { background:#0F172A; }
        .form-actions-left, .form-actions-right {
            display:flex;
            gap:0.5rem;
            flex-wrap:wrap;
        }

        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.3rem; }
            .hero-banner { padding:1.25rem 1.25rem; }
            .hero-text h1 { font-size:1.2rem; }
            .hero-avatar { width:48px; height:48px; font-size:1.2rem; }
            .form-actions { flex-direction:column-reverse; align-items:stretch; }
            .form-actions-left, .form-actions-right { width:100%; }
            .form-actions .sa-btn { width:100%; justify-content:center; }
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
                    <h1><i class="fas fa-arrow-up"></i> Request Upgrade</h1>
                    <p>Complete your payment and submit the request for plan activation.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/subscription.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Subscription
                </a>
            </div>

            <!-- Flash -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="sa-alert success">
                    <i class="fas fa-circle-check"></i>
                    <span><?= $_SESSION['flash_success'] ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <div>
                        <strong>Please fix the following errors:</strong>
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- HERO BANNER -->
            <div class="hero-banner">
                <div class="hero-content">
                    <div class="hero-left">
                        <div class="hero-avatar">
                            <i class="fas fa-box-open"></i>
                        </div>
                        <div class="hero-text">
                            <h1><?= e($plan_name) ?></h1>
                            <p>
                                <i class="fas fa-store"></i>
                                <?= e($pharmacy_name) ?>
                                <span style="opacity:0.5;">·</span>
                                <i class="fas fa-calendar"></i>
                                <?= e($cycle_label) ?> billing
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SAME PLAN WARNING -->
            <?php if ($is_same_plan): ?>
                <div class="pending-warning">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>This is your current plan.</strong>
                        You are already subscribed to this plan. Select a different plan to upgrade.
                        <div style="margin-top:0.5rem;">
                            <a href="<?= APP_URL ?>/admin/subscription.php" class="sa-btn sa-btn-ghost" style="padding:0.5rem 0.9rem;font-size:0.78rem;">
                                <i class="fas fa-arrow-left"></i> View Other Plans
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- EXISTING PENDING REQUEST -->
            <?php if ($pending_request): ?>
                <div class="pending-warning">
                    <i class="fas fa-clock"></i>
                    <div>
                        <strong>You already have a pending request for this plan.</strong>
                        Invoice: <span style="font-family:'Courier New',monospace;font-weight:800;"><?= e($pending_request['invoice_number']) ?></span>
                        · Amount: <strong>TSh <?= number_format((float)$pending_request['amount']) ?></strong>
                        · Submitted: <?= date('d M Y, H:i', strtotime($pending_request['created_at'])) ?>
                        <div style="margin-top:0.35rem;font-size:0.78rem;">
                            Our team is verifying your payment. Please wait for activation.
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- PLAN DETAILS -->
            <div class="sa-card">
                <div class="sa-card-header pricing">
                    <div class="sa-card-title">
                        <i class="fas fa-box-open"></i>
                        Plan Details
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="price-box">
                        <div class="price-box-label">Amount to Pay</div>
                        <div class="price-box-amount">TSh <?= number_format($plan_price) ?></div>
                        <div class="price-box-cycle">per <?= e($cycle_label) ?></div>
                    </div>

                    <div class="plan-detail-grid">
                        <div class="plan-detail-item">
                            <div class="plan-detail-icon"><i class="fas fa-tag"></i></div>
                            <div class="plan-detail-body">
                                <div class="plan-detail-label">Plan Code</div>
                                <div class="plan-detail-value"><?= e($plan_code) ?></div>
                            </div>
                        </div>
                        <div class="plan-detail-item">
                            <div class="plan-detail-icon"><i class="fas fa-calendar"></i></div>
                            <div class="plan-detail-body">
                                <div class="plan-detail-label">Billing Cycle</div>
                                <div class="plan-detail-value"><?= e($cycle_label) ?></div>
                            </div>
                        </div>
                        <div class="plan-detail-item">
                            <div class="plan-detail-icon"><i class="fas fa-users"></i></div>
                            <div class="plan-detail-body">
                                <div class="plan-detail-label">Max Employees</div>
                                <div class="plan-detail-value"><?= $plan_employees >= 999 ? 'Unlimited' : number_format($plan_employees) ?></div>
                            </div>
                        </div>
                        <div class="plan-detail-item">
                            <div class="plan-detail-icon"><i class="fas fa-pills"></i></div>
                            <div class="plan-detail-body">
                                <div class="plan-detail-label">Max Products</div>
                                <div class="plan-detail-value"><?= $plan_products >= 999 ? 'Unlimited' : number_format($plan_products) ?></div>
                            </div>
                        </div>
                        <div class="plan-detail-item">
                            <div class="plan-detail-icon"><i class="fas fa-code-branch"></i></div>
                            <div class="plan-detail-body">
                                <div class="plan-detail-label">Max Branches</div>
                                <div class="plan-detail-value"><?= $plan_branches >= 999 ? 'Unlimited' : number_format($plan_branches) ?></div>
                            </div>
                        </div>
                        <div class="plan-detail-item">
                            <div class="plan-detail-icon"><i class="fas fa-gift"></i></div>
                            <div class="plan-detail-body">
                                <div class="plan-detail-label">Trial Period</div>
                                <div class="plan-detail-value"><?= (int)$plan_trial ?> days</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PAYMENT INSTRUCTIONS -->
            <div class="sa-card">
                <div class="sa-card-header payment">
                    <div class="sa-card-title">
                        <i class="fas fa-list-ol"></i>
                        Payment Instructions
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="instructions-list">
                        <div class="instruction-item">
                            <div class="instruction-number">1</div>
                            <div class="instruction-text">
                                Lipia kiasi cha <strong>TSh <?= number_format($plan_price) ?></strong> kwa kutumia njia yoyote ya malipo (Mobile Money, Bank Transfer, au Cash).
                            </div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-number">2</div>
                            <div class="instruction-text">
                                Baada ya kulipia, <strong>hifadhi namba ya muamala</strong> (payment reference) — mfano: <strong>MPESA-XXXXX</strong>, <strong>TIGO-XXXXX</strong>, au namba ya benki.
                            </div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-number">3</div>
                            <div class="instruction-text">
                                Jaza fomu hapa chini — chagua <strong>njia ya malipo</strong>, weka <strong>payment reference</strong>, na <strong>maelezo</strong> (kama unahitaji).
                            </div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-number">4</div>
                            <div class="instruction-text">
                                Baada ya ku-submit, timu yetu itathibitisha malipo yako na <strong>ku-activate plan yako</strong> ndani ya <strong>masaa 24</strong>.
                            </div>
                        </div>
                        <div class="instruction-item">
                            <div class="instruction-number">5</div>
                            <div class="instruction-text">
                                Utapokea <strong>notification</strong> na <strong>email</strong> baada ya plan yako ku-activate.
                            </div>
                        </div>
                    </div>

                    <!-- Bank details -->
                    <div style="margin-top:1rem;padding:1rem;background:var(--slate-50);border-radius:10px;border:1px dashed var(--border-color);">
                        <div style="font-size:0.75rem;font-weight:800;color:var(--text-primary);margin-bottom:0.5rem;text-transform:uppercase;letter-spacing:0.04em;">
                            <i class="fas fa-building-columns" style="color:var(--primary);"></i> Bank Account Details
                        </div>
                        <div style="font-size:0.82rem;color:var(--text-secondary);line-height:1.6;">
                            <strong>Bank:</strong> NMB Bank<br>
                            <strong>Account Name:</strong> BismartTech Ltd<br>
                            <strong>Account Number:</strong> 1234567890<br>
                            <strong>Branch:</strong> Dar es Salaam
                        </div>
                    </div>
                </div>
            </div>

            <!-- REQUEST FORM -->
            <form method="post" id="requestForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="request_upgrade">

                <div class="sa-card">
                    <div class="sa-card-header">
                        <div class="sa-card-title">
                            <i class="fas fa-paper-plane"></i>
                            Submit Payment Request
                        </div>
                    </div>
                    <div class="sa-card-body">

                        <!-- Payment Method -->
                        <div class="form-field">
                            <label><i class="fas fa-credit-card"></i> Payment Method <span class="required">*</span></label>
                            <div class="payment-methods-grid">
                                <?php foreach ($payment_methods as $key => $method): ?>
                                    <label class="payment-method-card <?= $old_method === $key ? 'selected' : '' ?>" data-method="<?= e($key) ?>">
                                        <input type="radio" name="payment_method" value="<?= e($key) ?>"
                                               <?= $old_method === $key ? 'checked' : '' ?>
                                               required>
                                        <div class="payment-method-icon">
                                            <i class="fas <?= e($method['icon']) ?>"></i>
                                        </div>
                                        <div class="payment-method-label"><?= e($method['label']) ?></div>
                                        <div class="payment-method-desc"><?= e($method['desc']) ?></div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Payment Reference -->
                        <div class="form-field">
                            <label><i class="fas fa-hashtag"></i> Payment Reference <span class="required">*</span></label>
                            <input type="text" name="payment_reference" id="payment_reference"
                                   class="form-input"
                                   placeholder="e.g., MPESA-XXXXX, TIGO-XXXXX, au namba ya benki"
                                   value="<?= e($old_reference) ?>"
                                   required
                                   autocomplete="off">
                            <span class="form-help">
                                <i class="fas fa-info-circle"></i>
                                Namba ya muamala uliopata baada ya kulipia. Itatumika kuthibitisha malipo yako.
                            </span>
                        </div>

                        <!-- Notes -->
                        <div class="form-field">
                            <label><i class="fas fa-comment"></i> Notes <span style="font-size:0.65rem;font-weight:500;color:var(--text-secondary);background:var(--slate-100);padding:0.1rem 0.45rem;border-radius:5px;margin-left:auto;">Optional</span></label>
                            <textarea name="notes" id="notes" class="form-textarea"
                                      placeholder="Maelezo ya ziada (mfano: namba ya simu iliyotumika kulipia, tarehe ya malipo, n.k.)"><?= e($old_notes) ?></textarea>
                        </div>

                    </div>

                    <div class="form-actions">
                        <div class="form-actions-left">
                            <a href="<?= APP_URL ?>/admin/subscription.php" class="sa-btn sa-btn-ghost">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                        <div class="form-actions-right">
                            <button type="submit" class="sa-btn sa-btn-primary" id="submitBtn"
                                    <?= ($is_same_plan || $pending_request) ? 'disabled' : '' ?>>
                                <i class="fas fa-paper-plane"></i> Submit Request
                            </button>
                        </div>
                    </div>
                </div>
            </form>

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
                                    Need help?
                                </h3>
                                <p style="font-size:0.82rem;color:var(--text-secondary);margin:0;">
                                    Contact support for payment questions or plan changes.
                                </p>
                            </div>
                        </div>
                        <a href="<?= APP_URL ?>/admin/support.php" class="sa-btn sa-btn-ghost">
                            <i class="fas fa-life-ring"></i> Contact Support
                        </a>
                    </div>
                </div>
            </div>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Payment method selection
        document.querySelectorAll('.payment-method-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.payment-method-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
            });
        });

        // Submit loading state
        document.getElementById('requestForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
        });
    </script>

</body>
</html>