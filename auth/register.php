<?php
// ================================================================
// FILE: auth/register.php
// REDESIGNED — Better graphics, sectioned form, step indicator
// ✅ Trial = 14 days (forced, consistent)
// ✅ Sectioned form (Pharmacy / Owner / Package)
// ✅ Step indicator
// ✅ Better plan cards (gradient, badge, icon)
// ✅ Better submit button (gradient, hover, loading)
// ✅ Trust badges
// ✅ DARK MODE SUPPORT — toggle button + CSS vars + localStorage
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

// ✅ TRIAL = 14 DAYS (forced, consistent)
$TRIAL_DAYS = 14;

// ── Fetch plans ────────────────────────────────────────────
$plans = DB::all("
    SELECT id, plan_name, plan_code, billing_cycle, price, trial_days,
           max_employees, max_products, max_branches
    FROM subscription_plans
    WHERE is_active = 1
    ORDER BY price ASC
");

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

                $plan_data = DB::one("SELECT plan_name, price, billing_cycle FROM subscription_plans WHERE id = ?", [$plan_id_val]);
                $billing_cycle = $plan_data['billing_cycle'] ?? 'monthly';
                if (!in_array($billing_cycle, $allowed_cycles, true)) $billing_cycle = 'monthly';

                // ✅ TRIAL = 14 DAYS (forced, consistent)
                $trial_days = $TRIAL_DAYS;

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

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #05472A;
            --primary-dark: #043D24;
            --primary-light: #10B981;
            --primary-glow: rgba(16, 185, 129, 0.4);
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

            /* Dark mode vars (light default) */
            --bg-body-1: #032E1B;
            --bg-body-2: #05472A;
            --bg-body-3: #043D24;
            --card-bg: #ffffff;
            --card-border: rgba(255, 255, 255, 0.08);
            --title-color: #0f172a;
            --subtitle-color: #64748b;
            --label-color: #1e293b;
            --input-bg: #f8fafc;
            --input-border: #e2e8f0;
            --input-text: #0f172a;
            --input-placeholder: #94a3b8;
            --input-focus-bg: #ffffff;
            --section-border: #e2e8f0;
            --section-icon-bg-1: #ECFDF5;
            --section-icon-bg-2: #D1FAE5;
            --section-icon-color: #05472A;
            --section-icon-border: #A7F3D0;
            --step-circle-bg: #f1f5f9;
            --step-circle-border: #e2e8f0;
            --step-circle-color: #94a3b8;
            --step-label-color: #94a3b8;
            --step-line-bg: #e2e8f0;
            --plan-bg-1: #ffffff;
            --plan-bg-2: #f8fafc;
            --plan-border: #e2e8f0;
            --plan-name-color: #0f172a;
            --plan-cycle-color: #64748b;
            --plan-divider: #e2e8f0;
            --plan-price-color: #05472A;
            --plan-price-sub: #64748b;
            --plan-trial-bg-1: #D1FAE5;
            --plan-trial-bg-2: #A7F3D0;
            --plan-trial-color: #047857;
            --plan-trial-border: #6EE7B7;
            --alert-bg-1: #FEF2F2;
            --alert-bg-2: #FEE2E2;
            --alert-text: #991b1b;
            --help-color: #64748b;
        }

        /* DARK MODE */
        body.dark-mode {
            --bg-body-1: #0a0f1a;
            --bg-body-2: #0f172a;
            --bg-body-3: #1a2332;
            --card-bg: #1E293B;
            --card-border: rgba(255, 255, 255, 0.06);
            --title-color: #F1F5F9;
            --subtitle-color: #94A3B8;
            --label-color: #E2E8F0;
            --input-bg: #0F172A;
            --input-border: #334155;
            --input-text: #F1F5F9;
            --input-placeholder: #64748B;
            --input-focus-bg: #1E293B;
            --section-border: #334155;
            --section-icon-bg-1: rgba(16, 185, 129, 0.15);
            --section-icon-bg-2: rgba(16, 185, 129, 0.1);
            --section-icon-color: #6EE7B7;
            --section-icon-border: rgba(16, 185, 129, 0.3);
            --step-circle-bg: #1E293B;
            --step-circle-border: #334155;
            --step-circle-color: #64748B;
            --step-label-color: #64748B;
            --step-line-bg: #334155;
            --plan-bg-1: #1E293B;
            --plan-bg-2: #172033;
            --plan-border: #334155;
            --plan-name-color: #F1F5F9;
            --plan-cycle-color: #94A3B8;
            --plan-divider: #334155;
            --plan-price-color: #6EE7B7;
            --plan-price-sub: #94A3B8;
            --plan-trial-bg-1: rgba(16, 185, 129, 0.2);
            --plan-trial-bg-2: rgba(16, 185, 129, 0.15);
            --plan-trial-color: #6EE7B7;
            --plan-trial-border: rgba(16, 185, 129, 0.4);
            --alert-bg-1: rgba(239, 68, 68, 0.15);
            --alert-bg-2: rgba(239, 68, 68, 0.1);
            --alert-text: #FCA5A5;
            --help-color: #94A3B8;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body.register-page {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, var(--bg-body-1) 0%, var(--bg-body-2) 40%, var(--bg-body-3) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            position: relative;
            overflow-x: hidden;
            transition: background 0.3s ease;
        }

        /* Background decorations */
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
            filter: blur(90px);
            opacity: 0.4;
            animation: floatCircle 22s infinite ease-in-out;
        }
        .bg-circle-1 { width: 460px; height: 460px; background: radial-gradient(circle, #10B981, transparent); top: -140px; left: -140px; }
        .bg-circle-2 { width: 380px; height: 380px; background: radial-gradient(circle, #059669, transparent); bottom: -120px; right: -120px; animation-delay: 5s; }
        .bg-circle-3 { width: 280px; height: 280px; background: radial-gradient(circle, #34D399, transparent); top: 35%; left: 48%; animation-delay: 10s; }

        body.dark-mode .bg-circle { opacity: 0.25; }

        @keyframes floatCircle {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33%      { transform: translate(40px, -40px) scale(1.12); }
            66%      { transform: translate(-30px, 30px) scale(0.92); }
        }

        .bg-grid {
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.04) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none;
            z-index: 0;
            mask-image: radial-gradient(ellipse at center, black 30%, transparent 75%);
        }
        body.dark-mode .bg-grid {
            background-image:
                linear-gradient(rgba(255,255,255,0.02) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.02) 1px, transparent 1px);
        }

        /* Main card */
        .register-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 780px;
            background: var(--card-bg);
            border-radius: 24px;
            overflow: hidden;
            box-shadow:
                0 30px 70px rgba(0, 0, 0, 0.45),
                0 0 0 1px var(--card-border),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            transition: background 0.3s ease, box-shadow 0.3s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* ============================================================
           HEADER
           ============================================================ */
        .register-header {
            background: linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%);
            padding: 1.75rem 2rem;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .register-header::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 15% 20%, rgba(16, 185, 129, 0.35), transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(52, 211, 153, 0.25), transparent 45%);
            pointer-events: none;
        }
        .register-header::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(16, 185, 129, 0.6), transparent);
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
            gap: 0.85rem;
        }
        .register-brand-icon {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.3), rgba(16, 185, 129, 0.1));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            border: 1px solid rgba(16, 185, 129, 0.4);
            box-shadow: 0 4px 16px rgba(16, 185, 129, 0.25);
        }
        .register-brand-text h1 {
            font-size: 1.3rem;
            font-weight: 800;
            margin: 0;
            letter-spacing: -0.02em;
            background: linear-gradient(135deg, #fff, #A7F3D0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .register-brand-text p {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.75);
            margin: 0;
        }

        /* Header right — dark mode toggle + login link */
        .register-header-right {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        /* ============================================================
           DARK MODE TOGGLE — MOON / SUN
           ============================================================ */
        .register-dark-toggle {
            position: relative;
            width: 42px; height: 42px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #fff;
            font-size: 0.95rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            flex-shrink: 0;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }
        .register-dark-toggle:hover {
            background: rgba(255, 255, 255, 0.22);
            transform: rotate(15deg);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        .register-dark-toggle .icon-sun,
        .register-dark-toggle .icon-moon {
            position: absolute;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }
        /* Light mode: moon inaonekana */
        .register-dark-toggle .icon-moon {
            opacity: 1;
            transform: rotate(0) scale(1);
        }
        .register-dark-toggle .icon-sun {
            opacity: 0;
            transform: rotate(90deg) scale(0.5);
        }
        /* Dark mode: sun inaonekana */
        body.dark-mode .register-dark-toggle .icon-moon {
            opacity: 0;
            transform: rotate(-90deg) scale(0.5);
        }
        body.dark-mode .register-dark-toggle .icon-sun {
            opacity: 1;
            transform: rotate(0) scale(1);
            color: #FBBF24;
        }

        .login-link {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.55rem 1.1rem;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #fff;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            text-decoration: none;
            transition: all 0.25s ease;
            backdrop-filter: blur(10px);
        }
        .login-link:hover {
            background: rgba(255, 255, 255, 0.22);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        /* Trust badges */
        .trust-badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 1rem;
            position: relative;
            z-index: 2;
        }
        .trust-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 0.7rem;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.15);
            font-size: 0.68rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
        }
        .trust-badge i {
            color: #6EE7B7;
            font-size: 0.65rem;
        }

        /* ============================================================
           BODY
           ============================================================ */
        .register-body {
            padding: 2rem 2rem 2.25rem;
            background: var(--card-bg);
            transition: background 0.3s ease;
        }

        .register-title {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--title-color);
            letter-spacing: -0.02em;
            margin-bottom: 0.3rem;
            transition: color 0.3s ease;
        }
        .register-subtitle {
            font-size: 0.85rem;
            color: var(--subtitle-color);
            margin-bottom: 1.75rem;
            transition: color 0.3s ease;
        }

        /* ============================================================
           STEP INDICATOR
           ============================================================ */
        .steps {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.75rem;
            padding: 0 0.25rem;
        }
        .step {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex: 1;
        }
        .step-circle {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: var(--step-circle-bg);
            border: 2px solid var(--step-circle-border);
            color: var(--step-circle-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            font-weight: 800;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }
        .step.active .step-circle {
            background: linear-gradient(135deg, #05472A, #043D24);
            border-color: #05472A;
            color: #fff;
            box-shadow: 0 4px 12px rgba(5, 71, 42, 0.35);
        }
        body.dark-mode .step.active .step-circle {
            background: linear-gradient(135deg, #10B981, #059669);
            border-color: #10B981;
        }
        .step.completed .step-circle {
            background: linear-gradient(135deg, #10B981, #059669);
            border-color: #10B981;
            color: #fff;
        }
        .step-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--step-label-color);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            transition: color 0.3s ease;
        }
        .step.active .step-label { color: var(--title-color); }
        .step.completed .step-label { color: var(--green-700); }
        body.dark-mode .step.completed .step-label { color: #6EE7B7; }

        .step-line {
            flex: 1;
            height: 2px;
            background: var(--step-line-bg);
            margin: 0 0.5rem;
            border-radius: 2px;
            position: relative;
            overflow: hidden;
            transition: background 0.3s ease;
        }
        .step-line.completed::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, #10B981, #059669);
            animation: lineFill 0.5s ease;
        }
        @keyframes lineFill {
            from { transform: scaleX(0); transform-origin: left; }
            to   { transform: scaleX(1); transform-origin: left; }
        }

        /* ============================================================
           SECTIONS
           ============================================================ */
        .form-section {
            margin-bottom: 1.75rem;
        }
        .form-section:last-of-type { margin-bottom: 0; }

        .section-header {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1rem;
            padding-bottom: 0.65rem;
            border-bottom: 1px dashed var(--section-border);
            transition: border-color 0.3s ease;
        }
        .section-icon {
            width: 34px; height: 34px;
            border-radius: 9px;
            background: linear-gradient(135deg, var(--section-icon-bg-1), var(--section-icon-bg-2));
            color: var(--section-icon-color);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            border: 1px solid var(--section-icon-border);
            transition: all 0.3s ease;
        }
        .section-title {
            font-size: 0.9rem;
            font-weight: 800;
            color: var(--title-color);
            margin: 0;
            transition: color 0.3s ease;
        }
        .section-sub {
            font-size: 0.72rem;
            color: var(--subtitle-color);
            margin: 0;
            transition: color 0.3s ease;
        }

        /* ============================================================
           FORM GRID
           ============================================================ */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        .form-field { display: flex; flex-direction: column; gap: 0.35rem; }
        .form-field.full { grid-column: 1 / -1; }
        .form-field label {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--label-color);
            display: flex;
            align-items: center;
            gap: 0.35rem;
            transition: color 0.3s ease;
        }
        .form-field label i {
            color: var(--primary);
            font-size: 0.7rem;
        }
        body.dark-mode .form-field label i { color: var(--primary-light); }
        .form-field label .required { color: var(--danger); }

        .form-input, .form-textarea {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border-radius: 11px;
            border: 2px solid var(--input-border);
            background: var(--input-bg);
            color: var(--input-text);
            font-size: 0.86rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease, background 0.3s ease, border-color 0.3s ease, color 0.3s ease;
        }
        .form-textarea {
            height: auto;
            min-height: 72px;
            padding: 10px 14px;
            resize: vertical;
        }
        .form-input::placeholder, .form-textarea::placeholder {
            color: var(--input-placeholder);
        }
        .form-input:focus, .form-textarea:focus {
            border-color: var(--primary);
            background: var(--input-focus-bg);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.1);
        }
        body.dark-mode .form-input:focus,
        body.dark-mode .form-textarea:focus {
            border-color: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
        }
        .form-help {
            font-size: 0.72rem;
            color: var(--help-color);
            margin-top: 2px;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            transition: color 0.3s ease;
        }
        .form-help i { font-size: 0.65rem; }

        /* Password field */
        .password-wrap { position: relative; }
        .password-wrap .form-input { padding-right: 44px; }
        .password-toggle {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 34px; height: 34px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            transition: all 0.2s ease;
        }
        .password-toggle:hover {
            color: var(--primary);
            background: var(--green-50);
        }
        body.dark-mode .password-toggle:hover {
            color: var(--primary-light);
            background: rgba(16, 185, 129, 0.15);
        }

        /* ============================================================
           PLAN CARDS — REDESIGNED
           ============================================================ */
        .plan-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            gap: 0.9rem;
            margin-top: 0.5rem;
        }
        .plan-card {
            position: relative;
            cursor: pointer;
            border-radius: 16px;
            border: 2px solid var(--plan-border);
            background: linear-gradient(180deg, var(--plan-bg-1) 0%, var(--plan-bg-2) 100%);
            padding: 1.1rem 0.85rem 1rem;
            text-align: center;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.15rem;
            min-height: 210px;
            overflow: hidden;
        }
        .plan-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: linear-gradient(90deg, #10B981, #059669);
            opacity: 0;
            transition: opacity 0.25s ease;
        }
        .plan-card:hover {
            border-color: var(--green-200);
            transform: translateY(-4px);
            box-shadow: 0 14px 30px rgba(5, 71, 42, 0.15);
        }
        body.dark-mode .plan-card:hover {
            border-color: rgba(16, 185, 129, 0.4);
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.4);
        }
        .plan-card:hover::before { opacity: 1; }
        .plan-card.selected {
            border-color: var(--primary);
            background: linear-gradient(180deg, var(--green-50) 0%, var(--plan-bg-1) 100%);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.15), 0 10px 26px rgba(5, 71, 42, 0.15);
        }
        body.dark-mode .plan-card.selected {
            border-color: var(--primary-light);
            background: linear-gradient(180deg, rgba(16, 185, 129, 0.1) 0%, var(--plan-bg-1) 100%);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2), 0 10px 26px rgba(0, 0, 0, 0.4);
        }
        .plan-card.selected::before { opacity: 1; }
        .plan-card input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        /* Checkmark */
        .plan-card-check {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 24px; height: 24px;
            border-radius: 50%;
            background: linear-gradient(135deg, #10B981, #059669);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            opacity: 0;
            transform: scale(0.6) rotate(-45deg);
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.4);
        }
        .plan-card.selected .plan-card-check {
            opacity: 1;
            transform: scale(1) rotate(0);
        }

        /* Popular badge */
        .plan-card-popular {
            position: absolute;
            top: 10px;
            left: -28px;
            background: linear-gradient(135deg, #F59E0B, #D97706);
            color: #fff;
            font-size: 0.55rem;
            font-weight: 800;
            padding: 0.22rem 2.2rem;
            transform: rotate(-45deg);
            letter-spacing: 0.05em;
            box-shadow: 0 2px 8px rgba(245, 158, 11, 0.4);
        }

        /* Row 1: Name */
        .plan-card-name {
            font-size: 0.9rem;
            font-weight: 800;
            color: var(--plan-name-color);
            line-height: 1.2;
            margin-bottom: 0.15rem;
            word-break: break-word;
            padding-right: 0.5rem;
            transition: color 0.3s ease;
        }

        /* Row 2: Cycle */
        .plan-card-cycle {
            font-size: 0.68rem;
            font-weight: 700;
            color: var(--plan-cycle-color);
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 0.55rem;
            transition: color 0.3s ease;
        }

        /* Divider */
        .plan-card-divider {
            width: 100%;
            height: 1px;
            background: repeating-linear-gradient(
                to right,
                var(--plan-divider) 0,
                var(--plan-divider) 4px,
                transparent 4px,
                transparent 8px
            );
            margin: 0.35rem 0 0.6rem;
            transition: background 0.3s ease;
        }

        /* Row 3: Trial */
        .plan-card-trial {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.2rem;
            margin-bottom: 0.65rem;
        }
        .plan-card-trial-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            border-radius: 20px;
            background: linear-gradient(135deg, var(--plan-trial-bg-1), var(--plan-trial-bg-2));
            color: var(--plan-trial-color);
            font-size: 0.66rem;
            font-weight: 800;
            white-space: nowrap;
            border: 1px solid var(--plan-trial-border);
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.2);
            transition: all 0.3s ease;
        }
        .plan-card-trial-badge i { font-size: 0.6rem; }

        /* Row 4: Price */
        .plan-card-price {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.1rem;
            margin-top: auto;
        }
        .plan-card-price-value {
            font-size: 1.1rem;
            font-weight: 900;
            color: var(--plan-price-color);
            line-height: 1.1;
            letter-spacing: -0.02em;
            transition: color 0.3s ease;
        }
        .plan-card-price-sub {
            font-size: 0.62rem;
            color: var(--plan-price-sub);
            font-weight: 600;
            transition: color 0.3s ease;
        }

        /* ============================================================
           ALERTS
           ============================================================ */
        .alert-error {
            background: linear-gradient(135deg, var(--alert-bg-1), var(--alert-bg-2));
            color: var(--alert-text);
            border-left: 4px solid var(--danger);
            border-radius: 12px;
            padding: 1rem 1.15rem;
            font-size: 0.85rem;
            margin-bottom: 1.25rem;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.1);
            transition: background 0.3s ease, color 0.3s ease;
        }
        .alert-error ul { margin: 0.5rem 0 0; padding-left: 1.2rem; }
        .alert-error li { margin-bottom: 0.25rem; }

        /* ============================================================
           SUBMIT BUTTON — REDESIGNED
           ============================================================ */
        .btn-register-submit {
            position: relative;
            width: 100%;
            padding: 1rem 1.5rem;
            font-size: 0.95rem;
            font-weight: 800;
            color: #fff;
            background: linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%);
            border: none;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            box-shadow: 0 8px 24px rgba(5, 71, 42, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.1);
            margin-top: 1.5rem;
            overflow: hidden;
            letter-spacing: 0.02em;
        }
        body.dark-mode .btn-register-submit {
            background: linear-gradient(135deg, #10B981 0%, #059669 50%, #047857 100%);
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.45), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        }
        .btn-register-submit::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.4), transparent 60%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .btn-register-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 32px rgba(5, 71, 42, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.15);
        }
        body.dark-mode .btn-register-submit:hover {
            box-shadow: 0 14px 32px rgba(16, 185, 129, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.15);
        }
        .btn-register-submit:hover::before { opacity: 1; }
        .btn-register-submit:active {
            transform: translateY(-1px);
        }
        .btn-register-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        .btn-register-submit i {
            font-size: 1rem;
            transition: transform 0.3s ease;
        }
        .btn-register-submit:hover i {
            transform: translateX(4px) scale(1.1);
        }
        .btn-register-submit.loading i {
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Loading state */
        .btn-register-submit .btn-text { position: relative; z-index: 1; }
        .btn-register-submit .btn-icon { position: relative; z-index: 1; }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 767.98px) {
            .form-grid { grid-template-columns: 1fr; }
            .register-body { padding: 1.5rem; }
            .register-header { padding: 1.5rem; }
            .steps { display: none; }
        }
        @media (max-width: 575.98px) {
            .register-body { padding: 1.25rem; }
            .register-title { font-size: 1.2rem; }
            .register-header { padding: 1.25rem; }
            .plan-grid { grid-template-columns: 1fr; }
            body.register-page { padding: 10px; }
            .trust-badges { gap: 0.35rem; }
            .trust-badge { font-size: 0.62rem; padding: 0.3rem 0.55rem; }
            .register-dark-toggle { width: 38px; height: 38px; font-size: 0.85rem; }
            .login-link { padding: 0.5rem 0.85rem; font-size: 0.75rem; }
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
        <!-- HEADER -->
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
                <div class="register-header-right">
                    <!-- DARK MODE TOGGLE -->
                    <button class="register-dark-toggle" id="darkModeToggle" title="Toggle dark mode" aria-label="Toggle dark mode">
                        <i class="fas fa-moon icon-moon"></i>
                        <i class="fas fa-sun icon-sun"></i>
                    </button>
                    <!-- LOGIN LINK -->
                    <a href="<?= APP_URL ?>/auth/login.php" class="login-link">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </a>
                </div>
            </div>
            <div class="trust-badges">
                <span class="trust-badge"><i class="fas fa-gift"></i> 14 days free trial</span>
                <span class="trust-badge"><i class="fas fa-credit-card"></i> No credit card</span>
                <span class="trust-badge"><i class="fas fa-ban"></i> Cancel anytime</span>
            </div>
        </div>

        <!-- BODY -->
        <div class="register-body">
            <h2 class="register-title">Create your pharmacy account</h2>
            <p class="register-subtitle">Anza na trial ya bure ya siku 14 — lipia baadaye.</p>

            <!-- STEP INDICATOR -->
            <div class="steps">
                <div class="step active" data-step="1">
                    <div class="step-circle">1</div>
                    <div class="step-label">Pharmacy</div>
                </div>
                <div class="step-line"></div>
                <div class="step" data-step="2">
                    <div class="step-circle">2</div>
                    <div class="step-label">Owner</div>
                </div>
                <div class="step-line"></div>
                <div class="step" data-step="3">
                    <div class="step-circle">3</div>
                    <div class="step-label">Package</div>
                </div>
            </div>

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

            <form method="post" novalidate id="registerForm">
                <?= csrf_field() ?>

                <!-- SECTION 1: PHARMACY INFO -->
                <div class="form-section" data-section="1">
                    <div class="section-header">
                        <div class="section-icon"><i class="fas fa-store"></i></div>
                        <div>
                            <h3 class="section-title">Pharmacy Information</h3>
                            <p class="section-sub">Basic details about your pharmacy.</p>
                        </div>
                    </div>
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
                    </div>
                </div>

                <!-- SECTION 2: OWNER ACCOUNT -->
                <div class="form-section" data-section="2">
                    <div class="section-header">
                        <div class="section-icon"><i class="fas fa-key"></i></div>
                        <div>
                            <h3 class="section-title">Owner Account</h3>
                            <p class="section-sub">Login credentials for your admin account.</p>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-field">
                            <label><i class="fas fa-user"></i> Username <span class="required">*</span></label>
                            <input type="text" name="username" class="form-input" required
                                   pattern="[a-zA-Z0-9_]+"
                                   placeholder="e.g., john_doe"
                                   value="<?= e($old['username']) ?>">
                            <span class="form-help"><i class="fas fa-info-circle"></i> Letters, numbers, underscores. Min 3 characters.</span>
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
                            <span class="form-help"><i class="fas fa-info-circle"></i> Minimum 6 characters.</span>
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
                            <span class="form-help"><i class="fas fa-info-circle"></i> Must match the password above.</span>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: PACKAGE -->
                <div class="form-section" data-section="3">
                    <div class="section-header">
                        <div class="section-icon"><i class="fas fa-box-open"></i></div>
                        <div>
                            <h3 class="section-title">Subscription Package</h3>
                            <p class="section-sub">Chagua package — trial ya siku 14 itaanza mara moja.</p>
                        </div>
                    </div>
                    <div class="plan-grid">
                        <?php foreach ($plans as $plan):
                            $is_selected = ($old['plan_id'] == $plan['id']) || (empty($old['plan_id']) && $default_plan_id == $plan['id']);
                            $cycle_label = $cycle_labels[$plan['billing_cycle']] ?? ucfirst($plan['billing_cycle']);
                            $trial_days  = $TRIAL_DAYS; // ✅ FORCED 14
                            $is_popular  = ($plan['plan_code'] === 'BUSINESS-M' || $plan['plan_code'] === 'STARTER-M');
                        ?>
                            <label class="plan-card <?= $is_selected ? 'selected' : '' ?>">
                                <input type="radio" name="plan_id" value="<?= (int)$plan['id'] ?>"
                                       <?= $is_selected ? 'checked' : '' ?> required>

                                <?php if ($is_popular): ?>
                                    <span class="plan-card-popular">POPULAR</span>
                                <?php endif; ?>

                                <span class="plan-card-check">
                                    <i class="fas fa-check"></i>
                                </span>

                                <div class="plan-card-name"><?= e($plan['plan_name']) ?></div>
                                <div class="plan-card-cycle"><?= e($cycle_label) ?></div>
                                <div class="plan-card-divider"></div>
                                <div class="plan-card-trial">
                                    <span class="plan-card-trial-badge">
                                        <i class="fas fa-gift"></i>
                                        <?= $trial_days ?> days free
                                    </span>
                                </div>
                                <div class="plan-card-price">
                                    <span class="plan-card-price-value">TSh <?= number_format($plan['price']) ?></span>
                                    <span class="plan-card-price-sub">baada ya trial</span>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <span class="form-help" style="margin-top:0.75rem;">
                        <i class="fas fa-info-circle"></i>
                        Chagua package — trial ya siku <strong>14</strong> itaanza mara moja. Baada ya trial kuisha, utahitaji kulipia.
                    </span>
                </div>

                <!-- SUBMIT -->
                <button type="submit" class="btn-register-submit" id="submitBtn">
                    <i class="fas fa-check-circle btn-icon"></i>
                    <span class="btn-text">Register Pharmacy</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        // ============================================================
        // DARK MODE TOGGLE
        // ============================================================
        (function() {
            const toggle = document.getElementById('darkModeToggle');
            if (!toggle) return;

            // Load saved preference
            if (localStorage.getItem('darkMode') === 'enabled') {
                document.body.classList.add('dark-mode');
            }

            toggle.addEventListener('click', function() {
                document.body.classList.toggle('dark-mode');
                const isDark = document.body.classList.contains('dark-mode');
                localStorage.setItem('darkMode', isDark ? 'enabled' : 'disabled');
            });
        })();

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

        // Submit loading state
        document.getElementById('registerForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.classList.add('loading');
            btn.querySelector('.btn-text').textContent = 'Registering...';
            btn.querySelector('.btn-icon').className = 'fas fa-spinner btn-icon';
        });

        // Step indicator — update on scroll/focus
        (function() {
            const steps = document.querySelectorAll('.step');
            const sections = document.querySelectorAll('.form-section');
            const lines = document.querySelectorAll('.step-line');

            function updateSteps(activeStep) {
                steps.forEach((s, i) => {
                    s.classList.remove('active', 'completed');
                    if (i + 1 < activeStep) s.classList.add('completed');
                    if (i + 1 === activeStep) s.classList.add('active');
                });
                lines.forEach((l, i) => {
                    l.classList.toggle('completed', i + 1 < activeStep);
                });
            }

            sections.forEach((section, idx) => {
                const inputs = section.querySelectorAll('input, textarea');
                inputs.forEach(input => {
                    input.addEventListener('focus', () => updateSteps(idx + 1));
                });
            });
        })();
    </script>

</body>
</html>