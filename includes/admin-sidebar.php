<?php
// ================================================================
// FILE: includes/admin-sidebar.php
// Angular Material Style — Solid Green + Dark Mode
// ✅ Solid color (#05472A) — hakuna gradient
// ✅ Angular Material style — flat, 8px grid
// ✅ Dark mode — pure dark (#0F172A)
// ✅ Module-based menu visibility
// ✅ Branches limit check
// ✅ Mobile bottom navigation
// ✅ Logo upload
// ================================================================

if (!isset($pharmacy_id) && isset($current_user)) {
    $pharmacy_id = (int) ($current_user['pharmacy_id'] ?? 0);
}

if (!isset($pharmacy_name) && !empty($pharmacy_id)) {
    $row = DB::one("SELECT pharmacy_name, logo, subscription_plan_id FROM pharmacies WHERE id = ?", [$pharmacy_id]);
    $pharmacy_name = $row['pharmacy_name'] ?? 'My Pharmacy';
    $pharmacy_logo = $row['logo'] ?? null;
    $pharmacy_plan_id = $row['subscription_plan_id'] ?? null;
}

if (!isset($pharmacy_logo) && !empty($pharmacy_id)) {
    $row = DB::one("SELECT logo, subscription_plan_id FROM pharmacies WHERE id = ?", [$pharmacy_id]);
    $pharmacy_logo = $row['logo'] ?? null;
    $pharmacy_plan_id = $row['subscription_plan_id'] ?? null;
}

// ── Fetch pharmacy modules (enabled) ───────────────────────
$enabled_modules = [];
try {
    $rows = DB::all("
        SELECT m.module_code
        FROM pharmacy_modules pm
        INNER JOIN modules m ON m.id = pm.module_id
        WHERE pm.pharmacy_id = ? AND pm.is_enabled = 1
    ", [$pharmacy_id]);
    foreach ($rows as $r) {
        $enabled_modules[] = $r['module_code'];
    }
} catch (Exception $e) {
    error_log("Modules fetch error: " . $e->getMessage());
}

// ── Helper: check module ──────────────────────────────────
if (!function_exists('has_module')) {
    function has_module($code) {
        global $enabled_modules;
        return in_array($code, $enabled_modules, true);
    }
}

// ── Fetch plan limits ──────────────────────────────────────
$max_branches = 1;
if (!empty($pharmacy_plan_id)) {
    $plan = DB::one("SELECT max_branches FROM subscription_plans WHERE id = ?", [$pharmacy_plan_id]);
    if ($plan) {
        $max_branches = (int)$plan['max_branches'];
    }
}

// ── Branches menu visibility ───────────────────────────────
$show_branches_menu = false;
if (has_module('multibranch') && $max_branches > 1) {
    $show_branches_menu = true;
}

$pharmacy_name = $pharmacy_name ?? 'My Pharmacy';
$pharmacy_logo = $pharmacy_logo ?? null;
$full_name     = $full_name ?? 'Admin';
$role_label    = $role_label ?? 'Administrator';
?>

<!-- FAVICON -->
<link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
<link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">
<link rel="shortcut icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">

<style>
/* ============================================================
   DESIGN TOKENS — Angular Material Style
   ============================================================ */
:root {
    --sb-primary:        #05472A;
    --sb-primary-hover:  #043D24;
    --sb-primary-light:  #10B981;
    --sb-primary-50:     #ECFDF5;
    --sb-primary-100:    #D1FAE5;

    --sb-bg:             #05472A;
    --sb-bg-hover:       #043D24;
    --sb-bg-active:      #FFFFFF;

    --sb-text:           #D1FAE5;
    --sb-text-hover:     #FFFFFF;
    --sb-text-active:    #05472A;
    --sb-text-muted:     rgba(209, 250, 229, 0.6);

    --sb-border:         rgba(255, 255, 255, 0.08);
    --sb-icon-bg:        rgba(255, 255, 255, 0.06);

    --sb-space-1: 4px;
    --sb-space-2: 8px;
    --sb-space-3: 12px;
    --sb-space-4: 16px;
    --sb-space-5: 20px;
    --sb-space-6: 24px;

    --sb-radius-sm: 6px;
    --sb-radius-md: 8px;
    --sb-radius-lg: 12px;

    --sb-transition: 200ms cubic-bezier(0.4, 0, 0.2, 1);

    --sidebar-w: 280px;
    --sidebar-w-collapsed: 76px;
}

body.dark-mode {
    --sb-bg:             #0F172A;
    --sb-bg-hover:       #1E293B;
    --sb-bg-active:      #1E293B;

    --sb-text:           #CBD5E1;
    --sb-text-hover:     #F1F5F9;
    --sb-text-active:    #F1F5F9;
    --sb-text-muted:     #64748B;

    --sb-border:         #1E293B;
    --sb-icon-bg:        #1E293B;
}

/* ============================================================
   SIDEBAR
   ============================================================ */
.sa-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: var(--sidebar-w);
    height: 100vh;
    background: var(--sb-bg);
    color: var(--sb-text);
    z-index: 1000;
    display: flex;
    flex-direction: column;
    transition: width var(--sb-transition), transform var(--sb-transition), background var(--sb-transition);
    overflow: hidden;
    border-right: 1px solid var(--sb-border);
}

