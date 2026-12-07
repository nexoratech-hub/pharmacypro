<?php
// ================================================================
// FILE: includes/super-admin-sidebar.php
// Sidebar + CSS yake mwenyewe (self-contained)
// Inahitaji: $current_page, $super_admin_name
// ================================================================
?>

<style>
/* ============================================================
   SIDEBAR — SOLID BLUE #007EFF (self-contained CSS)
   ============================================================ */
.sa-sidebar {
    position: fixed;
    top: 0; left: 0;
    width: 270px;
    height: 100vh;
    background: #007EFF;
    color: #fff;
    z-index: 1000;
    display: flex;
    flex-direction: column;
    transition: width 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    overflow: hidden;
    box-shadow: 4px 0 32px rgba(0, 126, 255, 0.3);
    border-right: 1px solid rgba(255, 255, 255, 0.08);
}

/* Logo */
.sa-logo {
    padding: 1.25rem;
    display: flex;
    align-items: center;
    gap: 0.85rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    min-height: 70px;
    position: relative;
    z-index: 1;
}

.sa-logo-icon {
    width: 44px; height: 44px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15), inset 0 1px 0 rgba(255, 255, 255, 0.25);
    color: #fff;
}

.sa-logo-text { white-space: nowrap; transition: opacity 0.3s ease; }
.sa-logo-text h1 { font-size: 1.1rem; font-weight: 800; margin: 0; letter-spacing: -0.02em; color: #fff; }
.sa-logo-text p { font-size: 0.68rem; margin: 0; color: rgba(255, 255, 255, 0.8); text-transform: uppercase; letter-spacing: 0.08em; font-weight: 700; }

/* Nav */
.sa-nav {
    flex: 1;
    padding: 1rem 0.75rem;
    overflow-y: auto;
    overflow-x: hidden;
    position: relative;
    z-index: 1;
}

.sa-nav::-webkit-scrollbar { width: 4px; }
.sa-nav::-webkit-scrollbar-track { background: transparent; }
.sa-nav::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.3); border-radius: 2px; }

.sa-nav-label {
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: rgba(255, 255, 255, 0.7);
    font-weight: 700;
    padding: 0.85rem 0.85rem 0.5rem;
    white-space: nowrap;
}

.sa-nav-link {
    display: flex;
    align-items: center;
    gap: 0.85rem;
    padding: 0.72rem 0.85rem;
    color: rgba(255, 255, 255, 0.9);
    text-decoration: none;
    border-radius: 11px;
    font-size: 0.88rem;
    font-weight: 500;
    margin-bottom: 0.2rem;
    transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
    position: relative;
    border: 1px solid transparent;
}

.sa-nav-link i { width: 20px; text-align: center; font-size: 1rem; flex-shrink: 0; }
.sa-nav-link span { transition: opacity 0.3s ease; }

.sa-nav-link:hover {
    background: rgba(255, 255, 255, 0.15);
    color: #fff;
    border-color: rgba(255, 255, 255, 0.15);
    transform: translateX(2px);
}

