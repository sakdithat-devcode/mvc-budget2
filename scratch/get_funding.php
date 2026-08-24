<?php
require_once __DIR__ . '/../config/db.php';
$res = $conn->query("SELECT * FROM budget_funding_sources");
while($row = $res->fetch_assoc()){
    print_r($row);
}
