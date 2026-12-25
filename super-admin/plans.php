<?php
// ================================================================
// FILE: super-admin/plans.php
// GREEN THEME (#05472A) + Dark Mode + Free Trial (0), auto-comma
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Plans';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

$errors = [];

// Billing cycle options
$billing_cycles = [
    'monthly'     => ['label' => 'Monthly',     'months' => 1],
    'quarterly'   => ['label' => '3 Months',    'months' => 3],
    'semi_annual' => ['label' => '6 Months',    'months' => 6],
    'annual'      => ['label' => 'Annual',      'months' => 12],
];

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $_SESSION['flash_error'] = 'Security token invalid.';
        redirect(APP_URL . '/super-admin/plans.php');
    }

    $action = post('action', '');

    // ---- DELETE ----
    if ($action === 'delete') {
        $id = (int) post('id', 0);
        if ($id > 0) {
            try {
                DB::run("DELETE FROM subscription_plans WHERE id = ?", [$id]);
                $_SESSION['flash_success'] = 'Plan deleted successfully.';
            } catch (Exception $e) {
                error_log("Delete plan error: " . $e->getMessage());
                $_SESSION['flash_error'] = 'Cannot delete plan — it may be used by pharmacies.';
            }
        }
        redirect(APP_URL . '/super-admin/plans.php');
    }

    // ---- ADD / EDIT ----
    $id            = (int) post('id', 0);
    $plan_name     = trim(post('plan_name', ''));
    $plan_code     = trim(post('plan_code', ''));
    $billing_cycle = post('billing_cycle', 'monthly');
    $price_raw     = post('price', '0');
    $price         = (float) str_replace([',', ' '], '', $price_raw);
    $trial_days    = (int) post('trial_days', 14);
    $grace_days    = (int) post('grace_days', 7);
    $max_employees = (int) post('max_employees', 5);
    $max_products  = (int) post('max_products', 1000);
    $max_branches  = (int) post('max_branches', 1);
    $is_active     = (int) post('is_active', 1);

    // Validation
    if ($plan_name === '') $errors[] = 'Plan name is required.';
    if ($plan_code === '') $errors[] = 'Plan code is required.';
    if ($price < 0)        $errors[] = 'Price cannot be negative.';
    if ($trial_days < 0)   $errors[] = 'Trial days cannot be negative.';
    if ($grace_days < 0)   $errors[] = 'Grace days cannot be negative.';
    if (!array_key_exists($billing_cycle, $billing_cycles)) $errors[] = 'Invalid billing cycle.';

    // Check duplicate code
    if (empty($errors)) {
        if ($id > 0) {
            $exists = DB::one("SELECT id FROM subscription_plans WHERE plan_code = ? AND id != ?", [$plan_code, $id]);
        } else {
            $exists = DB::one("SELECT id FROM subscription_plans WHERE plan_code = ?", [$plan_code]);
        }
        if ($exists) $errors[] = 'Plan code already exists.';
    }

    if (empty($errors)) {
        try {
            if ($id > 0) {
                DB::run("
                    UPDATE subscription_plans
                    SET plan_name = ?, plan_code = ?, billing_cycle = ?, price = ?,
                        trial_days = ?, grace_days = ?, max_employees = ?, max_products = ?,
                        max_branches = ?, is_active = ?, updated_at = NOW()
                    WHERE id = ?
                ", [
                    $plan_name, $plan_code, $billing_cycle, $price,
                    $trial_days, $grace_days, $max_employees, $max_products,
                    $max_branches, $is_active, $id,
                ]);
                $_SESSION['flash_success'] = "Plan '{$plan_name}' updated successfully.";
            } else {
                DB::run("
                    INSERT INTO subscription_plans
                    (plan_name, plan_code, billing_cycle, price, trial_days, grace_days,
                     max_employees, max_products, max_branches, is_active, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
                ", [
                    $plan_name, $plan_code, $billing_cycle, $price,
                    $trial_days, $grace_days, $max_employees, $max_products,
                    $max_branches, $is_active,
                ]);
                $_SESSION['flash_success'] = "Plan '{$plan_name}' created successfully.";
            }
            redirect(APP_URL . '/super-admin/plans.php');
        } catch (Exception $e) {
            error_log("Save plan error: " . $e->getMessage());
            $errors[] = 'Failed to save plan: ' . $e->getMessage();
        }
    }
}

