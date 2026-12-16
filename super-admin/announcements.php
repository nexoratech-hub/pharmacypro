<?php
// ================================================================
// FILE: super-admin/announcements.php
// Manage platform announcements
// ✅ CSS yake mwenyewe (self-contained, haitegemei super-admin.css)
// ✅ Content haigongi sidebar, haiko nyuma yake
// ✅ Shared sidebar/header/footer
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Announcements';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

$errors = [];

// ── Handle actions ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/announcements.php');
    }

    $action = post('action', '');

    // ---- DELETE ----
    if ($action === 'delete') {
        $id = (int) post('id', 0);
        if ($id > 0) {
            try {
                DB::run("DELETE FROM announcements WHERE id = ?", [$id]);
                $_SESSION['flash_success'] = 'Announcement deleted successfully.';
            } catch (Exception $e) {
                error_log("Delete announcement error: " . $e->getMessage());
                $_SESSION['flash_error'] = 'Failed to delete announcement.';
            }
        }
        redirect(APP_URL . '/super-admin/announcements.php');
    }

    // ---- ADD / EDIT ----
    $id                  = (int) post('id', 0);
    $title               = trim(post('title', ''));
    $message             = trim(post('message', ''));
    $target              = post('target', 'all');
    $specific_pharmacy   = (int) post('specific_pharmacy_id', 0);
    $priority            = post('priority', 'normal');

    // Validation
    if ($title === '')    $errors[] = 'Title is required.';
    if ($message === '')  $errors[] = 'Message is required.';
    if (!in_array($target, ['all', 'trial', 'active', 'suspended', 'specific'])) $errors[] = 'Invalid target.';
    if (!in_array($priority, ['low', 'normal', 'high'])) $errors[] = 'Invalid priority.';
    if ($target === 'specific' && $specific_pharmacy <= 0) $errors[] = 'Please select a specific pharmacy.';

    if (empty($errors)) {
        try {
            if ($id > 0) {
                // UPDATE
                DB::run("
                    UPDATE announcements
                    SET title = ?, message = ?, target = ?, specific_pharmacy_id = ?, priority = ?
                    WHERE id = ?
                ", [
                    $title, $message, $target,
                    $target === 'specific' ? $specific_pharmacy : null,
                    $priority, $id,
                ]);
                $_SESSION['flash_success'] = "Announcement '{$title}' updated.";
            } else {
                // INSERT
                DB::run("
                    INSERT INTO announcements
                    (title, message, target, specific_pharmacy_id, priority, created_by, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, NOW())
                ", [
                    $title, $message, $target,
                    $target === 'specific' ? $specific_pharmacy : null,
                    $priority, (int)$current_user['id'],
                ]);
                $_SESSION['flash_success'] = "Announcement '{$title}' created.";
            }
            redirect(APP_URL . '/super-admin/announcements.php');
        } catch (Exception $e) {
            error_log("Save announcement error: " . $e->getMessage());
            $errors[] = 'Failed to save announcement: ' . $e->getMessage();
        }
    }
}

