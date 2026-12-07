<?php
// ================================================================
// FILE: super-admin/activity-logs.php
// View platform-wide activity logs (audit_logs table)
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Activity Logs';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Filters ────────────────────────────────────────────────
$module_filter = $_GET['module'] ?? '';
$search_filter = trim($_GET['search'] ?? '');
$date_filter   = $_GET['date'] ?? '';

$where = [];
$params = [];

if ($module_filter !== '') {
    $where[] = "a.module = ?";
    $params[] = $module_filter;
}

if ($search_filter !== '') {
    $where[] = "(a.description LIKE ? OR a.user_name LIKE ? OR a.action LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($date_filter !== '') {
    $where[] = "DATE(a.created_at) = ?";
    $params[] = $date_filter;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// ── Fetch activity logs ────────────────────────────────────
$logs = DB::all("
    SELECT a.*,
           p.pharmacy_name,
           p.pharmacy_code
    FROM audit_logs a
    LEFT JOIN pharmacies p ON p.id = a.pharmacy_id
    $where_sql
    ORDER BY a.created_at DESC
    LIMIT 500
", $params);

// ── Fetch available modules ────────────────────────────────
$modules = DB::all("SELECT DISTINCT module FROM audit_logs WHERE module IS NOT NULL ORDER BY module ASC");

// ── Stats ──────────────────────────────────────────────────
$total_logs = count($logs);
$today_count = 0;
$unique_users = [];
$unique_modules = [];

$today = date('Y-m-d');
foreach ($logs as $log) {
    if (date('Y-m-d', strtotime($log['created_at'])) === $today) {
        $today_count++;
    }
    if (!empty($log['user_name'])) {
        $unique_users[$log['user_name']] = true;
    }
    if (!empty($log['module'])) {
        $unique_modules[$log['module']] = true;
    }
}

$unique_user_count = count($unique_users);
$unique_module_count = count($unique_modules);

// ── Module badge colors ────────────────────────────────────
$module_colors = [
    'system'      => 'purple',
    'auth'        => 'blue',
    'pharmacies'  => 'blue',
    'subscriptions' => 'green',
    'payments'    => 'green',
    'plans'       => 'amber',
    'users'       => 'blue',
    'settings'    => 'gray',
    'announcements' => 'amber',
    'tickets'     => 'red',
    'pos'         => 'green',
    'products'    => 'blue',
    'inventory'   => 'amber',
    'sales'       => 'green',
];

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

    <style>
        /* ============================================================
           ACTIVITY LOGS PAGE — Page-specific CSS
           ============================================================ */

        .sa-stats-mini {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .sa-mini-card {
            background: #fff;
            border-radius: 14px;
            padding: 1rem 1.15rem;
            border: 1px solid var(--slate-200);
            display: flex;
            align-items: center;
            gap: 0.85rem;
            transition: all 0.25s ease;
        }
        .sa-mini-card:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08); }
        .sa-mini-icon {
            width: 44px; height: 44px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
        }
        .sa-mini-icon.blue   { background: rgba(0, 126, 255, 0.1); color: #007EFF; }
        .sa-mini-icon.green  { background: #ECFDF5; color: #059669; }
        .sa-mini-icon.amber  { background: #FFFBEB; color: #D97706; }
        .sa-mini-icon.purple { background: #F5F3FF; color: #7C3AED; }
        .sa-mini-value { font-size: 1.35rem; font-weight: 800; color: var(--slate-800); line-height: 1.1; }
        .sa-mini-label { font-size: 0.75rem; color: var(--slate-500); font-weight: 500; margin-top: 2px; }

        .sa-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        .sa-table-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding: 1.25rem 1.4rem;
            background: #007EFF;
            color: #fff;
        }
        .sa-table-title { display: flex; align-items: center; gap: 0.85rem; }
        .sa-table-title-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.22);
            border: 1px solid rgba(255, 255, 255, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        .sa-table-title h3 { font-size: 1.05rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-table-title p { font-size: 0.78rem; color: rgba(255, 255, 255, 0.9); margin: 2px 0 0; }

        .sa-table-filters {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
        }
        .sa-filter-select,
        .sa-filter-input {
            height: 40px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.2);
            color: #fff;
            font-size: 0.85rem;
            padding: 0 12px;
            outline: none;
        }
        .sa-filter-select option { color: var(--slate-800); background: #fff; }
        .sa-filter-select { min-width: 140px; }
        .sa-filter-input { min-width: 200px; }
        .sa-filter-input::placeholder { color: rgba(255, 255, 255, 0.8); }
        .sa-filter-input:focus, .sa-filter-select:focus {
            background: rgba(255, 255, 255, 0.3);
            border-color: #fff;
        }
        .sa-filter-btn {
            height: 40px;
            padding: 0 1rem;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.2s ease;
        }
        .sa-filter-btn:hover { background: rgba(255, 255, 255, 0.3); }
        .sa-filter-btn.clear { background: rgba(255, 255, 255, 0.1); }

        .sa-table-wrap { overflow-x: auto; }
        .sa-table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        .sa-table thead { background: var(--slate-50); }
        .sa-table th {
            text-align: left;
            padding: 0.85rem 1rem;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--slate-500);
            border-bottom: 1px solid var(--slate-200);
            white-space: nowrap;
        }
        .sa-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }
        .sa-table tbody tr { transition: all 0.2s ease; }
        .sa-table tbody tr:hover { background: rgba(0, 126, 255, 0.05); }

        /* Action badge */
        .sa-action-badge {
            font-family: 'Courier New', monospace;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--slate-800);
            background: var(--slate-100);
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            display: inline-block;
        }

        /* Module badges */
        .sa-module-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .sa-module-badge.purple { background: #F5F3FF; color: #6D28D9; }
        .sa-module-badge.blue   { background: var(--blue-50); color: var(--blue-700); }
        .sa-module-badge.green  { background: #ECFDF5; color: #047857; }
        .sa-module-badge.amber  { background: #FFFBEB; color: #B45309; }
        .sa-module-badge.red    { background: #FEF2F2; color: #B91C1C; }
        .sa-module-badge.gray   { background: var(--slate-100); color: var(--slate-600); }

        /* User cell */
        .sa-user-cell {
            display: flex;
            align-items: center;
            gap: 0.55rem;
        }
        .sa-user-cell-avatar {
            width: 32px; height: 32px;
            border-radius: 50%;
            background: #007EFF;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        .sa-user-cell-info strong { display: block; color: var(--slate-800); font-weight: 600; font-size: 0.85rem; }
        .sa-user-cell-info small { color: var(--slate-500); font-size: 0.72rem; }

        .sa-description-text {
            font-size: 0.82rem;
            color: var(--slate-600);
            line-height: 1.4;
            max-width: 400px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .sa-entity-info {
            font-size: 0.78rem;
            color: var(--slate-600);
        }
        .sa-entity-info strong { color: var(--slate-800); font-weight: 600; }

        .sa-date-cell {
            font-size: 0.8rem;
            color: var(--slate-600);
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
        }
        .sa-date-cell .date { font-weight: 600; color: var(--slate-800); }
        .sa-date-cell .time { font-size: 0.72rem; color: var(--slate-500); }

        /* Empty state */
        .sa-empty { text-align: center; padding: 4rem 2rem; }
        .sa-empty-icon {
            width: 80px; height: 80px;
            margin: 0 auto 1rem;
            border-radius: 22px;
            background: rgba(0, 126, 255, 0.1);
            color: #007EFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }
        .sa-empty h4 { font-size: 1.1rem; font-weight: 800; color: var(--slate-800); margin-bottom: 0.5rem; }
        .sa-empty p { color: var(--slate-500); font-size: 0.9rem; }

        .sa-alert { padding: 0.9rem 1.1rem; border-radius: 14px; margin-bottom: 1.25rem; font-size: 0.9rem; font-weight: 500; display: flex; align-items: center; gap: 0.7rem; }
        .sa-alert.success { background: #ECFDF5; color: #047857; border-left: 4px solid #10B981; }

        @media (max-width: 991.98px) {
            .sa-stats-mini { grid-template-columns: repeat(2, 1fr); }
            .sa-table-filters { width: 100%; }
            .sa-filter-select, .sa-filter-input { flex: 1; }
        }
        @media (max-width: 575.98px) {
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-description-text { -webkit-line-clamp: 3; }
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
                    <h1><i class="fas fa-clipboard-list"></i> Activity Logs</h1>
                    <p>Monitor all actions performed across the platform.</p>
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

            <!-- Stats -->
            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-clipboard-list"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_logs) ?></div>
                        <div class="sa-mini-label">Total Logs</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-calendar-day"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($today_count) ?></div>
                        <div class="sa-mini-label">Today</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-users"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($unique_user_count) ?></div>
                        <div class="sa-mini-label">Unique Users</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon purple"><i class="fas fa-cube"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($unique_module_count) ?></div>
                        <div class="sa-mini-label">Modules</div>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="sa-card">
                <div class="sa-table-header">
                    <div class="sa-table-title">
                        <div class="sa-table-title-icon"><i class="fas fa-clipboard-list"></i></div>
                        <div>
                            <h3>All Activity</h3>
                            <p><?= number_format($total_logs) ?> log entries</p>
                        </div>
                    </div>
                    <form method="get" class="sa-table-filters">
                        <select name="module" class="sa-filter-select" onchange="this.form.submit()">
                            <option value="">All Modules</option>
                            <?php foreach ($modules as $m): ?>
                                <option value="<?= e($m['module']) ?>" <?= $module_filter === $m['module'] ? 'selected' : '' ?>>
                                    <?= e(ucfirst($m['module'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" name="date" class="sa-filter-input" style="min-width:140px;" value="<?= e($date_filter) ?>">
                        <input type="text" name="search" class="sa-filter-input" placeholder="Search user, action, description..." value="<?= e($search_filter) ?>">
                        <button type="submit" class="sa-filter-btn">
                            <i class="fas fa-search"></i>
                        </button>
                        <?php if ($module_filter || $search_filter || $date_filter): ?>
                            <a href="<?= APP_URL ?>/super-admin/activity-logs.php" class="sa-filter-btn clear">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if (empty($logs)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-clipboard-list"></i></div>
                        <h4>No activity logs yet</h4>
                        <p>Activity will appear here as users interact with the platform.</p>
                    </div>
                <?php else: ?>
                    <div class="sa-table-wrap">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Module</th>
                                    <th>Description</th>
                                    <th>Entity</th>
                                    <th>Date & Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $i => $log): 
                                    $module = $log['module'] ?? 'system';
                                    $module_color = $module_colors[$module] ?? 'gray';
                                    $user_initial = !empty($log['user_name']) ? strtoupper(substr($log['user_name'], 0, 1)) : '?';
                                ?>
                                    <tr>
                                        <td style="color:var(--slate-400);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="sa-user-cell">
                                                <div class="sa-user-cell-avatar"><?= $user_initial ?></div>
                                                <div class="sa-user-cell-info">
                                                    <strong><?= e($log['user_name'] ?? 'System') ?></strong>
                                                    <?php if (!empty($log['pharmacy_name'])): ?>
                                                        <small><?= e($log['pharmacy_name']) ?></small>
                                                    <?php elseif (!empty($log['user_id'])): ?>
                                                        <small>User #<?= (int)$log['user_id'] ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="sa-action-badge"><?= e($log['action']) ?></span>
                                        </td>
                                        <td>
                                            <span class="sa-module-badge <?= $module_color ?>">
                                                <?= e(ucfirst($module)) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="sa-description-text">
                                                <?= e($log['description'] ?? '—') ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($log['entity_type'])): ?>
                                                <div class="sa-entity-info">
                                                    <strong><?= e(ucfirst($log['entity_type'])) ?></strong>
                                                    <?php if (!empty($log['entity_id'])): ?>
                                                        #<?= (int)$log['entity_id'] ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:var(--slate-400);font-size:0.8rem;">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="sa-date-cell">
                                                <span class="date"><?= date('d M Y', strtotime($log['created_at'])) ?></span>
                                                <span class="time"><?= date('H:i:s', strtotime($log['created_at'])) ?></span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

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
    </script>

</body>
</html>