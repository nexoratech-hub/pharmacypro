<?php
// ================================================================
// FILE: admin/employees.php
// Employees Management — TABLE SAWA NA PRODUCTS/INVENTORY/DEBTS
// ✅ Green header + green border kwa kila row
// ✅ Stats cards — green
// ✅ Search + filters + dark mode
// ✅ Actions: view, edit, delete (modal), toggle status
// ✅ FIX: pharmacy_id qualified na u. (users)
// ✅ Responsive
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Employees';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy_code = $current_user['pharmacy_code'] ?? 'PHARM';
$errors = [];

// ── Filters ────────────────────────────────────────────────
$search_filter = trim($_GET['search'] ?? '');
$role_filter   = $_GET['role'] ?? '';
$status_filter = $_GET['status'] ?? '';

// ✅ QUALIFIED: u.pharmacy_id (users) — kwa sababu branches pia ina pharmacy_id
$where = ['u.pharmacy_id = ?'];
$params = [$pharmacy_id];

if ($search_filter !== '') {
    $where[] = "(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like = '%' . $search_filter . '%';
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($role_filter !== '') {
    $where[] = "u.role_id = ?";
    $params[] = $role_filter;
}
if ($status_filter !== '') {
    $where[] = "u.status = ?";
    $params[] = $status_filter;
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

// ── Fetch employees (exclude owner) ────────────────────────
$employees = DB::all("
    SELECT u.*, r.role_name, r.role_code, b.branch_name, b.branch_code
    FROM users u
    LEFT JOIN roles r ON r.id = u.role_id
    LEFT JOIN branches b ON b.id = u.branch_id
    $where_sql AND u.role_id NOT IN (2, 3)
    ORDER BY u.created_at DESC
    LIMIT 500
", $params);

// ── Fetch roles (for filter) ───────────────────────────────
$roles = DB::all("SELECT * FROM roles WHERE level = 'employee' ORDER BY role_name ASC");

// ── Stats ──────────────────────────────────────────────────
$all_employees = DB::all("SELECT * FROM users WHERE pharmacy_id = ? AND role_id NOT IN (2, 3)", [$pharmacy_id]);
$total_employees = count($all_employees);
$active_count = 0;
$inactive_count = 0;
$suspended_count = 0;
$role_counts = [];

foreach ($all_employees as $e) {
    if ($e['status'] === 'active') $active_count++;
    elseif ($e['status'] === 'inactive') $inactive_count++;
    elseif ($e['status'] === 'suspended') $suspended_count++;

    $role_counts[$e['role_id']] = ($role_counts[$e['role_id']] ?? 0) + 1;
}

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid.';
    } else {
        $action = post('action', '');

        // DELETE
        if ($action === 'delete') {
            $id = (int) post('id', 0);
            if ($id > 0) {
                try {
                    $emp = DB::one("SELECT id, role_id FROM users WHERE id = ? AND pharmacy_id = ?", [$id, $pharmacy_id]);
                    if ($emp) {
                        if (in_array((int)$emp['role_id'], [2, 3])) {
                            $errors[] = 'Cannot delete owner or admin.';
                        } else {
                            DB::run("DELETE FROM users WHERE id = ? AND pharmacy_id = ?", [$id, $pharmacy_id]);
                            $_SESSION['flash_success'] = 'Employee deleted successfully.';
                            redirect(APP_URL . '/admin/employees.php');
                        }
                    } else {
                        $errors[] = 'Employee not found.';
                    }
                } catch (Exception $e) {
                    error_log("Delete employee error: " . $e->getMessage());
                    $errors[] = 'Failed to delete employee.';
                }
            }
        }

        // TOGGLE STATUS
        if ($action === 'toggle_status') {
            $id = (int) post('id', 0);
            if ($id > 0) {
                try {
                    $emp = DB::one("SELECT id, status, role_id FROM users WHERE id = ? AND pharmacy_id = ?", [$id, $pharmacy_id]);
                    if ($emp) {
                        if (in_array((int)$emp['role_id'], [2, 3])) {
                            $errors[] = 'Cannot change status for owner or admin.';
                        } else {
                            $new_status = $emp['status'] === 'active' ? 'inactive' : 'active';
                            DB::run("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ? AND pharmacy_id = ?", [$new_status, $id, $pharmacy_id]);
                            $_SESSION['flash_success'] = "Employee status updated to {$new_status}.";
                            redirect(APP_URL . '/admin/employees.php');
                        }
                    } else {
                        $errors[] = 'Employee not found.';
                    }
                } catch (Exception $e) {
                    error_log("Toggle status error: " . $e->getMessage());
                    $errors[] = 'Failed to update status.';
                }
            }
        }
    }
}

// ── Role badges ────────────────────────────────────────────
$role_colors = [
    'cashier'        => 'blue',
    'store_keeper'   => 'green',
    'accountant'     => 'amber',
    'branch_manager' => 'purple',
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
            --row-green-border: #05472A;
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
            --row-green-border: #10B981;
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
        .sa-content { padding:1.75rem; max-width:1600px; margin:0 auto; width:100%; }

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
        .sa-btn-danger { background:#EF4444; color:#fff; }
        .sa-btn-danger:hover { background:#DC2626; color:#fff; }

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

        /* STATS CARDS — GREEN */
        .sa-stats-mini {
            display:grid; grid-template-columns:repeat(4, 1fr);
            gap:0.75rem; margin-bottom:1.5rem;
        }
        @media (max-width:1199.98px) {
            .sa-stats-mini { grid-template-columns:repeat(2, 1fr); }
        }
        @media (max-width:575.98px) {
            .sa-stats-mini { grid-template-columns:1fr; }
        }
        .sa-mini-card {
            background:var(--bg-card);
            border-radius:14px;
            padding:0.95rem 1rem;
            border:1px solid var(--border-color);
            display:flex;
            flex-direction:column;
            align-items:flex-start;
            gap:0.4rem;
            transition:all 0.25s ease;
            box-shadow:var(--card-shadow);
            min-width:0;
            overflow:hidden;
        }
        .sa-mini-card:hover {
            transform:translateY(-3px);
            box-shadow:0 8px 24px rgba(15,23,42,0.1);
            border-color:var(--green-200);
        }
        body.dark-mode .sa-mini-card:hover { box-shadow:0 8px 24px rgba(0,0,0,0.4); }
        .sa-mini-icon {
            width:32px; height:32px; border-radius:9px;
            display:flex; align-items:center; justify-content:center;
            font-size:0.85rem; flex-shrink:0;
            background:var(--green-50);
            color:var(--primary);
        }
        .sa-mini-icon.amber { background:var(--green-100); color:var(--green-700); }
        .sa-mini-icon.red   { background:var(--green-200); color:var(--primary-dk); }
        .sa-mini-icon.blue  { background:var(--green-50); color:var(--primary); }
        body.dark-mode .sa-mini-icon,
        body.dark-mode .sa-mini-icon.amber,
        body.dark-mode .sa-mini-icon.red,
        body.dark-mode .sa-mini-icon.blue { color:#6EE7B7; }

        .sa-mini-value {
            font-size:1.05rem;
            font-weight:800;
            color:var(--text-primary);
            line-height:1.15;
            letter-spacing:-0.02em;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            font-variant-numeric:tabular-nums;
            max-width:100%;
            width:100%;
        }
        .sa-mini-label {
            font-size:0.66rem;
            color:var(--text-secondary);
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:0.03em;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            max-width:100%;
        }

        /* TOOLBAR */
        .sa-toolbar {
            display:flex;
            align-items:center;
            gap:0.5rem;
            flex-wrap:wrap;
            padding:0.85rem 1rem;
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:14px;
            margin-bottom:1.25rem;
            box-shadow:var(--card-shadow);
        }
        .sa-filter-select,
        .sa-filter-input {
            height:38px;
            border-radius:10px;
            border:1px solid var(--border-color);
            background:var(--slate-50);
            color:var(--text-primary);
            font-size:0.82rem;
            padding:0 12px;
            outline:none;
            font-family:inherit;
            transition:all 0.2s ease;
        }
        .sa-filter-select { min-width:130px; }
        .sa-filter-input { min-width:200px; flex:1; max-width:300px; }
        .sa-filter-input::placeholder { color:var(--text-muted); }
        .sa-filter-input:focus,
        .sa-filter-select:focus {
            background:var(--bg-card);
            border-color:var(--primary);
            box-shadow:0 0 0 3px rgba(5,71,42,0.1);
        }
        body.dark-mode .sa-filter-input:focus,
        body.dark-mode .sa-filter-select:focus {
            border-color:var(--primary-lt);
            box-shadow:0 0 0 3px rgba(16,185,129,0.15);
        }
        .sa-filter-btn {
            height:38px;
            padding:0 0.85rem;
            border-radius:10px;
            border:1px solid var(--border-color);
            background:var(--bg-card);
            color:var(--text-primary);
            font-size:0.82rem;
            font-weight:600;
            cursor:pointer;
            display:inline-flex;
            align-items:center;
            gap:0.35rem;
            transition:all 0.2s ease;
            text-decoration:none;
            font-family:inherit;
            white-space:nowrap;
        }
        .sa-filter-btn:hover {
            background:var(--green-50);
            border-color:var(--green-300);
            color:var(--green-700);
        }

        /* TABLE CARD */
        .sa-card {
            background:var(--bg-card);
            border-radius:18px;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            overflow:hidden;
            width:100%;
            max-width:100%;
            margin-bottom:1.5rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }

        .sa-table-header {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            flex-wrap:wrap;
            padding:0.9rem 1.15rem;
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
        }
        .sa-table-title {
            display:flex;
            align-items:center;
            gap:0.7rem;
            min-width:0;
        }
        .sa-table-title-icon {
            width:36px; height:36px;
            border-radius:9px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.92rem;
            flex-shrink:0;
        }
        .sa-table-title h3 {
            font-size:0.95rem;
            font-weight:700;
            color:#fff;
            margin:0;
        }
        .sa-table-title p {
            font-size:0.72rem;
            color:rgba(255,255,255,0.85);
            margin:1px 0 0;
        }

        .sa-scroll-group {
            display:flex;
            align-items:center;
            gap:0.35rem;
            flex-shrink:0;
        }
        .sa-scroll-btn {
            width:36px; height:36px;
            border-radius:9px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            color:#fff;
            font-size:0.8rem;
            cursor:pointer;
            display:flex;
            align-items:center;
            justify-content:center;
            transition:all 0.2s ease;
            flex-shrink:0;
        }
        .sa-scroll-btn:hover {
            background:rgba(255,255,255,0.35);
            border-color:rgba(255,255,255,0.6);
            transform:scale(1.05);
        }

        .sa-table-wrap {
            overflow-x:auto;
            width:100%;
            max-width:100%;
            -webkit-overflow-scrolling:touch;
            scroll-behavior:smooth;
        }
        .sa-table-wrap::-webkit-scrollbar { height:8px; }
        .sa-table-wrap::-webkit-scrollbar-track { background:var(--slate-100); }
        .sa-table-wrap::-webkit-scrollbar-thumb {
            background:var(--green-500); border-radius:4px;
        }

        .sa-table {
            width:100%;
            border-collapse:separate;
            border-spacing:0;
            font-size:0.88rem;
            min-width:1100px;
        }
        .sa-table thead {
            background:var(--slate-50);
            position:sticky;
            top:0;
            z-index:2;
        }
        .sa-table th {
            text-align:left;
            padding:0.85rem 1rem;
            font-size:0.7rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.06em;
            color:var(--text-secondary);
            border-bottom:2px solid var(--row-green-border);
            white-space:nowrap;
            background:var(--slate-50);
        }
        body.dark-mode .sa-table th {
            background:#0F172A;
            color:#94A3B8;
        }

        .sa-table td {
            padding:1.15rem 1rem;
            vertical-align:middle;
        }
        .sa-table tbody tr {
            transition:all 0.2s ease;
            position:relative;
        }

        /* KILA ROW — GREEN BORDER */
        .sa-table tbody tr td {
            border-top: 1px solid rgba(5, 71, 42, 0.3);
            border-bottom: 1px solid rgba(5, 71, 42, 0.3);
        }
        .sa-table tbody tr td:first-child {
            border-left: 4px solid #05472A;
        }
        .sa-table tbody tr td:last-child {
            border-right: 1px solid rgba(5, 71, 42, 0.3);
        }
        .sa-table tbody tr:hover td {
            border-top-color: #10B981;
            border-bottom-color: #10B981;
        }
        .sa-table tbody tr:hover td:first-child {
            border-left-color: #10B981;
        }
        .sa-table tbody tr:hover td:last-child {
            border-right-color: #10B981;
        }
        body.dark-mode .sa-table tbody tr td {
            border-top-color: rgba(16, 185, 129, 0.25);
            border-bottom-color: rgba(16, 185, 129, 0.25);
        }
        body.dark-mode .sa-table tbody tr td:first-child {
            border-left-color: #10B981;
        }
        body.dark-mode .sa-table tbody tr td:last-child {
            border-right-color: rgba(16, 185, 129, 0.25);
        }
        body.dark-mode .sa-table tbody tr:hover td {
            border-top-color: #6EE7B7;
            border-bottom-color: #6EE7B7;
        }
        body.dark-mode .sa-table tbody tr:hover td:first-child {
            border-left-color: #6EE7B7;
        }

        /* Employee cell */
        .employee-cell {
            display:flex;
            align-items:center;
            gap:0.75rem;
            min-width:220px;
        }
        .employee-avatar {
            width:44px; height:44px;
            border-radius:50%;
            background:linear-gradient(135deg, #05472A, #10B981);
            color:#fff;
            display:flex;
            align-items:center;
            justify-content:center;
            font-weight:800;
            font-size:0.95rem;
            flex-shrink:0;
            box-shadow:0 3px 10px rgba(5,71,42,0.3);
            position:relative;
        }
        .employee-avatar::after {
            content:'';
            position:absolute;
            bottom:0; right:0;
            width:12px; height:12px;
            border-radius:50%;
            border:2px solid var(--bg-card);
            background:#94A3B8;
        }
        .employee-avatar.online::after { background:#10B981; }
        .employee-avatar.offline::after { background:#94A3B8; }
        body.dark-mode .employee-avatar::after { border-color:#1E293B; }

        .employee-info { min-width:0; flex:1; }
        .employee-info strong {
            display:block;
            font-size:0.88rem;
            color:var(--text-primary);
            font-weight:700;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .employee-info small {
            font-size:0.72rem;
            color:var(--text-secondary);
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            display:flex;
            align-items:center;
            gap:0.3rem;
        }

        .contact-cell {
            display:flex;
            flex-direction:column;
            gap:0.2rem;
            font-size:0.78rem;
            color:var(--text-secondary);
            min-width:180px;
        }
        .contact-cell > div {
            display:flex;
            align-items:center;
            gap:0.35rem;
        }
        .contact-cell i {
            color:var(--text-muted);
            font-size:0.7rem;
            width:12px;
        }

        .role-badge {
            display:inline-flex;
            align-items:center;
            gap:0.35rem;
            padding:0.28rem 0.65rem;
            border-radius:16px;
            font-size:0.72rem;
            font-weight:700;
            white-space:nowrap;
            border:1px solid transparent;
        }
        .role-badge i { font-size:0.65rem; }
        .role-badge.blue   { background:var(--green-50);  color:var(--primary-dk); border-color:var(--green-200); }
        .role-badge.green  { background:var(--green-50);  color:var(--green-700); border-color:var(--green-200); }
        .role-badge.amber  { background:var(--amber-50);  color:var(--amber-700); border-color:#FDE68A; }
        .role-badge.purple { background:var(--purple-50); color:var(--purple-600); border-color:#DDD6FE; }
        .role-badge.gray   { background:var(--slate-100); color:var(--slate-600); border-color:var(--slate-200); }
        body.dark-mode .role-badge.blue   { background:rgba(16,185,129,0.15); color:#6EE7B7; border-color:rgba(16,185,129,0.3); }
        body.dark-mode .role-badge.green  { background:rgba(16,185,129,0.15); color:#6EE7B7; border-color:rgba(16,185,129,0.3); }
        body.dark-mode .role-badge.amber  { background:rgba(245,158,11,0.15); color:#FBBF24; border-color:rgba(245,158,11,0.3); }
        body.dark-mode .role-badge.purple { background:rgba(124,58,237,0.15); color:#A78BFA; border-color:rgba(124,58,237,0.3); }
        body.dark-mode .role-badge.gray   { background:#334155; color:#CBD5E1; border-color:#475569; }

        .branch-cell {
            font-size:0.78rem;
            color:var(--text-secondary);
            display:flex;
            flex-direction:column;
            gap:0.15rem;
            white-space:nowrap;
        }
        .branch-cell strong {
            color:var(--text-primary);
            font-weight:700;
            font-size:0.82rem;
        }
        .branch-cell small {
            font-family:'Courier New', monospace;
            font-size:0.7rem;
            color:var(--text-muted);
        }

        .status-badge {
            display:inline-flex;
            align-items:center;
            gap:0.35rem;
            padding:0.28rem 0.65rem;
            border-radius:16px;
            font-size:0.72rem;
            font-weight:700;
            border:1px solid transparent;
            white-space:nowrap;
        }
        .status-badge.active    { background:var(--green-50); color:var(--green-700); border-color:var(--green-200); }
        .status-badge.inactive  { background:var(--slate-100); color:var(--slate-600); border-color:var(--slate-200); }
        .status-badge.suspended { background:var(--red-50); color:var(--red-600); border-color:var(--red-200); }
        .status-badge .dot { width:6px; height:6px; border-radius:50%; }
        .status-badge.active .dot    { background:#10B981; }
        .status-badge.inactive .dot  { background:#94A3B8; }
        .status-badge.suspended .dot { background:#EF4444; }
        body.dark-mode .status-badge.active    { color:#6EE7B7; }
        body.dark-mode .status-badge.inactive  { color:#CBD5E1; }
        body.dark-mode .status-badge.suspended { color:#FCA5A5; }

        .online-badge {
            display:inline-flex;
            align-items:center;
            gap:0.3rem;
            font-size:0.7rem;
            font-weight:700;
        }
        .online-badge.online  { color:var(--green-700); }
        .online-badge.offline { color:var(--text-muted); }
        body.dark-mode .online-badge.online { color:#6EE7B7; }
        .online-badge .dot {
            width:7px; height:7px; border-radius:50%;
        }
        .online-badge.online .dot  { background:#10B981; animation:pulseDot 2s infinite; }
        .online-badge.offline .dot { background:#94A3B8; }
        @keyframes pulseDot {
            0%, 100% { transform:scale(1); opacity:1; }
            50%      { transform:scale(1.3); opacity:0.6; }
        }

        .sa-actions {
            display:flex;
            gap:0.4rem;
            align-items:center;
            justify-content:flex-end;
        }
        .sa-action-btn {
            position:relative;
            width:36px;
            height:36px;
            border-radius:10px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.82rem;
            text-decoration:none;
            border:none;
            cursor:pointer;
            transition:all 0.22s ease;
            color:#fff;
        }
        .sa-action-btn::after {
            content:attr(title);
            position:absolute;
            bottom:120%;
            left:50%;
            transform:translateX(-50%) translateY(4px);
            background:#1E293B;
            color:#fff;
            font-size:0.7rem;
            font-weight:600;
            padding:0.3rem 0.55rem;
            border-radius:6px;
            white-space:nowrap;
            opacity:0;
            pointer-events:none;
            transition:all 0.2s ease;
            z-index:10;
        }
        .sa-action-btn:hover::after { opacity:1; transform:translateX(-50%) translateY(0); }
        .sa-action-btn.view   { background:#05472A; color:#fff; }
        .sa-action-btn.view:hover { background:#043D24; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(5,71,42,0.5); }
        .sa-action-btn.edit   { background:#F59E0B; color:#fff; }
        .sa-action-btn.edit:hover { background:#D97706; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(245,158,11,0.5); }
        .sa-action-btn.delete { background:#EF4444; color:#fff; }
        .sa-action-btn.delete:hover { background:#DC2626; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(239,68,68,0.5); }
        .sa-action-btn.toggle { background:#10B981; color:#fff; }
        .sa-action-btn.toggle:hover { background:#059669; transform:translateY(-2px); box-shadow:0 6px 15px -3px rgba(16,185,129,0.5); }

        mark.highlight {
            background:#FEF08A;
            color:#713F12;
            padding:0.05rem 0.15rem;
            border-radius:3px;
            font-weight:800;
        }
        body.dark-mode mark.highlight {
            background:#FACC15;
            color:#1E293B;
        }

        .sa-empty {
            text-align:center;
            padding:4rem 2rem;
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:16px;
        }
        .sa-empty-icon {
            width:80px; height:80px; margin:0 auto 1rem; border-radius:22px;
            background:var(--green-50); color:var(--primary);
            display:flex; align-items:center; justify-content:center; font-size:2rem;
        }
        body.dark-mode .sa-empty-icon { color:var(--primary-lt); }
        .sa-empty h4 { font-size:1.1rem; font-weight:800; color:var(--text-primary); margin-bottom:0.5rem; }
        .sa-empty p { color:var(--text-secondary); font-size:0.9rem; margin-bottom:1.5rem; }

        /* DELETE MODAL */
        .sa-modal-backdrop {
            position:fixed; inset:0; background:rgba(15,23,42,0.55);
            backdrop-filter:blur(4px); z-index:2000; display:none;
            align-items:center; justify-content:center; padding:1rem;
        }
        .sa-modal-backdrop.active { display:flex; }
        .sa-modal {
            background:var(--bg-card); border-radius:18px; width:100%; max-width:460px;
            box-shadow:0 25px 50px -12px rgba(0,0,0,0.4);
            animation:modalIn 0.3s cubic-bezier(0.16,1,0.3,1);
            overflow:hidden;
        }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.95) translateY(20px); }
            to   { opacity:1; transform:scale(1) translateY(0); }
        }
        .sa-modal-header {
            padding:1.15rem 1.35rem;
            background:linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
            color:#fff;
            display:flex; align-items:center; justify-content:space-between; gap:1rem;
        }
        .sa-modal-header h3 {
            font-size:1.05rem; font-weight:700; margin:0;
            display:flex; align-items:center; gap:0.5rem;
        }
        .sa-modal-close {
            background:rgba(255,255,255,0.2); border:1px solid rgba(255,255,255,0.3);
            width:30px; height:30px; border-radius:8px; color:#fff;
            cursor:pointer; display:flex; align-items:center; justify-content:center;
            transition:all 0.2s ease;
        }
        .sa-modal-close:hover { background:rgba(255,255,255,0.3); }
        .sa-modal-body { padding:1.35rem; text-align:center; }
        .delete-confirm-icon {
            width:64px; height:64px; border-radius:50%;
            background:var(--red-50); color:var(--red-600);
            display:flex; align-items:center; justify-content:center;
            font-size:1.8rem; margin:0 auto 1rem;
            animation:pulseIcon 1.5s ease-in-out infinite;
        }
        body.dark-mode .delete-confirm-icon { color:#FCA5A5; }
        @keyframes pulseIcon {
            0%, 100% { transform:scale(1); box-shadow:0 0 0 0 rgba(239,68,68,0.4); }
            50%      { transform:scale(1.05); box-shadow:0 0 0 12px rgba(239,68,68,0); }
        }
        .delete-confirm-title {
            font-size:1.05rem; font-weight:800; color:var(--text-primary); margin-bottom:0.5rem;
        }
        .delete-confirm-text {
            font-size:0.85rem; color:var(--text-secondary); line-height:1.5;
        }
        .delete-confirm-text strong { color:var(--red-600); font-weight:700; }
        body.dark-mode .delete-confirm-text strong { color:#FCA5A5; }
        .delete-confirm-warning {
            margin-top:1rem; padding:0.65rem 0.85rem;
            background:var(--amber-50); border-left:3px solid var(--amber-500);
            border-radius:8px; font-size:0.78rem; color:var(--amber-700);
            text-align:left;
        }
        body.dark-mode .delete-confirm-warning { color:#FBBF24; }
        .sa-modal-footer {
            padding:0.9rem 1.35rem; border-top:1px solid var(--border-color);
            background:var(--slate-50); display:flex; justify-content:flex-end; gap:0.6rem;
        }
        body.dark-mode .sa-modal-footer { background:#0F172A; }

        @media (max-width:1199.98px) {
            .sa-stats-mini { grid-template-columns:repeat(2,1fr); }
        }
        @media (max-width:991.98px) {
            .sa-content { padding:1.25rem; }
        }
        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.35rem; }
            .sa-table-header { flex-direction:column; align-items:stretch; }
            .sa-scroll-group { justify-content:flex-end; }
        }
        @media (max-width:575.98px) {
            .sa-stats-mini { grid-template-columns:1fr; }
            .sa-mini-card { padding:0.75rem 0.85rem; }
            .sa-mini-value { font-size:0.95rem; }
            .sa-mini-label { font-size:0.6rem; }
            .sa-action-btn::after { display:none; }
            .sa-toolbar { padding:0.65rem; }
            .sa-filter-input { min-width:0; max-width:none; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-users"></i> Employees</h1>
                    <p>Manage pharmacy employees — cashiers, store keepers, accountants.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/employee-add.php" class="sa-btn sa-btn-primary">
                    <i class="fas fa-plus"></i> Add Employee
                </a>
            </div>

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
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- STATS -->
            <div class="sa-stats-mini">
                <div class="sa-mini-card">
                    <div class="sa-mini-icon blue"><i class="fas fa-users"></i></div>
                    <div class="sa-mini-value"><?= number_format($total_employees) ?></div>
                    <div class="sa-mini-label">Total Employees</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon"><i class="fas fa-circle-check"></i></div>
                    <div class="sa-mini-value"><?= number_format($active_count) ?></div>
                    <div class="sa-mini-label">Active</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon amber"><i class="fas fa-pause-circle"></i></div>
                    <div class="sa-mini-value"><?= number_format($inactive_count) ?></div>
                    <div class="sa-mini-label">Inactive</div>
                </div>
                <div class="sa-mini-card">
                    <div class="sa-mini-icon red"><i class="fas fa-ban"></i></div>
                    <div class="sa-mini-value"><?= number_format($suspended_count) ?></div>
                    <div class="sa-mini-label">Suspended</div>
                </div>
            </div>

            <!-- TOOLBAR -->
            <form method="get" class="sa-toolbar">
                <select name="role" class="sa-filter-select" onchange="this.form.submit()">
                    <option value="">All Roles</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int)$r['id'] ?>" <?= (string)$role_filter === (string)$r['id'] ? 'selected' : '' ?>>
                            <?= e($r['role_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="status" class="sa-filter-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="active"    <?= $status_filter === 'active'    ? 'selected' : '' ?>>Active</option>
                    <option value="inactive"  <?= $status_filter === 'inactive'  ? 'selected' : '' ?>>Inactive</option>
                    <option value="suspended" <?= $status_filter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                </select>
                <input type="text" name="search" id="searchInput" class="sa-filter-input"
                       placeholder="Search name, username, email, phone..."
                       value="<?= e($search_filter) ?>"
                       autocomplete="off">
                <button type="submit" class="sa-filter-btn">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if ($search_filter || $role_filter || $status_filter): ?>
                    <a href="<?= APP_URL ?>/admin/employees.php" class="sa-filter-btn">
                        <i class="fas fa-times"></i> Clear
                    </a>
                <?php endif; ?>
            </form>

            <!-- TABLE -->
            <?php if (empty($employees)): ?>
                <div class="sa-empty">
                    <div class="sa-empty-icon"><i class="fas fa-users"></i></div>
                    <h4>No employees yet</h4>
                    <p>Start by adding your first employee — cashier, store keeper, or accountant.</p>
                    <a href="<?= APP_URL ?>/admin/employee-add.php" class="sa-btn sa-btn-primary">
                        <i class="fas fa-plus"></i> Add First Employee
                    </a>
                </div>
            <?php else: ?>
                <div class="sa-card">
                    <div class="sa-table-header">
                        <div class="sa-table-title">
                            <div class="sa-table-title-icon"><i class="fas fa-users"></i></div>
                            <div>
                                <h3>All Employees</h3>
                                <p><span id="employeeCount"><?= number_format(count($employees)) ?></span> employee<?= count($employees) !== 1 ? 's' : '' ?> found</p>
                            </div>
                        </div>
                        <div class="sa-scroll-group" title="Scroll table left/right">
                            <button type="button" class="sa-scroll-btn" onclick="scrollTable(-300)" title="Scroll left">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <button type="button" class="sa-scroll-btn" onclick="scrollTable(300)" title="Scroll right">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>

                    <div class="sa-table-wrap" id="tableWrap">
                        <table class="sa-table" id="employeesTable">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Employee</th>
                                    <th>Contact</th>
                                    <th>Role</th>
                                    <th>Branch</th>
                                    <th>Status</th>
                                    <th>Last Login</th>
                                    <th style="width:170px;text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="employeesBody">
                                <?php foreach ($employees as $i => $e):
                                    $status = $e['status'] ?? 'active';
                                    $status_class = $status;
                                    $status_label = ucfirst($status);

                                    $is_online = !empty($e['is_online']);
                                    $last_online = $e['last_online'] ?? $e['last_login_at'] ?? null;
                                    $is_owner_admin = in_array((int)$e['role_id'], [2, 3]);

                                    $role_code = $e['role_code'] ?? '';
                                    $role_color = $role_colors[$role_code] ?? 'gray';
                                    $role_icon_map = [
                                        'cashier'        => 'fa-cash-register',
                                        'store_keeper'   => 'fa-boxes-stacked',
                                        'accountant'     => 'fa-calculator',
                                        'branch_manager' => 'fa-user-tie',
                                    ];
                                    $role_icon = $role_icon_map[$role_code] ?? 'fa-user';

                                    $initial = strtoupper(substr($e['full_name'] ?? 'E', 0, 1));
                                ?>
                                    <tr
                                        data-name="<?= e(strtolower($e['full_name'] ?? '')) ?>"
                                        data-username="<?= e(strtolower($e['username'] ?? '')) ?>"
                                        data-email="<?= e(strtolower($e['email'] ?? '')) ?>"
                                        data-phone="<?= e(strtolower($e['phone'] ?? '')) ?>"
                                        data-role="<?= e(strtolower($e['role_name'] ?? '')) ?>"
                                        data-status="<?= e(strtolower($status)) ?>">
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="employee-cell">
                                                <div class="employee-avatar <?= $is_online ? 'online' : 'offline' ?>">
                                                    <?= $initial ?>
                                                </div>
                                                <div class="employee-info">
                                                    <strong class="emp-name" data-original="<?= e($e['full_name'] ?? '') ?>"><?= e($e['full_name'] ?? '—') ?></strong>
                                                    <small>
                                                        <i class="fas fa-user"></i>
                                                        <span class="emp-username" data-original="<?= e($e['username'] ?? '') ?>"><?= e($e['username'] ?? '—') ?></span>
                                                    </small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="contact-cell">
                                                <div>
                                                    <i class="fas fa-envelope"></i>
                                                    <span class="emp-email" data-original="<?= e($e['email'] ?? '') ?>"><?= e($e['email'] ?? '—') ?></span>
                                                </div>
                                                <?php if (!empty($e['phone'])): ?>
                                                    <div>
                                                        <i class="fas fa-phone"></i>
                                                        <span class="emp-phone" data-original="<?= e($e['phone']) ?>"><?= e($e['phone']) ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="role-badge <?= $role_color ?>">
                                                <i class="fas <?= $role_icon ?>"></i>
                                                <?= e($e['role_name'] ?? 'Employee') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="branch-cell">
                                                <strong><?= e($e['branch_name'] ?? '—') ?></strong>
                                                <?php if (!empty($e['branch_code'])): ?>
                                                    <small><?= e($e['branch_code']) ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $status_class ?>">
                                                <span class="dot"></span>
                                                <?= e($status_label) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($is_online): ?>
                                                <span class="online-badge online">
                                                    <span class="dot"></span> Online
                                                </span>
                                            <?php else: ?>
                                                <span class="online-badge offline">
                                                    <span class="dot"></span>
                                                    <?= $last_online ? date('d M Y, H:i', strtotime($last_online)) : 'Never' ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="sa-actions">
                                                <a href="<?= APP_URL ?>/admin/employee-view.php?id=<?= (int)$e['id'] ?>"
                                                   class="sa-action-btn view" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <?php if (!$is_owner_admin): ?>
                                                    <a href="<?= APP_URL ?>/admin/employee-edit.php?id=<?= (int)$e['id'] ?>"
                                                       class="sa-action-btn edit" title="Edit">
                                                        <i class="fas fa-pen"></i>
                                                    </a>
                                                    <form method="post" style="display:inline;" onsubmit="return confirm('<?= $status === 'active' ? 'Deactivate' : 'Activate' ?> this employee?');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="toggle_status">
                                                        <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
                                                        <button type="submit" class="sa-action-btn toggle" title="<?= $status === 'active' ? 'Deactivate' : 'Activate' ?>">
                                                            <i class="fas <?= $status === 'active' ? 'fa-pause' : 'fa-play' ?>"></i>
                                                        </button>
                                                    </form>
                                                    <button type="button" class="sa-action-btn delete" title="Delete"
                                                            onclick="confirmDelete(<?= (int)$e['id'] ?>, <?= json_encode($e['full_name'] ?? '', JSON_HEX_APOS | JSON_HEX_QUOT) ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="sa-empty" id="noResultsMsg" style="display:none;">
                    <div class="sa-empty-icon"><i class="fas fa-search"></i></div>
                    <h4>No employees match your search</h4>
                    <p>Try a different search term.</p>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <!-- DELETE MODAL -->
    <div class="sa-modal-backdrop" id="deleteModal">
        <div class="sa-modal">
            <div class="sa-modal-header">
                <h3><i class="fas fa-triangle-exclamation"></i> Delete Employee</h3>
                <button type="button" class="sa-modal-close" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="sa-modal-body">
                <div class="delete-confirm-icon">
                    <i class="fas fa-trash-can"></i>
                </div>
                <div class="delete-confirm-title">Are you sure?</div>
                <div class="delete-confirm-text">
                    You are about to delete <strong id="deleteEmployeeName">—</strong> from your team.
                </div>
                <div class="delete-confirm-warning">
                    <i class="fas fa-info-circle"></i>
                    <strong>Warning:</strong> This action cannot be undone. The employee and all their data will be permanently removed.
                </div>
            </div>
            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="sa-btn sa-btn-danger" id="confirmDeleteBtn">
                    <i class="fas fa-trash-can"></i> Yes, Delete
                </button>
            </div>
        </div>
    </div>

    <form id="deleteEmployeeForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteEmployeeId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function scrollTable(delta) {
            const wrap = document.getElementById('tableWrap');
            if (wrap) wrap.scrollBy({ left: delta, behavior: 'smooth' });
        }

        function escapeHtml(s) {
            if (s === null || s === undefined) return '';
            return String(s).replace(/[&<>"']/g, c => ({
                '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
            }[c]));
        }

        function escapeRegex(str) {
            return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        function highlightText(text, query) {
            if (!query) return escapeHtml(text);
            const safe = escapeHtml(text);
            const regex = new RegExp('(' + escapeRegex(query) + ')', 'gi');
            return safe.replace(regex, '<mark class="highlight">$1</mark>');
        }

        // ============================================================
        // LIVE SEARCH
        // ============================================================
        const searchInput = document.getElementById('searchInput');
        const employeesBody = document.getElementById('employeesBody');
        const noResultsMsg = document.getElementById('noResultsMsg');
        const tableWrap = document.getElementById('tableWrap');
        const employeeCountEl = document.getElementById('employeeCount');

        function filterRows() {
            if (!searchInput || !employeesBody) return;
            const q = searchInput.value.trim().toLowerCase();
            const rows = employeesBody.querySelectorAll('tr');
            let visible = 0;

            rows.forEach(row => {
                const name = row.dataset.name || '';
                const username = row.dataset.username || '';
                const email = row.dataset.email || '';
                const phone = row.dataset.phone || '';
                const role = row.dataset.role || '';
                const status = row.dataset.status || '';

                const match = q === '' ||
                              name.includes(q) ||
                              username.includes(q) ||
                              email.includes(q) ||
                              phone.includes(q) ||
                              role.includes(q) ||
                              status.includes(q);

                row.style.display = match ? '' : 'none';
                if (match) visible++;

                const nameEl = row.querySelector('.emp-name');
                if (nameEl) {
                    const orig = nameEl.dataset.original || '';
                    nameEl.innerHTML = q ? highlightText(orig, q) : escapeHtml(orig);
                }
                const usernameEl = row.querySelector('.emp-username');
                if (usernameEl) {
                    const orig = usernameEl.dataset.original || '';
                    usernameEl.innerHTML = q ? highlightText(orig, q) : escapeHtml(orig);
                }
                const emailEl = row.querySelector('.emp-email');
                if (emailEl) {
                    const orig = emailEl.dataset.original || '';
                    emailEl.innerHTML = q ? highlightText(orig, q) : escapeHtml(orig);
                }
                const phoneEl = row.querySelector('.emp-phone');
                if (phoneEl) {
                    const orig = phoneEl.dataset.original || '';
                    phoneEl.innerHTML = q ? highlightText(orig, q) : escapeHtml(orig);
                }
            });

            if (employeeCountEl) employeeCountEl.textContent = visible;

            if (visible === 0 && q !== '') {
                if (tableWrap) tableWrap.style.display = 'none';
                if (noResultsMsg) noResultsMsg.style.display = 'block';
            } else {
                if (tableWrap) tableWrap.style.display = '';
                if (noResultsMsg) noResultsMsg.style.display = 'none';
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', filterRows);
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    this.value = '';
                    filterRows();
                }
            });
        }

        // ============================================================
        // DELETE MODAL
        // ============================================================
        let pendingDeleteId = null;

        function confirmDelete(id, name) {
            pendingDeleteId = id;
            document.getElementById('deleteEmployeeName').textContent = name;
            document.getElementById('deleteModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            document.body.style.overflow = '';
            pendingDeleteId = null;
        }
        document.getElementById('deleteModal').addEventListener('click', function(e) {
            if (e.target === this) closeDeleteModal();
        });
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (pendingDeleteId === null) return;
            document.getElementById('deleteEmployeeId').value = pendingDeleteId;
            document.getElementById('deleteEmployeeForm').submit();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeDeleteModal();
        });

        if (searchInput && searchInput.value) {
            searchInput.focus();
            searchInput.select();
        }
    </script>

</body>
</html>