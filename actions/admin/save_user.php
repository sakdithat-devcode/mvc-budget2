<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../controllers/UserController.php';
Auth::requireRole('admin');
try {
    (new UserController($conn))->save($_POST,(int)$_SESSION['user_id']);
    $_SESSION['success']='บันทึกผู้ใช้เรียบร้อยแล้ว';
} catch(Throwable $e) {
    error_log($e->getMessage());
    $_SESSION['error']=$e instanceof mysqli_sql_exception?'ไม่สามารถบันทึกผู้ใช้ได้':$e->getMessage();
}
header('Location: ../../views/admin/users.php'); exit;