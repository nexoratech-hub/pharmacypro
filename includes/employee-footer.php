<?php
// ================================================================
// FILE: includes/employee-footer.php
// Employee Footer — GREEN THEME (#05472A)
// ================================================================
?>
<style>
    .emp-footer {
        margin-top: 2rem;
        padding: 1.15rem 1.5rem;
        border-top: 1px solid #E2E8F0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.75rem;
        font-size: 0.82rem;
        color: #64748B;
        background: #fff;
        border-radius: 18px;
    }
    body.dark-mode .emp-footer {
        background: #1E293B;
        border-top-color: #334155;
        color: #94A3B8;
    }
    .emp-footer-brand {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 600;
        color: #1E293B;
    }
    body.dark-mode .emp-footer-brand { color: #F1F5F9; }
    .emp-footer-brand i { color: #05472A; }
    body.dark-mode .emp-footer-brand i { color: #10B981; }
</style>

<footer class="emp-footer">
    <div class="emp-footer-brand">
        <i class="fas fa-prescription-bottle-medical"></i>
        <span>PharmacyPro</span>
    </div>
    <div>
        &copy; <?= date('Y') ?> BismartTech. All rights reserved.
    </div>
</footer>