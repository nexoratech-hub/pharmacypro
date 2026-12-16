<?php
// ================================================================
// FILE: admin/settings.php
// Pharmacy Settings — General, Business, Receipt, Regional, Logo
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Settings';

if ($pharmacy_id <= 0) {
    redirect(APP_URL . '/auth/logout.php');
}

// ── Fetch pharmacy ─────────────────────────────────────────
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);
if (!$pharmacy) {
    redirect(APP_URL . '/auth/logout.php');
}

// ── Fetch pharmacy_settings (key-value) ────────────────────
$settings_rows = DB::all("SELECT setting_key, setting_value FROM pharmacy_settings WHERE pharmacy_id = ?", [$pharmacy_id]);
$settings = [];
foreach ($settings_rows as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

// Default settings
$defaults = [
    'sidebar_logo_size'  => '40',
    'company_phone'      => $pharmacy['phone'] ?? '',
    'company_alt_phone'  => $pharmacy['alt_phone'] ?? '',
    'company_whatsapp'   => $pharmacy['whatsapp'] ?? '',
    'company_website'    => $pharmacy['website'] ?? '',
    'receipt_header'     => $pharmacy['pharmacy_name'] ?? '',
    'receipt_footer'     => 'Asante kwa kununua!',
    'invoice_prefix'     => 'INV',
    'timezone'           => 'Africa/Dar_es_Salaam',
    'date_format'        => 'd/m/Y',
    'language'           => 'sw',
];
foreach ($defaults as $k => $v) {
    if (!isset($settings[$k])) $settings[$k] = $v;
}

$errors = [];

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid.';
    } else {
        $action = post('action', 'save_settings');

        // Save settings
        $keys_to_save = [
            'company_phone', 'company_alt_phone', 'company_whatsapp', 'company_website',
            'receipt_header', 'receipt_footer', 'invoice_prefix',
            'timezone', 'date_format', 'language',
        ];

        try {
            foreach ($keys_to_save as $key) {
                if (isset($_POST[$key])) {
                    $value = trim((string) $_POST[$key]);
                    $exists = DB::one("SELECT id FROM pharmacy_settings WHERE pharmacy_id = ? AND setting_key = ?", [$pharmacy_id, $key]);
                    if ($exists) {
                        DB::run("UPDATE pharmacy_settings SET setting_value = ?, updated_at = NOW() WHERE pharmacy_id = ? AND setting_key = ?", [$value, $pharmacy_id, $key]);
                    } else {
                        DB::run("INSERT INTO pharmacy_settings (pharmacy_id, setting_key, setting_value, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())", [$pharmacy_id, $key, $value]);
                    }
                }
            }

            // Update pharmacy basic info
            $pharmacy_name = trim(post('pharmacy_name', ''));
            $owner_name    = trim(post('owner_name', ''));
            $phone         = trim(post('phone', ''));
            $region        = trim(post('region', ''));
            $district      = trim(post('district', ''));
            $address       = trim(post('address', ''));

            if ($pharmacy_name !== '') {
                DB::run("
                    UPDATE pharmacies
                    SET pharmacy_name = ?, owner_name = ?, phone = ?, region = ?, district = ?, address = ?, updated_at = NOW()
                    WHERE id = ?
                ", [$pharmacy_name, $owner_name, $phone, $region, $district, $address ?: null, $pharmacy_id]);
            }

            $_SESSION['flash_success'] = 'Settings saved successfully.';
            redirect(APP_URL . '/admin/settings.php');
        } catch (Exception $e) {
            error_log("Save settings error: " . $e->getMessage());
            $errors[] = 'Failed to save settings: ' . $e->getMessage();
        }
    }
}

