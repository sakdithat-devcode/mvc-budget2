<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../config/db.php';

// สร้าง AuthController instance
$auth = new AuthController($conn);

// ออกจากระบบ
$auth->logout();

// เปลี่ยนเส้นทางไปหน้า Login
header("Location: login.php?logout=success");
exit();
?>
