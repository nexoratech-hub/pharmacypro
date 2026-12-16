<?php
// ================================================================
// FILE: super-admin/pharmacy-edit.php
// Edit pharmacy details — self-contained CSS
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Edit Pharmacy';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Get pharmacy ID ────────────────────────────────────────
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['flash_error'] = 'Invalid pharmacy ID.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

// ── Fetch pharmacy ─────────────────────────────────────────
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$id]);

if (!$pharmacy) {
    $_SESSION['flash_error'] = 'Pharmacy not found.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

$errors = [];

// ── Fetch plans ────────────────────────────────────────────
$plans = DB::all("
    SELECT id, plan_name, plan_code, billing_cycle, price, trial_days,
           max_employees, max_products, max_branches
    FROM subscription_plans
    WHERE is_active = 1
    ORDER BY price ASC
");

// ── Old values (for form) ──────────────────────────────────
$old = [
    'pharmacy_name' => $pharmacy['pharmacy_name'],
    'owner_name'    => $pharmacy['owner_name'],
    'email'         => $pharmacy['email'],
    'phone'         => $pharmacy['phone'],
    'alt_phone'     => $pharmacy['alt_phone'] ?? '',
    'whatsapp'      => $pharmacy['whatsapp'] ?? '',
    'region'        => $pharmacy['region'] ?? '',
    'district'      => $pharmacy['district'] ?? '',
    'address'       => $pharmacy['address'] ?? '',
    'plan_id'       => $pharmacy['subscription_plan_id'] ?? '',
    'status'        => $pharmacy['status'] ?? 'trial',
];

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
        $old['status']        = post('status', 'trial');

        // Validation
        if ($old['pharmacy_name'] === '') $errors[] = 'Pharmacy name is required.';
        if ($old['owner_name'] === '')    $errors[] = 'Owner name is required.';
        if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if ($old['phone'] === '')         $errors[] = 'Phone number is required.';
        if ($old['region'] === '')        $errors[] = 'Region is required.';
        if ($old['district'] === '')      $errors[] = 'District is required.';

        // Duplicate email check (exclude current)
        if (empty($errors)) {
            $exists = DB::one("SELECT id FROM pharmacies WHERE email = ? AND id != ?", [$old['email'], $id]);
            if ($exists) $errors[] = 'Email is already registered to another pharmacy.';
        }

        // Update
        if (empty($errors)) {
            try {
                DB::run("
                    UPDATE pharmacies
                    SET pharmacy_name = ?, owner_name = ?, email = ?, phone = ?,
                        alt_phone = ?, whatsapp = ?, region = ?, district = ?, address = ?,
                        subscription_plan_id = ?, status = ?, updated_at = NOW()
                    WHERE id = ?
                ", [
                    $old['pharmacy_name'], $old['owner_name'], $old['email'], $old['phone'],
                    $old['alt_phone'] ?: null, $old['whatsapp'] ?: null,
                    $old['region'], $old['district'], $old['address'] ?: null,
                    $old['plan_id'] > 0 ? $old['plan_id'] : null,
                    $old['status'], $id,
                ]);

                $_SESSION['flash_success'] = "Pharmacy '{$old['pharmacy_name']}' updated successfully.";
                redirect(APP_URL . '/super-admin/pharmacy-view.php?id=' . $id);
            } catch (Exception $e) {
                error_log("Update pharmacy error: " . $e->getMessage());
                $errors[] = 'Failed to update pharmacy: ' . $e->getMessage();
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

        /* ---- STATUS RADIO ---- */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-top: 0.25rem;
        }

        .status-card {
            position: relative;
            cursor: pointer;
            border-radius: 12px;
            border: 2px solid var(--slate-200);
            background: #fff;
            padding: 0.85rem 0.75rem;
            text-align: center;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .status-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .status-card.selected {
            border-color: var(--primary);
            background: var(--blue-50);
            box-shadow: 0 0 0 3px rgba(0, 126, 255, 0.15);
        }

        .status-card input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .status-card .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .status-card .status-dot.trial     { background: #F59E0B; }
        .status-card .status-dot.active    { background: #10B981; }
        .status-card .status-dot.expired   { background: #EF4444; }
        .status-card .status-dot.suspended { background: #94A3B8; }

        .status-card .status-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--slate-800);
        }

        .status-card.selected .status-label { color: var(--primary); }

        /* ---- PLAN CARDS ---- */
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
            .status-grid { grid-template-columns: repeat(2, 1fr); }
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
            .status-grid { grid-template-columns: 1fr; }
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
                    <h1><i class="fas fa-pen"></i> Edit Pharmacy</h1>
                    <p>Update details for <strong><?= e($pharmacy['pharmacy_name']) ?></strong> (<?= e($pharmacy['pharmacy_code']) ?>)</p>
                </div>
                <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                    <a href="<?= APP_URL ?>/super-admin/pharmacy-view.php?id=<?= $id ?>" class="sa-btn sa-btn-ghost">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <a href="<?= APP_URL ?>/super-admin/pharmacies.php" class="sa-btn sa-btn-ghost">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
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

                <!-- CARD 2: Status -->
                <div class="sa-form-card">
                    <div class="sa-form-header accent">
                        <div class="sa-form-header-icon"><i class="fas fa-toggle-on"></i></div>
                        <div>
                            <h3>Pharmacy Status</h3>
                            <p>Current status of the pharmacy.</p>
                        </div>
                    </div>

                    <div class="sa-form-body">
                        <div class="status-grid">
                            <label class="status-card <?= $old['status'] === 'trial' ? 'selected' : '' ?>">
                                <input type="radio" name="status" value="trial"
                                       <?= $old['status'] === 'trial' ? 'checked' : '' ?>>
                                <span class="status-dot trial"></span>
                                <span class="status-label">Trial</span>
                            </label>

                            <label class="status-card <?= $old['status'] === 'active' ? 'selected' : '' ?>">
                                <input type="radio" name="status" value="active"
                                       <?= $old['status'] === 'active' ? 'checked' : '' ?>>
                                <span class="status-dot active"></span>
                                <span class="status-label">Active</span>
                            </label>

                            <label class="status-card <?= $old['status'] === 'expired' ? 'selected' : '' ?>">
                                <input type="radio" name="status" value="expired"
                                       <?= $old['status'] === 'expired' ? 'checked' : '' ?>>
                                <span class="status-dot expired"></span>
                                <span class="status-label">Expired</span>
                            </label>

                            <label class="status-card <?= $old['status'] === 'suspended' ? 'selected' : '' ?>">
                                <input type="radio" name="status" value="suspended"
                                       <?= $old['status'] === 'suspended' ? 'checked' : '' ?>>
                                <span class="status-dot suspended"></span>
                                <span class="status-label">Suspended</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- CARD 3: Subscription Plan -->
                <div class="sa-form-card">
                    <div class="sa-form-header">
                        <div class="sa-form-header-icon"><i class="fas fa-box-open"></i></div>
                        <div>
                            <h3>Subscription Plan</h3>
                            <p>Choose a plan or leave empty for trial.</p>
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

                        <span class="form-help" style="margin-top:0.75rem;display:block;">Leave empty to use trial.</span>
                    </div>

                    <div class="form-actions">
                        <a href="<?= APP_URL ?>/super-admin/pharmacy-view.php?id=<?= $id ?>" class="sa-btn sa-btn-ghost">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="sa-btn sa-btn-primary">
                            <i class="fas fa-save"></i> Save Changes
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

        // Status cards
        document.querySelectorAll('.status-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.status-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
            });
        });
    </script>

</body>
</html>