-- Backup of deleted tables on 2026-08-25 06:14:02

CREATE TABLE `expenditure_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `expenditure_types` (`id`, `name`, `created_at`, `updated_at`) VALUES ('1', 'งบบุคลากร', '2026-08-24 10:49:02', NULL);
INSERT INTO `expenditure_types` (`id`, `name`, `created_at`, `updated_at`) VALUES ('2', 'งบดำเนินงาน', '2026-08-24 10:49:02', NULL);
INSERT INTO `expenditure_types` (`id`, `name`, `created_at`, `updated_at`) VALUES ('3', 'งบลงทุน', '2026-08-24 10:49:02', NULL);
INSERT INTO `expenditure_types` (`id`, `name`, `created_at`, `updated_at`) VALUES ('4', 'งบเงินอุดหนุน', '2026-08-24 10:49:02', NULL);
INSERT INTO `expenditure_types` (`id`, `name`, `created_at`, `updated_at`) VALUES ('5', 'งบรายจ่ายอื่น', '2026-08-24 10:49:02', NULL);

CREATE TABLE `project_allocations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remark` varchar(255) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `project_allocations_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_allocations_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `global_budget_pool` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fiscal_year_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `remark` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fiscal_year_id` (`fiscal_year_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `global_budget_pool_ibfk_1` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`) ON DELETE CASCADE,
  CONSTRAINT `global_budget_pool_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `user` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `global_budget_pool` (`id`, `fiscal_year_id`, `amount`, `remark`, `created_at`, `created_by`) VALUES ('3', '3', '1400000.00', 'เงินอุดหนุน', '2026-08-24 12:49:13', '4');
INSERT INTO `global_budget_pool` (`id`, `fiscal_year_id`, `amount`, `remark`, `created_at`, `created_by`) VALUES ('4', '3', '14900000.00', 'เงินอุดหนุน', '2026-08-24 13:33:28', '4');

