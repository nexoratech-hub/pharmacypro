<?php
// ================================================================
// FILE: auth/login.php — GREEN THEME (#05472A)
// ✅ Register link
// ✅ Subscription block message
// ================================================================

require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/guard.php'; // kwa subscription_access_message

if (!empty($_SESSION['user_id'])) {
    redirect(APP_URL . '/index.php');
}

$error = '';
$identifier_value = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Security token invalid. Please try again.';
    } else {
        $identifier_value = post('identifier', '');
        $password = post('password', '');
        $result = Auth::login((string)$identifier_value, (string)$password);

        if ($result['ok']) {
            redirect($result['redirect']);
        }
        $error = $result['message'];
    }
}

$timeout = !empty($_GET['timeout']);
$blocked = !empty($_GET['blocked']);
$subscription_block = $_SESSION['subscription_block'] ?? null;
unset($_SESSION['subscription_block']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — PharmacyPro</title>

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
            --primary-bright: #10B981;
            --secondary: #0ea5e9;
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
            --green-800: #065F46;
            --green-900: #064E3B;
            --green-dark: #05472A;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body.login-page {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #032E1B 0%, #05472A 40%, #043D24 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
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

        .bg-circle-1 {
            width: 400px; height: 400px;
            background: radial-gradient(circle, #10B981, transparent);
            top: -120px; left: -120px;
        }

        .bg-circle-2 {
            width: 320px; height: 320px;
            background: radial-gradient(circle, #059669, transparent);
            bottom: -100px; right: -100px;
            animation-delay: 5s;
        }

        .bg-circle-3 {
            width: 240px; height: 240px;
            background: radial-gradient(circle, #34D399, transparent);
            top: 40%; left: 45%;
            animation-delay: 10s;
        }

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

        .login-card {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 860px;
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

        /* Left brand panel */
        .brand-panel {
            background: linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%);
            padding: 2rem 1.75rem;
            color: white;
            position: relative;
            overflow: hidden;
            min-height: 100%;
        }

        .brand-panel::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 20% 20%, rgba(16, 185, 129, 0.3), transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(52, 211, 153, 0.2), transparent 50%);
            pointer-events: none;
        }

        .brand-content {
            position: relative;
            z-index: 2;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .brand-logo-icon {
            width: 52px; height: 52px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: #fff;
            margin-bottom: 1rem;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            border: 1px solid rgba(255,255,255,0.25);
        }

        .brand-title {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 0.25rem;
            background: linear-gradient(135deg, #fff 0%, #A7F3D0 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .brand-tagline {
            font-size: 0.82rem;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 1.5rem;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.6rem 0.75rem;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 10px;
            margin-bottom: 0.5rem;
            transition: all 0.3s ease;
        }

        .feature-item:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateX(4px);
            border-color: rgba(110, 231, 183, 0.5);
        }

        .feature-icon {
            width: 34px; height: 34px;
            background: linear-gradient(135deg, #34D399, #10B981);
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.4);
            color: #fff;
        }

        .feature-text h3 {
            font-size: 0.82rem;
            font-weight: 600;
            margin: 0;
            color: #fff;
        }

        .feature-text p {
            font-size: 0.7rem;
            margin: 0;
            color: rgba(255, 255, 255, 0.7);
        }

        .brand-footer {
            margin-top: auto;
            padding-top: 1.25rem;
            font-size: 0.7rem;
            color: rgba(255, 255, 255, 0.6);
        }

        /* Right form panel */
        .form-panel {
            padding: 2rem 2rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-header h2 {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -0.03em;
            margin-bottom: 0.3rem;
        }

        .form-header p {
            color: var(--text-muted);
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
        }

        /* Alerts */
        .alert {
            border: none;
            border-radius: 10px;
            padding: 0.7rem 0.9rem;
            font-size: 0.82rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1rem;
        }

        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border-left: 4px solid var(--danger);
        }

        .alert-warning {
            background: #fffbeb;
            color: #92400e;
            border-left: 4px solid var(--warning);
        }

        .alert i { font-size: 0.95rem; }

        /* Subscription block alert */
        .sub-block-alert {
            background: #fff;
            border-radius: 14px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
            border-left: 5px solid var(--warning);
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            display: flex;
            gap: 0.9rem;
            align-items: flex-start;
        }
        .sub-block-alert.red { border-left-color: var(--danger); }
        .sub-block-alert.amber { border-left-color: var(--warning); }

        .sub-block-icon {
            width: 46px; height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
            background: rgba(245, 158, 11, 0.15);
            color: #D97706;
        }
        .sub-block-alert.red .sub-block-icon {
            background: rgba(239, 68, 68, 0.15);
            color: #DC2626;
        }

        .sub-block-body { flex: 1; min-width: 0; }
        .sub-block-title {
            font-size: 0.92rem;
            font-weight: 800;
            color: var(--dark);
            margin: 0 0 0.35rem;
        }
        .sub-block-msg {
            font-size: 0.82rem;
            color: var(--text-muted);
            line-height: 1.55;
            margin: 0;
        }
        .sub-block-msg strong { color: var(--dark-2); }

        /* Form fields */
        .form-field { margin-bottom: 1rem; }

        .form-field label {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--dark-2);
            margin-bottom: 0.4rem;
        }

        .form-field label i { color: var(--primary); font-size: 0.7rem; }

        .input-wrapper { position: relative; }

        .input-icon {
            position: absolute;
            left: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.85rem;
            transition: color 0.3s ease;
            pointer-events: none;
            z-index: 2;
        }

        .form-control {
            width: 100%;
            padding: 0.7rem 0.9rem 0.7rem 2.5rem;
            font-size: 0.88rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            transition: all 0.3s ease;
            font-family: inherit;
            color: var(--dark);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.15);
        }

        .form-control:focus ~ .input-icon,
        .input-wrapper:focus-within .input-icon { color: var(--primary); }

        .form-control::placeholder { color: #94a3b8; }

        .toggle-password {
            position: absolute;
            right: 0.8rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            padding: 0.2rem;
            font-size: 0.85rem;
            z-index: 2;
        }
        .toggle-password:hover { color: var(--primary); }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .form-check { display: flex; align-items: center; gap: 0.4rem; margin: 0; }

        .form-check-input {
            width: 0.95rem;
            height: 0.95rem;
            border: 2px solid #cbd5e1;
            border-radius: 5px;
            cursor: pointer;
            margin: 0;
        }

        .form-check-input:checked {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .form-check-label {
            font-size: 0.8rem;
            color: var(--dark-2);
            cursor: pointer;
            user-select: none;
            font-weight: 500;
        }

        .forgot-link {
            font-size: 0.8rem;
            color: var(--primary-dark);
            text-decoration: none;
            font-weight: 600;
        }
        .forgot-link:hover { color: var(--primary); text-decoration: underline; }

        .btn-login {
            width: 100%;
            padding: 0.75rem 1.25rem;
            font-size: 0.92rem;
            font-weight: 700;
            color: #fff;
            background: #05472A;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 6px 16px rgba(5, 71, 42, 0.4);
        }

        .btn-login:hover {
            background: #043D24;
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(5, 71, 42, 0.5);
        }

        .btn-login:active { transform: translateY(0); box-shadow: 0 3px 10px rgba(5, 71, 42, 0.4); }

        /* Register CTA */
        .register-cta {
            margin-top: 1.1rem;
            padding: 1rem;
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-radius: 12px;
            text-align: center;
        }
        .register-cta p {
            font-size: 0.78rem;
            color: var(--text-muted);
            margin: 0 0 0.6rem;
        }
        .register-cta p strong { color: var(--dark-2); }
        .btn-register {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.6rem 1.25rem;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px -2px rgba(16, 185, 129, 0.5);
            border: none;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -4px rgba(16, 185, 129, 0.6);
            color: #fff;
        }

        .form-footer {
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
        }

        .security-note, .support-note {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.72rem;
            color: var(--text-muted);
            padding: 0.3rem 0;
        }

        .security-note i { color: var(--primary); }
        .support-note i { color: var(--primary-light); }
        .support-note strong { color: var(--dark-2); }

        .btn-login.loading { pointer-events: none; opacity: 0.85; }
        .btn-login.loading .btn-text::after {
            content: '';
            display: inline-block;
            width: 12px; height: 12px;
            margin-left: 6px;
            border: 2px solid rgba(255,255,255,0.4);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            vertical-align: middle;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        @media (max-width: 991.98px) {
            .brand-panel { display: none; }
            .form-panel { padding: 2rem 1.75rem; }
            .login-card { max-width: 440px; }
        }

        @media (max-width: 575.98px) {
            .form-panel { padding: 1.75rem 1.25rem; }
            .form-header h2 { font-size: 1.3rem; }
            .login-card { border-radius: 16px; }
            body.login-page { padding: 10px; }
        }
    </style>
</head>
<body class="login-page">

    <div class="bg-decoration">
        <div class="bg-circle bg-circle-1"></div>
        <div class="bg-circle bg-circle-2"></div>
        <div class="bg-circle bg-circle-3"></div>
    </div>
    <div class="bg-grid"></div>

    <div class="login-card">
        <div class="row g-0">

            <!-- Left: Branding -->
            <div class="col-lg-5 d-none d-lg-block">
                <div class="brand-panel h-100">
                    <div class="brand-content">
                        <div class="brand-logo-icon">
                            <i class="fas fa-prescription-bottle-medical"></i>
                        </div>
                        <h1 class="brand-title">PharmacyPro</h1>
                        <p class="brand-tagline">Smart Pharmacy. Smart Business.</p>

                        <div class="mt-3">
                            <div class="feature-item">
                                <div class="feature-icon"><i class="fas fa-cash-register"></i></div>
                                <div class="feature-text">
                                    <h3>Fast POS</h3>
                                    <p>Sell products quickly</p>
                                </div>
                            </div>
                            <div class="feature-item">
                                <div class="feature-icon"><i class="fas fa-boxes-stacked"></i></div>
                                <div class="feature-text">
                                    <h3>Inventory</h3>
                                    <p>Track stock & expiry</p>
                                </div>
                            </div>
                            <div class="feature-item">
                                <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
                                <div class="feature-text">
                                    <h3>Reports</h3>
                                    <p>Know your business</p>
                                </div>
                            </div>
                        </div>

                        <div class="brand-footer">
                            <p>&copy; <?= date('Y') ?> BismartTech. All rights reserved.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Form -->
            <div class="col-lg-7">
                <div class="form-panel h-100">
                    <div class="form-header">
                        <h2>Welcome Back 👋</h2>
                        <p>Sign in to your account to continue</p>
                    </div>

                    <?php if ($timeout): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-clock"></i>
                            <span>Session expired. Please log in again.</span>
                        </div>
                    <?php endif; ?>

                    <!-- ============================================================
                         SUBSCRIPTION BLOCK — ujumbe wa kirafiki
                         ============================================================ -->
                    <?php if ($subscription_block): ?>
                        <div class="sub-block-alert <?= e($subscription_block['color'] ?? 'amber') ?>">
                            <div class="sub-block-icon">
                                <i class="fas <?= e($subscription_block['icon'] ?? 'fa-circle-exclamation') ?>"></i>
                            </div>
                            <div class="sub-block-body">
                                <h3 class="sub-block-title"><?= e($subscription_block['title'] ?? 'Subscription Issue') ?></h3>
                                <p class="sub-block-msg"><?= $subscription_block['message'] ?? '' ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <i class="fas fa-exclamation-circle"></i>
                            <span><?= e($error) ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="post" autocomplete="on" novalidate id="loginForm">
                        <?= csrf_field() ?>

                        <div class="form-field">
                            <label for="identifier">
                                <i class="fas fa-user"></i>
                                Username or Email
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-user input-icon"></i>
                                <input
                                    type="text"
                                    id="identifier"
                                    name="identifier"
                                    class="form-control"
                                    placeholder="Enter username or email"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    value="<?= e($identifier_value) ?>"
                                >
                            </div>
                        </div>

                        <div class="form-field">
                            <label for="password">
                                <i class="fas fa-lock"></i>
                                Password
                            </label>
                            <div class="input-wrapper">
                                <i class="fas fa-lock input-icon"></i>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control"
                                    placeholder="Enter your password"
                                    required
                                    autocomplete="current-password"
                                >
                                <button type="button" class="toggle-password" onclick="togglePassword()" title="Show/hide password">
                                    <i class="fas fa-eye" id="toggleIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-options">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                                <label class="form-check-label" for="remember">Remember me</label>
                            </div>
                            <a href="#" class="forgot-link"
                               onclick="alert('Please contact your pharmacy administrator to reset your password.'); return false;">
                                Forgot password?
                            </a>
                        </div>

                        <button type="submit" class="btn-login" id="loginBtn">
                            <i class="fas fa-sign-in-alt"></i>
                            <span class="btn-text">Sign In</span>
                        </button>
                    </form>

                    <!-- ============================================================
                         REGISTER CTA — kwa wale wasio na akaunti
                         ============================================================ -->
                    <div class="register-cta">
                        <p>Hauna akaunti bado? <strong>Jisajili pharmacy yako</strong> na upate <strong>trial ya bure</strong>.</p>
                        <a href="<?= APP_URL ?>/auth/register.php" class="btn-register">
                            <i class="fas fa-plus-circle"></i>
                            Register Pharmacy
                        </a>
                    </div>

                    <div class="form-footer">
                        <div class="security-note">
                            <i class="fas fa-shield-halved"></i>
                            <span>Your data is protected with bank-level encryption</span>
                        </div>
                        <div class="support-note">
                            <i class="fas fa-headset"></i>
                            <span>Need help? Contact <strong>BismartTech Support</strong></span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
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

        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('loginBtn');
            btn.classList.add('loading');
            btn.querySelector('.btn-text').textContent = 'Signing in...';
        });
    </script>

</body>
</html>