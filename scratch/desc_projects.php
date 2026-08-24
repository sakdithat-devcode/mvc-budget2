<?php
require_once __DIR__ . '/../config/db.php';
$res = $conn->query("DESCRIBE projects");
print_r($res->fetch_all(MYSQLI_ASSOC));
