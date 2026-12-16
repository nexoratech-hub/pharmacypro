<?php
// ================================================================
// FILE: includes/admin-sidebar.php
// Admin Sidebar — SOLID BLUE #007EFF + Logo Upload + Favicon
// Inahitaji: $current_page, $full_name, $pharmacy_name, $role_label
// ================================================================

// ── Auto-fetch pharmacy info (kama haipo tayari) ───────────
if (!isset($pharmacy_id) && isset($current_user)) {
    $pharmacy_id = (int) ($current_user['pharmacy_id'] ?? 0);
}

if (!isset($pharmacy_name) && !empty($pharmacy_id)) {
    $row = DB::one("SELECT pharmacy_name, logo FROM pharmacies WHERE id = ?", [$pharmacy_id]);
    $pharmacy_name = $row['pharmacy_name'] ?? 'My Pharmacy';
    $pharmacy_logo = $row['logo'] ?? null;
}

if (!isset($pharmacy_logo) && !empty($pharmacy_id)) {
    $row = DB::one("SELECT logo FROM pharmacies WHERE id = ?", [$pharmacy_id]);
    $pharmacy_logo = $row['logo'] ?? null;
}

$pharmacy_name = $pharmacy_name ?? 'My Pharmacy';
$pharmacy_logo = $pharmacy_logo ?? null;
$full_name     = $full_name ?? 'Admin';
$role_label    = $role_label ?? 'Administrator';
?>

<!-- ============================================================
     FAVICON — Shared (inarithiwa na pages zote)
     ============================================================ -->
<link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
<link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">
<link rel="shortcut icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">

<style>
/* ============================================================
   ADMIN SIDEBAR — SOLID BLUE #007EFF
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
    position: relative;
    overflow: hidden;
}

.sa-logo-icon.has-image {
    background: #fff;
    padding: 3px;
}

.sa-logo-icon.has-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 10px;
    display: block;
}

/* Upload button (camera) */
.logo-upload-btn {
    position: absolute;
    bottom: -4px;
    right: -4px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #fff;
    color: #007EFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.65rem;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
    border: 2px solid #007EFF;
    transition: all 0.2s ease;
    z-index: 3;
}

.logo-upload-btn:hover {
    background: #007EFF;
    color: #fff;
    transform: scale(1.1);
}

.logo-upload-input {
    display: none;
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
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 170px;
}

.sa-logo-text p {
    font-size: 0.65rem;
    margin: 0;
    color: rgba(255, 255, 255, 0.8);
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 700;
    margin-top: 2px;
}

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

.sa-nav-link i {
    width: 20px;
    text-align: center;
    font-size: 1rem;
    flex-shrink: 0;
}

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

.sa-user-card:hover {
    background: rgba(255, 255, 255, 0.18);
    border-color: rgba(255, 255, 255, 0.25);
}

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

.sa-user-info {
    overflow: hidden;
    white-space: nowrap;
    transition: opacity 0.3s ease;
    min-width: 0;
}

.sa-user-info h4 {
    font-size: 0.83rem;
    margin: 0;
    font-weight: 600;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 140px;
}

.sa-user-info p {
    font-size: 0.7rem;
    margin: 0;
    color: rgba(255, 255, 255, 0.8);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 140px;
}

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
    font-size: 0.85rem;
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

/* Overlay */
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

/* Mobile */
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
body.sidebar-collapsed .logo-upload-btn { display: none; }
</style>

<!-- Overlay -->
<div class="sa-overlay" onclick="toggleSidebar()"></div>

