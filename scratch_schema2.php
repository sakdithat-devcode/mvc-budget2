<?php
require_once __DIR__ . '/config/db.php';

$tables = ['user', 'budget_categories', 'projects', 'transactions', 'audit_logs', 'incomes'];

foreach ($tables as $table) {
    echo "--- Table: $table ---\n";
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            echo "{$row['Field']} - {$row['Type']}\n";
        }
    } else {
        echo "Table not found.\n";
    }
    echo "\n";
}
