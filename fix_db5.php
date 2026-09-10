<?php
require 'config/db.php';

// Fix Transaction #52: Assign to Project 18 and add 20,000 to Project 18's actual_amount
$conn->begin_transaction();

$conn->query("UPDATE transactions SET project_id = 18 WHERE id = 52");
$conn->query("UPDATE projects SET actual_amount = actual_amount + 20000 WHERE id = 18");

$conn->commit();

echo "Database fixed successfully.\n";
