<?php
// ================================================================
// FILE: super-admin/index.php
// Dashboard — Green theme + Dark mode + Classic cards
// ✅ Green #05472A (sawa na sidebar)
// ✅ Dark mode support
// ✅ Classic summary cards (small icons)
// ✅ Green quick action buttons
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Dashboard';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Live queries ───────────────────────────────────────────
$total_pharmacies = 0;
$trial_count      = 0;
$active_count     = 0;
$expired_count    = 0;
$monthly_revenue  = 0;
$active_subs      = 0;

try {
    $total_pharmacies = (int) (DB::one("SELECT COUNT(*) AS c FROM pharmacies")['c'] ?? 0);
    $trial_count      = (int) (DB::one("SELECT COUNT(*) AS c FROM pharmacies WHERE status = 'trial'")['c'] ?? 0);
    $active_count     = (int) (DB::one("SELECT COUNT(*) AS c FROM pharmacies WHERE status = 'active'")['c'] ?? 0);
    $expired_count    = (int) (DB::one("SELECT COUNT(*) AS c FROM pharmacies WHERE status IN ('expired','cancelled')")['c'] ?? 0);
    $active_subs      = (int) (DB::one("SELECT COUNT(*) AS c FROM subscriptions WHERE status = 'paid'")['c'] ?? 0);

    $revenue_row = DB::one("
        SELECT COALESCE(SUM(amount), 0) AS total
        FROM subscriptions
        WHERE status = 'paid'
          AND MONTH(paid_at) = MONTH(CURRENT_DATE())
          AND YEAR(paid_at)  = YEAR(CURRENT_DATE())
    ");
    $monthly_revenue = (float) ($revenue_row['total'] ?? 0);
} catch (Exception $e) {
    error_log("Dashboard query error: " . $e->getMessage());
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
           SELF-CONTAINED CSS — Super Admin Dashboard (GREEN THEME)
           ============================================================ */
        :root {
            /* GREEN THEME — sawa na sidebar */
            --primary:    #05472A;
            --primary-dk: #043D24;
            --primary-lt: #10B981;
            --primary-bright: #10B981;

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

            --amber-50:   #FFFBEB;
            --amber-500:  #F59E0B;
            --amber-600:  #D97706;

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

            /* Dark mode vars (light default) */
            --bg-body: #F8FAFC;
            --bg-card: #ffffff;
            --bg-card-hover: #ffffff;
            --text-primary: #1E293B;
            --text-secondary: #64748B;
            --text-muted: #94A3B8;
            --border-color: #E2E8F0;
            --border-hover: #A7F3D0;

            --sidebar-w: 280px;
            --header-h:  70px;
        }

        /* DARK MODE */
        body.dark-mode {
            --bg-body: #0F172A;
            --bg-card: #1E293B;
            --bg-card-hover: #253548;
            --text-primary: #F1F5F9;
            --text-secondary: #94A3B8;
            --text-muted: #64748B;
            --border-color: #334155;
            --border-hover: rgba(16, 185, 129, 0.4);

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

        /* ---- MAIN ---- */
        .sa-main {
            margin-left: var(--sidebar-w);
            padding-top: var(--header-h);
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        body.sidebar-collapsed .sa-main { margin-left: 76px; }

        @media (max-width: 991.98px) {
            .sa-main { margin-left: 0; }
        }

        .sa-content {
            padding: 1.5rem;
            max-width: 1600px;
            margin: 0 auto;
        }

        /* ---- PAGE HEADER ---- */
        .sa-page-header {
            margin-bottom: 1.25rem;
        }
        .sa-page-header h1 {
            font-size: 1.25rem;       /* ✅ Punguza size */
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
        body.dark-mode .sa-page-header h1 i { color: var(--primary-bright); }

        .sa-page-header p {
            color: var(--text-secondary);
            font-size: 0.82rem;
            margin: 0;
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
        .sa-alert.success {
            background: var(--green-50);
            color: var(--green-700);
            border-left: 4px solid var(--green-500);
        }
        .sa-alert.error {
            background: var(--red-50);
            color: var(--red-600);
            border-left: 4px solid var(--red-500);
        }
        body.dark-mode .sa-alert.success { color: #6EE7B7; }
        body.dark-mode .sa-alert.error { color: #FCA5A5; }
        .sa-alert i { flex-shrink: 0; }

        /* ============================================================
           SUMMARY CARDS — Classic, small icons, maandishi yanaonekana
           ============================================================ */
        .sa-stats-mini {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .sa-mini-card {
            position: relative;
            background: var(--bg-card);
            border-radius: 14px;
            border: 1px solid var(--border-color);
            padding: 1.1rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
            transition: all 0.25s ease;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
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
            border-color: var(--border-hover);
        }
        .sa-mini-card:hover::before {
            opacity: 1;
        }
        body.dark-mode .sa-mini-card:hover {
            box-shadow: 0 8px 20px -6px rgba(0, 0, 0, 0.5);
        }

        /* Small icon */
        .sa-mini-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-mini-icon.blue   { background: var(--green-50); color: var(--primary); }
        .sa-mini-icon.green  { background: var(--green-50); color: var(--green-600); }
        .sa-mini-icon.amber  { background: var(--amber-50); color: var(--amber-600); }
        .sa-mini-icon.red    { background: var(--red-50);   color: var(--red-600); }

        body.dark-mode .sa-mini-icon.blue   { color: var(--primary-bright); }
        body.dark-mode .sa-mini-icon.green  { color: #6EE7B7; }
        body.dark-mode .sa-mini-icon.amber  { color: #FBBF24; }
        body.dark-mode .sa-mini-icon.red    { color: #FCA5A5; }

        .sa-mini-content {
            min-width: 0;
            flex: 1;
        }
        .sa-mini-value {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-primary);
            letter-spacing: -0.02em;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-variant-numeric: tabular-nums;
        }
        .sa-mini-label {
            font-size: 0.72rem;
            color: var(--text-secondary);
            font-weight: 600;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        /* ============================================================
           QUICK ACTIONS — GREEN BUTTONS
           ============================================================ */
        .sa-quick-actions {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.85rem;
            margin-bottom: 1.5rem;
        }
        .sa-quick-action {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            padding: 0.85rem 1rem;
            border-radius: 11px;
            color: #fff;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.22s ease;
            box-shadow: 0 4px 12px -2px rgba(5, 71, 42, 0.3);
            position: relative;
            overflow: hidden;
        }
        .sa-quick-action::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent);
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .sa-quick-action:hover::before {
            opacity: 1;
        }
        .sa-quick-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -4px rgba(5, 71, 42, 0.45);
            color: #fff;
        }
        .sa-quick-action i {
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        /* Colors — green variations */
        .sa-quick-action.blue {
            background: linear-gradient(135deg, #10B981, #059669);
        }
        .sa-quick-action.green {
            background: linear-gradient(135deg, #059669, #047857);
        }
        .sa-quick-action.amber {
            background: linear-gradient(135deg, #0D9488, #0F766E);
        }
        .sa-quick-action.red {
            background: linear-gradient(135deg, #064E3B, #05472A);
        }

        /* ============================================================
           CHARTS GRID
           ============================================================ */
        .sa-charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .sa-chart-card {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        .sa-chart-header {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .sa-chart-header h3 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .sa-chart-header h3 i {
            color: var(--primary);
            font-size: 0.85rem;
        }
        body.dark-mode .sa-chart-header h3 i { color: var(--primary-bright); }

        .sa-chart-badge {
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--text-secondary);
            background: var(--slate-100);
            padding: 4px 10px;
            border-radius: 7px;
            white-space: nowrap;
        }

        .sa-chart-body {
            padding: 1.15rem;
            height: 270px;
            position: relative;
        }
        .sa-chart-body canvas {
            max-height: 100%;
        }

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
        .sa-footer-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .sa-footer-brand i { color: var(--primary); }
        body.dark-mode .sa-footer-brand i { color: var(--primary-bright); }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 1199.98px) {
            .sa-stats-mini { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sa-quick-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sa-charts-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-quick-actions { grid-template-columns: 1fr; }
            .sa-chart-body { height: 240px; }
        }
    </style>
</head>
<body>

    <!-- SHARED SIDEBAR -->
    <?php require __DIR__ . '/../includes/super-admin-sidebar.php'; ?>

    <!-- SHARED HEADER -->
    <?php require __DIR__ . '/../includes/super-admin-header.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="sa-main">
        <div class="sa-content">

            <!-- Page Header -->
            <div class="sa-page-header">
                <h1><i class="fas fa-crown"></i> Super Admin Dashboard</h1>
                <p>Welcome, <strong><?= e($super_admin_name) ?></strong>! 👑 Overview of the platform.</p>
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
                    <div class="sa-mini-icon blue"><i class="fas fa-hospital"></i></div>
                    <div class="sa-mini-content">
                        <div class="sa-mini-value"><?= number_format($total_pharmacies) ?></div>
                        <div class="sa-mini-label">Total Pharmacies</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-circle-check"></i></div>
                    <div class="sa-mini-content">
                        <div class="sa-mini-value"><?= number_format($active_subs) ?></div>
                        <div class="sa-mini-label">Active Subscriptions</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-clock"></i></div>
                    <div class="sa-mini-content">
                        <div class="sa-mini-value"><?= number_format($trial_count) ?></div>
                        <div class="sa-mini-label">Trial Accounts</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div class="sa-mini-content">
                        <div class="sa-mini-value">TSh <?= number_format($monthly_revenue) ?></div>
                        <div class="sa-mini-label">Monthly Revenue</div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions — GREEN BUTTONS -->
            <div class="sa-quick-actions">
                <a href="<?= APP_URL ?>/super-admin/pharmacy-add.php" class="sa-quick-action blue">
                    <i class="fas fa-plus"></i>
                    <span>Add Pharmacy</span>
                </a>
                <a href="<?= APP_URL ?>/super-admin/plans.php" class="sa-quick-action green">
                    <i class="fas fa-box-open"></i>
                    <span>Manage Plans</span>
                </a>
                <a href="<?= APP_URL ?>/super-admin/payments.php" class="sa-quick-action amber">
                    <i class="fas fa-money-check-dollar"></i>
                    <span>Verify Payments</span>
                </a>
                <a href="<?= APP_URL ?>/super-admin/tickets.php" class="sa-quick-action red">
                    <i class="fas fa-life-ring"></i>
                    <span>Support Tickets</span>
                </a>
            </div>

            <!-- Charts -->
            <div class="sa-charts-grid">
                <div class="sa-chart-card">
                    <div class="sa-chart-header">
                        <h3><i class="fas fa-chart-area"></i> Revenue Overview</h3>
                        <span class="sa-chart-badge">Last 6 Months</span>
                    </div>
                    <div class="sa-chart-body">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>

                <div class="sa-chart-card">
                    <div class="sa-chart-header">
                        <h3><i class="fas fa-chart-pie"></i> Subscriptions</h3>
                        <span class="sa-chart-badge">Distribution</span>
                    </div>
                    <div class="sa-chart-body">
                        <canvas id="subscriptionChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- SHARED FOOTER -->
            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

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

        // Charts
        (function () {
            if (typeof Chart === 'undefined') return;

            Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, sans-serif";
            Chart.defaults.color = '#64748B';

            const isDark = document.body.classList.contains('dark-mode');

            const revenueCtx = document.getElementById('revenueChart');
            if (revenueCtx) {
                const ctx = revenueCtx.getContext('2d');
                const gradient = ctx.createLinearGradient(0, 0, 0, 280);
                gradient.addColorStop(0, 'rgba(16, 185, 129, 0.35)');
                gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov'],
                        datasets: [{
                            label: 'Revenue (TSh)',
                            data: [0, 0, 0, 0, 0, <?= (int)$monthly_revenue ?>],
                            borderColor: '#10B981',
                            backgroundColor: gradient,
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#fff',
                            pointBorderColor: '#10B981',
                            pointBorderWidth: 3,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: isDark ? '#0F172A' : '#05472A',
                                padding: 12,
                                cornerRadius: 10,
                                displayColors: false,
                                callbacks: {
                                    label: (c) => 'TSh ' + Number(c.parsed.y).toLocaleString()
                                }
                            }
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: { color: isDark ? '#94A3B8' : '#64748B' }
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: isDark ? '#334155' : '#F1F5F9' },
                                border: { display: false },
                                ticks: {
                                    color: isDark ? '#94A3B8' : '#64748B',
                                    callback: (v) => 'TSh ' + v.toLocaleString()
                                }
                            }
                        }
                    }
                });
            }

            const subCtx = document.getElementById('subscriptionChart');
            if (subCtx) {
                new Chart(subCtx.getContext('2d'), {
                    type: 'doughnut',
                    data: {
                        labels: ['Active', 'Trial', 'Expired'],
                        datasets: [{
                            data: [
                                <?= (int)$active_count ?>,
                                <?= (int)$trial_count ?>,
                                <?= (int)$expired_count ?>
                            ],
                            backgroundColor: ['#10B981', '#F59E0B', '#EF4444'],
                            borderColor: isDark ? '#1E293B' : '#ffffff',
                            borderWidth: 4,
                            hoverOffset: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 14,
                                    color: isDark ? '#CBD5E1' : '#64748B',
                                    font: { size: 12, weight: '600' },
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    boxWidth: 8,
                                    boxHeight: 8
                                }
                            }
                        }
                    }
                });
            }
        })();
    </script>
</body>
</html>