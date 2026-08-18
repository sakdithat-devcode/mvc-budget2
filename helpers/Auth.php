<?php
// ไฟล์: helpers/Auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Auth {
    // ฟังก์ชันบังคับสิทธิ์การเข้าถึง (รองรับ role เดียวหรือหลาย role)
    public static function requireRole($role): void {
        if (!isset($_SESSION['user_id'])) {
            header("Location: ../../auth/login.php");
            exit();
        }
        
        $allowed = is_array($role) ? $role : [$role];
        if (!in_array($_SESSION['role'], $allowed)) {
            http_response_code(403);
            die('ข้อผิดพลาด: คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
        }
    }

    // ฟังก์ชันดึงข้อมูลผู้ใช้ที่กำลังล็อกอิน
    public static function user(): array {
        return [
            'id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? 'Unknown',
            'role' => $_SESSION['role'] ?? null
        ];
    }
    
    // ตรวจสอบสิทธิ์ (ส่งคืน boolean แทนการ redirect)
    public static function hasRole($role): bool {
        if (!isset($_SESSION['user_id'])) return false;
        $allowed = is_array($role) ? $role : [$role];
        return in_array($_SESSION['role'], $allowed);
    }
}
?>