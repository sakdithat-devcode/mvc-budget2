<?php
require 'config/db.php';
$res = $conn->query('SELECT * FROM funding_sources');
echo json_encode($res->fetch_all(MYSQLI_ASSOC), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
