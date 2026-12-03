<?php
require_once 'config.php';

ps_ensure_invoice_schema($conn, $tblPrefix);

$invoiceId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$divide_by = isset($_GET['divide_by']) ? floatval($_GET['divide_by']) : 1;
$type = isset($_GET['type']) && $_GET['type'] === 'csv' ? 'csv' : 'xls';

if ($divide_by <= 0) {
    $divide_by = 1;
}

if ($invoiceId <= 0) {
    die("Invalid Invoice ID");
}

$invoicesTable = $tblPrefix . 'invoices';
$customersTable = $tblPrefix . 'customers';
$itemsTable = $tblPrefix . 'invoice_items';

// Fetch Invoice Details
$sql = "SELECT i.*, c.name as customer_name, c.phone as customer_phone
        FROM `$invoicesTable` i
        LEFT JOIN `$customersTable` c ON i.customer_id = c.id
        WHERE i.id = $invoiceId";
$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) == 0) {
    die("Invoice not found");
}

$invoice = mysqli_fetch_assoc($result);

// Fetch Items
$sqlItems = "SELECT * FROM `$itemsTable` WHERE invoice_id = $invoiceId ORDER BY id ASC";
$resultItems = mysqli_query($conn, $sqlItems);
$items = [];
while ($row = mysqli_fetch_assoc($resultItems)) {
    $items[] = $row;
}

$grossTotal = floatval($invoice['sub_total'] ?? 0) / $divide_by;
$packingAmount = floatval($invoice['packing_amount'] ?? 0) / $divide_by;
$bcScAmount = floatval($invoice['bc_sc_amount'] ?? 0) / $divide_by;
$netTotal = floatval($invoice['grand_total'] ?? 0) / $divide_by;

$safeInvoiceNum = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($invoice['invoice_num'] ?? 'invoice'));
$filename = $safeInvoiceNum . "_" . date('Ymd') . "." . ($type === 'csv' ? 'csv' : 'xls');

