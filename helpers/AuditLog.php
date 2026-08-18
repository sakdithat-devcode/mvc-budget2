<?php
// ไฟล์: helpers/AuditLog.php
class AuditLog {
    public static function logAction($conn, ?int $transaction_id, ?int $project_id, int $user_id, string $action): bool {
        $sql = "INSERT INTO audit_logs (transaction_id, project_id, user_id, action, created_at) VALUES (?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("iiis", $transaction_id, $project_id, $user_id, $action);
        return $stmt->execute();
    }
    
    public static function error($conn, int $user_id, string $error_message): bool {
        return self::logAction($conn, null, null, $user_id, "ERROR: " . $error_message);
    }
}
?>