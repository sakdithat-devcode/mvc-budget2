<?php
// ไฟล์: controllers/AuthController.php
// จัดการการ Login, Logout และ Session

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

class AuthController {
    private $conn;
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * ฟังก์ชัน: ตรวจสอบการ Login
     */
    public function login(string $username, string $password): array {
        $attempts = $_SESSION['login_attempts'] ?? ['count'=>0,'since'=>time()];
        if (time() - $attempts['since'] >= 300) $attempts = ['count'=>0,'since'=>time()];
        if ($attempts['count'] >= 10) return ['success'=>false,'message'=>'ลองเข้าสู่ระบบหลายครั้ง กรุณารอ 5 นาที'];
        ++$attempts['count']; $_SESSION['login_attempts']=$attempts;
        // ค้นหาผู้ใช้งานในตาราง user
        $sql = "SELECT * FROM user WHERE username = ? AND status = 'active' AND is_deleted = 0";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error'];
        }
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // ตรวจสอบรหัสผ่านด้วย password_verify (ความปลอดภัยสูง)
            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                unset($_SESSION['login_attempts']);
                unset($_SESSION['csrf_token'], $_SESSION['fiscal_year_override']);
                FiscalYear::syncSession($this->conn);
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
     * ฟังก์ชัน: ตรวจสอบว่าล็อกอินแล้วหรือไม่
     */
    public function isLoggedIn(): bool {
        return isset($_SESSION['user_id']) && isset($_SESSION['role']);
    }
    
    /**
     * ฟังก์ชัน: ตรวจสอบสิทธิ์ตามบทบาท
     */
    public function hasRole($required_role): bool {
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
    public function logout(): bool {
        session_unset();
        session_destroy();
        return true;
    }
    
    /**
     * ฟังก์ชัน: ได้ข้อมูลผู้ใช้ปัจจุบัน
     */
    public static function getCurrentUser(): ?array {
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
