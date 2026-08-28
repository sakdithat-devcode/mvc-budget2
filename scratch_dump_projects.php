<?php
require 'config/db.php';
$res = $conn->query('SELECT id, name, funding_source_id, allocated_amount, actual_amount FROM projects');
$rows = [];
while($row = $res->fetch_assoc()){
    $rows[] = $row;
}
echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
