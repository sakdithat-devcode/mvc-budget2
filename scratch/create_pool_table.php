<?php
require 'c:/xampp/htdocs/mvc-budget/config/db.php';

$sql = "CREATE TABLE IF NOT EXISTS global_budget_pool (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    fiscal_year_id INT(11) NOT NULL,
    amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    remark VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT(11) DEFAULT NULL,
    FOREIGN KEY (fiscal_year_id) REFERENCES fiscal_years(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES user(id) ON DELETE SET NULL
)";

if ($conn->query($sql) === TRUE) {
    echo "Table global_budget_pool created successfully.\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}
?>
