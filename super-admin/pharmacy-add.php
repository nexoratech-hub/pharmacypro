<?php
// ================================================================
// FILE: super-admin/pharmacy-add.php
// GREEN THEME (#05472A) + Trial 14 Days kwa Modules
// ✅ Trial 14 days kwa kila module (pharmacy_modules.trial_ends_at)
// ✅ Package required (trial option imeondolewa)
// ✅ Subscription record inaundwa (status = pending)
// ✅ billing_cycle inalingana moja kwa moja na plan
// ✅ Dark mode support
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Add Pharmacy';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

$errors = [];
$old = [
    'pharmacy_name' => '',
    'owner_name'    => '',
    'email'         => '',
    'phone'         => '',
    'alt_phone'     => '',
    'whatsapp'      => '',
    'region'        => '',
    'district'      => '',
    'address'       => '',
    'plan_id'       => '',
    'username'      => '',
];

// Allowed billing cycles (sawa na subscription_plans.billing_cycle)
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

// ── Helper: Generate unique pharmacy code ──────────────────
function generate_pharmacy_code(): string {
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
        $old['alt_phone']     = trim(post('alt_phone', ''));
        $old['whatsapp']      = trim(post('whatsapp', ''));
        $old['region']        = trim(post('region', ''));
        $old['district']      = trim(post('district', ''));
        $old['address']       = trim(post('address', ''));
        $old['plan_id']       = (int) post('plan_id', 0);
        $old['username']      = trim(post('username', ''));

        $password         = post('password', '');
        $password_confirm = post('password_confirm', '');

        // Validation
        if ($old['pharmacy_name'] === '') $errors[] = 'Pharmacy name is required.';
        if ($old['owner_name'] === '')    $errors[] = 'Owner name is required.';
        if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if ($old['phone'] === '')         $errors[] = 'Phone number is required.';
        if ($old['region'] === '')        $errors[] = 'Region is required.';
        if ($old['district'] === '')      $errors[] = 'District is required.';

        // ✅ Package ni required (trial imeondolewa)
        if ($old['plan_id'] <= 0) {
            $errors[] = 'Please select a subscription package.';
        }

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

        // Duplicate checks
        if (empty($errors)) {
            $exists = DB::one("SELECT id FROM pharmacies WHERE email = ?", [$old['email']]);
            if ($exists) $errors[] = 'Email is already registered to another pharmacy.';
        }

        if (empty($errors)) {
            $user_exists = DB::one("SELECT id FROM users WHERE username = ?", [$old['username']]);
            if ($user_exists) $errors[] = 'Username is already taken. Please choose another.';
        }

        if (empty($errors)) {
            $user_email_exists = DB::one("SELECT id FROM users WHERE email = ?", [$old['email']]);
            if ($user_email_exists) $errors[] = 'Email is already used by another user account.';
        }

        // Validate plan
        if (empty($errors)) {
            $plan = DB::one("SELECT id FROM subscription_plans WHERE id = ? AND is_active = 1", [$old['plan_id']]);
            if (!$plan) {
                $errors[] = 'Selected package is not valid or is inactive.';
            }
        }

        // Insert
        if (empty($errors)) {
            try {
                DB::conn()->beginTransaction();

                $code = generate_pharmacy_code();
                $plan_id_val = $old['plan_id'];

                // Billing cycle → subscription period
                $plan_data = DB::one("SELECT plan_name, price, billing_cycle, trial_days FROM subscription_plans WHERE id = ?", [$plan_id_val]);
                $billing_cycle = $plan_data['billing_cycle'] ?? 'monthly';
                if (!in_array($billing_cycle, $allowed_cycles, true)) $billing_cycle = 'monthly';

                $period_days = $cycle_period_days[$billing_cycle] ?? 30;

                $sub_starts = date('Y-m-d H:i:s');
                $sub_ends   = date('Y-m-d H:i:s', strtotime('+' . $period_days . ' days'));

                // ✅ Trial 14 days kwa modules (kila module ina trial yake)
                $module_trial_days = (int)($plan_data['trial_days'] ?? 14);
                if ($module_trial_days <= 0) $module_trial_days = 14;
                $module_trial_ends = date('Y-m-d H:i:s', strtotime('+' . $module_trial_days . ' days'));

                // 1. Insert pharmacy
                // ✅ Status = trial (subscription ni pending — ita-activate baada ya Mark Paid)
                // ✅ trial_ends_at = module trial end (pharmacy-level trial)
                DB::run("
                    INSERT INTO pharmacies
                    (pharmacy_code, pharmacy_name, owner_name, email, phone, alt_phone, whatsapp,
                     region, district, address, status, subscription_starts_at, subscription_ends_at,
                     trial_ends_at, subscription_plan_id, last_payment_at,
                     created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'trial', ?, ?, ?, ?, NULL, NOW(), NOW())
                ", [
                    $code, $old['pharmacy_name'], $old['owner_name'], $old['email'],
                    $old['phone'], $old['alt_phone'] ?: null, $old['whatsapp'] ?: null,
                    $old['region'], $old['district'], $old['address'] ?: null,
                    $sub_starts, $sub_ends,
                    $module_trial_ends,
                    $plan_id_val,
                ]);

                $pharmacy_id = (int) DB::lastId();

                // 2. Get role
                $role = DB::one("SELECT id FROM roles WHERE role_code = 'pharmacy_owner' LIMIT 1");
                $role_id = $role ? (int)$role['id'] : 2;

                // 3. Create owner
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                DB::run("
                    INSERT INTO users
                    (pharmacy_id, branch_id, role_id, full_name, username, email, phone,
                     password_hash, status, must_change_password, created_by,
                     created_at, updated_at)
                    VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 'active', 0, ?, NOW(), NOW())
                ", [
                    $pharmacy_id, $role_id, $old['owner_name'], $old['username'],
                    $old['email'], $old['phone'], $password_hash, (int)$current_user['id'],
                ]);

                $owner_user_id = (int) DB::lastId();

                // 4. Create HQ branch
                DB::run("
                    INSERT INTO branches
                    (pharmacy_id, branch_code, branch_name, phone, alt_phone, whatsapp, email,
                     region, district, address, is_headquarters, manager_name, status,
                     created_at, updated_at)
                    VALUES (?, 'HQ', ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, 'active', NOW(), NOW())
                ", [
                    $pharmacy_id, $old['pharmacy_name'] . ' - HQ',
                    $old['phone'], $old['alt_phone'] ?: null, $old['whatsapp'] ?: null,
                    $old['email'], $old['region'], $old['district'],
                    $old['address'] ?: null, $old['owner_name'],
                ]);

                $branch_id = (int) DB::lastId();

                // 5. Assign owner to branch
                DB::run("UPDATE users SET branch_id = ? WHERE id = ?", [$branch_id, $owner_user_id]);

                // 6. Assign modules — Plan-based + Trial 14 days kwa kila module
                $module_ids = [];
                $plan_modules = DB::all(
                    "SELECT module_id FROM plan_modules WHERE plan_id = ? AND is_enabled = 1",
                    [$plan_id_val]
                );
                foreach ($plan_modules as $pm) {
                    $module_ids[] = (int)$pm['module_id'];
                }

                // Fallback: kama plan haina modules, tumia modules zote
                if (empty($module_ids)) {
                    $all_mods = DB::all("SELECT id FROM modules ORDER BY sort_order ASC");
                    foreach ($all_mods as $am) {
                        $module_ids[] = (int)$am['id'];
                    }
                }

                // ✅ Insert pharmacy_modules — na trial_ends_at
                foreach ($module_ids as $mid) {
                    DB::run("
                        INSERT INTO pharmacy_modules
                        (pharmacy_id, module_id, is_enabled, enabled_at, trial_ends_at, enabled_by, created_at, updated_at)
                        VALUES (?, ?, 1, NOW(), ?, ?, NOW(), NOW())
                    ", [$pharmacy_id, $mid, $module_trial_ends, (int)$current_user['id']]);
                }

                // 7. Create initial subscription record (pending)
                // ✅ billing_cycle inalingana moja kwa moja na plan
                $invoice = 'INV-' . date('Ymd') . '-' . str_pad((string)$pharmacy_id, 4, '0', STR_PAD_LEFT);

                // Hakikisha invoice unique
                $inv_exists = DB::one("SELECT id FROM subscriptions WHERE invoice_number = ?", [$invoice]);
                if ($inv_exists) {
                    $invoice .= '-' . substr(uniqid(), -4);
                }

                DB::run("
                    INSERT INTO subscriptions
                    (pharmacy_id, plan_id, invoice_number, billing_cycle, amount, status,
                     period_start, period_end, paid_at, verified_by,
                     created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, NULL, NULL, NOW(), NOW())
                ", [
                    $pharmacy_id, $plan_id_val, $invoice,
                    $billing_cycle,
                    (float)($plan_data['price'] ?? 0),
                    $sub_starts, $sub_ends,
                ]);

                DB::conn()->commit();

                $_SESSION['flash_success'] = "Pharmacy '{$old['pharmacy_name']}' added (Code: {$code}). "
                    . "Owner username: {$old['username']}. "
                    . "Plan: " . ($plan_data['plan_name'] ?? 'Package') . " — subscription imeundwa kama PENDING. "
                    . "Nenda kwenye Subscriptions kui-activate (Mark Paid). "
                    . "Modules trial: {$module_trial_days} days.";
                redirect(APP_URL . '/super-admin/pharmacies.php');

            } catch (Exception $e) {
                if (DB::conn()->inTransaction()) DB::conn()->rollBack();
                error_log("Add pharmacy error: " . $e->getMessage());
                $errors[] = 'Failed to add pharmacy: ' . $e->getMessage();
            }
        }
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

            --bg-body: #F8FAFC;
            --bg-card: #ffffff;
            --text-primary: #1E293B;
            --text-secondary: #64748B;
            --text-muted: #94A3B8;
            --border-color: #E2E8F0;
            --input-bg: #F8FAFC;
            --input-bg-focus: #ffffff;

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
            max-width: 1600px;
            margin: 0 auto;
            width: 100%;
        }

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

        .sa-alert {
            padding: 0.9rem 1rem;
            border-radius: 12px;
            margin-bottom: 1.15rem;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            line-height: 1.5;
        }
        .sa-alert.error {
            background: var(--red-50);
            color: var(--red-600);
            border-left: 4px solid var(--red-500);
        }
        .sa-alert ul { margin: 0; padding-left: 1.2rem; }
        .sa-alert li { margin-bottom: 0.25rem; }
        .sa-alert i { flex-shrink: 0; margin-top: 2px; }

        .sa-form-card {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            margin-bottom: 1.25rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        .sa-form-header {
            padding: 1.1rem 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sa-form-header.accent {
            background: linear-gradient(135deg, #064E3B 0%, #05472A 100%);
        }
        .sa-form-header.packages {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .sa-form-header-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-form-header h3 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #fff;
            margin: 0;
        }
        .sa-form-header p {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.85);
            margin: 2px 0 0;
        }

        .sa-form-body { padding: 1.25rem 1.25rem; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.1rem;
        }
        .form-field {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .form-field.full { grid-column: 1 / -1; }

        .form-field label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .form-field label i {
            color: var(--primary);
            font-size: 0.7rem;
        }
        body.dark-mode .form-field label i { color: var(--primary-lt); }
        .form-field label .required {
            color: var(--red-500);
            font-weight: 700;
        }

        .form-input,
        .form-select,
        .form-textarea {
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
        .form-textarea {
            height: auto;
            min-height: 85px;
            padding: 10px 12px;
            resize: vertical;
        }
        .form-input::placeholder, .form-textarea::placeholder {
            color: var(--text-muted);
        }
        .form-input:hover, .form-textarea:hover {
            border-color: var(--slate-300);
        }
        .form-input:focus, .form-textarea:focus {
            background: var(--input-bg-focus);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .form-input:focus,
        body.dark-mode .form-textarea:focus {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
        }
        .form-help {
            font-size: 0.72rem;
            color: var(--text-secondary);
            margin-top: 2px;
        }

        /* Password field */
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
            color: var(--text-secondary);
            cursor: pointer;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .password-toggle:hover {
            color: var(--primary);
            background: var(--green-50);
        }

        /* Plan cards */
        .plan-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-top: 0.25rem;
        }
        .plan-card {
            position: relative;
            cursor: pointer;
            border-radius: 12px;
            border: 2px solid var(--border-color);
            background: var(--bg-card);
            padding: 0.9rem 0.65rem;
            text-align: center;
            transition: all 0.2s ease;
        }
        .plan-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(5, 71, 42, 0.1);
        }
        .plan-card.selected {
            border-color: var(--primary);
            background: var(--green-50);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.15);
        }
        body.dark-mode .plan-card.selected {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }
        .plan-card input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .plan-card-icon {
            width: 40px; height: 40px;
            margin: 0 auto 0.5rem;
            border-radius: 10px;
            background: var(--green-50);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.2s ease;
        }
        body.dark-mode .plan-card-icon { color: var(--primary-lt); }
        .plan-card.selected .plan-card-icon {
            background: var(--primary);
            color: #fff;
        }
        body.dark-mode .plan-card.selected .plan-card-icon {
            background: var(--primary-lt);
            color: #fff;
        }
        .plan-card-title {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .plan-card-price {
            font-size: 0.92rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 0.15rem;
        }
        body.dark-mode .plan-card-price { color: var(--primary-lt); }
        .plan-card-sub {
            font-size: 0.68rem;
            color: var(--text-secondary);
        }
        .plan-card-limits {
            margin-top: 0.35rem;
            padding-top: 0.35rem;
            border-top: 1px dashed var(--border-color);
            font-size: 0.65rem;
            color: var(--text-secondary);
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .plan-card-limits span {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
        }
        .plan-card-limits i {
            color: var(--green-600);
            font-size: 0.6rem;
        }

        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.65rem;
            padding: 1.1rem 1.25rem;
            border-top: 1px solid var(--border-color);
            background: var(--slate-100);
        }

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

        @media (max-width: 991.98px) {
            .plan-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 767.98px) {
            .form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 575.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .form-actions { flex-direction: column-reverse; }
            .form-actions .sa-btn { width: 100%; justify-content: center; }
            .plan-grid { grid-template-columns: 1fr; }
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
                    <h1><i class="fas fa-plus-circle"></i> Add Pharmacy</h1>
                    <p>Register a new pharmacy + owner account + package.</p>
                </div>
                <a href="<?= APP_URL ?>/super-admin/pharmacies.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Pharmacies
                </a>
            </div>

            <!-- Errors -->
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

            <!-- Form -->
            <form method="post" novalidate>
                <?= csrf_field() ?>

                <!-- CARD 1: Pharmacy Information -->
                <div class="sa-form-card">
                    <div class="sa-form-header">
                        <div class="sa-form-header-icon"><i class="fas fa-hospital"></i></div>
                        <div>
                            <h3>Pharmacy Information</h3>
                            <p>Basic details about the pharmacy.</p>
                        </div>
                    </div>

                    <div class="sa-form-body">
                        <div class="form-grid">

                            <div class="form-field">
                                <label for="pharmacy_name">
                                    <i class="fas fa-store"></i>
                                    Pharmacy Name <span class="required">*</span>
                                </label>
                                <input type="text" id="pharmacy_name" name="pharmacy_name" class="form-input"
                                       placeholder="e.g., PharmacyPro Demo"
                                       value="<?= e($old['pharmacy_name']) ?>"
                                       required autofocus>
                            </div>

                            <div class="form-field">
                                <label for="owner_name">
                                    <i class="fas fa-user-tie"></i>
                                    Owner Name <span class="required">*</span>
                                </label>
                                <input type="text" id="owner_name" name="owner_name" class="form-input"
                                       placeholder="e.g., John Doe"
                                       value="<?= e($old['owner_name']) ?>"
                                       required>
                            </div>

                            <div class="form-field">
                                <label for="email">
                                    <i class="fas fa-envelope"></i>
                                    Email <span class="required">*</span>
                                </label>
                                <input type="email" id="email" name="email" class="form-input"
                                       placeholder="e.g., owner@pharmacy.co.tz"
                                       value="<?= e($old['email']) ?>"
                                       required>
                            </div>

                            <div class="form-field">
                                <label for="phone">
                                    <i class="fas fa-phone"></i>
                                    Phone <span class="required">*</span>
                                </label>
                                <input type="tel" id="phone" name="phone" class="form-input"
                                       placeholder="e.g., +255712345678"
                                       value="<?= e($old['phone']) ?>"
                                       required>
                            </div>

                            <div class="form-field">
                                <label for="alt_phone">
                                    <i class="fas fa-phone-volume"></i>
                                    Alternative Phone
                                </label>
                                <input type="tel" id="alt_phone" name="alt_phone" class="form-input"
                                       placeholder="Optional"
                                       value="<?= e($old['alt_phone']) ?>">
                            </div>

                            <div class="form-field">
                                <label for="whatsapp">
                                    <i class="fab fa-whatsapp"></i>
                                    WhatsApp
                                </label>
                                <input type="tel" id="whatsapp" name="whatsapp" class="form-input"
                                       placeholder="Optional"
                                       value="<?= e($old['whatsapp']) ?>">
                            </div>

                            <div class="form-field">
                                <label for="region">
                                    <i class="fas fa-map"></i>
                                    Region <span class="required">*</span>
                                </label>
                                <input type="text" id="region" name="region" class="form-input"
                                       placeholder="e.g., Dar es Salaam"
                                       value="<?= e($old['region']) ?>"
                                       required>
                            </div>

                            <div class="form-field">
                                <label for="district">
                                    <i class="fas fa-location-dot"></i>
                                    District <span class="required">*</span>
                                </label>
                                <input type="text" id="district" name="district" class="form-input"
                                       placeholder="e.g., Kinondoni"
                                       value="<?= e($old['district']) ?>"
                                       required>
                            </div>

                            <div class="form-field full">
                                <label for="address">
                                    <i class="fas fa-map-pin"></i>
                                    Physical Address
                                </label>
                                <textarea id="address" name="address" class="form-textarea"
                                          placeholder="e.g., Mikocheni, Dar es Salaam"><?= e($old['address']) ?></textarea>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- CARD 2: Owner Account -->
                <div class="sa-form-card">
                    <div class="sa-form-header accent">
                        <div class="sa-form-header-icon"><i class="fas fa-key"></i></div>
                        <div>
                            <h3>Owner Account</h3>
                            <p>Login credentials for the pharmacy owner (admin).</p>
                        </div>
                    </div>

                    <div class="sa-form-body">
                        <div class="form-grid">

                            <div class="form-field">
                                <label for="username">
                                    <i class="fas fa-user"></i>
                                    Username <span class="required">*</span>
                                </label>
                                <input type="text" id="username" name="username" class="form-input"
                                       placeholder="e.g., john_doe"
                                       value="<?= e($old['username']) ?>"
                                       pattern="[a-zA-Z0-9_]+"
                                       autocomplete="off"
                                       required>
                                <span class="form-help">Letters, numbers, and underscores only. Min 3 characters.</span>
                            </div>

                            <div class="form-field">
                                <label for="password">
                                    <i class="fas fa-lock"></i>
                                    Password <span class="required">*</span>
                                </label>
                                <div class="password-wrap">
                                    <input type="password" id="password" name="password" class="form-input"
                                           placeholder="Enter password"
                                           minlength="6"
                                           autocomplete="new-password"
                                           required>
                                    <button type="button" class="password-toggle" onclick="togglePwd('password', 'toggleIcon1')">
                                        <i class="fas fa-eye" id="toggleIcon1"></i>
                                    </button>
                                </div>
                                <span class="form-help">Minimum 6 characters.</span>
                            </div>

                            <div class="form-field">
                                <label for="password_confirm">
                                    <i class="fas fa-lock"></i>
                                    Confirm Password <span class="required">*</span>
                                </label>
                                <div class="password-wrap">
                                    <input type="password" id="password_confirm" name="password_confirm" class="form-input"
                                           placeholder="Re-enter password"
                                           minlength="6"
                                           autocomplete="new-password"
                                           required>
                                    <button type="button" class="password-toggle" onclick="togglePwd('password_confirm', 'toggleIcon2')">
                                        <i class="fas fa-eye" id="toggleIcon2"></i>
                                    </button>
                                </div>
                                <span class="form-help">Must match the password above.</span>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- CARD 3: Subscription Package (Required) -->
                <div class="sa-form-card">
                    <div class="sa-form-header packages">
                        <div class="sa-form-header-icon"><i class="fas fa-box-open"></i></div>
                        <div>
                            <h3>Subscription Package</h3>
                            <p>Select a package for the pharmacy. <strong>Required.</strong></p>
                        </div>
                    </div>

                    <div class="sa-form-body">
                        <div class="plan-grid">
                            <?php foreach ($plans as $plan): ?>
                                <label class="plan-card <?= $old['plan_id'] == $plan['id'] ? 'selected' : '' ?>">
                                    <input type="radio" name="plan_id" value="<?= (int)$plan['id'] ?>"
                                           <?= $old['plan_id'] == $plan['id'] ? 'checked' : '' ?>
                                           required>
                                    <div class="plan-card-body">
                                        <div class="plan-card-icon"><i class="fas fa-box-open"></i></div>
                                        <div class="plan-card-title"><?= e($plan['plan_name']) ?></div>
                                        <div class="plan-card-price">TSh <?= number_format($plan['price']) ?></div>
                                        <div class="plan-card-sub">/ <?= e($cycle_labels[$plan['billing_cycle']] ?? ucfirst($plan['billing_cycle'])) ?></div>
                                        <div class="plan-card-limits">
                                            <span><i class="fas fa-code-branch"></i> <?= $plan['max_branches'] >= 999 ? '∞' : $plan['max_branches'] ?> branches</span>
                                            <span><i class="fas fa-users"></i> <?= $plan['max_employees'] >= 999 ? '∞' : $plan['max_employees'] ?> employees</span>
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <?php if (empty($plans)): ?>
                            <div style="text-align:center;padding:1.5rem;color:var(--text-secondary);">
                                <i class="fas fa-box-open" style="font-size:2rem;margin-bottom:0.5rem;display:block;"></i>
                                <p style="margin:0;font-size:0.85rem;">No active packages available. Please create packages first.</p>
                                <a href="<?= APP_URL ?>/super-admin/plans.php" class="sa-btn sa-btn-primary" style="margin-top:0.75rem;">
                                    <i class="fas fa-plus"></i> Manage Packages
                                </a>
                            </div>
                        <?php else: ?>
                            <span class="form-help" style="margin-top:0.75rem;display:block;">
                                <i class="fas fa-info-circle"></i>
                                Pharmacy itaanza kama <strong>trial</strong>, subscription record itaundwa kama <strong>pending</strong>
                                (ita-activate baada ya Mark Paid kwenye Subscriptions), na modules zitaanza na <strong>trial 14 days</strong>.
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions">
                        <a href="<?= APP_URL ?>/super-admin/pharmacies.php" class="sa-btn sa-btn-ghost">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="sa-btn sa-btn-primary" <?= empty($plans) ? 'disabled' : '' ?>>
                            <i class="fas fa-save"></i> Save Pharmacy
                        </button>
                    </div>
                </div>

            </form>

            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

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

        document.querySelectorAll('.plan-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.plan-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
            });
        });

        function togglePwd(inputId, iconId) {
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
    </script>

</body>
</html>