<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/PendingCounts.php';
require_once __DIR__.'/../../helpers/Notification.php';
Auth::requireRole(['admin','director','plan','supply','finance']);
header('Content-Type: application/json; charset=utf-8');
$counts=PendingCounts::get($conn,$_SESSION['role']);
require_once __DIR__.'/../../helpers/UserSettings.php';
$counts['unread_notifications']=!UserSettings::get($conn, (int)$_SESSION['user_id'], 'notif_system') ? 0 : Notification::getUnreadCount($conn,$_SESSION['role'],(int)$_SESSION['user_id'],Database::yearId());
echo json_encode(['status'=>'success','counts'=>$counts]);