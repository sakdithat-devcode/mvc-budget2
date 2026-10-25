<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../controllers/BudgetController.php';
Auth::requireRole('plan');
$scope=Database::scope((string)($_POST['budget_scope']??'actual'));
$ctrl=new BudgetController($conn);
$ctrl->returnBudget((int)($_POST['project_id']??0),Database::amount($_POST['return_estimated']??0),Database::amount($_POST['return_allocated']??0),trim($_POST['reason']??'คืนงบประมาณ'),(int)$_SESSION['user_id'],$scope);
if(Request::isJson()) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['status'=>'success','message'=>'คืนงบประมาณเรียบร้อยแล้ว']); exit; }
$_SESSION['success']='คืนงบประมาณเรียบร้อยแล้ว';
header('Location: ../../views/plan/manage_'.($scope==='estimated'?'estimated':'actual').'.php'); exit;