<?php
require 'config/db.php';
require 'controllers/BudgetController.php';
session_start();
$_SESSION['fiscal_year_id'] = 2; // or whatever current is
$bc = new BudgetController($conn);
print_r($bc->getPendingFundsSummary());
