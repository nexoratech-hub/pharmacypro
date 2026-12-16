<?php
// ================================================================
// FILE: admin/index.php
// Pharmacy Admin Dashboard — BLUE theme
// ✅ Inatumia admin-sidebar, admin-header, admin-footer (zake)
// ✅ Rangi za BLUE (#007EFF) — sawa na Super Admin
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Dashboard';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

// ── Fetch pharmacy info ────────────────────────────────────
$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy = null;
try {
    $pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);
    if ($pharmacy) {
        $pharmacy_name = $pharmacy['pharmacy_name'] ?? $pharmacy_name;
    }
} catch (Exception $e) {
    error_log("Pharmacy fetch error: " . $e->getMessage());
}

// ── Stats ──────────────────────────────────────────────────
$total_products     = 0;
$low_stock_count    = 0;
$total_sales_today  = 0;
$sales_amount_today = 0;
$total_customers    = 0;
$total_employees    = 0;

try {
    $total_products = (int) (DB::one(
        "SELECT COUNT(*) AS c FROM products WHERE pharmacy_id = ?",
        [$pharmacy_id]
    )['c'] ?? 0);

    $low_stock_count = (int) (DB::one(
        "SELECT COUNT(*) AS c FROM products WHERE pharmacy_id = ? AND stock_quantity <= reorder_level",
        [$pharmacy_id]
    )['c'] ?? 0);

    $today_sales = DB::one(
        "SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS total
         FROM sales
         WHERE pharmacy_id = ? AND DATE(created_at) = CURRENT_DATE()",
        [$pharmacy_id]
    );
    $total_sales_today  = (int) ($today_sales['c'] ?? 0);
    $sales_amount_today = (float) ($today_sales['total'] ?? 0);

    $total_customers = (int) (DB::one(
        "SELECT COUNT(*) AS c FROM customers WHERE pharmacy_id = ?",
        [$pharmacy_id]
    )['c'] ?? 0);

    $total_employees = (int) (DB::one(
        "SELECT COUNT(*) AS c FROM users
         WHERE pharmacy_id = ? AND role_id NOT IN (2, 3)",
        [$pharmacy_id]
    )['c'] ?? 0);
} catch (Exception $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
}

// ── Subscription info ─────────────────────────────────────
$subscription_status = 'trial';
$days_left = 0;
if ($pharmacy) {
    $subscription_status = $pharmacy['status'] ?? 'trial';
    if (!empty($pharmacy['subscription_ends_at'])) {
        $days_left = max(0, (int) ceil((strtotime($pharmacy['subscription_ends_at']) - time()) / 86400));
    } elseif (!empty($pharmacy['trial_ends_at'])) {
        $days_left = max(0, (int) ceil((strtotime($pharmacy['trial_ends_at']) - time()) / 86400));
    }
}

