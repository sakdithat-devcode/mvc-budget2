<?php
require_once __DIR__ . '/config/db.php';
$sql = "SELECT id, name, allocated_amount, actual_amount FROM projects;";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
