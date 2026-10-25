<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/Upload.php';
require_once __DIR__.'/../../controllers/BudgetController.php';
Auth::requireRole('plan');
$file=null;
try {
    $category=(int)($_POST['category_id']??0);
    $name=trim($_POST['name']??'');
    $estimated=Database::amount($_POST['amount']??'');
    $allocated=Database::amount(($_POST['allocated_amount']??'')===''?0:$_POST['allocated_amount']);
    $source=!empty($_POST['funding_source_id'])?(int)$_POST['funding_source_id']:null;
    $other=trim($_POST['other_funding_source']??'')?:null;
    $parent=!empty($_POST['parent_id'])?(int)$_POST['parent_id']:null;
    $start=Database::date($_POST['start_date']??null);
    $end=Database::date($_POST['end_date']??null);
    if(!$category || $name==='') throw new InvalidArgumentException('กรุณาระบุชื่อโครงการและหมวดหมู่');
    $file=Upload::save($_FILES['attachment_file']??[],__DIR__.'/../../public/uploads/projects/');
    $scope=Database::scope((string)($_POST['budget_scope']??'actual'));
    $ctrl=new BudgetController($conn);
    $ctrl->editProject((int)($_POST['project_id']??0),$category,$name,$estimated,$allocated,(int)$_SESSION['user_id'],$source,$other,$parent,$start,$end,$file,$scope);
    if(Request::isJson()) { header('Content-Type: application/json; charset=utf-8');echo json_encode(['status'=>'success','message'=>'บันทึกโครงการเรียบร้อยแล้ว']);exit; }
    $_SESSION['success']='บันทึกโครงการเรียบร้อยแล้ว';
} catch(Throwable $e) {
    if($file) unlink(__DIR__.'/../../public/uploads/projects/'.$file);
    throw $e;
}
header('Location: '.Request::back('../../views/plan/manage_actual.php'));exit;