<?php
require_once __DIR__ . '/config/db.php';

$res = $conn->query("SELECT id, name, estimated_amount, actual_amount, status, fiscal_year_id FROM projects ORDER BY id DESC LIMIT 5");
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
?>
