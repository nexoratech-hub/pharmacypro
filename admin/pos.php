<?php
// ================================================================
// FILE: admin/pos.php
// GREEN THEME (#05472A) + Dark Mode
// ✅ POS — Jina/Namba kwanza, kisha Products, Cart chini
// ✅ Summary cards zote — GREEN theme (gradient tofauti)
// ✅ Search highlight — maneno yanayo-match yana-highlight
// ✅ CSRF fix (X-CSRF-Token header + _csrf field)
// ✅ JSON error handling
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);
$full_name    = $current_user['full_name'] ?? 'Admin';
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$page_title   = 'Point of Sale';
$role_label   = ($current_user['role_code'] === 'pharmacy_owner') ? 'Pharmacy Owner' : 'Pharmacy Admin';
$current_page = basename($_SERVER['PHP_SELF']);
$pharmacy_name = $current_user['pharmacy_name'] ?? 'My Pharmacy';

// ── Handle POST — Complete Sale ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'complete_sale') {
    header('Content-Type: application/json');
    ini_set('display_errors', 0);
    error_reporting(E_ALL);

    try {
        if (!csrf_verify()) {
            throw new Exception('Security token invalid. Token missing or expired.');
        }

        $items_json     = post('items', '[]');
        $customer_name  = trim((string)post('customer_name', ''));
        $customer_phone = trim((string)post('customer_phone', ''));
        $payment_method = post('payment_method', 'cash');
        $amount_paid    = (float) post('amount_paid', 0);
        $discount       = (float) post('discount', 0);
        $premium_fee    = (float) post('premium_fee', 0);
        $notes          = trim((string)post('notes', ''));
        $sale_type      = post('sale_type', 'retail');
        $hospital_name  = trim((string)post('hospital_name', ''));
        $doctor_name    = trim((string)post('doctor_name', ''));
        $prescription_number = trim((string)post('prescription_number', ''));

        if ($customer_name === '') {
            $customer_name = 'OTC Customer';
        }

        $items = json_decode($items_json, true);
        if (!is_array($items) || empty($items)) {
            throw new Exception('Cart is empty.');
        }

        if (!in_array($payment_method, ['cash','mobile_money','card','bank'])) {
            throw new Exception('Invalid payment method.');
        }

        DB::beginTransaction();

        $subtotal = 0;
        $medicines_total = 0;
        $cosmetics_total = 0;
        $validated_items = [];

        foreach ($items as $it) {
            $pid = (int)($it['id'] ?? 0);
            $qty = (int)($it['qty'] ?? 0);
            $instructions = trim((string)($it['instructions'] ?? ''));

            if ($pid <= 0 || $qty <= 0) throw new Exception('Invalid item in cart.');

            $prod = DB::one(
                "SELECT id, name, category, selling_price, quantity
                 FROM products
                 WHERE id = ? AND pharmacy_id = ?",
                [$pid, $pharmacy_id]
            );
            if (!$prod) throw new Exception("Product #{$pid} not found.");
            if ((int)$prod['quantity'] < $qty) {
                throw new Exception("Insufficient stock for '{$prod['name']}' (available: {$prod['quantity']}).");
            }

            $line_total = ((float)$prod['selling_price']) * $qty;
            $subtotal += $line_total;

            $cat = $prod['category'] ?? 'Other';
            if ($cat === 'Medicines') {
                $medicines_total += $line_total;
            } else {
                $cosmetics_total += $line_total;
            }

            $validated_items[] = [
                'product_id'   => (int)$prod['id'],
                'product_name' => $prod['name'],
                'category'     => $cat,
                'unit_price'   => (float)$prod['selling_price'],
                'quantity'     => $qty,
                'line_total'   => $line_total,
                'instructions' => $instructions ?: null,
            ];
        }

        $total = max(0, $subtotal + $premium_fee - $discount);
        $debt_amount = max(0, $total - $amount_paid);
        $change_due = $amount_paid > $total ? $amount_paid - $total : 0;

        $count = (int)(DB::one(
            "SELECT COUNT(*) AS c FROM sales WHERE pharmacy_id = ?",
            [$pharmacy_id]
        )['c'] ?? 0);
        $invoice = 'INV-' . date('Ymd') . '-' . str_pad((string)($count + 1), 4, '0', STR_PAD_LEFT);

        DB::run("
            INSERT INTO sales
            (pharmacy_id, invoice_number, user_id, customer_name, customer_phone,
             subtotal, discount, premium_fee, total_amount, amount_paid, change_due,
             debt_amount, medicines_total, cosmetics_total,
             payment_method, notes, sale_type, hospital_name, doctor_name, prescription_number,
             status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW(), NOW())
        ", [
            $pharmacy_id, $invoice, (int)$current_user['id'],
            $customer_name ?: null, $customer_phone ?: null,
            $subtotal, $discount, $premium_fee, $total, $amount_paid, $change_due,
            $debt_amount, $medicines_total, $cosmetics_total,
            $payment_method, $notes ?: null,
            $sale_type, $hospital_name ?: null, $doctor_name ?: null, $prescription_number ?: null,
        ]);

        $sale_id = 0;
        try {
            $sale_id = (int)DB::lastInsertId();
        } catch (Throwable $e) {
            $row = DB::one("SELECT LAST_INSERT_ID() AS id");
            $sale_id = (int)($row['id'] ?? 0);
        }
        if ($sale_id <= 0) throw new Exception('Failed to get sale ID.');

        foreach ($validated_items as $vi) {
            DB::run("
                INSERT INTO sale_items
                (sale_id, product_id, product_name, category, unit_price, quantity, line_total, instructions)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ", [
                $sale_id, $vi['product_id'], $vi['product_name'], $vi['category'],
                $vi['unit_price'], $vi['quantity'], $vi['line_total'], $vi['instructions'],
            ]);

            DB::run(
                "UPDATE products SET quantity = quantity - ?, updated_at = NOW()
                 WHERE id = ? AND pharmacy_id = ?",
                [$vi['quantity'], $vi['product_id'], $pharmacy_id]
            );
        }

        DB::commit();

        echo json_encode([
            'ok' => true,
            'sale_id' => $sale_id,
            'invoice' => $invoice,
            'total' => $total,
            'debt' => $debt_amount,
            'change_due' => $change_due,
            'medicines_total' => $medicines_total,
            'cosmetics_total' => $cosmetics_total,
            'customer_name' => $customer_name,
            'redirect' => APP_URL . '/admin/sale-view.php?id=' . $sale_id,
            'pdf_url' => APP_URL . '/admin/invoice-pdf.php?id=' . $sale_id,
        ]);
        exit;

    } catch (Throwable $e) {
        try { DB::rollBack(); } catch (Throwable $ignored) {}

        http_response_code(500);
        echo json_encode([
            'ok' => false,
            'error' => $e->getMessage(),
            'debug' => [
                'file' => basename($e->getFile()),
                'line' => $e->getLine(),
                'type' => get_class($e),
            ],
        ]);
        exit;
    }
}

// ── AJAX search ───────────────────────────────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] === 'search') {
    header('Content-Type: application/json');
    $q = trim($_GET['q'] ?? '');
    $cat = trim($_GET['category'] ?? '');
    $where = ['pharmacy_id = ?', 'quantity > 0'];
    $params = [$pharmacy_id];
    if ($q !== '') {
        $where[] = "(name LIKE ? OR category LIKE ? OR batch_number LIKE ? OR supplier LIKE ?)";
        $like = '%' . $q . '%';
        $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
    }
    if ($cat !== '') {
        $where[] = "category = ?";
        $params[] = $cat;
    }
    $rows = DB::all("
        SELECT id, name, category, unit, selling_price, quantity, batch_number
        FROM products
        WHERE " . implode(' AND ', $where) . "
        ORDER BY name ASC
        LIMIT 40
    ", $params);
    echo json_encode(['ok' => true, 'products' => $rows]);
    exit;
}

// ── AJAX stats ────────────────────────────────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] === 'stats') {
    header('Content-Type: application/json');
    $today_sales_count = (int)(DB::one(
        "SELECT COUNT(*) AS c FROM sales WHERE pharmacy_id = ? AND DATE(created_at) = CURRENT_DATE()",
        [$pharmacy_id]
    )['c'] ?? 0);
    $today_sales_total = (float)(DB::one(
        "SELECT COALESCE(SUM(total_amount), 0) AS total FROM sales WHERE pharmacy_id = ? AND DATE(created_at) = CURRENT_DATE()",
        [$pharmacy_id]
    )['total'] ?? 0);
    $today_medicines = (float)(DB::one(
        "SELECT COALESCE(SUM(medicines_total), 0) AS total FROM sales WHERE pharmacy_id = ? AND DATE(created_at) = CURRENT_DATE()",
        [$pharmacy_id]
    )['total'] ?? 0);
    $today_cosmetics = (float)(DB::one(
        "SELECT COALESCE(SUM(cosmetics_total), 0) AS total FROM sales WHERE pharmacy_id = ? AND DATE(created_at) = CURRENT_DATE()",
        [$pharmacy_id]
    )['total'] ?? 0);
    $today_debts = (float)(DB::one(
        "SELECT COALESCE(SUM(debt_amount), 0) AS total FROM sales WHERE pharmacy_id = ? AND debt_amount > 0",
        [$pharmacy_id]
    )['total'] ?? 0);

    echo json_encode([
        'ok' => true,
        'count' => $today_sales_count,
        'total' => $today_sales_total,
        'medicines' => $today_medicines,
        'cosmetics' => $today_cosmetics,
        'debts' => $today_debts,
    ]);
    exit;
}

