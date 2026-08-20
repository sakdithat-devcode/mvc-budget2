<?php
require_once __DIR__ . '/config/db.php';

echo "Starting Database Migration for Fiscal Year Switcher...\n";

// 1. Create fiscal_years table
$sql_create_fy = "CREATE TABLE IF NOT EXISTS `fiscal_years` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `year_name` INT NOT NULL,
  `is_active` TINYINT(1) DEFAULT 0,
  UNIQUE KEY `unique_year` (`year_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";

if ($conn->query($sql_create_fy)) {
    echo "Created table 'fiscal_years' successfully.\n";
} else {
    echo "Error creating 'fiscal_years': " . $conn->error . "\n";
}

// 2. Insert default fiscal years (2567, 2568, 2569)
$years = [2567, 2568, 2569];
foreach ($years as $yr) {
    $active = ($yr == 2569) ? 1 : 0;
    $conn->query("INSERT IGNORE INTO `fiscal_years` (`year_name`, `is_active`) VALUES ($yr, $active)");
}
echo "Inserted fiscal years.\n";

// 3. Add fiscal_year_id to projects
$check_fy_id = $conn->query("SHOW COLUMNS FROM `projects` LIKE 'fiscal_year_id'");
if ($check_fy_id->num_rows == 0) {
    if ($conn->query("ALTER TABLE `projects` ADD COLUMN `fiscal_year_id` INT DEFAULT NULL AFTER `category_id`")) {
        echo "Added 'fiscal_year_id' column to 'projects'.\n";
    } else {
        echo "Error adding column: " . $conn->error . "\n";
    }
} else {
    echo "Column 'fiscal_year_id' already exists.\n";
}

// 4. Update all existing projects to fiscal year 2569
$res = $conn->query("SELECT id FROM `fiscal_years` WHERE `year_name` = 2569");
$row = $res->fetch_assoc();
$fy_69_id = $row['id'];

if ($conn->query("UPDATE `projects` SET `fiscal_year_id` = $fy_69_id WHERE `fiscal_year_id` IS NULL")) {
    echo "Updated existing projects to fiscal year 2569 (ID: $fy_69_id).\n";
} else {
    echo "Error updating projects: " . $conn->error . "\n";
}

echo "Database Migration Complete.\n";
?>
