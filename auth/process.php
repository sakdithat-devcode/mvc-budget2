<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../controllers/AuthController.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    // ตรวจสอบข้อมูลพื้นฐาน
    if (empty($username) || empty($password)) {
        $_SESSION['error_message'] = 'กรุณากรอกชื่อผู้ใช้งานและรหัสผ่าน';
        header("Location: login.php");
        exit();
    }
    
    // สร้าง instance ของ AuthController
    $auth = new AuthController($conn);
    
    // ตรวจสอบการ Login
    $result = $auth->login($username, $password);
    
    if ($result['success']) {
        // ล็อกอินสำเร็จ: เปลี่ยนเส้นทางไปตาม Role ของผู้ใช้
        $role = $result['role'];
        
        // กำหนดเส้นทางตาม Role
        $redirect_map = [
            'director' => '../views/director/index_director.php',
            'plan' => '../views/plan/manage_structure.php',
            'supply' => '../views/supply/index_supply.php',
            'finance' => '../views/finance/index_finance.php'
        ];
        
        $target_url = $redirect_map[$role] ?? '../views/plan/manage_structure.php';
        header("Location: {$target_url}");
        exit();
    } else {
        // ล็อกอินล้มเหลว: เปลี่ยนกลับไปหน้า Login พร้อมข้อความข้อผิดพลาด
        $_SESSION['error_message'] = $result['message'];
        header("Location: login.php");
        exit();
    }
} else {
    // หากไม่ใช่ POST request ให้ เปลี่ยนกลับไปหน้า Login
    header("Location: login.php");
    exit();
}
?>
