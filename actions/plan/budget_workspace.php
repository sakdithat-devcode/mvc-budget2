<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/Upload.php';
require_once __DIR__.'/../../controllers/BudgetController.php';
Auth::requireRole('plan');
$scope=Database::scope((string)($_POST['budget_scope']??''));
$target='manage_'.$scope.'.php';
$ctrl=new BudgetController($conn);$user=(int)$_SESSION['user_id'];$id=(int)($_POST['project_id']??0);$file=null;
try {
 switch($_POST['action']??'') {
 case 'project_create': case 'project_edit':
  $amount=Database::amount($_POST['budget_amount']??'');$category=(int)($_POST['category_id']??0);$name=trim($_POST['name']??'');
  $source=!empty($_POST['funding_source_id'])?(int)$_POST['funding_source_id']:null;
  $other=trim($_POST['other_funding_source']??'')?:null;$parent=!empty($_POST['parent_id'])?(int)$_POST['parent_id']:null;
  $start=Database::date($_POST['start_date']??null);$end=Database::date($_POST['end_date']??null);
  if($_POST['action']==='project_edit')Database::project($conn,$id,false,$scope);
  $file=Upload::save($_FILES['attachment_file']??[],__DIR__.'/../../public/uploads/projects/');
  $args=[$category,$name,$scope==='estimated'?$amount:0,$scope!=='estimated'?$amount:0,$user,$source,$other,$parent,$start,$end,$file,$scope];
  if($_POST['action']==='project_create')$ctrl->addProject(...$args);else $ctrl->editProject($id,...$args);break;
 case 'project_delete':
  if(!$ctrl->deleteProject($id,$user,$scope))throw new RuntimeException('โครงการมีรายการเบิกจ่ายหรือโครงการย่อย ไม่สามารถลบได้');break;
 case 'budget_return':
  $amount=Database::amount($_POST['return_amount']??'',false);
  $ctrl->returnBudget($id,$scope==='estimated'?$amount:0,$scope!=='estimated'?$amount:0,trim($_POST['reason']??'คืนงบคงเหลือ'),$user,$scope);break;
 case 'category_add': $ctrl->addCategory(trim($_POST['name']??''),'bi-folder',$scope);break;
 case 'category_delete':
  if(!$ctrl->deleteCategory((int)($_POST['category_id']??0),$scope))throw new RuntimeException('หมวดนี้ยังมีโครงการ กรุณาจัดการโครงการก่อนลบหมวด');break;
 case 'category_move':$ctrl->moveCategory((int)($_POST['category_id']??0),(string)($_POST['direction']??''),$scope);break;
 case 'fund_add':
  $ctrl->addCentralFundTransaction(Database::yearId(),(int)($_POST['funding_source_id']??0),$scope,'add',Database::amount($_POST['fund_amount']??'',false),trim($_POST['description']??''),null,$user);break;
 case 'fund_delete':
  if(!$ctrl->deleteCentralFundTransaction((int)($_POST['ledger_id']??0),$user,$scope))throw new RuntimeException('ไม่พบรายการของชุดงบนี้ หรือเงินถูกจัดสรรแล้ว');break;
 default:throw new InvalidArgumentException('คำสั่งไม่ถูกต้อง');
 }
 $_SESSION['success']='บันทึก'.($scope==='estimated'?'งบประมาณการ':'งบจริง').'เรียบร้อยแล้ว';
} catch(Throwable $e) {
 if($file&&is_file(__DIR__.'/../../public/uploads/projects/'.$file))unlink(__DIR__.'/../../public/uploads/projects/'.$file);
 error_log($e->getMessage());$_SESSION['error']=$e instanceof mysqli_sql_exception?'ไม่สามารถบันทึกข้อมูลได้ กรุณาตรวจข้อมูลอีกครั้ง':$e->getMessage();
}
header('Location: ../../views/plan/'.$target);exit;
