<?php
require 'config/db.php';
$res = $conn->query('SELECT id, name, sort_order FROM budget_categories');
while($row=$res->fetch_assoc()) {
    print_r($row);
}
