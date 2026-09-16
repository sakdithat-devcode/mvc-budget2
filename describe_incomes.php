<?php
require 'config/db.php';
$res = $conn->query('DESCRIBE incomes');
while($row = $res->fetch_array()) {
    print_r($row);
}
