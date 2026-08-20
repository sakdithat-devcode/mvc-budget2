<?php
require 'config/db.php';
$res = $conn->query('DESCRIBE budget_categories');
while($row=$res->fetch_assoc()) {
    print_r($row);
}