/* ============================================================
   LOGO
   ============================================================ */
.sa-logo {
    padding: var(--sb-space-5);
    display: flex;
    align-items: center;
    gap: var(--sb-space-3);
    border-bottom: 1px solid var(--sb-border);
    min-height: 72px;
    flex-shrink: 0;
}

.sa-logo-icon {
    width: 44px;
    height: 44px;
    background: #FFFFFF;
    border-radius: var(--sb-radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    color: var(--sb-primary);
    flex-shrink: 0;
    position: relative;
    overflow: visible;
    transition: background var(--sb-transition);
    padding: 4px;
}

.sa-logo-icon.has-image {
    background: #FFFFFF;
    padding: 3px;
}

.sa-logo-icon.has-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: var(--sb-radius-md);
    display: block;
}

.logo-upload-btn {
    position: absolute;
    bottom: -4px;
    right: -4px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #FFFFFF;
    color: var(--sb-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.65rem;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
    border: 2px solid var(--sb-primary);
    transition: all var(--sb-transition);
    z-index: 3;
}
.logo-upload-btn:hover {
    background: var(--sb-primary);
    color: #FFFFFF;
}
.logo-upload-input { display: none; }

.sa-logo-text {
    white-space: nowrap;
    transition: opacity var(--sb-transition);
    min-width: 0;
    flex: 1;
}

.sa-logo-text h1 {
    font-size: 1rem;
    font-weight: 800;
    margin: 0;
    letter-spacing: -0.02em;
    color: #FFFFFF;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 170px;
    transition: color var(--sb-transition);
}

.sa-logo-text p {
    font-size: 0.65rem;
    margin: 2px 0 0;
    color: var(--sb-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.1em;
    font-weight: 700;
    transition: color var(--sb-transition);
}

/* ============================================================
   NAVIGATION
   ============================================================ */
.sa-nav {
    flex: 1;
    padding: var(--sb-space-3) var(--sb-space-3) var(--sb-space-2);
    overflow-y: auto;
    overflow-x: hidden;
}

.sa-nav::-webkit-scrollbar { width: 3px; }
.sa-nav::-webkit-scrollbar-track { background: transparent; }
.sa-nav::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.15);
    border-radius: 2px;
}
.sa-nav::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.25); }

.sa-nav-label {
    font-size: 0.65rem;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: var(--sb-text-muted);
    font-weight: 700;
    padding: var(--sb-space-4) var(--sb-space-3) var(--sb-space-2);
    white-space: nowrap;
    transition: color var(--sb-transition);
}

.sa-nav-link {
    display: flex;
    align-items: center;
    gap: var(--sb-space-3);
    padding: var(--sb-space-2) var(--sb-space-3);
    color: var(--sb-text);
    text-decoration: none;
    border-radius: var(--sb-radius-md);
    font-size: 0.875rem;
    font-weight: 500;
    margin-bottom: var(--sb-space-1);
    transition: background var(--sb-transition), color var(--sb-transition);
    white-space: nowrap;
    position: relative;
    min-height: 44px;
    cursor: pointer;
}

