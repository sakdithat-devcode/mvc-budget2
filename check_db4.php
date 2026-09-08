<?php
require_once __DIR__ . '/config/db.php';
$sql = "SELECT id, actual_funding_source_id, amount, actual_amount, is_finance_paid FROM transactions;";
$result = $conn->query($sql);
while($row = $result->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
