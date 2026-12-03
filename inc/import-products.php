<?php
require_once 'config.php';

// Check if file was uploaded
if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Please select a valid CSV file.";
    header('Location: ../products.php');
    exit();
}

$file = $_FILES['csv_file'];
$fileName = $file['name'];
$fileTmpName = $file['tmp_name'];
$fileSize = $file['size'];

// Validate file extension
$fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
if ($fileExtension !== 'csv') {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Invalid file format. Please upload a CSV file.";
    header('Location: ../products.php');
    exit();
}

// Validate file size (5MB max)
if ($fileSize > 5 * 1024 * 1024) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "File size exceeds 5MB limit.";
    header('Location: ../products.php');
    exit();
}

// Read file content and remove BOM if present
$fileContent = file_get_contents($fileTmpName);
$fileContent = preg_replace('/^\xEF\xBB\xBF/', '', $fileContent); // Remove UTF-8 BOM
$fileContent = str_replace("\r", "", $fileContent); // Normalize line endings

// Parse CSV from cleaned content
$lines = explode("\n", $fileContent);
$csvData = ps_parse_csv_lines($lines);

// Remove completely empty rows
$csvData = array_filter($csvData, function($row) {
    return !empty(array_filter($row, function($cell) {
        return trim($cell ?? '') !== '';
    }));
});
$csvData = array_values($csvData); // Re-index array

// Check if file is not empty
if (count($csvData) < 2) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "CSV file is empty or has no data rows.";
    header('Location: ../products.php');
    exit();
}

// Get headers (first row) - clean thoroughly
$headers = array_map(function($h) {
    // Remove BOM, trim, lowercase, remove special characters
    $h = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h ?? '');
    return strtolower(trim($h));
}, $csvData[0]);

// Debug: Check what headers we got
$headersFound = implode(', ', $headers);

// Validate required columns (using new names)
$requiredColumns = ['cat_id', 'name'];
$missingColumns = [];

foreach ($requiredColumns as $required) {
    if (!in_array($required, $headers)) {
        $missingColumns[] = $required;
    }
}

if (!empty($missingColumns)) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Missing columns: " . implode(', ', $missingColumns) . ". Found: [$headersFound]. First row must be: cat_id,sku,name,mrp_per_piece,total_piece_per_packet,keywords";
    header('Location: ../products.php');
    exit();
}

// Get column indexes - supporting both old and new column names
$catIdIndex = array_search('cat_id', $headers);
$skuIndex = array_search('sku', $headers);
$nameIndex = array_search('name', $headers);

// Check for new column names first, fall back to old names
$mrpIndex = array_search('mrp_per_piece', $headers);
if ($mrpIndex === false) {
    $mrpIndex = array_search('mrp', $headers);
}

$totalPieceIndex = array_search('total_piece_per_packet', $headers);
if ($totalPieceIndex === false) {
    $totalPieceIndex = array_search('total_piece', $headers);
}

$keywordsIndex = array_search('keywords', $headers);

// Remove header row
array_shift($csvData);

$successCount = 0;
$errorCount = 0;
$errors = [];


// Process each row
foreach ($csvData as $rowNumber => $row) {
    $actualRow = $rowNumber + 2; // +2 because array is 0-indexed and we removed header
    
    // Skip empty rows
    if (empty(array_filter($row))) {
        continue;
    }
    
    // Get values - handle missing indexes and null values safely
    $catId = isset($row[$catIdIndex]) ? trim($row[$catIdIndex] ?? '') : '';
    $sku = ($skuIndex !== false && isset($row[$skuIndex])) ? trim($row[$skuIndex] ?? '') : '';
    $name = isset($row[$nameIndex]) ? trim($row[$nameIndex] ?? '') : '';
    $mrp = ($mrpIndex !== false && isset($row[$mrpIndex])) ? trim($row[$mrpIndex] ?? '') : '0.00';
    $totalPiece = ($totalPieceIndex !== false && isset($row[$totalPieceIndex])) ? trim($row[$totalPieceIndex] ?? '') : '1';
    $keywords = ($keywordsIndex !== false && isset($row[$keywordsIndex])) ? trim($row[$keywordsIndex] ?? '') : '';
    
    // Validate required fields
    if (empty($name)) {
        $errors[] = "Row $actualRow: Product name is required";
        $errorCount++;
        continue;
    }
    
    if (empty($catId)) {
        $errors[] = "Row $actualRow: Category ID (cat_id) is required";
        $errorCount++;
        continue;
    }
    
    // Validate category ID is numeric
    if (!is_numeric($catId)) {
        $errors[] = "Row $actualRow: Category ID must be a number (e.g., 16, 17, 18). Got: '$catId'";
        $errorCount++;
        continue;
    }
    
    $catId = intval($catId);
    
    // Check if category exists
    $checkCat = mysqli_query($conn, "SELECT `id` FROM `".$tblPrefix."category` WHERE `id`=$catId AND `status`>0");
    if (mysqli_num_rows($checkCat) === 0) {
        $errors[] = "Row $actualRow: Category ID $catId does not exist or is inactive";
        $errorCount++;
        continue;
    }
    
    // Generate SKU if not provided
    if (empty($sku)) {
        do {
            $sku = generateSKU();
            $checkSku = mysqli_query($conn, "SELECT `id` FROM `".$tblPrefix."products` WHERE `sku`='$sku'");
        } while(mysqli_num_rows($checkSku) > 0);
    }
    
    // Validate MRP
    if ($mrp === '' || !is_numeric($mrp) || $mrp < 0) {
        $mrp = '0.00';
    }
    
    // Validate total_piece
    if ($totalPiece === '' || !is_numeric($totalPiece) || $totalPiece < 0) {
        $totalPiece = 1;
    }
    
    // Sanitize inputs
    $sku = mysqli_real_escape_string($conn, ps_secure_string($sku));
    $name = mysqli_real_escape_string($conn, ps_secure_string($name));
    $mrp = mysqli_real_escape_string($conn, ps_secure_string($mrp));
    $totalPiece = mysqli_real_escape_string($conn, ps_secure_string($totalPiece));
    $keywords = mysqli_real_escape_string($conn, ps_secure_string($keywords));
    $img = 'default.png';
    $status = 2; // Active status
    $dateTime = date('Y-m-d H:i:s');
    
    // Insert into database - NOTE: Database columns are still 'mrp' and 'total_piece'
    $query = "INSERT INTO `".$tblPrefix."products` 
              (`cat_id`, `sku`, `name`, `img`, `mrp`, `total_piece`, `keywords`, `date_time`, `status`) 
              VALUES ($catId, '$sku', '$name', '$img', $mrp, $totalPiece, '$keywords', '$dateTime', $status)";
    
    if (mysqli_query($conn, $query)) {
        $successCount++;
    } else {
        $errors[] = "Row $actualRow: Database error - " . mysqli_error($conn);
        $errorCount++;
    }
}

// Set success message
if ($successCount > 0 && $errorCount === 0) {
    $_SESSION['toast']['type'] = "success";
    $_SESSION['toast']['msg'] = "Successfully imported $successCount products.";
} elseif ($successCount > 0 && $errorCount > 0) {
    $_SESSION['toast']['type'] = "warning";
    $_SESSION['toast']['msg'] = "Imported $successCount products. $errorCount failed. First error: " . (isset($errors[0]) ? $errors[0] : 'Unknown error');
} else {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Import failed. " . (isset($errors[0]) ? $errors[0] : 'Unknown error');
}

header('Location: ../products.php');
exit();
?>
