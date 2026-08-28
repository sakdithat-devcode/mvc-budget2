<?php
require 'config/db.php';
$conn->query('ALTER TABLE transactions ADD COLUMN is_finance_paid TINYINT(1) DEFAULT 0 AFTER status');
$conn->query("UPDATE transactions SET is_finance_paid = 1 WHERE status = 'completed' OR (status = 'pending_supply' AND transaction_type = 'borrow_trip')");
echo "Column added and updated.";
