<?php
require_once __DIR__ . '/config/db.php';
$res = $conn->query('SELECT id, funding_source_id FROM projects WHERE id = 17;');
while($row = $res->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
