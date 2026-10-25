<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/Database.php';
require_once __DIR__.'/../../helpers/AuditLog.php';
Auth::requireRole('admin');
$name=trim($_POST['system_name']??'');$color=$_POST['primary_color']??'';
if($name==='' || mb_strlen($name)>255 || !preg_match('/^#[0-9a-fA-F]{6}$/D',$color)) throw new InvalidArgumentException('ชื่อระบบหรือสีไม่ถูกต้อง');
$conn->begin_transaction();
try {
 foreach(['system_name'=>$name,'primary_color'=>$color,'allow_borrow'=>isset($_POST['allow_borrow'])?'1':'0'] as $key=>$value) Database::statement($conn,'INSERT INTO system_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[$key,$value]);
 AuditLog::logAction($conn,null,null,(int)$_SESSION['user_id'],'บันทึกการตั้งค่าระบบ');
 $conn->commit();
} catch(Throwable $e) {$conn->rollback();throw $e;}
$_SESSION['success']='บันทึกการตั้งค่าเรียบร้อยแล้ว';
header('Location: ../../views/admin/settings.php');exit;