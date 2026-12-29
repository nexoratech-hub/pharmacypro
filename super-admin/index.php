<?php
// ================================================================
// FILE: super-admin/index.php
// Dashboard — Angular Material style + Green theme + Dark mode
// ✅ Design system (CSS variables, 8px grid)
// ✅ Angular Material style cards
// ✅ Green theme (#05472A)
// ✅ Dark mode support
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

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           DESIGN SYSTEM — Angular Material Style
           ============================================================ */
        :root {
            /* ── Colors ──────────────────────────────────────── */
            --color-primary:        #05472A;
            --color-primary-hover:  #043D24;
            --color-primary-light:  #10B981;
            --color-primary-50:     #ECFDF5;
            --color-primary-100:    #D1FAE5;
            --color-primary-200:    #A7F3D0;

            --color-success:        #10B981;
            --color-success-50:     #ECFDF5;
            --color-warning:        #F59E0B;
            --color-warning-50:     #FFFBEB;
            --color-danger:         #EF4444;
            --color-danger-50:      #FEF2F2;
            --color-info:           #3B82F6;
            --color-info-50:        #EFF6FF;

            /* ── Neutrals ────────────────────────────────────── */
            --color-bg:             #F8FAFC;
            --color-surface:        #FFFFFF;
            --color-surface-hover:  #F1F5F9;
            --color-border:         #E2E8F0;
            --color-border-hover:   #CBD5E1;
            --color-text:           #1E293B;
            --color-text-secondary: #64748B;
            --color-text-muted:     #94A3B8;

            /* ── Spacing (8px grid) ──────────────────────────── */
            --space-1:  4px;
            --space-2:  8px;
            --space-3:  12px;
            --space-4:  16px;
            --space-5:  20px;
            --space-6:  24px;
            --space-8:  32px;
            --space-10: 40px;
            --space-12: 48px;
            --space-16: 64px;

            /* ── Typography ──────────────────────────────────── */
            --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            --font-mono: 'Courier New', monospace;

            --text-xs:   0.75rem;
            --text-sm:   0.875rem;
            --text-base: 1rem;
            --text-lg:   1.125rem;
            --text-xl:   1.25rem;
            --text-2xl:  1.5rem;
            --text-3xl:  1.875rem;

            --font-normal:   400;
            --font-medium:   500;
            --font-semibold: 600;
            --font-bold:     700;
            --font-extrabold:800;

            /* ── Border radius ───────────────────────────────── */
            --radius-sm:  6px;
            --radius-md:  8px;
            --radius-lg:  12px;
            --radius-xl:  16px;
            --radius-2xl: 20px;
            --radius-full: 9999px;

            /* ── Shadows (elevation) ─────────────────────────── */
            --shadow-xs: 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.08);
            --shadow-md: 0 4px 12px -2px rgba(15, 23, 42, 0.12);
            --shadow-lg: 0 8px 24px -4px rgba(15, 23, 42, 0.16);
            --shadow-xl: 0 16px 40px -8px rgba(15, 23, 42, 0.2);

            /* ── Transitions ─────────────────────────────────── */
            --transition-fast:   150ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-normal: 200ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow:   300ms cubic-bezier(0.16, 1, 0.3, 1);

            --sidebar-w: 280px;
            --header-h:  70px;
        }

        /* ── Dark mode ─────────────────────────────────────── */
        body.dark-mode {
            --color-bg:             #0F172A;
            --color-surface:        #1E293B;
            --color-surface-hover:  #334155;
            --color-border:         #334155;
            --color-border-hover:   #475569;
            --color-text:           #F1F5F9;
            --color-text-secondary: #94A3B8;
            --color-text-muted:     #64748B;

            --color-primary-50:  rgba(16, 185, 129, 0.15);
            --color-primary-100: rgba(16, 185, 129, 0.2);
            --color-primary-200: rgba(16, 185, 129, 0.3);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            font-family: var(--font-sans);
            background: var(--color-bg);
            background-image:
                radial-gradient(at 0% 0%, rgba(5, 71, 42, 0.06) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16, 185, 129, 0.05) 0px, transparent 50%);
            background-attachment: fixed;
            color: var(--color-text);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            transition: background 0.3s ease, color 0.3s ease;
        }

        a { text-decoration: none; }
        button { font-family: inherit; }

        /* ---- MAIN ---- */
        .sa-main {
            margin-left: var(--sidebar-w);
            padding-top: var(--header-h);
            min-height: 100vh;
            transition: margin-left var(--transition-slow);
        }
        body.sidebar-collapsed .sa-main { margin-left: 76px; }
        @media (max-width: 991.98px) {
            .sa-main { margin-left: 0; }
        }

        .sa-content {
            padding: var(--space-6);
            max-width: 1600px;
            margin: 0 auto;
            width: 100%;
        }

        /* ---- PAGE HEADER ---- */
        .sa-page-header {
            margin-bottom: var(--space-6);
        }
        .sa-page-header h1 {
            font-size: var(--text-xl);
            font-weight: var(--font-extrabold);
            color: var(--color-text);
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: var(--space-2);
            margin-bottom: var(--space-1);
        }
        .sa-page-header h1 i {
            color: var(--color-primary);
            font-size: var(--text-base);
        }
        body.dark-mode .sa-page-header h1 i { color: var(--color-primary-light); }
        .sa-page-header p {
            color: var(--color-text-secondary);
            font-size: var(--text-sm);
            margin: 0;
        }

        /* ---- ALERTS ---- */
        .sa-alert {
            padding: var(--space-3) var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-5);
            font-size: var(--text-sm);
            font-weight: var(--font-medium);
            display: flex;
            align-items: center;
            gap: var(--space-3);
            line-height: 1.5;
        }
        .sa-alert.success {
            background: var(--color-success-50);
            color: var(--color-success);
            border-left: 4px solid var(--color-success);
        }
        .sa-alert.error {
            background: var(--color-danger-50);
            color: var(--color-danger);
            border-left: 4px solid var(--color-danger);
        }
        .sa-alert i { flex-shrink: 0; }
        body.dark-mode .sa-alert.success { color: #6EE7B7; }
        body.dark-mode .sa-alert.error { color: #FCA5A5; }

        /* ============================================================
           SUMMARY CARDS — Angular Material Style
           ── Icon juu, label, value chini
           ── Kama mat-card ya Angular Material
           ============================================================ */
        .sa-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: var(--space-4);
            margin-bottom: var(--space-6);
        }

        .sa-stat-card {
            position: relative;
            background: var(--color-surface);
            border-radius: var(--radius-xl);
            border: 1px solid var(--color-border);
            padding: var(--space-5);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: var(--space-3);
            transition: all var(--transition-slow);
            box-shadow: var(--shadow-xs);
            overflow: hidden;
        }
        .sa-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            border-color: var(--color-primary-200);
        }
        body.dark-mode .sa-stat-card:hover {
            box-shadow: var(--shadow-lg);
        }

        /* Icon — kama mat-icon */
        .sa-stat-icon {
            width: 44px;
            height: 44px;
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-lg);
            flex-shrink: 0;
            background: var(--color-primary-50);
            color: var(--color-primary);
        }
        body.dark-mode .sa-stat-icon { color: var(--color-primary-light); }

        .sa-stat-icon.green   { background: var(--color-success-50);  color: var(--color-success); }
        .sa-stat-icon.amber   { background: var(--color-warning-50);  color: var(--color-warning); }
        .sa-stat-icon.red     { background: var(--color-danger-50);   color: var(--color-danger); }

        body.dark-mode .sa-stat-icon.green { color: #6EE7B7; }
        body.dark-mode .sa-stat-icon.amber { color: #FBBF24; }
        body.dark-mode .sa-stat-icon.red   { color: #FCA5A5; }

        .sa-stat-label {
            font-size: var(--text-xs);
            font-weight: var(--font-semibold);
            color: var(--color-text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            line-height: 1.3;
        }
        .sa-stat-value {
            font-size: var(--text-2xl);
            font-weight: var(--font-extrabold);
            color: var(--color-text);
            letter-spacing: -0.02em;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-variant-numeric: tabular-nums;
        }

        /* ============================================================
           QUICK ACTIONS — mat-button style
           ============================================================ */
        .sa-quick-actions {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: var(--space-3);
            margin-bottom: var(--space-6);
        }
        .sa-quick-action {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-2);
            padding: var(--space-3) var(--space-4);
            border-radius: var(--radius-md);
            color: #fff;
            text-decoration: none;
            font-size: var(--text-sm);
            font-weight: var(--font-semibold);
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
            height: 48px;
        }
        .sa-quick-action::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.15), transparent);
            opacity: 0;
            transition: opacity var(--transition-normal);
        }
        .sa-quick-action:hover::before { opacity: 1; }
        .sa-quick-action:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
            color: #fff;
        }
        .sa-quick-action i {
            font-size: var(--text-sm);
            flex-shrink: 0;
        }

        /* Colors */
        .sa-quick-action.blue  { background: linear-gradient(135deg, #10B981, #059669); }
        .sa-quick-action.green { background: linear-gradient(135deg, #059669, #047857); }
        .sa-quick-action.amber { background: linear-gradient(135deg, #0D9488, #0F766E); }
        .sa-quick-action.red   { background: linear-gradient(135deg, #064E3B, #05472A); }

        /* ============================================================
           CHARTS — mat-card style
           ============================================================ */
        .sa-charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: var(--space-5);
            margin-bottom: var(--space-6);
        }
        .sa-chart-card {
            background: var(--color-surface);
            border-radius: var(--radius-xl);
            border: 1px solid var(--color-border);
            box-shadow: var(--shadow-xs);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: all var(--transition-slow);
        }
        .sa-chart-card:hover {
            box-shadow: var(--shadow-md);
        }
        .sa-chart-header {
            padding: var(--space-4) var(--space-5);
            border-bottom: 1px solid var(--color-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: var(--space-3);
        }
        .sa-chart-header h3 {
            font-size: var(--text-sm);
            font-weight: var(--font-bold);
            color: var(--color-text);
            margin: 0;
            display: flex;
            align-items: center;
            gap: var(--space-2);
        }
        .sa-chart-header h3 i {
            color: var(--color-primary);
            font-size: var(--text-sm);
        }
        body.dark-mode .sa-chart-header h3 i { color: var(--color-primary-light); }

        .sa-chart-badge {
            font-size: var(--text-xs);
            font-weight: var(--font-semibold);
            color: var(--color-text-secondary);
            background: var(--color-surface-hover);
            padding: var(--space-1) var(--space-3);
            border-radius: var(--radius-sm);
            white-space: nowrap;
        }
        .sa-chart-body {
            padding: var(--space-5);
            height: 270px;
            position: relative;
        }
        .sa-chart-body canvas { max-height: 100%; }

        /* ---- FOOTER ---- */
        .sa-footer {
            margin-top: var(--space-8);
            padding: var(--space-4) var(--space-6);
            border-top: 1px solid var(--color-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: var(--space-3);
            font-size: var(--text-sm);
            color: var(--color-text-secondary);
            background: var(--color-surface);
            border-radius: var(--radius-xl);
        }
        .sa-footer-brand {
            display: flex;
            align-items: center;
            gap: var(--space-2);
            font-weight: var(--font-semibold);
            color: var(--color-text);
        }
        .sa-footer-brand i { color: var(--color-primary); }
        body.dark-mode .sa-footer-brand i { color: var(--color-primary-light); }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 1199.98px) {
            .sa-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sa-quick-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sa-charts-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 767.98px) {
            .sa-content { padding: var(--space-4); }
            .sa-page-header h1 { font-size: var(--text-lg); }
            .sa-stats-grid { grid-template-columns: 1fr; }
            .sa-quick-actions { grid-template-columns: 1fr; }
            .sa-chart-body { height: 240px; }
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

            <!-- Summary Cards — Angular Material Style -->
            <div class="sa-stats-grid">
                <div class="sa-stat-card">
                    <div class="sa-stat-icon">
                        <i class="fas fa-hospital"></i>
                    </div>
                    <div class="sa-stat-label">Total Pharmacies</div>
                    <div class="sa-stat-value"><?= number_format($total_pharmacies) ?></div>
                </div>

                <div class="sa-stat-card">
                    <div class="sa-stat-icon green">
                        <i class="fas fa-circle-check"></i>
                    </div>
                    <div class="sa-stat-label">Active Subscriptions</div>
                    <div class="sa-stat-value"><?= number_format($active_subs) ?></div>
                </div>

                <div class="sa-stat-card">
                    <div class="sa-stat-icon amber">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="sa-stat-label">Trial Accounts</div>
                    <div class="sa-stat-value"><?= number_format($trial_count) ?></div>
                </div>

                <div class="sa-stat-card">
                    <div class="sa-stat-icon red">
                        <i class="fas fa-money-bill-trend-up"></i>
                    </div>
                    <div class="sa-stat-label">Monthly Revenue</div>
                    <div class="sa-stat-value">TSh <?= number_format($monthly_revenue) ?></div>
                </div>
            </div>

            <!-- Quick Actions -->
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

            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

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