// Re-fetch pharmacy after POST
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);
$pharmacy_name = $pharmacy['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy_logo = $pharmacy['logo'] ?? null;
$full_name     = $current_user['full_name'] ?? 'Admin';
$role_label    = 'Administrator';

$current_page = basename($_SERVER['PHP_SELF']);

require __DIR__ . '/../includes/admin-sidebar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($pharmacy_name) ?></title>

    <!-- FAVICON -->
    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           SETTINGS PAGE — Self-contained CSS
           ============================================================ */

        :root {
            --primary:    #007EFF;
            --primary-dk: #0066CC;

            --blue-50:    #EFF6FF;
            --blue-100:   #DBEAFE;
            --blue-200:   #BFDBFE;
            --blue-300:   #93C5FD;
            --blue-700:   #1D4ED8;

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

        html, body { width: 100%; overflow-x: hidden; }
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
            width: calc(100% - var(--sidebar-w));
            max-width: calc(100% - var(--sidebar-w));
            transition: margin-left 0.3s cubic-bezier(0.16, 1, 0.3, 1),
                        width 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            z-index: 1;
            overflow-x: hidden;
        }

        body.sidebar-collapsed .sa-main {
            margin-left: var(--sidebar-w-collapsed);
            width: calc(100% - var(--sidebar-w-collapsed));
            max-width: calc(100% - var(--sidebar-w-collapsed));
        }

        @media (max-width: 991.98px) {
            .sa-main { margin-left: 0; width: 100%; max-width: 100%; }
        }

        .sa-content { padding: 1.75rem; max-width: 1600px; margin: 0 auto; width: 100%; }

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
            font-family: inherit;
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
        .sa-alert.success { background: var(--green-50); color: var(--green-700); border-left: 4px solid var(--green-500); }
        .sa-alert.error { background: var(--red-50); color: var(--red-600); border-left: 4px solid var(--red-500); }
        .sa-alert ul { margin: 0; padding-left: 1.2rem; }
        .sa-alert i { flex-shrink: 0; }

        /* ---- TABS ---- */
        .settings-tabs {
            display: flex;
            gap: 0.35rem;
            margin-bottom: 1.5rem;
            border-bottom: 1px solid var(--slate-200);
            overflow-x: auto;
            padding-bottom: 0;
        }

        .settings-tab-btn {
            padding: 0.85rem 1.25rem;
            background: none;
            border: none;
            border-bottom: 3px solid transparent;
            color: var(--slate-500);
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
            transition: all 0.2s ease;
            font-family: inherit;
        }

        .settings-tab-btn i { font-size: 0.9rem; }
        .settings-tab-btn:hover { color: var(--primary); }
        .settings-tab-btn.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .settings-tab-panel { display: none; }
        .settings-tab-panel.active { display: block; animation: tabFade 0.25s ease; }

        @keyframes tabFade {
            from { opacity: 0; transform: translateY(4px); }
            to   { opacity: 1; transform: translateY(0); }
        }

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
            padding: 1.15rem 1.4rem;
            background: #007EFF;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .sa-form-header-icon {
            width: 40px; height: 40px;
            border-radius: 11px;
            background: rgba(255, 255, 255, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
        }

        .sa-form-header h3 { font-size: 1rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-form-header p { font-size: 0.75rem; color: rgba(255, 255, 255, 0.9); margin: 2px 0 0; }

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

        /* ---- LOGO SETTINGS ---- */
        .logo-settings {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .logo-preview {
            width: 140px; height: 140px;
            border-radius: 20px;
            background: var(--slate-50);
            border: 2px dashed var(--slate-300);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }

        .logo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .logo-preview-empty {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.4rem;
            color: var(--slate-400);
            font-size: 0.8rem;
        }

        .logo-preview-empty i { font-size: 2rem; }

        .logo-upload-area {
            flex: 1;
            min-width: 200px;
        }

        .logo-upload-area h4 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--slate-800);
            margin: 0 0 0.35rem;
        }

        .logo-upload-area p {
            font-size: 0.8rem;
            color: var(--slate-500);
            margin: 0 0 1rem;
            line-height: 1.5;
        }

        .logo-upload-form {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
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
        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.35rem; }
            .form-grid { grid-template-columns: 1fr; }
            .form-actions { flex-direction: column-reverse; }
            .form-actions .sa-btn { width: 100%; justify-content: center; }
            .logo-settings { flex-direction: column; align-items: stretch; }
            .logo-preview { margin: 0 auto; }
        }
    </style>
