<?php
// Include your database connection file
require_once('config.php'); // Adjust path as needed

header('Content-Type: application/json');

// Response array
$response = [
    'success' => false,
    'data' => [],
    'message' => ''
];

try {
    // Fetch all active categories
    $sql = "SELECT 
                id,
                name,
                keywords
            FROM `" . $tblPrefix . "category`
            WHERE status = 2
            ORDER BY name ASC LIMIT 0,1000";
    
    $result = mysqli_query($conn, $sql);
    
    if (!$result) {
        throw new Exception('Database query failed: ' . mysqli_error($conn));
    }
    
    $categories = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'keywords' => $row['keywords']
        ];
    }
    
    $response['success'] = true;
    $response['data'] = $categories;
    $response['message'] = count($categories) . ' categories found';
    
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
exit;
?>