<?php
// ================================================================
// FILE: super-admin/subscriptions.php
// Manage all pharmacy subscriptions
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Subscriptions';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Handle actions (Mark paid / Cancel) ───────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/subscriptions.php');
    }

    $action = post('action', '');
    $id     = (int) post('id', 0);

    if ($action === 'mark_paid' && $id > 0) {
        try {
            DB::run("
                UPDATE subscriptions
                SET status = 'paid', paid_at = NOW(), updated_at = NOW()
                WHERE id = ?
            ", [$id]);

            // Get subscription to update pharmacy
            $sub = DB::one("SELECT * FROM subscriptions WHERE id = ?", [$id]);
            if ($sub) {
                DB::run("
                    UPDATE pharmacies
                    SET status = 'active',
                        subscription_starts_at = ?,
                        subscription_ends_at = ?,
                        last_payment_at = NOW(),
                        total_paid = total_paid + ?,
                        updated_at = NOW()
                    WHERE id = ?
                ", [
                    $sub['period_start'],
                    $sub['period_end'],
                    $sub['amount'],
                    $sub['pharmacy_id'],
                ]);
            }

            $_SESSION['flash_success'] = 'Subscription marked as paid.';
        } catch (Exception $e) {
            error_log("Mark paid error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to update subscription.';
        }
    }

    if ($action === 'cancel' && $id > 0) {
        try {
            DB::run("UPDATE subscriptions SET status = 'cancelled', updated_at = NOW() WHERE id = ?", [$id]);
            $_SESSION['flash_success'] = 'Subscription cancelled.';
        } catch (Exception $e) {
            $_SESSION['flash_error'] = 'Failed to cancel subscription.';
        }
    }

    redirect(APP_URL . '/super-admin/subscriptions.php');
}

// ── Filters ────────────────────────────────────────────────
$status_filter = $_GET['status'] ?? '';
$search_filter = trim($_GET['search'] ?? '');

$where = [];
$params = [];

if (in_array($status_filter, ['pending', 'paid', 'failed', 'cancelled', 'refunded'])) {
    $where[] = "s.status = ?";
    $params[] = $status_filter;
}

