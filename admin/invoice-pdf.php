<?php
// admin/invoice-pdf.php — Invoice PDF with instructions
require_once __DIR__ . '/../core/guard.php';
$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);
$pharmacy_id = (int)($current_user['pharmacy_id'] ?? 0);
$sale_id = (int)($_GET['id'] ?? 0);

$sale = DB::one("SELECT * FROM sales WHERE id = ? AND pharmacy_id = ?", [$sale_id, $pharmacy_id]);
if (!$sale) { die('Sale not found'); }

$items = DB::all("SELECT * FROM sale_items WHERE sale_id = ?", [$sale_id]);
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);

require_once __DIR__ . '/../vendor/autoload.php';
$dompdf = new \Dompdf\Dompdf();
$html = '<h1>Invoice ' . $sale['invoice_number'] . '</h1>';
// ... jenga HTML yenye items na instructions ...
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('invoice-' . $sale['invoice_number'] . '.pdf');