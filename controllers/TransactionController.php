<?php
// ไฟล์: controllers/TransactionController.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/AuditLog.php';

class TransactionController {
    private $conn;
    private $table = 'transactions';
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    // ดึงรายการเดินเรื่องตามแผนกที่รับผิดชอบ
    public function getAllTransactions(string $assignee): array {
        $sql = "SELECT t.*, p.name as project_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                WHERE t.current_assignee = ?
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("s", $assignee);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }
    
    // งานแผนกดตัดงบ แล้วส่งเรื่องต่อให้การเงิน
    public function planCutBudgetAndSendToFinance(int $transaction_id, int $user_id): bool {
        $sql = "UPDATE {$this->table} SET status = 'pending_finance', current_assignee = 'finance', updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $transaction_id);
        
        if($stmt->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, $user_id, "งานแผนตัดงบและส่งเรื่องให้การเงิน");
            return true;
        }
        return false;
    }
    
    // การเงินโอนเงินและปิดรายการ
    public function financeTransferMoneyAndComplete(int $transaction_id, int $user_id): bool {
        $sql = "UPDATE {$this->table} SET status = 'completed', current_assignee = NULL, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $transaction_id);
        
        if($stmt->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, $user_id, "โอนเงินและปิดรายการเรียบร้อย");
            return true;
        }
        return false;
    }
    
    // พัสดุบันทึกค่าใช้จ่ายและส่งให้งานแผน
    public function supplyCompleteAndSendToPlan(int $transaction_id, float $actual_amount, int $user_id): bool {
        $sql = "UPDATE {$this->table} SET actual_amount = ?, status = 'pending_plan', current_assignee = 'plan', updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("di", $actual_amount, $transaction_id);
        
        if($stmt->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, $user_id, "บันทึกค่าใช้จ่ายจริง: {$actual_amount} และส่งให้งานแผน");
            return true;
        }
        return false;
    }
}
?>