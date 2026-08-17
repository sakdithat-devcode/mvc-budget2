<?php
// ไฟล์: controllers/AuthController.php
// จัดการการ Login, Logout และ Session

session_start();
require_once '../config/db.php';

class AuthController {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * ฟังก์ชัน: ตรวจสอบการ Login
     */
    public function login($username, $password) {
        // ค้นหาผู้ใช้งานในตาราง user
        $sql = "SELECT * FROM user WHERE username = ? AND status = 'active'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // ตรวจสอบรหัสผ่าน
            // หมายเหตุ: ควรใช้ password_hash() และ password_verify() สำหรับความปลอดภัย
            if ($password === $user['password']) {
                // ล็อกอินสำเร็จ: เก็บข้อมูลลง session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['login_time'] = time();
                
                return [
                    'success' => true,
                    'user_id' => $user['id'],
                    'role' => $user['role'],
                    'username' => $user['username']
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'รหัสผ่านไม่ถูกต้อง'
                ];
            }
        } else {
            return [
                'success' => false,
                'message' => 'ไม่พบชื่อผู้ใช้งานนี้ในระบบ'
            ];
        }
    }
    
    /**
     * ฟังก์ชัน: ตรวจสอบการ Login
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && isset($_SESSION['role']);
    }
    
    /**
     * ฟังก์ชัน: ตรวจสอบสิทธิ์ตามบทบาท
     */
    public function hasRole($required_role) {
        if (!$this->isLoggedIn()) {
            return false;
        }
        
        // ถ้า required_role เป็น array ให้ตรวจสอบว่า user มีบทบาทใดบทบาทหนึ่ง
        if (is_array($required_role)) {
            return in_array($_SESSION['role'], $required_role);
        }
        
        return $_SESSION['role'] === $required_role;
    }
    
    /**
     * ฟังก์ชัน: ออกจากระบบ
     */
    public function logout() {
        session_unset();
        session_destroy();
        return true;
    }
    
    /**
     * ฟังก์ชัน: ได้ข้อมูลผู้ใช้ปัจจุบัน
     */
    public static function getCurrentUser() {
        if (isset($_SESSION['user_id'])) {
            return [
                'user_id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'role' => $_SESSION['role']
            ];
        }
        return null;
    }
}
?>
