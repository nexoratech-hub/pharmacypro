<?php
// ================================================================
// FILE: includes/employee-header.php
// Employee Header — GREEN THEME (#05472A)
// ================================================================

$hd_user = Auth::user();
$hd_name = $hd_user['full_name'] ?? 'Employee';
$hd_role = $hd_user['role_name'] ?? 'Employee';
$hd_pharmacy = $hd_user['pharmacy_name'] ?? 'My Pharmacy';
?>
<style>
    header.emp-header {
        position: fixed;
        top: 0;
        left: 280px;
        right: 0;
        height: 70px;
        background: #fff;
        border-bottom: 1px solid #E2E8F0;
        z-index: 999;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 1.25rem;
        transition: left 0.3s cubic-bezier(0.16, 1, 0.3, 1), background 0.3s ease, border-color 0.3s ease;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    body.dark-mode header.emp-header {
        background: #1E293B;
        border-bottom-color: #334155;
    }

    body.sidebar-collapsed header.emp-header {
        left: 76px;
    }

    @media (max-width: 991.98px) {
        header.emp-header { left: 0; }
    }

    .emp-header-left {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        min-width: 0;
    }

    .emp-header-toggle {
        width: 40px; height: 40px;
        border-radius: 10px;
        border: none;
        background: #F1F5F9;
        color: #64748B;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }
    .emp-header-toggle:hover {
        background: #ECFDF5;
        color: #05472A;
    }
    body.dark-mode .emp-header-toggle {
        background: #0F172A;
        color: #94A3B8;
    }
    body.dark-mode .emp-header-toggle:hover {
        background: rgba(16, 185, 129, 0.15);
        color: #10B981;
    }

    .emp-header-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #1E293B;
        letter-spacing: -0.01em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    body.dark-mode .emp-header-title { color: #F1F5F9; }

    .emp-header-right {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .emp-header-btn {
        width: 40px; height: 40px;
        border-radius: 10px;
        border: none;
        background: #F1F5F9;
        color: #64748B;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        transition: all 0.2s ease;
        position: relative;
        text-decoration: none;
    }
    .emp-header-btn:hover {
        background: #ECFDF5;
        color: #05472A;
    }
    body.dark-mode .emp-header-btn {
        background: #0F172A;
        color: #94A3B8;
    }
    body.dark-mode .emp-header-btn:hover {
        background: rgba(16, 185, 129, 0.15);
        color: #10B981;
    }

    .emp-header-user {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.35rem 0.75rem 0.35rem 0.35rem;
        background: #F1F5F9;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
        color: inherit;
    }
    .emp-header-user:hover { background: #ECFDF5; }
    body.dark-mode .emp-header-user { background: #0F172A; }
    body.dark-mode .emp-header-user:hover { background: rgba(16, 185, 129, 0.15); }

    .emp-header-user-avatar {
        width: 34px; height: 34px;
        border-radius: 9px;
        background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.78rem;
        flex-shrink: 0;
    }
    .emp-header-user-info {
        display: flex;
        flex-direction: column;
        line-height: 1.2;
    }
    .emp-header-user-info strong {
        font-size: 0.78rem;
        font-weight: 700;
        color: #1E293B;
        white-space: nowrap;
    }
    .emp-header-user-info small {
        font-size: 0.65rem;
        color: #64748B;
        white-space: nowrap;
    }
    body.dark-mode .emp-header-user-info strong { color: #F1F5F9; }
    body.dark-mode .emp-header-user-info small { color: #94A3B8; }

    @media (max-width: 575.98px) {
        .emp-header-user-info { display: none; }
        .emp-header-user { padding: 0.35rem; }
        .emp-header-title { display: none; }
    }
</style>

<header class="emp-header">
    <div class="emp-header-left">
        <button type="button" class="emp-header-toggle" onclick="toggleSidebar()" title="Toggle sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <div class="emp-header-title"><?= e($hd_pharmacy) ?></div>
    </div>

    <div class="emp-header-right">
        <a href="<?= APP_URL ?>/employee/pos.php" class="emp-header-btn" title="New Sale">
            <i class="fas fa-cash-register"></i>
        </a>

        <a href="<?= APP_URL ?>/auth/logout.php" class="emp-header-user" title="Logout">
            <div class="emp-header-user-avatar">
                <?= strtoupper(substr($hd_name, 0, 1)) ?>
            </div>
            <div class="emp-header-user-info">
                <strong><?= e($hd_name) ?></strong>
                <small><?= e($hd_role) ?></small>
            </div>
        </a>
    </div>
</header>