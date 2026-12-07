<?php
// ================================================================
// FILE: super-admin/tickets.php
// Manage support tickets — uses support_tickets table
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Support Tickets';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Handle actions ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/tickets.php');
    }

    $action = post('action', '');
    $id     = (int) post('id', 0);

    if ($action === 'update_status' && $id > 0) {
        $new_status = post('status', '');
        if (in_array($new_status, ['open', 'in_progress', 'resolved', 'closed'])) {
            try {
                $resolved_at = in_array($new_status, ['resolved', 'closed']) ? date('Y-m-d H:i:s') : null;
                DB::run("
                    UPDATE support_tickets
                    SET status = ?, resolved_at = ?, updated_at = NOW()
                    WHERE id = ?
                ", [$new_status, $resolved_at, $id]);
                $_SESSION['flash_success'] = 'Ticket status updated.';
            } catch (Exception $e) {
                error_log("Update ticket error: " . $e->getMessage());
                $_SESSION['flash_error'] = 'Failed to update ticket.';
            }
        }
        redirect(APP_URL . '/super-admin/tickets.php');
    }

    if ($action === 'delete' && $id > 0) {
        try {
            DB::run("DELETE FROM support_tickets WHERE id = ?", [$id]);
            $_SESSION['flash_success'] = 'Ticket deleted.';
        } catch (Exception $e) {
            error_log("Delete ticket error: " . $e->getMessage());
            $_SESSION['flash_error'] = 'Failed to delete ticket.';
        }
        redirect(APP_URL . '/super-admin/tickets.php');
    }
}

// ── Filters ────────────────────────────────────────────────
$status_filter   = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$search_filter   = trim($_GET['search'] ?? '');

$where = [];
$params = [];

if (in_array($status_filter, ['open', 'in_progress', 'resolved', 'closed'])) {
    $where[] = "t.status = ?";
    $params[] = $status_filter;
}

if (in_array($priority_filter, ['low', 'normal', 'high', 'urgent'])) {
    $where[] = "t.priority = ?";
    $params[] = $priority_filter;
}

