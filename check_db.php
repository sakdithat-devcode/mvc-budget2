<?php
require_once __DIR__ . '/config/db.php';
$sql = "SELECT id, transaction_type, amount, actual_amount, is_finance_paid, status, project_id FROM transactions;";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
