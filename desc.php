<?php
require 'config/db.php';
$r = $conn->query('DESCRIBE transactions');
while($row=$r->fetch_assoc()) {
    print_r($row);
}
echo "\n====\n";
$r = $conn->query('DESCRIBE project_installments');
while($row=$r->fetch_assoc()) {
    print_r($row);
}
echo "\n====\n";
$r = $conn->query('DESCRIBE budget_categories');
while($row=$r->fetch_assoc()) {
    print_r($row);
}
?>