if ($search_filter !== '') {
    $where[] = "(t.ticket_number LIKE ? OR t.subject LIKE ? OR p.pharmacy_name LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// ── Fetch tickets ──────────────────────────────────────────
$tickets = DB::all("
    SELECT t.*,
           p.pharmacy_name,
           p.pharmacy_code,
           u.full_name AS creator_name,
           u.email AS creator_email
    FROM support_tickets t
    LEFT JOIN pharmacies p ON p.id = t.pharmacy_id
    LEFT JOIN users u ON u.id = t.created_by
    $where_sql
    ORDER BY 
        CASE t.priority 
            WHEN 'urgent' THEN 1
            WHEN 'high' THEN 2
            WHEN 'normal' THEN 3
            WHEN 'low' THEN 4
        END,
        t.created_at DESC
", $params);

// ── Stats ──────────────────────────────────────────────────
$total_tickets    = count($tickets);
$open_count       = 0;
$in_progress      = 0;
$resolved_count   = 0;
$urgent_count     = 0;

foreach ($tickets as $t) {
    if ($t['status'] === 'open') $open_count++;
    if ($t['status'] === 'in_progress') $in_progress++;
    if ($t['status'] === 'resolved') $resolved_count++;
    if ($t['priority'] === 'urgent') $urgent_count++;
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
           TICKETS PAGE — Page-specific CSS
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
        .sa-mini-icon.red    { background: #FEF2F2; color: #DC2626; }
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
        .sa-filter-select { min-width: 130px; }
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

        .sa-ticket-code {
            font-family: 'Courier New', monospace;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--slate-800);
            background: var(--slate-100);
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            display: inline-block;
            margin-bottom: 0.3rem;
        }

        .sa-ticket-subject {
            font-weight: 700;
            color: var(--slate-800);
            font-size: 0.88rem;
            display: block;
            margin-bottom: 0.2rem;
        }
        .sa-ticket-message {
            font-size: 0.78rem;
            color: var(--slate-500);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.4;
        }

        .sa-pharmacy-info strong { display: block; color: var(--slate-800); font-weight: 700; font-size: 0.85rem; }
        .sa-pharmacy-info small { color: var(--slate-500); font-size: 0.72rem; font-family: 'Courier New', monospace; font-weight: 600; }

        /* Priority badges */
        .sa-priority-badge {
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
        .sa-priority-badge.urgent { background: #FEF2F2; color: #B91C1C; }
        .sa-priority-badge.high   { background: #FFFBEB; color: #B45309; }
        .sa-priority-badge.normal { background: var(--blue-50); color: var(--blue-700); }
        .sa-priority-badge.low    { background: var(--slate-100); color: var(--slate-600); }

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
        .sa-status-badge.open        { background: var(--blue-50); color: var(--blue-700); border-color: var(--blue-200); }
        .sa-status-badge.open .sa-status-dot { background: #007EFF; box-shadow: 0 0 0 3px rgba(0,126,255,0.2); }
        .sa-status-badge.in_progress { background: #FFFBEB; color: #B45309; border-color: #FDE68A; }
        .sa-status-badge.in_progress .sa-status-dot { background: #F59E0B; box-shadow: 0 0 0 3px rgba(245,158,11,0.2); }
        .sa-status-badge.resolved    { background: #ECFDF5; color: #047857; border-color: #A7F3D0; }
        .sa-status-badge.resolved .sa-status-dot { background: #10B981; box-shadow: 0 0 0 3px rgba(16,185,129,0.2); }
        .sa-status-badge.closed      { background: #F1F5F9; color: #475569; border-color: #E2E8F0; }
        .sa-status-badge.closed .sa-status-dot { background: #94A3B8; }

        /* Actions */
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

        .sa-action-btn.view    { background: #007EFF; color: #fff; }
        .sa-action-btn.view:hover { background: #0066CC; transform: translateY(-2px); box-shadow: 0 6px 15px -3px rgba(0,126,255,0.5); }

        .sa-action-btn.progress { background: #F59E0B; color: #fff; }
        .sa-action-btn.progress:hover { background: #D97706; transform: translateY(-2px); box-shadow: 0 6px 15px -3px rgba(245,158,11,0.5); }

        .sa-action-btn.resolve { background: #10B981; color: #fff; }
        .sa-action-btn.resolve:hover { background: #059669; transform: translateY(-2px); box-shadow: 0 6px 15px -3px rgba(16,185,129,0.5); }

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

        /* Modal */
        .sa-modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .sa-modal-backdrop.active { display: flex; }

        .sa-modal {
            background: #fff;
            border-radius: 18px;
            width: 100%;
            max-width: 640px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            animation: modalIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.95) translateY(20px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }

        .sa-modal-header {
            padding: 1.25rem 1.4rem;
            background: #007EFF;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .sa-modal-header h3 {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .sa-modal-close {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            width: 32px; height: 32px;
            border-radius: 8px;
            color: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sa-modal-close:hover { background: rgba(255, 255, 255, 0.3); }

        .sa-modal-body { padding: 1.5rem 1.4rem; }

        .ticket-detail-row {
            display: grid;
            grid-template-columns: 140px 1fr;
            gap: 1rem;
            padding: 0.7rem 0;
            border-bottom: 1px solid var(--slate-100);
            font-size: 0.88rem;
        }
        .ticket-detail-row:last-child { border-bottom: none; }
        .ticket-detail-label {
            font-weight: 600;
            color: var(--slate-500);
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .ticket-detail-value {
            color: var(--slate-800);
            font-weight: 500;
        }

        .ticket-message-box {
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: 10px;
            padding: 1rem;
            margin-top: 0.5rem;
            font-size: 0.88rem;
            line-height: 1.6;
            color: var(--slate-700);
            white-space: pre-wrap;
        }

        @media (max-width: 991.98px) {
            .sa-stats-mini { grid-template-columns: repeat(2, 1fr); }
            .sa-table-filters { width: 100%; }
            .sa-filter-select, .sa-filter-input { flex: 1; }
        }
        @media (max-width: 575.98px) {
            .sa-stats-mini { grid-template-columns: 1fr; }
            .sa-action-btn { width: 34px; height: 34px; font-size: 0.78rem; }
            .sa-action-btn::after { display: none; }
            .ticket-detail-row { grid-template-columns: 1fr; gap: 0.3rem; }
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
                    <h1><i class="fas fa-life-ring"></i> Support Tickets</h1>
                    <p>Manage and respond to pharmacy support requests.</p>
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
                    <div class="sa-mini-icon blue"><i class="fas fa-ticket-alt"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_tickets) ?></div>
                        <div class="sa-mini-label">Total Tickets</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-envelope-open"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($open_count) ?></div>
                        <div class="sa-mini-label">Open</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon green"><i class="fas fa-circle-check"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($resolved_count) ?></div>
                        <div class="sa-mini-label">Resolved</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-exclamation-triangle"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($urgent_count) ?></div>
                        <div class="sa-mini-label">Urgent</div>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="sa-card">
                <div class="sa-table-header">
                    <div class="sa-table-title">
                        <div class="sa-table-title-icon"><i class="fas fa-life-ring"></i></div>
                        <div>
                            <h3>All Tickets</h3>
                            <p><?= number_format($total_tickets) ?> tickets found</p>
                        </div>
                    </div>
                    <form method="get" class="sa-table-filters">
                        <select name="status" class="sa-filter-select" onchange="this.form.submit()">
                            <option value="">All Status</option>
                            <option value="open"        <?= $status_filter === 'open'        ? 'selected' : '' ?>>Open</option>
                            <option value="in_progress" <?= $status_filter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="resolved"    <?= $status_filter === 'resolved'    ? 'selected' : '' ?>>Resolved</option>
                            <option value="closed"      <?= $status_filter === 'closed'      ? 'selected' : '' ?>>Closed</option>
                        </select>
                        <select name="priority" class="sa-filter-select" onchange="this.form.submit()">
                            <option value="">All Priority</option>
                            <option value="urgent" <?= $priority_filter === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                            <option value="high"   <?= $priority_filter === 'high'   ? 'selected' : '' ?>>High</option>
                            <option value="normal" <?= $priority_filter === 'normal' ? 'selected' : '' ?>>Normal</option>
                            <option value="low"    <?= $priority_filter === 'low'    ? 'selected' : '' ?>>Low</option>
                        </select>
                        <input type="text" name="search" class="sa-filter-input" placeholder="Search ticket or pharmacy..." value="<?= e($search_filter) ?>">
                        <button type="submit" class="sa-filter-btn">
                            <i class="fas fa-search"></i>
                        </button>
                        <?php if ($status_filter || $priority_filter || $search_filter): ?>
                            <a href="<?= APP_URL ?>/super-admin/tickets.php" class="sa-filter-btn clear">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if (empty($tickets)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-life-ring"></i></div>
                        <h4>No tickets yet</h4>
                        <p>Support tickets from pharmacies will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="sa-table-wrap">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Ticket</th>
                                    <th>Pharmacy</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th style="width:150px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tickets as $i => $t): 
                                    $status = $t['status'] ?? 'open';
                                    $priority = $t['priority'] ?? 'normal';
                                ?>
                                    <tr>
                                        <td style="color:var(--slate-400);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td style="max-width:320px;">
                                            <span class="sa-ticket-code"><?= e($t['ticket_number']) ?></span>
                                            <span class="sa-ticket-subject"><?= e($t['subject']) ?></span>
                                            <span class="sa-ticket-message"><?= e($t['message']) ?></span>
                                        </td>
                                        <td>
                                            <div class="sa-pharmacy-info">
                                                <strong><?= e($t['pharmacy_name'] ?? 'Unknown') ?></strong>
                                                <small><?= e($t['pharmacy_code'] ?? '—') ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="sa-priority-badge <?= $priority ?>">
                                                <?php if ($priority === 'urgent'): ?>
                                                    <i class="fas fa-exclamation-circle"></i>
                                                <?php elseif ($priority === 'high'): ?>
                                                    <i class="fas fa-arrow-up"></i>
                                                <?php endif; ?>
                                                <?= e(ucfirst($priority)) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="sa-status-badge <?= $status ?>">
                                                <span class="sa-status-dot"></span>
                                                <?= e(ucfirst(str_replace('_', ' ', $status))) ?>
                                            </span>
                                        </td>
                                        <td style="font-size:0.82rem;color:var(--slate-600);">
                                            <?= date('d M Y', strtotime($t['created_at'])) ?>
                                        </td>
                                        <td>
                                            <div class="sa-actions">
                                                <button type="button"
                                                        class="sa-action-btn view"
                                                        title="View Details"
                                                        onclick="viewTicket(<?= htmlspecialchars(json_encode($t), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>

                                                <?php if ($status === 'open'): ?>
                                                    <button type="button"
                                                            class="sa-action-btn progress"
                                                            title="Mark In Progress"
                                                            onclick="updateStatus(<?= (int)$t['id'] ?>, 'in_progress')">
                                                        <i class="fas fa-spinner"></i>
                                                    </button>
                                                <?php endif; ?>

                                                <?php if (in_array($status, ['open', 'in_progress'])): ?>
                                                    <button type="button"
                                                            class="sa-action-btn resolve"
                                                            title="Mark Resolved"
                                                            onclick="updateStatus(<?= (int)$t['id'] ?>, 'resolved')">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                <?php endif; ?>

                                                <button type="button"
                                                        class="sa-action-btn delete"
                                                        title="Delete"
                                                        onclick="deleteTicket(<?= (int)$t['id'] ?>, '<?= e(addslashes($t['ticket_number'])) ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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

    <!-- ============================================================
         MODAL — View Ticket
         ============================================================ -->
    <div class="sa-modal-backdrop" id="ticketModal">
        <div class="sa-modal">
            <div class="sa-modal-header">
                <h3><i class="fas fa-ticket-alt"></i> <span id="ticketModalTitle">Ticket Details</span></h3>
                <button type="button" class="sa-modal-close" onclick="closeTicketModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="sa-modal-body" id="ticketModalBody">
                <!-- Filled by JS -->
            </div>
        </div>
    </div>

    <!-- Hidden forms -->
    <form id="statusForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="id" id="statusTicketId">
        <input type="hidden" name="status" id="statusValue">
    </form>

    <form id="deleteTicketForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteTicketId">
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

        // ---- View ticket ----
        function viewTicket(t) {
            const statusLabels = {
                'open': 'Open',
                'in_progress': 'In Progress',
                'resolved': 'Resolved',
                'closed': 'Closed'
            };

            document.getElementById('ticketModalTitle').textContent = t.ticket_number;

            const body = document.getElementById('ticketModalBody');
            body.innerHTML = `
                <div class="ticket-detail-row">
                    <div class="ticket-detail-label">Subject</div>
                    <div class="ticket-detail-value"><strong>${escapeHtml(t.subject)}</strong></div>
                </div>
                <div class="ticket-detail-row">
                    <div class="ticket-detail-label">Pharmacy</div>
                    <div class="ticket-detail-value">${escapeHtml(t.pharmacy_name || 'Unknown')} (${escapeHtml(t.pharmacy_code || '—')})</div>
                </div>
                <div class="ticket-detail-row">
                    <div class="ticket-detail-label">Created By</div>
                    <div class="ticket-detail-value">${escapeHtml(t.creator_name || '—')}</div>
                </div>
                <div class="ticket-detail-row">
                    <div class="ticket-detail-label">Priority</div>
                    <div class="ticket-detail-value">
                        <span class="sa-priority-badge ${t.priority}">${escapeHtml((t.priority || '').toUpperCase())}</span>
                    </div>
                </div>
                <div class="ticket-detail-row">
                    <div class="ticket-detail-label">Status</div>
                    <div class="ticket-detail-value">
                        <span class="sa-status-badge ${t.status}">
                            <span class="sa-status-dot"></span>
                            ${statusLabels[t.status] || t.status}
                        </span>
                    </div>
                </div>
                <div class="ticket-detail-row">
                    <div class="ticket-detail-label">Created</div>
                    <div class="ticket-detail-value">${formatDate(t.created_at)}</div>
                </div>
                <div style="margin-top:1rem;">
                    <div class="ticket-detail-label" style="margin-bottom:0.5rem;">Message</div>
                    <div class="ticket-message-box">${escapeHtml(t.message)}</div>
                </div>
            `;

            document.getElementById('ticketModal').classList.add('active');
        }

        function closeTicketModal() {
            document.getElementById('ticketModal').classList.remove('active');
        }

        document.getElementById('ticketModal').addEventListener('click', function(e) {
            if (e.target === this) closeTicketModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeTicketModal();
        });

        // ---- Update status ----
        function updateStatus(id, status) {
            const labels = {
                'in_progress': 'mark this ticket as IN PROGRESS',
                'resolved': 'mark this ticket as RESOLVED'
            };
            if (confirm('Are you sure you want to ' + (labels[status] || status) + '?')) {
                document.getElementById('statusTicketId').value = id;
                document.getElementById('statusValue').value = status;
                document.getElementById('statusForm').submit();
            }
        }

        // ---- Delete ticket ----
        function deleteTicket(id, number) {
            if (confirm('Delete ticket ' + number + '?\n\nThis action cannot be undone.')) {
                document.getElementById('deleteTicketId').value = id;
                document.getElementById('deleteTicketForm').submit();
            }
        }

        // ---- Helpers ----
        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatDate(dateStr) {
            if (!dateStr) return '—';
            const d = new Date(dateStr.replace(' ', 'T'));
            if (isNaN(d)) return dateStr;
            return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
                + ', ' + d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
        }
    </script>

</body>
</html>