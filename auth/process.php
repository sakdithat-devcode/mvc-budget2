<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';
require_once '../controllers/AuthController.php';
require_once '../helpers/CSRF.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!CSRF::checkToken()) {
        $_SESSION['error_message'] = 'คำขอไม่ถูกต้องหรือเซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง';
        header("Location: login.php");
        exit();
    }

    $username = trim($_POST['username'] ?? '');
    $password = ($_POST['password'] ?? '');
    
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
            'plan' => '../views/shared/operations.php',
            'supply' => '../views/supply/purchases.php',
            'finance' => '../views/shared/operations.php?owner=payable',
            'admin' => '../views/admin/index_admin.php'
        ];
        
        $target_url = $redirect_map[$role] ?? '../views/shared/operations.php';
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
