<?php
// ================================================================
// FILE: admin/sale-view.php
// View Sale Details — PROFESSIONAL GREEN THEME + DARK MODE
// ✅ Sale header (invoice, date, cashier, customer)
// ✅ Sale items table
// ✅ Payment summary
// ✅ Prescription info
// ✅ Actions: print, collect payment, back
// ✅ Green theme (#05472A) + Dark mode
// ✅ Responsive
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin', 'cashier']);

$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Sale Details';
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

// ── Fetch prescription (kama ipo) ──────────────────────────
$prescription = null;
if (($sale['sale_type'] ?? '') === 'prescription') {
    $prescription = DB::one("SELECT * FROM prescriptions WHERE sale_id = ? AND pharmacy_id = ?", [$sale_id, $pharmacy_id]);
}

// ── Handle collect payment (POST) ──────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Security token invalid.';
    } else {
        $action = post('action', '');
        if ($action === 'collect_payment') {
            $payment = (float) str_replace(',', '', post('payment_amount', '0'));

            if ($payment <= 0) {
                $errors[] = 'Payment amount must be > 0.';
            } else {
                try {
                    $new_paid = (float)$sale['amount_paid'] + $payment;
                    $total = (float)$sale['total_amount'];
                    $new_debt = max(0, $total - $new_paid);
                    $new_change = max(0, $new_paid - $total);

                    DB::run("
                        UPDATE sales
                        SET amount_paid = ?, debt_amount = ?, change_due = ?, updated_at = NOW()
                        WHERE id = ? AND pharmacy_id = ?
                    ", [$new_paid, $new_debt, $new_change, $sale_id, $pharmacy_id]);

                    $_SESSION['flash_success'] = "Payment collected: TSh " . number_format($payment) . " for {$sale['invoice_number']}.";
                    redirect(APP_URL . '/admin/sale-view.php?id=' . $sale_id);
                } catch (Exception $e) {
                    error_log("Collect payment error: " . $e->getMessage());
                    $errors[] = 'Failed to collect payment: ' . $e->getMessage();
                }
            }
        }
    }
}

// ── Totals ─────────────────────────────────────────────────
$subtotal = (float)$sale['subtotal'];
$discount = (float)$sale['discount'];
$total = (float)$sale['total_amount'];
$paid = (float)$sale['amount_paid'];
$change = (float)$sale['change_due'];
$debt = (float)$sale['debt_amount'];
$medicines_total = (float)$sale['medicines_total'];
$cosmetics_total = (float)$sale['cosmetics_total'];

// ── Status ─────────────────────────────────────────────────
if ($paid <= 0) {
    $status_class = 'unpaid';
    $status_label = 'Unpaid';
    $status_icon = 'fa-times-circle';
} elseif ($paid < $total) {
    $status_class = 'partial';
    $status_label = 'Partial';
    $status_icon = 'fa-clock';
} else {
    $status_class = 'paid';
    $status_label = 'Paid';
    $status_icon = 'fa-circle-check';
}

