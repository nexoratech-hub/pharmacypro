<?php
// ================================================================
// FILE: admin/employee-add.php
// GREEN THEME (#05472A) + Dark Mode
// ✅ Form moja kwenye card moja
// ✅ Role moja tu: employee (cashier — anauza + anapokea hela)
// ✅ Table ya employees waliopo (font ndogo)
// ✅ Dark mode support
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);
$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Add Employee';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);
$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';

$errors = [];
$old = [
    'full_name' => '',
    'username'  => '',
    'email'     => '',
    'phone'     => '',
    'branch_id' => '',
    'status'    => 'active',
];

// ── Fetch employee role (cashier = anauza + anapokea hela) ──
// Kama unataka role tofauti, badilisha 'cashier' hapa
$employee_role = DB::one("
    SELECT id, role_code, role_name, description
    FROM roles
    WHERE role_code = 'cashier'
    LIMIT 1
");

if (!$employee_role) {
    // Fallback: tumia role ya kwanza ya level 'employee'
    $employee_role = DB::one("
        SELECT id, role_code, role_name, description
        FROM roles
        WHERE level = 'employee'
        ORDER BY id ASC
        LIMIT 1
    ");
}

$employee_role_id = $employee_role ? (int)$employee_role['id'] : 4;
$employee_role_name = $employee_role['role_name'] ?? 'Employee';

// ── Fetch branches za pharmacy hii ─────────────────────────
$branches = DB::all("
    SELECT id, branch_code, branch_name, is_headquarters
    FROM branches
    WHERE pharmacy_id = ?
    ORDER BY is_headquarters DESC, branch_name ASC
", [$pharmacy_id]);

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid. Please try again.';
    } else {
        $old['full_name'] = trim(post('full_name', ''));
        $old['username']  = trim(post('username', ''));
        $old['email']     = trim(post('email', ''));
        $old['phone']     = trim(post('phone', ''));
        $old['branch_id'] = (int) post('branch_id', 0);
        $old['status']    = post('status', 'active');

        $password         = post('password', '');
        $password_confirm = post('password_confirm', '');

        // Validation
        if ($old['full_name'] === '') $errors[] = 'Full name is required.';
        if ($old['username'] === '')  $errors[] = 'Username is required.';
        elseif (strlen($old['username']) < 3) $errors[] = 'Username must be at least 3 characters.';
        elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $old['username'])) $errors[] = 'Username can only contain letters, numbers, and underscores.';

        if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if ($old['phone'] === '') $errors[] = 'Phone number is required.';

        if (!in_array($old['status'], ['active', 'inactive', 'suspended'], true)) $errors[] = 'Invalid status.';

        if ($password === '') $errors[] = 'Password is required.';
        elseif (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $password_confirm) $errors[] = 'Passwords do not match.';

        // Validate branch (kama imechaguliwa)
        if (empty($errors) && $old['branch_id'] > 0) {
            $branch_check = DB::one("SELECT id FROM branches WHERE id = ? AND pharmacy_id = ?", [$old['branch_id'], $pharmacy_id]);
            if (!$branch_check) $errors[] = 'Selected branch is invalid.';
        }

        // Duplicate checks
        if (empty($errors)) {
            $user_exists = DB::one("SELECT id FROM users WHERE username = ?", [$old['username']]);
            if ($user_exists) $errors[] = 'Username is already taken.';
        }
        if (empty($errors)) {
            $email_exists = DB::one("SELECT id FROM users WHERE email = ?", [$old['email']]);
            if ($email_exists) $errors[] = 'Email is already used by another user.';
        }

        // Insert
        if (empty($errors)) {
            try {
                DB::beginTransaction();

                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                DB::run("
                    INSERT INTO users
                    (pharmacy_id, branch_id, role_id, full_name, username, email, phone,
                     password_hash, status, must_change_password, created_by,
                     created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, NOW(), NOW())
                ", [
                    $pharmacy_id,
                    $old['branch_id'] > 0 ? $old['branch_id'] : null,
                    $employee_role_id,
                    $old['full_name'],
                    $old['username'],
                    $old['email'],
                    $old['phone'],
                    $password_hash,
                    $old['status'],
                    (int)$current_user['id'],
                ]);

                DB::commit();

                $_SESSION['flash_success'] = "Employee '{$old['full_name']}' added (Username: {$old['username']}).";
                redirect(APP_URL . '/admin/employees.php');

            } catch (Exception $e) {
                if (DB::conn()->inTransaction()) DB::conn()->rollBack();
                error_log("Add employee error: " . $e->getMessage());
                $errors[] = 'Failed to add employee: ' . $e->getMessage();
            }
        }
    }
}

