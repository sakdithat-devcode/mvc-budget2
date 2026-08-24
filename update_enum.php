<?php
require_once __DIR__ . '/config/db.php';

$sql = "ALTER TABLE `transactions` MODIFY COLUMN `transaction_type` ENUM('purchase', 'borrow', 'borrow_trip', 'borrow_project') NOT NULL";
if ($conn->query($sql)) {
    echo "Enum updated.\n";
} else {
    echo "Error: " . $conn->error . "\n";
}
?>
