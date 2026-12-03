<?php
require_once 'config.php';

// Check if file was uploaded
if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Please select a valid CSV file.";
    header('Location: ../customers.php');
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
    header('Location: ../customers.php');
    exit();
}

// Validate file size (5MB max)
if ($fileSize > 5 * 1024 * 1024) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "File size exceeds 5MB limit.";
    header('Location: ../customers.php');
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
    header('Location: ../customers.php');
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

// Validate required columns
$requiredColumns = ['name'];
$missingColumns = [];

foreach ($requiredColumns as $required) {
    if (!in_array($required, $headers)) {
        $missingColumns[] = $required;
    }
}

if (!empty($missingColumns)) {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Missing columns: " . implode(', ', $missingColumns) . ". Found: [$headersFound]. First row must contain at least: name (phone number is optional)";
    header('Location: ../customers.php');
    exit();
}

// Get column indexes
$nameIndex = array_search('name', $headers);
$phoneIndex = array_search('phone number', $headers);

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
    $name = isset($row[$nameIndex]) ? trim($row[$nameIndex] ?? '') : '';
    $phone = isset($row[$phoneIndex]) ? trim($row[$phoneIndex] ?? '') : '';

    // Validate required fields
    if (empty($name)) {
        $errors[] = "Row $actualRow: Name is required";
        $errorCount++;
        continue;
    }

    // Sanitize inputs
    $name = mysqli_real_escape_string($conn, ps_secure_string($name));
    $phoneSql = ps_nullable_phone_sql($phone);
    $status = 2; // Active status
    $dateTime = date('Y-m-d H:i:s');

    // Insert into database
    $query = "INSERT INTO `".$tblPrefix."customers` (`name`, `phone`, `date_time`, `status`)
              VALUES ('$name', $phoneSql, '$dateTime', $status)";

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
    $_SESSION['toast']['msg'] = "Successfully imported $successCount customers.";
} elseif ($successCount > 0 && $errorCount > 0) {
    $_SESSION['toast']['type'] = "warning";
    $_SESSION['toast']['msg'] = "Imported $successCount customers. $errorCount failed. First error: " . (isset($errors[0]) ? $errors[0] : 'Unknown error');
} else {
    $_SESSION['toast']['type'] = "error";
    $_SESSION['toast']['msg'] = "Import failed. " . (isset($errors[0]) ? $errors[0] : 'Unknown error');
}

header('Location: ../customers.php');
exit();
?>
