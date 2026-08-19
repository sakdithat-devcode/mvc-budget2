<?php
require_once __DIR__ . '/config/db.php';

echo "Removing KPI columns from projects table...\n";

$columnsToRemove = ['quantitative_kpi', 'qualitative_kpi'];

foreach ($columnsToRemove as $colName) {
    $checkCol = $conn->query("SHOW COLUMNS FROM projects LIKE '$colName'");
    if ($checkCol->num_rows > 0) {
        if ($conn->query("ALTER TABLE projects DROP COLUMN $colName")) {
            echo "Dropped '$colName' column from projects.\n";
        } else {
            echo "Error dropping '$colName': " . $conn->error . "\n";
        }
    } else {
        echo "Column '$colName' does not exist in projects.\n";
    }
}

echo "Database Update Complete.\n";
?>
