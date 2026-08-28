<?php
require 'config/db.php';
$res = $conn->query('SELECT id, actual_funding_source_id, status, is_finance_paid, amount, actual_amount, transaction_type FROM transactions');
$rows = [];
if($res){
    while($row = $res->fetch_assoc()){
        $rows[] = $row;
    }
}
echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
