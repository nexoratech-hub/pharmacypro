<?php
// ================================================================
// FILE: admin/sale-print.php
// Print Receipt — PROFESSIONAL RECEIPT + PRINT-READY
// ✅ Receipt layout (header, items, totals, footer)
// ✅ Print-ready (black & white kwa print)
// ✅ Auto-print (optional)
// ✅ Green theme (screen) + Dark mode
// ✅ Prescription info
// ✅ Customer info
// ✅ Responsive
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin', 'cashier']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Print Receipt';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : (($current_user['role_code'] === 'pharmacy_admin') ? 'Pharmacy Admin' : 'Cashier');
$current_page = basename($_SERVER['PHP_SELF']);

$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';
$pharmacy_code = $current_user['pharmacy_code'] ?? 'PHARM';
$errors = [];

// ── Get sale ID ────────────────────────────────────────────
$sale_id = (int) ($_GET['id'] ?? 0);
if ($sale_id <= 0) {
    $_SESSION['flash_error'] = 'Invalid sale ID.';
    redirect(APP_URL . '/admin/sales.php');
}

// ── Fetch sale ─────────────────────────────────────────────
$sale = DB::one("
    SELECT s.*, u.full_name AS cashier_name
    FROM sales s
    LEFT JOIN users u ON u.id = s.user_id
    WHERE s.id = ? AND s.pharmacy_id = ?
", [$sale_id, $pharmacy_id]);

if (!$sale) {
    $_SESSION['flash_error'] = 'Sale not found.';
    redirect(APP_URL . '/admin/sales.php');
}

// ── Fetch sale items ───────────────────────────────────────
$items = DB::all("SELECT * FROM sale_items WHERE sale_id = ? ORDER BY id ASC", [$sale_id]);

// ── Fetch pharmacy info ────────────────────────────────────
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);

// ── Fetch branch info (HQ) ─────────────────────────────────
$branch = DB::one("SELECT * FROM branches WHERE pharmacy_id = ? AND is_headquarters = 1 LIMIT 1", [$pharmacy_id]);

// ── Prescription info ──────────────────────────────────────
$prescription = null;
if (($sale['sale_type'] ?? '') === 'prescription') {
    $prescription = DB::one("SELECT * FROM prescriptions WHERE sale_id = ? AND pharmacy_id = ?", [$sale_id, $pharmacy_id]);
}

// ── Totals ─────────────────────────────────────────────────
$subtotal = (float)$sale['subtotal'];
$discount = (float)$sale['discount'];
$total = (float)$sale['total_amount'];
$paid = (float)$sale['amount_paid'];
$change = (float)$sale['change_due'];
$debt = (float)$sale['debt_amount'];

// ── Auto-print (optional — set to true kama unataka auto-print) ──
$auto_print = false;

