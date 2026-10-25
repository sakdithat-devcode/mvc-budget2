-- Fresh installation: select/import only into a new database.
CREATE DATABASE IF NOT EXISTS mvc_budget CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mvc_budget;
-- โครงสร้างสำหรับติดตั้งใหม่: ไม่มี DROP/TRUNCATE และไม่เขียนทับข้อมูลเดิม
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS fiscal_years (
 id INT AUTO_INCREMENT PRIMARY KEY,
 year_name SMALLINT UNSIGNED NOT NULL UNIQUE,
 is_active TINYINT(1) NOT NULL DEFAULT 0,
 is_closed TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 active_slot TINYINT GENERATED ALWAYS AS (CASE WHEN is_active = 1 THEN 1 ELSE NULL END) STORED,
 UNIQUE KEY uq_active_year (active_slot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `user` (
 id INT AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(100) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 role ENUM('admin','director','plan','supply','finance') NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 is_deleted TINYINT(1) NOT NULL DEFAULT 0,
 profile_pic VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS system_settings (
 setting_key VARCHAR(100) PRIMARY KEY,
 setting_value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS funding_sources (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS budget_categories (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(255) NOT NULL,
 icon VARCHAR(80) NOT NULL DEFAULT 'bi-folder',
 sort_order INT NOT NULL DEFAULT 0,
 is_deleted TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS budget_periods (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(255) NOT NULL,
 order_num INT NOT NULL DEFAULT 0,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS projects (
 id INT AUTO_INCREMENT PRIMARY KEY,
 category_id INT NOT NULL,
 name VARCHAR(255) NOT NULL,
 estimated_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
 allocated_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
 actual_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
 status ENUM('active','inactive','deleted') NOT NULL DEFAULT 'active',
 is_deleted TINYINT(1) NOT NULL DEFAULT 0,
 funding_source_id INT NULL,
 other_funding_source VARCHAR(255) NULL,
 fiscal_year_id INT NOT NULL,
 parent_id INT NULL,
 start_date DATE NULL,
 end_date DATE NULL,
 attachment_file VARCHAR(255) NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_project_year (fiscal_year_id,is_deleted,status),
 CONSTRAINT fk_project_category FOREIGN KEY(category_id) REFERENCES budget_categories(id),
 CONSTRAINT fk_project_source FOREIGN KEY(funding_source_id) REFERENCES funding_sources(id),
 CONSTRAINT fk_project_year FOREIGN KEY(fiscal_year_id) REFERENCES fiscal_years(id),
 CONSTRAINT fk_project_parent FOREIGN KEY(parent_id) REFERENCES projects(id),
 CONSTRAINT chk_project_money CHECK(estimated_amount >= 0 AND allocated_amount >= 0 AND actual_amount >= 0 AND actual_amount <= allocated_amount),
 CONSTRAINT chk_project_dates CHECK(end_date IS NULL OR start_date IS NULL OR end_date >= start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS project_installments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 project_id INT NOT NULL,
 period_id INT NOT NULL,
 amount DECIMAL(15,2) NOT NULL DEFAULT 0,
 actual_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
 UNIQUE KEY uq_project_period(project_id,period_id),
 CONSTRAINT fk_installment_project FOREIGN KEY(project_id) REFERENCES projects(id),
 CONSTRAINT fk_installment_period FOREIGN KEY(period_id) REFERENCES budget_periods(id),
 CONSTRAINT chk_installment_money CHECK(amount >= 0 AND actual_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS transactions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 project_id INT NULL,
 created_by INT NOT NULL,
 fiscal_year_id INT NOT NULL,
 transaction_type ENUM('purchase','borrow','borrow_trip','borrow_project') NOT NULL,
 amount DECIMAL(15,2) NOT NULL,
 actual_amount DECIMAL(15,2) NULL,
 budget_reserved_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
 status ENUM('pending_supply','pending_plan','pending_plan_clear','pending_finance','completed','rejected') NOT NULL DEFAULT 'pending_plan',
 current_assignee ENUM('plan','supply','finance') NULL,
 remark TEXT NOT NULL,
 actual_funding_source_id INT NULL,
 is_finance_paid TINYINT(1) NOT NULL DEFAULT 0,
 is_deleted TINYINT(1) NOT NULL DEFAULT 0,
 rejection_reason TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_transaction_workflow(fiscal_year_id,is_deleted,status,current_assignee),
 KEY idx_transaction_type(fiscal_year_id,transaction_type),
 CONSTRAINT fk_transaction_project FOREIGN KEY(project_id) REFERENCES projects(id),
 CONSTRAINT fk_transaction_user FOREIGN KEY(created_by) REFERENCES `user`(id),
 CONSTRAINT fk_transaction_year FOREIGN KEY(fiscal_year_id) REFERENCES fiscal_years(id),
 CONSTRAINT fk_transaction_source FOREIGN KEY(actual_funding_source_id) REFERENCES funding_sources(id),
 CONSTRAINT chk_transaction_money CHECK(amount > 0 AND (actual_amount IS NULL OR actual_amount >= 0) AND budget_reserved_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS incomes (
 id INT AUTO_INCREMENT PRIMARY KEY,
 funding_source_id INT NOT NULL,
 description VARCHAR(255) NOT NULL,
 amount DECIMAL(15,2) NOT NULL,
 date_received DATE NOT NULL,
 fiscal_year_id INT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_income_year(fiscal_year_id,funding_source_id,date_received),
 CONSTRAINT fk_income_source FOREIGN KEY(funding_source_id) REFERENCES funding_sources(id),
 CONSTRAINT fk_income_year FOREIGN KEY(fiscal_year_id) REFERENCES fiscal_years(id),
 CONSTRAINT chk_income_amount CHECK(amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS central_fund_transactions (
 id INT AUTO_INCREMENT PRIMARY KEY,
 fiscal_year_id INT NOT NULL,
 funding_source_id INT NOT NULL,
 amount_type ENUM('estimated','actual') NOT NULL,
 transaction_type ENUM('add','allocate','return','initial') NOT NULL,
 amount DECIMAL(15,2) NOT NULL,
 description VARCHAR(255) NOT NULL,
 project_id INT NULL,
 created_by INT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_central_year(fiscal_year_id,funding_source_id,amount_type),
 CONSTRAINT fk_central_year FOREIGN KEY(fiscal_year_id) REFERENCES fiscal_years(id),
 CONSTRAINT fk_central_source FOREIGN KEY(funding_source_id) REFERENCES funding_sources(id),
 CONSTRAINT fk_central_project FOREIGN KEY(project_id) REFERENCES projects(id),
 CONSTRAINT fk_central_user FOREIGN KEY(created_by) REFERENCES `user`(id),
 CONSTRAINT chk_central_amount CHECK(amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS audit_logs (
 id INT AUTO_INCREMENT PRIMARY KEY,
 transaction_id INT NULL,
 project_id INT NULL,
 user_id INT NOT NULL,
 action TEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_audit_created(created_at),
 CONSTRAINT fk_audit_transaction FOREIGN KEY(transaction_id) REFERENCES transactions(id),
 CONSTRAINT fk_audit_project FOREIGN KEY(project_id) REFERENCES projects(id),
 CONSTRAINT fk_audit_user FOREIGN KEY(user_id) REFERENCES `user`(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS notifications (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NULL,
 fiscal_year_id INT NULL,
 role VARCHAR(20) NULL,
 title VARCHAR(255) NOT NULL,
 message TEXT NOT NULL,
 link VARCHAR(500) NULL,
 is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_notification_role(fiscal_year_id,role,is_read),
 CONSTRAINT fk_notification_user FOREIGN KEY(user_id) REFERENCES `user`(id),
 CONSTRAINT fk_notification_year FOREIGN KEY(fiscal_year_id) REFERENCES fiscal_years(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS notification_reads (
 notification_id INT NOT NULL,
 user_id INT NOT NULL,
 read_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(notification_id,user_id),
 CONSTRAINT fk_read_notification FOREIGN KEY(notification_id) REFERENCES notifications(id),
 CONSTRAINT fk_read_user FOREIGN KEY(user_id) REFERENCES `user`(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS user_settings (
 user_id INT PRIMARY KEY,
 font ENUM('sarabun','prompt','kanit') NOT NULL DEFAULT 'sarabun',
 theme ENUM('light','dark') NOT NULL DEFAULT 'light',
 language ENUM('th','en') NOT NULL DEFAULT 'th',
 notif_email TINYINT(1) NOT NULL DEFAULT 0,
 notif_system TINYINT(1) NOT NULL DEFAULT 1,
 CONSTRAINT fk_settings_user FOREIGN KEY(user_id) REFERENCES `user`(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET NAMES utf8mb4;
INSERT IGNORE INTO funding_sources(id,name) VALUES (1,'เงินอุดหนุน'),(2,'เงินรายได้สถานศึกษา'),(3,'เงินอื่น ๆ');
INSERT IGNORE INTO budget_categories(id,name,icon,sort_order) VALUES (1,'งบบุคลากร','bi-people',1),(2,'งบดำเนินงาน','bi-gear',2),(3,'งบลงทุน','bi-building',3),(4,'งบเงินอุดหนุน','bi-bank',4),(5,'งบรายจ่ายอื่น','bi-wallet2',5);
INSERT IGNORE INTO budget_periods(id,name,order_num) VALUES (1,'ไตรมาส 1',1),(2,'ไตรมาส 2',2),(3,'ไตรมาส 3',3),(4,'ไตรมาส 4',4);
-- ปีงบประมาณไทยเริ่มเดือนตุลาคม
INSERT INTO fiscal_years(year_name,is_active) SELECT YEAR(CURDATE()) + 543 + IF(MONTH(CURDATE()) >= 10,1,0),1 WHERE NOT EXISTS (SELECT 1 FROM fiscal_years);
INSERT IGNORE INTO system_settings(setting_key,setting_value) VALUES ('system_name','MVC BUDGET PRO'),('primary_color','#3b82f6'),('allow_borrow','1');
INSERT IGNORE INTO system_settings(setting_key,setting_value) SELECT 'current_fiscal_year',CAST(year_name AS CHAR) FROM fiscal_years WHERE is_active=1;