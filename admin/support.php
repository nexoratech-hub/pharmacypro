<?php
// ================================================================
// FILE: admin/support.php
// Support / Contact — PROFESSIONAL GREEN THEME + DARK MODE
// ✅ Contact cards: WhatsApp, Call, Email
// ✅ Namba: 0746526243 (WhatsApp + Call)
// ✅ Email: jacksonmyula773@gmail.com
// ✅ Support form (subject, message, priority)
// ✅ FAQ section
// ✅ Working hours
// ✅ Green theme (#05472A) + Dark mode
// ✅ Responsive
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Support';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$errors = [];

// ── Contact info (badilisha hapa baadaye) ──────────────────
$support_phone = '0746526243';
$support_whatsapp = '0746526243';
$support_email = 'jacksonmyula773@gmail.com';

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid. Please try again.';
    } else {
        $action = post('action', '');

        if ($action === 'send_message') {
            $subject = trim(post('subject', ''));
            $message = trim(post('message', ''));
            $priority = post('priority', 'normal');

            if ($subject === '') $errors[] = 'Subject is required.';
            if ($message === '') $errors[] = 'Message is required.';
            if (strlen($message) < 10) $errors[] = 'Message must be at least 10 characters.';
            if (!in_array($priority, ['low', 'normal', 'high', 'urgent'])) $errors[] = 'Invalid priority.';

            if (empty($errors)) {
                try {
                    // Save as support ticket
                    $ticket_number = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));

                    DB::run("
                        INSERT INTO support_tickets
                        (ticket_number, pharmacy_id, created_by, subject, message, status, priority, created_at, updated_at)
                        VALUES (?, ?, ?, ?, ?, 'open', ?, NOW(), NOW())
                    ", [
                        $ticket_number,
                        $pharmacy_id,
                        (int)$current_user['id'],
                        $subject,
                        $message,
                        $priority,
                    ]);

                    $_SESSION['flash_success'] = "Message sent! Ticket: <strong>{$ticket_number}</strong>. Our team will respond soon.";
                    redirect(APP_URL . '/admin/support.php');

                } catch (Exception $e) {
                    error_log("Support ticket error: " . $e->getMessage());
                    $errors[] = 'Failed to send message: ' . $e->getMessage();
                }
            }
        }
    }
}

