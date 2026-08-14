<?php
require 'config/db.php';

try {
    $pdo = getDbConnection();
    
    // Create quarter_budgets table
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS `quarter_budgets` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `category_id` int(11) NOT NULL,
      `quarter` enum('Q1','Q2','Q3','Q4') NOT NULL,
      `estimated_budget` decimal(15,2) DEFAULT 0.00,
      `actual_budget` decimal(15,2) DEFAULT 0.00,
      `spent_budget` decimal(15,2) DEFAULT 0.00,
      `notes` text,
      PRIMARY KEY (`id`),
      KEY `category_id` (`category_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Create project_quarter_budgets table
    $pdo->exec("
    CREATE TABLE IF NOT EXISTS `project_quarter_budgets` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `project_id` int(11) NOT NULL,
      `quarter` enum('Q1','Q2','Q3','Q4') NOT NULL,
      `estimated_budget` decimal(15,2) DEFAULT 0.00,
      `actual_budget` decimal(15,2) DEFAULT 0.00,
      `spent_budget` decimal(15,2) DEFAULT 0.00,
      `status` enum('planning','approved','executing','completed') DEFAULT 'planning',
      PRIMARY KEY (`id`),
      KEY `project_id` (`project_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Add status column to categories if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE `categories` ADD COLUMN `status` enum('active','inactive') DEFAULT 'active'");
    } catch (Exception $e) {
        // Column might already exist
    }
    
    // Add columns to projects if they don't exist
    try {
        $pdo->exec("ALTER TABLE `projects` ADD COLUMN `status` enum('planning','approved','executing','completed','closed') DEFAULT 'planning'");
    } catch (Exception $e) {
        // Column might already exist
    }
    
    try {
        $pdo->exec("ALTER TABLE `projects` ADD COLUMN `description` text");
    } catch (Exception $e) {
        // Column might already exist
    }
    
    echo "✅ Database migration completed successfully!";
    
} catch (Exception $e) {
    echo "❌ Database migration error: " . $e->getMessage();
}
?>