// ── Fetch plans ────────────────────────────────────────────
$plans = DB::all("
    SELECT sp.*,
           (SELECT COUNT(*) FROM pharmacies WHERE subscription_plan_id = sp.id) AS pharmacy_count
    FROM subscription_plans sp
    ORDER BY sp.price ASC
");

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
        .sa-alert ul { margin: 0; padding-left: 1.2rem; }
        body.dark-mode .sa-alert.success { color: #6EE7B7; }
        body.dark-mode .sa-alert.error   { color: #FCA5A5; }

        /* ---- PLANS GRID ---- */
        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .plan-box {
            background: var(--bg-card);
            border-radius: 18px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            width: 100%;
        }

        .plan-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px -8px rgba(5, 71, 42, 0.25);
            border-color: var(--green-200);
        }

        .plan-box.inactive { opacity: 0.65; }

        .plan-box-header {
            padding: 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
            position: relative;
        }

        .plan-box-header.monthly     { background: linear-gradient(135deg, #05472A 0%, #043D24 100%); }
        .plan-box-header.annual      { background: linear-gradient(135deg, #064E3B 0%, #032E1B 100%); }
        .plan-box-header.quarterly   { background: linear-gradient(135deg, #047857 0%, #065F46 100%); }
        .plan-box-header.semi_annual { background: linear-gradient(135deg, #065F46 0%, #05472A 100%); }
        .plan-box-header.free        { background: linear-gradient(135deg, #10B981 0%, #059669 100%); }

        .plan-box-name {
            font-size: 1.1rem;
            font-weight: 800;
            margin-bottom: 0.25rem;
        }

        .plan-box-code {
            font-size: 0.7rem;
            font-family: 'Courier New', monospace;
            background: rgba(255, 255, 255, 0.2);
            padding: 0.15rem 0.55rem;
            border-radius: 6px;
            display: inline-block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }

        .plan-box-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 0.65rem;
            padding: 0.2rem 0.55rem;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.25);
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .plan-box-price {
            font-size: 1.75rem;
            font-weight: 800;
            margin-top: 0.5rem;
            letter-spacing: -0.03em;
        }

        .plan-box-price small {
            font-size: 0.75rem;
            font-weight: 500;
            opacity: 0.9;
        }

        .plan-box-price.free { color: #fff; }

        .plan-box-body {
            padding: 1.25rem;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .plan-box-features {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .plan-box-features li {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }

        .plan-box-features li i {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: var(--green-50);
            color: var(--green-600);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
            flex-shrink: 0;
        }
        body.dark-mode .plan-box-features li i { color: #6EE7B7; }

        .plan-box-stats {
            display: flex;
            justify-content: space-between;
            padding-top: 0.75rem;
            border-top: 1px solid var(--border-color);
            margin-top: auto;
        }

        .plan-box-stat { text-align: center; flex: 1; }

        .plan-box-stat-value {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--text-primary);
        }

        .plan-box-stat-label {
            font-size: 0.65rem;
            color: var(--text-secondary);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .plan-box-footer {
            padding: 0.85rem 1.25rem;
            background: var(--slate-100);
            border-top: 1px solid var(--border-color);
            display: flex;
            gap: 0.5rem;
        }

        .plan-box-footer .sa-btn {
            flex: 1;
            justify-content: center;
            padding: 0.55rem 0.85rem;
            font-size: 0.82rem;
        }

        /* Plan action buttons */
        .plan-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            padding: 0.5rem 0.85rem;
            border-radius: 9px;
            font-size: 0.82rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            font-family: inherit;
        }

        .plan-action-btn.edit { background: #F59E0B; color: #fff; }
        .plan-action-btn.edit:hover { background: #D97706; transform: translateY(-1px); box-shadow: 0 4px 12px -2px rgba(245, 158, 11, 0.5); }

        .plan-action-btn.delete { background: #EF4444; color: #fff; }
        .plan-action-btn.delete:hover { background: #DC2626; transform: translateY(-1px); box-shadow: 0 4px 12px -2px rgba(239, 68, 68, 0.5); }

        /* ---- EMPTY STATE ---- */
        .plans-empty {
            text-align: center;
            padding: 4rem 2rem;
            background: var(--bg-card);
            border-radius: 18px;
            border: 1px solid var(--border-color);
        }

        .plans-empty-icon {
            width: 80px; height: 80px;
            margin: 0 auto 1rem;
            border-radius: 22px;
            background: var(--green-50);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }
        body.dark-mode .plans-empty-icon { color: var(--primary-lt); }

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
            padding: 1.15rem 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .sa-modal-header h3 {
            font-size: 0.95rem;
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
        .form-field .help {
            font-size: 0.72rem;
            color: var(--text-secondary);
            margin-top: 2px;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .form-field .help i { color: var(--primary); font-size: 0.65rem; }
        body.dark-mode .form-field .help i { color: var(--primary-lt); }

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

        /* Money input with prefix */
        .money-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .money-prefix {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--text-secondary);
            pointer-events: none;
            z-index: 2;
        }
        .money-input-wrap .form-input {
            padding-left: 44px;
            font-weight: 700;
        }

        /* ---- FOOTER (fallback) ---- */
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
            .plans-grid { grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 1rem; }
        }
        @media (max-width: 575.98px) {
            .form-grid { grid-template-columns: 1fr; }
            .plans-grid { grid-template-columns: 1fr; }
            .sa-modal-footer { flex-direction: column-reverse; }
            .sa-modal-footer .sa-btn { width: 100%; justify-content: center; }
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
                    <h1><i class="fas fa-box-open"></i> Subscription Plans</h1>
                    <p>Manage pricing packages for pharmacies.</p>
                </div>
                <button type="button" class="sa-btn sa-btn-primary" onclick="openPlanModal()">
                    <i class="fas fa-plus"></i> Add Package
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
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Plans Grid -->
            <?php if (empty($plans)): ?>
                <div class="plans-empty">
                    <div class="plans-empty-icon"><i class="fas fa-box-open"></i></div>
                    <h3 style="font-size:1.2rem;font-weight:800;color:var(--text-primary);margin-bottom:0.5rem;">No plans yet</h3>
                    <p style="color:var(--text-secondary);margin-bottom:1.5rem;">Create your first subscription package to get started.</p>
                    <button type="button" class="sa-btn sa-btn-primary" onclick="openPlanModal()">
                        <i class="fas fa-plus"></i> Add First Package
                    </button>
                </div>
            <?php else: ?>
                <div class="plans-grid">
                    <?php foreach ($plans as $plan):
                        $cycle = $plan['billing_cycle'] ?? 'monthly';
                        $cycle_info = $billing_cycles[$cycle] ?? $billing_cycles['monthly'];
                        $is_free = ((float)$plan['price'] == 0);
                    ?>
                        <div class="plan-box <?= $plan['is_active'] ? '' : 'inactive' ?>">
                            <div class="plan-box-header <?= $is_free ? 'free' : $cycle ?>">
                                <span class="plan-box-badge">
                                    <?= $plan['is_active'] ? '● Active' : '● Inactive' ?>
                                </span>
                                <div class="plan-box-name"><?= e($plan['plan_name']) ?></div>
                                <div class="plan-box-code"><?= e($plan['plan_code']) ?></div>
                                <div class="plan-box-price">
                                    <?php if ($is_free): ?>
                                        FREE
                                        <small>/ <?= e($cycle_info['label']) ?></small>
                                    <?php else: ?>
                                        TSh <?= number_format($plan['price']) ?>
                                        <small>/ <?= e($cycle_info['label']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="plan-box-body">
                                <ul class="plan-box-features">
                                    <li><i class="fas fa-gift"></i> <?= (int)$plan['trial_days'] ?> days free trial</li>
                                    <li><i class="fas fa-hourglass-half"></i> <?= (int)$plan['grace_days'] ?> grace days after expiry</li>
                                    <li><i class="fas fa-user-tie"></i> <?= (int)$plan['max_employees'] ?> employees</li>
                                    <li><i class="fas fa-box"></i> <?= number_format($plan['max_products']) ?> products</li>
                                    <li><i class="fas fa-code-branch"></i> <?= (int)$plan['max_branches'] ?> branch<?= $plan['max_branches'] > 1 ? 'es' : '' ?></li>
                                </ul>

                                <div class="plan-box-stats">
                                    <div class="plan-box-stat">
                                        <div class="plan-box-stat-value"><?= (int)$plan['pharmacy_count'] ?></div>
                                        <div class="plan-box-stat-label">Pharmacies</div>
                                    </div>
                                    <div class="plan-box-stat">
                                        <div class="plan-box-stat-value">
                                            <?= $is_free ? 'Free' : number_format($plan['price']) ?>
                                        </div>
                                        <div class="plan-box-stat-label">TSh / <?= e($cycle_info['label']) ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="plan-box-footer">
                                <button type="button"
                                        class="plan-action-btn edit"
                                        onclick="openPlanModal(<?= htmlspecialchars(json_encode($plan), ENT_QUOTES, 'UTF-8') ?>)">
                                    <i class="fas fa-pen"></i> Edit
                                </button>
                                <button type="button"
                                        class="plan-action-btn delete"
                                        data-id="<?= (int)$plan['id'] ?>"
                                        data-name="<?= e($plan['plan_name']) ?>"
                                        onclick="confirmDeletePlan(this.dataset.id, this.dataset.name)">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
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
         MODAL — Add/Edit Plan
         ============================================================ -->
    <div class="sa-modal-backdrop" id="planModal">
        <div class="sa-modal">
            <form method="post" id="planForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" id="planAction" value="add">
                <input type="hidden" name="id" id="planId" value="0">

                <div class="sa-modal-header">
                    <h3><i class="fas fa-box-open"></i> <span id="planModalTitle">Add Package</span></h3>
                    <button type="button" class="sa-modal-close" onclick="closePlanModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="sa-modal-body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label><i class="fas fa-tag"></i> Plan Name <span class="required">*</span></label>
                            <input type="text" name="plan_name" id="planName" class="form-input" required placeholder="e.g., Business Monthly">
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-code"></i> Plan Code <span class="required">*</span></label>
                            <input type="text" name="plan_code" id="planCode" class="form-input" required placeholder="e.g., BUSINESS-M">
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-rotate"></i> Billing Cycle <span class="required">*</span></label>
                            <select name="billing_cycle" id="planBilling" class="form-select" required>
                                <option value="monthly">Monthly (1 month)</option>
                                <option value="quarterly">3 Months (quarterly)</option>
                                <option value="semi_annual">6 Months (semi-annual)</option>
                                <option value="annual">Annual (12 months)</option>
                            </select>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-money-bill"></i> Price (TSh) <span class="required">*</span></label>
                            <div class="money-input-wrap">
                                <span class="money-prefix">TSh</span>
                                <input type="text"
                                       name="price"
                                       id="planPrice"
                                       class="form-input"
                                       required
                                       inputmode="numeric"
                                       placeholder="0"
                                       value="0"
                                       oninput="formatMoneyInput(this)">
                            </div>
                            <span class="help"><i class="fas fa-info-circle"></i> Weka 0 kwa Free / Trial plan</span>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-gift"></i> Free Trial Days</label>
                            <input type="number" name="trial_days" id="planTrial" class="form-input" min="0" value="14">
                            <span class="help"><i class="fas fa-info-circle"></i> Siku za bure kabla ya kulipa</span>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-hourglass-half"></i> Grace Days</label>
                            <input type="number" name="grace_days" id="planGrace" class="form-input" min="0" value="7">
                            <span class="help"><i class="fas fa-info-circle"></i> Siku za ziada baada ya subscription kuisha</span>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-user-tie"></i> Max Employees</label>
                            <input type="number" name="max_employees" id="planEmployees" class="form-input" min="1" value="5">
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-box"></i> Max Products</label>
                            <input type="number" name="max_products" id="planProducts" class="form-input" min="1" value="1000">
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-code-branch"></i> Max Branches</label>
                            <input type="number" name="max_branches" id="planBranches" class="form-input" min="1" value="1">
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-toggle-on"></i> Status</label>
                            <select name="is_active" id="planActive" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="sa-modal-footer">
                    <button type="button" class="sa-btn sa-btn-ghost" onclick="closePlanModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="sa-btn sa-btn-primary">
                        <i class="fas fa-save"></i> Save Package
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden delete form -->
    <form id="deletePlanForm" method="post" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deletePlanId">
    </form>

    <script>
        // ============================================================
        // AUTO-COMMA MONEY FORMAT
        // ============================================================
        function formatMoneyInput(input) {
            let raw = input.value.replace(/\D/g, '');
            if (raw === '') {
                input.value = '0';
                return;
            }
            raw = raw.replace(/^0+(?=\d)/, '');
            input.value = raw.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }

        function setMoneyInput(input, value) {
            const num = Math.round(Number(value) || 0);
            input.value = num.toLocaleString('en-US');
        }

        // ============================================================
        // SIDEBAR TOGGLE
        // ============================================================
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

        // ============================================================
        // MODAL
        // ============================================================
        function openPlanModal(plan) {
            const modal = document.getElementById('planModal');
            const title = document.getElementById('planModalTitle');
            const action = document.getElementById('planAction');
            const form = document.getElementById('planForm');
            const priceInput = document.getElementById('planPrice');

            if (plan && plan.id) {
                title.textContent = 'Edit Package';
                action.value = 'edit';
                document.getElementById('planId').value = plan.id;
                document.getElementById('planName').value = plan.plan_name || '';
                document.getElementById('planCode').value = plan.plan_code || '';
                document.getElementById('planBilling').value = plan.billing_cycle || 'monthly';
                setMoneyInput(priceInput, plan.price || 0);
                document.getElementById('planTrial').value = plan.trial_days || 14;
                document.getElementById('planGrace').value = plan.grace_days || 7;
                document.getElementById('planEmployees').value = plan.max_employees || 5;
                document.getElementById('planProducts').value = plan.max_products || 1000;
                document.getElementById('planBranches').value = plan.max_branches || 1;
                document.getElementById('planActive').value = plan.is_active ? '1' : '0';
            } else {
                title.textContent = 'Add Package';
                action.value = 'add';
                form.reset();
                document.getElementById('planId').value = 0;
                document.getElementById('planBilling').value = 'monthly';
                priceInput.value = '0';
                document.getElementById('planTrial').value = 14;
                document.getElementById('planGrace').value = 7;
                document.getElementById('planEmployees').value = 5;
                document.getElementById('planProducts').value = 1000;
                document.getElementById('planBranches').value = 1;
                document.getElementById('planActive').value = '1';
            }

            modal.classList.add('active');
        }

        function closePlanModal() {
            document.getElementById('planModal').classList.remove('active');
        }

        document.getElementById('planModal').addEventListener('click', function(e) {
            if (e.target === this) closePlanModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closePlanModal();
        });

        // ============================================================
        // DELETE
        // ============================================================
        function confirmDeletePlan(id, name) {
            if (confirm('Are you sure you want to delete "' + name + '"?\n\nPharmacies using this plan will be set to no plan.')) {
                document.getElementById('deletePlanId').value = id;
                document.getElementById('deletePlanForm').submit();
            }
        }
    </script>

</body>
</html>