// ── Fetch data ─────────────────────────────────────────────
$announcements = DB::all("
    SELECT a.*,
           u.full_name AS creator_name,
           p.pharmacy_name AS specific_pharmacy_name
    FROM announcements a
    LEFT JOIN users u ON u.id = a.created_by
    LEFT JOIN pharmacies p ON p.id = a.specific_pharmacy_id
    ORDER BY a.created_at DESC
");

$pharmacies = DB::all("SELECT id, pharmacy_name FROM pharmacies ORDER BY pharmacy_name ASC");

// Stats
$total_announcements = count($announcements);
$high_priority = 0;
$specific_count = 0;
foreach ($announcements as $a) {
    if ($a['priority'] === 'high') $high_priority++;
    if ($a['target'] === 'specific') $specific_count++;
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
           SELF-CONTAINED CSS — Super Admin Announcements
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
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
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

        /* ---- MINI STATS ---- */
        .sa-stats-mini {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            min-width: 0;
        }
        .sa-mini-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        }
        .sa-mini-icon {
            width: 44px; height: 44px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }
        .sa-mini-icon.blue   { background: rgba(0, 126, 255, 0.1); color: #007EFF; }
        .sa-mini-icon.red    { background: #FEF2F2; color: #DC2626; }
        .sa-mini-icon.purple { background: #F5F3FF; color: #7C3AED; }
        .sa-mini-value { font-size: 1.35rem; font-weight: 800; color: var(--slate-800); line-height: 1.1; letter-spacing: -0.02em; }
        .sa-mini-label { font-size: 0.75rem; color: var(--slate-500); font-weight: 500; margin-top: 2px; }

        /* ---- ANNOUNCEMENT CARDS ---- */
        .announcements-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .announcement-card {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            transition: all 0.25s ease;
            border-left: 4px solid var(--slate-300);
            width: 100%;
        }

        .announcement-card:hover {
            box-shadow: 0 8px 24px -4px rgba(15, 23, 42, 0.12);
            border-color: var(--blue-200);
        }

        .announcement-card.priority-high   { border-left-color: #EF4444; }
        .announcement-card.priority-normal { border-left-color: #007EFF; }
        .announcement-card.priority-low    { border-left-color: #94A3B8; }

        .announcement-header {
            padding: 1.15rem 1.25rem;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
        }

        .announcement-title-wrap {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            flex: 1;
            min-width: 0;
        }

        .announcement-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            background: rgba(0, 126, 255, 0.1);
            color: #007EFF;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .announcement-card.priority-high .announcement-icon {
            background: #FEF2F2;
            color: #DC2626;
        }
        .announcement-card.priority-low .announcement-icon {
            background: var(--slate-100);
            color: var(--slate-500);
        }

        .announcement-title {
            font-size: 1.02rem;
            font-weight: 700;
            color: var(--slate-800);
            margin: 0 0 0.35rem;
            line-height: 1.3;
            word-break: break-word;
        }

        .announcement-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
        }

        .announcement-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }
        .announcement-tag.priority-high   { background: #FEF2F2; color: #B91C1C; }
        .announcement-tag.priority-normal { background: var(--blue-50); color: var(--blue-700); }
        .announcement-tag.priority-low    { background: var(--slate-100); color: var(--slate-600); }
        .announcement-tag.target          { background: var(--slate-100); color: var(--slate-600); }
        .announcement-tag.specific        { background: #F5F3FF; color: #6D28D9; }

        .announcement-time {
            font-size: 0.72rem;
            color: var(--slate-400);
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            white-space: nowrap;
        }

        .announcement-actions {
            display: flex;
            gap: 0.35rem;
            flex-shrink: 0;
        }

        .announcement-body {
            padding: 0 1.25rem 1.15rem;
            color: var(--slate-600);
            font-size: 0.88rem;
            line-height: 1.6;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .announcement-footer {
            padding: 0.75rem 1.25rem;
            background: var(--slate-50);
            border-top: 1px solid var(--slate-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.75rem;
            color: var(--slate-500);
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .announcement-footer strong { color: var(--slate-700); font-weight: 600; }

        /* ---- ACTION BUTTONS ---- */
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

        .sa-action-btn.edit { background: #F59E0B; color: #fff; }
        .sa-action-btn.edit:hover { background: #D97706; transform: translateY(-2px); box-shadow: 0 6px 15px -3px rgba(245,158,11,0.5); }

        .sa-action-btn.delete { background: #EF4444; color: #fff; }
        .sa-action-btn.delete:hover { background: #DC2626; transform: translateY(-2px); box-shadow: 0 6px 15px -3px rgba(239,68,68,0.5); }

        /* ---- EMPTY STATE ---- */
        .sa-empty {
            text-align: center;
            padding: 4rem 2rem;
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
        }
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
        .sa-empty p { color: var(--slate-500); font-size: 0.9rem; margin-bottom: 1.5rem; }

        /* ---- MODAL ---- */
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
            max-width: 600px;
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
            transition: all 0.2s ease;
        }
        .sa-modal-close:hover { background: rgba(255, 255, 255, 0.3); }

        .sa-modal-body { padding: 1.5rem 1.4rem; }
        .sa-modal-footer {
            padding: 1rem 1.4rem;
            border-top: 1px solid var(--slate-200);
            background: var(--slate-50);
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }

        /* ---- FORM ---- */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        .form-field { display: flex; flex-direction: column; gap: 0.35rem; }
        .form-field.full { grid-column: 1 / -1; }
        .form-field label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--slate-700);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .form-field label i { color: var(--primary); font-size: 0.7rem; }
        .form-field label .required { color: var(--red-500); }
        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid var(--slate-200);
            background: var(--slate-50);
            color: var(--slate-800);
            font-size: 0.85rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
        }
        .form-input, .form-select { height: 42px; }
        .form-textarea { min-height: 100px; padding: 10px 12px; resize: vertical; }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 126, 255, 0.12);
        }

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
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .sa-page-header h1 { font-size: 1.35rem; }
            .sa-stats-mini { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 575.98px) {
            .announcement-header { flex-direction: column; }
            .announcement-actions { align-self: flex-end; }
            .sa-modal-footer { flex-direction: column-reverse; }
            .sa-modal-footer .sa-btn { width: 100%; justify-content: center; }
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
                    <h1><i class="fas fa-bullhorn"></i> Announcements</h1>
                    <p>Send messages to pharmacies across the platform.</p>
                </div>
                <button type="button" class="sa-btn sa-btn-primary" onclick="openAnnouncementModal()">
                    <i class="fas fa-plus"></i> New Announcement
                </button>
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

            <?php if (!empty($errors)): ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <div>
                        <ul style="margin:0;padding-left:1.2rem;">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-bullhorn"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($total_announcements) ?></div>
                        <div class="sa-mini-label">Total</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-exclamation-triangle"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($high_priority) ?></div>
                        <div class="sa-mini-label">High Priority</div>
                    </div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon purple"><i class="fas fa-bullseye"></i></div>
                    <div>
                        <div class="sa-mini-value"><?= number_format($specific_count) ?></div>
                        <div class="sa-mini-label">Specific Pharmacy</div>
                    </div>
                </div>
            </div>

            <!-- Announcements List -->
            <?php if (empty($announcements)): ?>
                <div class="sa-empty">
                    <div class="sa-empty-icon"><i class="fas fa-bullhorn"></i></div>
                    <h4>No announcements yet</h4>
                    <p>Create your first announcement to notify pharmacies.</p>
                    <button type="button" class="sa-btn sa-btn-primary" onclick="openAnnouncementModal()">
                        <i class="fas fa-plus"></i> Create First Announcement
                    </button>
                </div>
            <?php else: ?>
                <div class="announcements-list">
                    <?php foreach ($announcements as $a):
                        $priority = $a['priority'] ?? 'normal';
                        $target = $a['target'] ?? 'all';
                    ?>
                        <div class="announcement-card priority-<?= $priority ?>">
                            <div class="announcement-header">
                                <div class="announcement-title-wrap">
                                    <div class="announcement-icon">
                                        <?php if ($priority === 'high'): ?>
                                            <i class="fas fa-exclamation-triangle"></i>
                                        <?php elseif ($priority === 'low'): ?>
                                            <i class="fas fa-info-circle"></i>
                                        <?php else: ?>
                                            <i class="fas fa-bullhorn"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div style="min-width:0;">
                                        <h3 class="announcement-title"><?= e($a['title']) ?></h3>
                                        <div class="announcement-meta">
                                            <span class="announcement-tag priority-<?= $priority ?>">
                                                <?= e(ucfirst($priority)) ?>
                                            </span>
                                            <?php if ($target === 'specific'): ?>
                                                <span class="announcement-tag specific">
                                                    <i class="fas fa-bullseye"></i>
                                                    <?= e($a['specific_pharmacy_name'] ?? 'Specific') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="announcement-tag target">
                                                    <i class="fas fa-users"></i>
                                                    <?= e(ucfirst($target)) ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="announcement-time">
                                                <i class="far fa-clock"></i>
                                                <?= date('d M Y, H:i', strtotime($a['created_at'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="announcement-actions">
                                    <button type="button"
                                            class="sa-action-btn edit"
                                            title="Edit"
                                            onclick="openAnnouncementModal(<?= htmlspecialchars(json_encode($a), ENT_QUOTES, 'UTF-8') ?>)">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button"
                                            class="sa-action-btn delete"
                                            title="Delete"
                                            onclick="deleteAnnouncement(<?= (int)$a['id'] ?>, '<?= e(addslashes($a['title'])) ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="announcement-body">
                                <?= nl2br(e($a['message'])) ?>
                            </div>

                            <div class="announcement-footer">
                                <span>
                                    <i class="fas fa-user"></i>
                                    Posted by <strong><?= e($a['creator_name'] ?? 'Super Admin') ?></strong>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- SHARED FOOTER -->
            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

    <!-- ============================================================
         MODAL — Add/Edit Announcement
         ============================================================ -->
    <div class="sa-modal-backdrop" id="announcementModal">
        <div class="sa-modal">
            <form method="post" id="announcementForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="announcementAction" value="add">
                <input type="hidden" name="id" id="announcementId" value="0">

                <div class="sa-modal-header">
                    <h3><i class="fas fa-bullhorn"></i> <span id="announcementModalTitle">New Announcement</span></h3>
                    <button type="button" class="sa-modal-close" onclick="closeAnnouncementModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="sa-modal-body">
                    <div class="form-grid">
                        <div class="form-field full">
                            <label><i class="fas fa-heading"></i> Title <span class="required">*</span></label>
                            <input type="text" name="title" id="aTitle" class="form-input" required placeholder="e.g., Scheduled Maintenance Notice">
                        </div>

                        <div class="form-field full">
                            <label><i class="fas fa-align-left"></i> Message <span class="required">*</span></label>
                            <textarea name="message" id="aMessage" class="form-textarea" required placeholder="Enter your announcement message..."></textarea>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-users"></i> Target Audience <span class="required">*</span></label>
                            <select name="target" id="aTarget" class="form-select" onchange="toggleSpecificPharmacy()" required>
                                <option value="all">All Pharmacies</option>
                                <option value="trial">Trial Pharmacies</option>
                                <option value="active">Active Pharmacies</option>
                                <option value="suspended">Suspended Pharmacies</option>
                                <option value="specific">Specific Pharmacy</option>
                            </select>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-flag"></i> Priority <span class="required">*</span></label>
                            <select name="priority" id="aPriority" class="form-select" required>
                                <option value="normal">Normal</option>
                                <option value="high">High</option>
                                <option value="low">Low</option>
                            </select>
                        </div>

                        <div class="form-field full" id="specificPharmacyWrap" style="display:none;">
                            <label><i class="fas fa-hospital"></i> Specific Pharmacy <span class="required">*</span></label>
                            <select name="specific_pharmacy_id" id="aSpecificPharmacy" class="form-select">
                                <option value="">— Select Pharmacy —</option>
                                <?php foreach ($pharmacies as $ph): ?>
                                    <option value="<?= (int)$ph['id'] ?>"><?= e($ph['pharmacy_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="sa-modal-footer">
                    <button type="button" class="sa-btn sa-btn-ghost" onclick="closeAnnouncementModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="sa-btn sa-btn-primary">
                        <i class="fas fa-paper-plane"></i> Save Announcement
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden delete form -->
    <form id="deleteAnnouncementForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteAnnouncementId">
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

        // ---- Modal ----
        function openAnnouncementModal(item) {
            const modal = document.getElementById('announcementModal');
            const title = document.getElementById('announcementModalTitle');
            const action = document.getElementById('announcementAction');
            const form = document.getElementById('announcementForm');

            if (item && item.id) {
                title.textContent = 'Edit Announcement';
                action.value = 'edit';
                document.getElementById('announcementId').value = item.id;
                document.getElementById('aTitle').value = item.title || '';
                document.getElementById('aMessage').value = item.message || '';
                document.getElementById('aTarget').value = item.target || 'all';
                document.getElementById('aPriority').value = item.priority || 'normal';
                document.getElementById('aSpecificPharmacy').value = item.specific_pharmacy_id || '';
                toggleSpecificPharmacy();
            } else {
                title.textContent = 'New Announcement';
                action.value = 'add';
                form.reset();
                document.getElementById('announcementId').value = 0;
                toggleSpecificPharmacy();
            }

            modal.classList.add('active');
        }

        function closeAnnouncementModal() {
            document.getElementById('announcementModal').classList.remove('active');
        }

        function toggleSpecificPharmacy() {
            const target = document.getElementById('aTarget').value;
            const wrap = document.getElementById('specificPharmacyWrap');
            if (target === 'specific') {
                wrap.style.display = 'flex';
            } else {
                wrap.style.display = 'none';
            }
        }

        // Close modal on backdrop click
        document.getElementById('announcementModal').addEventListener('click', function(e) {
            if (e.target === this) closeAnnouncementModal();
        });

        // Close on ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeAnnouncementModal();
        });

        // ---- Delete ----
        function deleteAnnouncement(id, title) {
            if (confirm('Delete announcement "' + title + '"?\n\nThis action cannot be undone.')) {
                document.getElementById('deleteAnnouncementId').value = id;
                document.getElementById('deleteAnnouncementForm').submit();
            }
        }
    </script>

</body>
</html>