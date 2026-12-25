<?php
// ================================================================
// FILE: includes/super-admin-sidebar.php
// Professional Super Admin Sidebar — Deep Green #05472A
// ✅ Logo ya platform (logo.png) badala ya crown icon
// ✅ Desktop: sidebar (kushoto)
// ✅ Mobile: bottom navigation (5 items tu)
// ================================================================
?>

<style>
/* ============================================================
   SUPER ADMIN SIDEBAR — DEEP GREEN #05472A
   ============================================================ */

.sa-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 280px;
    height: 100vh;
    background: linear-gradient(180deg, #05472A 0%, #043D24 50%, #032E1B 100%);
    color: #D1FAE5;
    z-index: 1000;
    display: flex;
    flex-direction: column;
    transition: width 0.3s cubic-bezier(0.16, 1, 0.3, 1),
                transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    overflow: hidden;
    border-right: 1px solid rgba(255, 255, 255, 0.06);
    box-shadow: 4px 0 24px rgba(0, 0, 0, 0.35);
}

.sa-sidebar::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 200px;
    background: radial-gradient(ellipse at top, rgba(16, 185, 129, 0.15) 0%, transparent 70%);
    pointer-events: none;
    z-index: 0;
}

/* ============================================================
   LOGO — with platform logo image
   ============================================================ */
.sa-logo {
    padding: 1.25rem;
    display: flex;
    align-items: center;
    gap: 0.85rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    min-height: 72px;
    flex-shrink: 0;
    position: relative;
    z-index: 1;
}

/* Logo icon — with image */
.sa-logo-icon {
    width: 46px;
    height: 46px;
    background: #ffffff;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 6px 16px rgba(16, 185, 129, 0.45),
                inset 0 1px 0 rgba(255, 255, 255, 0.25);
    position: relative;
    overflow: hidden;
    padding: 4px;
}

.sa-logo-icon img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    border-radius: 8px;
    display: block;
}

/* Fallback: kama logo.png haipo, onyesha icon */
.sa-logo-icon .fallback-icon {
    font-size: 1.15rem;
    color: #05472A;
    display: none;
}

.sa-logo-icon img.error ~ .fallback-icon {
    display: flex;
}

.sa-logo-text {
    white-space: nowrap;
    transition: opacity 0.3s ease;
    min-width: 0;
    flex: 1;
}

.sa-logo-text h1 {
    font-size: 1.05rem;
    font-weight: 800;
    margin: 0;
    letter-spacing: -0.02em;
    color: #fff;
    line-height: 1.2;
}

.sa-logo-text p {
    font-size: 0.62rem;
    margin: 3px 0 0;
    color: #6EE7B7;
    text-transform: uppercase;
    letter-spacing: 0.12em;
    font-weight: 700;
}

.sa-logo-version {
    font-size: 0.55rem;
    padding: 2px 6px;
    border-radius: 4px;
    background: rgba(16, 185, 129, 0.2);
    color: #6EE7B7;
    font-weight: 700;
    letter-spacing: 0.05em;
    margin-left: auto;
    border: 1px solid rgba(16, 185, 129, 0.3);
    white-space: nowrap;
}

/* ============================================================
   NAVIGATION
   ============================================================ */
.sa-nav {
    flex: 1;
    padding: 1rem 0.75rem 0.5rem;
    overflow-y: auto;
    overflow-x: hidden;
    position: relative;
    z-index: 1;
}

.sa-nav::-webkit-scrollbar { width: 3px; }
.sa-nav::-webkit-scrollbar-track { background: transparent; }
.sa-nav::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.15);
    border-radius: 2px;
}
.sa-nav::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.25);
}

.sa-nav-label {
    font-size: 0.62rem;
    text-transform: uppercase;
    letter-spacing: 0.12em;
    color: rgba(209, 250, 229, 0.5);
    font-weight: 800;
    padding: 1rem 0.85rem 0.5rem;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.sa-nav-label::after {
    content: '';
    flex: 1;
    height: 1px;
    background: linear-gradient(90deg, rgba(255, 255, 255, 0.1), transparent);
}

.sa-nav-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.55rem 0.75rem;
    color: rgba(209, 250, 229, 0.85);
    text-decoration: none;
    border-radius: 10px;
    font-size: 0.86rem;
    font-weight: 500;
    margin-bottom: 0.15rem;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
    position: relative;
    border: 1px solid transparent;
    cursor: pointer;
}

.sa-nav-link .sa-nav-icon {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
    flex-shrink: 0;
    transition: all 0.2s ease;
    background: rgba(255, 255, 255, 0.05);
    color: rgba(209, 250, 229, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.05);
}

