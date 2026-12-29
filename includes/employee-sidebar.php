<?php
// ================================================================
// FILE: includes/employee-sidebar.php
// Employee Sidebar — GREEN THEME (#05472A)
// ================================================================

$current_page = basename($_SERVER['PHP_SELF']);
$sb_user = Auth::user();
$sb_name = $sb_user['full_name'] ?? 'Employee';
$sb_role = $sb_user['role_name'] ?? 'Employee';
$sb_pharmacy = $sb_user['pharmacy_name'] ?? 'My Pharmacy';

// Menu items
$nav_items = [
    ['code' => 'index.php',     'label' => 'Dashboard',  'icon' => 'fa-house',                'link' => '/employee/index.php'],
    ['code' => 'pos.php',       'label' => 'POS',        'icon' => 'fa-cash-register',        'link' => '/employee/pos.php'],
    ['code' => 'sales.php',     'label' => 'My Sales',   'icon' => 'fa-receipt',              'link' => '/employee/sales.php'],
    ['code' => 'debts.php',     'label' => 'My Debts',   'icon' => 'fa-hand-holding-dollar',  'link' => '/employee/debts.php'],
    ['code' => 'profile.php',   'label' => 'My Profile', 'icon' => 'fa-user',                 'link' => '/employee/profile.php'],
];
?>
<style>
    aside.emp-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 280px;
        height: 100vh;
        background: linear-gradient(180deg, #05472A 0%, #043D24 50%, #032E1B 100%);
        color: #fff;
        z-index: 1000;
        display: flex;
        flex-direction: column;
        transition: width 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        overflow: hidden;
    }

    body.sidebar-collapsed aside.emp-sidebar {
        width: 76px;
    }

    @media (max-width: 991.98px) {
        aside.emp-sidebar {
            transform: translateX(-100%);
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        body.sidebar-open aside.emp-sidebar {
            transform: translateX(0);
        }
    }

    .emp-sidebar::before {
        content: '';
        position: absolute;
        inset: 0;
        background:
            radial-gradient(circle at 20% 20%, rgba(16, 185, 129, 0.25), transparent 50%),
            radial-gradient(circle at 80% 80%, rgba(52, 211, 153, 0.15), transparent 50%);
        pointer-events: none;
    }

    .emp-sidebar-inner {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    /* Brand */
    .emp-sb-brand {
        padding: 1.25rem 1rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        text-decoration: none;
        color: #fff;
        min-height: 70px;
    }
    .emp-sb-brand-icon {
        width: 40px; height: 40px;
        border-radius: 11px;
        background: rgba(255, 255, 255, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.25);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
        color: #fff;
    }
    .emp-sb-brand-text {
        flex: 1;
        min-width: 0;
        transition: opacity 0.2s ease;
    }
    .emp-sb-brand-text h1 {
        font-size: 1rem;
        font-weight: 800;
        margin: 0;
        letter-spacing: -0.02em;
        color: #fff;
        white-space: nowrap;
    }
    .emp-sb-brand-text p {
        font-size: 0.65rem;
        margin: 0;
        color: rgba(255, 255, 255, 0.7);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    body.sidebar-collapsed .emp-sb-brand-text { opacity: 0; }

    /* Nav */
    .emp-sb-nav {
        flex: 1;
        overflow-y: auto;
        padding: 0.75rem 0.75rem;
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
    }
    .emp-sb-nav::-webkit-scrollbar { width: 4px; }
    .emp-sb-nav::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 2px; }

    .emp-sb-section-label {
        font-size: 0.62rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: rgba(255, 255, 255, 0.5);
        padding: 0.5rem 0.75rem 0.25rem;
        transition: opacity 0.2s ease;
    }
    body.sidebar-collapsed .emp-sb-section-label { opacity: 0; }

    .emp-sb-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.65rem 0.75rem;
        border-radius: 10px;
        color: rgba(255, 255, 255, 0.85);
        text-decoration: none;
        font-size: 0.82rem;
        font-weight: 600;
        transition: all 0.2s ease;
        position: relative;
        white-space: nowrap;
    }
    .emp-sb-link i {
        width: 20px;
        text-align: center;
        font-size: 0.85rem;
        flex-shrink: 0;
    }
    .emp-sb-link span {
        flex: 1;
        transition: opacity 0.2s ease;
    }
    .emp-sb-link:hover {
        background: rgba(255, 255, 255, 0.12);
        color: #fff;
    }
    .emp-sb-link.active {
        background: rgba(16, 185, 129, 0.25);
        color: #fff;
        font-weight: 700;
        box-shadow: inset 3px 0 0 #6EE7B7;
    }
    body.sidebar-collapsed .emp-sb-link span { opacity: 0; }
    body.sidebar-collapsed .emp-sb-link { justify-content: center; padding: 0.65rem 0.5rem; }

    /* User profile footer */
    .emp-sb-user {
        padding: 0.75rem;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
    }
    .emp-sb-user-inner {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.5rem;
        background: rgba(255, 255, 255, 0.08);
        border-radius: 10px;
        border: 1px solid rgba(255, 255, 255, 0.12);
        min-width: 0;
    }
    .emp-sb-user-avatar {
        width: 34px; height: 34px;
        border-radius: 50%;
        background: linear-gradient(135deg, #10B981, #059669);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.78rem;
        flex-shrink: 0;
    }
    .emp-sb-user-info {
        flex: 1;
        min-width: 0;
        transition: opacity 0.2s ease;
    }
    .emp-sb-user-info strong {
        display: block;
        font-size: 0.75rem;
        font-weight: 700;
        color: #fff;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .emp-sb-user-info small {
        display: block;
        font-size: 0.65rem;
        color: rgba(255, 255, 255, 0.7);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    body.sidebar-collapsed .emp-sb-user-info { opacity: 0; }
    body.sidebar-collapsed .emp-sb-user { padding: 0.5rem; }
    body.sidebar-collapsed .emp-sb-user-inner { justify-content: center; padding: 0.5rem; }
</style>

<aside class="emp-sidebar" id="empSidebar">
    <div class="emp-sidebar-inner">

        <!-- Brand -->
        <a href="<?= APP_URL ?>/employee/index.php" class="emp-sb-brand">
            <div class="emp-sb-brand-icon">
                <i class="fas fa-prescription-bottle-medical"></i>
            </div>
            <div class="emp-sb-brand-text">
                <h1>PharmacyPro</h1>
                <p><?= e($sb_pharmacy) ?></p>
            </div>
        </a>

        <!-- Nav -->
        <nav class="emp-sb-nav">
            <div class="emp-sb-section-label">Menu</div>
            <?php foreach ($nav_items as $item):
                $is_active = ($current_page === $item['code']);
            ?>
                <a href="<?= APP_URL . $item['link'] ?>" class="emp-sb-link <?= $is_active ? 'active' : '' ?>">
                    <i class="fas <?= $item['icon'] ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- User -->
        <div class="emp-sb-user">
            <div class="emp-sb-user-inner">
                <div class="emp-sb-user-avatar">
                    <?= strtoupper(substr($sb_name, 0, 1)) ?>
                </div>
                <div class="emp-sb-user-info">
                    <strong><?= e($sb_name) ?></strong>
                    <small><?= e($sb_role) ?></small>
                </div>
            </div>
        </div>

    </div>
</aside>