.sa-nav-link .sa-nav-icon {
    width: 32px;
    height: 32px;
    border-radius: var(--sb-radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.875rem;
    flex-shrink: 0;
    background: var(--sb-icon-bg);
    color: var(--sb-text);
    transition: background var(--sb-transition), color var(--sb-transition);
}

.sa-nav-link span.sa-nav-text {
    transition: color var(--sb-transition);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    flex: 1;
}

/* Hover */
.sa-nav-link:hover {
    background: var(--sb-bg-hover);
    color: var(--sb-text-hover);
}
.sa-nav-link:hover span.sa-nav-text {
    color: var(--sb-text-hover);
}
.sa-nav-link:hover .sa-nav-icon {
    background: rgba(255, 255, 255, 0.1);
    color: var(--sb-text-hover);
}

/* Active */
.sa-nav-link.active {
    background: var(--sb-bg-active);
    color: var(--sb-text-active);
    font-weight: 600;
}
.sa-nav-link.active span.sa-nav-text {
    color: var(--sb-text-active);
}
.sa-nav-link.active .sa-nav-icon {
    background: var(--sb-primary);
    color: #FFFFFF;
}

/* Badge */
.sa-nav-badge {
    font-size: 0.62rem;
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
    background: var(--sb-primary-100);
    color: var(--sb-primary);
    border-color: var(--sb-primary-100);
}

/* ============================================================
   FOOTER
   ============================================================ */
.sa-sidebar-footer {
    padding: var(--sb-space-3);
    border-top: 1px solid var(--sb-border);
    display: flex;
    flex-direction: column;
    gap: var(--sb-space-2);
    flex-shrink: 0;
}

.sa-user-card {
    display: flex;
    align-items: center;
    gap: var(--sb-space-3);
    padding: var(--sb-space-2);
    background: rgba(255, 255, 255, 0.04);
    border-radius: var(--sb-radius-md);
    transition: background var(--sb-transition);
    position: relative;
}
.sa-user-card:hover {
    background: rgba(255, 255, 255, 0.08);
}

.sa-user-avatar {
    width: 36px;
    height: 36px;
    border-radius: var(--sb-radius-md);
    background: #10B981;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 0.8rem;
    color: #FFFFFF;
    flex-shrink: 0;
    position: relative;
    transition: background var(--sb-transition);
}
.sa-user-avatar::after {
    content: '';
    position: absolute;
    bottom: -2px;
    right: -2px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #10B981;
    border: 2px solid var(--sb-bg);
    transition: border-color var(--sb-transition);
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
    transition: color var(--sb-transition);
}
.sa-user-info p {
    font-size: 0.68rem;
    margin: 0;
    color: var(--sb-text-muted);
    font-weight: 500;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    display: flex;
    align-items: center;
    gap: 4px;
    transition: color var(--sb-transition);
}

.sa-logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--sb-space-2);
    padding: var(--sb-space-2) var(--sb-space-3);
    background: rgba(239, 68, 68, 0.15);
    border: 1px solid rgba(239, 68, 68, 0.25);
    border-radius: var(--sb-radius-md);
    color: #FCA5A5;
    text-decoration: none;
    font-size: 0.82rem;
    font-weight: 600;
    transition: background var(--sb-transition), color var(--sb-transition);
    white-space: nowrap;
    font-family: inherit;
    min-height: 40px;
}
.sa-logout-btn:hover {
    background: #EF4444;
    border-color: #EF4444;
    color: #FFFFFF;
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
    transition: all var(--sb-transition);
}
body.sidebar-open .sa-overlay {
    opacity: 1;
    visibility: visible;
}

/* ============================================================
   MOBILE BOTTOM NAVIGATION
   ============================================================ */
.sa-bottom-nav {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    height: 64px;
    background: var(--sb-bg);
    border-top: 1px solid var(--sb-border);
    z-index: 998;
    padding: 0 var(--sb-space-2);
    justify-content: space-around;
    align-items: center;
    transition: background var(--sb-transition), border-color var(--sb-transition);
}

