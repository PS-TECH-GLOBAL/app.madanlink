<?php
// Include your database connection file
require_once('config.php'); // Adjust path as needed

header('Content-Type: application/json');

// Get the search query and category
$query = isset($_POST['query']) ? trim($_POST['query']) : '';
$categoryId = isset($_POST['category_id']) ? trim($_POST['category_id']) : '';

// Response array
$response = [
    'success' => false,
    'data' => [],
    'message' => ''
];

// Allow search with either query or category
if (empty($query) && empty($categoryId)) {
    $response['message'] = 'Search query or category is required';
    echo json_encode($response);
    exit;
}

try {
    // Sanitize inputs
    $searchTerm = mysqli_real_escape_string($conn, $query);
    $categoryId = ($categoryId !== '' && is_numeric($categoryId)) ? intval($categoryId) : 0;

    // Build the search query
    $sql = "SELECT 
                p.id,
                p.sku,
                p.name,
                p.img,
                p.mrp,
                p.total_piece,
                p.keywords as product_keywords,
                c.name as category_name,
                c.keywords as category_keywords,
                c.skip_image
            FROM `" . $tblPrefix . "products` p
            LEFT JOIN `" . $tblPrefix . "category` c ON p.cat_id = c.id
            WHERE p.status = 2";

    // Add category filter if provided
    if ($categoryId > 0) {
        $sql .= " AND p.cat_id = $categoryId";
    }

    // Add search filter if provided
    if (!empty($searchTerm)) {
        $sql .= " AND (
                    p.name LIKE '%$searchTerm%'
                    OR p.keywords LIKE '%$searchTerm%'
                    OR p.sku LIKE '%$searchTerm%'
                    OR c.name LIKE '%$searchTerm%'
                    OR c.keywords LIKE '%$searchTerm%'
                )";
    }

    // Add ordering
    if (!empty($searchTerm)) {
        $sql .= " ORDER BY 
                    CASE 
                        WHEN p.name LIKE '$searchTerm%' THEN 1
                        WHEN p.name LIKE '%$searchTerm%' THEN 2
                        WHEN p.keywords LIKE '%$searchTerm%' THEN 3
                        WHEN c.name LIKE '%$searchTerm%' THEN 4
                        ELSE 5
                    END,
                    p.name ASC";
    } else {
        $sql .= " ORDER BY p.name ASC";
    }

    $sql .= " LIMIT 50";

    $result = mysqli_query($conn, $sql);

    if (!$result) {
        throw new Exception('Database query failed: ' . mysqli_error($conn));
    }

    $products = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $skipImage = isset($row['skip_image']) && $row['skip_image'] == 1;
        $img = ps_get_product_image_url($row['img'] ?? '', $skipImage);

        $products[] = [
            'id' => $row['id'],
            'sku' => $row['sku'],
            'name' => $row['name'],
            'img' => $img,
            'mrp' => $row['mrp'],
            'total_piece' => $row['total_piece'],
            'product_keywords' => $row['product_keywords'],
            'category_name' => $row['category_name'],
            'category_keywords' => $row['category_keywords'],
            'skip_image' => $row['skip_image']
        ];
    }

    $response['success'] = true;
    $response['data'] = $products;
    $response['message'] = count($products) . ' products found';

} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
exit;
?>