// ── Fetch employees waliopo (kwa table ya reference) ───────
$employees = DB::all("
    SELECT u.*, r.role_name, r.role_code, b.branch_name
    FROM users u
    LEFT JOIN roles r ON r.id = u.role_id
    LEFT JOIN branches b ON b.id = u.branch_id
    WHERE u.pharmacy_id = ?
      AND r.level IN ('employee', 'pharmacy')
      AND u.role_id != 2
    ORDER BY u.created_at DESC
    LIMIT 100
", [$pharmacy_id]);

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($pharmacy_name) ?></title>

    <?= csrf_meta() ?>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           GREEN THEME #05472A + DARK MODE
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
            --row-even: #F1F5F9;
            --row-odd: #ffffff;
            --row-hover: rgba(5, 71, 42, 0.04);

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
            --row-even: #263548;
            --row-odd: #1E293B;
            --row-hover: rgba(16, 185, 129, 0.1);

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
            align-items: flex-start;
            gap: 0.65rem;
            line-height: 1.5;
        }
        .sa-alert.error { background: var(--red-50); color: var(--red-600); border-left: 4px solid var(--red-500); }
        .sa-alert ul { margin: 0.3rem 0 0; padding-left: 1.2rem; }
        .sa-alert li { margin-bottom: 0.2rem; }
        .sa-alert i { flex-shrink: 0; margin-top: 2px; }

        /* ============================================================
           FORM CARD — MOJA TU
           ============================================================ */
        .sa-form-card {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            margin-bottom: 1.5rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        .sa-form-header {
            padding: 1.1rem 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .sa-form-header-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-form-header h3 { font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-form-header p { font-size: 0.72rem; color: rgba(255, 255, 255, 0.85); margin: 2px 0 0; }

        .sa-form-body { padding: 1.25rem; }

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
        .form-field label .required { color: var(--red-500); font-weight: 700; }

        .form-input, .form-select {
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
        .form-input::placeholder { color: var(--text-muted); }
        .form-input:focus, .form-select:focus {
            background: var(--input-bg-focus);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .form-input:focus,
        body.dark-mode .form-select:focus {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
        }
        .form-help {
            font-size: 0.72rem;
            color: var(--text-secondary);
            margin-top: 2px;
        }

        /* Password wrap */
        .password-wrap { position: relative; }
        .password-wrap .form-input { padding-right: 42px; }
        .password-toggle {
            position: absolute;
            right: 6px; top: 50%;
            transform: translateY(-50%);
            width: 32px; height: 32px;
            border: none;
            background: transparent;
            color: var(--text-secondary);
            cursor: pointer;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.85rem;
        }
        .password-toggle:hover {
            color: var(--primary);
            background: var(--green-50);
        }

        /* Role info banner */
        .role-info-banner {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-radius: 10px;
            padding: 0.75rem 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.78rem;
            color: var(--green-700);
            font-weight: 600;
            margin-bottom: 1rem;
        }
        .role-info-banner i {
            color: var(--green-600);
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        body.dark-mode .role-info-banner { color: #6EE7B7; }
        body.dark-mode .role-info-banner i { color: #6EE7B7; }

        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.65rem;
            padding: 1.1rem 1.25rem;
            border-top: 1px solid var(--border-color);
            background: var(--slate-100);
        }

        /* ============================================================
           TABLE — FONT NDOGO (sawa na tables zetu)
           ============================================================ */
        .sa-card {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            margin-bottom: 1.5rem;
            overflow: hidden;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        .sa-table-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding: 1.1rem 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
        }
        .sa-table-title { display: flex; align-items: center; gap: 0.75rem; min-width: 0; }
        .sa-table-title-icon {
            width: 40px; height: 40px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.25);
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-table-title h3 { font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0; }
        .sa-table-title p { font-size: 0.72rem; color: rgba(255, 255, 255, 0.85); margin: 2px 0 0; }

        .sa-table-wrap {
            overflow-x: auto;
            width: 100%;
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
        }

        /* ✅ TABLE YENYE FONT NDOGO */
        .sa-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.78rem;
            min-width: 800px;
        }
        .sa-table thead { background: var(--slate-100); }
        .sa-table th {
            text-align: left;
            padding: 0.7rem 0.75rem;
            font-size: 0.64rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }
        .sa-table td {
            padding: 0.7rem 0.75rem;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .sa-table tbody tr:nth-child(odd) { background: var(--row-odd); }
        .sa-table tbody tr:nth-child(even) { background: var(--row-even); }
        .sa-table tbody tr { transition: all 0.2s ease; }
        .sa-table tbody tr:hover { background: var(--row-hover); }

        /* Cells */
        .sa-user-cell { display: flex; align-items: center; gap: 0.5rem; }
        .sa-user-cell-avatar {
            width: 30px; height: 30px;
            border-radius: 8px;
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.7rem;
            font-weight: 800;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.3);
        }
        .sa-user-cell-info strong {
            display: block;
            color: var(--text-primary);
            font-weight: 700;
            font-size: 0.78rem;
            white-space: nowrap;
        }
        .sa-user-cell-info small {
            color: var(--text-secondary);
            font-size: 0.64rem;
            font-family: 'Courier New', monospace;
            font-weight: 600;
            white-space: nowrap;
        }

        .sa-role-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.2rem 0.55rem;
            border-radius: 20px;
            font-size: 0.62rem;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .sa-role-badge.green  { background: var(--green-50);  color: var(--green-700);  border-color: var(--green-200); }
        .sa-role-badge.amber  { background: var(--amber-50);  color: var(--amber-700);  border-color: #FDE68A; }
        .sa-role-badge.blue   { background: rgba(59, 130, 246, 0.1); color: #1D4ED8; border-color: rgba(59, 130, 246, 0.2); }
        .sa-role-badge.purple { background: var(--purple-50); color: var(--purple-700); border-color: rgba(139, 92, 246, 0.2); }
        .sa-role-badge.gray   { background: var(--slate-100); color: var(--slate-600);  border-color: var(--slate-200); }
        body.dark-mode .sa-role-badge.green { color: #6EE7B7; }
        body.dark-mode .sa-role-badge.amber { color: #FBBF24; }
        body.dark-mode .sa-role-badge.blue  { color: #93C5FD; }
        body.dark-mode .sa-role-badge.purple{ color: #C4B5FD; }

        .sa-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.55rem;
            border-radius: 20px;
            font-size: 0.62rem;
            font-weight: 600;
            border: 1px solid transparent;
            white-space: nowrap;
        }
        .sa-status-dot { width: 5px; height: 5px; border-radius: 50%; }
        .sa-status-badge.green { background: var(--green-50); color: var(--green-700); border-color: var(--green-200); }
        .sa-status-badge.green .sa-status-dot { background: var(--green-500); }
        .sa-status-badge.gray  { background: var(--slate-100); color: var(--slate-600); border-color: var(--slate-200); }
        .sa-status-badge.gray .sa-status-dot { background: var(--slate-400); }
        .sa-status-badge.red   { background: var(--red-50); color: var(--red-700); border-color: var(--red-200); }
        .sa-status-badge.red .sa-status-dot { background: var(--red-500); }
        body.dark-mode .sa-status-badge.green { color: #6EE7B7; }
        body.dark-mode .sa-status-badge.red   { color: #FCA5A5; }

        .sa-date-cell {
            font-size: 0.7rem;
            color: var(--text-secondary);
            font-weight: 500;
            white-space: nowrap;
        }

        /* Empty */
        .sa-empty { text-align: center; padding: 2.5rem 1rem; }
        .sa-empty-icon {
            width: 64px; height: 64px;
            margin: 0 auto 0.75rem;
            border-radius: 16px;
            background: var(--green-50);
            color: var(--primary);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            border: 1px solid var(--green-200);
        }
        body.dark-mode .sa-empty-icon { color: var(--primary-lt); }
        .sa-empty h4 { font-size: 0.92rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.3rem; }
        .sa-empty p { color: var(--text-secondary); font-size: 0.78rem; margin: 0; }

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
            .form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 767.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .sa-page-header h1 { font-size: 1.1rem; }
        }
        @media (max-width: 575.98px) {
            .sa-form-card { border-radius: 14px; }
            .sa-form-body { padding: 1rem; }
            .form-actions { flex-direction: column-reverse; }
            .form-actions .sa-btn { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <!-- Page Header -->
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-user-plus"></i> Add Employee</h1>
                    <p>Add a new employee to your pharmacy.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/employees.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Employees
                </a>
            </div>

            <!-- Errors -->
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

            <!-- FORM — CARD MOJA TU -->
            <form method="post" novalidate id="employeeForm">
                <?= csrf_field() ?>

                <div class="sa-form-card">
                    <div class="sa-form-header">
                        <div class="sa-form-header-icon"><i class="fas fa-user-plus"></i></div>
                        <div>
                            <h3>Employee Information</h3>
                            <p>Add a new employee — ataanza kazi kama mfanyakazi wa pharmacy.</p>
                        </div>
                    </div>

                    <div class="sa-form-body">

                        <!-- Role info banner -->
                        <div class="role-info-banner">
                            <i class="fas fa-info-circle"></i>
                            <span>
                                Employee atakuwa na role ya <strong><?= e($employee_role_name) ?></strong> —
                                anauza na anapokea hela. Hakuna role nyingine ya kuongeza.
                            </span>
                        </div>

                        <div class="form-grid">

                            <div class="form-field">
                                <label for="full_name">
                                    <i class="fas fa-user"></i>
                                    Full Name <span class="required">*</span>
                                </label>
                                <input type="text" id="full_name" name="full_name" class="form-input"
                                       placeholder="e.g., John Doe"
                                       value="<?= e($old['full_name']) ?>"
                                       required autofocus>
                            </div>

                            <div class="form-field">
                                <label for="username">
                                    <i class="fas fa-at"></i>
                                    Username <span class="required">*</span>
                                </label>
                                <input type="text" id="username" name="username" class="form-input"
                                       placeholder="e.g., john_doe"
                                       value="<?= e($old['username']) ?>"
                                       pattern="[a-zA-Z0-9_]+"
                                       autocomplete="off"
                                       required>
                                <span class="form-help">Letters, numbers, underscores. Min 3 chars.</span>
                            </div>

                            <div class="form-field">
                                <label for="email">
                                    <i class="fas fa-envelope"></i>
                                    Email <span class="required">*</span>
                                </label>
                                <input type="email" id="email" name="email" class="form-input"
                                       placeholder="e.g., john@pharmacy.co.tz"
                                       value="<?= e($old['email']) ?>"
                                       required>
                            </div>

                            <div class="form-field">
                                <label for="phone">
                                    <i class="fas fa-phone"></i>
                                    Phone <span class="required">*</span>
                                </label>
                                <input type="tel" id="phone" name="phone" class="form-input"
                                       placeholder="e.g., +255712345678"
                                       value="<?= e($old['phone']) ?>"
                                       required>
                            </div>

                            <div class="form-field">
                                <label for="branch_id">
                                    <i class="fas fa-code-branch"></i>
                                    Branch (optional)
                                </label>
                                <select id="branch_id" name="branch_id" class="form-select">
                                    <option value="">— All branches (HQ) —</option>
                                    <?php foreach ($branches as $b): ?>
                                        <option value="<?= (int)$b['id'] ?>" <?= $old['branch_id'] == $b['id'] ? 'selected' : '' ?>>
                                            <?= e($b['branch_name']) ?> (<?= e($b['branch_code']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="form-help">Acha wazi kama employee anafanya kazi HQ.</span>
                            </div>

                            <div class="form-field">
                                <label for="status">
                                    <i class="fas fa-toggle-on"></i>
                                    Status
                                </label>
                                <select id="status" name="status" class="form-select">
                                    <option value="active"   <?= $old['status'] === 'active'   ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $old['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    <option value="suspended"<?= $old['status'] === 'suspended'? 'selected' : '' ?>>Suspended</option>
                                </select>
                            </div>

                            <div class="form-field">
                                <label for="password">
                                    <i class="fas fa-lock"></i>
                                    Password <span class="required">*</span>
                                </label>
                                <div class="password-wrap">
                                    <input type="password" id="password" name="password" class="form-input"
                                           placeholder="Enter password"
                                           minlength="6"
                                           autocomplete="new-password"
                                           required>
                                    <button type="button" class="password-toggle" onclick="togglePwd('password', 'toggleIcon1')">
                                        <i class="fas fa-eye" id="toggleIcon1"></i>
                                    </button>
                                </div>
                                <span class="form-help">Minimum 6 characters.</span>
                            </div>

                            <div class="form-field">
                                <label for="password_confirm">
                                    <i class="fas fa-lock"></i>
                                    Confirm Password <span class="required">*</span>
                                </label>
                                <div class="password-wrap">
                                    <input type="password" id="password_confirm" name="password_confirm" class="form-input"
                                           placeholder="Re-enter password"
                                           minlength="6"
                                           autocomplete="new-password"
                                           required>
                                    <button type="button" class="password-toggle" onclick="togglePwd('password_confirm', 'toggleIcon2')">
                                        <i class="fas fa-eye" id="toggleIcon2"></i>
                                    </button>
                                </div>
                                <span class="form-help">Must match the password above.</span>
                            </div>

                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="<?= APP_URL ?>/admin/employees.php" class="sa-btn sa-btn-ghost">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="sa-btn sa-btn-primary">
                            <i class="fas fa-save"></i> Save Employee
                        </button>
                    </div>
                </div>

            </form>

            <!-- ============================================================
                 TABLE — Existing Employees (font ndogo)
                 ============================================================ -->
            <div class="sa-card">
                <div class="sa-table-header">
                    <div class="sa-table-title">
                        <div class="sa-table-title-icon"><i class="fas fa-users"></i></div>
                        <div>
                            <h3>Existing Employees</h3>
                            <p><?= number_format(count($employees)) ?> employees</p>
                        </div>
                    </div>
                </div>

                <?php if (empty($employees)): ?>
                    <div class="sa-empty">
                        <div class="sa-empty-icon"><i class="fas fa-users"></i></div>
                        <h4>No employees yet</h4>
                        <p>Add your first employee using the form above.</p>
                    </div>
                <?php else: ?>
                    <div class="sa-table-wrap">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th>Employee</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Branch</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($employees as $i => $e):
                                    $status = $e['status'] ?? 'active';
                                    $status_class = [
                                        'active'    => 'green',
                                        'inactive'  => 'gray',
                                        'suspended' => 'red',
                                    ][$status] ?? 'gray';

                                    $role_code = $e['role_code'] ?? '';
                                    $role_class = [
                                        'cashier'         => 'green',
                                        'store_keeper'    => 'amber',
                                        'accountant'      => 'blue',
                                        'branch_manager'  => 'purple',
                                        'pharmacy_admin'  => 'purple',
                                        'pharmacy_owner'  => 'green',
                                    ][$role_code] ?? 'gray';

                                    $initial = strtoupper(substr($e['full_name'], 0, 1));
                                ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.7rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="sa-user-cell">
                                                <div class="sa-user-cell-avatar"><?= $initial ?></div>
                                                <div class="sa-user-cell-info">
                                                    <strong><?= e($e['full_name']) ?></strong>
                                                    <?php if (!empty($e['phone'])): ?>
                                                        <small><?= e($e['phone']) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <code style="font-size:0.72rem;background:var(--slate-100);padding:0.1rem 0.35rem;border-radius:4px;"><?= e($e['username']) ?></code>
                                        </td>
                                        <td style="font-size:0.75rem;color:var(--text-secondary);"><?= e($e['email']) ?></td>
                                        <td>
                                            <span class="sa-role-badge <?= $role_class ?>">
                                                <?= e($e['role_name'] ?? '—') ?>
                                            </span>
                                        </td>
                                        <td style="font-size:0.75rem;color:var(--text-secondary);">
                                            <?= e($e['branch_name'] ?: '—') ?>
                                        </td>
                                        <td>
                                            <span class="sa-status-badge <?= $status_class ?>">
                                                <span class="sa-status-dot"></span>
                                                <?= e(ucfirst($status)) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="sa-date-cell"><?= date('d M Y', strtotime($e['created_at'])) ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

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

        // Password toggle
        function togglePwd(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>

</body>
</html>