// ── Fetch recent tickets ───────────────────────────────────
$recent_tickets = [];
try {
    $recent_tickets = DB::all("
        SELECT * FROM support_tickets
        WHERE pharmacy_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ", [$pharmacy_id]);
} catch (Exception $e) {}

// ── Old values ─────────────────────────────────────────────
$old_subject = $_POST['subject'] ?? '';
$old_message = $_POST['message'] ?? '';
$old_priority = $_POST['priority'] ?? 'normal';

// ── FAQ ────────────────────────────────────────────────────
$faqs = [
    [
        'q' => 'Jinsi ya ku-upgrade plan?',
        'a' => 'Nenda kwenye Subscription page, chagua plan unayotaka, kisha fuata maelekezo ya malipo. Baada ya kulipia, timu yetu itathibitisha malipo na ku-activate plan yako.',
    ],
    [
        'q' => 'Namba ya malipo imepotea, nifanyeje?',
        'a' => 'Wasiliana nasi kwa WhatsApp au barua pepe na tutakusaidia kupata namba ya muamala wako.',
    ],
    [
        'q' => 'Jinsi ya kuongeza branch?',
        'a' => 'Kama plan yako inaruhusu branches zaidi ya moja, nenda kwenye Branches page na bonyeza "Add Branch". Kama hauruhusiwi, upgrade plan yako.',
    ],
    [
        'q' => 'Data zangu ziko salama?',
        'a' => 'Ndiyo, data zote zinahifadhiwa kwa usalama na backups za kila siku. Hatushiriki data yako na mtu yeyote.',
    ],
    [
        'q' => 'Jinsi ya kubadilisha password?',
        'a' => 'Nenda kwenye Settings → Profile, bonyeza "Change Password", na fuata maelekezo.',
    ],
    [
        'q' => 'Nina tatizo la login, nifanyeje?',
        'a' => 'Jaribu "Forgot Password" kwenye login page. Kama bado una tatizo, wasiliana nasi.',
    ],
];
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
        :root {
            --primary:    #05472A;
            --primary-dk: #043D24;
            --primary-lt: #10B981;
            --green-50:   #ECFDF5;
            --green-100:  #D1FAE5;
            --green-200:  #A7F3D0;
            --green-500:  #10B981;
            --green-600:  #059669;
            --green-700:  #047857;
            --red-50:     #FEF2F2;
            --red-100:    #FEE2E2;
            --red-200:    #FECACA;
            --red-500:    #EF4444;
            --red-600:    #DC2626;
            --amber-50:   #FFFBEB;
            --amber-100:  #FEF3C7;
            --amber-500:  #F59E0B;
            --amber-600:  #D97706;
            --purple-50:  #F5F3FF;
            --purple-100: #EDE9FE;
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

            --bg-body: #F8FAFC;
            --bg-card: #ffffff;
            --text-primary: #1E293B;
            --text-secondary: #64748B;
            --text-muted: #94A3B8;
            --border-color: #E2E8F0;
            --card-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        body.dark-mode {
            --bg-body: #0F172A;
            --bg-card: #1E293B;
            --text-primary: #F1F5F9;
            --text-secondary: #94A3B8;
            --text-muted: #64748B;
            --border-color: #334155;
            --card-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);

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
            --red-100: rgba(239, 68, 68, 0.2);
            --red-200: rgba(239, 68, 68, 0.3);
            --amber-50: rgba(245, 158, 11, 0.15);
            --amber-100: rgba(245, 158, 11, 0.2);
            --purple-50: rgba(124, 58, 237, 0.15);
            --purple-100: rgba(124, 58, 237, 0.2);
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        html, body { width:100%; overflow-x:hidden; }

        body {
            font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;
            background:var(--bg-body);
            background-image:
                radial-gradient(at 0% 0%, rgba(5,71,42,0.08) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16,185,129,0.06) 0px, transparent 50%);
            background-attachment:fixed;
            color:var(--text-primary);
            min-height:100vh;
            -webkit-font-smoothing:antialiased;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .sa-main {
            margin-left:270px; padding-top:70px; min-height:100vh;
            width:calc(100% - 270px); max-width:calc(100% - 270px);
            transition:margin-left 0.3s cubic-bezier(0.16,1,0.3,1),
                        width 0.3s cubic-bezier(0.16,1,0.3,1);
            position:relative; z-index:1; overflow-x:hidden;
        }
        body.sidebar-collapsed .sa-main {
            margin-left:80px; width:calc(100% - 80px); max-width:calc(100% - 80px);
        }
        @media (max-width:991.98px) {
            .sa-main { margin-left:0; width:100%; max-width:100%; }
        }
        .sa-content { padding:1.75rem; max-width:1200px; margin:0 auto; width:100%; }

        .sa-page-header {
            display:flex; align-items:center; justify-content:space-between;
            gap:1rem; flex-wrap:wrap; margin-bottom:1.5rem;
        }
        .sa-page-header h1 {
            font-size:1.55rem; font-weight:800; color:var(--text-primary);
            letter-spacing:-0.03em; display:flex; align-items:center;
            gap:0.6rem; margin-bottom:0.3rem;
        }
        .sa-page-header h1 i { color:var(--primary); }
        body.dark-mode .sa-page-header h1 i { color:var(--primary-lt); }
        .sa-page-header p { color:var(--text-secondary); font-size:0.875rem; margin:0; }

        .sa-btn {
            display:inline-flex; align-items:center; gap:0.5rem;
            padding:0.7rem 1.15rem; border-radius:11px; font-size:0.88rem;
            font-weight:600; cursor:pointer; border:none; text-decoration:none;
            transition:all 0.2s ease; font-family:inherit;
        }
        .sa-btn-primary {
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
            box-shadow:0 4px 14px -2px rgba(5,71,42,0.55);
        }
        .sa-btn-primary:hover {
            background:linear-gradient(135deg, #043D24 0%, #032E1B 100%);
            transform:translateY(-2px);
            color:#fff;
            box-shadow:0 6px 18px -2px rgba(5,71,42,0.65);
        }
        .sa-btn-ghost {
            background:var(--bg-card); color:var(--text-primary);
            border:1px solid var(--border-color);
        }
        .sa-btn-ghost:hover {
            border-color:var(--green-300); background:var(--green-50);
            color:var(--green-700);
        }

        .sa-alert {
            padding:0.9rem 1.1rem; border-radius:14px; margin-bottom:1.25rem;
            font-size:0.9rem; font-weight:500; display:flex; align-items:center;
            gap:0.7rem; line-height:1.5;
        }
        .sa-alert.success { background:var(--green-50); color:var(--green-700); border-left:4px solid var(--green-500); }
        .sa-alert.error   { background:var(--red-50);   color:var(--red-600);   border-left:4px solid var(--red-500); }
        body.dark-mode .sa-alert.success { color:#6EE7B7; }
        body.dark-mode .sa-alert.error   { color:#FCA5A5; }
        .sa-alert ul { margin:0; padding-left:1.2rem; }
        .sa-alert i { flex-shrink:0; }

        /* HERO BANNER */
        .hero-banner {
            position:relative;
            background:linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%);
            border-radius:20px;
            padding:1.75rem 2rem;
            margin-bottom:1.5rem;
            color:#fff;
            overflow:hidden;
            box-shadow:0 12px 32px -8px rgba(5,71,42,0.5);
        }
        .hero-banner::before {
            content:'';
            position:absolute;
            inset:0;
            background:
                radial-gradient(circle at 15% 20%, rgba(16,185,129,0.3), transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(52,211,153,0.25), transparent 45%);
            pointer-events:none;
        }
        .hero-content {
            position:relative;
            z-index:2;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1.5rem;
            flex-wrap:wrap;
        }
        .hero-left {
            display:flex;
            align-items:center;
            gap:1rem;
            min-width:0;
        }
        .hero-avatar {
            width:60px; height:60px;
            border-radius:16px;
            background:rgba(255,255,255,0.2);
            border:2px solid rgba(255,255,255,0.35);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.4rem;
            color:#fff;
            flex-shrink:0;
            backdrop-filter:blur(10px);
        }
        .hero-text h1 {
            font-size:1.4rem;
            font-weight:800;
            color:#fff;
            letter-spacing:-0.02em;
            margin:0 0 0.35rem;
            line-height:1.2;
        }
        .hero-text p {
            font-size:0.85rem;
            color:rgba(255,255,255,0.85);
            margin:0;
            display:flex;
            align-items:center;
            gap:0.5rem;
            flex-wrap:wrap;
        }

        /* CONTACT CARDS */
        .contact-grid {
            display:grid;
            grid-template-columns:repeat(3, 1fr);
            gap:1rem;
            margin-bottom:1.5rem;
        }
        @media (max-width:767.98px) {
            .contact-grid { grid-template-columns:1fr; }
        }
        .contact-card {
            position:relative;
            background:var(--bg-card);
            border:2px solid var(--border-color);
            border-radius:16px;
            padding:1.5rem 1.25rem;
            text-align:center;
            transition:all 0.3s cubic-bezier(0.16,1,0.3,1);
            overflow:hidden;
            text-decoration:none;
            color:inherit;
            display:block;
        }
        .contact-card::before {
            content:'';
            position:absolute;
            top:0; left:0; right:0;
            height:4px;
            opacity:0;
            transition:opacity 0.3s ease;
        }
        .contact-card:hover {
            transform:translateY(-4px);
            box-shadow:0 14px 30px rgba(5,71,42,0.15);
            border-color:var(--green-300);
        }
        .contact-card:hover::before { opacity:1; }

        .contact-card.whatsapp::before { background:linear-gradient(90deg, #25D366, #128C7E); }
        .contact-card.call::before { background:linear-gradient(90deg, #10B981, #059669); }
        .contact-card.email::before { background:linear-gradient(90deg, #05472A, #10B981); }

        .contact-icon {
            width:64px; height:64px;
            margin:0 auto 0.75rem;
            border-radius:16px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.5rem;
            transition:all 0.3s ease;
        }
        .contact-card.whatsapp .contact-icon {
            background:linear-gradient(135deg, #25D366, #128C7E);
            color:#fff;
            box-shadow:0 6px 16px rgba(37, 211, 102, 0.35);
        }
        .contact-card.call .contact-icon {
            background:linear-gradient(135deg, #10B981, #059669);
            color:#fff;
            box-shadow:0 6px 16px rgba(16, 185, 129, 0.35);
        }
        .contact-card.email .contact-icon {
            background:linear-gradient(135deg, #05472A, #10B981);
            color:#fff;
            box-shadow:0 6px 16px rgba(5, 71, 42, 0.35);
        }
        .contact-card:hover .contact-icon { transform:scale(1.08) rotate(-4deg); }

        .contact-label {
            font-size:0.75rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.05em;
            color:var(--text-secondary);
            margin-bottom:0.3rem;
        }
        .contact-value {
            font-size:1.05rem;
            font-weight:800;
            color:var(--text-primary);
            margin-bottom:0.35rem;
            word-break:break-word;
        }
        .contact-desc {
            font-size:0.75rem;
            color:var(--text-secondary);
            font-weight:500;
        }

        /* CARD */
        .sa-card {
            background:var(--bg-card);
            border-radius:16px;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            overflow:hidden;
            margin-bottom:1.5rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }
        .sa-card-header {
            padding:1rem 1.25rem;
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            flex-wrap:wrap;
        }
        .sa-card-title {
            display:flex;
            align-items:center;
            gap:0.6rem;
            font-size:0.92rem;
            font-weight:700;
            color:#fff;
        }
        .sa-card-title i {
            width:30px; height:30px;
            border-radius:8px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.8rem;
        }
        .sa-card-body { padding:1.25rem; }

        /* FORM */
        .form-field { display:flex; flex-direction:column; gap:0.35rem; margin-bottom:1rem; }
        .form-field:last-child { margin-bottom:0; }
        .form-field label {
            font-size:0.78rem;
            font-weight:700;
            color:var(--text-primary);
            display:flex;
            align-items:center;
            gap:0.35rem;
        }
        .form-field label i {
            color:var(--primary);
            font-size:0.7rem;
        }
        body.dark-mode .form-field label i { color:var(--primary-lt); }
        .form-field label .required { color:var(--red-500); }

        .form-input, .form-select, .form-textarea {
            width:100%;
            height:44px;
            padding:0 14px;
            border-radius:11px;
            border:1.5px solid var(--border-color);
            background:var(--slate-50);
            color:var(--text-primary);
            font-size:0.86rem;
            font-family:inherit;
            outline:none;
            transition:all 0.2s ease;
        }
        .form-textarea {
            height:auto;
            min-height:120px;
            padding:10px 14px;
            resize:vertical;
        }
        .form-input::placeholder, .form-textarea::placeholder {
            color:var(--text-muted);
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            border-color:var(--primary);
            background:var(--bg-card);
            box-shadow:0 0 0 4px rgba(5,71,42,0.1);
        }
        body.dark-mode .form-input:focus,
        body.dark-mode .form-select:focus,
        body.dark-mode .form-textarea:focus {
            border-color:var(--primary-lt);
            box-shadow:0 0 0 4px rgba(16,185,129,0.15);
        }
        .form-help {
            font-size:0.72rem;
            color:var(--text-secondary);
            margin-top:2px;
            display:flex;
            align-items:center;
            gap:0.3rem;
        }
        .form-help i { font-size:0.65rem; }

        /* FAQ */
        .faq-list {
            display:flex;
            flex-direction:column;
            gap:0.5rem;
        }
        .faq-item {
            background:var(--slate-50);
            border:1px solid var(--border-color);
            border-radius:12px;
            overflow:hidden;
            transition:all 0.2s ease;
        }
        body.dark-mode .faq-item { background:#0F172A; }
        .faq-item:hover { border-color:var(--green-300); }
        .faq-question {
            padding:0.85rem 1rem;
            font-size:0.85rem;
            font-weight:700;
            color:var(--text-primary);
            cursor:pointer;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.5rem;
            list-style:none;
        }
        .faq-question::-webkit-details-marker { display:none; }
        .faq-question i {
            color:var(--primary);
            font-size:0.75rem;
            transition:transform 0.2s ease;
            flex-shrink:0;
        }
        body.dark-mode .faq-question i { color:var(--primary-lt); }
        .faq-item[open] .faq-question i { transform:rotate(180deg); }
        .faq-answer {
            padding:0 1rem 0.85rem;
            font-size:0.82rem;
            color:var(--text-secondary);
            line-height:1.6;
        }

        /* WORKING HOURS */
        .hours-grid {
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:0.5rem;
        }
        @media (max-width:575.98px) {
            .hours-grid { grid-template-columns:1fr; }
        }
        .hours-item {
            padding:0.65rem 0.85rem;
            background:var(--slate-50);
            border-radius:9px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.5rem;
            font-size:0.82rem;
        }
        body.dark-mode .hours-item { background:#0F172A; }
        .hours-day {
            font-weight:700;
            color:var(--text-primary);
        }
        .hours-time {
            font-weight:600;
            color:var(--green-700);
            font-variant-numeric:tabular-nums;
        }
        body.dark-mode .hours-time { color:#6EE7B7; }
        .hours-time.closed { color:var(--red-600); }
        body.dark-mode .hours-time.closed { color:#FCA5A5; }

        /* RECENT TICKETS */
        .ticket-item {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            padding:0.75rem 0.85rem;
            background:var(--slate-50);
            border-radius:10px;
            margin-bottom:0.5rem;
            transition:all 0.2s ease;
        }
        body.dark-mode .ticket-item { background:#0F172A; }
        .ticket-item:last-child { margin-bottom:0; }
        .ticket-item:hover { background:var(--green-50); }
        body.dark-mode .ticket-item:hover { background:rgba(16,185,129,0.1); }
        .ticket-info { min-width:0; flex:1; }
        .ticket-number {
            font-family:'Courier New', monospace;
            font-size:0.72rem;
            font-weight:700;
            color:var(--text-primary);
        }
        .ticket-subject {
            font-size:0.78rem;
            color:var(--text-secondary);
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            margin-top:2px;
        }
        .ticket-status {
            padding:0.2rem 0.6rem;
            border-radius:12px;
            font-size:0.65rem;
            font-weight:700;
            white-space:nowrap;
        }
        .ticket-status.open { background:var(--amber-50); color:var(--amber-700); border:1px solid #FDE68A; }
        .ticket-status.in_progress { background:var(--green-50); color:var(--green-700); border:1px solid var(--green-200); }
        .ticket-status.resolved { background:var(--slate-100); color:var(--slate-600); border:1px solid var(--slate-200); }
        .ticket-status.closed { background:var(--slate-100); color:var(--slate-500); border:1px solid var(--slate-200); }
        body.dark-mode .ticket-status.open { color:#FBBF24; }
        body.dark-mode .ticket-status.in_progress { color:#6EE7B7; }

        /* FORM ACTIONS */
        .form-actions {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            flex-wrap:wrap;
            padding:1rem 1.25rem;
            background:var(--slate-50);
            border-top:1px solid var(--border-color);
            border-radius:0 0 16px 16px;
        }
        body.dark-mode .form-actions { background:#0F172A; }
        .form-actions-left, .form-actions-right {
            display:flex;
            gap:0.5rem;
            flex-wrap:wrap;
        }

        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.3rem; }
            .hero-banner { padding:1.25rem 1.25rem; }
            .hero-text h1 { font-size:1.2rem; }
            .hero-avatar { width:48px; height:48px; font-size:1.2rem; }
            .form-actions { flex-direction:column-reverse; align-items:stretch; }
            .form-actions-left, .form-actions-right { width:100%; }
            .form-actions .sa-btn { width:100%; justify-content:center; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <!-- PAGE HEADER -->
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-life-ring"></i> Support</h1>
                    <p>Contact us for help — WhatsApp, call, or email.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/index.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Flash -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="sa-alert success">
                    <i class="fas fa-circle-check"></i>
                    <span><?= $_SESSION['flash_success'] ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <div>
                        <strong>Please fix the following errors:</strong>
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- HERO BANNER -->
            <div class="hero-banner">
                <div class="hero-content">
                    <div class="hero-left">
                        <div class="hero-avatar">
                            <i class="fas fa-headset"></i>
                        </div>
                        <div class="hero-text">
                            <h1>Need Help?</h1>
                            <p>
                                <i class="fas fa-clock"></i>
                                Timu yetu iko tayari kukusaidia — masaa 24/7
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CONTACT CARDS -->
            <div class="contact-grid">

                <!-- WhatsApp -->
                <a href="https://wa.me/255746526243" target="_blank" class="contact-card whatsapp">
                    <div class="contact-icon">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <div class="contact-label">WhatsApp</div>
                    <div class="contact-value"><?= e($support_whatsapp) ?></div>
                    <div class="contact-desc">
                        <i class="fas fa-comment-dots"></i> Chat nasi
                    </div>
                </a>

                <!-- Call -->
                <a href="tel:+255746526243" class="contact-card call">
                    <div class="contact-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="contact-label">Call</div>
                    <div class="contact-value"><?= e($support_phone) ?></div>
                    <div class="contact-desc">
                        <i class="fas fa-phone-volume"></i> Piga simu
                    </div>
                </a>

                <!-- Email -->
                <a href="mailto:<?= e($support_email) ?>" class="contact-card email">
                    <div class="contact-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="contact-label">Email</div>
                    <div class="contact-value" style="font-size:0.88rem;"><?= e($support_email) ?></div>
                    <div class="contact-desc">
                        <i class="fas fa-paper-plane"></i> Tuma barua pepe
                    </div>
                </a>

            </div>

            <!-- SUPPORT FORM -->
            <form method="post" id="supportForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="send_message">

                <div class="sa-card">
                    <div class="sa-card-header">
                        <div class="sa-card-title">
                            <i class="fas fa-paper-plane"></i>
                            Send us a Message
                        </div>
                    </div>
                    <div class="sa-card-body">

                        <!-- Subject -->
                        <div class="form-field">
                            <label><i class="fas fa-tag"></i> Subject <span class="required">*</span></label>
                            <input type="text" name="subject" id="subject"
                                   class="form-input"
                                   placeholder="e.g., Payment issue, Login problem, Feature request"
                                   value="<?= e($old_subject) ?>"
                                   required
                                   autocomplete="off">
                        </div>

                        <!-- Priority -->
                        <div class="form-field">
                            <label><i class="fas fa-flag"></i> Priority <span class="required">*</span></label>
                            <select name="priority" id="priority" class="form-select" required>
                                <option value="low" <?= $old_priority === 'low' ? 'selected' : '' ?>>Low</option>
                                <option value="normal" <?= $old_priority === 'normal' ? 'selected' : '' ?>>Normal</option>
                                <option value="high" <?= $old_priority === 'high' ? 'selected' : '' ?>>High</option>
                                <option value="urgent" <?= $old_priority === 'urgent' ? 'selected' : '' ?>>Urgent</option>
                            </select>
                            <span class="form-help">
                                <i class="fas fa-info-circle"></i>
                                Chagua kiwango cha umuhimu wa tatizo lako.
                            </span>
                        </div>

                        <!-- Message -->
                        <div class="form-field">
                            <label><i class="fas fa-comment"></i> Message <span class="required">*</span></label>
                            <textarea name="message" id="message"
                                      class="form-textarea"
                                      placeholder="Eleza tatizo lako kwa undani..."
                                      required><?= e($old_message) ?></textarea>
                            <span class="form-help">
                                <i class="fas fa-info-circle"></i>
                                Toa maelezo ya kutosha — tatizo, wakati, na kilichotokea.
                            </span>
                        </div>

                    </div>

                    <div class="form-actions">
                        <div class="form-actions-left">
                            <a href="<?= APP_URL ?>/admin/support.php" class="sa-btn sa-btn-ghost">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        </div>
                        <div class="form-actions-right">
                            <button type="submit" class="sa-btn sa-btn-primary" id="submitBtn">
                                <i class="fas fa-paper-plane"></i> Send Message
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <!-- FAQ -->
            <div class="sa-card">
                <div class="sa-card-header">
                    <div class="sa-card-title">
                        <i class="fas fa-question-circle"></i>
                        Frequently Asked Questions
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="faq-list">
                        <?php foreach ($faqs as $faq): ?>
                            <details class="faq-item">
                                <summary class="faq-question">
                                    <span><?= e($faq['q']) ?></span>
                                    <i class="fas fa-chevron-down"></i>
                                </summary>
                                <div class="faq-answer">
                                    <?= e($faq['a']) ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- WORKING HOURS -->
            <div class="sa-card">
                <div class="sa-card-header">
                    <div class="sa-card-title">
                        <i class="fas fa-clock"></i>
                        Working Hours
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="hours-grid">
                        <div class="hours-item">
                            <span class="hours-day"><i class="fas fa-calendar-day"></i> Monday - Friday</span>
                            <span class="hours-time">08:00 - 20:00</span>
                        </div>
                        <div class="hours-item">
                            <span class="hours-day"><i class="fas fa-calendar-day"></i> Saturday</span>
                            <span class="hours-time">09:00 - 18:00</span>
                        </div>
                        <div class="hours-item">
                            <span class="hours-day"><i class="fas fa-calendar-day"></i> Sunday</span>
                            <span class="hours-time">10:00 - 16:00</span>
                        </div>
                        <div class="hours-item">
                            <span class="hours-day"><i class="fas fa-calendar-day"></i> Public Holidays</span>
                            <span class="hours-time closed">Closed</span>
                        </div>
                    </div>
                    <div style="margin-top:1rem;padding:0.75rem 0.9rem;background:var(--green-50);border-left:4px solid var(--green-500);border-radius:10px;font-size:0.8rem;color:var(--green-700);font-weight:600;display:flex;align-items:center;gap:0.5rem;">
                        <i class="fas fa-info-circle"></i>
                        <span>Kwa dharura, wasiliana nasi kwa WhatsApp — tunajibu haraka iwezekanavyo.</span>
                    </div>
                </div>
            </div>

            <!-- RECENT TICKETS -->
            <?php if (!empty($recent_tickets)): ?>
                <div class="sa-card">
                    <div class="sa-card-header">
                        <div class="sa-card-title">
                            <i class="fas fa-ticket-alt"></i>
                            Recent Tickets
                        </div>
                        <span class="sa-count-badge" style="background:rgba(255,255,255,0.2);border:1px solid rgba(255,255,255,0.3);padding:0.25rem 0.65rem;border-radius:20px;font-size:0.7rem;font-weight:700;color:#fff;">
                            <?= count($recent_tickets) ?>
                        </span>
                    </div>
                    <div class="sa-card-body">
                        <?php foreach ($recent_tickets as $t): ?>
                            <div class="ticket-item">
                                <div class="ticket-info">
                                    <div class="ticket-number"><?= e($t['ticket_number']) ?></div>
                                    <div class="ticket-subject"><?= e($t['subject']) ?></div>
                                </div>
                                <span class="ticket-status <?= e($t['status']) ?>">
                                    <?= e(ucfirst(str_replace('_', ' ', $t['status']))) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Submit loading state
        document.getElementById('supportForm').addEventListener('submit', function() {
            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        });
    </script>

</body>
</html>