// ── Category icons ─────────────────────────────────────────
$category_icons = [
    'Medicines'        => 'fa-pills',
    'Cosmetics'        => 'fa-spray-can-sparkles',
    'Supplements'      => 'fa-capsules',
    'Baby Care'        => 'fa-baby',
    'First Aid'        => 'fa-kit-medical',
    'Sanitizers'       => 'fa-pump-soap',
    'Medical Supplies' => 'fa-syringe',
    'Personal Care'    => 'fa-hand-holding-heart',
    'Other'            => 'fa-box',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($sale['invoice_number']) ?></title>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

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
            --red-100:    #FEE2E2;
            --red-200:    #FECACA;
            --red-500:    #EF4444;
            --red-600:    #DC2626;
            --amber-50:   #FFFBEB;
            --amber-100:  #FEF3C7;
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
            --row-green-border: #05472A;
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
            --red-100: rgba(239, 68, 68, 0.2);
            --red-200: rgba(239, 68, 68, 0.3);
            --amber-50: rgba(245, 158, 11, 0.15);
            --amber-100: rgba(245, 158, 11, 0.2);
            --row-green-border: #10B981;
        }

        * { margin:0; padding:0; box-sizing:border-box; }
        html, body { width:100%; overflow-x:hidden; }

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
        }

        .sa-main {
            margin-left:270px; padding-top:70px; min-height:100vh;
            width:calc(100% - 270px); max-width:calc(100% - 270px);
            transition:margin-left 0.3s cubic-bezier(0.16,1,0.3,1),
                        width 0.3s cubic-bezier(0.16,1,0.3,1);
            position:relative; z-index:1; overflow-x:hidden;
        }
        body.sidebar-collapsed .sa-main {
            margin-left:80px; width:calc(100% - 80px); max-width:calc(100% - 80px);
        }
        @media (max-width:991.98px) {
            .sa-main { margin-left:0; width:100%; max-width:100%; }
        }
        .sa-content { padding:1.75rem; max-width:1200px; margin:0 auto; width:100%; }

        .sa-page-header {
            display:flex; align-items:center; justify-content:space-between;
            gap:1rem; flex-wrap:wrap; margin-bottom:1.5rem;
        }
        .sa-page-header h1 {
            font-size:1.55rem; font-weight:800; color:var(--text-primary);
            letter-spacing:-0.03em; display:flex; align-items:center;
            gap:0.6rem; margin-bottom:0.3rem;
        }
        .sa-page-header h1 i { color:var(--primary); }
        body.dark-mode .sa-page-header h1 i { color:var(--primary-lt); }
        .sa-page-header p { color:var(--text-secondary); font-size:0.875rem; margin:0; }

        .sa-btn {
            display:inline-flex; align-items:center; gap:0.5rem;
            padding:0.7rem 1.15rem; border-radius:11px; font-size:0.88rem;
            font-weight:600; cursor:pointer; border:none; text-decoration:none;
            transition:all 0.2s ease; font-family:inherit;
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
            background:var(--bg-card); color:var(--text-primary);
            border:1px solid var(--border-color);
        }
        .sa-btn-ghost:hover {
            border-color:var(--green-300); background:var(--green-50);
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

        .sa-alert {
            padding:0.9rem 1.1rem; border-radius:14px; margin-bottom:1.25rem;
            font-size:0.9rem; font-weight:500; display:flex; align-items:center;
            gap:0.7rem; line-height:1.5;
        }
        .sa-alert.success { background:var(--green-50); color:var(--green-700); border-left:4px solid var(--green-500); }
        .sa-alert.error   { background:var(--red-50);   color:var(--red-600);   border-left:4px solid var(--red-500); }
        body.dark-mode .sa-alert.success { color:#6EE7B7; }
        body.dark-mode .sa-alert.error   { color:#FCA5A5; }
        .sa-alert ul { margin:0; padding-left:1.2rem; }
        .sa-alert i { flex-shrink:0; }

        /* HERO BANNER */
        .hero-banner {
            position:relative;
            background:linear-gradient(135deg, #05472A 0%, #043D24 50%, #032E1B 100%);
            border-radius:20px;
            padding:1.75rem 2rem;
            margin-bottom:1.5rem;
            color:#fff;
            overflow:hidden;
            box-shadow:0 12px 32px -8px rgba(5,71,42,0.5);
        }
        .hero-banner::before {
            content:'';
            position:absolute;
            inset:0;
            background:
                radial-gradient(circle at 15% 20%, rgba(16,185,129,0.3), transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(52,211,153,0.25), transparent 45%);
            pointer-events:none;
        }
        .hero-banner::after {
            content:'';
            position:absolute;
            top:-50%; right:-10%;
            width:400px; height:400px;
            border-radius:50%;
            background:radial-gradient(circle, rgba(16,185,129,0.15), transparent 70%);
            pointer-events:none;
        }
        .hero-content {
            position:relative;
            z-index:2;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1.5rem;
            flex-wrap:wrap;
        }
        .hero-left {
            display:flex;
            align-items:center;
            gap:1rem;
            min-width:0;
        }
        .hero-avatar {
            width:60px; height:60px;
            border-radius:16px;
            background:rgba(255,255,255,0.2);
            border:2px solid rgba(255,255,255,0.35);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:1.4rem;
            color:#fff;
            flex-shrink:0;
            backdrop-filter:blur(10px);
        }
        .hero-text h1 {
            font-size:1.4rem;
            font-weight:800;
            color:#fff;
            letter-spacing:-0.02em;
            margin:0 0 0.35rem;
            line-height:1.2;
            font-family:'Courier New', monospace;
        }
        .hero-text p {
            font-size:0.85rem;
            color:rgba(255,255,255,0.85);
            margin:0;
            display:flex;
            align-items:center;
            gap:0.5rem;
            flex-wrap:wrap;
        }
        .hero-badges {
            display:flex;
            gap:0.5rem;
            flex-wrap:wrap;
            margin-top:0.6rem;
        }
        .hero-badge {
            display:inline-flex;
            align-items:center;
            gap:0.35rem;
            padding:0.28rem 0.7rem;
            border-radius:20px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            font-size:0.7rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.04em;
            color:#fff;
        }
        .hero-badge.paid    { background:rgba(16,185,129,0.3); border-color:rgba(16,185,129,0.6); }
        .hero-badge.partial { background:rgba(245,158,11,0.3); border-color:rgba(245,158,11,0.6); }
        .hero-badge.unpaid  { background:rgba(239,68,68,0.3);  border-color:rgba(239,68,68,0.6); }

        .hero-right {
            display:flex;
            align-items:center;
            gap:0.6rem;
            flex-wrap:wrap;
        }
        .hero-btn {
            display:inline-flex;
            align-items:center;
            gap:0.5rem;
            padding:0.65rem 1.15rem;
            border-radius:10px;
            background:rgba(255,255,255,0.15);
            border:1px solid rgba(255,255,255,0.3);
            color:#fff;
            font-size:0.82rem;
            font-weight:700;
            text-decoration:none;
            transition:all 0.25s ease;
            backdrop-filter:blur(10px);
            cursor:pointer;
            font-family:inherit;
        }
        .hero-btn:hover {
            background:rgba(255,255,255,0.28);
            color:#fff;
            transform:translateY(-2px);
            box-shadow:0 6px 16px rgba(0,0,0,0.2);
        }

        /* STATS */
        .stats-grid {
            display:grid;
            grid-template-columns:repeat(4, 1fr);
            gap:1rem;
            margin-bottom:1.5rem;
        }
        @media (max-width:1199.98px) {
            .stats-grid { grid-template-columns:repeat(2, 1fr); }
        }
        @media (max-width:575.98px) {
            .stats-grid { grid-template-columns:1fr; }
        }

        .stat-card {
            position:relative;
            background:var(--bg-card);
            border-radius:14px;
            padding:1.1rem 1.15rem;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            display:flex;
            flex-direction:column;
            gap:0.4rem;
            transition:all 0.25s ease;
            overflow:hidden;
        }
        .stat-card::before {
            content:'';
            position:absolute;
            top:0; left:0;
            width:100%; height:3px;
            opacity:0;
            transition:opacity 0.25s ease;
        }
        .stat-card:hover {
            transform:translateY(-3px);
            box-shadow:0 8px 24px rgba(15,23,42,0.1);
        }
        .stat-card:hover::before { opacity:1; }
        .stat-card.green::before { background:linear-gradient(90deg, #10B981, #059669); }
        .stat-card.blue::before { background:linear-gradient(90deg, #05472A, #10B981); }
        .stat-card.amber::before { background:linear-gradient(90deg, #F59E0B, #D97706); }
        .stat-card.red::before { background:linear-gradient(90deg, #EF4444, #DC2626); }

        .stat-icon {
            width:38px; height:38px;
            border-radius:10px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.95rem;
            flex-shrink:0;
            background:var(--green-50);
            color:var(--primary);
        }
        .stat-icon.amber { background:var(--amber-50); color:var(--amber-600); }
        .stat-icon.red   { background:var(--red-50);   color:var(--red-600); }
        body.dark-mode .stat-icon { color:#6EE7B7; }
        body.dark-mode .stat-icon.amber { color:#FBBF24; }
        body.dark-mode .stat-icon.red   { color:#FCA5A5; }

        .stat-value {
            font-size:1.25rem;
            font-weight:800;
            color:var(--text-primary);
            line-height:1.1;
            letter-spacing:-0.02em;
            font-variant-numeric:tabular-nums;
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .stat-label {
            font-size:0.68rem;
            color:var(--text-secondary);
            font-weight:600;
            text-transform:uppercase;
            letter-spacing:0.03em;
        }
        .stat-sub {
            font-size:0.7rem;
            color:var(--text-muted);
            font-weight:500;
        }

        /* CARD */
        .sa-card {
            background:var(--bg-card);
            border-radius:16px;
            border:1px solid var(--border-color);
            box-shadow:var(--card-shadow);
            overflow:hidden;
            margin-bottom:1.5rem;
            transition: background 0.3s ease, border-color 0.3s ease;
        }
        .sa-card-header {
            padding:1rem 1.25rem;
            background:linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color:#fff;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:0.75rem;
            flex-wrap:wrap;
        }
        .sa-card-header.green { background:linear-gradient(135deg, #10B981 0%, #059669 100%); }
        .sa-card-title {
            display:flex;
            align-items:center;
            gap:0.6rem;
            font-size:0.92rem;
            font-weight:700;
            color:#fff;
        }
        .sa-card-title i {
            width:30px; height:30px;
            border-radius:8px;
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.8rem;
        }
        .sa-card-body { padding:1.25rem; }

        .sa-count-badge {
            background:rgba(255,255,255,0.2);
            border:1px solid rgba(255,255,255,0.3);
            padding:0.25rem 0.65rem;
            border-radius:20px;
            font-size:0.7rem;
            font-weight:700;
            color:#fff;
        }

        /* TABLE */
        .table-wrap {
            overflow-x:auto;
            border-radius:10px;
            border:1px solid var(--border-color);
            background:var(--bg-card);
        }
        .table-wrap::-webkit-scrollbar { height:8px; }
        .table-wrap::-webkit-scrollbar-track { background:var(--slate-100); }
        .table-wrap::-webkit-scrollbar-thumb { background:var(--green-500); border-radius:4px; }

        .data-table {
            width:100%;
            border-collapse:separate;
            border-spacing:0;
            font-size:0.85rem;
            min-width:600px;
        }
        .data-table thead { background:var(--slate-50); }
        body.dark-mode .data-table thead { background:#0F172A; }
        .data-table th {
            text-align:left;
            padding:0.75rem 1rem;
            font-size:0.68rem;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.05em;
            color:var(--text-secondary);
            border-bottom:2px solid var(--green-500);
            white-space:nowrap;
        }
        .data-table td {
            padding:0.85rem 1rem;
            border-bottom:1px solid var(--border-color);
            vertical-align:middle;
            color:var(--text-primary);
        }
        .data-table tbody tr:last-child td { border-bottom:none; }
        .data-table tbody tr:hover td { background:var(--green-50); }
        body.dark-mode .data-table tbody tr:hover td { background:rgba(16,185,129,0.08); }

        .item-cell {
            display:flex;
            align-items:center;
            gap:0.65rem;
            min-width:180px;
        }
        .item-icon {
            width:36px; height:36px;
            border-radius:9px;
            background:var(--green-50);
            color:var(--primary);
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:0.85rem;
            flex-shrink:0;
        }
        body.dark-mode .item-icon { color:#6EE7B7; }
        .item-info strong {
            display:block;
            font-size:0.85rem;
            font-weight:700;
            color:var(--text-primary);
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
        }
        .item-info small {
            font-size:0.7rem;
            color:var(--text-secondary);
        }

        .price-amount {
            font-size:0.88rem;
            font-weight:700;
            color:var(--text-primary);
            white-space:nowrap;
            font-variant-numeric:tabular-nums;
        }
        .price-amount.total { font-weight:800; color:var(--green-700); }
        body.dark-mode .price-amount.total { color:#6EE7B7; }

        /* SUMMARY */
        .summary-grid {
            display:grid;
            grid-template-columns:repeat(2, 1fr);
            gap:1rem;
        }
        @media (max-width:767.98px) {
            .summary-grid { grid-template-columns:1fr; }
        }
        .summary-row {
            display:flex;
            justify-content:space-between;
            align-items:center;
            padding:0.65rem 0.85rem;
            background:var(--slate-50);
            border-radius:9px;
            font-size:0.85rem;
        }
        body.dark-mode .summary-row { background:#0F172A; }
        .summary-row .label {
            font-weight:600;
            color:var(--text-secondary);
        }
        .summary-row .value {
            font-weight:800;
            color:var(--text-primary);
            font-variant-numeric:tabular-nums;
        }
        .summary-row.total {
            background:var(--green-50);
            border:2px solid var(--green-200);
        }
        body.dark-mode .summary-row.total {
            background:rgba(16,185,129,0.1);
            border-color:rgba(16,185,129,0.3);
        }
        .summary-row.total .value {
            font-size:1.15rem;
            color:var(--green-700);
        }
        body.dark-mode .summary-row.total .value { color:#6EE7B7; }
        .summary-row.paid .value { color:var(--green-700); }
        .summary-row.debt .value { color:var(--red-600); }
        body.dark-mode .summary-row.paid .value { color:#6EE7B7; }
        body.dark-mode .summary-row.debt .value { color:#FCA5A5; }

        /* PRESCRIPTION INFO */
        .prescription-card {
            background:var(--amber-50);
            border:2px dashed var(--amber-500);
            border-radius:12px;
            padding:1rem 1.15rem;
            margin-bottom:1rem;
        }
        body.dark-mode .prescription-card {
            background:rgba(245,158,11,0.1);
            border-color:rgba(245,158,11,0.3);
        }
        .prescription-grid {
            display:grid;
            grid-template-columns:repeat(3, 1fr);
            gap:0.75rem;
        }
        @media (max-width:575.98px) {
            .prescription-grid { grid-template-columns:1fr; }
        }
        .prescription-item {
            background:var(--bg-card);
            border-radius:9px;
            padding:0.65rem 0.8rem;
            border:1px solid var(--border-color);
        }
        .prescription-label {
            font-size:0.62rem;
            font-weight:700;
            text-transform:uppercase;
            color:var(--text-secondary);
            margin-bottom:0.15rem;
        }
        .prescription-value {
            font-size:0.85rem;
            font-weight:700;
            color:var(--text-primary);
        }

        /* COLLECT MODAL */
        .sa-modal-backdrop {
            position:fixed; inset:0; background:rgba(15,23,42,0.55);
            backdrop-filter:blur(4px); z-index:2000; display:none;
            align-items:center; justify-content:center; padding:1rem;
        }
        .sa-modal-backdrop.active { display:flex; }
        .sa-modal {
            background:var(--bg-card); border-radius:18px; width:100%; max-width:460px;
            box-shadow:0 25px 50px -12px rgba(0,0,0,0.4);
            animation:modalIn 0.3s cubic-bezier(0.16,1,0.3,1);
            overflow:hidden;
        }
        @keyframes modalIn {
            from { opacity:0; transform:scale(0.95) translateY(20px); }
            to   { opacity:1; transform:scale(1) translateY(0); }
        }
        .sa-modal-header {
            padding:1.15rem 1.35rem;
            background:linear-gradient(135deg,#10B981 0%,#059669 100%);
            color:#fff;
            display:flex; align-items:center; justify-content:space-between; gap:1rem;
        }
        .sa-modal-header h3 {
            font-size:1.05rem; font-weight:700; margin:0;
            display:flex; align-items:center; gap:0.5rem;
        }
        .sa-modal-close {
            background:rgba(255,255,255,0.2); border:1px solid rgba(255,255,255,0.3);
            width:30px; height:30px; border-radius:8px; color:#fff;
            cursor:pointer; display:flex; align-items:center; justify-content:center;
            transition:all 0.2s ease;
        }
        .sa-modal-close:hover { background:rgba(255,255,255,0.3); }
        .sa-modal-body { padding:1.35rem; }
        .sa-modal-footer {
            padding:0.9rem 1.35rem; border-top:1px solid var(--border-color);
            background:var(--slate-50); display:flex; justify-content:flex-end; gap:0.6rem;
        }
        body.dark-mode .sa-modal-footer { background:#0F172A; }

        @media (max-width:767.98px) {
            .sa-content { padding:1rem; }
            .sa-page-header { flex-direction:column; align-items:flex-start; }
            .sa-page-header h1 { font-size:1.3rem; }
            .hero-banner { padding:1.25rem 1.25rem; }
            .hero-text h1 { font-size:1.2rem; }
            .hero-avatar { width:48px; height:48px; font-size:1.2rem; }
            .hero-content { flex-direction:column; align-items:flex-start; }
            .hero-right { width:100%; }
            .hero-right .hero-btn { flex:1; justify-content:center; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <main class="sa-main">
        <div class="sa-content">

            <!-- PAGE HEADER -->
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-receipt"></i> Sale Details</h1>
                    <p>View sale information — items, payment, and prescription.</p>
                </div>
                <a href="<?= APP_URL ?>/admin/sales.php" class="sa-btn sa-btn-ghost">
                    <i class="fas fa-arrow-left"></i> Back to Sales
                </a>
            </div>

            <!-- Flash -->
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div class="sa-alert success">
                    <i class="fas fa-circle-check"></i>
                    <span><?= e($_SESSION['flash_success']) ?></span>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="sa-alert error">
                    <i class="fas fa-circle-exclamation"></i>
                    <div>
                        <ul>
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- HERO BANNER -->
            <div class="hero-banner">
                <div class="hero-content">
                    <div class="hero-left">
                        <div class="hero-avatar">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div class="hero-text">
                            <h1><?= e($sale['invoice_number']) ?></h1>
                            <p>
                                <i class="fas fa-calendar"></i>
                                <?= date('d M Y, H:i', strtotime($sale['created_at'])) ?>
                                <span style="opacity:0.5;">·</span>
                                <i class="fas fa-user"></i>
                                <?= e($sale['cashier_name'] ?? 'Cashier') ?>
                            </p>
                            <div class="hero-badges">
                                <span class="hero-badge <?= $status_class ?>">
                                    <i class="fas <?= $status_icon ?>"></i>
                                    <?= e($status_label) ?>
                                </span>
                                <span class="hero-badge">
                                    <i class="fas fa-credit-card"></i>
                                    <?= e(ucfirst(str_replace('_', ' ', $sale['payment_method'] ?? 'cash'))) ?>
                                </span>
                                <span class="hero-badge">
                                    <i class="fas fa-tag"></i>
                                    <?= e(ucfirst($sale['sale_type'] ?? 'retail')) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="hero-right">
                        <a href="<?= APP_URL ?>/admin/sale-print.php?id=<?= (int)$sale['id'] ?>" target="_blank" class="hero-btn">
                            <i class="fas fa-print"></i> Print Receipt
                        </a>
                        <?php if ($debt > 0): ?>
                            <button type="button" class="hero-btn" onclick="openCollectModal()">
                                <i class="fas fa-hand-holding-dollar"></i> Collect Payment
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-value">TSh <?= number_format($total) ?></div>
                    <div class="stat-label">Total Amount</div>
                    <div class="stat-sub"><?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="stat-value">TSh <?= number_format($paid) ?></div>
                    <div class="stat-label">Amount Paid</div>
                    <div class="stat-sub"><?= e(ucfirst(str_replace('_', ' ', $sale['payment_method'] ?? 'cash'))) ?></div>
                </div>
                <div class="stat-card amber">
                    <div class="stat-icon amber"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="stat-value">TSh <?= number_format($change) ?></div>
                    <div class="stat-label">Change Due</div>
                    <div class="stat-sub">Kama ameoverpay</div>
                </div>
                <div class="stat-card red">
                    <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
                    <div class="stat-value">TSh <?= number_format($debt) ?></div>
                    <div class="stat-label">Debt</div>
                    <div class="stat-sub"><?= $debt > 0 ? 'Kuna deni' : 'Hakuna deni' ?></div>
                </div>
            </div>

            <!-- CUSTOMER INFO -->
            <?php if (!empty($sale['customer_name']) || !empty($sale['customer_phone'])): ?>
                <div class="sa-card">
                    <div class="sa-card-header">
                        <div class="sa-card-title">
                            <i class="fas fa-user"></i>
                            Customer Information
                        </div>
                    </div>
                    <div class="sa-card-body">
                        <div style="display:grid;grid-template-columns:repeat(2, 1fr);gap:0.75rem;">
                            <div style="padding:0.75rem 0.9rem;background:var(--slate-50);border-radius:10px;">
                                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;color:var(--text-secondary);margin-bottom:0.15rem;">Customer Name</div>
                                <div style="font-size:0.88rem;font-weight:700;color:var(--text-primary);"><?= e($sale['customer_name'] ?: 'Walk-in Customer') ?></div>
                            </div>
                            <?php if (!empty($sale['customer_phone'])): ?>
                            <div style="padding:0.75rem 0.9rem;background:var(--slate-50);border-radius:10px;">
                                <div style="font-size:0.65rem;font-weight:700;text-transform:uppercase;color:var(--text-secondary);margin-bottom:0.15rem;">Phone</div>
                                <div style="font-size:0.88rem;font-weight:700;color:var(--text-primary);">
                                    <i class="fas fa-phone" style="font-size:0.75rem;color:var(--primary);"></i>
                                    <?= e($sale['customer_phone']) ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- PRESCRIPTION INFO -->
            <?php if (($sale['sale_type'] ?? '') === 'prescription'): ?>
                <div class="prescription-card">
                    <div style="font-size:0.82rem;font-weight:800;color:var(--amber-700);margin-bottom:0.65rem;display:flex;align-items:center;gap:0.4rem;">
                        <i class="fas fa-prescription"></i> Prescription Details
                    </div>
                    <div class="prescription-grid">
                        <div class="prescription-item">
                            <div class="prescription-label">Hospital</div>
                            <div class="prescription-value"><?= e($sale['hospital_name'] ?? $prescription['hospital_name'] ?? '—') ?></div>
                        </div>
                        <div class="prescription-item">
                            <div class="prescription-label">Doctor</div>
                            <div class="prescription-value"><?= e($sale['doctor_name'] ?? $prescription['doctor_name'] ?? '—') ?></div>
                        </div>
                        <div class="prescription-item">
                            <div class="prescription-label">Prescription #</div>
                            <div class="prescription-value"><?= e($sale['prescription_number'] ?? $prescription['prescription_number'] ?? '—') ?></div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- SALE ITEMS -->
            <div class="sa-card">
                <div class="sa-card-header">
                    <div class="sa-card-title">
                        <i class="fas fa-boxes-stacked"></i>
                        Sale Items
                    </div>
                    <span class="sa-count-badge"><?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?></span>
                </div>
                <div class="sa-card-body">
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Unit Price</th>
                                    <th>Quantity</th>
                                    <th style="text-align:right;">Line Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $i => $item):
                                    $icon = $category_icons[$item['category'] ?? 'Other'] ?? 'fa-box';
                                ?>
                                    <tr>
                                        <td style="color:var(--text-muted);font-weight:700;font-size:0.8rem;text-align:center;"><?= $i + 1 ?></td>
                                        <td>
                                            <div class="item-cell">
                                                <div class="item-icon">
                                                    <i class="fas <?= $icon ?>"></i>
                                                </div>
                                                <div class="item-info">
                                                    <strong><?= e($item['product_name']) ?></strong>
                                                    <?php if (!empty($item['instructions'])): ?>
                                                        <small><i class="fas fa-info-circle"></i> <?= e($item['instructions']) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span style="font-size:0.78rem;font-weight:600;color:var(--text-secondary);">
                                                <?= e($item['category'] ?: '—') ?>
                                            </span>
                                        </td>
                                        <td><div class="price-amount">TSh <?= number_format((float)$item['unit_price']) ?></div></td>
                                        <td>
                                            <span style="font-size:0.85rem;font-weight:800;color:var(--text-primary);">
                                                <?= (int)$item['quantity'] ?>
                                            </span>
                                        </td>
                                        <td style="text-align:right;">
                                            <div class="price-amount total">TSh <?= number_format((float)$item['line_total']) ?></div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- PAYMENT SUMMARY -->
            <div class="sa-card">
                <div class="sa-card-header green">
                    <div class="sa-card-title">
                        <i class="fas fa-money-bill-wave"></i>
                        Payment Summary
                    </div>
                </div>
                <div class="sa-card-body">
                    <div class="summary-grid">
                        <div class="summary-row">
                            <span class="label">Subtotal</span>
                            <span class="value">TSh <?= number_format($subtotal) ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Discount</span>
                            <span class="value">-TSh <?= number_format($discount) ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Medicines Total</span>
                            <span class="value">TSh <?= number_format($medicines_total) ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Cosmetics Total</span>
                            <span class="value">TSh <?= number_format($cosmetics_total) ?></span>
                        </div>
                        <div class="summary-row total" style="grid-column:1 / -1;">
                            <span class="label">Total Amount</span>
                            <span class="value">TSh <?= number_format($total) ?></span>
                        </div>
                        <div class="summary-row paid">
                            <span class="label">Amount Paid</span>
                            <span class="value">TSh <?= number_format($paid) ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Change Due</span>
                            <span class="value">TSh <?= number_format($change) ?></span>
                        </div>
                        <div class="summary-row <?= $debt > 0 ? 'debt' : '' ?>">
                            <span class="label">Debt</span>
                            <span class="value">TSh <?= number_format($debt) ?></span>
                        </div>
                        <div class="summary-row">
                            <span class="label">Payment Method</span>
                            <span class="value" style="font-size:0.82rem;"><?= e(ucfirst(str_replace('_', ' ', $sale['payment_method'] ?? 'cash'))) ?></span>
                        </div>
                    </div>

                    <?php if (!empty($sale['notes'])): ?>
                        <div style="margin-top:1rem;padding:0.85rem 1rem;background:var(--slate-50);border-left:4px solid var(--green-500);border-radius:10px;font-size:0.82rem;color:var(--text-secondary);">
                            <strong style="color:var(--text-primary);display:block;margin-bottom:0.25rem;">
                                <i class="fas fa-comment"></i> Notes
                            </strong>
                            <?= nl2br(e($sale['notes'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php require __DIR__ . '/../includes/admin-footer.php'; ?>

        </div>
    </main>

    <!-- COLLECT PAYMENT MODAL -->
    <div class="sa-modal-backdrop" id="collectModal">
        <div class="sa-modal">
            <div class="sa-modal-header">
                <h3><i class="fas fa-hand-holding-dollar"></i> Collect Payment</h3>
                <button type="button" class="sa-modal-close" onclick="closeCollectModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="post" id="collectForm">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="collect_payment">

                <div class="sa-modal-body">
                    <div style="text-align:center;margin-bottom:1rem;">
                        <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;color:var(--text-secondary);margin-bottom:0.25rem;">Outstanding Debt</div>
                        <div style="font-size:1.5rem;font-weight:900;color:var(--red-600);font-variant-numeric:tabular-nums;">
                            TSh <?= number_format($debt) ?>
                        </div>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:0.35rem;">
                        <label style="font-size:0.78rem;font-weight:700;color:var(--text-primary);display:flex;align-items:center;gap:0.35rem;">
                            <i class="fas fa-money-bill" style="color:var(--primary);font-size:0.7rem;"></i>
                            Payment Amount (TSh) <span style="color:var(--red-500);">*</span>
                        </label>
                        <input type="text" name="payment_amount" id="collectAmount" class="form-input"
                               style="width:100%;height:44px;padding:0 14px;border-radius:11px;border:1.5px solid var(--border-color);background:var(--slate-50);color:var(--text-primary);font-size:0.9rem;font-family:'JetBrains Mono',monospace;font-weight:700;text-align:right;outline:none;"
                               inputmode="numeric" required autocomplete="off">
                        <span style="font-size:0.72rem;color:var(--text-secondary);margin-top:2px;">
                            <i class="fas fa-info-circle"></i> Weka kiasi unacholipa (si lazima kulipa yote).
                        </span>
                    </div>
                </div>

                <div class="sa-modal-footer">
                    <button type="button" class="sa-btn sa-btn-ghost" onclick="closeCollectModal()">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="submit" class="sa-btn sa-btn-success">
                        <i class="fas fa-check-circle"></i> Collect Payment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function openCollectModal() {
            document.getElementById('collectModal').classList.add('active');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('collectAmount').focus(), 100);
        }
        function closeCollectModal() {
            document.getElementById('collectModal').classList.remove('active');
            document.body.style.overflow = '';
        }
        document.getElementById('collectModal').addEventListener('click', function(e) {
            if (e.target === this) closeCollectModal();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeCollectModal();
        });

        // Money format
        const collectAmount = document.getElementById('collectAmount');
        if (collectAmount) {
            collectAmount.addEventListener('input', function() {
                let value = this.value.replace(/[^\d.]/g, '');
                const parts = value.split('.');
                if (parts.length > 2) value = parts[0] + '.' + parts.slice(1).join('');
                const intPart = parts[0] || '0';
                const decPart = parts.length > 1 ? '.' + parts[1] : '';
                this.value = Number(intPart).toLocaleString('en-US') + decPart;
            });
            collectAmount.addEventListener('blur', function() {
                this.value = this.value.replace(/,/g, '');
            });
            collectAmount.addEventListener('focus', function() {
                this.value = this.value.replace(/,/g, '');
            });
        }
    </script>

</body>
</html>