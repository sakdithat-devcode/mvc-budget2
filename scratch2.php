<?php
require 'config/db.php';
$res = $conn->query("SHOW COLUMNS FROM incomes");
while($row = $res->fetch_array()) {
    echo $row[0] . " - " . $row[1] . "\n";
}
