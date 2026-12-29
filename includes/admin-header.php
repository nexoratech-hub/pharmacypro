<?php
// ================================================================
// FILE: includes/admin-header.php
// Admin Header — GREEN THEME (#05472A) + Search Nyembamba + Avatar Tu
// ✅ Search bar nyembamba (280px)
// ✅ Avatar tu (bila jina) — duara
// ✅ DARK MODE SUPPORT — sawa na super-admin-header
// ✅ Dark mode toggle (moon ↔ sun)
// ✅ localStorage persistence
// ================================================================

if (!isset($profile_pic)) {
    $profile_pic = $current_user['profile_pic'] ?? null;
}
$full_name = $full_name ?? ($current_user['full_name'] ?? 'Admin');
$user_initial = strtoupper(substr($full_name, 0, 1));
?>

<!-- FAVICON -->
<link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
<link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">
<link rel="shortcut icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">

<style>
    :root {
        --pp-green: #05472A;
        --pp-green-bright: #10B981;
        --pp-green-light: #A7F3D0;
        --pp-green-50: #ECFDF5;
        --pp-green-100: #D1FAE5;
        --pp-red: #EF4444;

        /* Dark mode vars (light default) */
        --header-bg: rgba(255, 255, 255, 0.92);
        --header-border: #E2E8F0;
        --header-text: #1E293B;
        --header-text-muted: #64748B;
        --header-btn-bg: #F1F5F9;
        --header-btn-border: #E2E8F0;
        --header-btn-color: #475569;
        --search-bg: #05472A;
        --search-bg-hover: #043D24;
        --search-text: #fff;
        --search-placeholder: rgba(255, 255, 255, 0.9);
        --search-border: rgba(255, 255, 255, 0.15);
        --search-icon-bg: rgba(255, 255, 255, 0.22);
        --search-icon-border: rgba(255, 255, 255, 0.25);
        --search-icon-hover-bg: rgba(255, 255, 255, 0.35);
        --panel-bg: #fff;
        --panel-border: #E2E8F0;
        --panel-hover: #ECFDF5;
        --panel-text: #334155;
        --panel-text-muted: #64748B;
        --panel-input-bg: #fff;
        --panel-input-text: #1E293B;
        --panel-input-border: #10B981;
        --clock-bg-1: #ECFDF5;
        --clock-bg-2: #F0FDF4;
        --clock-border: #D1FAE5;
        --clock-text: #05472A;
        --clock-date: #64748B;
        --avatar-border: #fff;
        --avatar-shadow: rgba(5, 71, 42, 0.4);
        --divider: #E2E8F0;
        --kbd-bg: #F1F5F9;
        --kbd-border: #E2E8F0;
        --empty-icon: #CBD5E1;
    }

    /* DARK MODE */
    body.dark-mode {
        --header-bg: rgba(15, 23, 42, 0.92);
        --header-border: #1E293B;
        --header-text: #F1F5F9;
        --header-text-muted: #94A3B8;
        --header-btn-bg: #1E293B;
        --header-btn-border: #334155;
        --header-btn-color: #CBD5E1;
        --search-bg: #10B981;
        --search-bg-hover: #059669;
        --search-text: #fff;
        --search-placeholder: rgba(255, 255, 255, 0.95);
        --search-border: rgba(255, 255, 255, 0.25);
        --search-icon-bg: rgba(255, 255, 255, 0.25);
        --search-icon-border: rgba(255, 255, 255, 0.35);
        --search-icon-hover-bg: rgba(255, 255, 255, 0.4);
        --panel-bg: #1E293B;
        --panel-border: #334155;
        --panel-hover: rgba(16, 185, 129, 0.15);
        --panel-text: #E2E8F0;
        --panel-text-muted: #94A3B8;
        --panel-input-bg: #0F172A;
        --panel-input-text: #F1F5F9;
        --panel-input-border: #10B981;
        --clock-bg-1: rgba(16, 185, 129, 0.15);
        --clock-bg-2: rgba(16, 185, 129, 0.05);
        --clock-border: rgba(16, 185, 129, 0.3);
        --clock-text: #6EE7B7;
        --clock-date: #94A3B8;
        --avatar-border: #1E293B;
        --avatar-shadow: rgba(16, 185, 129, 0.5);
        --divider: #334155;
        --kbd-bg: #334155;
        --kbd-border: #475569;
        --empty-icon: #475569;
    }

    .sa-header {
        position: fixed;
        top: 0;
        left: 280px;
        right: 0;
        height: 70px;
        background: var(--header-bg);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 1.5rem;
        z-index: 999;
        transition: left 0.3s cubic-bezier(0.16, 1, 0.3, 1),
                    background 0.3s ease,
                    border-color 0.3s ease;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06), 0 4px 20px rgba(15, 23, 42, 0.04);
        border-bottom: 1px solid var(--header-border);
    }

    body.sidebar-collapsed .sa-header { left: 76px; }

    .sa-header-left {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex: 0 0 auto;
        min-width: 0;
    }

    .sa-toggle-btn {
        background: var(--header-btn-bg);
        border: 1px solid var(--header-btn-border);
        width: 40px; height: 40px;
        border-radius: 11px;
        color: var(--header-btn-color);
        font-size: 1.05rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease, background 0.3s ease, border-color 0.3s ease, color 0.3s ease;
        flex-shrink: 0;
    }
    .sa-toggle-btn:hover {
        background: var(--pp-green-50);
        color: var(--pp-green);
        border-color: var(--pp-green-light);
    }
    body.dark-mode .sa-toggle-btn:hover {
        background: rgba(16, 185, 129, 0.15);
        color: #6EE7B7;
        border-color: rgba(16, 185, 129, 0.3);
    }

    .sa-page-title {
        font-size: 1.12rem;
        font-weight: 700;
        color: var(--header-text);
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        transition: color 0.3s ease;
    }
    .sa-page-title small {
        display: block;
        font-size: 0.74rem;
        color: var(--header-text-muted);
        margin-top: 2px;
        font-weight: 500;
        transition: color 0.3s ease;
    }

    /* ============================================================
       GLOBAL SEARCH — GREEN + NYEMBAMBA (280px)
       ============================================================ */
    .sa-global-search {
        position: relative;
        flex: 0 1 280px;
        max-width: 280px;
        min-width: 180px;
        margin: 0 1rem;
    }

    .sa-search-trigger {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        width: 100%;
        height: 40px;
        padding: 0 5px 0 12px;
        background: var(--search-bg);
        border: 1px solid var(--search-border);
        border-radius: 11px;
        color: var(--search-text);
        font-size: 0.82rem;
        font-family: inherit;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1),
                    background 0.3s ease,
                    border-color 0.3s ease;
        text-align: left;
        box-shadow:
            0 4px 12px -2px rgba(5, 71, 42, 0.4),
            inset 0 1px 0 rgba(255, 255, 255, 0.2);
    }
    .sa-search-trigger:hover {
        background: var(--search-bg-hover);
        transform: translateY(-1px);
        box-shadow:
            0 6px 18px -2px rgba(5, 71, 42, 0.55),
            inset 0 1px 0 rgba(255, 255, 255, 0.25);
    }
    .sa-search-trigger:active {
        transform: translateY(0);
        box-shadow: 0 2px 8px -2px rgba(5, 71, 42, 0.4);
    }

    .sa-search-trigger .placeholder {
        flex: 1;
        color: var(--search-placeholder);
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        font-size: 0.82rem;
        transition: color 0.3s ease;
    }

    .sa-search-trigger .search-btn-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: var(--search-icon-bg);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.2s ease, background 0.3s ease, border-color 0.3s ease;
        border: 1px solid var(--search-icon-border);
    }
    .sa-search-trigger:hover .search-btn-icon {
        background: var(--search-icon-hover-bg);
        transform: scale(1.05);
    }
    .sa-search-trigger .search-btn-icon i {
        color: #fff;
        font-size: 0.8rem;
    }

    /* Search panel */
    .sa-search-panel {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        background: var(--panel-bg);
        border-radius: 14px;
        border: 1px solid var(--panel-border);
        box-shadow: 0 20px 50px -12px rgba(15, 23, 42, 0.25), 0 0 0 1px rgba(15, 23, 42, 0.03);
        max-height: 500px;
        overflow: hidden;
        display: none;
        z-index: 2000;
        animation: searchPanelIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        transition: background 0.3s ease, border-color 0.3s ease;
    }
    .sa-search-panel.active { display: block; }

    @keyframes searchPanelIn {
        from { opacity: 0; transform: translateY(-8px) scale(0.98); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }

    .sa-search-input-wrap {
        position: relative;
        padding: 0.85rem;
        border-bottom: 1px solid var(--header-border);
        transition: border-color 0.3s ease;
    }

    .sa-search-input {
        width: 100%;
        height: 44px;
        padding: 0 44px 0 40px;
        border-radius: 11px;
        border: 2px solid var(--panel-input-border);
        background: var(--panel-input-bg);
        color: var(--panel-input-text);
        font-size: 0.9rem;
        font-family: inherit;
        outline: none;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
        transition: background 0.3s ease, color 0.3s ease, border-color 0.3s ease;
    }
    .sa-search-input::placeholder { color: var(--panel-text-muted); }

    .sa-search-input-icon {
        position: absolute;
        left: 1.6rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--pp-green-bright);
        font-size: 0.95rem;
        pointer-events: none;
    }
    body.dark-mode .sa-search-input-icon { color: #6EE7B7; }

    .sa-search-spinner {
        position: absolute;
        right: 1.6rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--pp-green-bright);
        font-size: 0.85rem;
        display: none;
    }
    .sa-search-spinner.active { display: block; }

    .sa-search-results {
        max-height: 380px;
        overflow-y: auto;
        padding: 0.5rem;
    }
    .sa-search-results::-webkit-scrollbar { width: 6px; }
    .sa-search-results::-webkit-scrollbar-thumb {
        background: var(--header-border);
        border-radius: 3px;
    }

    .sa-search-section { margin-bottom: 0.5rem; }

    .sa-search-section-title {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--panel-text-muted);
        padding: 0.5rem 0.75rem 0.35rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        transition: color 0.3s ease;
    }
    .sa-search-section-title i { color: var(--pp-green-bright); font-size: 0.72rem; }
    body.dark-mode .sa-search-section-title i { color: #6EE7B7; }

    .sa-search-result {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.65rem 0.75rem;
        border-radius: 9px;
        text-decoration: none;
        color: var(--panel-text);
        transition: all 0.15s ease, background 0.3s ease, color 0.3s ease;
        cursor: pointer;
    }
    .sa-search-result:hover, .sa-search-result.active {
        background: var(--panel-hover);
    }

    .sa-search-result-icon {
        width: 36px; height: 36px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.9rem;
        flex-shrink: 0;
    }
    .sa-search-result-icon.product   { background: rgba(5, 71, 42, 0.1); color: var(--pp-green); }
    .sa-search-result-icon.customer  { background: var(--pp-green-50); color: var(--pp-green-bright); }
    .sa-search-result-icon.supplier  { background: #FFFBEB; color: #D97706; }
    .sa-search-result-icon.employee  { background: #F5F3FF; color: #7C3AED; }
    .sa-search-result-icon.sale      { background: var(--pp-green-50); color: var(--pp-green-bright); }
    .sa-search-result-icon.branch    { background: rgba(5, 71, 42, 0.1); color: var(--pp-green); }
    .sa-search-result-icon.page      { background: #F1F5F9; color: #475569; }

    body.dark-mode .sa-search-result-icon.product {
        background: rgba(16, 185, 129, 0.15);
        color: #6EE7B7;
    }
    body.dark-mode .sa-search-result-icon.customer {
        background: rgba(16, 185, 129, 0.15);
        color: #6EE7B7;
    }
    body.dark-mode .sa-search-result-icon.sale {
        background: rgba(16, 185, 129, 0.15);
        color: #6EE7B7;
    }
    body.dark-mode .sa-search-result-icon.branch {
        background: rgba(16, 185, 129, 0.15);
        color: #6EE7B7;
    }
    body.dark-mode .sa-search-result-icon.supplier {
        background: rgba(245, 158, 11, 0.15);
        color: #FBBF24;
    }
    body.dark-mode .sa-search-result-icon.employee {
        background: rgba(124, 58, 237, 0.15);
        color: #A78BFA;
    }
    body.dark-mode .sa-search-result-icon.page {
        background: #334155;
        color: #CBD5E1;
    }

    .sa-search-result-body { flex: 1; min-width: 0; }
    .sa-search-result-title {
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--panel-text);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        transition: color 0.3s ease;
    }
    .sa-search-result-subtitle {
        font-size: 0.72rem;
        color: var(--panel-text-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 1px;
        transition: color 0.3s ease;
    }

    mark.search-highlight {
        background: #FEF08A;
        color: #854D0E;
        padding: 0 2px;
        border-radius: 3px;
        font-weight: 700;
    }
    body.dark-mode mark.search-highlight {
        background: rgba(254, 240, 138, 0.3);
        color: #FEF08A;
    }

    .sa-search-empty {
        padding: 2rem 1rem;
        text-align: center;
        color: var(--panel-text-muted);
    }
    .sa-search-empty i {
        font-size: 2rem;
        color: var(--empty-icon);
        display: block;
        margin-bottom: 0.5rem;
        transition: color 0.3s ease;
    }
    .sa-search-empty p { font-size: 0.85rem; margin: 0; }

    .sa-search-hint {
        padding: 0.5rem 0.75rem;
        border-top: 1px solid var(--header-border);
        font-size: 0.7rem;
        color: var(--panel-text-muted);
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: border-color 0.3s ease, color 0.3s ease;
    }
    .sa-search-hint kbd {
        display: inline-block;
        padding: 1px 5px;
        background: var(--kbd-bg);
        border: 1px solid var(--kbd-border);
        border-radius: 4px;
        font-size: 0.65rem;
        font-family: monospace;
        margin: 0 1px;
        transition: background 0.3s ease, border-color 0.3s ease;
    }

    /* ============================================================
       LIVE CLOCK — GREEN ACCENT
       ============================================================ */
    .sa-clock {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.45rem 0.9rem;
        background: linear-gradient(135deg, var(--clock-bg-1), var(--clock-bg-2));
        border: 1px solid var(--clock-border);
        border-radius: 12px;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(5, 71, 42, 0.08);
        transition: background 0.3s ease, border-color 0.3s ease;
    }

    .sa-clock-icon {
        width: 32px; height: 32px;
        border-radius: 9px;
        background: linear-gradient(135deg, var(--pp-green), var(--pp-green-bright));
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.85rem;
        box-shadow: 0 3px 8px rgba(5, 71, 42, 0.35);
        flex-shrink: 0;
    }

    .sa-clock-text {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
        white-space: nowrap;
    }

    .sa-clock-time {
        font-size: 0.88rem;
        font-weight: 800;
        color: var(--clock-text);
        letter-spacing: 0.02em;
        font-variant-numeric: tabular-nums;
        transition: color 0.3s ease;
    }

    .sa-clock-date {
        font-size: 0.66rem;
        font-weight: 600;
        color: var(--clock-date);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        transition: color 0.3s ease;
    }

    /* ---- Header right ---- */
    .sa-header-right {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        flex-shrink: 0;
    }

    .sa-header-btn {
        position: relative;
        width: 42px; height: 42px;
        border-radius: 12px;
        background: var(--header-btn-bg);
        border: 1px solid var(--header-btn-border);
        color: var(--header-btn-color);
        font-size: 0.95rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.2s ease, background 0.3s ease, border-color 0.3s ease, color 0.3s ease;
    }
    .sa-header-btn:hover {
        background: var(--pp-green-50);
        color: var(--pp-green);
        border-color: var(--pp-green-light);
    }
    body.dark-mode .sa-header-btn:hover {
        background: rgba(16, 185, 129, 0.15);
        color: #6EE7B7;
        border-color: rgba(16, 185, 129, 0.3);
    }

    .sa-header-btn .sa-dot {
        position: absolute;
        top: 8px; right: 10px;
        width: 8px; height: 8px;
        background: var(--pp-red);
        border-radius: 50%;
        border: 2px solid var(--header-bg);
        animation: pulseDot 2s infinite;
    }
    @keyframes pulseDot {
        0%, 100% { transform: scale(1); opacity: 1; }
        50%      { transform: scale(1.25); opacity: 0.7; }
    }

    .sa-header-divider {
        width: 1px;
        height: 28px;
        background: var(--divider);
        transition: background 0.3s ease;
    }

    /* ============================================================
       DARK MODE TOGGLE — MOON / SUN
       ============================================================ */
    .sa-dark-toggle {
        position: relative;
        width: 42px; height: 42px;
        border-radius: 12px;
        background: var(--header-btn-bg);
        border: 1px solid var(--header-btn-border);
        color: var(--header-btn-color);
        font-size: 0.95rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        flex-shrink: 0;
        overflow: hidden;
    }
    .sa-dark-toggle:hover {
        background: var(--pp-green-50);
        color: var(--pp-green);
        border-color: var(--pp-green-light);
        transform: rotate(15deg);
    }
    body.dark-mode .sa-dark-toggle:hover {
        background: rgba(16, 185, 129, 0.15);
        color: #6EE7B7;
        border-color: rgba(16, 185, 129, 0.3);
    }

    .sa-dark-toggle .icon-sun,
    .sa-dark-toggle .icon-moon {
        position: absolute;
        transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }

    /* Light mode: moon inaonekana */
    .sa-dark-toggle .icon-moon {
        opacity: 1;
        transform: rotate(0) scale(1);
    }
    .sa-dark-toggle .icon-sun {
        opacity: 0;
        transform: rotate(90deg) scale(0.5);
    }

    /* Dark mode: sun inaonekana */
    body.dark-mode .sa-dark-toggle .icon-moon {
        opacity: 0;
        transform: rotate(-90deg) scale(0.5);
    }
    body.dark-mode .sa-dark-toggle .icon-sun {
        opacity: 1;
        transform: rotate(0) scale(1);
        color: #FBBF24;
    }

    /* ============================================================
       PROFILE — AVATAR TU (BILA JINA) — DUARA
       ============================================================ */
    .sa-header-user {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        height: 42px;
        border-radius: 50%;
        text-decoration: none;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }
    .sa-header-user:hover {
        transform: scale(1.05);
    }

    .sa-header-user .sa-user-avatar {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--pp-green), var(--pp-green-bright));
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.85rem;
        box-shadow: 0 2px 8px var(--avatar-shadow);
        overflow: hidden;
        flex-shrink: 0;
        border: 2.5px solid var(--avatar-border);
        transition: box-shadow 0.2s ease, border-color 0.3s ease;
    }
    .sa-header-user:hover .sa-user-avatar {
        box-shadow: 0 0 0 2px var(--pp-green-bright),
                    0 4px 14px rgba(5, 71, 42, 0.45);
    }
    .sa-header-user .sa-user-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        border-radius: 50%;
    }

    /* Online dot */
    .sa-header-user::after {
        content: '';
        position: absolute;
        bottom: 0;
        right: 0;
        width: 11px;
        height: 11px;
        background: var(--pp-green-bright);
        border: 2px solid var(--avatar-border);
        border-radius: 50%;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.2);
        transition: border-color 0.3s ease;
    }

    /* Mobile */
    @media (max-width: 1199.98px) {
        .sa-clock-date { display: none; }
        .sa-clock { padding: 0.45rem 0.6rem; }
        .sa-global-search { flex: 0 1 220px; max-width: 220px; }
    }
    @media (max-width: 991.98px) {
        .sa-header { left: 0 !important; }
        .sa-global-search { display: none; }
    }
    @media (max-width: 767.98px) {
        .sa-page-title small { display: none; }
        .sa-clock-text { display: none; }
    }
    @media (max-width: 575.98px) {
        .sa-header { padding: 0 0.85rem; }
        .sa-header-right { gap: 0.35rem; }
        .sa-header-btn { width: 38px; height: 38px; font-size: 0.85rem; }
        .sa-dark-toggle { width: 38px; height: 38px; font-size: 0.85rem; }
        .sa-header-divider { display: none; }
        .sa-page-title { font-size: 1rem; }
        .sa-clock { display: none; }
        .sa-header-user,
        .sa-header-user .sa-user-avatar { width: 38px; height: 38px; }
    }
