<?php
require 'config/db.php';

$queries = [
    // 1. Add sort_order to budget_categories
    "ALTER TABLE budget_categories ADD COLUMN IF NOT EXISTS sort_order INT NOT NULL DEFAULT 0;",
    
    // 2. Add actual_amount to project_installments
    "ALTER TABLE project_installments ADD COLUMN IF NOT EXISTS actual_amount DECIMAL(15,2) DEFAULT 0.00 AFTER amount;",
    
    // 3. Add period_id to transactions
    "ALTER TABLE transactions ADD COLUMN IF NOT EXISTS period_id INT NULL AFTER project_id;"
];

foreach ($queries as $sql) {
    echo "Executing: $sql\n";
    if ($conn->query($sql)) {
        echo "Success\n";
    } else {
        echo "Error: " . $conn->error . "\n";
    }
}
echo "Migration complete.";
?>
