<?php
// ================================================================
// FILE: super-admin/pharmacy-edit.php
// GREEN THEME (#05472A) + Trial 14 Days kwa Modules + Password Change
// ✅ Trial 14 days kwa modules (update_plan)
// ✅ Auto-disable expired trial modules
// ✅ Package required (trial option imeondolewa)
// ✅ Dark mode support
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Edit Pharmacy';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

// ── Get pharmacy ID ────────────────────────────────────────
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    $_SESSION['flash_error'] = 'Invalid pharmacy ID.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

// ── Fetch pharmacy ─────────────────────────────────────────
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$id]);

if (!$pharmacy) {
    $_SESSION['flash_error'] = 'Pharmacy not found.';
    redirect(APP_URL . '/super-admin/pharmacies.php');
}

$errors = [];

// ================================================================
// Helper: Auto-disable modules zilizopita trial
// ================================================================
function auto_disable_expired_modules(int $pharmacy_id): int {
    try {
        $result = DB::run("
            UPDATE pharmacy_modules
            SET is_enabled = 0, disabled_at = NOW(), updated_at = NOW()
            WHERE pharmacy_id = ?
              AND is_enabled = 1
              AND trial_ends_at IS NOT NULL
              AND trial_ends_at < NOW()
        ", [$pharmacy_id]);
        return $result->rowCount();
    } catch (Exception $e) {
        error_log("Auto-disable modules error: " . $e->getMessage());
        return 0;
    }
}

// ✅ Auto-disable expired trial modules (kila ukurasa unafunguka)
$disabled_modules = auto_disable_expired_modules($id);
if ($disabled_modules > 0) {
    $_SESSION['flash_info'] = "{$disabled_modules} module(s) zimezimwa kwa sababu trial yao imepita.";
}

// ── Fetch plans ────────────────────────────────────────────
$plans = DB::all("
    SELECT id, plan_name, plan_code, billing_cycle, price, trial_days,
           max_employees, max_products, max_branches
    FROM subscription_plans
    WHERE is_active = 1
    ORDER BY price ASC
");

// ── Fetch owner (admin) user ───────────────────────────────
$owner = DB::one("
    SELECT u.*, r.role_code
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.id
    WHERE u.pharmacy_id = ? AND r.role_code IN ('pharmacy_owner', 'pharmacy_admin')
    ORDER BY u.id ASC
    LIMIT 1
", [$id]);

// ── Old values (for form) ──────────────────────────────────
$old = [
    'pharmacy_name' => $pharmacy['pharmacy_name'],
    'owner_name'    => $pharmacy['owner_name'],
    'email'         => $pharmacy['email'],
    'phone'         => $pharmacy['phone'],
    'alt_phone'     => $pharmacy['alt_phone'] ?? '',
    'whatsapp'      => $pharmacy['whatsapp'] ?? '',
    'region'        => $pharmacy['region'] ?? '',
    'district'      => $pharmacy['district'] ?? '',
    'address'       => $pharmacy['address'] ?? '',
    'plan_id'       => $pharmacy['subscription_plan_id'] ?? '',
    'status'        => $pharmacy['status'] ?? 'trial',
    'owner_username' => $owner['username'] ?? '',
];

// ── Handle POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid. Please try again.';
    } else {
        $action = post('action', 'update');

        // ============================================================
        // ACTION: UPDATE PHARMACY INFO
        // ============================================================
        if ($action === 'update') {
            $old['pharmacy_name'] = trim(post('pharmacy_name', ''));
            $old['owner_name']    = trim(post('owner_name', ''));
            $old['email']         = trim(post('email', ''));
            $old['phone']         = trim(post('phone', ''));
            $old['alt_phone']     = trim(post('alt_phone', ''));
            $old['whatsapp']      = trim(post('whatsapp', ''));
            $old['region']        = trim(post('region', ''));
            $old['district']      = trim(post('district', ''));
            $old['address']       = trim(post('address', ''));
            $old['status']        = post('status', 'trial');

            // NOTE: plan_id HAIHUSIKI hapa — inasasishwa na action=update_plan

            if ($old['pharmacy_name'] === '') $errors[] = 'Pharmacy name is required.';
            if ($old['owner_name'] === '')    $errors[] = 'Owner name is required.';
            if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
            if ($old['phone'] === '')         $errors[] = 'Phone number is required.';
            if ($old['region'] === '')        $errors[] = 'Region is required.';
            if ($old['district'] === '')      $errors[] = 'District is required.';

            if (empty($errors)) {
                $exists = DB::one("SELECT id FROM pharmacies WHERE email = ? AND id != ?", [$old['email'], $id]);
                if ($exists) $errors[] = 'Email is already registered to another pharmacy.';
            }

            if (empty($errors)) {
                try {
                    DB::run("
                        UPDATE pharmacies
                        SET pharmacy_name = ?, owner_name = ?, email = ?, phone = ?,
                            alt_phone = ?, whatsapp = ?, region = ?, district = ?, address = ?,
                            status = ?, updated_at = NOW()
                        WHERE id = ?
                    ", [
                        $old['pharmacy_name'], $old['owner_name'], $old['email'], $old['phone'],
                        $old['alt_phone'] ?: null, $old['whatsapp'] ?: null,
                        $old['region'], $old['district'], $old['address'] ?: null,
                        $old['status'], $id,
                    ]);

                    $_SESSION['flash_success'] = "Pharmacy '{$old['pharmacy_name']}' updated successfully.";
                    redirect(APP_URL . '/super-admin/pharmacy-edit.php?id=' . $id);
                } catch (Exception $e) {
                    error_log("Update pharmacy error: " . $e->getMessage());
                    $errors[] = 'Failed to update pharmacy: ' . $e->getMessage();
                }
            }
        }

        // ============================================================
        // ACTION: CHANGE OWNER PASSWORD
        // ============================================================
        if ($action === 'change_password') {
            $new_password         = post('new_password', '');
            $new_password_confirm = post('new_password_confirm', '');
            $reset_username       = trim(post('reset_username', ''));

            if (!$owner) {
                $errors[] = 'No owner account found for this pharmacy.';
            } else {
                if ($new_password === '') {
                    $errors[] = 'New password is required.';
                } elseif (strlen($new_password) < 6) {
                    $errors[] = 'Password must be at least 6 characters.';
                }
                if ($new_password !== $new_password_confirm) {
                    $errors[] = 'Passwords do not match.';
                }
            }

            if (empty($errors)) {
                try {
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);

                    DB::run("
                        UPDATE users
                        SET password_hash = ?, must_change_password = 0, password_changed_at = NOW(), updated_at = NOW()
                        WHERE id = ?
                    ", [$password_hash, (int)$owner['id']]);

                    if ($reset_username !== '' && $reset_username !== $owner['username']) {
                        if (strlen($reset_username) < 3) {
                            $errors[] = 'Username must be at least 3 characters.';
                        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $reset_username)) {
                            $errors[] = 'Username can only contain letters, numbers, and underscores.';
                        } else {
                            $exists = DB::one("SELECT id FROM users WHERE username = ? AND id != ?", [$reset_username, (int)$owner['id']]);
                            if ($exists) {
                                $errors[] = 'Username is already taken.';
                            } else {
                                DB::run("UPDATE users SET username = ?, updated_at = NOW() WHERE id = ?", [$reset_username, (int)$owner['id']]);
                            }
                        }
                    }

                    if (empty($errors)) {
                        $_SESSION['flash_success'] = "Owner password changed successfully for '{$owner['full_name']}'.";
                        redirect(APP_URL . '/super-admin/pharmacy-edit.php?id=' . $id);
                    }
                } catch (Exception $e) {
                    error_log("Change password error: " . $e->getMessage());
                    $errors[] = 'Failed to change password: ' . $e->getMessage();
                }
            }
        }

        // ============================================================
        // ACTION: UPDATE SUBSCRIPTION PLAN  ← TRIAL 14 DAYS KWA MODULES
        // ============================================================
        if ($action === 'update_plan') {
            $plan_id = (int) post('plan_id', 0);

            // ✅ Plan required
            if ($plan_id <= 0) {
                $errors[] = 'Please select a subscription package.';
            } else {
                $valid = DB::one("SELECT id FROM subscription_plans WHERE id = ? AND is_active = 1", [$plan_id]);
                if (!$valid) {
                    $errors[] = 'Selected package is invalid or inactive.';
                }
            }

            if (empty($errors)) {
                try {
                    DB::run("
                        UPDATE pharmacies
                        SET subscription_plan_id = ?, updated_at = NOW()
                        WHERE id = ?
                    ", [$plan_id, $id]);

                    // ✅ Update pharmacy_modules — trial 14 days kwa modules mpya
                    $old_plan_id = (int)($pharmacy['subscription_plan_id'] ?? 0);

                    // Kama plan imebadilika, reset modules
                    if ($old_plan_id !== $plan_id) {
                        // Delete existing modules
                        DB::run("DELETE FROM pharmacy_modules WHERE pharmacy_id = ?", [$id]);

                        // Get plan's trial_days
                        $plan_row = DB::one("SELECT plan_name, trial_days FROM subscription_plans WHERE id = ?", [$plan_id]);
                        $module_trial_days = (int)($plan_row['trial_days'] ?? 14);
                        if ($module_trial_days <= 0) $module_trial_days = 14;
                        $module_trial_ends = date('Y-m-d H:i:s', strtotime('+' . $module_trial_days . ' days'));

                        // Get plan modules
                        $plan_modules = DB::all(
                            "SELECT module_id FROM plan_modules WHERE plan_id = ? AND is_enabled = 1",
                            [$plan_id]
                        );

                        // Fallback: kama plan haina modules, tumia modules zote
                        if (empty($plan_modules)) {
                            $plan_modules = DB::all("SELECT id AS module_id FROM modules ORDER BY sort_order ASC");
                        }

                        // Insert new modules with trial 14 days
                        foreach ($plan_modules as $pm) {
                            DB::run("
                                INSERT INTO pharmacy_modules
                                (pharmacy_id, module_id, is_enabled, enabled_at, trial_ends_at, enabled_by, created_at, updated_at)
                                VALUES (?, ?, 1, NOW(), ?, ?, NOW(), NOW())
                            ", [$id, (int)$pm['module_id'], $module_trial_ends, (int)$current_user['id']]);
                        }
                    }

                    $plan_label = 'Package';
                    foreach ($plans as $p) {
                        if ((int)$p['id'] === $plan_id) {
                            $plan_label = $p['plan_name'];
                            break;
                        }
                    }

                    $trial_msg = '';
                    if ($old_plan_id !== $plan_id) {
                        $trial_msg = " Modules zimeanza na trial {$module_trial_days} days.";
                    }

                    $_SESSION['flash_success'] = "Subscription plan updated to '{$plan_label}'.{$trial_msg}";
                    redirect(APP_URL . '/super-admin/pharmacy-edit.php?id=' . $id);
                } catch (Exception $e) {
                    error_log("Update plan error: " . $e->getMessage());
                    $errors[] = 'Failed to update plan: ' . $e->getMessage();
                }
            }
        }
    }
}

// ── Re-fetch pharmacy (after update) ───────────────────────
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$id]);
if ($pharmacy) {
    $old['plan_id'] = $pharmacy['subscription_plan_id'] ?? '';
    $old['status']  = $pharmacy['status'] ?? 'trial';
}

