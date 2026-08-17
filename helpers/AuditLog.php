<?php
// ไฟล์: helpers/AuditLog.php
// บันทึกประวัติการทำงานทั้งหมดของระบบ

class AuditLog {
    /**
     * ฟังก์ชัน: บันทึกการกระทำ (Action Log)
     */
    public static function logAction($conn, $transaction_id, $user_id, $action) {
        $sql = "INSERT INTO audit_logs (transaction_id, user_id, action, created_at) 
                VALUES (?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $transaction_id, $user_id, $action);
        return $stmt->execute();
    }
    
    /**
     * ฟังก์ชัน: ดูประวัติรายการใดรายการหนึ่ง
     */
    public static function getTransactionAuditLog($conn, $transaction_id) {
        $sql = "SELECT al.*, u.username 
                FROM audit_logs al 
                LEFT JOIN user u ON al.user_id = u.id 
                WHERE al.transaction_id = ? 
                ORDER BY al.created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $transaction_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * ฟังก์ชัน: ดูประวัติทั้งหมด (สิทธิ์: Director)
     */
    public static function getAllAuditLogs($conn) {
        $sql = "SELECT al.*, u.username 
                FROM audit_logs al 
                LEFT JOIN user u ON al.user_id = u.id 
                ORDER BY al.created_at DESC";
        $result = $conn->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>
