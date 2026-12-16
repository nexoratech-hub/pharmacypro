<?php
require_once __DIR__ . '/../core/guard.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$current_user = require_role(['pharmacy_owner', 'pharmacy_admin']);
$pharmacy_id  = (int) ($current_user['pharmacy_id'] ?? 0);
$sale_id      = (int) ($_GET['id'] ?? 0);

$sale = DB::one("SELECT * FROM sales WHERE id = ? AND pharmacy_id = ?", [$sale_id, $pharmacy_id]);
if (!$sale) die('Sale not found.');

$items = DB::all("SELECT * FROM sale_items WHERE sale_id = ?", [$sale_id]);
$pharmacy = DB::one("SELECT * FROM pharmacies WHERE id = ?", [$pharmacy_id]);

// ... jenga HTML (kama hapo juu) ...

$options = new Options();
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('invoice-' . $sale['invoice_number'] . '.pdf', ['Attachment' => true]);