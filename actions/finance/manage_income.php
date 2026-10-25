<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../controllers/IncomeController.php';
Auth::requireRole('finance');
try{(new IncomeController($conn))->save((string)($_POST['action']??''),(int)($_POST['id']??0),trim($_POST['description']??''),Database::amount($_POST['amount']??0),Database::date($_POST['date_received']??null),(int)$_SESSION['user_id'],trim($_POST['receipt_reference']??''),$_POST['receipt_token']??null);$_SESSION['success']='บันทึกรายรับและกองกลางงบรายได้เรียบร้อยแล้ว';}
catch(Throwable $e){$_SESSION['error']=$e->getMessage();}
header('Location: ../../views/finance/manage_incomes.php');exit;
