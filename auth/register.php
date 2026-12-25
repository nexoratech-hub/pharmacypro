<?php
// ================================================================
// FILE: auth/register.php
// GREEN THEME (#05472A)
// ✅ Self-registration ya pharmacy
// ✅ Subscription inaundwa kama PENDING
// ✅ Pharmacy inaanza kama TRIAL (trial_ends_at = now + plan.trial_days)
// ✅ Plan cards vertical — Name, Cycle, Trial, Price
// ================================================================

require_once __DIR__ . '/../core/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect(APP_URL . '/index.php');
}

$errors = [];
$old = [
    'pharmacy_name' => '',
    'owner_name'    => '',
    'email'         => '',
    'phone'         => '',
    'region'        => '',
    'district'      => '',
    'address'       => '',
    'username'      => '',
    'plan_id'       => '',
];

$allowed_cycles = ['monthly', 'quarterly', 'semi_annual', 'annual'];
$cycle_labels = [
    'monthly'     => 'Monthly',
    'quarterly'   => '3 Months',
    'semi_annual' => '6 Months',
    'annual'      => 'Annual',
];
$cycle_period_days = [
    'monthly'     => 30,
    'quarterly'   => 90,
    'semi_annual' => 180,
    'annual'      => 365,
];

// ── Fetch plans ────────────────────────────────────────────
$plans = DB::all("
    SELECT id, plan_name, plan_code, billing_cycle, price, trial_days,
           max_employees, max_products, max_branches
    FROM subscription_plans
    WHERE is_active = 1
    ORDER BY price ASC
");

// Default plan = cheapest
$default_plan_id = !empty($plans) ? (int)$plans[0]['id'] : 0;

// ── Helper: generate pharmacy code ─────────────────────────
function generate_pharmacy_code_register(): string {
    $row = DB::one("
        SELECT MAX(CAST(SUBSTRING(pharmacy_code, 7) AS UNSIGNED)) AS max_num
        FROM pharmacies
        WHERE pharmacy_code LIKE 'PHARM-%'
    ");
    $next = ((int)($row['max_num'] ?? 0)) + 1;

    do {
        $code = 'PHARM-' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
        $exists = DB::one("SELECT id FROM pharmacies WHERE pharmacy_code = ?", [$code]);
        if ($exists) {
            $next++;
            $code = null;
        }
    } while ($code === null);

    return $code;
}

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid. Please try again.';
    } else {
        $old['pharmacy_name'] = trim(post('pharmacy_name', ''));
        $old['owner_name']    = trim(post('owner_name', ''));
        $old['email']         = trim(post('email', ''));
        $old['phone']         = trim(post('phone', ''));
        $old['region']        = trim(post('region', ''));
        $old['district']      = trim(post('district', ''));
        $old['address']       = trim(post('address', ''));
        $old['username']      = trim(post('username', ''));
        $old['plan_id']       = (int) post('plan_id', $default_plan_id);

        $password         = post('password', '');
        $password_confirm = post('password_confirm', '');

        // Validation
        if ($old['pharmacy_name'] === '') $errors[] = 'Pharmacy name is required.';
        if ($old['owner_name'] === '')    $errors[] = 'Owner name is required.';
        if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if ($old['phone'] === '')         $errors[] = 'Phone number is required.';
        if ($old['region'] === '')        $errors[] = 'Region is required.';
        if ($old['district'] === '')      $errors[] = 'District is required.';

        if ($old['plan_id'] <= 0) $errors[] = 'Please select a subscription package.';

        if ($old['username'] === '') {
            $errors[] = 'Username is required.';
        } elseif (strlen($old['username']) < 3) {
            $errors[] = 'Username must be at least 3 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $old['username'])) {
            $errors[] = 'Username can only contain letters, numbers, and underscores.';
        }

        if ($password === '') {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }
        if ($password !== $password_confirm) {
            $errors[] = 'Passwords do not match.';
        }

        // Duplicates
        if (empty($errors)) {
            $exists = DB::one("SELECT id FROM pharmacies WHERE email = ?", [$old['email']]);
            if ($exists) $errors[] = 'Email is already registered to another pharmacy.';
        }
        if (empty($errors)) {
            $user_exists = DB::one("SELECT id FROM users WHERE username = ?", [$old['username']]);
            if ($user_exists) $errors[] = 'Username is already taken.';
        }
        if (empty($errors)) {
            $user_email_exists = DB::one("SELECT id FROM users WHERE email = ?", [$old['email']]);
            if ($user_email_exists) $errors[] = 'Email is already used by another user account.';
        }

        // Validate plan
        if (empty($errors)) {
            $plan = DB::one("SELECT id FROM subscription_plans WHERE id = ? AND is_active = 1", [$old['plan_id']]);
            if (!$plan) $errors[] = 'Selected package is not valid or inactive.';
        }

        // Insert
        if (empty($errors)) {
            try {
                DB::conn()->beginTransaction();

                $code = generate_pharmacy_code_register();
                $plan_id_val = $old['plan_id'];

                $plan_data = DB::one("SELECT plan_name, price, billing_cycle, trial_days FROM subscription_plans WHERE id = ?", [$plan_id_val]);
                $billing_cycle = $plan_data['billing_cycle'] ?? 'monthly';
                if (!in_array($billing_cycle, $allowed_cycles, true)) $billing_cycle = 'monthly';

                $trial_days = (int)($plan_data['trial_days'] ?? 14);
                if ($trial_days <= 0) $trial_days = 14;

                $now = date('Y-m-d H:i:s');
                $trial_ends = date('Y-m-d H:i:s', strtotime("+{$trial_days} days"));

                // Subscription period (pending — ita-activate baada ya Mark Paid)
                $period_days = $cycle_period_days[$billing_cycle] ?? 30;
                $sub_starts = $now;
                $sub_ends   = date('Y-m-d H:i:s', strtotime("+{$period_days} days"));

                // 1. Pharmacy — status = trial
                DB::run("
                    INSERT INTO pharmacies
                    (pharmacy_code, pharmacy_name, owner_name, email, phone,
                     region, district, address, status, trial_ends_at,
                     subscription_plan_id, subscription_starts_at, subscription_ends_at,
                     last_payment_at, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'trial', ?, ?, ?, ?, NULL, NOW(), NOW())
                ", [
                    $code, $old['pharmacy_name'], $old['owner_name'], $old['email'], $old['phone'],
                    $old['region'], $old['district'], $old['address'] ?: null, $trial_ends,
                    $plan_id_val, $sub_starts, $sub_ends,
                ]);

                $pharmacy_id = (int) DB::lastId();

                // 2. Role
                $role = DB::one("SELECT id FROM roles WHERE role_code = 'pharmacy_owner' LIMIT 1");
                $role_id = $role ? (int)$role['id'] : 2;

                // 3. Owner user
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                DB::run("
                    INSERT INTO users
                    (pharmacy_id, branch_id, role_id, full_name, username, email, phone,
                     password_hash, status, must_change_password, created_at, updated_at)
                    VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 'active', 0, NOW(), NOW())
                ", [
                    $pharmacy_id, $role_id, $old['owner_name'], $old['username'],
                    $old['email'], $old['phone'], $password_hash,
                ]);

                $owner_user_id = (int) DB::lastId();

                // 4. HQ branch
                DB::run("
                    INSERT INTO branches
                    (pharmacy_id, branch_code, branch_name, phone, email,
                     region, district, address, is_headquarters, manager_name, status,
                     created_at, updated_at)
                    VALUES (?, 'HQ', ?, ?, ?, ?, ?, ?, 1, ?, 'active', NOW(), NOW())
                ", [
                    $pharmacy_id, $old['pharmacy_name'] . ' - HQ',
                    $old['phone'], $old['email'], $old['region'], $old['district'],
                    $old['address'] ?: null, $old['owner_name'],
                ]);

                $branch_id = (int) DB::lastId();
                DB::run("UPDATE users SET branch_id = ? WHERE id = ?", [$branch_id, $owner_user_id]);

                // 5. Modules — plan-based + trial 14 days
                $module_ids = [];
                $plan_modules = DB::all(
                    "SELECT module_id FROM plan_modules WHERE plan_id = ? AND is_enabled = 1",
                    [$plan_id_val]
                );
                foreach ($plan_modules as $pm) $module_ids[] = (int)$pm['module_id'];

                if (empty($module_ids)) {
                    $all_mods = DB::all("SELECT id FROM modules ORDER BY sort_order ASC");
                    foreach ($all_mods as $am) $module_ids[] = (int)$am['id'];
                }

                foreach ($module_ids as $mid) {
                    DB::run("
                        INSERT INTO pharmacy_modules
                        (pharmacy_id, module_id, is_enabled, enabled_at, trial_ends_at, created_at, updated_at)
                        VALUES (?, ?, 1, NOW(), ?, NOW(), NOW())
                    ", [$pharmacy_id, $mid, $trial_ends]);
                }

                // 6. Subscription — PENDING
                $invoice = 'INV-' . date('Ymd') . '-' . str_pad((string)$pharmacy_id, 4, '0', STR_PAD_LEFT);
                $inv_exists = DB::one("SELECT id FROM subscriptions WHERE invoice_number = ?", [$invoice]);
                if ($inv_exists) $invoice .= '-' . substr(uniqid(), -4);

                DB::run("
                    INSERT INTO subscriptions
                    (pharmacy_id, plan_id, invoice_number, billing_cycle, amount, status,
                     period_start, period_end, paid_at, verified_by,
                     created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, NULL, NULL, NOW(), NOW())
                ", [
                    $pharmacy_id, $plan_id_val, $invoice, $billing_cycle,
                    (float)($plan_data['price'] ?? 0),
                    $sub_starts, $sub_ends,
                ]);

                DB::conn()->commit();

                // Auto-login
                $_SESSION['user_id'] = $owner_user_id;
                $_SESSION['login_at'] = time();

                redirect(APP_URL . '/index.php');

            } catch (Exception $e) {
                if (DB::conn()->inTransaction()) DB::conn()->rollBack();
                error_log("Register pharmacy error: " . $e->getMessage());
                $errors[] = 'Failed to register pharmacy: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Pharmacy — PharmacyPro</title>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="shortcut icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #05472A;
            --primary-dark: #043D24;
            --primary-light: #10B981;
            --dark: #0f172a;
            --dark-2: #1e293b;
            --text-muted: #64748b;
            --danger: #ef4444;
            --warning: #f59e0b;
            --green-50: #ECFDF5;
            --green-100: #D1FAE5;
            --green-200: #A7F3D0;
            --green-300: #6EE7B7;
            --green-500: #10B981;
            --green-600: #059669;
            --green-700: #047857;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body.register-page {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #032E1B 0%, #05472A 40%, #043D24 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 16px;
            position: relative;
            overflow-x: hidden;
        }

        .bg-decoration {
            position: fixed;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        }
        .bg-circle {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.35;
            animation: floatCircle 20s infinite ease-in-out;
        }
        .bg-circle-1 { width: 400px; height: 400px; background: radial-gradient(circle, #10B981, transparent); top: -120px; left: -120px; }
        .bg-circle-2 { width: 320px; height: 320px; background: radial-gradient(circle, #059669, transparent); bottom: -100px; right: -100px; animation-delay: 5s; }
        .bg-circle-3 { width: 240px; height: 240px; background: radial-gradient(circle, #34D399, transparent); top: 40%; left: 45%; animation-delay: 10s; }

        @keyframes floatCircle {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33%      { transform: translate(30px, -30px) scale(1.1); }
            66%      { transform: translate(-20px, 20px) scale(0.95); }
        }

        .bg-grid {
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 50px 50px;
            pointer-events: none;
            z-index: 0;
        }

        .register-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 720px;
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow:
                0 20px 50px rgba(0, 0, 0, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.05);
            animation: slideUp 0.5s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .register-header {
            background: linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%);
            padding: 1.5rem 2rem;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .register-header::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 20% 20%, rgba(16, 185, 129, 0.3), transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(52, 211, 153, 0.2), transparent 50%);
            pointer-events: none;
        }
        .register-header-content {
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .register-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .register-brand-icon {
            width: 44px; height: 44px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            border: 1px solid rgba(255,255,255,0.25);
        }
        .register-brand-text h1 {
            font-size: 1.2rem;
            font-weight: 800;
            margin: 0;
            letter-spacing: -0.02em;
        }
        .register-brand-text p {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.8);
            margin: 0;
        }
        .login-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.5rem 1rem;
            border-radius: 9px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #fff;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .login-link:hover {
            background: rgba(255, 255, 255, 0.25);
            color: #fff;
        }

        .register-body {
            padding: 2rem;
        }

        .register-title {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.02em;
            margin-bottom: 0.3rem;
        }
        .register-subtitle {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
        }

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
            color: var(--dark-2);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .form-field label i { color: var(--primary); font-size: 0.7rem; }
        .form-field label .required { color: var(--danger); }

        .form-input, .form-select, .form-textarea {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            background: #f8fafc;
            color: var(--dark);
            font-size: 0.85rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
        }
        .form-textarea {
            height: auto;
            min-height: 70px;
            padding: 10px 12px;
            resize: vertical;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        .form-help {
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .password-wrap { position: relative; }
        .password-wrap .form-input { padding-right: 42px; }
        .password-toggle {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 32px; height: 32px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .password-toggle:hover { color: var(--primary); background: var(--green-50); }

        /* ============================================================
           PLAN CARDS — VERTICAL
           ============================================================ */
        .plan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 0.85rem;
            margin-top: 0.25rem;
        }
        .plan-card {
            position: relative;
            cursor: pointer;
            border-radius: 14px;
            border: 2px solid #e2e8f0;
            background: #fff;
            padding: 1rem 0.85rem;
            text-align: center;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.15rem;
            min-height: 190px;
        }
        .plan-card:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(5, 71, 42, 0.12);
        }
        .plan-card.selected {
            border-color: var(--primary);
            background: var(--green-50);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.15);
        }
        .plan-card input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        /* Selected checkmark */
        .plan-card-check {
            position: absolute;
            top: 8px;
            right: 8px;
            width: 22px; height: 22px;
            border-radius: 50%;
            background: var(--primary);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            opacity: 0;
            transform: scale(0.7);
            transition: all 0.2s ease;
        }
        .plan-card.selected .plan-card-check {
            opacity: 1;
            transform: scale(1);
        }

        /* Row 1: Name */
        .plan-card-name {
            font-size: 0.88rem;
            font-weight: 800;
            color: var(--dark);
            line-height: 1.2;
            margin-bottom: 0.15rem;
            word-break: break-word;
        }

        /* Row 2: Cycle label */
        .plan-card-cycle {
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.5rem;
        }

        /* Divider */
        .plan-card-divider {
            width: 100%;
            height: 1px;
            background: repeating-linear-gradient(
                to right,
                #e2e8f0 0,
                #e2e8f0 4px,
                transparent 4px,
                transparent 8px
            );
            margin: 0.35rem 0 0.55rem;
        }

        /* Row 3: Trial info */
        .plan-card-trial {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.15rem;
            margin-bottom: 0.55rem;
        }
        .plan-card-trial-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.55rem;
            border-radius: 20px;
            background: var(--green-100);
            color: var(--green-700);
            font-size: 0.65rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .plan-card-trial-badge i {
            font-size: 0.6rem;
        }
        .plan-card-trial-days {
            font-size: 0.68rem;
            color: var(--text-muted);
            font-weight: 600;
        }

        /* Row 4: Price after trial */
        .plan-card-price {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.1rem;
            margin-top: auto;
        }
        .plan-card-price-value {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--primary);
            line-height: 1.1;
            letter-spacing: -0.02em;
        }
        .plan-card-price-sub {
            font-size: 0.65rem;
            color: var(--text-muted);
            font-weight: 600;
        }

        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border-left: 4px solid var(--danger);
            border-radius: 10px;
            padding: 0.9rem 1rem;
            font-size: 0.85rem;
            margin-bottom: 1rem;
        }
        .alert-error ul { margin: 0.5rem 0 0; padding-left: 1.2rem; }
        .alert-error li { margin-bottom: 0.25rem; }

        .btn-register-submit {
            width: 100%;
            padding: 0.8rem 1.25rem;
            font-size: 0.92rem;
            font-weight: 700;
            color: #fff;
            background: #05472A;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 6px 16px rgba(5, 71, 42, 0.4);
            margin-top: 1.25rem;
        }
        .btn-register-submit:hover {
            background: #043D24;
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(5, 71, 42, 0.5);
        }

        @media (max-width: 767.98px) {
            .form-grid { grid-template-columns: 1fr; }
            .register-body { padding: 1.5rem; }
        }
        @media (max-width: 575.98px) {
            .register-body { padding: 1.25rem; }
            .register-title { font-size: 1.2rem; }
            .register-header { padding: 1.25rem; }
            .plan-grid { grid-template-columns: 1fr; }
            body.register-page { padding: 10px; }
        }
    </style>
</head>
<body class="register-page">

    <div class="bg-decoration">
        <div class="bg-circle bg-circle-1"></div>
        <div class="bg-circle bg-circle-2"></div>
        <div class="bg-circle bg-circle-3"></div>
    </div>
    <div class="bg-grid"></div>

    <div class="register-card">
        <div class="register-header">
            <div class="register-header-content">
                <div class="register-brand">
                    <div class="register-brand-icon">
                        <i class="fas fa-prescription-bottle-medical"></i>
                    </div>
                    <div class="register-brand-text">
                        <h1>PharmacyPro</h1>
                        <p>Register your pharmacy</p>
                    </div>
                </div>
                <a href="<?= APP_URL ?>/auth/login.php" class="login-link">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </a>
            </div>
        </div>

        <div class="register-body">
            <h2 class="register-title">Create your pharmacy account</h2>
            <p class="register-subtitle">Anza na trial ya bure — lipia baadaye.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert-error">
                    <strong><i class="fas fa-exclamation-circle"></i> Please fix the following errors:</strong>
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>

                <div class="form-grid">

                    <div class="form-field">
                        <label><i class="fas fa-store"></i> Pharmacy Name <span class="required">*</span></label>
                        <input type="text" name="pharmacy_name" class="form-input" required
                               placeholder="e.g., PharmacyPro Demo"
                               value="<?= e($old['pharmacy_name']) ?>">
                    </div>

                    <div class="form-field">
                        <label><i class="fas fa-user-tie"></i> Owner Name <span class="required">*</span></label>
                        <input type="text" name="owner_name" class="form-input" required
                               placeholder="e.g., John Doe"
                               value="<?= e($old['owner_name']) ?>">
                    </div>

                    <div class="form-field">
                        <label><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                        <input type="email" name="email" class="form-input" required
                               placeholder="owner@pharmacy.co.tz"
                               value="<?= e($old['email']) ?>">
                    </div>

                    <div class="form-field">
                        <label><i class="fas fa-phone"></i> Phone <span class="required">*</span></label>
                        <input type="tel" name="phone" class="form-input" required
                               placeholder="+255712345678"
                               value="<?= e($old['phone']) ?>">
                    </div>

                    <div class="form-field">
                        <label><i class="fas fa-map"></i> Region <span class="required">*</span></label>
                        <input type="text" name="region" class="form-input" required
                               placeholder="e.g., Dar es Salaam"
                               value="<?= e($old['region']) ?>">
                    </div>

                    <div class="form-field">
                        <label><i class="fas fa-location-dot"></i> District <span class="required">*</span></label>
                        <input type="text" name="district" class="form-input" required
                               placeholder="e.g., Kinondoni"
                               value="<?= e($old['district']) ?>">
                    </div>

                    <div class="form-field full">
                        <label><i class="fas fa-map-pin"></i> Physical Address</label>
                        <textarea name="address" class="form-textarea"
                                  placeholder="e.g., Mikocheni, Dar es Salaam"><?= e($old['address']) ?></textarea>
                    </div>

                    <div class="form-field">
                        <label><i class="fas fa-user"></i> Username <span class="required">*</span></label>
                        <input type="text" name="username" class="form-input" required
                               pattern="[a-zA-Z0-9_]+"
                               placeholder="e.g., john_doe"
                               value="<?= e($old['username']) ?>">
                        <span class="form-help">Letters, numbers, underscores. Min 3 characters.</span>
                    </div>

                    <div class="form-field">
                        <label><i class="fas fa-lock"></i> Password <span class="required">*</span></label>
                        <div class="password-wrap">
                            <input type="password" name="password" id="regPassword" class="form-input" required
                                   minlength="6" placeholder="Enter password">
                            <button type="button" class="password-toggle" onclick="toggleRegPwd('regPassword', 'regIcon1')">
                                <i class="fas fa-eye" id="regIcon1"></i>
                            </button>
                        </div>
                        <span class="form-help">Minimum 6 characters.</span>
                    </div>

                    <div class="form-field">
                        <label><i class="fas fa-lock"></i> Confirm Password <span class="required">*</span></label>
                        <div class="password-wrap">
                            <input type="password" name="password_confirm" id="regPasswordConfirm" class="form-input" required
                                   minlength="6" placeholder="Re-enter password">
                            <button type="button" class="password-toggle" onclick="toggleRegPwd('regPasswordConfirm', 'regIcon2')">
                                <i class="fas fa-eye" id="regIcon2"></i>
                            </button>
                        </div>
                        <span class="form-help">Must match the password above.</span>
                    </div>

                    <div class="form-field full">
                        <label><i class="fas fa-box-open"></i> Subscription Package <span class="required">*</span></label>
                        <div class="plan-grid">
                            <?php foreach ($plans as $plan):
                                $is_selected = ($old['plan_id'] == $plan['id']) || (empty($old['plan_id']) && $default_plan_id == $plan['id']);
                                $cycle_label = $cycle_labels[$plan['billing_cycle']] ?? ucfirst($plan['billing_cycle']);
                                $trial_days  = (int)$plan['trial_days'];
                            ?>
                                <label class="plan-card <?= $is_selected ? 'selected' : '' ?>">
                                    <input type="radio" name="plan_id" value="<?= (int)$plan['id'] ?>"
                                           <?= $is_selected ? 'checked' : '' ?> required>

                                    <!-- Checkmark (inaonekana kama selected) -->
                                    <span class="plan-card-check">
                                        <i class="fas fa-check"></i>
                                    </span>

                                    <!-- Row 1: Name -->
                                    <div class="plan-card-name"><?= e($plan['plan_name']) ?></div>

                                    <!-- Row 2: Cycle -->
                                    <div class="plan-card-cycle"><?= e($cycle_label) ?></div>

                                    <!-- Divider -->
                                    <div class="plan-card-divider"></div>

                                    <!-- Row 3: Trial -->
                                    <div class="plan-card-trial">
                                        <span class="plan-card-trial-badge">
                                            <i class="fas fa-gift"></i>
                                            <?= $trial_days ?> days free
                                        </span>
                                        <span class="plan-card-trial-days">bila malipo</span>
                                    </div>

                                    <!-- Row 4: Price after trial -->
                                    <div class="plan-card-price">
                                        <span class="plan-card-price-value">TSh <?= number_format($plan['price']) ?></span>
                                        <span class="plan-card-price-sub">baada ya trial</span>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <span class="form-help" style="margin-top:0.65rem;">
                            <i class="fas fa-info-circle"></i>
                            Chagua package — trial itaanza mara moja. Baada ya trial kuisha, utahitaji kulipia.
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn-register-submit">
                    <i class="fas fa-check-circle"></i> Register Pharmacy
                </button>
            </form>
        </div>
    </div>

    <script>
        function toggleRegPwd(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Plan card selection
        document.querySelectorAll('.plan-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.plan-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
            });
        });
    </script>

</body>
</html>