<?php
require_once __DIR__ . '/config/db.php';

echo "Starting Database Migration for Top-Down Budgeting...\n";

$checkCol = $conn->query("SHOW COLUMNS FROM budget_categories LIKE 'allocated_budget'");
if ($checkCol->num_rows == 0) {
    $conn->query("ALTER TABLE budget_categories ADD COLUMN allocated_budget DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER icon");
    echo "Added 'allocated_budget' column to budget_categories.\n";
    
    // Optional: Seed the allocated_budget from existing projects to prevent negative balances immediately
    $conn->query("
        UPDATE budget_categories c 
        SET allocated_budget = (
            SELECT COALESCE(SUM(estimated_amount), 0) FROM projects WHERE category_id = c.id
        )
    ");
    echo "Seeded allocated_budget with existing project sums.\n";
} else {
    echo "Column 'allocated_budget' already exists.\n";
}

echo "Migration Complete.\n";
?>