<aside class="sa-sidebar">
    <div class="sa-logo">

        <?php if (!empty($pharmacy_logo) && file_exists(__DIR__ . '/../' . $pharmacy_logo)): ?>
            <!-- Logo ya pharmacy (kutoka database) -->
            <div class="sa-logo-icon has-image">
                <img src="<?= APP_URL ?>/<?= e($pharmacy_logo) ?>?v=<?= time() ?>" alt="<?= e($pharmacy_name) ?>">
                <label for="sidebarLogoInput" class="logo-upload-btn" title="Change logo">
                    <i class="fas fa-camera"></i>
                </label>
            </div>
        <?php else: ?>
            <!-- Fallback: icon ya mortar-pestle + upload button -->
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

    <nav class="sa-nav">
        <div class="sa-nav-label">Main</div>
        <a href="<?= APP_URL ?>/admin/index.php" class="sa-nav-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i><span>Dashboard</span>
        </a>
        <a href="<?= APP_URL ?>/admin/products.php" class="sa-nav-link <?= in_array($current_page, ['products.php','product-add.php','product-edit.php']) ? 'active' : '' ?>">
            <i class="fas fa-pills"></i><span>Products</span>
        </a>
        <a href="<?= APP_URL ?>/admin/inventory.php" class="sa-nav-link <?= $current_page === 'inventory.php' ? 'active' : '' ?>">
            <i class="fas fa-boxes-stacked"></i><span>Inventory</span>
        </a>
        <a href="<?= APP_URL ?>/admin/pos.php" class="sa-nav-link <?= in_array($current_page, ['pos.php','sales.php','sale-view.php']) ? 'active' : '' ?>">
            <i class="fas fa-cash-register"></i><span>Sales / POS</span>
        </a>

        <div class="sa-nav-label">Management</div>
        <a href="<?= APP_URL ?>/admin/employees.php" class="sa-nav-link <?= in_array($current_page, ['employees.php','employee-add.php','employee-edit.php']) ? 'active' : '' ?>">
            <i class="fas fa-users"></i><span>Employees</span>
        </a>
        <a href="<?= APP_URL ?>/admin/branches.php" class="sa-nav-link <?= $current_page === 'branches.php' ? 'active' : '' ?>">
            <i class="fas fa-code-branch"></i><span>Branches</span>
        </a>
        <a href="<?= APP_URL ?>/admin/customers.php" class="sa-nav-link <?= $current_page === 'customers.php' ? 'active' : '' ?>">
            <i class="fas fa-user-friends"></i><span>Customers</span>
        </a>
        <a href="<?= APP_URL ?>/admin/suppliers.php" class="sa-nav-link <?= $current_page === 'suppliers.php' ? 'active' : '' ?>">
            <i class="fas fa-truck"></i><span>Suppliers</span>
        </a>

        <div class="sa-nav-label">Reports</div>
        <a href="<?= APP_URL ?>/admin/reports.php" class="sa-nav-link <?= $current_page === 'reports.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-line"></i><span>Reports</span>
        </a>
        <a href="<?= APP_URL ?>/admin/expenses.php" class="sa-nav-link <?= $current_page === 'expenses.php' ? 'active' : '' ?>">
            <i class="fas fa-receipt"></i><span>Expenses</span>
        </a>

        <div class="sa-nav-label">System</div>
        <a href="<?= APP_URL ?>/admin/subscription.php" class="sa-nav-link <?= $current_page === 'subscription.php' ? 'active' : '' ?>">
            <i class="fas fa-rotate"></i><span>Subscription</span>
        </a>
        <a href="<?= APP_URL ?>/admin/settings.php" class="sa-nav-link <?= $current_page === 'settings.php' ? 'active' : '' ?>">
            <i class="fas fa-gear"></i><span>Settings</span>
        </a>
    </nav>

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

<!-- Hidden form for logo upload (POST to logo-upload.php) -->
<form id="logoUploadForm" method="post" action="<?= APP_URL ?>/admin/logo-upload.php" enctype="multipart/form-data" style="display:none;">
    <?= csrf_field() ?>
    <input type="file" name="sidebar_logo" id="sidebarLogoInput" accept="image/jpeg,image/png,image/gif,image/webp">
</form>

<script>
    // Auto-submit form when file selected
    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById('sidebarLogoInput');
        if (!input) return;

        input.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                // Validate file size (2MB)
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