.sa-bottom-nav-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
    padding: var(--sb-space-1) var(--sb-space-2);
    border-radius: var(--sb-radius-md);
    color: var(--sb-text-muted);
    text-decoration: none;
    font-size: 0.55rem;
    font-weight: 600;
    transition: color var(--sb-transition), background var(--sb-transition);
    flex: 1;
    max-width: 80px;
    min-width: 0;
    position: relative;
}
.sa-bottom-nav-item i {
    font-size: 1.05rem;
    transition: color var(--sb-transition);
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
    color: var(--sb-text-hover);
}
.sa-bottom-nav-item.active {
    color: var(--sb-text-hover);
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
    color: #10B981;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991.98px) {
    .sa-sidebar {
        transform: translateX(-100%);
    }
    body.sidebar-open .sa-sidebar { transform: translateX(0); }
    .sa-bottom-nav { display: flex; }
    body { padding-bottom: 64px; }
}

/* ============================================================
   COLLAPSED (desktop)
   ============================================================ */
body.sidebar-collapsed .sa-sidebar { width: var(--sidebar-w-collapsed); }

body.sidebar-collapsed .sa-logo-text,
body.sidebar-collapsed .sa-nav-label,
body.sidebar-collapsed .sa-nav-text,
body.sidebar-collapsed .sa-nav-badge,
body.sidebar-collapsed .sa-user-info,
body.sidebar-collapsed .sa-logout-btn span {
    opacity: 0;
    pointer-events: none;
    width: 0;
    overflow: hidden;
}

body.sidebar-collapsed .sa-nav-label {
    padding: 0;
    height: 0;
    margin: 0;
}

body.sidebar-collapsed .sa-nav-link {
    justify-content: center;
    padding: var(--sb-space-2);
}

body.sidebar-collapsed .sa-nav-link .sa-nav-icon {
    width: 36px;
    height: 36px;
}

body.sidebar-collapsed .sa-logo {
    justify-content: center;
    padding: var(--sb-space-4) 0;
}

body.sidebar-collapsed .sa-logo-icon {
    width: 44px;
    height: 44px;
}

body.sidebar-collapsed .sa-user-card {
    justify-content: center;
    padding: var(--sb-space-2);
}

body.sidebar-collapsed .sa-logout-btn {
    justify-content: center;
    padding: var(--sb-space-2);
}

body.sidebar-collapsed .logo-upload-btn { display: none; }

body.sidebar-collapsed .sa-nav-link::after {
    content: attr(data-tooltip);
    position: absolute;
    left: 100%;
    top: 50%;
    transform: translateY(-50%) translateX(8px);
    padding: var(--sb-space-1) var(--sb-space-3);
    background: var(--sb-primary);
    color: #FFFFFF;
    font-size: 0.78rem;
    font-weight: 600;
    border-radius: var(--sb-radius-md);
    white-space: nowrap;
    opacity: 0;
    pointer-events: none;
    transition: all var(--sb-transition);
    z-index: 1001;
    margin-left: 8px;
}
body.sidebar-collapsed .sa-nav-link:hover::after {
    opacity: 1;
    transform: translateY(-50%) translateX(0);
}

/* ============================================================
   DARK MODE — PURE DARK (HAKUNA GREEN)
   ============================================================ */
