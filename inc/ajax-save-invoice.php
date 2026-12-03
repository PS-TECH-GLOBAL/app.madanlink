<?php
require_once 'config.php';

header('Content-Type: application/json; charset=UTF-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

ps_ensure_invoice_schema($conn, $tblPrefix);

// Get data
$invoiceId = isset($_POST['invoice_id']) ? intval($_POST['invoice_id']) : 0;
$invoiceNo = trim((string) ($_POST['invoice_no'] ?? ''));
$invoiceDate = trim((string) ($_POST['invoice_date'] ?? date('Y-m-d')));
$customerId = intval($_POST['customer_id'] ?? 0);

$packingAmount = max(0, round(floatval($_POST['packing_amount'] ?? 0), 2));
$bcScAmount = max(0, round(floatval($_POST['bc_sc_amount'] ?? 0), 2));

$items = json_decode((string) ($_POST['items'] ?? '[]'), true);

if ($invoiceNo === '' || !is_array($items) || empty($items)) {
    echo json_encode(['success' => false, 'message' => 'Missing invoice number or items']);
    exit;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $invoiceDate)) {
    $invoiceDate = date('Y-m-d');
}

// Compute subtotal server-side from item pieces * new price
$normalizedItems = [];
$subTotal = 0.0;
foreach ($items as $item) {
    $prodId = intval($item['productId'] ?? 0);
    $prodName = trim((string) ($item['name'] ?? ''));
    $totalPieces = floatval($item['totalPieces'] ?? 0);
    $price = floatval($item['pricePerPiece'] ?? 0);

    if ($prodName === '' || $totalPieces <= 0 || $price < 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid item quantity or price']);
        exit;
    }

    $lineTotal = round($totalPieces * $price, 2);
    $subTotal += $lineTotal;

    $normalizedItems[] = [
        'product_id' => $prodId,
        'product_name' => $prodName,
        'total_pieces' => intval(round($totalPieces)),
        'price_per_piece' => round($price, 2),
        'total_price' => $lineTotal,
    ];
}

$subTotal = round($subTotal, 2);
$discountPercent = 0.00;
$discountAmount = 0.00;
$grandTotal = round($subTotal + $packingAmount + $bcScAmount, 2);

$invoicesTable = $tblPrefix . 'invoices';
$itemsTable = $tblPrefix . 'invoice_items';

// Start transaction
mysqli_begin_transaction($conn);

try {
    $dateTime = $invoiceDate . ' ' . date('H:i:s');

    if ($invoiceId > 0) {
        // UPDATE Existing Invoice (preserving original creation date_time)
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE `$invoicesTable`
             SET `customer_id`=?, `sub_total`=?, `discount_percent`=?, `discount_amount`=?, `packing_amount`=?, `bc_sc_amount`=?, `grand_total`=?
             WHERE `id`=?"
        );
        mysqli_stmt_bind_param(
            $stmt,
            "iddddddi",
            $customerId,
            $subTotal,
            $discountPercent,
            $discountAmount,
            $packingAmount,
            $bcScAmount,
            $grandTotal,
            $invoiceId
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error updating invoice: " . mysqli_error($conn));
        }
        mysqli_stmt_close($stmt);

        // Delete existing items to replace with new set
        $delStmt = mysqli_prepare($conn, "DELETE FROM `$itemsTable` WHERE `invoice_id`=?");
        mysqli_stmt_bind_param($delStmt, "i", $invoiceId);
        if (!mysqli_stmt_execute($delStmt)) {
            throw new Exception("Error clearing items: " . mysqli_error($conn));
        }
        mysqli_stmt_close($delStmt);
    } else {
        // INSERT New Invoice
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO `$invoicesTable`
             (`invoice_num`, `customer_id`, `date_time`, `sub_total`, `discount_percent`, `discount_amount`, `packing_amount`, `bc_sc_amount`, `grand_total`, `status`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 2)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sisdddddd",
            $invoiceNo,
            $customerId,
            $dateTime,
            $subTotal,
            $discountPercent,
            $discountAmount,
            $packingAmount,
            $bcScAmount,
            $grandTotal
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error saving invoice: " . mysqli_error($conn));
        }

        $invoiceId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
    }

    // Insert Items
    $sqlItem = "INSERT INTO `$itemsTable`
        (`invoice_id`, `product_id`, `product_name`, `pieces_per_pack`, `total_pieces`, `packets`, `price_per_piece`, `total_price`)
        VALUES (?, ?, ?, 0, ?, 0, ?, ?)";

    $stmtItem = mysqli_prepare($conn, $sqlItem);

    foreach ($normalizedItems as $item) {
        $prodId = $item['product_id'];
        $prodName = $item['product_name'];
        $totalPieces = $item['total_pieces'];
        $price = $item['price_per_piece'];
        $totalPrice = $item['total_price'];

        mysqli_stmt_bind_param($stmtItem, "iisidd", $invoiceId, $prodId, $prodName, $totalPieces, $price, $totalPrice);

        if (!mysqli_stmt_execute($stmtItem)) {
            throw new Exception("Error saving item: " . mysqli_error($conn));
        }
    }

    mysqli_stmt_close($stmtItem);

    // Commit
    mysqli_commit($conn);

    echo json_encode(['success' => true, 'message' => 'Invoice saved successfully', 'invoice_id' => $invoiceId]);
} catch (Exception $e) {
    mysqli_rollback($conn);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
