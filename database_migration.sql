-- Add Quarter Budgets table for tracking Q1, Q2, Q3, Q4 allocations
CREATE TABLE IF NOT EXISTS `quarter_budgets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_id` int(11) NOT NULL,
  `quarter` enum('Q1','Q2','Q3','Q4') NOT NULL,
  `estimated_budget` decimal(15,2) DEFAULT 0.00,
  `actual_budget` decimal(15,2) DEFAULT 0.00,
  `spent_budget` decimal(15,2) DEFAULT 0.00,
  `notes` text,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add Project Quarter Budgets table
CREATE TABLE IF NOT EXISTS `project_quarter_budgets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `quarter` enum('Q1','Q2','Q3','Q4') NOT NULL,
  `estimated_budget` decimal(15,2) DEFAULT 0.00,
  `actual_budget` decimal(15,2) DEFAULT 0.00,
  `spent_budget` decimal(15,2) DEFAULT 0.00,
  `status` enum('planning','approved','executing','completed') DEFAULT 'planning',
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add indexes for better performance
ALTER TABLE `categories` ADD COLUMN `status` enum('active','inactive') DEFAULT 'active' AFTER `total_budget`;
ALTER TABLE `projects` ADD COLUMN `status` enum('planning','approved','executing','completed','closed') DEFAULT 'planning' AFTER `allocated_budget`;
ALTER TABLE `projects` ADD COLUMN `description` text AFTER `name`;