// ── Recent sales ──────────────────────────────────────────
$recent_sales = [];
try {
    $recent_sales = DB::all("
        SELECT s.*, u.full_name AS cashier_name
        FROM sales s
        LEFT JOIN users u ON u.id = s.user_id
        WHERE s.pharmacy_id = ?
        ORDER BY s.created_at DESC
        LIMIT 5
    ", [$pharmacy_id]);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($pharmacy_name) ?></title>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           SELF-CONTAINED CSS — Admin Dashboard (BLUE theme)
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
            --red-700:    #B91C1C;

            --amber-50:   #FFFBEB;
            --amber-500:  #F59E0B;
            --amber-600:  #D97706;
            --amber-700:  #B45309;

            --purple-50:  #F5F3FF;
            --purple-600: #7C3AED;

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

        /* ---- MAIN ---- */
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

        /* ---- SUBSCRIPTION BANNER ---- */
        .sub-banner {
            padding: 1rem 1.25rem;
            border-radius: 14px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            font-size: 0.88rem;
            font-weight: 500;
        }
        .sub-banner.trial { background: var(--amber-50); color: var(--amber-700); border-left: 4px solid var(--amber-500); }
        .sub-banner.active { background: var(--green-50); color: var(--green-700); border-left: 4px solid var(--green-500); }
        .sub-banner.expired { background: var(--red-50); color: var(--red-700); border-left: 4px solid var(--red-500); }
        .sub-banner i { font-size: 1.2rem; flex-shrink: 0; }
        .sub-banner strong { font-weight: 800; }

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
            min-width: 0;
        }
        .sa-mini-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -6px rgba(15, 23, 42, 0.12);
            border-color: var(--blue-200);
        }
        .sa-mini-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .sa-mini-icon.blue   { background: var(--blue-50);   color: var(--primary); }
        .sa-mini-icon.green  { background: var(--green-50);  color: var(--green-600); }
        .sa-mini-icon.amber  { background: var(--amber-50);  color: var(--amber-600); }
        .sa-mini-icon.red    { background: var(--red-50);    color: var(--red-600); }
        .sa-mini-icon.purple { background: var(--purple-50); color: var(--purple-600); }

        .sa-mini-value {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--slate-800);
            letter-spacing: -0.02em;
            line-height: 1.1;
            white-space: nowrap;
        }
        .sa-mini-label {
            font-size: 0.78rem;
            color: var(--slate-500);
            font-weight: 500;
            margin-top: 2px;
            white-space: nowrap;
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
            width: 36px; height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }
        .sa-quick-action.blue   i { background: var(--blue-50);   color: var(--primary); }
        .sa-quick-action.green  i { background: var(--green-50);  color: var(--green-600); }
        .sa-quick-action.amber  i { background: var(--amber-50);  color: var(--amber-600); }
        .sa-quick-action.purple i { background: var(--purple-50); color: var(--purple-600); }
        .sa-quick-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 22px -6px rgba(15, 23, 42, 0.14);
            border-color: var(--blue-200);
            color: var(--primary-dk);
        }

        /* ---- CONTENT GRID ---- */
        .sa-content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .sa-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            width: 100%;
            max-width: 100%;
        }

        .sa-card-header {
            padding: 1.15rem 1.35rem;
            border-bottom: 1px solid var(--slate-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .sa-card-header h3 {
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--slate-800);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .sa-card-header h3 i { color: var(--primary); }
        .sa-card-body { padding: 1.25rem; }

        /* ---- SALES LIST ---- */
        .sale-item {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.85rem 0;
            border-bottom: 1px solid var(--slate-100);
        }
        .sale-item:last-child { border-bottom: none; }
        .sale-avatar {
            width: 38px; height: 38px;
            border-radius: 10px;
            background: var(--blue-50);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        .sale-info { flex: 1; min-width: 0; }
        .sale-info strong {
            display: block;
            font-size: 0.85rem;
            color: var(--slate-800);
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sale-info small {
            font-size: 0.72rem;
            color: var(--slate-500);
        }
        .sale-amount {
            font-size: 0.9rem;
            font-weight: 800;
            color: var(--primary);
            white-space: nowrap;
        }

        /* ---- EMPTY ---- */
        .sa-empty {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--slate-500);
        }
        .sa-empty i {
            font-size: 2rem;
            color: var(--slate-300);
            margin-bottom: 0.5rem;
            display: block;
        }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 1199.98px) {
            .sa-stats-mini { grid-template-columns: repeat(2, 1fr); }
            .sa-quick-actions { grid-template-columns: repeat(2, 1fr); }
            .sa-content-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.35rem; }
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-quick-actions { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <!-- ADMIN SIDEBAR (BLUE, pharmacy links) -->
    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>

    <!-- ADMIN HEADER (BLUE) -->
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <!-- MAIN -->
    <main class="sa-main">
        <div class="sa-content">

            <!-- Page Header -->
            <div class="sa-page-header">
                <h1><i class="fas fa-chart-pie"></i> Dashboard</h1>
                <p>Welcome back, <strong><?= e($full_name) ?></strong>! 🏥 Overview of your pharmacy.</p>
            </div>

            <!-- Subscription Banner -->
            <?php if ($subscription_status === 'trial'): ?>
                <div class="sub-banner trial">
                    <div>
                        <i class="fas fa-gift"></i>
                        <strong>Trial Account</strong>
                        <?php if ($days_left > 0): ?>
                            — <?= $days_left ?> day<?= $days_left !== 1 ? 's' : '' ?> remaining.
                        <?php else: ?>
                            — Your trial has expired. Please upgrade.
                        <?php endif; ?>
                    </div>
                    <a href="<?= APP_URL ?>/admin/subscription.php" style="color:inherit;font-weight:700;text-decoration:underline;">
                        Upgrade →
                    </a>
                </div>
            <?php elseif ($subscription_status === 'active'): ?>
                <div class="sub-banner active">
                    <div>
                        <i class="fas fa-circle-check"></i>
                        <strong>Active Subscription</strong>
                        <?php if ($days_left > 0): ?>
                            — <?= $days_left ?> day<?= $days_left !== 1 ? 's' : '' ?> remaining.
                        <?php endif; ?>
                    </div>
                    <a href="<?= APP_URL ?>/admin/subscription.php" style="color:inherit;font-weight:700;text-decoration:underline;">
                        Manage →
                    </a>
                </div>
            <?php elseif (in_array($subscription_status, ['expired', 'suspended', 'cancelled'])): ?>
                <div class="sub-banner expired">
                    <div>
                        <i class="fas fa-triangle-exclamation"></i>
                        <strong>Subscription <?= e(ucfirst($subscription_status)) ?></strong>
                        — Please renew to continue.
                    </div>
                    <a href="<?= APP_URL ?>/admin/subscription.php" style="color:inherit;font-weight:700;text-decoration:underline;">
                        Renew →
                    </a>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-pills"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_products) ?></div>
                        <div class="sa-mini-label">Total Products</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-triangle-exclamation"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($low_stock_count) ?></div>
                        <div class="sa-mini-label">Low Stock</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-cash-register"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_sales_today) ?></div>
                        <div class="sa-mini-label">Sales Today</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div>
                        <div class="sa-mini-value">TSh <?= number_format($sales_amount_today) ?></div>
                        <div class="sa-mini-label">Revenue Today</div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="sa-quick-actions">
                <a href="<?= APP_URL ?>/admin/pos.php" class="sa-quick-action blue">
                    <i class="fas fa-cash-register"></i>
                    <span>New Sale (POS)</span>
                </a>
                <a href="<?= APP_URL ?>/admin/product-add.php" class="sa-quick-action green">
                    <i class="fas fa-plus"></i>
                    <span>Add Product</span>
                </a>
                <a href="<?= APP_URL ?>/admin/employees.php" class="sa-quick-action amber">
                    <i class="fas fa-user-plus"></i>
                    <span>Add Employee</span>
                </a>
                <a href="<?= APP_URL ?>/admin/reports.php" class="sa-quick-action purple">
                    <i class="fas fa-chart-line"></i>
                    <span>View Reports</span>
                </a>
            </div>

            <!-- Content Grid -->
            <div class="sa-content-grid">

                <!-- Recent Sales -->
                <div class="sa-card">
                    <div class="sa-card-header">
                        <h3><i class="fas fa-receipt"></i> Recent Sales</h3>
                        <a href="<?= APP_URL ?>/admin/sales.php" style="font-size:0.82rem;font-weight:600;color:var(--primary);text-decoration:none;">
                            View All →
                        </a>
                    </div>
                    <div class="sa-card-body">
                        <?php if (empty($recent_sales)): ?>
                            <div class="sa-empty">
                                <i class="fas fa-receipt"></i>
                                <div>No sales yet</div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_sales as $sale): ?>
                                <div class="sale-item">
                                    <div class="sale-avatar">
                                        <i class="fas fa-receipt"></i>
                                    </div>
                                    <div class="sale-info">
                                        <strong>Invoice #<?= e($sale['invoice_number'] ?? $sale['id'] ?? '—') ?></strong>
                                        <small>
                                            <?= e($sale['cashier_name'] ?? 'Cashier') ?> ·
                                            <?= date('d M Y, H:i', strtotime($sale['created_at'])) ?>
                                        </small>
                                    </div>
                                    <div class="sale-amount">
                                        TSh <?= number_format($sale['total_amount'] ?? 0) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Pharmacy Info -->
                <div class="sa-card">
                    <div class="sa-card-header">
                        <h3><i class="fas fa-circle-info"></i> Pharmacy Info</h3>
                    </div>
                    <div class="sa-card-body">
                        <div style="margin-bottom:1rem;">
                            <div style="font-size:0.72rem;color:var(--slate-500);font-weight:600;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.35rem;">Pharmacy Name</div>
                            <div style="font-size:0.95rem;font-weight:700;color:var(--slate-800);"><?= e($pharmacy_name) ?></div>
                        </div>
                        <div style="margin-bottom:1rem;">
                            <div style="font-size:0.72rem;color:var(--slate-500);font-weight:600;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.35rem;">Pharmacy Code</div>
                            <div style="font-size:0.95rem;font-weight:700;color:var(--slate-800);font-family:'Courier New',monospace;"><?= e($pharmacy['pharmacy_code'] ?? '—') ?></div>
                        </div>
                        <div style="margin-bottom:1rem;">
                            <div style="font-size:0.72rem;color:var(--slate-500);font-weight:600;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.35rem;">Customers</div>
                            <div style="font-size:0.95rem;font-weight:700;color:var(--slate-800);"><?= number_format($total_customers) ?></div>
                        </div>
                        <div>
                            <div style="font-size:0.72rem;color:var(--slate-500);font-weight:600;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:0.35rem;">Team Members</div>
                            <div style="font-size:0.95rem;font-weight:700;color:var(--slate-800);"><?= number_format($total_employees) ?></div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ADMIN FOOTER -->
            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>