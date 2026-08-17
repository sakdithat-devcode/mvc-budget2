<?php
session_start();
require_once '../config/db.php';
require_once '../controllers/AuthController.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    // สร้าง instance ของ AuthController
    $auth = new AuthController($conn);
    
    // ตรวจสอบการ Login
    $result = $auth->login($username, $password);
    
    if ($result['success']) {
        // ล็อกอินสำเร็จ: เปลี่ยนเส้นทางไปตาม Role ของผู้ใช้
        $role = $result['role'];
        
        // กำหนดเส้นทางตาม Role
        $redirect_map = [
            'director' => 'director',
            'plan' => 'plan',
            'supply' => 'supply',
            'finance' => 'finance'
        ];
        
        $target_role = $redirect_map[$role] ?? 'plan';
        header("Location: ../views/{$target_role}/index.php");
        exit();
    } else {
        // ล็อกอินล้มเหลว: เปลี่ยนกลับไปหน้า Login พร้อมข้อความข้อผิดพลาด
        $_SESSION['error_message'] = $result['message'];
        header("Location: ../auth/login.php");
        exit();
    }
} else {
    // หากไม่ใช่ POST request ให้ เปลี่ยนกลับไปหน้า Login
    header("Location: ../auth/login.php");
    exit();
}
?>
