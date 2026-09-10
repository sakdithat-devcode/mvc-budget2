<?php
require 'config/db.php';
$res = $conn->query('SHOW COLUMNS FROM transactions');
while($row = $res->fetch_assoc()) {
    echo $row['Field'] . "\n";
}
