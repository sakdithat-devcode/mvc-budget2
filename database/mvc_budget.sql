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
 budget_scope ENUM('estimated','actual','income') NOT NULL DEFAULT 'actual',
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
 budget_scope ENUM('estimated','actual','income') NOT NULL DEFAULT 'actual',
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
 execution_status ENUM('not_started','in_progress','completed','cancelled') NOT NULL DEFAULT 'not_started',
 execution_percent INT NOT NULL DEFAULT 0,
 execution_note TEXT NULL,
 execution_updated_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_project_year (fiscal_year_id,is_deleted,status),
 CONSTRAINT fk_project_category FOREIGN KEY(category_id) REFERENCES budget_categories(id),
 CONSTRAINT fk_project_source FOREIGN KEY(funding_source_id) REFERENCES funding_sources(id),
 CONSTRAINT fk_project_year FOREIGN KEY(fiscal_year_id) REFERENCES fiscal_years(id),
 CONSTRAINT fk_project_parent FOREIGN KEY(parent_id) REFERENCES projects(id),
 CONSTRAINT chk_project_money CHECK(estimated_amount >= 0 AND allocated_amount >= 0 AND actual_amount >= 0 AND actual_amount <= allocated_amount),
 CONSTRAINT chk_project_scope CHECK((budget_scope='estimated' AND allocated_amount=0 AND actual_amount=0) OR (budget_scope IN('actual','income') AND estimated_amount=0)),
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
 receipt_token VARCHAR(64) NULL UNIQUE,
 receipt_reference VARCHAR(100) NULL,
 UNIQUE KEY uq_income_reference(fiscal_year_id,funding_source_id,receipt_reference),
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
 income_id INT NULL UNIQUE,
 amount_type ENUM('estimated','actual','income') NOT NULL,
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
CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY,details LONGTEXT NULL,applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS operation_requests (
 id INT AUTO_INCREMENT PRIMARY KEY,
 project_id INT NOT NULL,
 fiscal_year_id INT NOT NULL,
 route ENUM('direct','procurement') NOT NULL,
 title VARCHAR(255) NOT NULL,
 amount DECIMAL(15,2) NOT NULL,
 reserved_amount DECIMAL(15,2) NOT NULL,
 accepted_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
 delivery_final TINYINT(1) NOT NULL DEFAULT 0,
 stage VARCHAR(40) NOT NULL,
 owner_role ENUM('plan','supply','finance') NULL,
 responsible_user_id INT NULL,
 due_date DATE NOT NULL,
 version INT NOT NULL DEFAULT 1,
 command_token VARCHAR(64) NOT NULL UNIQUE,
 created_by INT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_operation_queue(fiscal_year_id,owner_role,stage),
 FOREIGN KEY(project_id) REFERENCES projects(id),
 FOREIGN KEY(fiscal_year_id) REFERENCES fiscal_years(id),
 FOREIGN KEY(created_by) REFERENCES user(id),
 FOREIGN KEY(responsible_user_id) REFERENCES user(id),
 CHECK(amount>0 AND reserved_amount>=0 AND accepted_amount>=0 AND accepted_amount<=amount)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS operation_events (
 id INT AUTO_INCREMENT PRIMARY KEY,
 request_id INT NOT NULL,
 stage VARCHAR(40) NOT NULL,
 message TEXT NOT NULL,
 reference_no VARCHAR(100) NULL,
 attachment_file VARCHAR(255) NULL,
 actor_id INT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(request_id) REFERENCES operation_requests(id),
 FOREIGN KEY(actor_id) REFERENCES user(id),
 KEY idx_event_request(request_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS operation_deliveries (
 id INT AUTO_INCREMENT PRIMARY KEY,
 request_id INT NOT NULL,
 amount DECIMAL(15,2) NOT NULL,
 reference_no VARCHAR(100) NOT NULL,
 actor_id INT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_delivery(request_id,reference_no),
 FOREIGN KEY(request_id) REFERENCES operation_requests(id),
 FOREIGN KEY(actor_id) REFERENCES user(id),
 CHECK(amount>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS operation_payments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 fiscal_year_id INT NOT NULL,
 funding_source_id INT NOT NULL,
 UNIQUE KEY uq_payment_global(fiscal_year_id,funding_source_id,reference_no),
 request_id INT NOT NULL,
 amount DECIMAL(15,2) NOT NULL,
 reference_no VARCHAR(100) NOT NULL,
 paid_date DATE NOT NULL,
 command_token VARCHAR(64) NOT NULL UNIQUE,
 actor_id INT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_payment(request_id,reference_no),
 FOREIGN KEY(request_id) REFERENCES operation_requests(id),
 FOREIGN KEY(actor_id) REFERENCES user(id),
 CHECK(amount>0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET NAMES utf8mb4;
INSERT IGNORE INTO funding_sources(id,name) VALUES (1,'เงินอุดหนุน'),(2,'เงินรายได้สถานศึกษา'),(3,'เงินอื่น ๆ');
INSERT IGNORE INTO budget_categories(id,name,icon,sort_order) VALUES (1,'งบบุคลากร','bi-people',1),(2,'งบดำเนินงาน','bi-gear',2),(3,'งบลงทุน','bi-building',3),(4,'งบเงินอุดหนุน','bi-bank',4),(5,'งบรายจ่ายอื่น','bi-wallet2',5);
INSERT IGNORE INTO budget_periods(id,name,order_num) VALUES (1,'ไตรมาส 1',1),(2,'ไตรมาส 2',2),(3,'ไตรมาส 3',3),(4,'ไตรมาส 4',4);
-- ปีงบประมาณไทยเริ่มเดือนตุลาคม
INSERT INTO fiscal_years(year_name,is_active) SELECT YEAR(CURDATE()) + 543 + IF(MONTH(CURDATE()) >= 10,1,0),1 WHERE NOT EXISTS (SELECT 1 FROM fiscal_years);
INSERT IGNORE INTO system_settings(setting_key,setting_value) VALUES ('system_name','MVC BUDGET PRO'),('primary_color','#3b82f6'),('allow_borrow','1');
INSERT IGNORE INTO system_settings(setting_key,setting_value) SELECT 'current_fiscal_year',CAST(year_name AS CHAR) FROM fiscal_years WHERE is_active=1;
INSERT IGNORE INTO budget_categories(id,name,icon,sort_order,budget_scope) VALUES (6,'งบบุคลากร','bi-people',1,'estimated'),(7,'งบดำเนินงาน','bi-gear',2,'estimated'),(8,'งบลงทุน','bi-building',3,'estimated'),(9,'งบเงินอุดหนุน','bi-bank',4,'estimated'),(10,'งบรายจ่ายอื่น','bi-wallet2',5,'estimated');
INSERT IGNORE INTO schema_migrations(version,details) VALUES ('budget_scopes_v1','Fresh install: independent estimated and actual workspaces');

INSERT IGNORE INTO budget_categories(id,name,icon,sort_order,budget_scope) VALUES (11,'งบบุคลากร','bi-people',1,'income'),(12,'งบดำเนินงาน','bi-gear',2,'income'),(13,'งบลงทุน','bi-building',3,'income'),(14,'งบเงินอุดหนุน','bi-bank',4,'income'),(15,'งบรายจ่ายอื่น','bi-wallet2',5,'income');
INSERT IGNORE INTO schema_migrations(version,details) VALUES ('workflows_v2','Fresh install: independent income and operation tracking');
