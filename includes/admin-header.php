<?php
// ================================================================
// FILE: includes/admin-header.php
// Admin Header — Favicon + Search Icon Moja + Profile Picture
// ================================================================

if (!isset($profile_pic)) {
    $profile_pic = $current_user['profile_pic'] ?? null;
}
$full_name = $full_name ?? ($current_user['full_name'] ?? 'Admin');
$user_initial = strtoupper(substr($full_name, 0, 1));
?>

<!-- ============================================================
     FAVICON — Shared (inarithiwa na pages zote)
     ============================================================ -->
<link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
<link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">
<link rel="shortcut icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">

<style>
    .sa-header {
        position: fixed;
        top: 0;
        left: 270px;
        right: 0;
        height: 70px;
        background: rgba(255, 255, 255, 0.88);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 1.5rem;
        z-index: 999;
        transition: left 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06), 0 4px 20px rgba(15, 23, 42, 0.04);
        border-bottom: 1px solid #E2E8F0;
    }

    body.sidebar-collapsed .sa-header { left: 80px; }

    .sa-header-left {
        display: flex;
        align-items: center;
        gap: 1rem;
        flex: 1;
        min-width: 0;
    }

    .sa-toggle-btn {
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        width: 40px; height: 40px;
        border-radius: 11px;
        color: #334155;
        font-size: 1.05rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }
    .sa-toggle-btn:hover {
        background: #EFF6FF;
        color: #0066CC;
        border-color: #BFDBFE;
    }

    .sa-page-title {
        font-size: 1.12rem;
        font-weight: 700;
        color: #1E293B;
        margin: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sa-page-title small {
        display: block;
        font-size: 0.74rem;
        color: #64748B;
        margin-top: 2px;
        font-weight: 500;
    }

    /* ============================================================
       GLOBAL SEARCH — BLUE (kama sidebar #007EFF)
       ============================================================ */
    .sa-global-search {
        position: relative;
        flex: 1;
        max-width: 480px;
        margin: 0 1rem;
    }

    /* Trigger button — BLUE */
    .sa-search-trigger {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        width: 100%;
        height: 44px;
        padding: 0 6px 0 16px;
        background: #007EFF;
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 12px;
        color: #fff;
        font-size: 0.88rem;
        font-family: inherit;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        text-align: left;
        box-shadow:
            0 4px 12px -2px rgba(0, 126, 255, 0.4),
            inset 0 1px 0 rgba(255, 255, 255, 0.2);
    }
    .sa-search-trigger:hover {
        background: #0066CC;
        transform: translateY(-1px);
        box-shadow:
            0 6px 18px -2px rgba(0, 126, 255, 0.55),
            inset 0 1px 0 rgba(255, 255, 255, 0.25);
    }
    .sa-search-trigger:active {
        transform: translateY(0);
        box-shadow: 0 2px 8px -2px rgba(0, 126, 255, 0.4);
    }

    .sa-search-trigger .placeholder {
        flex: 1;
        color: rgba(255, 255, 255, 0.9);
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Search button (upande wa kulia) — ICON MOJA TU */
    .sa-search-trigger .search-btn-icon {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        background: rgba(255, 255, 255, 0.22);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.2s ease;
        border: 1px solid rgba(255, 255, 255, 0.25);
    }
    .sa-search-trigger:hover .search-btn-icon {
        background: rgba(255, 255, 255, 0.35);
        transform: scale(1.05);
    }
    .sa-search-trigger .search-btn-icon i {
        color: #fff;
        font-size: 0.85rem;
    }

    /* Search panel */
    .sa-search-panel {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        background: #fff;
        border-radius: 14px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 20px 50px -12px rgba(15, 23, 42, 0.25), 0 0 0 1px rgba(15, 23, 42, 0.03);
        max-height: 500px;
        overflow: hidden;
        display: none;
        z-index: 2000;
        animation: searchPanelIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .sa-search-panel.active { display: block; }

    @keyframes searchPanelIn {
        from { opacity: 0; transform: translateY(-8px) scale(0.98); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }

    .sa-search-input-wrap {
        position: relative;
        padding: 0.85rem;
        border-bottom: 1px solid #F1F5F9;
    }

    .sa-search-input {
        width: 100%;
        height: 44px;
        padding: 0 44px 0 40px;
        border-radius: 11px;
        border: 2px solid #007EFF;
        background: #fff;
        color: #1E293B;
        font-size: 0.9rem;
        font-family: inherit;
        outline: none;
        box-shadow: 0 0 0 4px rgba(0, 126, 255, 0.1);
    }
    .sa-search-input::placeholder { color: #94A3B8; }

    .sa-search-input-icon {
        position: absolute;
        left: 1.6rem;
        top: 50%;
        transform: translateY(-50%);
        color: #007EFF;
        font-size: 0.95rem;
        pointer-events: none;
    }

    .sa-search-spinner {
        position: absolute;
        right: 1.6rem;
        top: 50%;
        transform: translateY(-50%);
        color: #007EFF;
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
    .sa-search-results::-webkit-scrollbar-thumb { background: #E2E8F0; border-radius: 3px; }

    .sa-search-section { margin-bottom: 0.5rem; }

    .sa-search-section-title {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #64748B;
        padding: 0.5rem 0.75rem 0.35rem;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }
    .sa-search-section-title i { color: #007EFF; font-size: 0.72rem; }

    .sa-search-result {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.65rem 0.75rem;
        border-radius: 9px;
        text-decoration: none;
        color: #334155;
        transition: all 0.15s ease;
        cursor: pointer;
    }
    .sa-search-result:hover, .sa-search-result.active {
        background: #EFF6FF;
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
    .sa-search-result-icon.product   { background: rgba(0, 126, 255, 0.1); color: #007EFF; }
    .sa-search-result-icon.customer  { background: #ECFDF5; color: #059669; }
    .sa-search-result-icon.supplier  { background: #FFFBEB; color: #D97706; }
    .sa-search-result-icon.employee  { background: #F5F3FF; color: #7C3AED; }
    .sa-search-result-icon.sale      { background: #ECFDF5; color: #059669; }
    .sa-search-result-icon.branch    { background: rgba(0, 126, 255, 0.1); color: #007EFF; }
    .sa-search-result-icon.page      { background: #F1F5F9; color: #475569; }

    .sa-search-result-body { flex: 1; min-width: 0; }
    .sa-search-result-title {
        font-size: 0.85rem;
        font-weight: 600;
        color: #1E293B;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sa-search-result-subtitle {
        font-size: 0.72rem;
        color: #64748B;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 1px;
    }

    mark.search-highlight {
        background: #FEF08A;
        color: #854D0E;
        padding: 0 2px;
        border-radius: 3px;
        font-weight: 700;
    }

    .sa-search-empty {
        padding: 2rem 1rem;
        text-align: center;
        color: #64748B;
    }
    .sa-search-empty i {
        font-size: 2rem;
        color: #CBD5E1;
        display: block;
        margin-bottom: 0.5rem;
    }
    .sa-search-empty p { font-size: 0.85rem; margin: 0; }

    .sa-search-hint {
        padding: 0.5rem 0.75rem;
        border-top: 1px solid #F1F5F9;
        font-size: 0.7rem;
        color: #94A3B8;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .sa-search-hint kbd {
        display: inline-block;
        padding: 1px 5px;
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        border-radius: 4px;
        font-size: 0.65rem;
        font-family: monospace;
        margin: 0 1px;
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
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        color: #475569;
        font-size: 0.95rem;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .sa-header-btn:hover {
        background: #EFF6FF;
        color: #0066CC;
        border-color: #BFDBFE;
    }

    .sa-header-btn .sa-dot {
        position: absolute;
        top: 8px; right: 10px;
        width: 8px; height: 8px;
        background: #EF4444;
        border-radius: 50%;
        border: 2px solid #fff;
        animation: pulseDot 2s infinite;
    }
    @keyframes pulseDot {
        0%, 100% { transform: scale(1); opacity: 1; }
        50%      { transform: scale(1.25); opacity: 0.7; }
    }

    .sa-header-divider {
        width: 1px;
        height: 28px;
        background: #E2E8F0;
    }

    .sa-header-user {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.3rem 0.75rem 0.3rem 0.3rem;
        background: #F1F5F9;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .sa-header-user:hover {
        background: #EFF6FF;
        border-color: #BFDBFE;
    }

    .sa-header-user .sa-user-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #007EFF;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.8rem;
        box-shadow: 0 2px 8px rgba(0, 126, 255, 0.4);
        overflow: hidden;
        flex-shrink: 0;
        border: 2px solid #fff;
        padding: 0;
    }
    .sa-header-user .sa-user-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
        border-radius: 50%;
    }

    .sa-header-user span {
        font-size: 0.85rem;
        font-weight: 600;
        color: #334155;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 140px;
    }

    /* Mobile */
    @media (max-width: 991.98px) {
        .sa-header { left: 0 !important; }
        .sa-global-search { display: none; }
    }

    @media (max-width: 767.98px) {
        .sa-page-title small { display: none; }
        .sa-header-user span { display: none; }
    }

    @media (max-width: 575.98px) {
        .sa-header { padding: 0 0.85rem; }
        .sa-header-right { gap: 0.35rem; }
        .sa-header-btn { width: 38px; height: 38px; font-size: 0.85rem; }
        .sa-header-divider { display: none; }
        .sa-page-title { font-size: 1rem; }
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

    <!-- GLOBAL SEARCH — BLUE (icon moja tu — ndani ya search bar) -->
    <div class="sa-global-search">
        <button type="button" class="sa-search-trigger" onclick="openGlobalSearch()">
            <span class="placeholder">Search products, customers, sales...</span>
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
                       placeholder="Search products, customers, suppliers, employees..."
                       autocomplete="off">
                <i class="fas fa-circle-notch fa-spin sa-search-spinner" id="globalSearchSpinner"></i>
            </div>
            <div class="sa-search-results" id="globalSearchResults">
                <!-- Filled by JS -->
            </div>
            <div class="sa-search-hint">
                <span><kbd>↑</kbd><kbd>↓</kbd> navigate &nbsp; <kbd>↵</kbd> open &nbsp; <kbd>esc</kbd> close</span>
                <span id="searchResultCount"></span>
            </div>
        </div>
    </div>

    <div class="sa-header-right">
        <!-- ONGEZA HAPA: Search button ya header (kama unataka) -->
        <!-- Kama haitaki, iondoe — search ipo kwenye bar ya katikati -->

        <button class="sa-header-btn" title="Notifications">
            <i class="fas fa-bell"></i>
            <span class="sa-dot"></span>
        </button>
        <div class="sa-header-divider"></div>

        <a href="<?= APP_URL ?>/admin/profile.php" class="sa-header-user" title="My Profile">
            <div class="sa-user-avatar">
                <?php if (!empty($profile_pic) && file_exists(__DIR__ . '/../' . $profile_pic)): ?>
                    <img src="<?= APP_URL ?>/<?= e($profile_pic) ?>?v=<?= time() ?>" alt="<?= e($full_name) ?>">
                <?php else: ?>
                    <?= $user_initial ?>
                <?php endif; ?>
            </div>
            <span><?= e($full_name) ?></span>
        </a>

        <a href="<?= APP_URL ?>/auth/logout.php" class="sa-header-btn" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>
</header>

<script>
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