// ── Fetch modules with trial info (for display) ────────────
$pharmacy_modules = DB::all("
    SELECT m.*, pm.is_enabled, pm.enabled_at, pm.trial_ends_at,
           pm.disabled_at, pm.enabled_by
    FROM pharmacy_modules pm
    INNER JOIN modules m ON m.id = pm.module_id
    WHERE pm.pharmacy_id = ?
    ORDER BY m.sort_order ASC
", [$id]);

// ── Stats ──────────────────────────────────────────────────
$total_modules = count($pharmacy_modules);
$enabled_modules = 0;
$trial_active = 0;
$trial_expired = 0;

foreach ($pharmacy_modules as $m) {
    if (!empty($m['is_enabled'])) {
        $enabled_modules++;
        if (!empty($m['trial_ends_at']) && strtotime($m['trial_ends_at']) > time()) {
            $trial_active++;
        }
    }
    if (!empty($m['trial_ends_at']) && strtotime($m['trial_ends_at']) < time()) {
        $trial_expired++;
    }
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
           SELF-CONTAINED CSS — GREEN THEME #05472A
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

        /* ============================================================
           PAGE HEADER
           ============================================================ */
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

        .sa-page-header-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            align-items: center;
        }

        /* ============================================================
           BUTTONS
           ============================================================ */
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

        .sa-btn-danger {
            background: #EF4444;
            color: #fff;
            box-shadow: 0 4px 12px -2px rgba(239, 68, 68, 0.5);
        }
        .sa-btn-danger:hover {
            background: #DC2626;
            transform: translateY(-2px);
            color: #fff;
        }

        .sa-btn-view {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: #fff;
            box-shadow: 0 4px 14px -2px rgba(16, 185, 129, 0.55),
                        inset 0 1px 0 rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }
        .sa-btn-view::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.5s ease;
        }
        .sa-btn-view:hover::before { left: 100%; }
        .sa-btn-view:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            transform: translateY(-2px);
            color: #fff;
            box-shadow: 0 8px 22px -4px rgba(16, 185, 129, 0.65),
                        inset 0 1px 0 rgba(255, 255, 255, 0.25);
        }
        .sa-btn-view i { font-size: 0.95rem; }

        .sa-btn-back {
            background: var(--bg-card);
            color: var(--text-primary);
            border: 1.5px solid var(--border-color);
        }
        .sa-btn-back:hover {
            border-color: var(--green-500);
            background: var(--green-50);
            color: var(--green-700);
            transform: translateY(-2px);
        }
        body.dark-mode .sa-btn-back:hover {
            background: rgba(16, 185, 129, 0.15);
            color: #6EE7B7;
            border-color: var(--green-500);
        }

        /* ============================================================
           ALERTS
           ============================================================ */
        .sa-alert {
            padding: 0.9rem 1rem;
            border-radius: 12px;
            margin-bottom: 1.15rem;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            line-height: 1.5;
        }
        .sa-alert.error {
            background: var(--red-50);
            color: var(--red-600);
            border-left: 4px solid var(--red-500);
        }
        .sa-alert.success {
            background: var(--green-50);
            color: var(--green-700);
            border-left: 4px solid var(--green-500);
        }
        .sa-alert.info {
            background: rgba(59, 130, 246, 0.1);
            color: #1D4ED8;
            border-left: 4px solid #3B82F6;
        }
        .sa-alert ul { margin: 0; padding-left: 1.2rem; }
        .sa-alert li { margin-bottom: 0.25rem; }
        .sa-alert i { flex-shrink: 0; margin-top: 2px; }

        /* ============================================================
           FORM CARD
           ============================================================ */
        .sa-form-card {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            margin-bottom: 1.25rem;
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
        .sa-form-header.accent {
            background: linear-gradient(135deg, #064E3B 0%, #05472A 100%);
        }
        .sa-form-header.warning {
            background: linear-gradient(135deg, #B45309 0%, #92400E 100%);
        }
        .sa-form-header.packages {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }

        .sa-form-header-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .sa-form-header h3 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #fff;
            margin: 0;
        }
        .sa-form-header p {
            font-size: 0.72rem;
            color: rgba(255, 255, 255, 0.85);
            margin: 2px 0 0;
        }

        .sa-form-body { padding: 1.25rem 1.25rem; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.1rem;
        }
        .form-field {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .form-field.full { grid-column: 1 / -1; }

        .form-field label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .form-field label i {
            color: var(--primary);
            font-size: 0.7rem;
        }
        body.dark-mode .form-field label i { color: var(--primary-lt); }
        .form-field label .required {
            color: var(--red-500);
            font-weight: 700;
        }

        .form-input,
        .form-select,
        .form-textarea {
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
            min-height: 85px;
            padding: 10px 12px;
            resize: vertical;
        }
        .form-input::placeholder, .form-textarea::placeholder {
            color: var(--text-muted);
        }
        .form-input:focus, .form-textarea:focus {
            background: var(--input-bg-focus);
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .form-input:focus,
        body.dark-mode .form-textarea:focus {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
        }
        .form-help {
            font-size: 0.72rem;
            color: var(--text-secondary);
            margin-top: 2px;
        }

        .password-wrap { position: relative; }
        .password-wrap .form-input { padding-right: 42px; }
        .password-toggle {
            position: absolute;
            right: 6px;
            top: 50%;
            transform: translateY(-50%);
            width: 32px; height: 32px;
            border: none;
            background: transparent;
            color: var(--text-secondary);
            cursor: pointer;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
        }
        .password-toggle:hover {
            color: var(--primary);
            background: var(--green-50);
        }

        /* Status cards */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-top: 0.25rem;
        }
        .status-card {
            position: relative;
            cursor: pointer;
            border-radius: 12px;
            border: 2px solid var(--border-color);
            background: var(--bg-card);
            padding: 0.85rem 0.65rem;
            text-align: center;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .status-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        .status-card.selected {
            border-color: var(--primary);
            background: var(--green-50);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.15);
        }
        body.dark-mode .status-card.selected {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }
        .status-card input { position: absolute; opacity: 0; pointer-events: none; }
        .status-card .status-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .status-card .status-dot.trial     { background: #F59E0B; }
        .status-card .status-dot.active    { background: #10B981; }
        .status-card .status-dot.expired   { background: #EF4444; }
        .status-card .status-dot.suspended { background: #94A3B8; }
        .status-card .status-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .status-card.selected .status-label { color: var(--primary); }
        body.dark-mode .status-card.selected .status-label { color: var(--primary-lt); }

        /* Plan cards */
        .plan-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-top: 0.25rem;
        }
        .plan-card {
            position: relative;
            cursor: pointer;
            border-radius: 12px;
            border: 2px solid var(--border-color);
            background: var(--bg-card);
            padding: 0.9rem 0.65rem;
            text-align: center;
            transition: all 0.2s ease;
        }
        .plan-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(5, 71, 42, 0.1);
        }
        .plan-card.selected {
            border-color: var(--primary);
            background: var(--green-50);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.15);
        }
        body.dark-mode .plan-card.selected {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
        }
        .plan-card input { position: absolute; opacity: 0; pointer-events: none; }
        .plan-card-icon {
            width: 40px; height: 40px;
            margin: 0 auto 0.5rem;
            border-radius: 10px;
            background: var(--green-50);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.2s ease;
        }
        body.dark-mode .plan-card-icon { color: var(--primary-lt); }
        .plan-card.selected .plan-card-icon {
            background: var(--primary);
            color: #fff;
        }
        body.dark-mode .plan-card.selected .plan-card-icon {
            background: var(--primary-lt);
            color: #fff;
        }
        .plan-card-title {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .plan-card-price {
            font-size: 0.92rem;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 0.15rem;
        }
        body.dark-mode .plan-card-price { color: var(--primary-lt); }
        .plan-card-sub {
            font-size: 0.68rem;
            color: var(--text-secondary);
        }
        .plan-card-limits {
            margin-top: 0.35rem;
            padding-top: 0.35rem;
            border-top: 1px dashed var(--border-color);
            font-size: 0.65rem;
            color: var(--text-secondary);
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .plan-card-limits span {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
        }
        .plan-card-limits i { color: var(--green-600); font-size: 0.6rem; }

        .form-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.65rem;
            padding: 1.1rem 1.25rem;
            border-top: 1px solid var(--border-color);
            background: var(--slate-100);
        }

        /* Info banner */
        .pwd-info-banner {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-radius: 10px;
            padding: 0.75rem 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.55rem;
            font-size: 0.78rem;
            color: var(--green-700);
            font-weight: 500;
            margin-bottom: 1rem;
        }
        .pwd-info-banner i {
            color: var(--green-600);
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        body.dark-mode .pwd-info-banner { color: #6EE7B7; }
        body.dark-mode .pwd-info-banner i { color: #6EE7B7; }

        .owner-info-box {
            background: var(--slate-100);
            border-radius: 10px;
            padding: 0.75rem 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1rem;
            border: 1px solid var(--border-color);
        }
        .owner-info-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #10B981, #059669);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.85rem;
            flex-shrink: 0;
        }
        .owner-info-text strong {
            display: block;
            font-size: 0.85rem;
            color: var(--text-primary);
            font-weight: 700;
        }
        .owner-info-text small {
            font-size: 0.72rem;
            color: var(--text-secondary);
        }

        /* ============================================================
           MODULES TRIAL GRID
           ============================================================ */
        .modules-trial-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 0.65rem;
            margin-top: 0.5rem;
        }
        .module-trial-chip {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0.6rem 0.75rem;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: var(--slate-100);
            transition: all 0.2s ease;
            font-size: 0.78rem;
        }
        .module-trial-chip.enabled {
            border-color: var(--green-200);
            background: var(--green-50);
        }
        .module-trial-chip.expired {
            border-color: var(--red-200);
            background: var(--red-50);
        }
        .module-trial-chip-icon {
            width: 30px; height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-card);
            color: var(--text-muted);
            font-size: 0.8rem;
            flex-shrink: 0;
            border: 1px solid var(--border-color);
        }
        .module-trial-chip.enabled .module-trial-chip-icon {
            color: var(--green-600);
            border-color: var(--green-200);
        }
        .module-trial-chip.expired .module-trial-chip-icon {
            color: var(--red-600);
            border-color: var(--red-200);
        }
        .module-trial-chip-info { flex: 1; min-width: 0; }
        .module-trial-chip-name {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .module-trial-chip-status {
            font-size: 0.65rem;
            color: var(--text-secondary);
            font-weight: 500;
            margin-top: 1px;
        }
        .module-trial-chip.enabled .module-trial-chip-status { color: var(--green-600); }
        .module-trial-chip.expired .module-trial-chip-status { color: var(--red-600); }
        body.dark-mode .module-trial-chip.enabled .module-trial-chip-status { color: #6EE7B7; }
        body.dark-mode .module-trial-chip.expired .module-trial-chip-status { color: #FCA5A5; }

        .modules-trial-stats {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 0.75rem;
            padding: 0.75rem 0.9rem;
            background: var(--slate-100);
            border-radius: 10px;
            border: 1px solid var(--border-color);
        }
        .modules-trial-stat {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .modules-trial-stat i {
            font-size: 0.85rem;
        }
        .modules-trial-stat.green { color: var(--green-700); }
        .modules-trial-stat.green i { color: var(--green-600); }
        .modules-trial-stat.amber { color: var(--amber-700); }
        .modules-trial-stat.amber i { color: var(--amber-600); }
        .modules-trial-stat.red { color: var(--red-600); }
        .modules-trial-stat.red i { color: var(--red-500); }

        /* ============================================================
           FOOTER
           ============================================================ */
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
        .sa-footer-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .sa-footer-brand i { color: var(--primary); }
        body.dark-mode .sa-footer-brand i { color: var(--primary-lt); }

        @media (max-width: 991.98px) {
            .plan-grid { grid-template-columns: repeat(2, 1fr); }
            .status-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 767.98px) {
            .form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 575.98px) {
            .sa-content { padding: 1rem; }
            .sa-page-header h1 { font-size: 1.1rem; }
            .sa-page-header { flex-direction: column; align-items: flex-start; }
            .form-actions { flex-direction: column-reverse; }
            .form-actions .sa-btn { width: 100%; justify-content: center; }
            .plan-grid { grid-template-columns: repeat(2, 1fr); }
            .status-grid { grid-template-columns: 1fr; }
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
                    <h1><i class="fas fa-pen"></i> Edit Pharmacy</h1>
                    <p>Update details for <strong><?= e($pharmacy['pharmacy_name']) ?></strong> (<?= e($pharmacy['pharmacy_code']) ?>)</p>
                </div>
                <div class="sa-page-header-actions">
                    <a href="<?= APP_URL ?>/super-admin/pharmacy-view.php?id=<?= $id ?>" class="sa-btn sa-btn-view">
                        <i class="fas fa-eye"></i> View Pharmacy
                    </a>
                    <a href="<?= APP_URL ?>/super-admin/pharmacies.php" class="sa-btn sa-btn-back">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>

            <!-- Flash -->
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

            <?php if (!empty($_SESSION['flash_info'])): ?>
                <div class="sa-alert info">
                    <i class="fas fa-circle-info"></i>
                    <span><?= e($_SESSION['flash_info']) ?></span>
                </div>
                <?php unset($_SESSION['flash_info']); ?>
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

            <!-- ============================================================
                 FORM 1: UPDATE PHARMACY INFO
                 ============================================================ -->
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">

                <div class="sa-form-card">
                    <div class="sa-form-header">
                        <div class="sa-form-header-icon"><i class="fas fa-hospital"></i></div>
                        <div>
                            <h3>Pharmacy Information</h3>
                            <p>Basic details about the pharmacy.</p>
                        </div>
                    </div>

                    <div class="sa-form-body">
                        <div class="form-grid">

                            <div class="form-field">
                                <label for="pharmacy_name"><i class="fas fa-store"></i> Pharmacy Name <span class="required">*</span></label>
                                <input type="text" id="pharmacy_name" name="pharmacy_name" class="form-input"
                                       placeholder="e.g., PharmacyPro Demo"
                                       value="<?= e($old['pharmacy_name']) ?>" required autofocus>
                            </div>

                            <div class="form-field">
                                <label for="owner_name"><i class="fas fa-user-tie"></i> Owner Name <span class="required">*</span></label>
                                <input type="text" id="owner_name" name="owner_name" class="form-input"
                                       placeholder="e.g., John Doe"
                                       value="<?= e($old['owner_name']) ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="email"><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                                <input type="email" id="email" name="email" class="form-input"
                                       placeholder="e.g., owner@pharmacy.co.tz"
                                       value="<?= e($old['email']) ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="phone"><i class="fas fa-phone"></i> Phone <span class="required">*</span></label>
                                <input type="tel" id="phone" name="phone" class="form-input"
                                       placeholder="e.g., +255712345678"
                                       value="<?= e($old['phone']) ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="alt_phone"><i class="fas fa-phone-volume"></i> Alternative Phone</label>
                                <input type="tel" id="alt_phone" name="alt_phone" class="form-input"
                                       placeholder="Optional"
                                       value="<?= e($old['alt_phone']) ?>">
                            </div>

                            <div class="form-field">
                                <label for="whatsapp"><i class="fab fa-whatsapp"></i> WhatsApp</label>
                                <input type="tel" id="whatsapp" name="whatsapp" class="form-input"
                                       placeholder="Optional"
                                       value="<?= e($old['whatsapp']) ?>">
                            </div>

                            <div class="form-field">
                                <label for="region"><i class="fas fa-map"></i> Region <span class="required">*</span></label>
                                <input type="text" id="region" name="region" class="form-input"
                                       placeholder="e.g., Dar es Salaam"
                                       value="<?= e($old['region']) ?>" required>
                            </div>

                            <div class="form-field">
                                <label for="district"><i class="fas fa-location-dot"></i> District <span class="required">*</span></label>
                                <input type="text" id="district" name="district" class="form-input"
                                       placeholder="e.g., Kinondoni"
                                       value="<?= e($old['district']) ?>" required>
                            </div>

                            <div class="form-field full">
                                <label for="address"><i class="fas fa-map-pin"></i> Physical Address</label>
                                <textarea id="address" name="address" class="form-textarea"
                                          placeholder="e.g., Mikocheni, Dar es Salaam"><?= e($old['address']) ?></textarea>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- CARD 2: Status -->
                <div class="sa-form-card">
                    <div class="sa-form-header accent">
                        <div class="sa-form-header-icon"><i class="fas fa-toggle-on"></i></div>
                        <div>
                            <h3>Pharmacy Status</h3>
                            <p>Current status of the pharmacy.</p>
                        </div>
                    </div>

                    <div class="sa-form-body">
                        <div class="status-grid">
                            <label class="status-card <?= $old['status'] === 'trial' ? 'selected' : '' ?>">
                                <input type="radio" name="status" value="trial" <?= $old['status'] === 'trial' ? 'checked' : '' ?>>
                                <span class="status-dot trial"></span>
                                <span class="status-label">Trial</span>
                            </label>
                            <label class="status-card <?= $old['status'] === 'active' ? 'selected' : '' ?>">
                                <input type="radio" name="status" value="active" <?= $old['status'] === 'active' ? 'checked' : '' ?>>
                                <span class="status-dot active"></span>
                                <span class="status-label">Active</span>
                            </label>
                            <label class="status-card <?= $old['status'] === 'expired' ? 'selected' : '' ?>">
                                <input type="radio" name="status" value="expired" <?= $old['status'] === 'expired' ? 'checked' : '' ?>>
                                <span class="status-dot expired"></span>
                                <span class="status-label">Expired</span>
                            </label>
                            <label class="status-card <?= $old['status'] === 'suspended' ? 'selected' : '' ?>">
                                <input type="radio" name="status" value="suspended" <?= $old['status'] === 'suspended' ? 'checked' : '' ?>>
                                <span class="status-dot suspended"></span>
                                <span class="status-label">Suspended</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="<?= APP_URL ?>/super-admin/pharmacy-view.php?id=<?= $id ?>" class="sa-btn sa-btn-ghost">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                        <button type="submit" class="sa-btn sa-btn-primary">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>

            <!-- ============================================================
                 FORM 2: CHANGE OWNER PASSWORD
                 ============================================================ -->
            <?php if ($owner): ?>
                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">

                    <div class="sa-form-card">
                        <div class="sa-form-header warning">
                            <div class="sa-form-header-icon"><i class="fas fa-key"></i></div>
                            <div>
                                <h3>Change Owner Password</h3>
                                <p>Reset the login password for the pharmacy owner (admin).</p>
                            </div>
                        </div>

                        <div class="sa-form-body">
                            <div class="owner-info-box">
                                <div class="owner-info-avatar">
                                    <?= strtoupper(substr($owner['full_name'], 0, 1)) ?>
                                </div>
                                <div class="owner-info-text">
                                    <strong><?= e($owner['full_name']) ?></strong>
                                    <small>
                                        Username: <?= e($owner['username']) ?>
                                        <?php if (!empty($owner['email'])): ?>
                                            · <?= e($owner['email']) ?>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </div>

                            <div class="pwd-info-banner">
                                <i class="fas fa-shield-halved"></i>
                                <span>Password itahifadhiwa kwa usalama (hashed). Owner ataitumia kulogin kwenye admin panel.</span>
                            </div>

                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="reset_username"><i class="fas fa-user"></i> Username (optional)</label>
                                    <input type="text" id="reset_username" name="reset_username" class="form-input"
                                           placeholder="<?= e($owner['username']) ?>"
                                           pattern="[a-zA-Z0-9_]+" autocomplete="off">
                                    <span class="form-help">Acha wazi kubaki <?= e($owner['username']) ?>. Au badilisha.</span>
                                </div>

                                <div class="form-field">
                                    <label for="new_password"><i class="fas fa-lock"></i> New Password <span class="required">*</span></label>
                                    <div class="password-wrap">
                                        <input type="password" id="new_password" name="new_password" class="form-input"
                                               placeholder="Enter new password" minlength="6"
                                               autocomplete="new-password" required>
                                        <button type="button" class="password-toggle" onclick="togglePwd('new_password', 'toggleIcon1')">
                                            <i class="fas fa-eye" id="toggleIcon1"></i>
                                        </button>
                                    </div>
                                    <span class="form-help">Minimum 6 characters.</span>
                                </div>

                                <div class="form-field">
                                    <label for="new_password_confirm"><i class="fas fa-lock"></i> Confirm New Password <span class="required">*</span></label>
                                    <div class="password-wrap">
                                        <input type="password" id="new_password_confirm" name="new_password_confirm" class="form-input"
                                               placeholder="Re-enter new password" minlength="6"
                                               autocomplete="new-password" required>
                                        <button type="button" class="password-toggle" onclick="togglePwd('new_password_confirm', 'toggleIcon2')">
                                            <i class="fas fa-eye" id="toggleIcon2"></i>
                                        </button>
                                    </div>
                                    <span class="form-help">Must match the new password above.</span>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="sa-btn sa-btn-danger">
                                <i class="fas fa-key"></i> Change Password
                            </button>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <span>No owner account found for this pharmacy. Password cannot be changed.</span>
                </div>
            <?php endif; ?>

            <!-- ============================================================
                 FORM 3: SUBSCRIPTION PLAN (CHINI YA PASSWORD)
                 ✅ Trial 14 days kwa modules
                 ============================================================ -->
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_plan">

                <div class="sa-form-card">
                    <div class="sa-form-header packages">
                        <div class="sa-form-header-icon"><i class="fas fa-box-open"></i></div>
                        <div>
                            <h3>Subscription Plan</h3>
                            <p>Select a package. Modules zitaanza na <strong>trial 14 days</strong>.</p>
                        </div>
                    </div>

                    <div class="sa-form-body">
                        <div class="plan-grid">
                            <?php foreach ($plans as $plan): ?>
                                <label class="plan-card <?= $old['plan_id'] == $plan['id'] ? 'selected' : '' ?>">
                                    <input type="radio" name="plan_id" value="<?= (int)$plan['id'] ?>"
                                           <?= $old['plan_id'] == $plan['id'] ? 'checked' : '' ?>
                                           required>
                                    <div class="plan-card-body">
                                        <div class="plan-card-icon"><i class="fas fa-box-open"></i></div>
                                        <div class="plan-card-title"><?= e($plan['plan_name']) ?></div>
                                        <div class="plan-card-price">TSh <?= number_format($plan['price']) ?></div>
                                        <div class="plan-card-sub">/ <?= ucfirst($plan['billing_cycle']) ?></div>
                                        <div class="plan-card-limits">
                                            <span><i class="fas fa-code-branch"></i> <?= $plan['max_branches'] >= 999 ? '∞' : $plan['max_branches'] ?> branches</span>
                                            <span><i class="fas fa-users"></i> <?= $plan['max_employees'] >= 999 ? '∞' : $plan['max_employees'] ?> employees</span>
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <?php if (empty($plans)): ?>
                            <div style="text-align:center;padding:1.5rem;color:var(--text-secondary);">
                                <i class="fas fa-box-open" style="font-size:2rem;margin-bottom:0.5rem;display:block;"></i>
                                <p style="margin:0;font-size:0.85rem;">No active packages available.</p>
                            </div>
                        <?php else: ?>
                            <span class="form-help" style="margin-top:0.75rem;display:block;">
                                <i class="fas fa-info-circle"></i>
                                Kama plan imebadilika, modules zote zita-reset na kuanza na <strong>trial 14 days</strong>.
                            </span>
                        <?php endif; ?>

                        <!-- ✅ Modules Trial Status -->
                        <?php if (!empty($pharmacy_modules)): ?>
                            <div style="margin-top:1.25rem;">
                                <div class="form-section-title" style="display:flex;align-items:center;gap:0.5rem;font-size:0.78rem;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:var(--primary-dk);margin-bottom:0.75rem;padding-bottom:0.5rem;border-bottom:1px dashed var(--border-color);">
                                    <i class="fas fa-clock" style="color:var(--primary);"></i>
                                    Modules Trial Status
                                </div>

                                <div class="modules-trial-stats">
                                    <div class="modules-trial-stat green">
                                        <i class="fas fa-check-circle"></i>
                                        <span>Enabled: <?= $enabled_modules ?></span>
                                    </div>
                                    <div class="modules-trial-stat amber">
                                        <i class="fas fa-hourglass-half"></i>
                                        <span>Trial Active: <?= $trial_active ?></span>
                                    </div>
                                    <div class="modules-trial-stat red">
                                        <i class="fas fa-times-circle"></i>
                                        <span>Trial Expired: <?= $trial_expired ?></span>
                                    </div>
                                    <div class="modules-trial-stat">
                                        <i class="fas fa-cube" style="color:var(--text-muted);"></i>
                                        <span style="color:var(--text-secondary);">Total: <?= $total_modules ?></span>
                                    </div>
                                </div>

                                <div class="modules-trial-grid">
                                    <?php foreach ($pharmacy_modules as $m):
                                        $is_enabled = !empty($m['is_enabled']);
                                        $trial_ends = $m['trial_ends_at'] ?? null;
                                        $trial_expired = $trial_ends && strtotime($trial_ends) < time();
                                        $days_left = $trial_ends ? max(0, (int)ceil((strtotime($trial_ends) - time()) / 86400)) : null;

                                        $chip_class = '';
                                        if ($is_enabled && !$trial_expired) $chip_class = 'enabled';
                                        elseif ($trial_expired && !$is_enabled) $chip_class = 'expired';
                                    ?>
                                        <div class="module-trial-chip <?= $chip_class ?>">
                                            <div class="module-trial-chip-icon">
                                                <i class="fas <?= e($m['icon'] ?: 'fa-cube') ?>"></i>
                                            </div>
                                            <div class="module-trial-chip-info">
                                                <div class="module-trial-chip-name"><?= e($m['module_name']) ?></div>
                                                <div class="module-trial-chip-status">
                                                    <?php if ($is_enabled): ?>
                                                        <?php if ($trial_ends && !$trial_expired): ?>
                                                            Trial: <?= $days_left ?>d left
                                                        <?php else: ?>
                                                            Enabled
                                                        <?php endif; ?>
                                                    <?php elseif ($trial_expired): ?>
                                                        Trial expired
                                                    <?php else: ?>
                                                        Disabled
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="sa-btn sa-btn-primary" <?= empty($plans) ? 'disabled' : '' ?>>
                            <i class="fas fa-save"></i> Update Plan
                        </button>
                    </div>
                </div>
            </form>

            <?php require __DIR__ . '/../includes/super-admin-footer.php'; ?>

        </div>
    </main>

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

        document.querySelectorAll('.plan-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.plan-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
            });
        });

        document.querySelectorAll('.status-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.status-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
            });
        });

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