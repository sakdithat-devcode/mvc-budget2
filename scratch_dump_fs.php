<?php
require 'config/db.php';
$res = $conn->query('SELECT * FROM funding_sources');
$rows = [];
if($res){
    while($row = $res->fetch_assoc()){
        $rows[] = $row;
    }
}
echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
