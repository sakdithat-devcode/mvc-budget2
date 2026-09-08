<?php
require_once __DIR__ . '/config/db.php';

// Fix #48 to be assigned to project 17 (เงินเดือน)
$conn->query("UPDATE transactions SET project_id = 17 WHERE id = 48");

// Recalculate actual_amount for all projects
$conn->query("UPDATE projects SET actual_amount = 0");
$sql = "SELECT project_id, SUM(IFNULL(actual_amount, amount)) as total FROM transactions WHERE status NOT IN ('rejected') AND is_deleted = 0 AND project_id IS NOT NULL GROUP BY project_id";
$res = $conn->query($sql);
while($row = $res->fetch_assoc()) {
    $pid = $row['project_id'];
    $total = $row['total'];
    $conn->query("UPDATE projects SET actual_amount = $total WHERE id = $pid");
}
echo "Fixed DB sync.";
