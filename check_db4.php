<?php
require 'config/db.php';
$res = $conn->query("SELECT SUM(actual_amount) FROM projects WHERE is_deleted = 0");
echo "Total in projects: " . $res->fetch_row()[0] . "\n";

$res2 = $conn->query("SELECT id, transaction_type, status, amount, actual_amount, project_id FROM transactions WHERE is_deleted = 0 AND status = 'completed'");
$total = 0;
while ($row = $res2->fetch_assoc()) {
    echo "ID {$row['id']}: {$row['transaction_type']} | amount {$row['amount']} | actual {$row['actual_amount']} | project {$row['project_id']}\n";
    $amt = $row['actual_amount'] ?? $row['amount'];
    $total += $amt;
}
echo "Total in completed transactions: $total\n";
