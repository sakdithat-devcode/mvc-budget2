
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
