<?php
require 'config/db.php';

echo "Creating central_fund_transactions table...\n";
$sql = "CREATE TABLE IF NOT EXISTS central_fund_transactions (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    fiscal_year_id INT(11) NOT NULL,
    funding_source_id INT(11) NOT NULL,
    amount_type ENUM('estimated', 'actual') NOT NULL,
    transaction_type ENUM('add', 'allocate', 'return', 'initial') NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    description VARCHAR(255) NOT NULL,
    project_id INT(11) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT(11) NULL
)";

if ($conn->query($sql) === TRUE) {
    echo "Table created successfully.\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
    exit;
}

echo "Generating initial central fund entries for existing projects...\n";

// Clear existing to avoid duplicates if run multiple times
$conn->query("TRUNCATE TABLE central_fund_transactions");

// 1. Sum up all estimated and allocated amounts across all projects grouped by fiscal_year and funding_source
$sql_sums = "
SELECT 
    fiscal_year_id,
    funding_source_id,
    SUM(estimated_amount) as total_estimated,
    SUM(allocated_amount) as total_allocated
FROM projects
WHERE status != 'deleted' AND is_deleted = 0
GROUP BY fiscal_year_id, funding_source_id
";

$res = $conn->query($sql_sums);
while ($row = $res->fetch_assoc()) {
    $fy = $row['fiscal_year_id'];
    $fs = $row['funding_source_id'];
    $est = $row['total_estimated'];
    $alloc = $row['total_allocated'];

    if ($est > 0) {
        $conn->query("INSERT INTO central_fund_transactions (fiscal_year_id, funding_source_id, amount_type, transaction_type, amount, description, created_by) 
                      VALUES ($fy, $fs, 'estimated', 'initial', $est, 'ยอดยกมาเริ่มต้น (เงินประมาณการ)', 1)");
                      
        $conn->query("INSERT INTO central_fund_transactions (fiscal_year_id, funding_source_id, amount_type, transaction_type, amount, description, created_by) 
                      VALUES ($fy, $fs, 'estimated', 'allocate', $est, 'จัดสรรเข้าโครงการเดิม', 1)");
    }
    
    if ($alloc > 0) {
        $conn->query("INSERT INTO central_fund_transactions (fiscal_year_id, funding_source_id, amount_type, transaction_type, amount, description, created_by) 
                      VALUES ($fy, $fs, 'actual', 'initial', $alloc, 'ยอดยกมาเริ่มต้น (งบจริง)', 1)");
                      
        $conn->query("INSERT INTO central_fund_transactions (fiscal_year_id, funding_source_id, amount_type, transaction_type, amount, description, created_by) 
                      VALUES ($fy, $fs, 'actual', 'allocate', $alloc, 'จัดสรรเข้าโครงการเดิม', 1)");
    }
}

echo "Migration completed successfully!\n";