</style>

<header class="sa-header">
    <div class="sa-header-left">
        <button class="sa-toggle-btn" onclick="toggleSidebar()" title="Toggle sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <div style="min-width:0;">
            <h2 class="sa-page-title">
                <?= e($page_title ?? 'Dashboard') ?>
                <small>Welcome, <?= e($full_name) ?> 🏥</small>
            </h2>
        </div>
    </div>

    <!-- GLOBAL SEARCH — GREEN + NYEMBAMBA -->
    <div class="sa-global-search">
        <button type="button" class="sa-search-trigger" onclick="openGlobalSearch()">
            <span class="placeholder">Search...</span>
            <span class="search-btn-icon">
                <i class="fas fa-magnifying-glass"></i>
            </span>
        </button>

        <div class="sa-search-panel" id="globalSearchPanel">
            <div class="sa-search-input-wrap">
                <i class="fas fa-search sa-search-input-icon"></i>
                <input type="text"
                       id="globalSearchInput"
                       class="sa-search-input"
                       placeholder="Search products, customers, suppliers..."
                       autocomplete="off">
                <i class="fas fa-circle-notch fa-spin sa-search-spinner" id="globalSearchSpinner"></i>
            </div>
            <div class="sa-search-results" id="globalSearchResults"></div>
            <div class="sa-search-hint">
                <span><kbd>↑</kbd><kbd>↓</kbd> navigate &nbsp; <kbd>↵</kbd> open &nbsp; <kbd>esc</kbd> close</span>
                <span id="searchResultCount"></span>
            </div>
        </div>
    </div>

    <div class="sa-header-right">

        <!-- LIVE CLOCK -->
        <div class="sa-clock" title="Current time and date">
            <div class="sa-clock-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="sa-clock-text">
                <span class="sa-clock-time" id="saClockTime">--:--:--</span>
                <span class="sa-clock-date" id="saClockDate">--</span>
            </div>
        </div>

        <!-- DARK MODE TOGGLE -->
        <button class="sa-dark-toggle" id="darkModeToggle" title="Toggle dark mode" aria-label="Toggle dark mode">
            <i class="fas fa-moon icon-moon"></i>
            <i class="fas fa-sun icon-sun"></i>
        </button>

        <button class="sa-header-btn" title="Notifications">
            <i class="fas fa-bell"></i>
            <span class="sa-dot"></span>
        </button>
        <div class="sa-header-divider"></div>

        <!-- PROFILE — AVATAR TU (BILA JINA) -->
        <a href="<?= APP_URL ?>/admin/profile.php" class="sa-header-user" title="My Profile — <?= e($full_name) ?>">
            <div class="sa-user-avatar">
                <?php if (!empty($profile_pic) && file_exists(__DIR__ . '/../' . $profile_pic)): ?>
                    <img src="<?= APP_URL ?>/<?= e($profile_pic) ?>?v=<?= time() ?>" alt="<?= e($full_name) ?>">
                <?php else: ?>
                    <?= $user_initial ?>
                <?php endif; ?>
            </div>
        </a>

        <a href="<?= APP_URL ?>/auth/logout.php" class="sa-header-btn" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</header>

