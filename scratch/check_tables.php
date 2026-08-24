<?php
require 'c:/xampp/htdocs/mvc-budget/config/db.php';
$res = $conn->query('SHOW COLUMNS FROM incomes');
while($r = $res->fetch_assoc()) {
    echo $r['Field'] . " - " . $r['Type'] . "\n";
}
?>
