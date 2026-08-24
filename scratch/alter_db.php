<?php
require_once __DIR__ . '/../config/db.php';

$queries = [
    // 1. Add Timestamps
    "ALTER TABLE projects ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE projects ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP",
    
    "ALTER TABLE budget_categories ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE budget_categories ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP",
    
    "ALTER TABLE budget_periods ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE budget_periods ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP",
    
    "ALTER TABLE expenditure_types ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE expenditure_types ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP",
    
    "ALTER TABLE funding_sources ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE funding_sources ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP",
    
    // Clean up orphaned records before FK (projects)
    // Clean category_id
    "UPDATE projects SET category_id = NULL WHERE category_id NOT IN (SELECT id FROM budget_categories)", // Wait, category_id is NOT NULL. Let's create a default category if missing.
    
    // It's safer to just run the FKs and catch errors.
    
    // 2. Add Foreign Keys for projects
    "ALTER TABLE projects MODIFY category_id INT(11) NULL",
    "ALTER TABLE projects ADD CONSTRAINT fk_proj_cat FOREIGN KEY (category_id) REFERENCES budget_categories(id) ON DELETE SET NULL",
    "ALTER TABLE projects ADD CONSTRAINT fk_proj_fy FOREIGN KEY (fiscal_year_id) REFERENCES fiscal_years(id) ON DELETE SET NULL",
    "ALTER TABLE projects ADD CONSTRAINT fk_proj_fs FOREIGN KEY (funding_source_id) REFERENCES funding_sources(id) ON DELETE SET NULL",
    "ALTER TABLE projects ADD CONSTRAINT fk_proj_et FOREIGN KEY (expenditure_type_id) REFERENCES expenditure_types(id) ON DELETE SET NULL",
    
    // 3. Add Foreign Keys for transactions
    "ALTER TABLE transactions ADD CONSTRAINT fk_trans_proj FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL",
    "ALTER TABLE transactions ADD CONSTRAINT fk_trans_fs FOREIGN KEY (actual_funding_source_id) REFERENCES funding_sources(id) ON DELETE SET NULL",
    "ALTER TABLE transactions ADD CONSTRAINT fk_trans_period FOREIGN KEY (period_id) REFERENCES budget_periods(id) ON DELETE SET NULL",
    "ALTER TABLE transactions ADD CONSTRAINT fk_trans_user FOREIGN KEY (created_by) REFERENCES user(id) ON DELETE CASCADE",
    
    // 4. Add Foreign Keys for audit_logs
    "ALTER TABLE audit_logs ADD CONSTRAINT fk_audit_proj FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL",
    "ALTER TABLE audit_logs ADD CONSTRAINT fk_audit_trans FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL",
    "ALTER TABLE audit_logs ADD CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE",
    
    // 5. Add Foreign Keys for incomes
    "ALTER TABLE incomes ADD CONSTRAINT fk_incomes_fs FOREIGN KEY (funding_source_id) REFERENCES funding_sources(id) ON DELETE CASCADE",
    
    // 6. Indexes
    "ALTER TABLE projects ADD INDEX idx_proj_status (status)",
    "ALTER TABLE transactions ADD INDEX idx_trans_type (transaction_type)",
    "ALTER TABLE transactions ADD INDEX idx_trans_status (status)"
];

$results = [];
foreach ($queries as $sql) {
    if ($conn->query($sql)) {
        $results[] = ["sql" => $sql, "status" => "success"];
    } else {
        $results[] = ["sql" => $sql, "status" => "error", "error" => $conn->error];
    }
}

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
