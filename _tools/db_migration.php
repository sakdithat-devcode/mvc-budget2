<?php
// db_migration.php
require_once __DIR__ . '/config/db.php';

echo "Starting Database Migration...\n";

// 1. Add 'icon' to budget_categories
$checkCol = $conn->query("SHOW COLUMNS FROM budget_categories LIKE 'icon'");
if ($checkCol->num_rows == 0) {
    $conn->query("ALTER TABLE budget_categories ADD COLUMN icon VARCHAR(50) DEFAULT 'bi-folder' AFTER name");
    echo "Added 'icon' column to budget_categories.\n";
} else {
    echo "Column 'icon' already exists.\n";
}

// 2. Create budget_periods table
$sqlPeriods = "
CREATE TABLE IF NOT EXISTS budget_periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    order_num INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') DEFAULT 'active'
);
";
if ($conn->query($sqlPeriods)) {
    echo "Table 'budget_periods' created or exists.\n";
} else {
    echo "Error creating budget_periods: " . $conn->error . "\n";
}

// Check if periods are empty, if so, seed 4 default periods
$res = $conn->query("SELECT COUNT(*) as count FROM budget_periods");
$row = $res->fetch_assoc();
if ($row['count'] == 0) {
    $conn->query("INSERT INTO budget_periods (name, order_num) VALUES ('งวดที่ 1', 1), ('งวดที่ 2', 2), ('งวดที่ 3', 3), ('งวดที่ 4', 4)");
    echo "Seeded 4 default periods.\n";
}

// 3. Create project_installments table
$sqlInstallments = "
CREATE TABLE IF NOT EXISTS project_installments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    period_id INT NOT NULL,
    amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (period_id) REFERENCES budget_periods(id) ON DELETE CASCADE,
    UNIQUE KEY project_period_unique (project_id, period_id)
);
";
if ($conn->query($sqlInstallments)) {
    echo "Table 'project_installments' created or exists.\n";
} else {
    echo "Error creating project_installments: " . $conn->error . "\n";
}

// 4. Backfill existing projects estimated_amount into 'งวดที่ 1' if not exists
$projects = $conn->query("SELECT id, estimated_amount FROM projects");
$period1 = $conn->query("SELECT id FROM budget_periods WHERE name = 'งวดที่ 1' LIMIT 1")->fetch_assoc();
if ($period1 && $projects) {
    $pId = $period1['id'];
    while ($p = $projects->fetch_assoc()) {
        $projId = $p['id'];
        $amt = $p['estimated_amount'];
        $check = $conn->query("SELECT id FROM project_installments WHERE project_id = $projId AND period_id = $pId");
        if ($check->num_rows == 0 && $amt > 0) {
            $conn->query("INSERT INTO project_installments (project_id, period_id, amount) VALUES ($projId, $pId, $amt)");
        }
    }
    echo "Backfilled estimated_amount to งวดที่ 1.\n";
}

echo "Migration Complete.\n";
?>