<script>
// ============================================================
// DARK MODE TOGGLE
// ============================================================
(function() {
    const toggle = document.getElementById('darkModeToggle');
    if (!toggle) return;

    // Load saved preference
    if (localStorage.getItem('darkMode') === 'enabled') {
        document.body.classList.add('dark-mode');
    }

    toggle.addEventListener('click', function() {
        document.body.classList.toggle('dark-mode');
        const isDark = document.body.classList.contains('dark-mode');
        localStorage.setItem('darkMode', isDark ? 'enabled' : 'disabled');
    });
})();

// ============================================================
// LIVE CLOCK & DATE
// ============================================================
(function () {
    const timeEl = document.getElementById('saClockTime');
    const dateEl = document.getElementById('saClockDate');
    if (!timeEl || !dateEl) return;

    const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    function updateClock() {
        const now = new Date();
        let h = now.getHours();
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        const hh = String(h).padStart(2, '0');

        timeEl.textContent = `${hh}:${m}:${s} ${ampm}`;

        const dayName = days[now.getDay()];
        const day = String(now.getDate()).padStart(2, '0');
        const month = months[now.getMonth()];
        const year = now.getFullYear();
        dateEl.textContent = `${dayName}, ${day} ${month} ${year}`;
    }

    updateClock();
    setInterval(updateClock, 1000);
})();

