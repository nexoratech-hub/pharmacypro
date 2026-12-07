<?php
// ================================================================
// FILE: super-admin/index.php
// Dashboard — shared sidebar + header + footer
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

    <!-- SHARED CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/super-admin.css">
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