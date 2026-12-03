<?php
require_once('config.php');

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'data' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? mysqli_real_escape_string($conn, ps_secure_string($_POST['name'])) : '';
    $phoneRaw = isset($_POST['phone']) ? trim((string) $_POST['phone']) : '';
    $phoneDigits = preg_replace('/\D+/', '', $phoneRaw);
    $phoneSql = ps_nullable_phone_sql($phoneRaw);

    if (empty($name)) {
        $response['message'] = 'Customer name is required.';
        echo json_encode($response);
        exit;
    }

    $sql = "INSERT INTO `" . $tblPrefix . "customers` (`name`, `phone`, `status`, `date_time`) VALUES ('$name', $phoneSql, 2, '$now')";

    if (mysqli_query($conn, $sql)) {
        $id = mysqli_insert_id($conn);
        $response['success'] = true;
        $response['message'] = 'Customer added successfully.';
        $response['data'] = [
            'id' => $id,
            'name' => $name,
            'phone' => $phoneDigits
        ];
    } else {
        $response['message'] = 'Database error: ' . mysqli_error($conn);
    }
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);
?>