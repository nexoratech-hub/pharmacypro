<?php
// ================================================================
// FILE: super-admin/announcements.php
// GREEN THEME (#05472A) + Dark Mode
// ✅ Green theme sawa na pages zingine
// ✅ Dark mode support
// ✅ Manage platform announcements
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

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           SELF-CONTAINED CSS — GREEN THEME #05472A + DARK MODE
           ============================================================ */
        :root {
            --primary:    #05472A;
            --primary-dk: #043D24;
            --primary-lt: #10B981;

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
            --red-700:    #B91C1C;

            --amber-50:   #FFFBEB;
            --amber-500:  #F59E0B;
            --amber-600:  #D97706;
            --amber-700:  #B45309;

            --purple-50:  #F5F3FF;
            --purple-500: #8B5CF6;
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

            --bg-body: #F8FAFC;
            --bg-card: #ffffff;
            --text-primary: #1E293B;
            --text-secondary: #64748B;
            --text-muted: #94A3B8;
            --border-color: #E2E8F0;
            --input-bg: #F8FAFC;
            --input-bg-focus: #ffffff;

            --sidebar-w: 280px;
            --sidebar-w-collapsed: 76px;
            --header-h:  70px;
        }

        body.dark-mode {
            --bg-body: #0F172A;
            --bg-card: #1E293B;
            --text-primary: #F1F5F9;
            --text-secondary: #94A3B8;
            --text-muted: #64748B;
            --border-color: #334155;
            --input-bg: #0F172A;
            --input-bg-focus: #1E293B;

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
            --purple-50: rgba(139, 92, 246, 0.15);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }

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

        a { text-decoration: none; }
        button { font-family: inherit; }

        /* ---- MAIN ---- */
        .sa-main {
            margin-left: var(--sidebar-w);
            padding-top: var(--header-h);
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        body.sidebar-collapsed .sa-main { margin-left: var(--sidebar-w-collapsed); }
        @media (max-width: 991.98px) {
            .sa-main { margin-left: 0; }
        }

        .sa-content {
            padding: 1.5rem;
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
            margin-bottom: 1.25rem;
        }
        .sa-page-header h1 {
            font-size: 1.25rem;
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
        body.dark-mode .sa-page-header h1 i { color: var(--primary-lt); }
        .sa-page-header p {
            color: var(--text-secondary);
            font-size: 0.82rem;
            margin: 0;
        }

        /* ---- BUTTONS ---- */
        .sa-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.65rem 1.1rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s ease;
            white-space: nowrap;
            font-family: inherit;
        }
        .sa-btn-primary {
            background: #05472A;
            color: #fff;
            box-shadow: 0 4px 12px -2px rgba(5, 71, 42, 0.5);
        }
        .sa-btn-primary:hover {
            background: #043D24;
            transform: translateY(-2px);
            color: #fff;
        }
        .sa-btn-ghost {
            background: var(--bg-card);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .sa-btn-ghost:hover {
            border-color: var(--green-300);
            background: var(--green-50);
            color: var(--green-700);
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
        .sa-alert.success { background: var(--green-50); color: var(--green-700); border-left: 4px solid var(--green-500); }
        .sa-alert.error   { background: var(--red-50);   color: var(--red-600);   border-left: 4px solid var(--red-500); }
        .sa-alert i { flex-shrink: 0; }
        body.dark-mode .sa-alert.success { color: #6EE7B7; }
        body.dark-mode .sa-alert.error   { color: #FCA5A5; }

        /* ---- MINI STATS ---- */
        .sa-stats-mini {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .sa-mini-card {
            background: var(--bg-card);
            border-radius: 14px;
            padding: 1.1rem 1.25rem;
            border: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            gap: 0.85rem;
            transition: all 0.25s ease;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            min-width: 0;
            position: relative;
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
            border-color: var(--green-200);
        }
        .sa-mini-card:hover::before { opacity: 1; }
        body.dark-mode .sa-mini-card:hover {
            box-shadow: 0 8px 20px -6px rgba(0, 0, 0, 0.5);
        }

        .sa-mini-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-mini-icon.blue   { background: var(--green-50);  color: var(--primary); }
        .sa-mini-icon.red    { background: var(--red-50);    color: var(--red-600); }
        .sa-mini-icon.purple { background: var(--purple-50); color: var(--purple-600); }

        body.dark-mode .sa-mini-icon.blue   { color: var(--primary-lt); }
        body.dark-mode .sa-mini-icon.red    { color: #FCA5A5; }
        body.dark-mode .sa-mini-icon.purple { color: #C4B5FD; }

        .sa-mini-value { font-size: 1.25rem; font-weight: 800; color: var(--text-primary); line-height: 1.15; letter-spacing: -0.02em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .sa-mini-label { font-size: 0.72rem; color: var(--text-secondary); font-weight: 600; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.03em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        /* ---- ANNOUNCEMENT CARDS ---- */
        .announcements-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .announcement-card {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            transition: all 0.25s ease;
            border-left: 4px solid var(--slate-300);
            width: 100%;
        }
        .announcement-card:hover {
            box-shadow: 0 8px 24px -4px rgba(5, 71, 42, 0.12);
            border-color: var(--green-200);
        }

        .announcement-card.priority-high   { border-left-color: #EF4444; }
        .announcement-card.priority-normal { border-left-color: #10B981; }
        .announcement-card.priority-low    { border-left-color: #94A3B8; }

        .announcement-header {
            padding: 1.1rem 1.25rem;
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
            width: 40px; height: 40px;
            border-radius: 10px;
            background: var(--green-50);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .announcement-card.priority-high .announcement-icon {
            background: var(--red-50);
            color: var(--red-600);
        }
        .announcement-card.priority-low .announcement-icon {
            background: var(--slate-100);
            color: var(--slate-500);
        }
        body.dark-mode .announcement-icon { color: var(--primary-lt); }
        body.dark-mode .announcement-card.priority-high .announcement-icon { color: #FCA5A5; }

        .announcement-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0 0 0.35rem;
            line-height: 1.3;
            word-break: break-word;
        }

        .announcement-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            align-items: center;
        }

        .announcement-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.68rem;
            font-weight: 600;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            white-space: nowrap;
        }
        .announcement-tag.priority-high   { background: var(--red-50);    color: var(--red-700); }
        .announcement-tag.priority-normal { background: var(--green-50);  color: var(--green-700); }
        .announcement-tag.priority-low    { background: var(--slate-100); color: var(--slate-600); }
        .announcement-tag.target          { background: var(--slate-100); color: var(--slate-600); }
        .announcement-tag.specific        { background: var(--purple-50); color: var(--purple-700); }

        body.dark-mode .announcement-tag.priority-high   { color: #FCA5A5; }
        body.dark-mode .announcement-tag.priority-normal { color: #6EE7B7; }
        body.dark-mode .announcement-tag.specific        { color: #C4B5FD; }

        .announcement-time {
            font-size: 0.7rem;
            color: var(--text-muted);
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
            padding: 0 1.25rem 1.1rem;
            color: var(--text-secondary);
            font-size: 0.85rem;
            line-height: 1.6;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .announcement-footer {
            padding: 0.7rem 1.25rem;
            background: var(--slate-100);
            border-top: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.72rem;
            color: var(--text-secondary);
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .announcement-footer strong { color: var(--text-primary); font-weight: 600; }

        /* ---- ACTION BUTTONS ---- */
        .sa-action-btn {
            position: relative;
            width: 34px; height: 34px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.22s ease;
            flex-shrink: 0;
        }
        .sa-action-btn::after {
            content: attr(title);
            position: absolute;
            bottom: 120%;
            left: 50%;
            transform: translateX(-50%) translateY(4px);
            background: #05472A;
            color: #fff;
            font-size: 0.68rem;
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
        .sa-action-btn.edit:hover { background: #D97706; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(245, 158, 11, 0.5); }

        .sa-action-btn.delete { background: #EF4444; color: #fff; }
        .sa-action-btn.delete:hover { background: #DC2626; transform: translateY(-2px); box-shadow: 0 6px 14px -3px rgba(239, 68, 68, 0.55); }

        /* ---- EMPTY STATE ---- */
        .sa-empty {
            text-align: center;
            padding: 3rem 1rem;
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
        }
        .sa-empty-icon {
            width: 70px; height: 70px;
            margin: 0 auto 1rem;
            border-radius: 18px;
            background: var(--green-50);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            border: 1px solid var(--green-200);
        }
        body.dark-mode .sa-empty-icon { color: var(--primary-lt); }
        .sa-empty h4 { font-size: 1rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.35rem; }
        .sa-empty p { color: var(--text-secondary); font-size: 0.82rem; margin: 0 0 1.25rem; }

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
            background: var(--bg-card);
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
            padding: 1.15rem 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .sa-modal-header h3 { font-size: 0.95rem; font-weight: 700; margin: 0; display: flex; align-items: center; gap: 0.5rem; }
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

        .sa-modal-body { padding: 1.25rem; }
        .sa-modal-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid var(--border-color);
            background: var(--slate-100);
            display: flex;
            justify-content: flex-end;
            gap: 0.65rem;
        }

        /* ---- FORM ---- */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.1rem;
        }
        .form-field { display: flex; flex-direction: column; gap: 0.35rem; }
        .form-field.full { grid-column: 1 / -1; }
        .form-field label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .form-field label i { color: var(--primary); font-size: 0.7rem; }
        body.dark-mode .form-field label i { color: var(--primary-lt); }
        .form-field label .required { color: var(--red-500); }

        .form-input, .form-select, .form-textarea {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: var(--input-bg);
            color: var(--text-primary);
            font-size: 0.85rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
        }
        .form-textarea {
            height: auto;
            min-height: 100px;
            padding: 10px 12px;
            resize: vertical;
        }
        .form-input::placeholder, .form-textarea::placeholder { color: var(--text-muted); }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            background: var(--input-bg-focus);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .form-input:focus,
        body.dark-mode .form-select:focus,
        body.dark-mode .form-textarea:focus {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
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
        .sa-footer-brand { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: var(--text-primary); }
        .sa-footer-brand i { color: var(--primary); }
        body.dark-mode .sa-footer-brand i { color: var(--primary-lt); }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 991.98px) {
            .sa-content { padding: 1.25rem; }
        }
        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .sa-stats-mini { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 575.98px) {
            .announcement-header { flex-direction: column; }
            .announcement-actions { align-self: flex-end; }
            .sa-modal-footer { flex-direction: column-reverse; }
            .sa-modal-footer .sa-btn { width: 100%; justify-content: center; }
            .sa-action-btn::after { display: none; }
            .sa-page-header-actions .sa-btn { width: 100%; justify-content: center; }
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
                                            data-id="<?= (int)$a['id'] ?>"
                                            data-title="<?= e($a['title']) ?>"
                                            onclick="deleteAnnouncement(this.dataset.id, this.dataset.title)">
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

        document.getElementById('announcementModal').addEventListener('click', function(e) {
            if (e.target === this) closeAnnouncementModal();
        });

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