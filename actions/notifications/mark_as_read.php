<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/Notification.php';
Auth::requireRole(['admin','director','plan','supply','finance']);
header('Content-Type: application/json; charset=utf-8');
if (($_POST['action']??'')==='mark_all') {
    $ok=Notification::markAllAsRead($conn,$_SESSION['role'],(int)$_SESSION['user_id'],(int)$_SESSION['fiscal_year_id']);
} else {
    $id=(int)($_POST['id']??0);
    if ($id<=0) Request::fail(422,'รหัสแจ้งเตือนไม่ถูกต้อง');
    $ok=Notification::markAsRead($conn,$id);
}
echo json_encode(['success'=>$ok]);