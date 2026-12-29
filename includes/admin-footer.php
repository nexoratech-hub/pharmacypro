<?php
// ================================================================
// FILE: includes/admin-footer.php
// Admin Footer — GREEN THEME (#05472A) + DARK MODE
// ✅ Green icon
// ✅ Dark mode support
// ✅ Reduced mobile size
// ✅ Better typography
// ================================================================
?>
<style>
    :root {
        --footer-bg: #fff;
        --footer-border: #E2E8F0;
        --footer-text: #64748B;
        --footer-brand-text: #1E293B;
        --footer-icon: #05472A;
        --footer-link: #64748B;
        --footer-link-hover: #05472A;
    }

    body.dark-mode {
        --footer-bg: #1E293B;
        --footer-border: #334155;
        --footer-text: #94A3B8;
        --footer-brand-text: #F1F5F9;
        --footer-icon: #10B981;
        --footer-link: #94A3B8;
        --footer-link-hover: #6EE7B7;
    }

    .sa-footer {
        margin-top: 2rem;
        padding: 1rem 1.35rem;
        border-top: 1px solid var(--footer-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        font-size: 0.8rem;
        color: var(--footer-text);
        background: var(--footer-bg);
        border-radius: 16px;
        transition: background 0.3s ease, border-color 0.3s ease, color 0.3s ease;
    }

    .sa-footer-brand {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 600;
        color: var(--footer-brand-text);
        transition: color 0.3s ease;
    }

    .sa-footer-brand i {
        color: var(--footer-icon);
        font-size: 0.95rem;
        transition: color 0.3s ease;
    }

    .sa-footer-links {
        display: flex;
        gap: 1.15rem;
    }

    .sa-footer-links a {
        color: var(--footer-link);
        text-decoration: none;
        font-size: 0.78rem;
        font-weight: 500;
        transition: color 0.2s ease;
    }

    .sa-footer-links a:hover {
        color: var(--footer-link-hover);
    }

    /* ============================================================
       MOBILE — PUNGUZA SIZE
       ============================================================ */
    @media (max-width: 767.98px) {
        .sa-footer {
            padding: 0.85rem 1rem;
            font-size: 0.75rem;
            gap: 0.5rem;
            margin-top: 1.5rem;
        }
        .sa-footer-brand {
            font-size: 0.75rem;
            gap: 0.4rem;
        }
        .sa-footer-brand i {
            font-size: 0.82rem;
        }
        .sa-footer-links {
            gap: 0.85rem;
        }
        .sa-footer-links a {
            font-size: 0.72rem;
        }
    }

    @media (max-width: 575.98px) {
        .sa-footer {
            flex-direction: column;
            text-align: center;
            padding: 0.75rem 0.85rem;
            font-size: 0.72rem;
            border-radius: 14px;
        }
        .sa-footer-brand {
            font-size: 0.72rem;
            justify-content: center;
        }
        .sa-footer-brand i {
            font-size: 0.78rem;
        }
        .sa-footer-links {
            gap: 0.75rem;
            justify-content: center;
        }
        .sa-footer-links a {
            font-size: 0.7rem;
        }
    }
</style>

<footer class="sa-footer">
    <div class="sa-footer-brand">
        <i class="fas fa-mortar-pestle"></i>
        <span>&copy; <?= date('Y') ?> <?= e($pharmacy_name ?? 'My Pharmacy') ?>. All rights reserved.</span>
    </div>
    <div class="sa-footer-links">
        <a href="#">Privacy</a>
        <a href="#">Terms</a>
        <a href="#">Support</a>
    </div>
</footer>