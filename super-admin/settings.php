<?php
// ================================================================
// FILE: super-admin/settings.php
// System Settings — General, Regional, Security, Subscription
// ✅ CSS yake mwenyewe (self-contained, haitegemei super-admin.css)
// ✅ Content haigongi sidebar, haiko nyuma yake
// ✅ Shared sidebar/header/footer
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Settings';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/settings.php');
    }

    try {
        $settings_to_update = [
            'platform_name',
            'platform_owner',
            'platform_email',
            'platform_phone',
            'currency',
            'timezone',
            'date_format',
            'session_timeout_minutes',
            'max_login_attempts',
            'lockout_duration_minutes',
            'trial_days_default',
            'grace_days_default',
        ];

        foreach ($settings_to_update as $key) {
            if (isset($_POST[$key])) {
                $value = trim((string) $_POST[$key]);

                // Check if exists
                $exists = DB::one("SELECT id FROM system_settings WHERE setting_key = ?", [$key]);
                if ($exists) {
                    DB::run("
                        UPDATE system_settings
                        SET setting_value = ?, updated_by = ?, updated_at = NOW()
                        WHERE setting_key = ?
                    ", [$value, (int)$current_user['id'], $key]);
                } else {
                    DB::run("
                        INSERT INTO system_settings
                        (setting_key, setting_value, updated_by, updated_at)
                        VALUES (?, ?, ?, NOW())
                    ", [$key, $value, (int)$current_user['id']]);
                }
            }
        }

        $_SESSION['flash_success'] = 'Settings saved successfully.';
    } catch (Exception $e) {
        error_log("Save settings error: " . $e->getMessage());
        $_SESSION['flash_error'] = 'Failed to save settings: ' . $e->getMessage();
    }

    redirect(APP_URL . '/super-admin/settings.php');
}

// ── Fetch current settings ─────────────────────────────────
$settings_rows = DB::all("SELECT setting_key, setting_value FROM system_settings");
$settings = [];
foreach ($settings_rows as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

// Default values
$defaults = [
    'platform_name'           => 'PharmacyPro',
    'platform_owner'          => 'BismartTech',
    'platform_email'          => 'support@bismarttech.co.tz',
    'platform_phone'          => '+255700000000',
    'platform_version'        => '1.0.0',
    'currency'                => 'TSh',
    'timezone'                => 'Africa/Dar_es_Salaam',
    'date_format'             => 'd/m/Y',
    'session_timeout_minutes' => '120',
    'max_login_attempts'      => '5',
    'lockout_duration_minutes'=> '30',
    'trial_days_default'      => '14',
    'grace_days_default'      => '7',
];

foreach ($defaults as $k => $v) {
    if (!isset($settings[$k])) $settings[$k] = $v;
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
           SELF-CONTAINED CSS — Super Admin Settings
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

            --purple-50:  #F5F3FF;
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
            --header-h:  70px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html, body {
            width: 100%;
            overflow-x: hidden;
        }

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

        /* ============================================================
           🔒 SIDEBAR + HEADER (force fixed, juu)
           ============================================================ */
        aside.sa-sidebar,
        .sa-sidebar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 270px !important;
            height: 100vh !important;
            z-index: 1000 !important;
        }

        header.sa-header,
        .sa-header {
            position: fixed !important;
            top: 0 !important;
            left: 270px !important;
            right: 0 !important;
            height: 70px !important;
            z-index: 999 !important;
        }

        body.sidebar-collapsed aside.sa-sidebar,
        body.sidebar-collapsed .sa-sidebar {
            width: 80px !important;
        }
        body.sidebar-collapsed header.sa-header,
        body.sidebar-collapsed .sa-header {
            left: 80px !important;
        }

        @media (max-width: 991.98px) {
            aside.sa-sidebar,
            .sa-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            }
            body.sidebar-open aside.sa-sidebar,
            body.sidebar-open .sa-sidebar {
                transform: translateX(0);
            }
            header.sa-header,
            .sa-header {
                left: 0 !important;
            }
        }

        /* ============================================================
           MAIN — haigongi sidebar
           ============================================================ */
        .sa-main {
            margin-left: 270px;
            padding-top: 70px;
            min-height: 100vh;
            width: calc(100% - 270px);
            max-width: calc(100% - 270px);
            transition: margin-left 0.3s cubic-bezier(0.16, 1, 0.3, 1),
                        width 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            z-index: 1;
            overflow-x: hidden;
        }

        body.sidebar-collapsed .sa-main {
            margin-left: 80px;
            width: calc(100% - 80px);
            max-width: calc(100% - 80px);
        }

        @media (max-width: 991.98px) {
            .sa-main {
                margin-left: 0;
                width: 100%;
                max-width: 100%;
            }
        }

        .sa-content {
            padding: 1.75rem;
            max-width: 1600px;
            margin: 0 auto;
            width: 100%;
        }

        /* ---- PAGE HEADER ---- */
        .sa-page-header {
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
        .sa-page-header p {
            color: var(--slate-500);
            font-size: 0.875rem;
            margin: 0;
        }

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
            line-height: 1.5;
        }
        .sa-alert.success { background: var(--green-50); color: var(--green-700); border-left: 4px solid var(--green-500); }
        .sa-alert.error   { background: var(--red-50);   color: var(--red-600);   border-left: 4px solid var(--red-500); }
        .sa-alert i { flex-shrink: 0; }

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

        /* ---- TABS ---- */
        .settings-tabs {
            display: flex;
            gap: 0.5rem;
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

        .settings-tab-panel {
            display: none;
        }
        .settings-tab-panel.active {
            display: block;
            animation: fadeIn 0.25s ease;
        }
        @keyframes fadeIn {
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
            width: 100%;
            max-width: 100%;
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
            flex-shrink: 0;
        }

        .sa-form-header h3 { font-size: 1rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-form-header p { font-size: 0.75rem; color: rgba(255, 255, 255, 0.9); margin: 2px 0 0; }

        .sa-form-body { padding: 1.5rem 1.4rem; }

        /* ---- FORM ---- */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.25rem;
        }

        .form-field { display: flex; flex-direction: column; gap: 0.4rem; }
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
        .form-field label .required { color: var(--red-500); }

        .form-field .help {
            font-size: 0.72rem;
            color: var(--slate-500);
            margin-top: 2px;
        }

        .form-input, .form-select {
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
        .form-input:hover, .form-select:hover { border-color: var(--slate-300); }
        .form-input:focus, .form-select:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 126, 255, 0.12);
        }
        .form-input[readonly] {
            background: var(--slate-100);
            color: var(--slate-500);
            cursor: not-allowed;
        }

        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.75rem;
            padding: 1.25rem 1.4rem;
            border-top: 1px solid var(--slate-200);
            background: var(--slate-50);
        }

        /* ---- INFO CARD ---- */
        .info-card {
            background: var(--blue-50);
            border: 1px solid var(--blue-200);
            border-radius: 12px;
            padding: 1rem 1.15rem;
            display: flex;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        .info-card i { color: var(--primary); font-size: 1.1rem; flex-shrink: 0; margin-top: 2px; }
        .info-card-text { font-size: 0.82rem; color: var(--slate-700); line-height: 1.5; }
        .info-card-text strong { color: var(--slate-800); }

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
        .sa-footer-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            color: var(--slate-800);
        }
        .sa-footer-brand i { color: #007EFF; }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 991.98px) {
            .sa-content { padding: 1.25rem; }
        }
        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.35rem; }
            .form-grid { grid-template-columns: 1fr; }
            .form-actions { flex-direction: column-reverse; }
            .form-actions .sa-btn { width: 100%; justify-content: center; }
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
                    <h1><i class="fas fa-gear"></i> System Settings</h1>
                    <p>Configure platform-wide settings.</p>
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

            <!-- Tabs -->
            <div class="settings-tabs">
                <button type="button" class="settings-tab-btn active" onclick="showTab('general', this)">
                    <i class="fas fa-info-circle"></i> General
                </button>
                <button type="button" class="settings-tab-btn" onclick="showTab('regional', this)">
                    <i class="fas fa-globe"></i> Regional
                </button>
                <button type="button" class="settings-tab-btn" onclick="showTab('security', this)">
                    <i class="fas fa-shield-halved"></i> Security
                </button>
                <button type="button" class="settings-tab-btn" onclick="showTab('subscription', this)">
                    <i class="fas fa-rotate"></i> Subscription Defaults
                </button>
                <button type="button" class="settings-tab-btn" onclick="showTab('about', this)">
                    <i class="fas fa-circle-info"></i> About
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
                                <h3>Platform Information</h3>
                                <p>Basic details about your platform.</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="form-grid">
                                <div class="form-field">
                                    <label><i class="fas fa-tag"></i> Platform Name</label>
                                    <input type="text" name="platform_name" class="form-input"
                                           value="<?= e($settings['platform_name']) ?>" required>
                                    <span class="help">Displayed across the platform.</span>
                                </div>

                                <div class="form-field">
                                    <label><i class="fas fa-building"></i> Platform Owner</label>
                                    <input type="text" name="platform_owner" class="form-input"
                                           value="<?= e($settings['platform_owner']) ?>" required>
                                </div>

                                <div class="form-field">
                                    <label><i class="fas fa-envelope"></i> Support Email</label>
                                    <input type="email" name="platform_email" class="form-input"
                                           value="<?= e($settings['platform_email']) ?>">
                                </div>

                                <div class="form-field">
                                    <label><i class="fas fa-phone"></i> Support Phone</label>
                                    <input type="tel" name="platform_phone" class="form-input"
                                           value="<?= e($settings['platform_phone']) ?>">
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
                                <p>Currency, timezone, and date formatting.</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="form-grid">
                                <div class="form-field">
                                    <label><i class="fas fa-money-bill"></i> Currency</label>
                                    <input type="text" name="currency" class="form-input"
                                           value="<?= e($settings['currency']) ?>" required>
                                    <span class="help">e.g., TSh, KES, USD</span>
                                </div>

                                <div class="form-field">
                                    <label><i class="fas fa-clock"></i> Timezone</label>
                                    <select name="timezone" class="form-select">
                                        <?php
                                        $timezones = [
                                            'Africa/Dar_es_Salaam' => 'East Africa Time (Tanzania)',
                                            'Africa/Nairobi' => 'East Africa Time (Kenya)',
                                            'Africa/Kampala' => 'East Africa Time (Uganda)',
                                            'Africa/Kigali' => 'Central Africa Time (Rwanda)',
                                            'Africa/Addis_Ababa' => 'East Africa Time (Ethiopia)',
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
                                    <label><i class="fas fa-calendar"></i> Date Format</label>
                                    <select name="date_format" class="form-select">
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
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==============================================
                     TAB: SECURITY
                     ============================================== -->
                <div id="tab-security" class="settings-tab-panel">
                    <div class="sa-form-card">
                        <div class="sa-form-header">
                            <div class="sa-form-header-icon"><i class="fas fa-shield-halved"></i></div>
                            <div>
                                <h3>Security Settings</h3>
                                <p>Session and login security.</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="info-card">
                                <i class="fas fa-info-circle"></i>
                                <div class="info-card-text">
                                    <strong>Note:</strong> These settings affect all users across the platform. Choose carefully.
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="form-field">
                                    <label><i class="fas fa-hourglass-half"></i> Session Timeout (minutes)</label>
                                    <input type="number" name="session_timeout_minutes" class="form-input"
                                           value="<?= e($settings['session_timeout_minutes']) ?>" min="5" max="1440" required>
                                    <span class="help">Users are logged out after this period of inactivity.</span>
                                </div>

                                <div class="form-field">
                                    <label><i class="fas fa-user-lock"></i> Max Login Attempts</label>
                                    <input type="number" name="max_login_attempts" class="form-input"
                                           value="<?= e($settings['max_login_attempts']) ?>" min="1" max="20" required>
                                    <span class="help">Account locks after this many failed attempts.</span>
                                </div>

                                <div class="form-field">
                                    <label><i class="fas fa-lock"></i> Lockout Duration (minutes)</label>
                                    <input type="number" name="lockout_duration_minutes" class="form-input"
                                           value="<?= e($settings['lockout_duration_minutes']) ?>" min="1" max="1440" required>
                                    <span class="help">How long to lock account after failed attempts.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==============================================
                     TAB: SUBSCRIPTION DEFAULTS
                     ============================================== -->
                <div id="tab-subscription" class="settings-tab-panel">
                    <div class="sa-form-card">
                        <div class="sa-form-header">
                            <div class="sa-form-header-icon"><i class="fas fa-rotate"></i></div>
                            <div>
                                <h3>Subscription Defaults</h3>
                                <p>Default trial and grace periods.</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="form-grid">
                                <div class="form-field">
                                    <label><i class="fas fa-gift"></i> Default Trial Days</label>
                                    <input type="number" name="trial_days_default" class="form-input"
                                           value="<?= e($settings['trial_days_default']) ?>" min="0" max="90" required>
                                    <span class="help">Trial period for new pharmacies.</span>
                                </div>

                                <div class="form-field">
                                    <label><i class="fas fa-hourglass-half"></i> Default Grace Days</label>
                                    <input type="number" name="grace_days_default" class="form-input"
                                           value="<?= e($settings['grace_days_default']) ?>" min="0" max="60" required>
                                    <span class="help">Grace period after subscription expires.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==============================================
                     TAB: ABOUT
                     ============================================== -->
                <div id="tab-about" class="settings-tab-panel">
                    <div class="sa-form-card">
                        <div class="sa-form-header">
                            <div class="sa-form-header-icon"><i class="fas fa-circle-info"></i></div>
                            <div>
                                <h3>About Platform</h3>
                                <p>Version and system information.</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="form-grid">
                                <div class="form-field">
                                    <label><i class="fas fa-code"></i> Platform Version</label>
                                    <input type="text" class="form-input" value="<?= e($settings['platform_version']) ?>" readonly>
                                </div>

                                <div class="form-field">
                                    <label><i class="fab fa-php"></i> PHP Version</label>
                                    <input type="text" class="form-input" value="<?= PHP_VERSION ?>" readonly>
                                </div>

                                <div class="form-field">
                                    <label><i class="fas fa-database"></i> Database</label>
                                    <input type="text" class="form-input" value="MySQL (<?= DB_NAME ?? 'pharmacypro' ?>)" readonly>
                                </div>

                                <div class="form-field">
                                    <label><i class="fas fa-server"></i> Server</label>
                                    <input type="text" class="form-input" value="<?= e($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') ?>" readonly>
                                </div>

                                <div class="form-field full">
                                    <label><i class="fas fa-copyright"></i> Copyright</label>
                                    <input type="text" class="form-input" value="© <?= date('Y') ?> BismartTech. All rights reserved." readonly>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Actions (Hidden in About tab) -->
                <div id="form-actions-wrapper">
                    <div class="form-actions" style="background:#fff;border-radius:18px;border:1px solid var(--slate-200);margin-bottom:1.5rem;">
                        <button type="reset" class="sa-btn sa-btn-ghost">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                        <button type="submit" class="sa-btn sa-btn-primary">
                            <i class="fas fa-save"></i> Save Settings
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

        // Tabs
        function showTab(name, btn) {
            document.querySelectorAll('.settings-tab-panel').forEach(p => p.classList.remove('active'));
            document.querySelectorAll('.settings-tab-btn').forEach(b => b.classList.remove('active'));

            document.getElementById('tab-' + name).classList.add('active');
            btn.classList.add('active');

            // Hide form actions in About tab
            const actions = document.getElementById('form-actions-wrapper');
            if (name === 'about') {
                actions.style.display = 'none';
            } else {
                actions.style.display = 'block';
            }

            // Remember tab
            localStorage.setItem('sa_settings_tab', name);
        }

        // Restore last tab
        (function() {
            const saved = localStorage.getItem('sa_settings_tab');
            if (saved && saved !== 'general') {
                const btn = Array.from(document.querySelectorAll('.settings-tab-btn')).find(b =>
                    b.getAttribute('onclick') && b.getAttribute('onclick').includes("'" + saved + "'")
                );
                if (btn) {
                    showTab(saved, btn);
                }
            }
        })();
    </script>

</body>
</html>