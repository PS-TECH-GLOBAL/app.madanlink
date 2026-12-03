<?php
require_once('config.php');

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'data' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? ps_secure_string($_POST['name']) : '';
    $catId = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    $mrp = isset($_POST['mrp']) ? (float)$_POST['mrp'] : 0.0;
    $pieces = isset($_POST['pieces_per_pack']) ? intval($_POST['pieces_per_pack']) : 0;
    $keywords = isset($_POST['keywords']) ? ps_secure_string($_POST['keywords']) : '';

    if (empty($name) || $catId <= 0 || $mrp < 0 || $pieces <= 0) {
        $response['message'] = 'All fields are required (Name, Category, MRP, Pieces/Pack).';
        echo json_encode($response);
        exit;
    }

    $sku = generateSKU();

    // Handle Image Upload
    $imgName = '';
    if (isset($_FILES['img']) && intval($_FILES['img']['error']) === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $filename = (string)($_FILES['img']['name'] ?? '');
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $tmpName = $_FILES['img']['tmp_name'] ?? '';

        if (in_array($ext, $allowed, true) && $tmpName !== '' && is_uploaded_file($tmpName) && @getimagesize($tmpName) !== false) {
            $newFilename = uniqid('pr-', true) . '.' . $ext;
            $uploadPath = ps_media_upload_path('assets/img/product-img/' . $newFilename);

            if (move_uploaded_file($tmpName, $uploadPath)) {
                $imgName = $newFilename;
            }
        }
    }

    // Default keywords to name if empty
    if (empty($keywords)) {
        $keywords = $name;
    }

    $sql = "INSERT INTO `" . $tblPrefix . "products` 
            (`cat_id`, `sku`, `name`, `mrp`, `total_piece`, `img`, `keywords`, `date_time`, `status`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 2)";
    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'issdisss', $catId, $sku, $name, $mrp, $pieces, $imgName, $keywords, $now);
        if (mysqli_stmt_execute($stmt)) {
            $id = mysqli_insert_id($conn);
            $response['success'] = true;
            $response['message'] = 'Product added successfully.';
            $response['data'] = [
                'id' => $id,
                'name' => $name,
                'sku' => $sku,
                'mrp' => $mrp,
                'total_piece' => $pieces,
                'img' => $imgName,
                'skip_image' => 0
            ];
        } else {
            $response['message'] = 'Database error occurred.';
        }
        mysqli_stmt_close($stmt);
    } else {
        $response['message'] = 'Database error occurred.';
    }
} else {
    $response['message'] = 'Invalid request method.';
}

echo json_encode($response);
?>