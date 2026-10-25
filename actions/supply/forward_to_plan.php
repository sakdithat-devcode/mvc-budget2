<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/Database.php';
require_once __DIR__.'/../../helpers/AuditLog.php';
require_once __DIR__.'/../../helpers/Notification.php';
Auth::requireRole('supply');
Database::atomic($conn,function() use($conn) {
 $id=(int)($_POST['transaction_id']??0);
 $t=Database::row($conn,"SELECT * FROM transactions WHERE id=? AND fiscal_year_id=? AND is_deleted=0 AND status='pending_supply' AND transaction_type='purchase' FOR UPDATE",[$id,Database::yearId()]);
 if(!$t || $t['is_finance_paid']) throw new RuntimeException('รายการถูกดำเนินการแล้ว');
 Database::statement($conn,"UPDATE transactions SET status='pending_plan',current_assignee='plan' WHERE id=?",[$id]);
 AuditLog::logAction($conn,$id,null,(int)$_SESSION['user_id'],'ส่งรายการให้แผน');
 Notification::send($conn,'plan','มีรายการจัดซื้อรอตัดงบ','รายการ #'.$id,'../../views/plan/cut_budget.php');
});
$_SESSION['success']='ส่งเรื่องให้แผนเรียบร้อยแล้ว';
header('Location: ../../views/supply/purchases.php');exit;