body.dark-mode .sa-logo-icon {
    background: #1E293B;
    color: #94A3B8;
}
body.dark-mode .sa-logo-icon.has-image {
    background: #FFFFFF;
}
body.dark-mode .sa-logo-text h1 { color: #F1F5F9; }
body.dark-mode .sa-logo-text p { color: #64748B; }
body.dark-mode .logo-upload-btn {
    background: #334155;
    color: #CBD5E1;
    border-color: #0F172A;
}
body.dark-mode .logo-upload-btn:hover {
    background: #475569;
    color: #FFFFFF;
}

body.dark-mode .sa-nav::-webkit-scrollbar-thumb {
    background: #334155;
}
body.dark-mode .sa-nav::-webkit-scrollbar-thumb:hover {
    background: #475569;
}
body.dark-mode .sa-nav-label {
    color: #64748B;
}
body.dark-mode .sa-nav-link {
    color: #CBD5E1;
}
body.dark-mode .sa-nav-link .sa-nav-icon {
    background: #1E293B;
    color: #94A3B8;
}

body.dark-mode .sa-nav-link:hover {
    background: #1E293B;
    color: #F1F5F9;
}
body.dark-mode .sa-nav-link:hover span.sa-nav-text {
    color: #F1F5F9;
}
body.dark-mode .sa-nav-link:hover .sa-nav-icon {
    background: #334155;
    color: #F1F5F9;
}

body.dark-mode .sa-nav-link.active {
    background: #1E293B;
    color: #F1F5F9;
}
body.dark-mode .sa-nav-link.active span.sa-nav-text {
    color: #F1F5F9;
}
body.dark-mode .sa-nav-link.active .sa-nav-icon {
    background: #334155;
    color: #F1F5F9;
}

body.dark-mode .sa-nav-badge {
    background: rgba(239, 68, 68, 0.2);
    color: #FCA5A5;
    border-color: rgba(239, 68, 68, 0.35);
}
body.dark-mode .sa-nav-link.active .sa-nav-badge,
body.dark-mode .sa-nav-link:hover .sa-nav-badge {
    background: #334155;
    color: #F1F5F9;
    border-color: #475569;
}

body.dark-mode .sa-sidebar-footer {
    border-top-color: #1E293B;
}
body.dark-mode .sa-user-card {
    background: #1E293B;
}
body.dark-mode .sa-user-card:hover {
    background: #273549;
}
body.dark-mode .sa-user-avatar {
    background: #334155;
    color: #E2E8F0;
}
body.dark-mode .sa-user-avatar::after {
    background: #64748B;
    border-color: #0F172A;
}
body.dark-mode .sa-user-info h4 { color: #F1F5F9; }
body.dark-mode .sa-user-info p { color: #94A3B8; }
body.dark-mode .sa-logout-btn {
    background: rgba(239, 68, 68, 0.1);
    border-color: rgba(239, 68, 68, 0.2);
    color: #FCA5A5;
}
body.dark-mode .sa-logout-btn:hover {
    background: #DC2626;
    border-color: #DC2626;
    color: #FFFFFF;
}

body.dark-mode .sa-bottom-nav {
    background: #0F172A;
    border-top-color: #1E293B;
}
body.dark-mode .sa-bottom-nav-item {
    color: #64748B;
}
body.dark-mode .sa-bottom-nav-item:hover {
    color: #F1F5F9;
}
body.dark-mode .sa-bottom-nav-item.active {
    color: #F1F5F9;
}
body.dark-mode .sa-bottom-nav-item.active::before {
    background: #64748B;
}
body.dark-mode .sa-bottom-nav-item.active i {
    color: #F1F5F9;
}

body.dark-mode .sa-overlay {
    background: rgba(0, 0, 0, 0.75);
}

body.dark-mode .sa-nav-link::after {
    background: #1E293B;
    color: #F1F5F9;
    border: 1px solid #334155;
}
</style>

<!-- Overlay -->
<div class="sa-overlay" onclick="toggleSidebar()"></div>

<!-- DESKTOP SIDEBAR -->
<aside class="sa-sidebar">

    <!-- LOGO -->
    <div class="sa-logo">
        <?php if (!empty($pharmacy_logo) && file_exists(__DIR__ . '/../' . $pharmacy_logo)): ?>
            <div class="sa-logo-icon has-image">
                <img src="<?= APP_URL ?>/<?= e($pharmacy_logo) ?>?v=<?= time() ?>" alt="<?= e($pharmacy_name) ?>">
                <label for="sidebarLogoInput" class="logo-upload-btn" title="Change logo">
                    <i class="fas fa-camera"></i>
                </label>
            </div>
        <?php else: ?>
            <div class="sa-logo-icon">
                <i class="fas fa-mortar-pestle"></i>
                <label for="sidebarLogoInput" class="logo-upload-btn" title="Upload logo">
                    <i class="fas fa-camera"></i>
                </label>
            </div>
        <?php endif; ?>

        <div class="sa-logo-text">
            <h1><?= e($pharmacy_name) ?></h1>
            <p>Admin Panel</p>
        </div>
    </div>

    <!-- NAVIGATION -->
    <nav class="sa-nav">

        <div class="sa-nav-label">Main</div>

        <a href="<?= APP_URL ?>/admin/index.php"
           class="sa-nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>"
           data-tooltip="Dashboard">
            <div class="sa-nav-icon"><i class="fas fa-chart-pie"></i></div>
            <span class="sa-nav-text">Dashboard</span>
        </a>

        <?php if (has_module('products')): ?>
        <a href="<?= APP_URL ?>/admin/products.php"
           class="sa-nav-link <?= in_array($current_page, ['products.php','product-add.php','product-edit.php']) ? 'active' : '' ?>"
           data-tooltip="Products">
            <div class="sa-nav-icon"><i class="fas fa-pills"></i></div>
            <span class="sa-nav-text">Products</span>
        </a>
        <?php endif; ?>

        <?php if (has_module('inventory')): ?>
        <a href="<?= APP_URL ?>/admin/inventory.php"
           class="sa-nav-link <?= $current_page === 'inventory.php' ? 'active' : '' ?>"
           data-tooltip="Inventory">
            <div class="sa-nav-icon"><i class="fas fa-boxes-stacked"></i></div>
            <span class="sa-nav-text">Inventory</span>
        </a>
        <?php endif; ?>

        <?php if (has_module('pos')): ?>
        <a href="<?= APP_URL ?>/admin/pos.php"
           class="sa-nav-link <?= in_array($current_page, ['pos.php','sales.php','sale-view.php']) ? 'active' : '' ?>"
           data-tooltip="Sales / POS">
            <div class="sa-nav-icon"><i class="fas fa-cash-register"></i></div>
            <span class="sa-nav-text">Sales / POS</span>
        </a>
        <?php endif; ?>

        <div class="sa-nav-label">Management</div>

        <?php if (has_module('employees')): ?>
        <a href="<?= APP_URL ?>/admin/employees.php"
           class="sa-nav-link <?= in_array($current_page, ['employees.php','employee-add.php','employee-edit.php']) ? 'active' : '' ?>"
           data-tooltip="Employees">
            <div class="sa-nav-icon"><i class="fas fa-users"></i></div>
            <span class="sa-nav-text">Employees</span>
        </a>
        <?php endif; ?>

        <?php if ($show_branches_menu): ?>
        <a href="<?= APP_URL ?>/admin/branches.php"
           class="sa-nav-link <?= $current_page === 'branches.php' ? 'active' : '' ?>"
           data-tooltip="Branches">
            <div class="sa-nav-icon"><i class="fas fa-code-branch"></i></div>
            <span class="sa-nav-text">Branches</span>
        </a>
        <?php endif; ?>

        <?php if (has_module('customers')): ?>
        <a href="<?= APP_URL ?>/admin/customers.php"
           class="sa-nav-link <?= $current_page === 'customers.php' ? 'active' : '' ?>"
           data-tooltip="Customers">
            <div class="sa-nav-icon"><i class="fas fa-user-friends"></i></div>
            <span class="sa-nav-text">Customers</span>
        </a>
        <?php endif; ?>

        <?php if (has_module('suppliers')): ?>
        <a href="<?= APP_URL ?>/admin/suppliers.php"
           class="sa-nav-link <?= $current_page === 'suppliers.php' ? 'active' : '' ?>"
           data-tooltip="Suppliers">
            <div class="sa-nav-icon"><i class="fas fa-truck"></i></div>
            <span class="sa-nav-text">Suppliers</span>
        </a>
        <?php endif; ?>

        <div class="sa-nav-label">Reports</div>

        <?php if (has_module('reports')): ?>
        <a href="<?= APP_URL ?>/admin/reports.php"
           class="sa-nav-link <?= $current_page === 'reports.php' ? 'active' : '' ?>"
           data-tooltip="Reports">
            <div class="sa-nav-icon"><i class="fas fa-chart-line"></i></div>
            <span class="sa-nav-text">Reports</span>
        </a>
        <?php endif; ?>

        <?php if (has_module('expenses')): ?>
        <a href="<?= APP_URL ?>/admin/expenses.php"
           class="sa-nav-link <?= $current_page === 'expenses.php' ? 'active' : '' ?>"
           data-tooltip="Expenses">
            <div class="sa-nav-icon"><i class="fas fa-receipt"></i></div>
            <span class="sa-nav-text">Expenses</span>
        </a>
        <?php endif; ?>

        <div class="sa-nav-label">System</div>

        <a href="<?= APP_URL ?>/admin/subscription.php"
           class="sa-nav-link <?= $current_page === 'subscription.php' ? 'active' : '' ?>"
           data-tooltip="Subscription">
            <div class="sa-nav-icon"><i class="fas fa-rotate"></i></div>
            <span class="sa-nav-text">Subscription</span>
        </a>

        <a href="<?= APP_URL ?>/admin/settings.php"
           class="sa-nav-link <?= $current_page === 'settings.php' ? 'active' : '' ?>"
           data-tooltip="Settings">
            <div class="sa-nav-icon"><i class="fas fa-gear"></i></div>
            <span class="sa-nav-text">Settings</span>
        </a>

    </nav>

    <!-- FOOTER -->
    <div class="sa-sidebar-footer">

        <div class="sa-user-card">
            <div class="sa-user-avatar"><?= strtoupper(substr($full_name, 0, 1)) ?></div>
            <div class="sa-user-info">
                <h4><?= e($full_name) ?></h4>
                <p><?= e($role_label) ?></p>
            </div>
        </div>

        <a href="<?= APP_URL ?>/auth/logout.php" class="sa-logout-btn">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>

    </div>

</aside>

<!-- MOBILE BOTTOM NAVIGATION -->
<nav class="sa-bottom-nav">

    <a href="<?= APP_URL ?>/admin/index.php"
       class="sa-bottom-nav-item <?= $current_page === 'index.php' ? 'active' : '' ?>"
       title="Dashboard">
        <i class="fas fa-chart-pie"></i>
        <span class="bottom-label">Dashboard</span>
    </a>

    <?php if (has_module('products')): ?>
    <a href="<?= APP_URL ?>/admin/products.php"
       class="sa-bottom-nav-item <?= in_array($current_page, ['products.php','product-add.php','product-edit.php']) ? 'active' : '' ?>"
       title="Products">
        <i class="fas fa-pills"></i>
        <span class="bottom-label">Products</span>
    </a>
    <?php endif; ?>

    <?php if (has_module('pos')): ?>
    <a href="<?= APP_URL ?>/admin/pos.php"
       class="sa-bottom-nav-item <?= in_array($current_page, ['pos.php','sales.php','sale-view.php']) ? 'active' : '' ?>"
       title="POS">
        <i class="fas fa-cash-register"></i>
        <span class="bottom-label">POS</span>
    </a>
    <?php endif; ?>

    <?php if (has_module('employees')): ?>
    <a href="<?= APP_URL ?>/admin/employees.php"
       class="sa-bottom-nav-item <?= in_array($current_page, ['employees.php','employee-add.php','employee-edit.php']) ? 'active' : '' ?>"
       title="Employees">
        <i class="fas fa-users"></i>
        <span class="bottom-label">Employees</span>
    </a>
    <?php endif; ?>

    <a href="<?= APP_URL ?>/admin/settings.php"
       class="sa-bottom-nav-item <?= $current_page === 'settings.php' ? 'active' : '' ?>"
       title="Settings">
        <i class="fas fa-gear"></i>
        <span class="bottom-label">Settings</span>
    </a>

</nav>

<!-- Hidden form for logo upload -->
<form id="logoUploadForm" method="post" action="<?= APP_URL ?>/admin/logo-upload.php" enctype="multipart/form-data" style="display:none;">
    <?= csrf_field() ?>
    <input type="file" name="sidebar_logo" id="sidebarLogoInput" accept="image/jpeg,image/png,image/gif,image/webp">
</form>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById('sidebarLogoInput');
        if (!input) return;

        input.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                if (this.files[0].size > 2 * 1024 * 1024) {
                    alert('File too large. Max 2MB.');
                    this.value = '';
                    return;
                }
                document.getElementById('logoUploadForm').submit();
            }
        });
    });
</script>