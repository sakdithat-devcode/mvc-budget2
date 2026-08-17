<?php
// ไฟล์: helpers/Auth.php
// Helper ฟังก์ชันเพื่อตรวจสอบสิทธิ์การใช้งาน

class Auth {
    /**
     * ตรวจสอบว่าผู้ใช้ Login แล้วหรือไม่
     */
    public static function requireLogin() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: ../auth/login.php");
            exit();
        }
    }
    
    /**
     * ตรวจสอบว่าผู้ใช้มีบทบาทที่กำหนดหรือไม่
     */
    public static function requireRole($roles) {
        self::requireLogin();
        
        if (!is_array($roles)) {
            $roles = [$roles];
        }
        
        if (!in_array($_SESSION['role'], $roles)) {
            die("คุณไม่มีสิทธิ์เข้าถึงหน้านี้!");
        }
    }
    
    /**
     * ดึงข้อมูลผู้ใช้ปัจจุบัน
     */
    public static function user() {
        return [
            'user_id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? null,
            'role' => $_SESSION['role'] ?? null
        ];
    }
}
?>