.sa-nav-link.active {
    background: #ffffff;
    color: #007EFF;
    font-weight: 700;
    border-color: rgba(255, 255, 255, 0.3);
    box-shadow: 0 6px 18px -2px rgba(0, 0, 0, 0.15), inset 0 1px 0 rgba(255, 255, 255, 0.5);
}
.sa-nav-link.active i { color: #007EFF; }

/* Footer */
.sa-sidebar-footer {
    padding: 1rem;
    border-top: 1px solid rgba(255, 255, 255, 0.15);
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.sa-user-card {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.65rem;
    background: rgba(255, 255, 255, 0.12);
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(10px);
    transition: all 0.2s ease;
}
.sa-user-card:hover { background: rgba(255, 255, 255, 0.18); border-color: rgba(255, 255, 255, 0.25); }

.sa-user-avatar {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.85rem;
    flex-shrink: 0;
    color: #007EFF;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);
    border: 2px solid rgba(255, 255, 255, 0.3);
}

.sa-user-info { overflow: hidden; white-space: nowrap; transition: opacity 0.3s ease; }
.sa-user-info h4 { font-size: 0.83rem; margin: 0; font-weight: 600; color: #fff; }
.sa-user-info p { font-size: 0.7rem; margin: 0; color: rgba(255, 255, 255, 0.8); }

/* Logout */
.sa-logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.6rem;
    padding: 0.72rem 0.85rem;
    background: rgba(239, 68, 68, 0.2);
    border: 1px solid rgba(239, 68, 68, 0.4);
    border-radius: 11px;
    color: #FEE2E2;
    text-decoration: none;
    font-size: 0.88rem;
    font-weight: 600;
    transition: all 0.22s ease;
    white-space: nowrap;
}
.sa-logout-btn:hover {
    background: #EF4444;
    border-color: #EF4444;
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 6px 18px -2px rgba(239, 68, 68, 0.5);
}
.sa-logout-btn i { font-size: 0.95rem; }

/* Overlay (mobile) */
.sa-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(2px);
    z-index: 999;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}
body.sidebar-open .sa-overlay { opacity: 1; visibility: visible; }

/* Mobile — sidebar inafichwa */
@media (max-width: 991.98px) {
    .sa-sidebar {
        transform: translateX(-100%);
        box-shadow: 4px 0 40px rgba(0, 0, 0, 0.4);
    }
    body.sidebar-open .sa-sidebar { transform: translateX(0); }
}

/* Collapsed (desktop) */
body.sidebar-collapsed .sa-sidebar { width: 80px; }
body.sidebar-collapsed .sa-logo-text,
body.sidebar-collapsed .sa-nav-label,
body.sidebar-collapsed .sa-nav-link span,
body.sidebar-collapsed .sa-user-info,
body.sidebar-collapsed .sa-logout-btn span { opacity: 0; pointer-events: none; }
body.sidebar-collapsed .sa-nav-link { justify-content: center; }
body.sidebar-collapsed .sa-logo { justify-content: center; padding-left: 0; padding-right: 0; }
body.sidebar-collapsed .sa-user-card { justify-content: center; padding: 0.4rem; }
body.sidebar-collapsed .sa-logout-btn { justify-content: center; padding: 0.65rem; }
</style>

<!-- HTML ya Sidebar -->
<div class="sa-overlay" onclick="toggleSidebar()"></div>

<aside class="sa-sidebar">
    <div class="sa-logo">
        <div class="sa-logo-icon"><i class="fas fa-crown"></i></div>
        <div class="sa-logo-text">
            <h1>BismartTech</h1>
            <p>Super Admin</p>
        </div>
    </div>

    <nav class="sa-nav">
        <div class="sa-nav-label">Main</div>
        <a href="<?= APP_URL ?>/super-admin/index.php" class="sa-nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i><span>Dashboard</span>
        </a>
        <a href="<?= APP_URL ?>/super-admin/pharmacies.php" class="sa-nav-link <?= in_array($current_page, ['pharmacies.php','pharmacy-view.php','pharmacy-add.php','pharmacy-edit.php']) ? 'active' : '' ?>">
            <i class="fas fa-hospital"></i><span>Pharmacies</span>
        </a>
        <a href="<?= APP_URL ?>/super-admin/plans.php" class="sa-nav-link <?= $current_page === 'plans.php' ? 'active' : '' ?>">
            <i class="fas fa-box-open"></i><span>Plans</span>
        </a>
        <a href="<?= APP_URL ?>/super-admin/subscriptions.php" class="sa-nav-link <?= $current_page === 'subscriptions.php' ? 'active' : '' ?>">
            <i class="fas fa-rotate"></i><span>Subscriptions</span>
        </a>

        <div class="sa-nav-label">Finance</div>
        <a href="<?= APP_URL ?>/super-admin/payments.php" class="sa-nav-link <?= $current_page === 'payments.php' ? 'active' : '' ?>">
            <i class="fas fa-money-bill-wave"></i><span>Payments</span>
        </a>

        <div class="sa-nav-label">System</div>
        <a href="<?= APP_URL ?>/super-admin/announcements.php" class="sa-nav-link <?= $current_page === 'announcements.php' ? 'active' : '' ?>">
            <i class="fas fa-bullhorn"></i><span>Announcements</span>
        </a>
        <a href="<?= APP_URL ?>/super-admin/tickets.php" class="sa-nav-link <?= $current_page === 'tickets.php' ? 'active' : '' ?>">
            <i class="fas fa-life-ring"></i><span>Support Tickets</span>
        </a>
        <a href="<?= APP_URL ?>/super-admin/activity-logs.php" class="sa-nav-link <?= $current_page === 'activity-logs.php' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-list"></i><span>Activity Logs</span>
        </a>
        <a href="<?= APP_URL ?>/super-admin/settings.php" class="sa-nav-link <?= $current_page === 'settings.php' ? 'active' : '' ?>">
            <i class="fas fa-gear"></i><span>Settings</span>
        </a>
    </nav>

    <div class="sa-sidebar-footer">
        <div class="sa-user-card">
            <div class="sa-user-avatar"><?= strtoupper(substr($super_admin_name, 0, 1)) ?></div>
            <div class="sa-user-info">
                <h4><?= e($super_admin_name) ?></h4>
                <p>Super Admin</p>
            </div>
        </div>
        <a href="<?= APP_URL ?>/auth/logout.php" class="sa-logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>