if ($type === 'csv') {
    ini_set('display_errors', '0');
    error_reporting(0);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    fputcsv($output, ['QUOTATION'], ",", "\"", "\\");
    fputcsv($output, ['Customer Name', $invoice['customer_name'] ?? 'Walk-in', '', '', 'Invoice No.', $invoice['invoice_num'] ?? ''], ",", "\"", "\\");
    fputcsv($output, ['Phone Number', $invoice['customer_phone'] ?? '-', '', '', 'Date', !empty($invoice['date_time']) ? date('d-m-Y', strtotime($invoice['date_time'])) : ''], ",", "\"", "\\");
    fputcsv($output, [], ",", "\"", "\\");

    fputcsv($output, ['SR.', 'ITEM NAME', 'PIECES', 'UNIT', 'PRICE', 'AMOUNT'], ",", "\"", "\\");

    $sr = 1;
    foreach ($items as $item) {
        $price = floatval($item['price_per_piece'] ?? 0) / $divide_by;
        $total = floatval($item['total_price'] ?? 0) / $divide_by;

        fputcsv($output, [
            $sr++,
            $item['product_name'] ?? '',
            ps_format_print_num($item['total_pieces'] ?? 0),
            'Pcs.',
            ps_format_print_num($price),
            ps_format_print_num($total),
        ], ",", "\"", "\\");
    }

    fputcsv($output, [], ",", "\"", "\\");
    fputcsv($output, ['Transport', '', 'Receipt', '', 'Gross Total', ps_format_print_num($grossTotal)], ",", "\"", "\\");
    fputcsv($output, ['Marka', '', 'Billing comp', '', 'Packing', ps_format_print_num($packingAmount)], ",", "\"", "\\");
    fputcsv($output, ['Pin code/ Station', '', 'Paid/ To pay', '', 'Bc/ Sc', ps_format_print_num($bcScAmount)], ",", "\"", "\\");
    fputcsv($output, ['', '', '', '', 'Net Total', ps_format_print_num($netTotal)], ",", "\"", "\\");

    fclose($output);
    exit;
} else {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta http-equiv="Content-type" content="text/html;charset=utf-8" />
        <style>
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .font-bold { font-weight: bold; }
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 0.5pt solid windowtext; padding: 5px; font-family: Calibri, sans-serif; font-size: 11pt; }
            .no-border { border: none; }
            .header-title { font-size: 14pt; font-weight: bold; border: 1pt solid windowtext; text-align: center; }
        </style>
    </head>
    <body>
        <table>
            <tr>
                <td colspan="6" class="header-title">QUOTATION</td>
            </tr>
            <tr>
                <td colspan="4" class="no-border">Customer Name: <?php echo htmlspecialchars((string) ($invoice['customer_name'] ?? 'Walk-in')); ?></td>
                <td colspan="2" class="no-border">Invoice No.: <?php echo htmlspecialchars((string) ($invoice['invoice_num'] ?? '')); ?></td>
            </tr>
            <tr>
                <td colspan="4" class="no-border">Phone Number: <?php echo htmlspecialchars((string) ($invoice['customer_phone'] ?? '-')); ?></td>
                <td colspan="2" class="no-border">Date: <?php echo !empty($invoice['date_time']) ? date('d-m-Y', strtotime($invoice['date_time'])) : ''; ?></td>
            </tr>
            <tr><td colspan="6" class="no-border"></td></tr>

            <tr style="background-color: #f3f3f3;">
                <th class="text-center">SR.</th>
                <th>ITEM NAME</th>
                <th class="text-right">PIECES</th>
                <th class="text-center">UNIT</th>
                <th class="text-right">Price</th>
                <th class="text-right">AMOUNT</th>
            </tr>

            <?php
            $sr = 1;
            foreach ($items as $item):
                $price = floatval($item['price_per_piece'] ?? 0) / $divide_by;
                $total = floatval($item['total_price'] ?? 0) / $divide_by;
                ?>
                <tr>
                    <td class="text-center"><?php echo $sr++; ?></td>
                    <td><?php echo htmlspecialchars((string) ($item['product_name'] ?? '')); ?></td>
                    <td class="text-right"><?php echo ps_format_print_num($item['total_pieces'] ?? 0); ?></td>
                    <td class="text-center">Pcs.</td>
                    <td class="text-right"><?php echo ps_format_print_num($price); ?></td>
                    <td class="text-right"><?php echo ps_format_print_num($total); ?></td>
                </tr>
            <?php endforeach; ?>

            <tr>
                <td></td><td></td><td></td><td></td><td></td><td></td>
            </tr>
            <tr>
                <td colspan="2" class="font-bold">Transport</td>
                <td colspan="2" class="font-bold">Receipt</td>
                <td class="font-bold">Gross Total</td>
                <td class="text-right"><?php echo ps_format_print_num($grossTotal); ?></td>
            </tr>
            <tr>
                <td colspan="2" class="font-bold">Marka</td>
                <td colspan="2" class="font-bold">Billing comp</td>
                <td class="font-bold">Packing</td>
                <td class="text-right"><?php echo ps_format_print_num($packingAmount); ?></td>
            </tr>
            <tr>
                <td colspan="2" class="font-bold">Pin code/ Station</td>
                <td colspan="2" class="font-bold">Paid/ To pay</td>
                <td class="font-bold">Bc/ Sc</td>
                <td class="text-right"><?php echo ps_format_print_num($bcScAmount); ?></td>
            </tr>
            <tr>
                <td colspan="2"></td>
                <td colspan="2"></td>
                <td class="font-bold">Net Total</td>
                <td class="text-right font-bold"><?php echo ps_format_print_num($netTotal); ?></td>
            </tr>
        </table>
    </body>
    </html>
    <?php
    exit;
}
