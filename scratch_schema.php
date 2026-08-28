<?php
require 'config/db.php';
$res = $conn->query('SHOW TABLES');
while($row = $res->fetch_row()) {
    echo "\nTable: {$row[0]}\n";
    $cols = $conn->query("SHOW COLUMNS FROM {$row[0]}");
    while($c = $cols->fetch_assoc()) {
        echo " - {$c['Field']} ({$c['Type']})\n";
    }
}
