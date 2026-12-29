<?php
// ================================================================
// FILE: admin/debt-collect.php
// POST endpoint — Record debt payment
// ✅ CSRF check (header + field)
// ✅ Transaction (insert debt_payments + update sales)
// ✅ JSON responses
// ================================================================

require_once __DIR__ . '/../core/guard.php';

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);

$pharmacy_id = (int) ($current_user['pharmacy_id'] ?? 0);
$user_id     = (int) ($current_user['id'] ?? 0);

header('Content-Type: application/json');

try {
    // ── CSRF ───────────────────────────────────────────────
    if (!csrf_verify()) {
        throw new Exception('Security token invalid. Token missing or expired.');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method.');
    }

    $action = post('action', '');
    if ($action !== 'collect_payment') {
        throw new Exception('Invalid action.');
    }

    $sale_id        = (int) post('sale_id', 0);
    $amount         = (float) post('amount', 0);
    $payment_method = post('payment_method', 'cash');
    $reference      = trim((string) post('reference', ''));
    $notes          = trim((string) post('notes', ''));

    if ($sale_id <= 0) {
        throw new Exception('Invalid sale ID.');
    }
    if ($amount <= 0) {
        throw new Exception('Amount must be greater than 0.');
    }
    if (!in_array($payment_method, ['cash','mobile_money','card','bank'])) {
        throw new Exception('Invalid payment method.');
    }

    // ── Load sale (must belong to this pharmacy) ──────────
    $sale = DB::one(
        "SELECT id, invoice_number, customer_name, total_amount, amount_paid, debt_amount, status
         FROM sales
         WHERE id = ? AND pharmacy_id = ?",
        [$sale_id, $pharmacy_id]
    );

    if (!$sale) {
        throw new Exception('Sale not found.');
    }
    if ($sale['status'] !== 'completed') {
        throw new Exception('Only completed sales can accept payments.');
    }

    $debt = (float) $sale['debt_amount'];
    if ($debt <= 0) {
        throw new Exception('This sale has no outstanding debt.');
    }
    if ($amount > $debt + 0.01) {
        throw new Exception('Amount exceeds outstanding debt (TSh ' . number_format($debt) . ').');
    }

    // ── Transaction ────────────────────────────────────────
    DB::beginTransaction();

    // Re-check inside transaction (race safety)
    $fresh = DB::one(
        "SELECT amount_paid, debt_amount FROM sales WHERE id = ? AND pharmacy_id = ? FOR UPDATE",
        [$sale_id, $pharmacy_id]
    );
    if (!$fresh) {
        throw new Exception('Sale not found.');
    }
    $fresh_debt = (float) $fresh['debt_amount'];
    if ($amount > $fresh_debt + 0.01) {
        throw new Exception('Amount exceeds outstanding debt.');
    }

    // Insert payment record
    DB::run(
        "INSERT INTO debt_payments
         (pharmacy_id, sale_id, amount, payment_method, reference, received_by, notes, paid_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())",
        [
            $pharmacy_id,
            $sale_id,
            $amount,
            $payment_method,
            $reference !== '' ? $reference : null,
            $user_id,
            $notes !== '' ? $notes : null,
        ]
    );

    // Update sale
    $new_paid = (float) $fresh['amount_paid'] + $amount;
    $new_debt = max(0, $fresh_debt - $amount);

    DB::run(
        "UPDATE sales
         SET amount_paid = ?, debt_amount = ?, updated_at = NOW()
         WHERE id = ? AND pharmacy_id = ?",
        [$new_paid, $new_debt, $sale_id, $pharmacy_id]
    );

    DB::commit();

    echo json_encode([
        'ok'          => true,
        'sale_id'     => $sale_id,
        'invoice'     => $sale['invoice_number'],
        'new_paid'    => $new_paid,
        'new_debt'    => $new_debt,
        'fully_paid'  => ($new_debt <= 0),
    ]);
    exit;

} catch (Throwable $e) {
    try { DB::rollBack(); } catch (Throwable $ignored) {}

    http_response_code(400);
    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
    ]);
    exit;
}