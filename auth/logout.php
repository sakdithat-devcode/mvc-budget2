<?php
session_start();
require_once '../controllers/AuthController.php';

// ดึงการเชื่อมต่อถ้าจำเป็น
if (file_exists('../config/db.php')) {
    require_once '../config/db.php';
    $auth = new AuthController($conn ?? null);
} else {
    $auth = new AuthController(null);
}

// ออกจากระบบ
$auth->logout();

// เปลี่ยนเส้นทางไปหน้า Login
header("Location: login.php?logout=success");
exit();
?>
