<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../controllers/OperationsController.php';
Auth::requireRole(['plan','supply','finance']);
$ctrl=new OperationsController($conn);$actor=(int)$_SESSION['user_id'];$id=(int)($_POST['id']??0);$version=(int)($_POST['version']??0);$action=(string)($_POST['action']??'');
try{
 $note=trim($_POST['note']??'');$reference=trim($_POST['reference_no']??'');
 switch($action){
 case 'create':$id=$ctrl->create((int)($_POST['project_id']??0),(string)($_POST['route']??''),trim($_POST['title']??''),Database::amount($_POST['amount']??''),(string)($_POST['due_date']??date('Y-m-d',strtotime('+14 days'))),$actor,(string)($_POST['command_token']??''));break;
 case 'receive':$ctrl->receive($id,$version,Database::amount($_POST['amount']??''),isset($_POST['delivery_final']),$reference,$note,$actor);break;
 case 'cut_budget':$ctrl->cutBudget($id,$version,$actor);break;
 case 'pay':$ctrl->pay($id,$version,Database::amount($_POST['amount']??''),$reference,(string)($_POST['paid_date']??''),$note,$actor,(string)($_POST['command_token']??''));break;
 case 'send_back':$ctrl->sendBack($id,$version,$note,$actor);break;
 case 'resubmit':$ctrl->resubmit($id,$version,$note,$actor);break;
 case 'revise':$ctrl->revise($id,$version,Database::amount($_POST['amount']??''),$note,$actor);break;
 case 'cancel':$ctrl->cancel($id,$version,$note,$actor);break;
 case 'note':$ctrl->note($id,$version,$note,$actor);break;
 case 'project_progress':$ctrl->projectProgress((int)($_POST['project_id']??0),(string)($_POST['execution_status']??''),(int)($_POST['execution_percent']??0),$note,$actor);$id=0;break;
 default:throw new InvalidArgumentException('คำสั่งไม่ถูกต้อง');
 }
 $_SESSION['success']='บันทึกงานและยอดเงินเรียบร้อยแล้ว';
}catch(Throwable $e){error_log($e->getMessage());$_SESSION['error']=$e->getMessage();}
header('Location: ../../views/shared/'.($id>0?'operation_detail.php?id='.$id:'operations.php'));exit;
