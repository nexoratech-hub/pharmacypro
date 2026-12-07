<?php
// ================================================================
// FILE: super-admin/plans.php
// Manage Subscription Plans (Add / Edit / Delete)
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role('super_admin');
$page_title   = 'Plans';
$super_admin_name = $current_user['full_name'] ?? 'Super Admin';

$errors = [];

// ── Handle POST (Add / Edit / Delete) ──────────────────────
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
    $price         = (float) post('price', 0);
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
    if (!in_array($billing_cycle, ['monthly', 'annual'])) $errors[] = 'Invalid billing cycle.';

    // Check duplicate code (excluding current ID)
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
                // UPDATE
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
                // INSERT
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

    <!-- SHARED CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/super-admin.css">

    <style>
        /* ============================================================
           PLANS PAGE — Page-specific CSS
           ============================================================ */

        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .plan-box {
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
        }

        .plan-box:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 32px -8px rgba(15, 23, 42, 0.15);
            border-color: var(--blue-200);
        }

        .plan-box.inactive {
            opacity: 0.65;
        }

        .plan-box-header {
            padding: 1.25rem;
            background: #007EFF;
            color: #fff;
            position: relative;
        }

        .plan-box-header.annual {
            background: linear-gradient(135deg, #1E3A8A 0%, #1E40AF 100%);
        }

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
            color: var(--slate-600);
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

        .plan-box-stats {
            display: flex;
            justify-content: space-between;
            padding-top: 0.75rem;
            border-top: 1px solid var(--slate-100);
            margin-top: auto;
        }

        .plan-box-stat {
            text-align: center;
            flex: 1;
        }

        .plan-box-stat-value {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--slate-800);
        }

        .plan-box-stat-label {
            font-size: 0.65rem;
            color: var(--slate-500);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .plan-box-footer {
            padding: 0.85rem 1.25rem;
            background: var(--slate-50);
            border-top: 1px solid var(--slate-200);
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
        }

        .plan-action-btn.edit {
            background: #F59E0B;
            color: #fff;
        }
        .plan-action-btn.edit:hover {
            background: #D97706;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px -2px rgba(245, 158, 11, 0.5);
        }

        .plan-action-btn.delete {
            background: #EF4444;
            color: #fff;
        }
        .plan-action-btn.delete:hover {
            background: #DC2626;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px -2px rgba(239, 68, 68, 0.5);
        }

        /* Empty state */
        .plans-empty {
            text-align: center;
            padding: 4rem 2rem;
            background: #fff;
            border-radius: 18px;
            border: 1px solid var(--slate-200);
        }

        .plans-empty-icon {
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

        .sa-modal-backdrop.active {
            display: flex;
        }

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
        .form-input, .form-select {
            width: 100%;
            height: 42px;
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
        .form-input:focus, .form-select:focus {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0, 126, 255, 0.12);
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
                    <h3 style="font-size:1.2rem;font-weight:800;color:var(--slate-800);margin-bottom:0.5rem;">No plans yet</h3>
                    <p style="color:var(--slate-500);margin-bottom:1.5rem;">Create your first subscription package to get started.</p>
                    <button type="button" class="sa-btn sa-btn-primary" onclick="openPlanModal()">
                        <i class="fas fa-plus"></i> Add First Package
                    </button>
                </div>
            <?php else: ?>
                <div class="plans-grid">
                    <?php foreach ($plans as $plan): ?>
                        <div class="plan-box <?= $plan['is_active'] ? '' : 'inactive' ?>">
                            <div class="plan-box-header <?= $plan['billing_cycle'] === 'annual' ? 'annual' : '' ?>">
                                <span class="plan-box-badge">
                                    <?= $plan['is_active'] ? '● Active' : '● Inactive' ?>
                                </span>
                                <div class="plan-box-name"><?= e($plan['plan_name']) ?></div>
                                <div class="plan-box-code"><?= e($plan['plan_code']) ?></div>
                                <div class="plan-box-price">
                                    TSh <?= number_format($plan['price']) ?>
                                    <small>/ <?= ucfirst($plan['billing_cycle']) ?></small>
                                </div>
                            </div>

                            <div class="plan-box-body">
                                <ul class="plan-box-features">
                                    <li><i class="fas fa-check"></i> <?= (int)$plan['trial_days'] ?> days free trial</li>
                                    <li><i class="fas fa-check"></i> <?= (int)$plan['max_employees'] ?> employees</li>
                                    <li><i class="fas fa-check"></i> <?= number_format($plan['max_products']) ?> products</li>
                                    <li><i class="fas fa-check"></i> <?= (int)$plan['max_branches'] ?> branch<?= $plan['max_branches'] > 1 ? 'es' : '' ?></li>
                                </ul>

                                <div class="plan-box-stats">
                                    <div class="plan-box-stat">
                                        <div class="plan-box-stat-value"><?= (int)$plan['pharmacy_count'] ?></div>
                                        <div class="plan-box-stat-label">Pharmacies</div>
                                    </div>
                                    <div class="plan-box-stat">
                                        <div class="plan-box-stat-value"><?= (int)$plan['grace_days'] ?></div>
                                        <div class="plan-box-stat-label">Grace Days</div>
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
                                        onclick="confirmDeletePlan(<?= (int)$plan['id'] ?>, '<?= e(addslashes($plan['plan_name'])) ?>')">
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
                                <option value="monthly">Monthly</option>
                                <option value="annual">Annual</option>
                            </select>
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-money-bill"></i> Price (TSh) <span class="required">*</span></label>
                            <input type="number" name="price" id="planPrice" class="form-input" required min="0" step="100" placeholder="0">
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-clock"></i> Trial Days</label>
                            <input type="number" name="trial_days" id="planTrial" class="form-input" min="0" value="14">
                        </div>

                        <div class="form-field">
                            <label><i class="fas fa-hourglass-half"></i> Grace Days</label>
                            <input type="number" name="grace_days" id="planGrace" class="form-input" min="0" value="7">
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
        function openPlanModal(plan) {
            const modal = document.getElementById('planModal');
            const title = document.getElementById('planModalTitle');
            const action = document.getElementById('planAction');
            const form = document.getElementById('planForm');

            if (plan && plan.id) {
                // EDIT
                title.textContent = 'Edit Package';
                action.value = 'edit';
                document.getElementById('planId').value = plan.id;
                document.getElementById('planName').value = plan.plan_name || '';
                document.getElementById('planCode').value = plan.plan_code || '';
                document.getElementById('planBilling').value = plan.billing_cycle || 'monthly';
                document.getElementById('planPrice').value = plan.price || 0;
                document.getElementById('planTrial').value = plan.trial_days || 14;
                document.getElementById('planGrace').value = plan.grace_days || 7;
                document.getElementById('planEmployees').value = plan.max_employees || 5;
                document.getElementById('planProducts').value = plan.max_products || 1000;
                document.getElementById('planBranches').value = plan.max_branches || 1;
                document.getElementById('planActive').value = plan.is_active ? '1' : '0';
            } else {
                // ADD
                title.textContent = 'Add Package';
                action.value = 'add';
                form.reset();
                document.getElementById('planId').value = 0;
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

        // Close modal on backdrop click
        document.getElementById('planModal').addEventListener('click', function(e) {
            if (e.target === this) closePlanModal();
        });

        // Close on ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closePlanModal();
        });

        // ---- Delete ----
        function confirmDeletePlan(id, name) {
            if (confirm('Are you sure you want to delete "' + name + '"?\n\nPharmacies using this plan will be set to no plan.')) {
                document.getElementById('deletePlanId').value = id;
                document.getElementById('deletePlanForm').submit();
            }
        }
    </script>

</body>
</html>