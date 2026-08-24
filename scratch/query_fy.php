<?php
require_once __DIR__ . '/../config/db.php';
$res = $conn->query("SELECT * FROM fiscal_years");
print_r($res->fetch_all(MYSQLI_ASSOC));
$res2 = $conn->query("SELECT * FROM global_budget_pool");
print_r($res2->fetch_all(MYSQLI_ASSOC));
