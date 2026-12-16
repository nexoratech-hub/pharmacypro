<?php
// ================================================================
// FILE: includes/admin-footer.php
// Admin Footer — BLUE theme
// ================================================================
?>
<style>
.sa-footer {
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
.sa-footer-brand {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    color: #1E293B;
}
.sa-footer-brand i { color: #007EFF; }
.sa-footer-links {
    display: flex;
    gap: 1.25rem;
}
.sa-footer-links a {
    color: #64748B;
    text-decoration: none;
    transition: color 0.2s ease;
}
.sa-footer-links a:hover { color: #007EFF; }

@media (max-width: 575.98px) {
    .sa-footer { flex-direction: column; text-align: center; }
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