.sa-nav-link[data-color="emerald"] .sa-nav-icon   { color: #6EE7B7; background: rgba(16, 185, 129, 0.15); border-color: rgba(16, 185, 129, 0.2); }
.sa-nav-link[data-color="teal"] .sa-nav-icon      { color: #5EEAD4; background: rgba(20, 184, 166, 0.15); border-color: rgba(20, 184, 166, 0.2); }
.sa-nav-link[data-color="lime"] .sa-nav-icon      { color: #BEF264; background: rgba(132, 204, 22, 0.15); border-color: rgba(132, 204, 22, 0.2); }
.sa-nav-link[data-color="blue"] .sa-nav-icon      { color: #60A5FA; background: rgba(59, 130, 246, 0.15); border-color: rgba(59, 130, 246, 0.2); }
.sa-nav-link[data-color="cyan"] .sa-nav-icon      { color: #22D3EE; background: rgba(6, 182, 212, 0.15); border-color: rgba(6, 182, 212, 0.2); }
.sa-nav-link[data-color="amber"] .sa-nav-icon     { color: #FBBF24; background: rgba(245, 158, 11, 0.15); border-color: rgba(245, 158, 11, 0.2); }
.sa-nav-link[data-color="orange"] .sa-nav-icon    { color: #FB923C; background: rgba(249, 115, 22, 0.15); border-color: rgba(249, 115, 22, 0.2); }
.sa-nav-link[data-color="purple"] .sa-nav-icon    { color: #A78BFA; background: rgba(139, 92, 246, 0.15); border-color: rgba(139, 92, 246, 0.2); }
.sa-nav-link[data-color="red"] .sa-nav-icon       { color: #F87171; background: rgba(239, 68, 68, 0.15); border-color: rgba(239, 68, 68, 0.2); }
.sa-nav-link[data-color="pink"] .sa-nav-icon      { color: #F472B6; background: rgba(236, 72, 153, 0.15); border-color: rgba(236, 72, 153, 0.2); }

.sa-nav-link span.sa-nav-text {
    transition: opacity 0.3s ease;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    flex: 1;
}

/* HOVER — WHITE */
.sa-nav-link:hover {
    background: #ffffff;
    color: #05472A;
    border-color: #ffffff;
    box-shadow: 0 6px 18px -4px rgba(0, 0, 0, 0.3),
                inset 0 1px 0 rgba(255, 255, 255, 0.5);
    transform: translateX(2px);
}

.sa-nav-link:hover span.sa-nav-text {
    color: #05472A;
    font-weight: 700;
}

.sa-nav-link:hover .sa-nav-icon {
    background: rgba(5, 71, 42, 0.1);
    border-color: rgba(5, 71, 42, 0.2);
    color: #05472A;
    transform: scale(1.05);
}

/* ACTIVE — WHITE */
.sa-nav-link.active {
    background: #ffffff;
    color: #05472A;
    font-weight: 700;
    border-color: #ffffff;
    box-shadow: 0 6px 18px -2px rgba(0, 0, 0, 0.25),
                inset 0 1px 0 rgba(255, 255, 255, 0.5);
}

.sa-nav-link.active::before {
    content: '';
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 3px;
    height: 60%;
    background: #05472A;
    border-radius: 0 3px 3px 0;
}

.sa-nav-link.active span.sa-nav-text {
    color: #05472A;
    font-weight: 700;
}

.sa-nav-link.active .sa-nav-icon {
    background: rgba(5, 71, 42, 0.1);
    border-color: rgba(5, 71, 42, 0.2);
    color: #05472A;
    box-shadow: none;
}

/* Badge */
.sa-nav-badge {
    font-size: 0.6rem;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 10px;
    background: rgba(239, 68, 68, 0.25);
    color: #FCA5A5;
    border: 1px solid rgba(239, 68, 68, 0.35);
    margin-left: auto;
    flex-shrink: 0;
}

.sa-nav-link.active .sa-nav-badge,
.sa-nav-link:hover .sa-nav-badge {
    background: rgba(5, 71, 42, 0.15);
    color: #05472A;
    border-color: rgba(5, 71, 42, 0.25);
}

/* ============================================================
   FOOTER
   ============================================================ */
.sa-sidebar-footer {
    padding: 0.85rem 1rem 1rem;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    flex-shrink: 0;
    position: relative;
    z-index: 1;
    background: rgba(0, 0, 0, 0.2);
}

.sa-user-card {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.6rem;
    background: rgba(255, 255, 255, 0.04);
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    transition: all 0.2s ease;
    position: relative;
}

.sa-user-card:hover {
    background: rgba(255, 255, 255, 0.08);
    border-color: rgba(255, 255, 255, 0.12);
}

.sa-user-avatar {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 0.85rem;
    color: #fff;
    flex-shrink: 0;
    box-shadow: 0 4px 10px rgba(16, 185, 129, 0.4);
    position: relative;
}

.sa-user-avatar::after {
    content: '';
    position: absolute;
    bottom: -2px;
    right: -2px;
    width: 11px;
    height: 11px;
    border-radius: 50%;
    background: #10B981;
    border: 2px solid #05472A;
    box-shadow: 0 0 6px rgba(16, 185, 129, 0.8);
}

.sa-user-info {
    overflow: hidden;
    white-space: nowrap;
    min-width: 0;
    flex: 1;
}

.sa-user-info h4 {
    font-size: 0.82rem;
    margin: 0;
    font-weight: 700;
    color: #F1F5F9;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sa-user-info p {
    font-size: 0.68rem;
    margin: 0;
    color: rgba(209, 250, 229, 0.7);
    font-weight: 500;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    display: flex;
    align-items: center;
    gap: 4px;
}

.sa-user-info p i {
    font-size: 0.55rem;
    color: #6EE7B7;
}

.sa-logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    padding: 0.7rem 0.85rem;
    background: rgba(239, 68, 68, 0.12);
    border: 1px solid rgba(239, 68, 68, 0.25);
    border-radius: 10px;
    color: #FCA5A5;
    text-decoration: none;
    font-size: 0.82rem;
    font-weight: 600;
    transition: all 0.2s ease;
    white-space: nowrap;
    font-family: inherit;
}

.sa-logout-btn:hover {
    background: #EF4444;
    border-color: #EF4444;
    color: #fff;
    transform: translateY(-1px);
    box-shadow: 0 6px 16px -4px rgba(239, 68, 68, 0.5);
}

.sa-logout-btn i {
    font-size: 0.85rem;
}

.sa-sidebar-version {
    text-align: center;
    font-size: 0.6rem;
    color: rgba(209, 250, 229, 0.4);
    font-weight: 600;
    letter-spacing: 0.05em;
    padding-top: 0.25rem;
}

.sa-sidebar-version strong {
    color: rgba(209, 250, 229, 0.6);
}

/* ============================================================
   OVERLAY
   ============================================================ */
.sa-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(2px);
    z-index: 999;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

body.sidebar-open .sa-overlay {
    opacity: 1;
    visibility: visible;
}

/* ============================================================
   MOBILE BOTTOM NAVIGATION — 5 ITEMS
   ============================================================ */
.sa-bottom-nav {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    height: 64px;
    background: #05472A;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    z-index: 998;
    padding: 0 0.5rem;
    box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.25);
    justify-content: space-around;
    align-items: center;
}

.sa-bottom-nav-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
    padding: 0.35rem 0.5rem;
    border-radius: 10px;
    color: rgba(209, 250, 229, 0.7);
    text-decoration: none;
    font-size: 0.58rem;
    font-weight: 600;
    transition: all 0.2s ease;
    flex: 1;
    max-width: 80px;
    min-width: 0;
    position: relative;
}

.sa-bottom-nav-item i {
    font-size: 1.05rem;
    transition: transform 0.2s ease;
}

.sa-bottom-nav-item .bottom-label {
    font-size: 0.55rem;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
    text-align: center;
    line-height: 1;
}

.sa-bottom-nav-item:hover {
    color: #fff;
    background: rgba(255, 255, 255, 0.08);
}

.sa-bottom-nav-item.active {
    color: #fff;
    background: rgba(255, 255, 255, 0.15);
}

.sa-bottom-nav-item.active::before {
    content: '';
    position: absolute;
    top: -4px;
    left: 50%;
    transform: translateX(-50%);
    width: 24px;
    height: 3px;
    background: #10B981;
    border-radius: 0 0 3px 3px;
}

.sa-bottom-nav-item.active i {
    transform: scale(1.08);
    color: #fff;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991.98px) {
    .sa-sidebar {
        transform: translateX(-100%);
        box-shadow: 4px 0 32px rgba(0, 0, 0, 0.5);
    }
    body.sidebar-open .sa-sidebar {
        transform: translateX(0);
    }
    .sa-bottom-nav {
        display: flex;
    }
    body {
        padding-bottom: 64px;
    }
}

/* ============================================================
   COLLAPSED (desktop)
   ============================================================ */
body.sidebar-collapsed .sa-sidebar {
    width: 76px;
}

body.sidebar-collapsed .sa-logo-text,
body.sidebar-collapsed .sa-nav-label,
body.sidebar-collapsed .sa-nav-text,
body.sidebar-collapsed .sa-nav-badge,
body.sidebar-collapsed .sa-user-info,
body.sidebar-collapsed .sa-logout-btn span,
body.sidebar-collapsed .sa-sidebar-version {
    opacity: 0;
    pointer-events: none;
    width: 0;
    overflow: hidden;
}

body.sidebar-collapsed .sa-nav-label {
    padding: 0.6rem 0;
    text-align: center;
    height: 1px;
    margin: 0.5rem 0.5rem;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

body.sidebar-collapsed .sa-nav-link {
    justify-content: center;
    padding: 0.55rem;
}

body.sidebar-collapsed .sa-nav-link .sa-nav-icon {
    width: 38px;
    height: 38px;
}

body.sidebar-collapsed .sa-logo {
    justify-content: center;
    padding: 1rem 0;
}

body.sidebar-collapsed .sa-logo-icon {
    width: 44px;
    height: 44px;
}

body.sidebar-collapsed .sa-user-card {
    justify-content: center;
    padding: 0.5rem;
}

body.sidebar-collapsed .sa-logout-btn {
    justify-content: center;
    padding: 0.7rem;
}

body.sidebar-collapsed .sa-nav-link::after {
    content: attr(data-tooltip);
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%) translateX(8px);
    padding: 0.4rem 0.75rem;
    background: #05472A;
    color: #fff;
    font-size: 0.78rem;
    font-weight: 600;
    border-radius: 8px;
    white-space: nowrap;
    opacity: 0;
    pointer-events: none;
    transition: all 0.2s ease;
    z-index: 1001;
    border: 1px solid rgba(110, 231, 183, 0.3);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
    margin-left: 8px;
}

body.sidebar-collapsed .sa-nav-link:hover::after {
    opacity: 1;
    transform: translateY(-50%) translateX(0);
}
</style>

<!-- Overlay -->
<div class="sa-overlay" onclick="toggleSidebar()"></div>

<!-- ============================================================
     DESKTOP SIDEBAR
     ============================================================ -->
<aside class="sa-sidebar">

    <!-- LOGO — with platform logo image -->
    <div class="sa-logo">
        <div class="sa-logo-icon">
            <img src="<?= APP_URL ?>/assets/img/logo.png"
                 alt="<?= e($super_admin_name ?? 'BismartTech') ?>"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <i class="fas fa-crown fallback-icon"></i>
        </div>
        <div class="sa-logo-text">
            <h1>BismartTech</h1>
            <p>Super Admin</p>
        </div>
        <span class="sa-logo-version">v1.0</span>
    </div>

    <!-- NAVIGATION -->
    <nav class="sa-nav">

        <div class="sa-nav-label">Main</div>

        <a href="<?= APP_URL ?>/super-admin/index.php"
           class="sa-nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>"
           data-color="emerald"
           data-tooltip="Dashboard">
            <div class="sa-nav-icon"><i class="fas fa-chart-pie"></i></div>
            <span class="sa-nav-text">Dashboard</span>
        </a>

        <a href="<?= APP_URL ?>/super-admin/pharmacies.php"
           class="sa-nav-link <?= in_array($current_page, ['pharmacies.php','pharmacy-view.php','pharmacy-add.php','pharmacy-edit.php']) ? 'active' : '' ?>"
           data-color="teal"
           data-tooltip="Pharmacies">
            <div class="sa-nav-icon"><i class="fas fa-hospital"></i></div>
            <span class="sa-nav-text">Pharmacies</span>
        </a>

        <a href="<?= APP_URL ?>/super-admin/plans.php"
           class="sa-nav-link <?= $current_page === 'plans.php' ? 'active' : '' ?>"
           data-color="lime"
           data-tooltip="Plans">
            <div class="sa-nav-icon"><i class="fas fa-box-open"></i></div>
            <span class="sa-nav-text">Plans</span>
        </a>

        <a href="<?= APP_URL ?>/super-admin/subscriptions.php"
           class="sa-nav-link <?= $current_page === 'subscriptions.php' ? 'active' : '' ?>"
           data-color="blue"
           data-tooltip="Subscriptions">
            <div class="sa-nav-icon"><i class="fas fa-rotate"></i></div>
            <span class="sa-nav-text">Subscriptions</span>
        </a>

        <div class="sa-nav-label">Finance</div>

        <a href="<?= APP_URL ?>/super-admin/payments.php"
           class="sa-nav-link <?= $current_page === 'payments.php' ? 'active' : '' ?>"
           data-color="amber"
           data-tooltip="Payments">
            <div class="sa-nav-icon"><i class="fas fa-money-bill-wave"></i></div>
            <span class="sa-nav-text">Payments</span>
        </a>

        <div class="sa-nav-label">System</div>

        <a href="<?= APP_URL ?>/super-admin/announcements.php"
           class="sa-nav-link <?= $current_page === 'announcements.php' ? 'active' : '' ?>"
           data-color="cyan"
           data-tooltip="Announcements">
            <div class="sa-nav-icon"><i class="fas fa-bullhorn"></i></div>
            <span class="sa-nav-text">Announcements</span>
        </a>

        <a href="<?= APP_URL ?>/super-admin/tickets.php"
           class="sa-nav-link <?= $current_page === 'tickets.php' ? 'active' : '' ?>"
           data-color="orange"
           data-tooltip="Support Tickets">
            <div class="sa-nav-icon"><i class="fas fa-life-ring"></i></div>
            <span class="sa-nav-text">Support Tickets</span>
        </a>

        <a href="<?= APP_URL ?>/super-admin/activity-logs.php"
           class="sa-nav-link <?= $current_page === 'activity-logs.php' ? 'active' : '' ?>"
           data-color="purple"
           data-tooltip="Activity Logs">
            <div class="sa-nav-icon"><i class="fas fa-clipboard-list"></i></div>
            <span class="sa-nav-text">Activity Logs</span>
        </a>

        <a href="<?= APP_URL ?>/super-admin/settings.php"
           class="sa-nav-link <?= $current_page === 'settings.php' ? 'active' : '' ?>"
           data-color="red"
           data-tooltip="Settings">
            <div class="sa-nav-icon"><i class="fas fa-gear"></i></div>
            <span class="sa-nav-text">Settings</span>
        </a>

    </nav>

    <!-- FOOTER -->
    <div class="sa-sidebar-footer">

        <div class="sa-user-card">
            <div class="sa-user-avatar">
                <?= strtoupper(substr($super_admin_name ?? 'SA', 0, 1)) ?>
            </div>
            <div class="sa-user-info">
                <h4><?= e($super_admin_name ?? 'Super Admin') ?></h4>
                <p><i class="fas fa-circle"></i> Online</p>
            </div>
        </div>

        <a href="<?= APP_URL ?>/auth/logout.php" class="sa-logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>

        <div class="sa-sidebar-version">
            <strong>BismartTech</strong> · v1.0
        </div>

    </div>

</aside>

<!-- ============================================================
     MOBILE BOTTOM NAVIGATION — 5 ITEMS
     ✅ Dashboard, Pharmacies, Plans, Payments, Tickets
     ============================================================ -->
<nav class="sa-bottom-nav">

    <a href="<?= APP_URL ?>/super-admin/index.php"
       class="sa-bottom-nav-item <?= $current_page === 'index.php' ? 'active' : '' ?>"
       title="Dashboard">
        <i class="fas fa-chart-pie"></i>
        <span class="bottom-label">Dashboard</span>
    </a>

    <a href="<?= APP_URL ?>/super-admin/pharmacies.php"
       class="sa-bottom-nav-item <?= in_array($current_page, ['pharmacies.php','pharmacy-view.php','pharmacy-add.php','pharmacy-edit.php']) ? 'active' : '' ?>"
       title="Pharmacies">
        <i class="fas fa-hospital"></i>
        <span class="bottom-label">Pharmacies</span>
    </a>

    <a href="<?= APP_URL ?>/super-admin/plans.php"
       class="sa-bottom-nav-item <?= $current_page === 'plans.php' ? 'active' : '' ?>"
       title="Plans">
        <i class="fas fa-box-open"></i>
        <span class="bottom-label">Plans</span>
    </a>

    <a href="<?= APP_URL ?>/super-admin/payments.php"
       class="sa-bottom-nav-item <?= $current_page === 'payments.php' ? 'active' : '' ?>"
       title="Payments">
        <i class="fas fa-money-bill-wave"></i>
        <span class="bottom-label">Payments</span>
    </a>

    <a href="<?= APP_URL ?>/super-admin/tickets.php"
       class="sa-bottom-nav-item <?= $current_page === 'tickets.php' ? 'active' : '' ?>"
       title="Tickets">
        <i class="fas fa-life-ring"></i>
        <span class="bottom-label">Tickets</span>
    </a>

</nav>