<?php
require_once __DIR__ . '/../config/db.php';

$tables_result = $conn->query("SHOW TABLES");
$tables = [];
while ($row = $tables_result->fetch_array()) {
    $tables[] = $row[0];
}

$schema = [];
foreach ($tables as $table) {
    $create_result = $conn->query("SHOW CREATE TABLE `$table`");
    $row = $create_result->fetch_assoc();
    $schema[$table] = $row['Create Table'];
}

echo json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
