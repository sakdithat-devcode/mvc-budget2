<?php
require_once __DIR__ . '/config/db.php';

// 1. Create notifications table
$sql_notifications = "CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

if ($conn->query($sql_notifications)) {
    echo "Table notifications created successfully.\n";
} else {
    echo "Error creating notifications table: " . $conn->error . "\n";
}

// 2. Add rejection_reason to transactions
$sql_check_column = "SHOW COLUMNS FROM `transactions` LIKE 'rejection_reason'";
$res_check = $conn->query($sql_check_column);

if ($res_check && $res_check->num_rows == 0) {
    $sql_alter = "ALTER TABLE `transactions` ADD `rejection_reason` TEXT NULL AFTER `remark`";
    if ($conn->query($sql_alter)) {
        echo "Column rejection_reason added to transactions.\n";
    } else {
        echo "Error adding column: " . $conn->error . "\n";
    }
} else {
    echo "Column rejection_reason already exists.\n";
}

echo "Database updates completed.\n";
?>
