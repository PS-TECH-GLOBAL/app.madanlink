<?php
require_once 'config.php';

// Check if file was uploaded
if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Please select a valid CSV file.";
    header('Location: ../categories.php');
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
    header('Location: ../categories.php');
    exit();
}

// Validate file size (5MB max)
if ($fileSize > 5 * 1024 * 1024) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "File size exceeds 5MB limit.";
    header('Location: ../categories.php');
    exit();
}

// Read CSV file
$csvData = ps_parse_csv_lines(file($fileTmpName));

// Check if file is not empty
if (count($csvData) < 2) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "CSV file is empty or has no data rows.";
    header('Location: ../categories.php');
    exit();
}

// Get headers (first row)
$headers = array_map('trim', array_map('strtolower', $csvData[0]));

// Validate required columns
$requiredColumns = ['name', 'keywords'];
$missingColumns = array_diff($requiredColumns, $headers);

if (!empty($missingColumns)) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Missing required columns: " . implode(', ', $missingColumns);
    header('Location: ../categories.php');
    exit();
}

// Get column indexes
$nameIndex = array_search('name', $headers);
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
    
    // Get values
    $name = isset($row[$nameIndex]) ? trim($row[$nameIndex]) : '';
    $keywords = isset($row[$keywordsIndex]) ? trim($row[$keywordsIndex]) : '';
    
    // Validate required field
    if (empty($name)) {
        $errors[] = "Row $actualRow: Name is required";
        $errorCount++;
        continue;
    }
    
    // Sanitize inputs
    $name = mysqli_real_escape_string($conn, ps_secure_string($name));
    $keywords = mysqli_real_escape_string($conn, ps_secure_string($keywords));
    $img = 'default.png';
    $status = 2; // Active status
    
    // Insert into database
    $query = "INSERT INTO `".$tblPrefix."category` (`name`, `img`, `keywords`, `status`) 
              VALUES ('$name', '$img', '$keywords', $status)";
    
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
    $_SESSION['toast']['msg'] = "Successfully imported $successCount categories.";
} elseif ($successCount > 0 && $errorCount > 0) {
    $_SESSION['toast']['type'] = "warning";
    $_SESSION['toast']['msg'] = "Imported $successCount categories. $errorCount failed. Errors: " . implode('; ', array_slice($errors, 0, 3));
} else {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Import failed. Errors: " . implode('; ', array_slice($errors, 0, 3));
}

header('Location: ../categories.php');
exit();
?>
