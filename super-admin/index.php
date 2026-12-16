<?php
// ================================================================
// FILE: super-admin/index.php
// Dashboard — shared sidebar + header + footer
// ✅ CSS yake mwenyewe (self-contained, haitegemei super-admin.css)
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
           SELF-CONTAINED CSS — Super Admin Dashboard
           ============================================================ */
        :root {
            --primary:    #007EFF;
            --primary-dk: #0066CC;
            --primary-lt: #40C4FF;

            --blue-50:    #EFF6FF;
            --blue-100:   #DBEAFE;
            --blue-200:   #BFDBFE;
            --blue-300:   #93C5FD;

            --green-50:   #ECFDF5;
            --green-200:  #A7F3D0;
            --green-500:  #10B981;
            --green-600:  #059669;
            --green-700:  #047857;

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

            --sidebar-w: 270px;
            --header-h:  70px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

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
            transition: padding 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        /* ---- MAIN ---- */
        .sa-main {
            margin-left: var(--sidebar-w);
            padding-top: var(--header-h);
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        body.sidebar-collapsed .sa-main { margin-left: 80px; }

        @media (max-width: 991.98px) {
            .sa-main { margin-left: 0; }
        }

        .sa-content {
            padding: 1.75rem;
            max-width: 1600px;
            margin: 0 auto;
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
        .sa-alert i { flex-shrink: 0; }

        /* ---- MINI STATS ---- */
        .sa-stats-mini {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .sa-mini-card {
            background: #fff;
            border-radius: 16px;
            border: 1px solid var(--slate-200);
            padding: 1.15rem 1.25rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.25s ease;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .sa-mini-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -6px rgba(15, 23, 42, 0.12);
            border-color: var(--blue-200);
        }

        .sa-mini-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .sa-mini-icon.blue   { background: var(--blue-50);  color: var(--primary); }
        .sa-mini-icon.green  { background: var(--green-50); color: var(--green-600); }
        .sa-mini-icon.amber  { background: var(--amber-50); color: var(--amber-600); }
        .sa-mini-icon.red    { background: var(--red-50);   color: var(--red-600); }

        .sa-mini-value {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--slate-800);
            letter-spacing: -0.02em;
            line-height: 1.1;
        }
        .sa-mini-label {
            font-size: 0.78rem;
            color: var(--slate-500);
            font-weight: 500;
            margin-top: 2px;
        }

        /* ---- QUICK ACTIONS ---- */
        .sa-quick-actions {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .sa-quick-action {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem 1.15rem;
            border-radius: 14px;
            background: #fff;
            border: 1px solid var(--slate-200);
            color: var(--slate-800);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.22s ease;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .sa-quick-action i {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }
        .sa-quick-action.blue  i { background: var(--blue-50);  color: var(--primary); }
        .sa-quick-action.green i { background: var(--green-50); color: var(--green-600); }
        .sa-quick-action.amber i { background: var(--amber-50); color: var(--amber-600); }
        .sa-quick-action.red   i { background: var(--red-50);   color: var(--red-600); }

        .sa-quick-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 22px -6px rgba(15, 23, 42, 0.14);
            border-color: var(--blue-200);
            color: var(--primary-dk);
        }
        .sa-quick-action.blue:hover  { border-color: var(--blue-300); }
        .sa-quick-action.green:hover { border-color: var(--green-200); }
        .sa-quick-action.amber:hover { border-color: #FCD34D; }
        .sa-quick-action.red:hover   { border-color: var(--red-200); }

        /* ---- CHARTS GRID ---- */
        .sa-charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .sa-chart-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .sa-chart-header {
            padding: 1.15rem 1.35rem;
            border-bottom: 1px solid var(--slate-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .sa-chart-header h3 {
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--slate-800);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .sa-chart-header h3 i { color: var(--primary); }

        .sa-chart-badge {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--slate-500);
            background: var(--slate-100);
            padding: 4px 10px;
            border-radius: 8px;
            white-space: nowrap;
        }

        .sa-chart-body {
            padding: 1.25rem;
            height: 280px;
            position: relative;
        }
        .sa-chart-body canvas {
            max-height: 100%;
        }

        /* ---- FOOTER (kama shared footer haipo) ---- */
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
        @media (max-width: 1199.98px) {
            .sa-stats-mini { grid-template-columns: repeat(2, 1fr); }
            .sa-quick-actions { grid-template-columns: repeat(2, 1fr); }
            .sa-charts-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.35rem; }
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
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_pharmacies) ?></div>
                        <div class="sa-mini-label">Total Pharmacies</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-circle-check"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($active_subs) ?></div>
                        <div class="sa-mini-label">Active Subscriptions</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-clock"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($trial_count) ?></div>
                        <div class="sa-mini-label">Trial Accounts</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div>
                        <div class="sa-mini-value">TSh <?= number_format($monthly_revenue) ?></div>
                        <div class="sa-mini-label">Monthly Revenue</div>
                    </div>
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

            const revenueCtx = document.getElementById('revenueChart');
            if (revenueCtx) {
                const ctx = revenueCtx.getContext('2d');
                const gradient = ctx.createLinearGradient(0, 0, 0, 280);
                gradient.addColorStop(0, 'rgba(0, 126, 255, 0.35)');
                gradient.addColorStop(1, 'rgba(0, 126, 255, 0)');

                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov'],
                        datasets: [{
                            label: 'Revenue (TSh)',
                            data: [0, 0, 0, 0, 0, <?= (int)$monthly_revenue ?>],
                            borderColor: '#007EFF',
                            backgroundColor: gradient,
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: '#fff',
                            pointBorderColor: '#007EFF',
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
                                backgroundColor: '#0F172A',
                                padding: 12,
                                cornerRadius: 10,
                                displayColors: false,
                                callbacks: {
                                    label: (c) => 'TSh ' + Number(c.parsed.y).toLocaleString()
                                }
                            }
                        },
                        scales: {
                            x: { grid: { display: false }, border: { display: false } },
                            y: {
                                beginAtZero: true,
                                grid: { color: '#F1F5F9' },
                                border: { display: false },
                                ticks: { callback: (v) => 'TSh ' + v.toLocaleString() }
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
                            backgroundColor: ['#007EFF', '#F59E0B', '#EF4444'],
                            borderColor: '#ffffff',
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