// ── Receipt number ─────────────────────────────────────────
$receipt_no = 'RCP-' . str_pad((string)$sale['id'], 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt — <?= e($sale['invoice_number']) ?></title>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary:    #05472A;
            --primary-dk: #043D24;
            --primary-lt: #10B981;
            --green-50:   #ECFDF5;
            --green-100:  #D1FAE5;
            --green-200:  #A7F3D0;
            --green-500:  #10B981;
            --green-600:  #059669;
            --green-700:  #047857;
            --red-50:     #FEF2F2;
            --red-200:    #FECACA;
            --red-500:    #EF4444;
            --red-600:    #DC2626;
            --amber-50:   #FFFBEB;
            --amber-500:  #F59E0B;
            --amber-600:  #D97706;
            --slate-50:   #F8FAFC;
            --slate-100:  #F1F5F9;
            --slate-200:  #E2E8F0;
            --slate-300:  #CBD5E1;
            --slate-400:  #94A3B8;
            --slate-500:  #64748B;
            --slate-600:  #475569;
            --slate-700:  #334155;
            --slate-800:  #1E293B;
            --slate-900:  #0F172A;

            --bg-body: #F8FAFC;
            --bg-card: #ffffff;
            --text-primary: #1E293B;
            --text-secondary: #64748B;
            --text-muted: #94A3B8;
            --border-color: #E2E8F0;
            --card-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        body.dark-mode {
            --bg-body: #0F172A;
            --bg-card: #1E293B;
            --text-primary: #F1F5F9;
            --text-secondary: #94A3B8;
            --text-muted: #64748B;
            --border-color: #334155;
            --card-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);

            --slate-50: #0F172A;
            --slate-100: #1E293B;
            --slate-200: #334155;
            --slate-300: #475569;
            --slate-400: #94A3B8;
            --slate-500: #CBD5E1;
            --slate-600: #E2E8F0;
            --slate-700: #F1F5F9;
            --slate-800: #F8FAFC;
            --slate-900: #ffffff;

            --green-50: rgba(16, 185, 129, 0.15);
            --green-100: rgba(16, 185, 129, 0.2);
            --green-200: rgba(16, 185, 129, 0.3);
            --red-50: rgba(239, 68, 68, 0.15);
            --red-200: rgba(239, 68, 68, 0.3);
            --amber-50: rgba(245, 158, 11, 0.15);
        }

        * { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;
            background:var(--bg-body);
            background-image:
                radial-gradient(at 0% 0%, rgba(5,71,42,0.08) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16,185,129,0.06) 0px, transparent 50%);
            background-attachment:fixed;
            color:var(--text-primary);
            min-height:100vh;
            -webkit-font-smoothing:antialiased;
            transition: background 0.3s ease, color 0.3s ease;
            padding:1.5rem 1rem;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:flex-start;
            gap:1rem;
        }

        /* ACTION BAR (screen only) */
        .action-bar {
            display:flex;
            align-items:center;
            justify-content:center;
            gap:0.5rem;
            flex-wrap:wrap;
            padding:0.75rem 1rem;
            background:var(--bg-card);
            border:1px solid var(--border-color);
            border-radius:14px;
            box-shadow:var(--card-shadow);
            margin-bottom:0.5rem;
        }

        .sa-btn {
            display:inline-flex;
            align-items:center;
            gap:0.5rem;
            padding:0.65rem 1.1rem;
            border-radius:10px;
            font-size:0.85rem;
            font-weight:700;
            cursor:pointer;
            border:none;
            text-decoration:none;
            transition:all 0.2s ease;
            font-family:inherit;
            white-space:nowrap;
        }
        .sa-btn-primary {
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
            box-shadow:0 4px 14px -2px rgba(5,71,42,0.55);
        }
        .sa-btn-primary:hover {
            background:linear-gradient(135deg, #043D24 0%, #032E1B 100%);
            transform:translateY(-2px);
            color:#fff;
            box-shadow:0 6px 18px -2px rgba(5,71,42,0.65);
        }
        .sa-btn-ghost {
            background:var(--bg-card);
            color:var(--text-primary);
            border:1px solid var(--border-color);
        }
        .sa-btn-ghost:hover {
            border-color:var(--green-500);
            background:var(--green-50);
            color:var(--green-700);
        }
        .sa-btn-success {
            background:linear-gradient(135deg, #10B981 0%, #059669 100%);
            color:#fff;
            box-shadow:0 4px 14px -2px rgba(16,185,129,0.55);
        }
        .sa-btn-success:hover {
            background:linear-gradient(135deg, #059669 0%, #047857 100%);
            transform:translateY(-2px);
            color:#fff;
        }

        /* RECEIPT */
        .receipt {
            width:100%;
            max-width:420px;
            background:var(--bg-card);
            border-radius:14px;
            box-shadow:0 12px 32px -8px rgba(15, 23, 42, 0.15);
            padding:1.5rem 1.25rem;
            font-family:'JetBrains Mono', 'Courier New', monospace;
            color:var(--text-primary);
            position:relative;
            overflow:hidden;
            transition: background 0.3s ease, color 0.3s ease;
        }
        body.dark-mode .receipt {
            box-shadow:0 12px 32px -8px rgba(0, 0, 0, 0.6);
        }

        /* Receipt top accent */
        .receipt::before {
            content:'';
            position:absolute;
            top:0; left:0; right:0;
            height:4px;
            background:linear-gradient(90deg, #05472A, #10B981, #05472A);
        }

        /* HEADER */
        .receipt-header {
            text-align:center;
            padding-bottom:1rem;
            border-bottom:2px dashed var(--border-color);
            margin-bottom:1rem;
        }
        .receipt-logo {
            width:56px; height:56px;
            margin:0 auto 0.65rem;
            border-radius:14px;
            background:linear-gradient(135deg, #05472A 0%, #10B981 100%);
            display:flex;
            align-items:center;
            justify-content:center;
            color:#fff;
            font-size:1.3rem;
            box-shadow:0 4px 12px rgba(5, 71, 42, 0.35);
        }
        .receipt-logo img {
            width:100%;
            height:100%;
            object-fit:cover;
            border-radius:14px;
        }
        .receipt-pharmacy-name {
            font-size:1.15rem;
            font-weight:900;
            color:var(--text-primary);
            letter-spacing:-0.02em;
            margin-bottom:0.25rem;
            text-transform:uppercase;
        }
        .receipt-pharmacy-info {
            font-size:0.72rem;
            color:var(--text-secondary);
            line-height:1.5;
            font-weight:500;
        }
        .receipt-pharmacy-info strong {
            color:var(--text-primary);
            font-weight:700;
        }

        /* INVOICE + DATE */
        .receipt-meta {
            display:flex;
            justify-content:space-between;
            align-items:center;
            font-size:0.75rem;
            padding:0.6rem 0;
            border-bottom:1px dashed var(--border-color);
            margin-bottom:0.75rem;
            font-weight:600;
        }
        .receipt-meta-label {
            color:var(--text-secondary);
            font-size:0.68rem;
            text-transform:uppercase;
            letter-spacing:0.04em;
        }
        .receipt-meta-value {
            color:var(--text-primary);
            font-weight:800;
            font-size:0.82rem;
        }

        /* CUSTOMER */
        .receipt-customer {
            padding:0.65rem 0.85rem;
            background:var(--slate-50);
            border-radius:9px;
            margin-bottom:0.75rem;
            font-size:0.78rem;
        }
        body.dark-mode .receipt-customer { background:#0F172A; }
        .receipt-customer-row {
            display:flex;
            justify-content:space-between;
            gap:0.5rem;
            padding:0.15rem 0;
        }
        .receipt-customer-label {
            color:var(--text-secondary);
            font-weight:600;
            font-size:0.72rem;
        }
        .receipt-customer-value {
            color:var(--text-primary);
            font-weight:700;
        }

        /* ITEMS */
        .receipt-items {
            margin-bottom:0.75rem;
        }
        .receipt-item {
            display:flex;
            justify-content:space-between;
            align-items:flex-start;
            gap:0.5rem;
            padding:0.5rem 0;
            font-size:0.78rem;
            border-bottom:1px solid var(--slate-100);
        }
        body.dark-mode .receipt-item { border-bottom-color:#334155; }
        .receipt-item:last-child { border-bottom:none; }

        .receipt-item-info {
            flex:1;
            min-width:0;
        }
        .receipt-item-name {
            font-weight:700;
            color:var(--text-primary);
            margin-bottom:0.15rem;
            font-size:0.8rem;
        }
        .receipt-item-qty {
            font-size:0.68rem;
            color:var(--text-secondary);
            font-weight:600;
        }
        .receipt-item-total {
            font-weight:800;
            color:var(--text-primary);
            white-space:nowrap;
            font-variant-numeric:tabular-nums;
        }

        /* TOTALS */
        .receipt-totals {
            padding-top:0.75rem;
            border-top:2px dashed var(--border-color);
            margin-bottom:0.75rem;
        }
        .receipt-total-row {
            display:flex;
            justify-content:space-between;
            gap:0.5rem;
            padding:0.25rem 0;
            font-size:0.78rem;
            font-weight:600;
        }
        .receipt-total-row .label {
            color:var(--text-secondary);
        }
        .receipt-total-row .value {
            color:var(--text-primary);
            font-variant-numeric:tabular-nums;
            font-weight:700;
        }
        .receipt-total-row.grand {
            padding-top:0.65rem;
            margin-top:0.5rem;
            border-top:2px solid var(--text-primary);
            font-size:1rem;
            font-weight:900;
        }
        .receipt-total-row.grand .label {
            color:var(--text-primary);
            font-weight:900;
        }
        .receipt-total-row.grand .value {
            color:var(--text-primary);
            font-size:1.15rem;
        }
        .receipt-total-row.paid .value { color:var(--green-700); font-weight:800; }
        .receipt-total-row.debt .value { color:var(--red-600); font-weight:800; }

        /* PAYMENT METHOD */
        .receipt-payment {
            padding:0.65rem 0.85rem;
            background:var(--green-50);
            border:1px dashed var(--green-500);
            border-radius:9px;
            margin-bottom:0.75rem;
            font-size:0.78rem;
            display:flex;
            justify-content:space-between;
            align-items:center;
        }
        body.dark-mode .receipt-payment {
            background:rgba(16,185,129,0.1);
            border-color:rgba(16,185,129,0.3);
        }
        .receipt-payment-label {
            color:var(--green-700);
            font-weight:700;
            text-transform:uppercase;
            font-size:0.68rem;
            letter-spacing:0.04em;
        }
        body.dark-mode .receipt-payment-label { color:#6EE7B7; }
        .receipt-payment-value {
            color:var(--green-700);
            font-weight:800;
            font-size:0.82rem;
        }
        body.dark-mode .receipt-payment-value { color:#6EE7B7; }

        /* PRESCRIPTION */
        .receipt-prescription {
            padding:0.65rem 0.85rem;
            background:var(--amber-50);
            border:1px dashed var(--amber-500);
            border-radius:9px;
            margin-bottom:0.75rem;
            font-size:0.75rem;
        }
        body.dark-mode .receipt-prescription {
            background:rgba(245,158,11,0.1);
            border-color:rgba(245,158,11,0.3);
        }
        .receipt-prescription-title {
            font-weight:800;
            color:var(--amber-700);
            margin-bottom:0.35rem;
            font-size:0.72rem;
            text-transform:uppercase;
            letter-spacing:0.04em;
            display:flex;
            align-items:center;
            gap:0.35rem;
        }
        .receipt-prescription-row {
            display:flex;
            justify-content:space-between;
            gap:0.5rem;
            padding:0.15rem 0;
            color:var(--text-primary);
        }
        .receipt-prescription-label {
            color:var(--text-secondary);
            font-weight:600;
        }

        /* NOTES */
        .receipt-notes {
            padding:0.65rem 0.85rem;
            background:var(--slate-50);
            border-radius:9px;
            margin-bottom:0.75rem;
            font-size:0.72rem;
            color:var(--text-secondary);
            line-height:1.5;
        }
        body.dark-mode .receipt-notes { background:#0F172A; }
        .receipt-notes strong {
            color:var(--text-primary);
            font-weight:800;
            display:block;
            margin-bottom:0.2rem;
            font-size:0.68rem;
            text-transform:uppercase;
            letter-spacing:0.04em;
        }

        /* QR CODE (optional) */
        .receipt-qr {
            text-align:center;
            padding:0.65rem 0;
            margin-bottom:0.75rem;
        }
        .receipt-qr-placeholder {
            width:90px; height:90px;
            margin:0 auto;
            border-radius:9px;
            border:1px dashed var(--border-color);
            display:flex;
            align-items:center;
            justify-content:center;
            color:var(--text-muted);
            font-size:0.65rem;
            background:var(--slate-50);
        }
        body.dark-mode .receipt-qr-placeholder { background:#0F172A; }
        .receipt-qr-label {
            font-size:0.65rem;
            color:var(--text-secondary);
            font-weight:700;
            margin-top:0.35rem;
            text-transform:uppercase;
            letter-spacing:0.04em;
        }

        /* FOOTER */
        .receipt-footer {
            text-align:center;
            padding-top:0.75rem;
            border-top:2px dashed var(--border-color);
            font-size:0.72rem;
            color:var(--text-secondary);
            line-height:1.6;
        }
        .receipt-footer-thanks {
            font-size:0.85rem;
            font-weight:800;
            color:var(--text-primary);
            margin-bottom:0.25rem;
        }
        .receipt-footer-phone {
            font-weight:700;
            color:var(--primary);
        }
        body.dark-mode .receipt-footer-phone { color:#6EE7B7; }
        .receipt-footer-brand {
            margin-top:0.5rem;
            font-size:0.65rem;
            color:var(--text-muted);
            text-transform:uppercase;
            letter-spacing:0.05em;
            font-weight:600;
        }

        /* TEAR EFFECT (optional) */
        .receipt-tear {
            position:relative;
            padding-bottom:0.5rem;
        }
        .receipt-tear::after {
            content:'';
            position:absolute;
            bottom:0; left:0; right:0;
            height:8px;
            background-image:
                radial-gradient(circle at 4px 8px, transparent 4px, var(--bg-card) 5px);
            background-size:8px 8px;
            background-repeat:repeat-x;
        }

        /* PRINT */
        @media print {
            @page {
                size: 80mm auto;
                margin: 4mm;
            }

            body {
                background:#fff !important;
                color:#000 !important;
                padding:0 !important;
                display:block !important;
                background-image:none !important;
            }

            .action-bar,
            .no-print {
                display:none !important;
            }

            .receipt {
                max-width:100% !important;
                width:100% !important;
                box-shadow:none !important;
                border-radius:0 !important;
                padding:0 !important;
                background:#fff !important;
                color:#000 !important;
                font-family:'Courier New', monospace !important;
                border:none !important;
            }

            .receipt::before { display:none !important; }

            .receipt-logo {
                background:#000 !important;
                color:#fff !important;
                box-shadow:none !important;
            }

            .receipt-pharmacy-name,
            .receipt-meta-value,
            .receipt-item-name,
            .receipt-item-total,
            .receipt-total-row .value,
            .receipt-total-row.grand .label,
            .receipt-total-row.grand .value,
            .receipt-footer-thanks,
            .receipt-customer-value {
                color:#000 !important;
            }

            .receipt-pharmacy-info,
            .receipt-meta-label,
            .receipt-item-qty,
            .receipt-total-row .label,
            .receipt-customer-label,
            .receipt-footer,
            .receipt-footer-brand {
                color:#000 !important;
            }

            .receipt-total-row.grand {
                border-top:2px solid #000 !important;
            }

            .receipt-total-row.paid .value { color:#000 !important; }
            .receipt-total-row.debt .value { color:#000 !important; }

            .receipt-header,
            .receipt-meta,
            .receipt-items,
            .receipt-totals,
            .receipt-footer {
                border-color:#000 !important;
            }

            .receipt-item { border-bottom-color:#ccc !important; }

            .receipt-customer,
            .receipt-notes,
            .receipt-payment,
            .receipt-prescription {
                background:#f5f5f5 !important;
                border:1px solid #000 !important;
                color:#000 !important;
            }

            .receipt-payment-label,
            .receipt-payment-value,
            .receipt-prescription-title {
                color:#000 !important;
            }

            .receipt-qr-placeholder {
                background:#fff !important;
                border-color:#000 !important;
                color:#000 !important;
            }

            .receipt-qr-label {
                color:#000 !important;
            }

            .receipt-tear::after { display:none !important; }

            * {
                -webkit-print-color-adjust:exact !important;
                print-color-adjust:exact !important;
            }
        }

        /* MOBILE */
        @media (max-width:575.98px) {
            body { padding:1rem 0.5rem; }
            .receipt { padding:1.25rem 1rem; }
            .receipt-pharmacy-name { font-size:1rem; }
            .receipt-total-row.grand .value { font-size:1rem; }
        }
    </style>
</head>
<body>

    <!-- ACTION BAR (screen only) -->
    <div class="action-bar no-print">
        <a href="<?= APP_URL ?>/admin/sale-view.php?id=<?= (int)$sale['id'] ?>" class="sa-btn sa-btn-ghost">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <button type="button" class="sa-btn sa-btn-primary" onclick="window.print()">
            <i class="fas fa-print"></i> Print Receipt
        </button>
        <?php if ($debt > 0): ?>
            <a href="<?= APP_URL ?>/admin/debts.php" class="sa-btn sa-btn-success">
                <i class="fas fa-hand-holding-dollar"></i> Collect Payment
            </a>
        <?php endif; ?>
    </div>

    <!-- RECEIPT -->
    <div class="receipt receipt-tear" id="receipt">

        <!-- HEADER -->
        <div class="receipt-header">
            <div class="receipt-logo">
                <?php if (!empty($pharmacy['logo']) && file_exists(__DIR__ . '/../' . $pharmacy['logo'])): ?>
                    <img src="<?= APP_URL ?>/<?= e($pharmacy['logo']) ?>" alt="<?= e($pharmacy_name) ?>">
                <?php else: ?>
                    <i class="fas fa-mortar-pestle"></i>
                <?php endif; ?>
            </div>
            <div class="receipt-pharmacy-name"><?= e($pharmacy_name) ?></div>
            <div class="receipt-pharmacy-info">
                <?php if ($branch): ?>
                    <div><i class="fas fa-location-dot"></i> <?= e($branch['address'] ?? '—') ?></div>
                    <div><i class="fas fa-map"></i> <?= e($branch['district'] ?? '') ?>, <?= e($branch['region'] ?? '') ?></div>
                    <div><i class="fas fa-phone"></i> <?= e($branch['phone'] ?? $pharmacy['phone'] ?? '—') ?></div>
                    <?php if (!empty($branch['email'])): ?>
                        <div><i class="fas fa-envelope"></i> <?= e($branch['email']) ?></div>
                    <?php endif; ?>
                <?php else: ?>
                    <div><i class="fas fa-map"></i> <?= e($pharmacy['district'] ?? '') ?>, <?= e($pharmacy['region'] ?? '') ?></div>
                    <div><i class="fas fa-phone"></i> <?= e($pharmacy['phone'] ?? '—') ?></div>
                    <div><i class="fas fa-envelope"></i> <?= e($pharmacy['email'] ?? '—') ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- INVOICE + DATE -->
        <div class="receipt-meta">
            <div>
                <div class="receipt-meta-label">Invoice</div>
                <div class="receipt-meta-value"><?= e($sale['invoice_number']) ?></div>
            </div>
            <div style="text-align:right;">
                <div class="receipt-meta-label">Date</div>
                <div class="receipt-meta-value"><?= date('d M Y, H:i', strtotime($sale['created_at'])) ?></div>
            </div>
        </div>

        <!-- CUSTOMER -->
        <?php if (!empty($sale['customer_name']) || !empty($sale['customer_phone'])): ?>
            <div class="receipt-customer">
                <div class="receipt-customer-row">
                    <span class="receipt-customer-label">Customer</span>
                    <span class="receipt-customer-value"><?= e($sale['customer_name'] ?: 'Walk-in') ?></span>
                </div>
                <?php if (!empty($sale['customer_phone'])): ?>
                <div class="receipt-customer-row">
                    <span class="receipt-customer-label">Phone</span>
                    <span class="receipt-customer-value"><?= e($sale['customer_phone']) ?></span>
                </div>
                <?php endif; ?>
                <div class="receipt-customer-row">
                    <span class="receipt-customer-label">Cashier</span>
                    <span class="receipt-customer-value"><?= e($sale['cashier_name'] ?? 'Cashier') ?></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- ITEMS -->
        <div class="receipt-items">
            <?php foreach ($items as $item): ?>
                <div class="receipt-item">
                    <div class="receipt-item-info">
                        <div class="receipt-item-name"><?= e($item['product_name']) ?></div>
                        <div class="receipt-item-qty">
                            <?= (int)$item['quantity'] ?> × TSh <?= number_format((float)$item['unit_price']) ?>
                            <?php if (!empty($item['instructions'])): ?>
                                · <?= e($item['instructions']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="receipt-item-total">TSh <?= number_format((float)$item['line_total']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- TOTALS -->
        <div class="receipt-totals">
            <div class="receipt-total-row">
                <span class="label">Subtotal</span>
                <span class="value">TSh <?= number_format($subtotal) ?></span>
            </div>
            <?php if ($discount > 0): ?>
                <div class="receipt-total-row">
                    <span class="label">Discount</span>
                    <span class="value">-TSh <?= number_format($discount) ?></span>
                </div>
            <?php endif; ?>
            <div class="receipt-total-row grand">
                <span class="label">TOTAL</span>
                <span class="value">TSh <?= number_format($total) ?></span>
            </div>
            <div class="receipt-total-row paid">
                <span class="label">Paid</span>
                <span class="value">TSh <?= number_format($paid) ?></span>
            </div>
            <?php if ($change > 0): ?>
                <div class="receipt-total-row">
                    <span class="label">Change</span>
                    <span class="value">TSh <?= number_format($change) ?></span>
                </div>
            <?php endif; ?>
            <?php if ($debt > 0): ?>
                <div class="receipt-total-row debt">
                    <span class="label">Debt</span>
                    <span class="value">TSh <?= number_format($debt) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- PAYMENT METHOD -->
        <div class="receipt-payment">
            <span class="receipt-payment-label">
                <i class="fas fa-credit-card"></i>
                <?= e(ucfirst(str_replace('_', ' ', $sale['payment_method'] ?? 'cash'))) ?>
            </span>
            <span class="receipt-payment-value">
                <?= e(ucfirst($sale['sale_type'] ?? 'retail')) ?>
            </span>
        </div>

        <!-- PRESCRIPTION -->
        <?php if (($sale['sale_type'] ?? '') === 'prescription'): ?>
            <div class="receipt-prescription">
                <div class="receipt-prescription-title">
                    <i class="fas fa-prescription"></i>
                    Prescription
                </div>
                <div class="receipt-prescription-row">
                    <span class="receipt-prescription-label">Hospital</span>
                    <span><?= e($sale['hospital_name'] ?? $prescription['hospital_name'] ?? '—') ?></span>
                </div>
                <div class="receipt-prescription-row">
                    <span class="receipt-prescription-label">Doctor</span>
                    <span><?= e($sale['doctor_name'] ?? $prescription['doctor_name'] ?? '—') ?></span>
                </div>
                <div class="receipt-prescription-row">
                    <span class="receipt-prescription-label">Rx #</span>
                    <span><?= e($sale['prescription_number'] ?? $prescription['prescription_number'] ?? '—') ?></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- NOTES -->
        <?php if (!empty($sale['notes'])): ?>
            <div class="receipt-notes">
                <strong><i class="fas fa-comment"></i> Notes</strong>
                <?= nl2br(e($sale['notes'])) ?>
            </div>
        <?php endif; ?>

        <!-- QR CODE (placeholder) -->
        <div class="receipt-qr">
            <div class="receipt-qr-placeholder">
                <i class="fas fa-qrcode" style="font-size:2rem;"></i>
            </div>
            <div class="receipt-qr-label">Scan to verify</div>
        </div>

        <!-- FOOTER -->
        <div class="receipt-footer">
            <div class="receipt-footer-thanks">Thank You!</div>
            <div>Karibu tena</div>
            <div class="receipt-footer-phone"><?= e($pharmacy['phone'] ?? $branch['phone'] ?? '—') ?></div>
            <div class="receipt-footer-brand">Powered by BismartTech</div>
        </div>

    </div>

    <script>
        // Auto-print (optional)
        <?php if ($auto_print): ?>
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 500);
        });
        <?php endif; ?>
    </script>

</body>
</html>