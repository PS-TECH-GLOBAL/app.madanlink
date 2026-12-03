<?php
// Include your database connection file
require_once('../inc/config.php'); // Adjust path as needed

header('Content-Type: application/json');

// Get the search query
$query = isset($_POST['query']) ? trim($_POST['query']) : '';

// Response array
$response = [
    'success' => false,
    'data' => [],
    'message' => ''
];

if (empty($query)) {
    $response['message'] = 'Search query is empty';
    echo json_encode($response);
    exit;
}

try {
    // Sanitize input
    $searchTerm = mysqli_real_escape_string($conn, $query);
    
    // Build the search query - search by name or phone
    $sql = "SELECT 
                id,
                name,
                phone
            FROM `" . $tblPrefix . "customers`
            WHERE status = 2
            AND (
                name LIKE '%$searchTerm%'
                OR phone LIKE '%$searchTerm%'
            )
            ORDER BY 
                CASE 
                    WHEN name LIKE '$searchTerm%' THEN 1
                    WHEN name LIKE '%$searchTerm%' THEN 2
                    WHEN phone LIKE '$searchTerm%' THEN 3
                    ELSE 4
                END,
                date_time DESC
            LIMIT 15";
    
    $result = mysqli_query($conn, $sql);
    
    if (!$result) {
        throw new Exception('Database query failed: ' . mysqli_error($conn));
    }
    
    $customers = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $customers[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'phone' => $row['phone']
        ];
    }
    
    $response['success'] = true;
    $response['data'] = $customers;
    $response['message'] = count($customers) . ' customers found';
    
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
exit;
?>