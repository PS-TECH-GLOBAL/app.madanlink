<?php
require_once 'config.php';

// 1. Create ps_invoice_items table
$sqlItems = "CREATE TABLE IF NOT EXISTS `ps_invoice_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `pieces_per_pack` int(11) DEFAULT '0',
  `total_pieces` int(11) DEFAULT '0',
  `packets` int(11) DEFAULT '0',
  `price_per_piece` decimal(10,2) DEFAULT '0.00',
  `total_price` decimal(10,2) DEFAULT '0.00',
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sqlItems)) {
    echo "Table 'ps_invoice_items' created or already exists.<br>";
} else {
    echo "Error creating table: " . mysqli_error($conn) . "<br>";
}

// 2. Add columns to ps_invoices if they don't exist
$columnsToAdd = [
    'sub_total' => 'DECIMAL(10,2) DEFAULT 0.00',
    'discount_percent' => 'DECIMAL(5,2) DEFAULT 0.00',
    'discount_amount' => 'DECIMAL(10,2) DEFAULT 0.00',
    'grand_total' => 'DECIMAL(10,2) DEFAULT 0.00'
];

foreach ($columnsToAdd as $col => $def) {
    // Check if column exists
    $checkSql = "SHOW COLUMNS FROM `ps_invoices` LIKE '$col'";
    $result = mysqli_query($conn, $checkSql);

    if (mysqli_num_rows($result) == 0) {
        $alterSql = "ALTER TABLE `ps_invoices` ADD COLUMN `$col` $def";
        if (mysqli_query($conn, $alterSql)) {
            echo "Column '$col' added to ps_invoices.<br>";
        } else {
            echo "Error adding column '$col': " . mysqli_error($conn) . "<br>";
        }
    } else {
        echo "Column '$col' already exists in ps_invoices.<br>";
    }
}

echo "Database setup complete.";
?>