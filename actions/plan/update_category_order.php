<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../controllers/BudgetController.php';
Auth::requireRole('plan');
(new BudgetController($conn))->moveCategory((int)($_POST['category_id']??0),(string)($_POST['action']??''),Database::scope((string)($_POST['budget_scope']??'actual')));
header('Content-Type: application/json; charset=utf-8');echo json_encode(['status'=>'success']);
