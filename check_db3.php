<?php
require_once __DIR__ . '/config/db.php';
$sql = "SELECT id, amount, actual_amount, is_deleted, status, project_id FROM transactions WHERE project_id = 17 OR id = 48;";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