// ── Categories ────────────────────────────────────────────
$categories = DB::all("
    SELECT DISTINCT category FROM products
    WHERE pharmacy_id = ? AND category IS NOT NULL AND category != ''
    ORDER BY category ASC
", [$pharmacy_id]);

$products = DB::all("
    SELECT id, name, category, unit, selling_price, quantity, batch_number
    FROM products
    WHERE pharmacy_id = ? AND quantity > 0
    ORDER BY name ASC
    LIMIT 100
", [$pharmacy_id]);

$today_sales_count = (int)(DB::one(
    "SELECT COUNT(*) AS c FROM sales WHERE pharmacy_id = ? AND DATE(created_at) = CURRENT_DATE()",
    [$pharmacy_id]
)['c'] ?? 0);
$today_sales_total = (float)(DB::one(
    "SELECT COALESCE(SUM(total_amount), 0) AS total FROM sales WHERE pharmacy_id = ? AND DATE(created_at) = CURRENT_DATE()",
    [$pharmacy_id]
)['total'] ?? 0);
$today_medicines = (float)(DB::one(
    "SELECT COALESCE(SUM(medicines_total), 0) AS total FROM sales WHERE pharmacy_id = ? AND DATE(created_at) = CURRENT_DATE()",
    [$pharmacy_id]
)['total'] ?? 0);
$today_cosmetics = (float)(DB::one(
    "SELECT COALESCE(SUM(cosmetics_total), 0) AS total FROM sales WHERE pharmacy_id = ? AND DATE(created_at) = CURRENT_DATE()",
    [$pharmacy_id]
)['total'] ?? 0);
$today_debts = (float)(DB::one(
    "SELECT COALESCE(SUM(debt_amount), 0) AS total FROM sales WHERE pharmacy_id = ? AND debt_amount > 0",
    [$pharmacy_id]
)['total'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> — <?= e($pharmacy_name) ?></title>

    <?= csrf_meta() ?>

    <link rel="icon" type="image/png" href="<?= APP_URL ?>/assets/img/logo.png">
    <link rel="apple-touch-icon" href="<?= APP_URL ?>/assets/img/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           GREEN THEME #05472A + DARK MODE
           ============================================================ */
        :root {
            --primary:    #05472A;
            --primary-dk: #043D24;
            --primary-lt: #10B981;

            --green-50:   #ECFDF5;
            --green-100:  #D1FAE5;
            --green-200:  #A7F3D0;
            --green-300:  #6EE7B7;
            --green-500:  #10B981;
            --green-600:  #059669;
            --green-700:  #047857;
            --green-800:  #065F46;
            --green-900:  #064E3B;

            --red-50:     #FEF2F2;
            --red-200:    #FECACA;
            --red-500:    #EF4444;
            --red-600:    #DC2626;
            --red-700:    #B91C1C;

            --amber-50:   #FFFBEB;
            --amber-500:  #F59E0B;
            --amber-600:  #D97706;
            --amber-700:  #B45309;

            --purple-50:  #F5F3FF;
            --purple-500: #8B5CF6;
            --purple-600: #7C3AED;
            --purple-700: #6D28D9;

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
            --input-bg: #F8FAFC;
            --input-bg-focus: #ffffff;

            --sidebar-w: 280px;
            --sidebar-w-collapsed: 76px;
            --header-h:  70px;
        }

        body.dark-mode {
            --bg-body: #0F172A;
            --bg-card: #1E293B;
            --text-primary: #F1F5F9;
            --text-secondary: #94A3B8;
            --text-muted: #64748B;
            --border-color: #334155;
            --input-bg: #0F172A;
            --input-bg-focus: #1E293B;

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
            --purple-50: rgba(139, 92, 246, 0.15);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-body);
            background-image:
                radial-gradient(at 0% 0%, rgba(5, 71, 42, 0.06) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(16, 185, 129, 0.05) 0px, transparent 50%);
            background-attachment: fixed;
            color: var(--text-primary);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            transition: background 0.3s ease, color 0.3s ease;
        }

        a { text-decoration: none; }
        button { font-family: inherit; }

        /* ---- MAIN ---- */
        .sa-main {
            margin-left: var(--sidebar-w);
            padding-top: var(--header-h);
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        body.sidebar-collapsed .sa-main { margin-left: var(--sidebar-w-collapsed); }
        @media (max-width: 991.98px) {
            .sa-main { margin-left: 0; }
        }

        .pos-content {
            padding: 1.5rem;
            max-width: 1600px;
            margin: 0 auto;
            width: 100%;
        }

        /* ============================================================
           SUMMARY CARDS — ALL GREEN THEME (gradient tofauti)
           ============================================================ */
        .pos-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .pos-stat-card {
            position: relative;
            border-radius: 18px;
            padding: 1.5rem 1.25rem 1.25rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 0.75rem;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 16px -4px rgba(15, 23, 42, 0.12),
                        0 1px 3px rgba(15, 23, 42, 0.05);
            min-width: 0;
            text-decoration: none;
            color: #fff;
            cursor: pointer;
        }

        /* GREEN THEMES — gradient tofauti kwa kila card */
        .pos-stat-card.green   { background: linear-gradient(135deg, #05472A 0%, #043D24 100%); }
        .pos-stat-card.emerald { background: linear-gradient(135deg, #10B981 0%, #059669 100%); }
        .pos-stat-card.teal    { background: linear-gradient(135deg, #0F766E 0%, #0E7490 100%); }
        .pos-stat-card.lime    { background: linear-gradient(135deg, #65A30D 0%, #4D7C0F 100%); }

        .pos-stat-card::before {
            content: '';
            position: absolute;
            top: -50%; right: -30%;
            width: 200px; height: 200px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.12);
            pointer-events: none;
        }
        .pos-stat-card::after {
            content: '';
            position: absolute;
            bottom: -40%; left: -20%;
            width: 140px; height: 140px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            pointer-events: none;
        }
        .pos-stat-card:hover {
            transform: translateY(-6px) scale(1.02);
            box-shadow: 0 16px 40px -8px rgba(15, 23, 42, 0.25),
                        0 4px 12px rgba(15, 23, 42, 0.1);
        }
        .pos-stat-card:active { transform: translateY(-3px) scale(0.99); }

        /* Icon kwenye row yake (juu) */
        .pos-stat-icon {
            position: relative;
            z-index: 1;
            width: 60px;
            height: 60px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(10px);
            border: 1.5px solid rgba(255, 255, 255, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
            color: #fff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transition: transform 0.3s ease;
        }
        .pos-stat-card:hover .pos-stat-icon {
            transform: scale(1.08) rotate(-5deg);
        }

        /* Label (details) */
        .pos-stat-content {
            position: relative;
            z-index: 1;
            width: 100%;
        }
        .pos-stat-label {
            font-size: 0.78rem;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.95);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            line-height: 1.3;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
        }
        .pos-stat-sublabel {
            font-size: 0.68rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.75);
            margin-top: 2px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        /* Amount (last row) */
        .pos-stat-value {
            position: relative;
            z-index: 1;
            font-size: 1.35rem;
            font-weight: 900;
            color: #fff;
            line-height: 1.1;
            margin-top: 0.25rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
        }

        /* View link */
        .pos-stat-link {
            position: relative;
            z-index: 1;
            font-size: 0.72rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .pos-stat-card:hover .pos-stat-link { opacity: 1; }
        .pos-stat-link i { font-size: 0.65rem; transition: transform 0.2s ease; }
        .pos-stat-card:hover .pos-stat-link i { transform: translateX(3px); }

        /* ============================================================
           CUSTOMER SECTION
           ============================================================ */
        .pos-customer-first {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            padding: 1.15rem 1.35rem;
            margin-bottom: 1.25rem;
            box-shadow: 0 4px 16px -6px rgba(15, 23, 42, 0.08);
            position: relative;
            overflow: hidden;
        }
        .pos-customer-first::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, #05472A 0%, #10B981 100%);
        }
        .pos-customer-first-header {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 1rem;
        }
        .pos-customer-first-icon {
            width: 42px; height: 42px;
            border-radius: 12px;
            background: var(--green-50);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        body.dark-mode .pos-customer-first-icon { color: var(--primary-lt); }
        .pos-customer-first-title h4 {
            font-size: 1rem;
            font-weight: 800;
            color: var(--text-primary);
            margin: 0;
        }
        .pos-customer-first-title p {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin: 2px 0 0;
        }
        .pos-customer-first-badge {
            margin-left: auto;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.3rem 0.7rem;
            border-radius: 20px;
            background: var(--amber-50);
            color: var(--amber-700);
            display: flex;
            align-items: center;
            gap: 0.3rem;
            border: 1px solid #FDE68A;
            white-space: nowrap;
        }
        body.dark-mode .pos-customer-first-badge { color: #FBBF24; }
        .pos-customer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
        }
        .pos-customer-field { display: flex; flex-direction: column; gap: 0.35rem; }
        .pos-customer-field label {
            font-size: 0.78rem; font-weight: 600; color: var(--text-primary);
            display: flex; align-items: center; gap: 0.35rem;
        }
        .pos-customer-field label i { color: var(--primary); font-size: 0.75rem; }
        body.dark-mode .pos-customer-field label i { color: var(--primary-lt); }
        .pos-customer-field label .optional {
            font-size: 0.65rem; color: var(--text-secondary);
            background: var(--slate-100);
            padding: 0.1rem 0.45rem; border-radius: 5px;
            margin-left: auto;
        }
        .pos-customer-field input {
            height: 46px;
            padding: 0 14px;
            border-radius: 11px;
            border: 2px solid var(--border-color);
            background: var(--input-bg);
            font-size: 0.9rem;
            font-family: inherit;
            color: var(--text-primary);
            outline: none;
            transition: all 0.2s ease;
            font-weight: 500;
        }
        .pos-customer-field input:focus {
            border-color: var(--primary);
            background: var(--input-bg-focus);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .pos-customer-field input:focus {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
        }
        .pos-customer-field input::placeholder { color: var(--text-muted); }

        .otc-indicator {
            margin-top: 0.75rem;
            padding: 0.65rem 0.85rem;
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-radius: 10px;
            font-size: 0.8rem;
            color: var(--green-700);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
        }
        body.dark-mode .otc-indicator { color: #6EE7B7; }
        .otc-indicator i { font-size: 0.9rem; }

        /* ---- SALE TYPE TABS ---- */
        .sale-type-tabs { display: flex; gap: 0.5rem; margin-bottom: 1.25rem; }
        .sale-type-tab {
            flex: 1;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            border: 2px solid var(--border-color);
            background: var(--bg-card);
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            gap: 0.6rem;
            font-size: 0.9rem; font-weight: 700;
            color: var(--text-secondary);
            transition: all 0.2s ease;
            font-family: inherit;
        }
        .sale-type-tab i { font-size: 1.05rem; }
        .sale-type-tab:hover { border-color: var(--primary); }
        .sale-type-tab.active {
            border-color: var(--primary);
            background: var(--green-50);
            color: var(--green-700);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .sale-type-tab.active { color: #6EE7B7; }
        .sale-type-tab.active i { color: var(--primary); }
        body.dark-mode .sale-type-tab.active i { color: var(--primary-lt); }

        /* ---- PRESCRIPTION FIELDS ---- */
        .prescription-fields {
            background: var(--green-50);
            border-radius: 14px;
            border: 1px solid var(--green-200);
            padding: 1rem 1.25rem;
            margin-bottom: 1.25rem;
            display: none;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
        }
        .prescription-fields.show { display: grid; }
        .prescription-field { display: flex; flex-direction: column; gap: 0.3rem; }
        .prescription-field label {
            font-size: 0.75rem; font-weight: 600; color: var(--green-700);
            display: flex; align-items: center; gap: 0.35rem;
        }
        body.dark-mode .prescription-field label { color: #6EE7B7; }
        .prescription-field label i { font-size: 0.7rem; }
        .prescription-field label .optional {
            font-size: 0.65rem; color: var(--text-secondary);
            background: var(--slate-100);
            padding: 0.1rem 0.4rem; border-radius: 4px;
            margin-left: auto;
        }
        .prescription-field input {
            width: 100%;
            height: 38px;
            padding: 0 10px;
            border-radius: 9px;
            border: 1px solid var(--green-200);
            background: var(--bg-card);
            font-size: 0.83rem;
            font-family: inherit;
            color: var(--text-primary);
            outline: none;
        }
        .prescription-field input:focus {
            border-color: var(--green-600);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.12);
        }

        /* ============================================================
           PRODUCT BAR — GREEN background
           ============================================================ */
        .pos-product-bar {
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            border-radius: 14px;
            padding: 1rem 1.15rem;
            margin-bottom: 1rem;
            box-shadow: 0 6px 20px -4px rgba(5, 71, 42, 0.35);
            position: relative;
            overflow: hidden;
        }
        .pos-product-bar::before {
            content: '';
            position: absolute;
            top: -50%; right: -10%;
            width: 250px; height: 250px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            pointer-events: none;
        }
        .pos-product-bar-row {
            display: flex;
            gap: 0.6rem;
            align-items: center;
            flex-wrap: wrap;
            position: relative;
            z-index: 1;
        }
        .pos-search-wrap {
            position: relative;
            flex: 1;
            min-width: 220px;
        }
        .pos-search-icon {
            position: absolute;
            left: 14px; top: 50%; transform: translateY(-50%);
            color: #64748B;
            font-size: 0.95rem;
            pointer-events: none;
        }
        .pos-search-input {
            width: 100%;
            height: 46px;
            padding: 0 44px 0 42px;
            border-radius: 11px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.95);
            font-size: 0.9rem;
            font-family: inherit;
            color: #1E293B;
            outline: none;
            transition: all 0.2s ease;
            font-weight: 500;
        }
        .pos-search-input::placeholder { color: #64748B; }
        .pos-search-input:focus {
            border-color: #fff;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.25);
        }
        .pos-clear-search {
            position: absolute;
            right: 12px; top: 50%; transform: translateY(-50%);
            width: 28px; height: 28px;
            border-radius: 7px;
            background: #F1F5F9;
            border: none;
            color: #64748B;
            cursor: pointer;
            display: none;
            align-items: center; justify-content: center;
            font-size: 0.75rem;
        }
        .pos-clear-search.show { display: flex; }
        .pos-clear-search:hover { background: #FEF2F2; color: #DC2626; }

        .pos-category-select {
            height: 46px;
            min-width: 170px;
            padding: 0 12px;
            border-radius: 11px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.95);
            font-size: 0.88rem;
            font-weight: 600;
            font-family: inherit;
            color: #1E293B;
            outline: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .pos-category-select:focus {
            border-color: #fff;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(255, 255, 255, 0.25);
        }

        .pos-product-bar-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            margin-top: 0.6rem;
            position: relative;
            z-index: 1;
        }
        .pos-product-bar-info h3 {
            font-size: 0.95rem;
            font-weight: 700;
            color: #fff;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .pos-products-count {
            font-size: 0.72rem;
            background: rgba(255, 255, 255, 0.25);
            color: #fff;
            padding: 0.25rem 0.65rem;
            border-radius: 20px;
            font-weight: 600;
        }

        /* ---- PRODUCTS GRID ---- */
        .pos-products-area {
            background: var(--bg-card);
            border-radius: 14px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            margin-bottom: 1rem;
            overflow: hidden;
        }
        .pos-products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
            gap: 0.6rem;
            padding: 0.85rem;
            max-height: 380px;
            overflow-y: auto;
        }
        .pos-products-grid::-webkit-scrollbar { width: 6px; }
        .pos-products-grid::-webkit-scrollbar-thumb { background: var(--slate-300); border-radius: 3px; }

        .pos-product-card {
            background: var(--bg-card);
            border: 2px solid var(--border-color);
            border-radius: 11px;
            padding: 0.7rem;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: left;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            font-family: inherit;
        }
        .pos-product-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px -4px rgba(5, 71, 42, 0.2);
        }
        body.dark-mode .pos-product-card:hover {
            border-color: var(--primary-lt);
        }
        .pos-product-card:active { transform: scale(0.98); }
        .pos-product-name {
            font-size: 0.83rem; font-weight: 700; color: var(--text-primary);
            line-height: 1.25;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            min-height: 2.1em;
        }

        /* ✅ SEARCH HIGHLIGHT — yellow mark */
        .pos-product-name mark,
        .pos-product-cat mark,
        mark.pos-highlight {
            background: #FEF08A;
            color: #854D0E;
            padding: 0 2px;
            border-radius: 3px;
            font-weight: 800;
        }
        body.dark-mode .pos-product-name mark,
        body.dark-mode .pos-product-cat mark,
        body.dark-mode mark.pos-highlight {
            background: rgba(254, 240, 138, 0.35);
            color: #FEF08A;
        }

        .pos-product-cat {
            font-size: 0.65rem; color: var(--text-secondary);
            text-transform: uppercase; letter-spacing: 0.04em;
            font-weight: 600;
        }
        .pos-product-meta {
            display: flex; align-items: center; justify-content: space-between;
            gap: 0.5rem; margin-top: auto;
        }
        .pos-product-price {
            font-size: 0.9rem; font-weight: 800; color: var(--primary);
        }
        body.dark-mode .pos-product-price { color: var(--primary-lt); }
        .pos-product-stock {
            font-size: 0.68rem; font-weight: 600;
            padding: 0.15rem 0.45rem;
            border-radius: 20px;
            background: var(--green-50);
            color: var(--green-700);
        }
        body.dark-mode .pos-product-stock { color: #6EE7B7; }
        .pos-product-stock.low {
            background: var(--amber-50);
            color: var(--amber-700);
        }
        body.dark-mode .pos-product-stock.low { color: #FBBF24; }

        /* ---- CART SECTION ---- */
        .pos-cart-section {
            background: var(--bg-card);
            border-radius: 14px;
            border: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .pos-cart-header {
            padding: 0.85rem 1rem;
            background: linear-gradient(135deg, #05472A, #043D24);
            color: #fff;
            display: flex; align-items: center; justify-content: space-between;
        }
        .pos-cart-header h3 {
            font-size: 1rem; font-weight: 700; margin: 0;
            display: flex; align-items: center; gap: 0.5rem;
        }
        .pos-cart-count {
            background: rgba(255, 255, 255, 0.25);
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 700;
        }
        .pos-cart-clear {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #fff;
            padding: 0.35rem 0.7rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            font-family: inherit;
        }
        .pos-cart-clear:hover { background: rgba(255, 255, 255, 0.35); }

        .pos-cart-body {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 0;
        }
        @media (max-width: 991.98px) {
            .pos-cart-body { grid-template-columns: 1fr; }
        }

        .pos-cart-items {
            padding: 0.85rem;
            max-height: 360px;
            overflow-y: auto;
            display: flex; flex-direction: column; gap: 0.5rem;
        }
        .pos-cart-items::-webkit-scrollbar { width: 6px; }
        .pos-cart-items::-webkit-scrollbar-thumb { background: var(--slate-300); border-radius: 3px; }

        .pos-cart-empty {
            text-align: center;
            padding: 2.5rem 1rem;
            color: var(--text-muted);
            grid-column: 1 / -1;
        }
        .pos-cart-empty i {
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
            display: block;
            color: var(--slate-300);
        }
        .pos-cart-empty p { font-size: 0.85rem; margin: 0; }

        .pos-cart-item {
            background: var(--slate-100);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 0.6rem 0.7rem;
            display: flex; align-items: flex-start; gap: 0.5rem;
            animation: cartItemIn 0.25s ease;
        }
        @keyframes cartItemIn {
            from { opacity: 0; transform: translateX(10px); }
            to   { opacity: 1; transform: translateX(0); }
        }
        .pos-cart-item-info { flex: 1; min-width: 0; }
        .pos-cart-item-name {
            font-size: 0.82rem; font-weight: 700; color: var(--text-primary);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .pos-cart-item-price {
            font-size: 0.72rem; color: var(--text-secondary); font-weight: 600;
        }
        .pos-cart-item-instructions {
            font-size: 0.7rem; color: var(--amber-700);
            background: var(--amber-50);
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
            margin-top: 0.2rem;
            display: inline-block;
            font-weight: 600;
        }
        body.dark-mode .pos-cart-item-instructions { color: #FBBF24; }

        .pos-qty-control {
            display: flex; align-items: center; gap: 0.2rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 0.15rem;
            flex-shrink: 0;
        }
        .pos-qty-btn {
            width: 24px; height: 24px;
            border-radius: 5px;
            border: none;
            background: var(--slate-100);
            color: var(--text-primary);
            font-size: 0.7rem; font-weight: 700;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.15s ease;
            font-family: inherit;
        }
        .pos-qty-btn:hover { background: var(--green-100); color: var(--green-700); }
        .pos-qty-btn:active { transform: scale(0.9); }
        .pos-qty-btn.remove { background: var(--red-50); color: var(--red-600); }
        .pos-qty-btn.remove:hover { background: var(--red-500); color: #fff; }
        .pos-qty-value {
            font-size: 0.8rem; font-weight: 800; color: var(--text-primary);
            min-width: 22px; text-align: center;
        }
        .pos-cart-item-total {
            font-size: 0.85rem; font-weight: 800; color: var(--primary);
            white-space: nowrap; flex-shrink: 0;
        }
        body.dark-mode .pos-cart-item-total { color: var(--primary-lt); }

        /* ---- CART SUMMARY ---- */
        .pos-cart-summary {
            padding: 0.85rem;
            background: var(--slate-100);
            border-left: 1px solid var(--border-color);
            display: flex; flex-direction: column; gap: 0.5rem;
        }
        @media (max-width: 991.98px) {
            .pos-cart-summary {
                border-left: none;
                border-top: 1px solid var(--border-color);
            }
        }
        .pos-summary-row {
            display: flex; justify-content: space-between;
            font-size: 0.85rem;
        }
        .pos-summary-row .label { color: var(--text-secondary); font-weight: 600; }
        .pos-summary-row .value { color: var(--text-primary); font-weight: 700; }
        .pos-summary-row.total {
            font-size: 1.05rem; font-weight: 800;
            margin-top: 0.4rem; padding-top: 0.4rem;
            border-top: 2px dashed var(--border-color);
        }
        .pos-summary-row.total .value { color: var(--primary); font-size: 1.2rem; }
        body.dark-mode .pos-summary-row.total .value { color: var(--primary-lt); }
        .pos-summary-row.split {
            font-size: 0.78rem;
            padding-top: 0.3rem;
            border-top: 1px solid var(--border-color);
        }
        .pos-summary-row.split .label { color: var(--text-muted); }
        .pos-summary-row.split .value { font-size: 0.85rem; }
        .pos-summary-row.split.medicines .value { color: #059669; }
        .pos-summary-row.split.cosmetics .value { color: #7C3AED; }

        .pos-summary-inputs {
            display: flex; flex-direction: column; gap: 0.5rem;
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid var(--border-color);
        }
        .pos-summary-input-row {
            display: flex; align-items: center; gap: 0.5rem;
        }
        .pos-summary-input-row label {
            font-size: 0.78rem; font-weight: 600; color: var(--text-secondary);
            min-width: 60px;
        }
        .pos-summary-input-row input {
            flex: 1;
            height: 34px;
            padding: 0 10px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--bg-card);
            font-size: 0.82rem;
            font-family: inherit;
            color: var(--text-primary);
            outline: none;
        }
        .pos-summary-input-row input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.1);
        }

        .pos-checkout-btn {
            width: 100%;
            height: 48px;
            border-radius: 11px;
            border: none;
            background: linear-gradient(135deg, #05472A, #043D24);
            color: #fff;
            font-size: 0.95rem;
            font-weight: 800;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 5px 16px -3px rgba(5, 71, 42, 0.5);
            transition: all 0.2s ease;
            font-family: inherit;
            margin-top: 0.5rem;
        }
        .pos-checkout-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px -4px rgba(5, 71, 42, 0.6);
        }
        .pos-checkout-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            box-shadow: none;
        }

        /* ---- MODAL ---- */
        .sa-modal-backdrop {
            position: fixed; inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            z-index: 2000; display: none;
            align-items: center; justify-content: center; padding: 1rem;
        }
        .sa-modal-backdrop.active { display: flex; }
        .sa-modal {
            background: var(--bg-card);
            border-radius: 18px;
            width: 100%; max-width: 560px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            animation: modalIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.95) translateY(20px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }
        .sa-modal-header {
            padding: 1.15rem 1.25rem;
            background: linear-gradient(135deg, #05472A 0%, #043D24 100%);
            color: #fff;
            display: flex; align-items: center; justify-content: space-between;
            gap: 1rem;
        }
        .sa-modal-header.green { background: linear-gradient(135deg, #10B981, #059669); }
        .sa-modal-header h3 {
            font-size: 0.95rem; font-weight: 700; margin: 0;
            display: flex; align-items: center; gap: 0.5rem;
        }
        .sa-modal-close {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            width: 32px; height: 32px;
            border-radius: 8px;
            color: #fff;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
        }
        .sa-modal-close:hover { background: rgba(255, 255, 255, 0.3); }
        .sa-modal-body { padding: 1.25rem; }
        .sa-modal-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid var(--border-color);
            background: var(--slate-100);
            display: flex; justify-content: flex-end; gap: 0.65rem;
        }

        .sa-btn {
            display: inline-flex; align-items: center; gap: 0.5rem;
            padding: 0.65rem 1.1rem; border-radius: 10px;
            font-size: 0.85rem; font-weight: 600;
            cursor: pointer; border: none; text-decoration: none;
            transition: all 0.2s ease; font-family: inherit;
        }
        .sa-btn-primary {
            background: #05472A; color: #fff;
            box-shadow: 0 4px 12px -2px rgba(5, 71, 42, 0.5);
        }
        .sa-btn-primary:hover { background: #043D24; color: #fff; transform: translateY(-2px); }
        .sa-btn-ghost {
            background: var(--bg-card);
            color: var(--text-primary);
            border: 1px solid var(--border-color);
        }
        .sa-btn-ghost:hover {
            border-color: var(--green-300);
            background: var(--green-50);
            color: var(--green-700);
        }
        .sa-btn-success {
            background: linear-gradient(135deg, #10B981, #059669);
            color: #fff;
            box-shadow: 0 4px 12px -2px rgba(16, 185, 129, 0.5);
        }
        .sa-btn-success:hover { color: #fff; transform: translateY(-2px); }

        /* Payment modal */
        .pay-summary {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .pay-summary-row {
            display: flex; justify-content: space-between;
            font-size: 0.85rem;
            margin-bottom: 0.35rem;
            color: var(--text-primary);
        }
        .pay-summary-row.total {
            font-size: 1.1rem; font-weight: 800;
            color: var(--text-primary);
            margin-top: 0.5rem; padding-top: 0.5rem;
            border-top: 1px dashed var(--green-300);
        }
        .pay-summary-row .value { font-weight: 700; }
        .pay-summary-row.total .value { color: var(--primary); font-size: 1.25rem; }
        body.dark-mode .pay-summary-row.total .value { color: var(--primary-lt); }

        .pay-method-group {
            display: grid; grid-template-columns: repeat(4, 1fr);
            gap: 0.5rem; margin-bottom: 1rem;
        }
        .pay-method-card {
            position: relative; cursor: pointer;
            border: 2px solid var(--border-color);
            border-radius: 11px;
            padding: 0.75rem 0.5rem;
            text-align: center;
            background: var(--bg-card);
            transition: all 0.2s ease;
        }
        .pay-method-card:hover { border-color: var(--primary); }
        .pay-method-card.selected {
            border-color: var(--primary);
            background: var(--green-50);
            box-shadow: 0 0 0 3px rgba(5, 71, 42, 0.15);
        }
        body.dark-mode .pay-method-card.selected {
            border-color: var(--primary-lt);
        }
        .pay-method-card input { position: absolute; opacity: 0; }
        .pay-method-card .pm-icon { font-size: 1.3rem; margin-bottom: 0.25rem; display: block; }
        .pay-method-card .pm-label { font-size: 0.75rem; font-weight: 700; color: var(--text-primary); }
        .pay-method-card.cash .pm-icon { color: var(--green-600); }
        .pay-method-card.mobile_money .pm-icon { color: var(--amber-600); }
        .pay-method-card.card .pm-icon { color: var(--primary); }
        .pay-method-card.bank .pm-icon { color: var(--purple-600); }

        .pay-field {
            display: flex; flex-direction: column; gap: 0.35rem;
            margin-bottom: 0.85rem;
        }
        .pay-field label {
            font-size: 0.8rem; font-weight: 600; color: var(--text-primary);
            display: flex; align-items: center; gap: 0.35rem;
        }
        .pay-field label i { color: var(--primary); font-size: 0.75rem; }
        body.dark-mode .pay-field label i { color: var(--primary-lt); }
        .pay-field input, .pay-field textarea {
            width: 100%;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: var(--input-bg);
            font-size: 0.9rem;
            font-family: inherit;
            color: var(--text-primary);
            outline: none;
        }
        .pay-field input { height: 44px; }
        .pay-field textarea { min-height: 60px; padding: 10px 12px; resize: vertical; }
        .pay-field input:focus, .pay-field textarea:focus {
            border-color: var(--primary);
            background: var(--input-bg-focus);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        body.dark-mode .pay-field input:focus,
        body.dark-mode .pay-field textarea:focus {
            border-color: var(--primary-lt);
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
        }

        .pay-change-box {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-radius: 10px;
            padding: 0.85rem 1rem;
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 0.85rem;
        }
        .pay-change-box .label { font-size: 0.82rem; font-weight: 600; color: var(--green-700); }
        .pay-change-box .value { font-size: 1.4rem; font-weight: 900; color: var(--green-700); }
        body.dark-mode .pay-change-box .label,
        body.dark-mode .pay-change-box .value { color: #6EE7B7; }
        .pay-change-box.negative { background: var(--red-50); border-color: var(--red-200); }
        .pay-change-box.negative .label, .pay-change-box.negative .value { color: var(--red-600); }
        .pay-change-box.debt { background: var(--amber-50); border-color: #FDE68A; }
        .pay-change-box.debt .label, .pay-change-box.debt .value { color: var(--amber-700); }
        body.dark-mode .pay-change-box.debt .label,
        body.dark-mode .pay-change-box.debt .value { color: #FBBF24; }

        /* Instruction modal */
        .instruction-field {
            display: flex; flex-direction: column; gap: 0.35rem;
            margin-bottom: 0.75rem;
        }
        .instruction-field label {
            font-size: 0.8rem; font-weight: 600; color: var(--text-primary);
        }
        .instruction-field textarea {
            width: 100%;
            padding: 10px 12px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: var(--input-bg);
            font-size: 0.85rem;
            font-family: inherit;
            color: var(--text-primary);
            outline: none;
            resize: vertical;
            min-height: 70px;
        }
        .instruction-field textarea:focus {
            border-color: var(--primary);
            background: var(--input-bg-focus);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        .instruction-field input[type="number"] {
            width: 100%;
            height: 44px;
            padding: 0 12px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            background: var(--input-bg);
            font-size: 0.9rem;
            font-family: inherit;
            color: var(--text-primary);
            outline: none;
        }
        .instruction-field input[type="number"]:focus {
            border-color: var(--primary);
            background: var(--input-bg-focus);
            box-shadow: 0 0 0 4px rgba(5, 71, 42, 0.12);
        }
        .instruction-product-info {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-radius: 10px;
            padding: 0.85rem 1rem;
            margin-bottom: 0.85rem;
            font-size: 0.85rem;
            color: var(--text-primary);
        }
        .instruction-product-info strong { color: var(--green-700); font-weight: 800; }
        body.dark-mode .instruction-product-info strong { color: #6EE7B7; }

        /* Toast */
        .toast-notification {
            position: fixed; top: 80px; right: 20px; z-index: 9999;
            padding: 0.9rem 1.2rem;
            border-radius: 12px;
            font-size: 0.88rem; font-weight: 600;
            box-shadow: 0 10px 30px -6px rgba(0, 0, 0, 0.25);
            color: #fff;
            max-width: 400px;
            animation: toastIn 0.3s ease;
        }
        @keyframes toastIn {
            from { opacity: 0; transform: translateX(50px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        /* Responsive */
        @media (max-width: 1199.98px) {
            .pos-stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 991.98px) {
            .pos-content { padding: 1rem; }
            .prescription-fields { grid-template-columns: 1fr; }
            .pos-products-grid { grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); }
            .pos-customer-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 575.98px) {
            .pos-stats-grid { grid-template-columns: 1fr; }
            .sale-type-tabs { flex-direction: column; }
            .pos-products-grid { grid-template-columns: repeat(2, 1fr); gap: 0.4rem; }
            .pos-product-card { padding: 0.5rem; }
            .pos-product-name { font-size: 0.78rem; }
            .pay-method-group { grid-template-columns: repeat(2, 1fr); }
            .pos-summary-input-row label { min-width: 50px; font-size: 0.72rem; }
            .pos-stat-value { font-size: 1.1rem; }
            .pos-stat-icon { width: 52px; height: 52px; font-size: 1.3rem; }
        }
    </style>
</head>
<body>

    <?php require __DIR__ . '/../includes/admin-sidebar.php'; ?>
    <?php require __DIR__ . '/../includes/admin-header.php'; ?>

    <main class="sa-main">
        <div class="pos-content">

            <!-- ============================================================
                 SUMMARY CARDS — ALL GREEN THEME
                 ============================================================ -->
            <div class="pos-stats-grid">
                <a href="<?= APP_URL ?>/admin/sales.php?sale_type=prescription" class="pos-stat-card emerald">
                    <div class="pos-stat-icon"><i class="fas fa-pills"></i></div>
                    <div class="pos-stat-content">
                        <div class="pos-stat-label">Mauzo ya Dawa</div>
                        <div class="pos-stat-sublabel">Leo</div>
                    </div>
                    <div class="pos-stat-value" id="statMedicines">TSh <?= number_format($today_medicines) ?></div>
                    <div class="pos-stat-link">View all <i class="fas fa-arrow-right"></i></div>
                </a>

                <a href="<?= APP_URL ?>/admin/sales.php?category=Cosmetics" class="pos-stat-card teal">
                    <div class="pos-stat-icon"><i class="fas fa-spray-can-sparkles"></i></div>
                    <div class="pos-stat-content">
                        <div class="pos-stat-label">Mauzo ya Cosmetics</div>
                        <div class="pos-stat-sublabel">Leo</div>
                    </div>
                    <div class="pos-stat-value" id="statCosmetics">TSh <?= number_format($today_cosmetics) ?></div>
                    <div class="pos-stat-link">View all <i class="fas fa-arrow-right"></i></div>
                </a>

                <a href="<?= APP_URL ?>/admin/sales.php" class="pos-stat-card green">
                    <div class="pos-stat-icon"><i class="fas fa-receipt"></i></div>
                    <div class="pos-stat-content">
                        <div class="pos-stat-label">Jumla ya Mauzo</div>
                        <div class="pos-stat-sublabel">Leo</div>
                    </div>
                    <div class="pos-stat-value" id="statTotal">TSh <?= number_format($today_sales_total) ?></div>
                    <div class="pos-stat-link">View all <i class="fas fa-arrow-right"></i></div>
                </a>

                <a href="<?= APP_URL ?>/admin/debts.php" class="pos-stat-card lime">
                    <div class="pos-stat-icon"><i class="fas fa-hand-holding-dollar"></i></div>
                    <div class="pos-stat-content">
                        <div class="pos-stat-label">Madeni</div>
                        <div class="pos-stat-sublabel">Deni</div>
                    </div>
                    <div class="pos-stat-value" id="statDebts">TSh <?= number_format($today_debts) ?></div>
                    <div class="pos-stat-link">View all <i class="fas fa-arrow-right"></i></div>
                </a>
            </div>

            <!-- ============================================================
                 CUSTOMER SECTION
                 ============================================================ -->
            <div class="pos-customer-first">
                <div class="pos-customer-first-header">
                    <div class="pos-customer-first-icon"><i class="fas fa-user"></i></div>
                    <div class="pos-customer-first-title">
                        <h4>Customer Information</h4>
                        <p>Jaza jina na namba ya simu (optional)</p>
                    </div>
                    <span class="pos-customer-first-badge">
                        <i class="fas fa-info-circle"></i> Optional
                    </span>
                </div>
                <div class="pos-customer-grid">
                    <div class="pos-customer-field">
                        <label>
                            <i class="fas fa-user"></i> Customer Name
                            <span class="optional">Optional</span>
                        </label>
                        <input type="text" id="custName" placeholder="e.g., John Doe (default: OTC Customer)">
                    </div>
                    <div class="pos-customer-field">
                        <label>
                            <i class="fas fa-phone"></i> Phone Number
                            <span class="optional">Optional</span>
                        </label>
                        <input type="text" id="custPhone" placeholder="e.g., +255712345678">
                    </div>
                </div>
                <div class="otc-indicator" id="otcIndicator">
                    <i class="fas fa-info-circle"></i>
                    <span>Kama hujaweka jina, mteja ataitwa <strong>"OTC Customer"</strong> (Over-The-Counter).</span>
                </div>
            </div>

            <!-- ============================================================
                 SALE TYPE TABS
                 ============================================================ -->
            <div class="sale-type-tabs">
                <button type="button" class="sale-type-tab active" id="tabRetail" onclick="setSaleType('retail')">
                    <i class="fas fa-store"></i> Mauzo ya Kawaida (Retail)
                </button>
                <button type="button" class="sale-type-tab prescription" id="tabPrescription" onclick="setSaleType('prescription')">
                    <i class="fas fa-file-medical"></i> Prescription (Daktari)
                </button>
            </div>

            <!-- ============================================================
                 PRESCRIPTION FIELDS
                 ============================================================ -->
            <div class="prescription-fields" id="prescriptionFields">
                <div class="prescription-field">
                    <label><i class="fas fa-hospital"></i> Hospital / Dispensary <span class="optional">Optional</span></label>
                    <input type="text" id="hospitalName" placeholder="e.g., Muhimbili Hospital">
                </div>
                <div class="prescription-field">
                    <label><i class="fas fa-user-doctor"></i> Doctor Name <span class="optional">Optional</span></label>
                    <input type="text" id="doctorName" placeholder="e.g., Dr. Mwakyusa">
                </div>
                <div class="prescription-field">
                    <label><i class="fas fa-file-prescription"></i> Prescription # <span class="optional">Optional</span></label>
                    <input type="text" id="prescriptionNumber" placeholder="e.g., RX-12345">
                </div>
            </div>

            <!-- ============================================================
                 PRODUCT BAR — GREEN background
                 ============================================================ -->
            <div class="pos-product-bar">
                <div class="pos-product-bar-row">
                    <div class="pos-search-wrap">
                        <i class="fas fa-search pos-search-icon"></i>
                        <input type="text" id="posSearch" class="pos-search-input"
                               placeholder="Search product — name, batch, category..."
                               autocomplete="off">
                        <button type="button" class="pos-clear-search" id="clearSearchBtn">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <select id="categoryFilter" class="pos-category-select" onchange="searchProducts()">
                        <option value="">📋 All Categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= e($c['category']) ?>"><?= e($c['category']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="pos-product-bar-info">
                    <h3><i class="fas fa-pills"></i> Products</h3>
                    <span class="pos-products-count" id="productsCount"><?= count($products) ?> items</span>
                </div>
            </div>

            <!-- ============================================================
                 PRODUCTS GRID
                 ============================================================ -->
            <div class="pos-products-area">
                <div class="pos-products-grid" id="productsGrid">
                    <?php if (empty($products)): ?>
                        <div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--text-muted);">
                            <i class="fas fa-box-open" style="font-size:2rem;margin-bottom:0.5rem;display:block;"></i>
                            <p style="font-size:0.85rem;margin:0;">No products in stock. Add products first.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($products as $p):
                            $qty = (int)$p['quantity'];
                            $low = $qty <= 5;
                        ?>
                            <button type="button" class="pos-product-card"
                                    onclick='openInstructionModal(<?= json_encode([
                                        "id" => (int)$p["id"],
                                        "name" => $p["name"],
                                        "price" => (float)$p["selling_price"],
                                        "stock" => $qty,
                                        "unit" => $p["unit"] ?? "pcs",
                                        "category" => $p["category"] ?? "Other",
                                        "batch" => $p["batch_number"] ?? ""
                                    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                <div class="pos-product-name"><?= e($p['name']) ?></div>
                                <div class="pos-product-cat"><?= e($p['category'] ?? 'Other') ?></div>
                                <div class="pos-product-meta">
                                    <div class="pos-product-price">TSh <?= number_format((float)$p['selling_price']) ?></div>
                                    <div class="pos-product-stock <?= $low ? 'low' : '' ?>">
                                        <?= number_format($qty) ?> <?= e($p['unit'] ?? 'pcs') ?>
                                    </div>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ============================================================
                 CART SECTION
                 ============================================================ -->
            <div class="pos-cart-section">
                <div class="pos-cart-header">
                    <h3><i class="fas fa-cart-shopping"></i> Cart</h3>
                    <div style="display:flex;align-items:center;gap:0.5rem;">
                        <span class="pos-cart-count" id="cartCount">0 items</span>
                        <button type="button" class="pos-cart-clear" id="clearCartBtn" title="Clear cart">
                            <i class="fas fa-trash"></i> Clear
                        </button>
                    </div>
                </div>

                <div class="pos-cart-body">
                    <div class="pos-cart-items" id="cartItems">
                        <div class="pos-cart-empty">
                            <i class="fas fa-cart-plus"></i>
                            <p>Cart is empty. Click a product to add.</p>
                        </div>
                    </div>

                    <div class="pos-cart-summary">
                        <div class="pos-summary-row">
                            <span class="label">Subtotal</span>
                            <span class="value" id="sumSubtotal">TSh 0</span>
                        </div>
                        <div class="pos-summary-row split medicines">
                            <span class="label"><i class="fas fa-pills"></i> Dawa</span>
                            <span class="value" id="sumMedicines">TSh 0</span>
                        </div>
                        <div class="pos-summary-row split cosmetics">
                            <span class="label"><i class="fas fa-spray-can-sparkles"></i> Cosmetics</span>
                            <span class="value" id="sumCosmetics">TSh 0</span>
                        </div>
                        <div class="pos-summary-row total">
                            <span class="label">Total</span>
                            <span class="value" id="sumTotal">TSh 0</span>
                        </div>

                        <div class="pos-summary-inputs">
                            <div class="pos-summary-input-row">
                                <label><i class="fas fa-percent"></i> Discount</label>
                                <input type="number" id="sumDiscount" min="0" step="100" value="0"
                                       oninput="updateCartTotals()" placeholder="0">
                            </div>
                            <div class="pos-summary-input-row">
                                <label><i class="fas fa-star"></i> Premium</label>
                                <input type="number" id="sumPremium" min="0" step="100" value="0"
                                       oninput="updateCartTotals()" placeholder="0">
                            </div>
                        </div>

                        <button type="button" class="pos-checkout-btn" id="checkoutBtn" disabled onclick="openPaymentModal()">
                            <i class="fas fa-money-bill-wave"></i> Checkout
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- ============================================================
         MODAL — Instructions
         ============================================================ -->
    <div class="sa-modal-backdrop" id="instructionModal">
        <div class="sa-modal">
            <div class="sa-modal-header">
                <h3><i class="fas fa-pen"></i> Product Details</h3>
                <button type="button" class="sa-modal-close" onclick="closeInstructionModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="sa-modal-body">
                <div class="instruction-product-info">
                    <strong id="insProductName">—</strong>
                    <div style="font-size:0.78rem;color:var(--text-secondary);margin-top:0.2rem;">
                        TSh <span id="insProductPrice">0</span> · Stock: <span id="insProductStock">0</span>
                    </div>
                </div>
                <div class="instruction-field">
                    <label><i class="fas fa-boxes-stacked"></i> Quantity</label>
                    <input type="number" id="insQty" min="1" value="1">
                </div>
                <div class="instruction-field">
                    <label><i class="fas fa-comment-medical"></i> Instructions (Optional)</label>
                    <textarea id="insInstructions" placeholder="e.g., 2× kwa siku baada ya chakula, Kijiko 1 kila saa 8..."></textarea>
                </div>
            </div>
            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closeInstructionModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="sa-btn sa-btn-primary" onclick="confirmAddToCart()">
                    <i class="fas fa-cart-plus"></i> Add to Cart
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================
         MODAL — Payment
         ============================================================ -->
    <div class="sa-modal-backdrop" id="paymentModal">
        <div class="sa-modal">
            <div class="sa-modal-header green">
                <h3><i class="fas fa-money-bill-wave"></i> Payment</h3>
                <button type="button" class="sa-modal-close" onclick="closePaymentModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="sa-modal-body">

                <div class="pay-summary">
                    <div class="pay-summary-row">
                        <span>Customer</span>
                        <span class="value" id="payCustomerName">OTC Customer</span>
                    </div>
                    <div class="pay-summary-row">
                        <span>Items</span>
                        <span class="value" id="payItemsCount">0</span>
                    </div>
                    <div class="pay-summary-row">
                        <span>Subtotal</span>
                        <span class="value" id="paySubtotal">TSh 0</span>
                    </div>
                    <div class="pay-summary-row">
                        <span>Discount</span>
                        <span class="value" id="payDiscountDisplay">− TSh 0</span>
                    </div>
                    <div class="pay-summary-row">
                        <span>Premium</span>
                        <span class="value" id="payPremiumDisplay">+ TSh 0</span>
                    </div>
                    <div class="pay-summary-row total">
                        <span>Total</span>
                        <span class="value" id="payTotal">TSh 0</span>
                    </div>
                </div>

                <div class="pay-field">
                    <label><i class="fas fa-credit-card"></i> Payment Method</label>
                    <div class="pay-method-group">
                        <label class="pay-method-card cash selected" onclick="setPayMethod('cash', this)">
                            <input type="radio" name="payment_method" value="cash" checked>
                            <span class="pm-icon"><i class="fas fa-money-bill-wave"></i></span>
                            <span class="pm-label">Cash</span>
                        </label>
                        <label class="pay-method-card mobile_money" onclick="setPayMethod('mobile_money', this)">
                            <input type="radio" name="payment_method" value="mobile_money">
                            <span class="pm-icon"><i class="fas fa-mobile-screen-button"></i></span>
                            <span class="pm-label">Mobile</span>
                        </label>
                        <label class="pay-method-card card" onclick="setPayMethod('card', this)">
                            <input type="radio" name="payment_method" value="card">
                            <span class="pm-icon"><i class="fas fa-credit-card"></i></span>
                            <span class="pm-label">Card</span>
                        </label>
                        <label class="pay-method-card bank" onclick="setPayMethod('bank', this)">
                            <input type="radio" name="payment_method" value="bank">
                            <span class="pm-icon"><i class="fas fa-building-columns"></i></span>
                            <span class="pm-label">Bank</span>
                        </label>
                    </div>
                </div>

                <div class="pay-field" id="amountPaidField">
                    <label><i class="fas fa-money-bill"></i> Amount Paid (TSh)</label>
                    <input type="number" id="payAmountPaid" min="0" step="100" value="0" oninput="updatePaymentSummary()">
                    <div style="font-size:0.72rem;color:var(--text-secondary);margin-top:0.25rem;">
                        <i class="fas fa-info-circle"></i> Kama mteja analipa kidogo, deni linabaki kwenye card ya "Madeni".
                    </div>
                </div>

                <div class="pay-change-box" id="changeBox">
                    <span class="label">Change Due</span>
                    <span class="value" id="payChange">TSh 0</span>
                </div>

                <div class="pay-field">
                    <label><i class="fas fa-sticky-note"></i> Notes (optional)</label>
                    <textarea id="payNotes" placeholder="e.g., Customer paid via M-Pesa..."></textarea>
                </div>

            </div>
            <div class="sa-modal-footer">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closePaymentModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="sa-btn sa-btn-success" id="completeSaleBtn" onclick="completeSale()">
                    <i class="fas fa-check"></i> Complete Sale
                </button>
            </div>
        </div>
    </div>

    <!-- ============================================================
         MODAL — Success
         ============================================================ -->
    <div class="sa-modal-backdrop" id="successModal">
        <div class="sa-modal">
            <div class="sa-modal-header green">
                <h3><i class="fas fa-circle-check"></i> Sale Completed!</h3>
            </div>
            <div class="sa-modal-body" style="text-align:center;">
                <div style="width:80px;height:80px;border-radius:50%;background:var(--green-50);color:var(--green-600);display:flex;align-items:center;justify-content:center;font-size:2.2rem;margin:0 auto 1rem;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div style="font-size:1.2rem;font-weight:800;color:var(--text-primary);margin-bottom:0.35rem;" id="successInvoice">—</div>
                <div style="font-size:0.88rem;color:var(--text-secondary);margin-bottom:1rem;">
                    Total: <strong id="successTotal" style="color:var(--primary);">TSh 0</strong>
                </div>
                <div style="font-size:0.82rem;color:var(--text-secondary);margin-bottom:1rem;">
                    Customer: <strong id="successCustomer">OTC Customer</strong>
                </div>
                <div id="successDebt" style="display:none;background:var(--amber-50);color:var(--amber-700);padding:0.6rem 1rem;border-radius:8px;font-size:0.85rem;font-weight:600;margin-bottom:1rem;">
                    <i class="fas fa-hand-holding-dollar"></i> Deni: <span id="successDebtValue">TSh 0</span>
                </div>
            </div>
            <div class="sa-modal-footer" style="justify-content:center;flex-wrap:wrap;">
                <button type="button" class="sa-btn sa-btn-ghost" onclick="closeSuccessModal(); resetAfterSale()">
                    <i class="fas fa-plus"></i> New Sale
                </button>
                <a href="#" class="sa-btn sa-btn-primary" id="downloadPdfBtn" target="_blank">
                    <i class="fas fa-file-pdf"></i> Download PDF
                </a>
                <a href="#" class="sa-btn sa-btn-success" id="viewSaleBtn">
                    <i class="fas fa-eye"></i> View Sale
                </a>
            </div>
        </div>
    </div>

    <!-- Hidden CSRF holder -->
    <form id="csrfHolder" style="display:none;">
        <?= csrf_field() ?>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const APP_URL = '<?= APP_URL ?>';
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const CSRF_FIELD = '_csrf';
        console.log('CSRF loaded:', CSRF_TOKEN ? '✓ (' + CSRF_TOKEN.length + ' chars)' : '✗ MISSING');

        let cart = [];
        let payMethod = 'cash';
        let saleType = 'retail';
        let currentInsProduct = null;
        let currentSearchQuery = '';

        // ============================================================
        // Sale Type Tabs
        // ============================================================
        function setSaleType(type) {
            saleType = type;
            document.getElementById('tabRetail').classList.toggle('active', type === 'retail');
            document.getElementById('tabPrescription').classList.toggle('active', type === 'prescription');
            document.getElementById('prescriptionFields').classList.toggle('show', type === 'prescription');
        }

        // ============================================================
        // Instruction Modal
        // ============================================================
        function openInstructionModal(product) {
            currentInsProduct = product;
            document.getElementById('insProductName').textContent = product.name;
            document.getElementById('insProductPrice').textContent = Number(product.price).toLocaleString();
            document.getElementById('insProductStock').textContent = product.stock + ' ' + product.unit;
            document.getElementById('insQty').value = 1;
            document.getElementById('insQty').max = product.stock;
            document.getElementById('insInstructions').value = '';
            document.getElementById('instructionModal').classList.add('active');
            setTimeout(() => document.getElementById('insQty').focus(), 100);
        }
        function closeInstructionModal() {
            document.getElementById('instructionModal').classList.remove('active');
            currentInsProduct = null;
        }
        document.getElementById('instructionModal').addEventListener('click', function(e) {
            if (e.target === this) closeInstructionModal();
        });

        function confirmAddToCart() {
            if (!currentInsProduct) return;
            const qty = parseInt(document.getElementById('insQty').value) || 0;
            if (qty <= 0) { showToast('Quantity must be > 0', 'error'); return; }
            if (qty > currentInsProduct.stock) {
                showToast('Stock limit: ' + currentInsProduct.stock, 'warning');
                return;
            }
            const instructions = document.getElementById('insInstructions').value.trim();
            addToCart({ ...currentInsProduct, qty, instructions });
            closeInstructionModal();
        }

        // ============================================================
        // Add to Cart
        // ============================================================
        function addToCart(product) {
            const existing = cart.find(c => c.id === product.id && c.instructions === product.instructions);
            if (existing) {
                if (existing.qty + product.qty > existing.stock) {
                    showToast('Stock limit reached (' + existing.stock + ' available).', 'warning');
                    return;
                }
                existing.qty += product.qty;
            } else {
                if (product.stock <= 0) { showToast('Out of stock.', 'error'); return; }
                cart.push({
                    id: product.id, name: product.name, price: product.price,
                    qty: product.qty, stock: product.stock, unit: product.unit,
                    category: product.category, batch: product.batch,
                    instructions: product.instructions || '',
                });
            }
            renderCart();
        }

        // ============================================================
        // Render Cart
        // ============================================================
        function renderCart() {
            const container = document.getElementById('cartItems');
            const countEl = document.getElementById('cartCount');
            const checkoutBtn = document.getElementById('checkoutBtn');

            if (cart.length === 0) {
                container.innerHTML = `
                    <div class="pos-cart-empty">
                        <i class="fas fa-cart-plus"></i>
                        <p>Cart is empty. Click a product to add.</p>
                    </div>
                `;
                countEl.textContent = '0 items';
                checkoutBtn.disabled = true;
                updateCartTotals();
                return;
            }

            container.innerHTML = '';
            cart.forEach((item, idx) => {
                const lineTotal = item.price * item.qty;
                const div = document.createElement('div');
                div.className = 'pos-cart-item';
                div.innerHTML = `
                    <div class="pos-cart-item-info">
                        <div class="pos-cart-item-name">${escapeHtml(item.name)}</div>
                        <div class="pos-cart-item-price">TSh ${Number(item.price).toLocaleString()} × ${item.qty}</div>
                        ${item.instructions ? `<div class="pos-cart-item-instructions"><i class="fas fa-comment-medical"></i> ${escapeHtml(item.instructions)}</div>` : ''}
                    </div>
                    <div class="pos-qty-control">
                        <button type="button" class="pos-qty-btn" onclick="decreaseQty(${idx})" title="Decrease">
                            <i class="fas fa-minus"></i>
                        </button>
                        <span class="pos-qty-value">${item.qty}</span>
                        <button type="button" class="pos-qty-btn" onclick="increaseQty(${idx})" title="Increase">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <div class="pos-cart-item-total">TSh ${Number(lineTotal).toLocaleString()}</div>
                    <button type="button" class="pos-qty-btn remove" onclick="removeFromCart(${idx})" title="Remove">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                container.appendChild(div);
            });

            const totalQty = cart.reduce((s, it) => s + it.qty, 0);
            countEl.textContent = totalQty + ' item' + (totalQty !== 1 ? 's' : '');
            checkoutBtn.disabled = false;
            updateCartTotals();
        }

        function updateCartTotals() {
            const subtotal = cart.reduce((s, it) => s + it.price * it.qty, 0);
            const medicinesTotal = cart.filter(c => c.category === 'Medicines').reduce((s, it) => s + it.price * it.qty, 0);
            const cosmeticsTotal = cart.filter(c => c.category !== 'Medicines').reduce((s, it) => s + it.price * it.qty, 0);
            const discount = parseFloat(document.getElementById('sumDiscount').value) || 0;
            const premium = parseFloat(document.getElementById('sumPremium').value) || 0;
            const total = Math.max(0, subtotal + premium - discount);

            document.getElementById('sumSubtotal').textContent = 'TSh ' + subtotal.toLocaleString();
            document.getElementById('sumMedicines').textContent = 'TSh ' + medicinesTotal.toLocaleString();
            document.getElementById('sumCosmetics').textContent = 'TSh ' + cosmeticsTotal.toLocaleString();
            document.getElementById('sumTotal').textContent = 'TSh ' + total.toLocaleString();
        }

        function increaseQty(idx) {
            const item = cart[idx];
            if (item.qty + 1 > item.stock) {
                showToast('Stock limit: ' + item.stock, 'warning');
                return;
            }
            item.qty++;
            renderCart();
        }
        function decreaseQty(idx) {
            if (cart[idx].qty > 1) { cart[idx].qty--; renderCart(); }
            else removeFromCart(idx);
        }
        function removeFromCart(idx) {
            cart.splice(idx, 1);
            renderCart();
        }

        document.getElementById('clearCartBtn').addEventListener('click', function() {
            if (cart.length === 0) return;
            if (confirm('Clear cart? All items will be removed.')) {
                cart = [];
                document.getElementById('sumDiscount').value = 0;
                document.getElementById('sumPremium').value = 0;
                renderCart();
            }
        });

        // ============================================================
        // Search
        // ============================================================
        const searchInput = document.getElementById('posSearch');
        const clearBtn = document.getElementById('clearSearchBtn');
        const categoryFilter = document.getElementById('categoryFilter');
        const productsGrid = document.getElementById('productsGrid');
        let searchTimer = null;

        searchInput.addEventListener('input', function() {
            clearBtn.classList.toggle('show', this.value.length > 0);
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => searchProducts(), 250);
        });
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            clearBtn.classList.remove('show');
            searchProducts();
            searchInput.focus();
        });

        function searchProducts() {
            const q = searchInput.value.trim();
            const cat = categoryFilter.value;
            currentSearchQuery = q;
            productsGrid.style.opacity = '0.5';
            fetch(APP_URL + '/admin/pos.php?ajax=search&q=' + encodeURIComponent(q) + '&category=' + encodeURIComponent(cat))
                .then(r => r.json())
                .then(data => {
                    productsGrid.style.opacity = '1';
                    if (!data.ok) return;
                    renderProducts(data.products);
                })
                .catch(e => {
                    productsGrid.style.opacity = '1';
                    showToast('Search error: ' + e.message, 'error');
                });
        }

        // ============================================================
        // ✅ HIGHLIGHT — inatoa mark ya yellow kwa maneno yanayo-match
        // ============================================================
        function highlight(text, query) {
            if (!text) return '';
            const escaped = escapeHtml(text);
            if (!query || query.trim() === '') return escaped;

            // Escape special regex chars kwenye query
            const safeQuery = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const regex = new RegExp('(' + safeQuery + ')', 'gi');
            return escaped.replace(regex, '<mark class="pos-highlight">$1</mark>');
        }

        function renderProducts(products) {
            document.getElementById('productsCount').textContent = products.length + ' items';
            if (products.length === 0) {
                productsGrid.innerHTML = `
                    <div style="grid-column:1/-1;text-align:center;padding:2rem;color:var(--text-muted);">
                        <i class="fas fa-search" style="font-size:2rem;margin-bottom:0.5rem;display:block;"></i>
                        <p style="font-size:0.85rem;margin:0;">No products match your search.</p>
                    </div>
                `;
                return;
            }
            let html = '';
            products.forEach(p => {
                const qty = parseInt(p.quantity) || 0;
                const low = qty <= 5;
                const p_json = JSON.stringify({
                    id: parseInt(p.id), name: p.name, price: parseFloat(p.selling_price),
                    stock: qty, unit: p.unit || 'pcs', category: p.category || 'Other',
                    batch: p.batch_number || ''
                }).replace(/'/g, "&#39;");
                html += `
                    <button type="button" class="pos-product-card" onclick='openInstructionModal(${p_json})'>
                        <div class="pos-product-name">${highlight(p.name, currentSearchQuery)}</div>
                        <div class="pos-product-cat">${highlight(p.category || 'Other', currentSearchQuery)}</div>
                        <div class="pos-product-meta">
                            <div class="pos-product-price">TSh ${Number(p.selling_price).toLocaleString()}</div>
                            <div class="pos-product-stock ${low ? 'low' : ''}">
                                ${qty} ${escapeHtml(p.unit || 'pcs')}
                            </div>
                        </div>
                    </button>
                `;
            });
            productsGrid.innerHTML = html;
        }

        // ============================================================
        // Payment Modal
        // ============================================================
        function openPaymentModal() {
            if (cart.length === 0) return;
            const subtotal = cart.reduce((s, it) => s + it.price * it.qty, 0);
            const discount = parseFloat(document.getElementById('sumDiscount').value) || 0;
            const premium = parseFloat(document.getElementById('sumPremium').value) || 0;
            const total = Math.max(0, subtotal + premium - discount);
            const totalQty = cart.reduce((s, it) => s + it.qty, 0);

            const custName = document.getElementById('custName').value.trim() || 'OTC Customer';
            document.getElementById('payCustomerName').textContent = custName;

            document.getElementById('payItemsCount').textContent = totalQty;
            document.getElementById('paySubtotal').textContent = 'TSh ' + subtotal.toLocaleString();
            document.getElementById('payDiscountDisplay').textContent = '− TSh ' + discount.toLocaleString();
            document.getElementById('payPremiumDisplay').textContent = '+ TSh ' + premium.toLocaleString();
            document.getElementById('payTotal').textContent = 'TSh ' + total.toLocaleString();
            document.getElementById('payAmountPaid').value = total;
            document.getElementById('payNotes').value = '';

            payMethod = 'cash';
            document.querySelectorAll('.pay-method-card').forEach(c => c.classList.remove('selected'));
            document.querySelector('.pay-method-card.cash').classList.add('selected');
            document.querySelector('input[name="payment_method"][value="cash"]').checked = true;

            updatePaymentSummary();
            document.getElementById('paymentModal').classList.add('active');
            setTimeout(() => document.getElementById('payAmountPaid').focus(), 100);
        }
        function closePaymentModal() {
            document.getElementById('paymentModal').classList.remove('active');
        }
        document.getElementById('paymentModal').addEventListener('click', function(e) {
            if (e.target === this) closePaymentModal();
        });

        function setPayMethod(method, el) {
            payMethod = method;
            document.querySelectorAll('.pay-method-card').forEach(c => c.classList.remove('selected'));
            el.classList.add('selected');
            el.querySelector('input[type="radio"]').checked = true;
            updatePaymentSummary();
        }

        function updatePaymentSummary() {
            const subtotal = cart.reduce((s, it) => s + it.price * it.qty, 0);
            const discount = parseFloat(document.getElementById('sumDiscount').value) || 0;
            const premium = parseFloat(document.getElementById('sumPremium').value) || 0;
            const total = Math.max(0, subtotal + premium - discount);
            const paid = parseFloat(document.getElementById('payAmountPaid').value) || 0;
            const changeBox = document.getElementById('changeBox');
            const change = paid - total;

            if (change >= 0) {
                changeBox.classList.remove('negative', 'debt');
                changeBox.querySelector('.label').textContent = 'Change Due';
                document.getElementById('payChange').textContent = 'TSh ' + change.toLocaleString();
            } else {
                changeBox.classList.remove('negative');
                changeBox.classList.add('debt');
                changeBox.querySelector('.label').textContent = 'Debt (Deni)';
                document.getElementById('payChange').textContent = 'TSh ' + Math.abs(change).toLocaleString();
            }
        }

        // ============================================================
        // Complete Sale
        // ============================================================
        function completeSale() {
            const subtotal = cart.reduce((s, it) => s + it.price * it.qty, 0);
            const discount = parseFloat(document.getElementById('sumDiscount').value) || 0;
            const premium = parseFloat(document.getElementById('sumPremium').value) || 0;
            const total = Math.max(0, subtotal + premium - discount);
            const paid = parseFloat(document.getElementById('payAmountPaid').value) || 0;

            let custName = document.getElementById('custName').value.trim();
            if (custName === '') custName = 'OTC Customer';
            const custPhone = document.getElementById('custPhone').value.trim();

            const items = cart.map(c => ({
                id: c.id, qty: c.qty, instructions: c.instructions || '',
            }));

            const formData = new FormData();
            formData.append('action', 'complete_sale');
            formData.append(CSRF_FIELD, CSRF_TOKEN);
            formData.append('items', JSON.stringify(items));
            formData.append('customer_name', custName);
            formData.append('customer_phone', custPhone);
            formData.append('payment_method', payMethod);
            formData.append('amount_paid', paid);
            formData.append('discount', discount);
            formData.append('premium_fee', premium);
            formData.append('notes', document.getElementById('payNotes').value.trim());
            formData.append('sale_type', saleType);
            formData.append('hospital_name', document.getElementById('hospitalName').value.trim());
            formData.append('doctor_name', document.getElementById('doctorName').value.trim());
            formData.append('prescription_number', document.getElementById('prescriptionNumber').value.trim());

            const btn = document.getElementById('completeSaleBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

            fetch(APP_URL + '/admin/pos.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': CSRF_TOKEN
                }
            })
            .then(r => r.text())
            .then(text => {
                console.log('Raw response:', text);
                try {
                    return JSON.parse(text);
                } catch (e) {
                    throw new Error('Server returned: ' + text.substring(0, 300));
                }
            })
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check"></i> Complete Sale';
                if (!data.ok) {
                    showToast(data.error || 'Sale failed.', 'error');
                    console.error('Sale error:', data);
                    return;
                }
                closePaymentModal();

                document.getElementById('successInvoice').textContent = data.invoice;
                document.getElementById('successTotal').textContent = 'TSh ' + Number(data.total).toLocaleString();
                document.getElementById('successCustomer').textContent = custName;
                if (data.debt > 0) {
                    document.getElementById('successDebt').style.display = 'block';
                    document.getElementById('successDebtValue').textContent = 'TSh ' + Number(data.debt).toLocaleString();
                } else {
                    document.getElementById('successDebt').style.display = 'none';
                }
                document.getElementById('downloadPdfBtn').href = data.pdf_url;
                document.getElementById('viewSaleBtn').href = data.redirect;
                document.getElementById('successModal').classList.add('active');

                loadStats();
            })
            .catch(e => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check"></i> Complete Sale';
                showToast('Error: ' + e.message, 'error');
                console.error('Complete sale error:', e);
            });
        }

        function closeSuccessModal() {
            document.getElementById('successModal').classList.remove('active');
        }

        function resetAfterSale() {
            cart = [];
            document.getElementById('sumDiscount').value = 0;
            document.getElementById('sumPremium').value = 0;
            document.getElementById('custName').value = '';
            document.getElementById('custPhone').value = '';
            document.getElementById('hospitalName').value = '';
            document.getElementById('doctorName').value = '';
            document.getElementById('prescriptionNumber').value = '';
            setSaleType('retail');
            renderCart();
        }

        // ============================================================
        // Stats refresh
        // ============================================================
        function loadStats() {
            fetch(APP_URL + '/admin/pos.php?ajax=stats')
                .then(r => r.json())
                .then(data => {
                    if (!data.ok) return;
                    document.getElementById('statMedicines').textContent = 'TSh ' + Number(data.medicines).toLocaleString();
                    document.getElementById('statCosmetics').textContent = 'TSh ' + Number(data.cosmetics).toLocaleString();
                    document.getElementById('statTotal').textContent = 'TSh ' + Number(data.total).toLocaleString();
                    document.getElementById('statDebts').textContent = 'TSh ' + Number(data.debts).toLocaleString();
                });
        }

        // ============================================================
        // Toast
        // ============================================================
        function showToast(message, type = 'info') {
            const toast = document.createElement('div');
            toast.className = 'toast-notification';
            toast.style.background = type === 'success' ? '#10B981' : type === 'error' ? '#EF4444' : type === 'warning' ? '#F59E0B' : '#05472A';
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => {
                toast.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(50px)';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        function escapeHtml(s) {
            if (s === null || s === undefined) return '';
            return String(s).replace(/[&<>"']/g, c => ({
                '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
            }[c]));
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeInstructionModal();
                closePaymentModal();
                closeSuccessModal();
            }
        });

        renderCart();
    </script>

</body>
</html>