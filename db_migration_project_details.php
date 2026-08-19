<?php
require_once __DIR__ . '/config/db.php';

echo "Starting Database Migration for Project Details...\n";

// 1. Create funding_sources table
$sqlFundingSources = "
CREATE TABLE IF NOT EXISTS funding_sources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);
";
if ($conn->query($sqlFundingSources)) {
    echo "Table 'funding_sources' created or exists.\n";
} else {
    echo "Error creating funding_sources: " . $conn->error . "\n";
}

// Seed funding_sources if empty
$resFs = $conn->query("SELECT COUNT(*) as count FROM funding_sources");
$rowFs = $resFs->fetch_assoc();
if ($rowFs['count'] == 0) {
    $conn->query("INSERT INTO funding_sources (name) VALUES ('เงินอุดหนุน'), ('เงินรายได้สถานศึกษา'), ('งบลงทุน'), ('เงินบริจาค'), ('อื่นๆ')");
    echo "Seeded default funding sources.\n";
}

// 2. Create expenditure_types table
$sqlExpenditureTypes = "
CREATE TABLE IF NOT EXISTS expenditure_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);
";
if ($conn->query($sqlExpenditureTypes)) {
    echo "Table 'expenditure_types' created or exists.\n";
} else {
    echo "Error creating expenditure_types: " . $conn->error . "\n";
}

// Seed expenditure_types if empty
$resEt = $conn->query("SELECT COUNT(*) as count FROM expenditure_types");
$rowEt = $resEt->fetch_assoc();
if ($rowEt['count'] == 0) {
    $conn->query("INSERT INTO expenditure_types (name) VALUES ('งบบุคลากร'), ('งบดำเนินงาน'), ('งบลงทุน'), ('งบเงินอุดหนุน'), ('งบรายจ่ายอื่น')");
    echo "Seeded default expenditure types.\n";
}

// 3. Alter projects table to add new columns
$columnsToAdd = [
    'funding_source_id' => 'INT NULL AFTER category_id',
    'other_funding_source' => 'VARCHAR(255) NULL AFTER funding_source_id',
    'expenditure_type_id' => 'INT NULL AFTER other_funding_source',
    'quantitative_kpi' => 'VARCHAR(255) NULL AFTER expenditure_type_id',
    'qualitative_kpi' => 'VARCHAR(255) NULL AFTER quantitative_kpi'
];

foreach ($columnsToAdd as $colName => $colDef) {
    $checkCol = $conn->query("SHOW COLUMNS FROM projects LIKE '$colName'");
    if ($checkCol->num_rows == 0) {
        $conn->query("ALTER TABLE projects ADD COLUMN $colName $colDef");
        echo "Added '$colName' column to projects.\n";
    } else {
        echo "Column '$colName' already exists in projects.\n";
    }
}

echo "Migration Complete.\n";
?>
