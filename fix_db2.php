<?php
require 'config/db.php';
$conn->query("UPDATE transactions SET status = 'pending_plan_clear' WHERE transaction_type = 'borrow_project' AND status = 'pending_plan'");
