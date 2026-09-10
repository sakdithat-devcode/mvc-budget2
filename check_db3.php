<?php
require 'config/db.php';
$res = $conn->query("SELECT * FROM transactions WHERE status IN ('pending_plan', 'pending_plan_clear')");
while($row = $res->fetch_assoc()) {
    print_r($row);
}
