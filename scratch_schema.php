<?php
require 'config/db.php';
$res = $conn->query('DESCRIBE user');
print_r($res->fetch_all(MYSQLI_ASSOC));
