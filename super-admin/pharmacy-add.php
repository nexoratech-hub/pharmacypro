<?php
// ================================================================
// FILE: super-admin/pharmacy-add.php
// Self-contained CSS — hakuna dependency ya super-admin.css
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

// ── Fetch plans ────────────────────────────────────────────
$plans = DB::all("
    SELECT id, plan_name, plan_code, billing_cycle, price, trial_days,
           max_employees, max_products, max_branches
    FROM subscription_plans
    WHERE is_active = 1
    ORDER BY price ASC
");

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

        // Insert
        if (empty($errors)) {
            try {
                DB::conn()->beginTransaction();

                $count = (int) (DB::one("SELECT COUNT(*) AS c FROM pharmacies")['c'] ?? 0);
                $code  = 'PHARM-' . str_pad((string)($count + 1), 3, '0', STR_PAD_LEFT);
                $trial_ends = date('Y-m-d H:i:s', strtotime('+14 days'));
                $plan_id_val = $old['plan_id'] > 0 ? $old['plan_id'] : null;

                // 1. Insert pharmacy
                DB::run("
                    INSERT INTO pharmacies
                    (pharmacy_code, pharmacy_name, owner_name, email, phone, alt_phone, whatsapp,
                     region, district, address, status, trial_ends_at, subscription_plan_id,
                     created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'trial', ?, ?, NOW(), NOW())
                ", [
                    $code, $old['pharmacy_name'], $old['owner_name'], $old['email'],
                    $old['phone'], $old['alt_phone'] ?: null, $old['whatsapp'] ?: null,
                    $old['region'], $old['district'], $old['address'] ?: null,
                    $trial_ends, $plan_id_val,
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

                // 6. Assign modules
                $module_ids = [];
                if ($plan_id_val) {
                    $plan_modules = DB::all("SELECT module_id FROM plan_modules WHERE plan_id = ? AND is_enabled = 1", [$plan_id_val]);
                    foreach ($plan_modules as $pm) $module_ids[] = (int)$pm['module_id'];
                } else {
                    $default_mods = DB::all("SELECT id FROM modules WHERE default_enabled = 1");
                    foreach ($default_mods as $dm) $module_ids[] = (int)$dm['id'];
                }

                foreach ($module_ids as $mid) {
                    DB::run("
                        INSERT INTO pharmacy_modules
                        (pharmacy_id, module_id, is_enabled, enabled_at, enabled_by, created_at, updated_at)
                        VALUES (?, ?, 1, NOW(), ?, NOW(), NOW())
                    ", [$pharmacy_id, $mid, (int)$current_user['id']]);
                }

                DB::conn()->commit();

                $_SESSION['flash_success'] = "Pharmacy '{$old['pharmacy_name']}' added. Owner username: {$old['username']} (Code: {$code}).";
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

        /* ---- BUTTONS ---- */
        .sa-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.7rem 1.15rem;
            border-radius: 11px;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .sa-btn-primary {
            background: #007EFF;
            color: #fff;
            box-shadow: 0 4px 14px -2px rgba(0, 126, 255, 0.55);
        }
        .sa-btn-primary:hover { background: #0066CC; transform: translateY(-2px); color: #fff; }

        .sa-btn-ghost {
            background: #fff;
            color: var(--slate-700);
            border: 1px solid var(--slate-200);
        }
        .sa-btn-ghost:hover { border-color: var(--blue-300); background: var(--blue-50); color: var(--primary-dk); }

        /* ---- ALERTS ---- */
        .sa-alert {
            padding: 0.9rem 1.1rem;
            border-radius: 14px;
            margin-bottom: 1.25rem;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.7rem;
            line-height: 1.5;
        }
        .sa-alert.error { background: var(--red-50); color: var(--red-600); border-left: 4px solid var(--red-500); }
        .sa-alert ul { margin: 0; padding-left: 1.2rem; }
        .sa-alert li { margin-bottom: 0.25rem; }
        .sa-alert i { flex-shrink: 0; margin-top: 2px; }

        /* ---- FORM CARD ---- */
        .sa-form-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .sa-form-header {
            padding: 1.25rem 1.4rem;
            background: #007EFF;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .sa-form-header.accent {
            background: linear-gradient(135deg, #1E3A8A 0%, #1E40AF 100%);
        }

        .sa-form-header-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .sa-form-header h3 { font-size: 1.05rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-form-header p { font-size: 0.78rem; color: rgba(255, 255, 255, 0.9); margin: 2px 0 0; }

        .sa-form-body { padding: 1.5rem 1.4rem; }

        /* ---- FORM FIELDS ---- */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
        }

        .form-field {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .form-field.full { grid-column: 1 / -1; }

        .form-field label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--slate-700);
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .form-field label i { color: var(--primary); font-size: 0.75rem; }
        .form-field label .required { color: var(--red-500); font-weight: 700; }

        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            height: 44px;
            padding: 0 14px;
            border-radius: 11px;
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            color: var(--slate-800);
            font-size: 0.88rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-textarea {
            height: auto;
            min-height: 90px;
            padding: 12px 14px;
            resize: vertical;
        }

        .form-input::placeholder, .form-textarea::placeholder { color: var(--slate-400); }
        .form-input:hover, .form-textarea:hover { border-color: var(--slate-300); }
        .form-input:focus, .form-textarea:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 126, 255, 0.12);
        }

        .form-help { font-size: 0.75rem; color: var(--slate-500); margin-top: 2px; }

        /* Password field */
        .password-wrap { position: relative; }
        .password-wrap .form-input { padding-right: 44px; }
        .password-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 32px; height: 32px;
            border: none;
            background: transparent;
            color: var(--slate-500);
            cursor: pointer;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .password-toggle:hover { color: var(--primary); background: var(--blue-50); }

        /* ---- PLAN CARDS — 4 per row ---- */
        .plan-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.85rem;
            margin-top: 0.25rem;
        }

        .plan-card {
            position: relative;
            cursor: pointer;
            border-radius: 12px;
            border: 2px solid var(--slate-200);
            background: #fff;
            padding: 1rem 0.75rem;
            text-align: center;
            transition: all 0.2s ease;
        }

        .plan-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 126, 255, 0.1);
        }

        .plan-card.selected {
            border-color: var(--primary);
            background: var(--blue-50);
            box-shadow: 0 0 0 3px rgba(0, 126, 255, 0.15);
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
            background: var(--blue-50);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.2s ease;
        }

        .plan-card.selected .plan-card-icon {
            background: var(--primary);
            color: #fff;
        }

        .plan-card-title {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--slate-800);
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

        .plan-card-sub {
            font-size: 0.68rem;
            color: var(--slate-500);
        }

        /* ---- FORM ACTIONS ---- */
        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.75rem;
            padding: 1.25rem 1.4rem;
            border-top: 1px solid var(--slate-200);
            background: var(--slate-50);
            border-radius: 0 0 18px 18px;
        }

        /* ---- FOOTER (fallback) ---- */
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
            .plan-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 767.98px) {
            .form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 575.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.35rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .form-actions { flex-direction: column-reverse; }
            .form-actions .sa-btn { width: 100%; justify-content: center; }
            .plan-grid { grid-template-columns: repeat(2, 1fr); }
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
                    <h1><i class="fas fa-plus-circle"></i> Add Pharmacy</h1>
                    <p>Register a new pharmacy + owner account.</p>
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

                <!-- CARD 3: Subscription Plan -->
                <div class="sa-form-card">
                    <div class="sa-form-header">
                        <div class="sa-form-header-icon"><i class="fas fa-box-open"></i></div>
                        <div>
                            <h3>Subscription Plan</h3>
                            <p>Choose a plan or leave empty for free trial.</p>
                        </div>
                    </div>

                    <div class="sa-form-body">
                        <div class="plan-grid">
                            <!-- Trial option -->
                            <label class="plan-card <?= empty($old['plan_id']) ? 'selected' : '' ?>">
                                <input type="radio" name="plan_id" value=""
                                       <?= empty($old['plan_id']) ? 'checked' : '' ?>>
                                <div class="plan-card-body">
                                    <div class="plan-card-icon"><i class="fas fa-gift"></i></div>
                                    <div class="plan-card-title">Trial</div>
                                    <div class="plan-card-price">Free</div>
                                    <div class="plan-card-sub">14 days</div>
                                </div>
                            </label>

                            <?php foreach ($plans as $plan): ?>
                                <label class="plan-card <?= $old['plan_id'] == $plan['id'] ? 'selected' : '' ?>">
                                    <input type="radio" name="plan_id" value="<?= (int)$plan['id'] ?>"
                                           <?= $old['plan_id'] == $plan['id'] ? 'checked' : '' ?>>
                                    <div class="plan-card-body">
                                        <div class="plan-card-icon"><i class="fas fa-box-open"></i></div>
                                        <div class="plan-card-title"><?= e($plan['plan_name']) ?></div>
                                        <div class="plan-card-price">TSh <?= number_format($plan['price']) ?></div>
                                        <div class="plan-card-sub">/ <?= ucfirst($plan['billing_cycle']) ?></div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <span class="form-help" style="margin-top:0.75rem;display:block;">Leave empty to start with a 14-day free trial.</span>
                    </div>

                    <div class="form-actions">
                        <a href="<?= APP_URL ?>/super-admin/pharmacies.php" class="sa-btn sa-btn-ghost">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="sa-btn sa-btn-primary">
                            <i class="fas fa-save"></i> Save Pharmacy
                        </button>
                    </div>
                </div>

            </form>

            <!-- SHARED FOOTER -->
            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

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

        // Plan cards
        document.querySelectorAll('.plan-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.plan-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
            });
        });

        // Toggle password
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