<?php
require_once 'config.php';

header('Content-Type: application/json');

// Get today's date parts
$day = date('d');
$month = strtoupper(date('M')); // JAN, FEB...
$prefix = $day . $month;

// Find the last invoice created TODAY
$likePattern = $prefix . '%';
$nextSeq = 1;

$stmt = mysqli_prepare($conn, "SELECT invoice_num FROM `" . $tblPrefix . "invoices` WHERE invoice_num LIKE ? ORDER BY id DESC LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $likePattern);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $lastInvoiceNo = (string)($row['invoice_num'] ?? '');
        $seqPart = substr($lastInvoiceNo, strlen($prefix));
        if (is_numeric($seqPart)) {
            $nextSeq = intval($seqPart) + 1;
        }
    }
    mysqli_stmt_close($stmt);
}

// Generate new code
$invoiceNo = $prefix . str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);

echo json_encode([
    'success' => true,
    'invoice_no' => $invoiceNo
]);
?>