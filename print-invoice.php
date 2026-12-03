<?php
require_once 'inc/config.php';

ps_ensure_invoice_schema($conn, $tblPrefix);

$invoice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$divide_by = isset($_GET['divide_by']) ? floatval($_GET['divide_by']) : 1;

// Validate divide_by
if ($divide_by <= 0) {
    $divide_by = 1;
}

if ($invoice_id <= 0) {
    die("Invalid Invoice ID");
}

$invoicesTable = $tblPrefix . 'invoices';
$customersTable = $tblPrefix . 'customers';
$itemsTable = $tblPrefix . 'invoice_items';

// Fetch invoice details
$sql = "SELECT i.*, c.name as customer_name, c.phone as customer_phone
        FROM `$invoicesTable` i
        LEFT JOIN `$customersTable` c ON i.customer_id = c.id
        WHERE i.id = $invoice_id";
$result = mysqli_query($conn, $sql);

if (!$result || mysqli_num_rows($result) === 0) {
    die("Invoice not found");
}

$invoice = mysqli_fetch_assoc($result);

// Fetch invoice items
$sql_items = "SELECT * FROM `$itemsTable` WHERE invoice_id = $invoice_id ORDER BY id ASC";
$result_items = mysqli_query($conn, $sql_items);

$grossTotal = floatval($invoice['sub_total'] ?? 0) / $divide_by;
$packingAmount = floatval($invoice['packing_amount'] ?? 0) / $divide_by;
$bcScAmount = floatval($invoice['bc_sc_amount'] ?? 0) / $divide_by;
$netTotal = floatval($invoice['grand_total'] ?? 0) / $divide_by;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation #<?php echo htmlspecialchars((string) ($invoice['invoice_num'] ?? '')); ?></title>
    <style>
        body {
            font-family: Calibri, Arial, Helvetica, sans-serif;
            font-size: 13px;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 18px;
        }

        .print-container {
            max-width: 210mm;
            margin: 0 auto;
        }

        .title-box {
            border: 1.5px solid #000;
            text-align: center;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: 0.4px;
            padding: 4px 8px;
            margin-bottom: 6px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .meta-table td {
            border: none;
            padding: 2px 4px;
            font-size: 13px;
            vertical-align: top;
        }

        .meta-right {
            text-align: left;
            width: 220px;
            white-space: nowrap;
        }

        .items-table,
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .items-table th,
        .items-table td,
        .footer-table td {
            border: 1px solid #000;
            padding: 3px 6px;
            font-size: 12.5px;
            line-height: 1.3;
        }

        .items-table th {
            font-weight: 700;
            text-align: left;
            background: #fff;
        }

        .footer-table {
            margin-top: -1px;
        }

        .footer-table td {
            height: 20px;
        }

        .text-center {
            text-align: center !important;
        }

        .text-right {
            text-align: right !important;
        }

        .font-bold {
            font-weight: 700;
        }

        .no-print {
            margin-bottom: 16px;
            text-align: right;
        }

        .btn-print {
            padding: 9px 18px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
        }

        .btn-close {
            padding: 9px 18px;
            background: #4b5563;
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 8px;
            font-size: 13px;
        }

        @media print {
            @page {
                margin: 0.6cm;
                size: A4;
            }

            body {
                padding: 0;
                background: #fff;
            }

            .no-print {
                display: none !important;
            }

            .print-container {
                max-width: 100%;
                margin: 0;
            }
        }
    </style>
</head>

<body>
    <div class="no-print">
        <button type="button" onclick="window.print()" class="btn-print">Print Invoice</button>
        <button type="button" onclick="window.close()" class="btn-close">Close</button>
    </div>

    <div class="print-container">
        <div class="title-box">QUOTATION</div>

        <table class="meta-table">
            <tr>
                <td>Customer Name: <?php echo htmlspecialchars(strtoupper((string) ($invoice['customer_name'] ?? 'Walk-in'))); ?></td>
                <td class="meta-right">Invoice No.: <?php echo htmlspecialchars((string) ($invoice['invoice_num'] ?? '')); ?></td>
            </tr>
            <tr>
                <td>Phone Number: <?php echo htmlspecialchars((string) ($invoice['customer_phone'] ?? '-')); ?></td>
                <td class="meta-right">Date: <?php echo !empty($invoice['date_time']) ? date('d-m-Y', strtotime($invoice['date_time'])) : ''; ?></td>
            </tr>
        </table>

        <table class="items-table">
            <colgroup>
                <col style="width: 6%;">
                <col style="width: 53%;">
                <col style="width: 11%;">
                <col style="width: 9%;">
                <col style="width: 9%;">
                <col style="width: 12%;">
            </colgroup>
            <thead>
                <tr>
                    <th class="text-center">SR.</th>
                    <th>ITEM NAME</th>
                    <th class="text-center">PIECES</th>
                    <th class="text-center">UNIT</th>
                    <th class="text-right">Price</th>
                    <th class="text-right">AMOUNT</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sr = 1;
                while ($item = mysqli_fetch_assoc($result_items)):
                    $unitPrice = floatval($item['price_per_piece'] ?? 0) / $divide_by;
                    $lineTotal = floatval($item['total_price'] ?? 0) / $divide_by;
                    ?>
                    <tr>
                        <td class="text-center"><?php echo $sr++; ?></td>
                        <td><?php echo htmlspecialchars((string) ($item['product_name'] ?? '')); ?></td>
                        <td class="text-right"><?php echo ps_format_print_num($item['total_pieces'] ?? 0); ?></td>
                        <td class="text-left">Pcs.</td>
                        <td class="text-right"><?php echo ps_format_print_num($unitPrice); ?></td>
                        <td class="text-right"><?php echo ps_format_print_num($lineTotal); ?></td>
                    </tr>
                <?php endwhile; ?>
                <tr>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
            </tbody>
        </table>

        <table class="footer-table">
            <colgroup>
                <col style="width: 36%;">
                <col style="width: 34%;">
                <col style="width: 18%;">
                <col style="width: 12%;">
            </colgroup>
            <tbody>
                <tr>
                    <td class="font-bold">Transport</td>
                    <td class="font-bold">Receipt</td>
                    <td class="font-bold">Gross Total</td>
                    <td class="text-right"><?php echo ps_format_print_num($grossTotal); ?></td>
                </tr>
                <tr>
                    <td class="font-bold">Marka</td>
                    <td class="font-bold">Billing comp</td>
                    <td class="font-bold">Packing</td>
                    <td class="text-right"><?php echo ps_format_print_num($packingAmount); ?></td>
                </tr>
                <tr>
                    <td class="font-bold">Pin code/ Station</td>
                    <td class="font-bold">Paid/ To pay</td>
                    <td class="font-bold">Bc/ Sc</td>
                    <td class="text-right"><?php echo ps_format_print_num($bcScAmount); ?></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td class="font-bold">Net Total</td>
                    <td class="text-right font-bold"><?php echo ps_format_print_num($netTotal); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</body>

</html>
