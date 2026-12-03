<?php
require_once('../../../inc/config.php');

$logFile = 'debug_sort.log';
function logMsg($msg)
{
	global $logFile;
	@file_put_contents($logFile, date('Y-m-d H:i:s') . " - " . $msg . "\n", FILE_APPEND);
}

logMsg("Script called.");

if (isset($_POST['this_val']) && isset($_POST['item_ids'])) {
	$rawTable = trim((string) $_POST['this_val']);
	$allowedTables = ['category', 'products'];
	if (!in_array($rawTable, $allowedTables, true)) {
		http_response_code(400);
		echo 0;
		exit;
	}
	$tblName = $rawTable;
	$itemIdArr = $_POST['item_ids'];

	logMsg("Table: $tblName");
	logMsg("Item IDs: " . print_r($itemIdArr, true));

	// Validate input
	if (!is_array($itemIdArr) || empty($itemIdArr)) {
		logMsg("Invalid item_ids array.");
		echo 0;
		exit;
	}

	$whenThen = [];
	$ids = [];

	foreach ($itemIdArr as $index => $id) {
		$safeId = mysqli_real_escape_string($conn, ps_secure_string($id));
		if (empty($safeId))
			continue;

		// Use the array index as the new order (0, 1, 2...)
		$whenThen[] = "WHEN `id` = '$safeId' THEN $index";
		$ids[] = "'$safeId'";
	}

	if (!empty($ids)) {
		$tableName = $tblPrefix . $tblName;
		$idsList = implode(',', $ids);
		$caseSql = implode(' ', $whenThen);

		// Single atomic update
		$sql = "UPDATE `$tableName` SET `item_order` = CASE $caseSql END WHERE `id` IN ($idsList)";
		logMsg("SQL: $sql");

		if (mysqli_query($conn, $sql)) {
			logMsg("Update successful.");
			echo 1;
		} else {
			logMsg("MySQL Error: " . mysqli_error($conn));
			echo "Error: " . mysqli_error($conn);
		}
	} else {
		logMsg("No valid IDs to update.");
		echo 0;
	}
} else {
	logMsg("Missing POST data.");
}
?>