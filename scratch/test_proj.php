<?php
require_once __DIR__ . '/../config/db.php';
$res = $conn->query('SELECT SUM(allocated_amount) as total FROM projects');
print_r($res->fetch_assoc());
$res2 = $conn->query('SELECT funding_source_id, SUM(allocated_amount) as total FROM projects GROUP BY funding_source_id');
while ($row = $res2->fetch_assoc()) {
    print_r($row);
}