// ============================================================
// GLOBAL SEARCH JS
// ============================================================
(function () {
    const panel     = document.getElementById('globalSearchPanel');
    const input     = document.getElementById('globalSearchInput');
    const results   = document.getElementById('globalSearchResults');
    const spinner   = document.getElementById('globalSearchSpinner');
    const countEl   = document.getElementById('searchResultCount');

    if (!panel || !input || !results) return;

    let searchTimeout = null;
    let currentItems = [];
    let activeIndex = -1;

    const quickLinks = [
        { type: 'page', icon: 'fa-chart-pie', title: 'Dashboard', subtitle: 'Pharmacy overview', url: '<?= APP_URL ?>/admin/index.php' },
        { type: 'page', icon: 'fa-pills', title: 'Products', subtitle: 'Product catalog', url: '<?= APP_URL ?>/admin/products.php' },
        { type: 'page', icon: 'fa-boxes-stacked', title: 'Inventory', subtitle: 'Stock management', url: '<?= APP_URL ?>/admin/inventory.php' },
        { type: 'page', icon: 'fa-cash-register', title: 'Sales / POS', subtitle: 'Point of sale', url: '<?= APP_URL ?>/admin/pos.php' },
        { type: 'page', icon: 'fa-users', title: 'Employees', subtitle: 'Manage staff', url: '<?= APP_URL ?>/admin/employees.php' },
        { type: 'page', icon: 'fa-code-branch', title: 'Branches', subtitle: 'Pharmacy branches', url: '<?= APP_URL ?>/admin/branches.php' },
        { type: 'page', icon: 'fa-user-friends', title: 'Customers', subtitle: 'Customer records', url: '<?= APP_URL ?>/admin/customers.php' },
        { type: 'page', icon: 'fa-truck', title: 'Suppliers', subtitle: 'Supplier records', url: '<?= APP_URL ?>/admin/suppliers.php' },
        { type: 'page', icon: 'fa-chart-line', title: 'Reports', subtitle: 'Business reports', url: '<?= APP_URL ?>/admin/reports.php' },
        { type: 'page', icon: 'fa-receipt', title: 'Expenses', subtitle: 'Expense tracking', url: '<?= APP_URL ?>/admin/expenses.php' },
        { type: 'page', icon: 'fa-gear', title: 'Settings', subtitle: 'Pharmacy settings', url: '<?= APP_URL ?>/admin/settings.php' },
    ];

    function openSearch() {
        panel.classList.add('active');
        input.value = '';
        input.focus();
        renderResults('');
    }

    function closeSearch() {
        panel.classList.remove('active');
        input.value = '';
        currentItems = [];
        activeIndex = -1;
    }

    window.openGlobalSearch = openSearch;

    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (panel.classList.contains('active')) {
                closeSearch();
            } else {
                openSearch();
            }
        }
        if (e.key === 'Escape') {
            closeSearch();
        }
    });

    document.addEventListener('click', function (e) {
        if (panel.classList.contains('active') && !panel.contains(e.target) && !e.target.closest('.sa-global-search')) {
            closeSearch();
        }
    });

    function escapeHtml(str) {
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function escapeRegex(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function highlight(text, query) {
        if (!query) return escapeHtml(text);
        const safe = escapeHtml(text);
        const regex = new RegExp('(' + escapeRegex(query) + ')', 'gi');
        return safe.replace(regex, '<mark class="search-highlight">$1</mark>');
    }

    function renderResults(query) {
        const q = query.toLowerCase().trim();
        activeIndex = -1;

        if (q === '') {
            const items = quickLinks.slice(0, 6);
            results.innerHTML = `
                <div class="sa-search-section">
                    <div class="sa-search-section-title"><i class="fas fa-bolt"></i> Quick Links</div>
                    ${items.map((link, i) => `
                        <a href="${link.url}" class="sa-search-result" data-index="${i}">
                            <div class="sa-search-result-icon page"><i class="fas ${link.icon}"></i></div>
                            <div class="sa-search-result-body">
                                <div class="sa-search-result-title">${escapeHtml(link.title)}</div>
                                <div class="sa-search-result-subtitle">${escapeHtml(link.subtitle)}</div>
                            </div>
                            <i class="fas fa-arrow-right" style="color:#94A3B8;font-size:0.7rem;"></i>
                        </a>
                    `).join('')}
                </div>
            `;
            currentItems = Array.from(results.querySelectorAll('.sa-search-result'));
            countEl.textContent = items.length + ' quick links';
            return;
        }

        spinner.classList.add('active');
        results.innerHTML = '';

        fetch('<?= APP_URL ?>/admin/api/global-search.php?q=' + encodeURIComponent(q), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            spinner.classList.remove('active');
            renderServerResults(data, q);
        })
        .catch(err => {
            spinner.classList.remove('active');
            console.error('Search error:', err);
            results.innerHTML = `
                <div class="sa-search-empty">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p>Search failed. Please try again.</p>
                </div>
            `;
        });
    }

    function renderServerResults(data, query) {
        const sections = [];

        if (data.products && data.products.length) {
            sections.push(renderSection('Products', 'fa-pills', 'product', data.products, '<?= APP_URL ?>/admin/product-view.php?id=', 'name', 'sku', query));
        }
        if (data.customers && data.customers.length) {
            sections.push(renderSection('Customers', 'fa-user-friends', 'customer', data.customers, '<?= APP_URL ?>/admin/customer-edit.php?id=', 'full_name', 'phone', query));
        }
        if (data.suppliers && data.suppliers.length) {
            sections.push(renderSection('Suppliers', 'fa-truck', 'supplier', data.suppliers, '<?= APP_URL ?>/admin/supplier-edit.php?id=', 'name', 'phone', query));
        }
        if (data.employees && data.employees.length) {
            sections.push(renderSection('Employees', 'fa-users', 'employee', data.employees, '<?= APP_URL ?>/admin/employee-edit.php?id=', 'full_name', 'username', query));
        }
        if (data.sales && data.sales.length) {
            sections.push(renderSection('Sales', 'fa-receipt', 'sale', data.sales, '<?= APP_URL ?>/admin/sale-view.php?id=', 'invoice_number', 'customer_name', query));
        }
        if (data.branches && data.branches.length) {
            sections.push(renderSection('Branches', 'fa-code-branch', 'branch', data.branches, '<?= APP_URL ?>/admin/branches.php?id=', 'branch_name', 'branch_code', query));
        }

        const pageMatches = quickLinks.filter(l => l.title.toLowerCase().includes(query));
        if (pageMatches.length) {
            sections.push(renderSection('Pages', 'fa-bolt', 'page', pageMatches, '', 'title', 'subtitle', query));
        }

        if (sections.length === 0) {
            results.innerHTML = `
                <div class="sa-search-empty">
                    <i class="fas fa-search"></i>
                    <p>No results for "<strong>${escapeHtml(query)}</strong>"</p>
                </div>
            `;
            currentItems = [];
            countEl.textContent = '0 results';
            return;
        }

        results.innerHTML = sections.join('');
        currentItems = Array.from(results.querySelectorAll('.sa-search-result'));
        countEl.textContent = currentItems.length + ' results';
        currentItems.forEach((el, i) => el.setAttribute('data-index', i));
    }

    function renderSection(title, icon, type, items, urlPrefix, titleKey, subtitleKey, query) {
        return `
            <div class="sa-search-section">
                <div class="sa-search-section-title"><i class="fas ${icon}"></i> ${title} <span style="color:#94A3B8;">(${items.length})</span></div>
                ${items.map(item => {
                    const id = item.id || '';
                    const url = urlPrefix ? (urlPrefix + id) : (item.url || '#');
                    const titleText = item[titleKey] || 'Untitled';
                    const subtitleText = item[subtitleKey] || '';
                    return `
                        <a href="${url}" class="sa-search-result" data-type="${type}">
                            <div class="sa-search-result-icon ${type}"><i class="fas ${icon}"></i></div>
                            <div class="sa-search-result-body">
                                <div class="sa-search-result-title">${highlight(titleText, query)}</div>
                                <div class="sa-search-result-subtitle">${highlight(subtitleText, query)}</div>
                            </div>
                        </a>
                    `;
                }).join('')}
            </div>
        `;
    }

    input.addEventListener('input', function () {
        clearTimeout(searchTimeout);
        const q = input.value;
        searchTimeout = setTimeout(() => renderResults(q), 250);
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (currentItems.length === 0) return;
            activeIndex = (activeIndex + 1) % currentItems.length;
            updateActive();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (currentItems.length === 0) return;
            activeIndex = (activeIndex - 1 + currentItems.length) % currentItems.length;
            updateActive();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (activeIndex >= 0 && currentItems[activeIndex]) {
                window.location.href = currentItems[activeIndex].getAttribute('href');
            }
        }
    });

    function updateActive() {
        currentItems.forEach((el, i) => el.classList.toggle('active', i === activeIndex));
        if (activeIndex >= 0 && currentItems[activeIndex]) {
            currentItems[activeIndex].scrollIntoView({ block: 'nearest' });
        }
    }
})();

// ============================================================
// SIDEBAR TOGGLE
// ============================================================
function toggleSidebar() {
    if (window.innerWidth <= 991.98) {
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
</script>