</head>
<body>

    <!-- SIDEBAR (tayari ipo kwenye includes/admin-sidebar.php) -->
    <?php /* Sidebar ime-require tayari kwenye PHP juu */ ?>

    <!-- HEADER -->
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <!-- MAIN -->
    <main class="sa-main">
        <div class="sa-content">

            <!-- Page Header -->
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-gear"></i> Settings</h1>
                    <p>Manage your pharmacy settings and preferences.</p>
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

            <!-- Tabs -->
            <div class="settings-tabs">
                <button type="button" class="settings-tab-btn active" onclick="showTab('general', this)">
                    <i class="fas fa-info-circle"></i> General
                </button>
                <button type="button" class="settings-tab-btn" onclick="showTab('business', this)">
                    <i class="fas fa-store"></i> Business Info
                </button>
                <button type="button" class="settings-tab-btn" onclick="showTab('receipt', this)">
                    <i class="fas fa-receipt"></i> Receipt
                </button>
                <button type="button" class="settings-tab-btn" onclick="showTab('regional', this)">
                    <i class="fas fa-globe"></i> Regional
                </button>
                <button type="button" class="settings-tab-btn" onclick="showTab('logo', this)">
                    <i class="fas fa-image"></i> Logo
                </button>
            </div>

            <form method="post">
                <?= csrf_field() ?>

                <!-- ==============================================
                     TAB: GENERAL
                     ============================================== -->
                <div id="tab-general" class="settings-tab-panel active">
                    <div class="sa-form-card">
                        <div class="sa-form-header">
                            <div class="sa-form-header-icon"><i class="fas fa-info-circle"></i></div>
                            <div>
                                <h3>Pharmacy Information</h3>
                                <p>Basic details about your pharmacy.</p>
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
                                           value="<?= e($pharmacy['pharmacy_name'] ?? '') ?>" required>
                                </div>

                                <div class="form-field">
                                    <label for="owner_name">
                                        <i class="fas fa-user-tie"></i>
                                        Owner Name
                                    </label>
                                    <input type="text" id="owner_name" name="owner_name" class="form-input"
                                           value="<?= e($pharmacy['owner_name'] ?? '') ?>">
                                </div>

                                <div class="form-field">
                                    <label for="phone">
                                        <i class="fas fa-phone"></i>
                                        Phone <span class="required">*</span>
                                    </label>
                                    <input type="tel" id="phone" name="phone" class="form-input"
                                           value="<?= e($pharmacy['phone'] ?? '') ?>" required>
                                </div>

                                <div class="form-field">
                                    <label for="email">
                                        <i class="fas fa-envelope"></i>
                                        Email
                                    </label>
                                    <input type="email" class="form-input"
                                           value="<?= e($pharmacy['email'] ?? '') ?>" disabled>
                                    <span class="form-help">Email haiwezi kubadilishwa. Wasiliana na support.</span>
                                </div>

                                <div class="form-field">
                                    <label for="region">
                                        <i class="fas fa-map"></i>
                                        Region <span class="required">*</span>
                                    </label>
                                    <input type="text" id="region" name="region" class="form-input"
                                           value="<?= e($pharmacy['region'] ?? '') ?>" required>
                                </div>

                                <div class="form-field">
                                    <label for="district">
                                        <i class="fas fa-location-dot"></i>
                                        District <span class="required">*</span>
                                    </label>
                                    <input type="text" id="district" name="district" class="form-input"
                                           value="<?= e($pharmacy['district'] ?? '') ?>" required>
                                </div>

                                <div class="form-field full">
                                    <label for="address">
                                        <i class="fas fa-map-pin"></i>
                                        Physical Address
                                    </label>
                                    <textarea id="address" name="address" class="form-textarea"><?= e($pharmacy['address'] ?? '') ?></textarea>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==============================================
                     TAB: BUSINESS INFO
                     ============================================== -->
                <div id="tab-business" class="settings-tab-panel">
                    <div class="sa-form-card">
                        <div class="sa-form-header">
                            <div class="sa-form-header-icon"><i class="fas fa-store"></i></div>
                            <div>
                                <h3>Business Information</h3>
                                <p>Contact details for your pharmacy.</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="form-grid">

                                <div class="form-field">
                                    <label for="company_phone">
                                        <i class="fas fa-phone"></i>
                                        Company Phone
                                    </label>
                                    <input type="tel" id="company_phone" name="company_phone" class="form-input"
                                           value="<?= e($settings['company_phone']) ?>"
                                           placeholder="+255712345678">
                                </div>

                                <div class="form-field">
                                    <label for="company_alt_phone">
                                        <i class="fas fa-phone-volume"></i>
                                        Alternative Phone
                                    </label>
                                    <input type="tel" id="company_alt_phone" name="company_alt_phone" class="form-input"
                                           value="<?= e($settings['company_alt_phone']) ?>"
                                           placeholder="+255712345679">
                                </div>

                                <div class="form-field">
                                    <label for="company_whatsapp">
                                        <i class="fab fa-whatsapp"></i>
                                        WhatsApp
                                    </label>
                                    <input type="tel" id="company_whatsapp" name="company_whatsapp" class="form-input"
                                           value="<?= e($settings['company_whatsapp']) ?>"
                                           placeholder="+255712345678">
                                </div>

                                <div class="form-field">
                                    <label for="company_website">
                                        <i class="fas fa-globe"></i>
                                        Website
                                    </label>
                                    <input type="url" id="company_website" name="company_website" class="form-input"
                                           value="<?= e($settings['company_website']) ?>"
                                           placeholder="https://pharmacy.co.tz">
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==============================================
                     TAB: RECEIPT
                     ============================================== -->
                <div id="tab-receipt" class="settings-tab-panel">
                    <div class="sa-form-card">
                        <div class="sa-form-header">
                            <div class="sa-form-header-icon"><i class="fas fa-receipt"></i></div>
                            <div>
                                <h3>Receipt Settings</h3>
                                <p>Customize your receipt header and footer.</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="form-grid">

                                <div class="form-field">
                                    <label for="receipt_header">
                                        <i class="fas fa-heading"></i>
                                        Receipt Header
                                    </label>
                                    <input type="text" id="receipt_header" name="receipt_header" class="form-input"
                                           value="<?= e($settings['receipt_header']) ?>"
                                           placeholder="PharmacyPro Demo">
                                    <span class="form-help">Jina linaonekana juu ya receipt.</span>
                                </div>

                                <div class="form-field">
                                    <label for="invoice_prefix">
                                        <i class="fas fa-hashtag"></i>
                                        Invoice Prefix
                                    </label>
                                    <input type="text" id="invoice_prefix" name="invoice_prefix" class="form-input"
                                           value="<?= e($settings['invoice_prefix']) ?>"
                                           placeholder="INV">
                                    <span class="form-help">Prefix ya invoice number (mfano: INV-001).</span>
                                </div>

                                <div class="form-field full">
                                    <label for="receipt_footer">
                                        <i class="fas fa-align-left"></i>
                                        Receipt Footer
                                    </label>
                                    <textarea id="receipt_footer" name="receipt_footer" class="form-textarea"
                                              placeholder="Asante kwa kununua!"><?= e($settings['receipt_footer']) ?></textarea>
                                    <span class="form-help">Ujumbe wa mwisho kwenye receipt.</span>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==============================================
                     TAB: REGIONAL
                     ============================================== -->
                <div id="tab-regional" class="settings-tab-panel">
                    <div class="sa-form-card">
                        <div class="sa-form-header">
                            <div class="sa-form-header-icon"><i class="fas fa-globe"></i></div>
                            <div>
                                <h3>Regional Settings</h3>
                                <p>Timezone, date format, and language.</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="form-grid">

                                <div class="form-field">
                                    <label for="timezone">
                                        <i class="fas fa-clock"></i>
                                        Timezone
                                    </label>
                                    <select id="timezone" name="timezone" class="form-select">
                                        <?php
                                        $timezones = [
                                            'Africa/Dar_es_Salaam' => 'East Africa Time (Tanzania)',
                                            'Africa/Nairobi' => 'East Africa Time (Kenya)',
                                            'Africa/Kampala' => 'East Africa Time (Uganda)',
                                            'Africa/Kigali' => 'Central Africa Time (Rwanda)',
                                            'UTC' => 'UTC',
                                        ];
                                        foreach ($timezones as $tz => $label):
                                        ?>
                                            <option value="<?= e($tz) ?>" <?= $settings['timezone'] === $tz ? 'selected' : '' ?>>
                                                <?= e($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-field">
                                    <label for="date_format">
                                        <i class="fas fa-calendar"></i>
                                        Date Format
                                    </label>
                                    <select id="date_format" name="date_format" class="form-select">
                                        <?php
                                        $formats = [
                                            'd/m/Y' => 'DD/MM/YYYY (25/11/2026)',
                                            'm/d/Y' => 'MM/DD/YYYY (11/25/2026)',
                                            'Y-m-d' => 'YYYY-MM-DD (2026-11-25)',
                                            'd M Y' => 'DD Mon YYYY (25 Nov 2026)',
                                            'M d, Y' => 'Mon DD, YYYY (Nov 25, 2026)',
                                        ];
                                        foreach ($formats as $fmt => $label):
                                        ?>
                                            <option value="<?= e($fmt) ?>" <?= $settings['date_format'] === $fmt ? 'selected' : '' ?>>
                                                <?= e($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-field">
                                    <label for="language">
                                        <i class="fas fa-language"></i>
                                        Language
                                    </label>
                                    <select id="language" name="language" class="form-select">
                                        <option value="sw" <?= $settings['language'] === 'sw' ? 'selected' : '' ?>>Kiswahili</option>
                                        <option value="en" <?= $settings['language'] === 'en' ? 'selected' : '' ?>>English</option>
                                    </select>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==============================================
                     TAB: LOGO
                     ============================================== -->
                <div id="tab-logo" class="settings-tab-panel">
                    <div class="sa-form-card">
                        <div class="sa-form-header">
                            <div class="sa-form-header-icon"><i class="fas fa-image"></i></div>
                            <div>
                                <h3>Pharmacy Logo</h3>
                                <p>Upload your pharmacy logo (JPG, PNG, GIF, WebP — max 2MB).</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="logo-settings">

                                <!-- Current logo -->
                                <div class="logo-preview">
                                    <?php if (!empty($pharmacy_logo) && file_exists(__DIR__ . '/../' . $pharmacy_logo)): ?>
                                        <img src="<?= APP_URL ?>/<?= e($pharmacy_logo) ?>?v=<?= time() ?>" alt="Current Logo">
                                    <?php else: ?>
                                        <div class="logo-preview-empty">
                                            <i class="fas fa-image"></i>
                                            <span>No logo yet</span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Upload form -->
                                <div class="logo-upload-area">
                                    <h4>Upload New Logo</h4>
                                    <p>Logo itaonekana kwenye <strong>sidebar</strong> na kwenye <strong>receipt</strong>. Ukubwa unaopendekezwa: 200×200px (square).</p>

                                    <form method="post" action="<?= APP_URL ?>/admin/logo-upload.php" enctype="multipart/form-data" id="logoForm">
                                        <?= csrf_field() ?>
                                        <input type="file"
                                               name="sidebar_logo"
                                               id="logoFile"
                                               accept="image/jpeg,image/png,image/gif,image/webp"
                                               style="display:none;">
                                        <div class="logo-upload-form">
                                            <label for="logoFile" class="sa-btn sa-btn-ghost">
                                                <i class="fas fa-upload"></i>
                                                <span id="fileLabel">Choose File</span>
                                            </label>
                                            <button type="submit" class="sa-btn sa-btn-primary" id="uploadBtn" disabled>
                                                <i class="fas fa-save"></i> Upload Logo
                                            </button>
                                        </div>
                                    </form>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <!-- Save button (kwa tabs zote isipokuwa Logo) -->
                <div class="form-actions" id="form-actions-wrapper" style="background:#fff;border-radius:18px;border:1px solid var(--slate-200);margin-bottom:1.5rem;">
                    <a href="<?= APP_URL ?>/admin/index.php" class="sa-btn sa-btn-ghost">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <button type="submit" class="sa-btn sa-btn-primary">
                        <i class="fas fa-save"></i> Save Settings
                    </button>
                </div>

            </form>

            <!-- Footer -->
            <footer class="sa-footer">
                <div class="sa-footer-brand">
                    <i class="fas fa-mortar-pestle"></i>
                    <span>&copy; <?= date('Y') ?> <?= e($pharmacy_name) ?>. All rights reserved.</span>
                </div>
                <div style="display:flex;gap:1.25rem;">
                    <a href="#" style="color:var(--slate-500);">Privacy</a>
                    <a href="#" style="color:var(--slate-500);">Terms</a>
                    <a href="#" style="color:var(--slate-500);">Support</a>
                </div>
            </footer>

        </div>
    </main>

    <script>
        // ---- Sidebar toggle ----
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

        // ---- Tabs ----
        function showTab(name, btn) {
            document.querySelectorAll('.settings-tab-panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.settings-tab-btn').forEach(b => b.classList.remove('active'));

            document.getElementById('tab-' + name).classList.add('active');
            btn.classList.add('active');

            // Hide "Save Settings" button kwenye Logo tab
            const actions = document.getElementById('form-actions-wrapper');
            if (name === 'logo') {
                actions.style.display = 'none';
            } else {
                actions.style.display = 'flex';
            }

            localStorage.setItem('pharmacy_settings_tab', name);
        }

        // Restore last tab
        (function() {
            const saved = localStorage.getItem('pharmacy_settings_tab');
            if (saved && saved !== 'general') {
                const btn = Array.from(document.querySelectorAll('.settings-tab-btn')).find(b =>
                    b.getAttribute('onclick') && b.getAttribute('onclick').includes("'" + saved + "'")
                );
                if (btn) {
                    showTab(saved, btn);
                }
            }
        })();

        // ---- Logo upload file handler ----
        const logoFile  = document.getElementById('logoFile');
        const uploadBtn = document.getElementById('uploadBtn');
        const fileLabel = document.getElementById('fileLabel');

        if (logoFile) {
            logoFile.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const f = this.files[0];

                    // Validate size
                    if (f.size > 2 * 1024 * 1024) {
                        alert('File too large. Max 2MB.');
                        this.value = '';
                        uploadBtn.disabled = true;
                        fileLabel.textContent = 'Choose File';
                        return;
                    }

                    fileLabel.textContent = f.name;
                    uploadBtn.disabled = false;
                } else {
                    uploadBtn.disabled = true;
                    fileLabel.textContent = 'Choose File';
                }
            });
        }
    </script>

</body>
</html>