if ($search_filter !== '') {
    $where[] = "(p.pharmacy_name LIKE ? OR p.pharmacy_code LIKE ? OR s.invoice_number LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// ── Fetch subscriptions ────────────────────────────────────
$subscriptions = DB::all("
    SELECT s.*,
           p.pharmacy_name,
           p.pharmacy_code,
           p.email AS pharmacy_email,
           p.status AS pharmacy_status,
           sp.plan_name,
           sp.plan_code,
           u.full_name AS verified_by_name
    FROM subscriptions s
    LEFT JOIN pharmacies p ON p.id = s.pharmacy_id
    LEFT JOIN subscription_plans sp ON sp.id = s.plan_id
    LEFT JOIN users u ON u.id = s.verified_by
    $where_sql
    ORDER BY s.created_at DESC
", $params);

// ── Stats ──────────────────────────────────────────────────
$total_subs    = count($subscriptions);
$paid_subs     = 0;
$pending_subs  = 0;
$total_revenue = 0;

foreach ($subscriptions as $s) {
    if ($s['status'] === 'paid') {
        $paid_subs++;
        $total_revenue += (float)$s['amount'];
    }
    if ($s['status'] === 'pending') $pending_subs++;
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

    <style>
        /* ============================================================
           SUBSCRIPTIONS PAGE — Page-specific CSS
           ============================================================ */

        /* Mini stats */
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
        .sa-mini-icon.blue  { background: rgba(0, 126, 255, 0.1); color: #007EFF; }
        .sa-mini-icon.green { background: #ECFDF5; color: #059669; }
        .sa-mini-icon.amber { background: #FFFBEB; color: #D97706; }
        .sa-mini-icon.purple { background: #F5F3FF; color: #7C3AED; }
        .sa-mini-value { font-size: 1.35rem; font-weight: 800; color: var(--slate-800); line-height: 1.1; }
        .sa-mini-label { font-size: 0.75rem; color: var(--slate-500); font-weight: 500; margin-top: 2px; }

        /* Card */
        .sa-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.5rem;
            overflow: hidden;
        }

        /* Table header with filters */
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
        .sa-filter-input { min-width: 220px; }
        .sa-filter-input::placeholder { color: rgba(255, 255, 255, 0.8); }
        .sa-filter-input:focus,
        .sa-filter-select:focus {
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
        .sa-filter-btn.clear {
            background: rgba(255, 255, 255, 0.1);
        }

        /* Table */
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

        /* Cells */
        .sa-invoice-code {
            font-family: 'Courier New', monospace;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--slate-800);
            background: var(--slate-100);
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            display: inline-block;
        }

        .sa-pharmacy-info strong { display: block; color: var(--slate-800); font-weight: 700; font-size: 0.88rem; }
        .sa-pharmacy-info small { color: var(--slate-500); font-size: 0.72rem; font-family: 'Courier New', monospace; font-weight: 600; }

        .sa-amount {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--slate-800);
        }
        .sa-amount small { font-size: 0.7rem; color: var(--slate-500); font-weight: 500; }

        .sa-period {
            font-size: 0.78rem;
            color: var(--slate-600);
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
        }
        .sa-period i { color: var(--slate-400); font-size: 0.7rem; margin-right: 0.25rem; }

        /* Status badges */
        .sa-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.7rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            border: 1px solid transparent;
        }
        .sa-status-dot { width: 6px; height: 6px; border-radius: 50%; }
        .sa-status-badge.green  { background: #ECFDF5; color: #047857; border-color: #A7F3D0; }
        .sa-status-badge.green .sa-status-dot { background: #10B981; box-shadow: 0 0 0 3px rgba(16,185,129,0.2); }
        .sa-status-badge.amber  { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
        .sa-status-badge.amber .sa-status-dot { background: #F59E0B; box-shadow: 0 0 0 3px rgba(245,158,11,0.2); }
        .sa-status-badge.red    { background: #FEF2F2; color: #B91C1C; border-color: #FECACA; }
        .sa-status-badge.red .sa-status-dot { background: #EF4444; box-shadow: 0 0 0 3px rgba(239,68,68,0.2); }
        .sa-status-badge.gray   { background: #F1F5F9; color: #475569; border-color: #E2E8F0; }
        .sa-status-badge.gray .sa-status-dot { background: #94A3B8; }

        /* Action buttons */
        .sa-actions { display: flex; gap: 0.35rem; align-items: center; justify-content: flex-end; }
        .sa-action-btn {
            position: relative;
            width: 36px; height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.82rem;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.22s ease;
        }
        .sa-action-btn::after {
            content: attr(title);
            position: absolute;
            bottom: 120%;
            left: 50%;
            transform: translateX(-50%) translateY(4px);
            background: #1E293B;
            color: #fff;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.3rem 0.55rem;
            border-radius: 6px;
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: all 0.2s ease;
            z-index: 10;
        }
        .sa-action-btn:hover::after { opacity: 1; transform: translateX(-50%) translateY(0); }

        .sa-action-btn.view   { background: #007EFF; color: #fff; }
        .sa-action-btn.view:hover   { background: #0066CC; transform: translateY(-2px); box-shadow: 0 6px 15px -3px rgba(0,126,255,0.5); }

        .sa-action-btn.pay    { background: #10B981; color: #fff; }
        .sa-action-btn.pay:hover    { background: #059669; transform: translateY(-2px); box-shadow: 0 6px 15px -3px rgba(16,185,129,0.5); }

        .sa-action-btn.cancel { background: #F59E0B; color: #fff; }
        .sa-action-btn.cancel:hover { background: #D97706; transform: translateY(-2px); box-shadow: 0 6px 15px -3px rgba(245,158,11,0.5); }

        .sa-action-btn.delete { background: #EF4444; color: #fff; }
        .sa-action-btn.delete:hover { background: #DC2626; transform: translateY(-2px); box-shadow: 0 6px 15px -3px rgba(239,68,68,0.5); }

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

        /* Alerts */
        .sa-alert { padding: 0.9rem 1.1rem; border-radius: 14px; margin-bottom: 1.25rem; font-size: 0.9rem; font-weight: 500; display: flex; align-items: center; gap: 0.7rem; }
        .sa-alert.success { background: #ECFDF5; color: #047857; border-left: 4px solid #10B981; }
        .sa-alert.error { background: #FEF2F2; color: #DC2626; border-left: 4px solid #EF4444; }

        /* Responsive */
        @media (max-width: 991.98px) {
            .sa-stats-mini { grid-template-columns: repeat(2, 1fr); }
            .sa-table-filters { width: 100%; }
            .sa-filter-select, .sa-filter-input { flex: 1; }
        }
        @media (max-width: 575.98px) {
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-action-btn { width: 34px; height: 34px; font-size: 0.78rem; }
            .sa-action-btn::after { display: none; }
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
                    <h1><i class="fas fa-rotate"></i> Subscriptions</h1>
                    <p>Manage pharmacy subscriptions and payments.</p>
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

            <!-- Stats -->
            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-file-invoice"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_subs) ?></div>
                        <div class="sa-mini-label">Total</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-circle-check"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($paid_subs) ?></div>
                        <div class="sa-mini-label">Paid</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-clock"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($pending_subs) ?></div>
                        <div class="sa-mini-label">Pending</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon purple"><i class="fas fa-money-bill-trend-up"></i></div>
                    <div>
                        <div class="sa-mini-value">TSh <?= number_format($total_revenue) ?></div>
                        <div class="sa-mini-label">Total Revenue</div>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="sa-card">
                <div class="sa-table-header">
                    <div class="sa-table-title">
                        <div class="sa-table-title-icon"><i class="fas fa-rotate"></i></div>
                        <div>
                            <h3>All Subscriptions</h3>
                            <p><?= number_format($total_subs) ?> subscriptions found</p>
                        </div>
                    </div>
                    <form method="get" class="sa-table-filters">
                        <select name="status" class="sa-filter-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="pending"   <?= $status_filter === 'pending'   ? 'selected' : '' ?>>Pending</option>
                            <option value="paid"      <?= $status_filter === 'paid'      ? 'selected' : '' ?>>Paid</option>
                            <option value="failed"    <?= $status_filter === 'failed'    ? 'selected' : '' ?>>Failed</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            <option value="refunded"  <?= $status_filter === 'refunded'  ? 'selected' : '' ?>>Refunded</option>
                        </select>
                        <input type="text" name="search" class="sa-filter-input" placeholder="Search invoice or pharmacy..." value="<?= e($search_filter) ?>">
                        <button type="submit" class="sa-filter-btn">
                            <i class="fas fa-search"></i>
                        </button>
                        <?php if ($status_filter || $search_filter): ?>
                            <a href="<?= APP_URL ?>/super-admin/subscriptions.php" class="sa-filter-btn clear">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if (empty($subscriptions)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-rotate"></i></div>
                        <h4>No subscriptions yet</h4>
                        <p>Subscriptions will appear here when pharmacies pay for plans.</p>
                    </div>
                <?php else: ?>
                    <div class="sa-table-wrap">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Invoice</th>
                                    <th>Pharmacy</th>
                                    <th>Plan</th>
                                    <th>Amount</th>
                                    <th>Period</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th style="width:140px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subscriptions as $i => $s): 
                                    $status = $s['status'] ?? 'pending';
                                    $status_class = [
                                        'paid'      => 'green',
                                        'pending'   => 'amber',
                                        'failed'    => 'red',
                                        'cancelled' => 'gray',
                                        'refunded'  => 'gray',
                                    ][$status] ?? 'gray';
                                ?>
                                    <tr>
                                        <td style="color:var(--slate-400);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <span class="sa-invoice-code"><?= e($s['invoice_number']) ?></span>
                                        </td>
                                        <td>
                                            <div class="sa-pharmacy-info">
                                                <strong><?= e($s['pharmacy_name'] ?? 'Unknown') ?></strong>
                                                <small><?= e($s['pharmacy_code'] ?? '—') ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span style="font-size:0.85rem;font-weight:600;color:var(--slate-700);"><?= e($s['plan_name'] ?? '—') ?></span>
                                            <?php if ($s['billing_cycle']): ?>
                                                <div style="font-size:0.7rem;color:var(--slate-500);">/ <?= ucfirst($s['billing_cycle']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="sa-amount">
                                                TSh <?= number_format($s['amount']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="sa-period">
                                                <span><i class="fas fa-calendar-check"></i><?= date('d M Y', strtotime($s['period_start'])) ?></span>
                                                <span><i class="fas fa-calendar-xmark"></i><?= date('d M Y', strtotime($s['period_end'])) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="sa-status-badge <?= $status_class ?>">
                                                <span class="sa-status-dot"></span>
                                                <?= e(ucfirst($status)) ?>
                                            </span>
                                        </td>
                                        <td style="font-size:0.82rem;color:var(--slate-600);"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                                        <td>
                                            <div class="sa-actions">
                                                <?php if ($status === 'pending'): ?>
                                                    <button type="button"
                                                            class="sa-action-btn pay"
                                                            title="Mark as Paid"
                                                            onclick="markPaid(<?= (int)$s['id'] ?>)">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>

                                                <?php if (in_array($status, ['pending', 'paid'])): ?>
                                                    <button type="button"
                                                            class="sa-action-btn cancel"
                                                            title="Cancel"
                                                            onclick="cancelSub(<?= (int)$s['id'] ?>)">
                                                        <i class="fas fa-ban"></i>
                                                    </button>
                                                <?php endif; ?>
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

    <!-- Hidden forms -->
    <form id="markPaidForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_paid">
        <input type="hidden" name="id" id="markPaidId">
    </form>

    <form id="cancelSubForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <input type="hidden" name="id" id="cancelSubId">
    </form>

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

        // Mark as paid
        function markPaid(id) {
            if (confirm('Mark this subscription as PAID?\n\nThis will activate the pharmacy subscription.')) {
                document.getElementById('markPaidId').value = id;
                document.getElementById('markPaidForm').submit();
            }
        }

        // Cancel subscription
        function cancelSub(id) {
            if (confirm('Cancel this subscription?\n\nThis action cannot be undone.')) {
                document.getElementById('cancelSubId').value = id;
                document.getElementById('cancelSubForm').submit();
            }
        }
    </script>

</body>
</html>