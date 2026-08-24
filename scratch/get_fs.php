<?php
require_once __DIR__ . '/../config/db.php';
$res = $conn->query("SELECT * FROM funding_sources");
while($row = $res->fetch_assoc()){
    print_r($row);
}
