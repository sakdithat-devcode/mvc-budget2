<?php
require 'config/db.php';
$conn->query('ALTER TABLE transactions DROP COLUMN is_finance_paid');
echo "Dropped";
