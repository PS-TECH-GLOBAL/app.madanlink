<?php
require_once 'config.php';

header('Content-Type: application/json');

// Check if request is POST
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get posted data
$ids = isset($_POST['ids']) ? $_POST['ids'] : [];
$table = isset($_POST['table']) ? $_POST['table'] : '';

// Validate inputs
if (empty($ids) || !is_array($ids) || empty($table)) {
    http_response_code(400);
    die('Invalid request');
}

// Sanitize table name to prevent SQL injection
$allowedTables = ['invoices', 'category', 'products', 'customers'];
if (!in_array($table, $allowedTables)) {
    http_response_code(400);
    die('Invalid table');
}

// Sanitize IDs
$sanitizedIds = array_map('intval', $ids);
$sanitizedIds = array_filter($sanitizedIds, function($id) {
    return $id > 0;
});

if (empty($sanitizedIds)) {
    http_response_code(400);
    die('Invalid IDs');
}

// Use simple query with escaped values (safer approach for older PHP)
$idsString = implode(',', $sanitizedIds);

// Prepare the update query (soft delete - set status to 0)
$sql = "UPDATE `" . $tblPrefix . $table . "` SET `status` = 0 WHERE `id` IN ($idsString)";

// Execute the query
$result = mysqli_query($conn, $sql);

if ($result) {
    $affectedRows = mysqli_affected_rows($conn);

    // Set success message in session
    $_SESSION['toast']['type'] = 'success';
    $_SESSION['toast']['msg'] = "Successfully deleted $affectedRows item(s).";

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => "Successfully deleted $affectedRows item(s)",
        'affected_rows' => $affectedRows
    ]);
} else {
    // Set error message in session
    $_SESSION['toast']['type'] = 'error';
    $_SESSION['toast']['msg'] = 'Failed to delete items. Please try again.';

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete items',
        'error' => mysqli_error($conn)
    ]);
}

mysqli_close($conn);
?>
