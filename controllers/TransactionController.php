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

    // สร้างรายการ (จองงบ)
    public function createTransaction(int $project_id, int $created_by, string $type, float $amount, string $remark): bool {
        $status = 'pending_supply'; // Default for purchase
        $assignee = 'supply';

        if ($type === 'borrow') {
            $status = 'pending_finance';
            $assignee = 'finance';
        }

        $sql = "INSERT INTO {$this->table} (project_id, created_by, transaction_type, amount, status, current_assignee, remark) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("iisdsss", $project_id, $created_by, $type, $amount, $status, $assignee, $remark);
        
        if ($stmt->execute()) {
            $transaction_id = $this->conn->insert_id;
            AuditLog::logAction($this->conn, $transaction_id, null, $created_by, "สร้างรายการ (จองงบ): {$type} จำนวน {$amount}");
            return true;
        }
        return false;
    }
    
    // งานแผนกดตัดงบ แล้วส่งเรื่องต่อให้การเงิน
    public function planCutBudgetAndSendToFinance(int $transaction_id, int $user_id): bool {
        // Fetch transaction details
        $sql_select = "SELECT project_id, actual_amount, amount FROM {$this->table} WHERE id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();
        
        if ($t) {
            $amount_to_add = $t['actual_amount'] ?? $t['amount'];
            // Update project actual amount (overall total)
            $sql_proj = "UPDATE projects SET actual_amount = actual_amount + ? WHERE id = ?";
            $stmt_proj = $this->conn->prepare($sql_proj);
            $stmt_proj->bind_param("di", $amount_to_add, $t['project_id']);
            $stmt_proj->execute();
        }

        $sql = "UPDATE {$this->table} SET status = 'pending_finance', current_assignee = 'finance', updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $transaction_id);
        
        if($stmt->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "งานแผนตัดงบและส่งเรื่องให้การเงิน");
            return true;
        }
        return false;
    }
    
    // การเงินโอนเงินและปิดรายการ หรือถ้าเป็นเงินยืมให้ส่งไปพัสดุ
    public function financeTransferMoneyAndComplete(int $transaction_id, int $user_id, int $funding_source_id = null): bool {
        // Fetch transaction details
        $sql_select = "SELECT transaction_type, status FROM {$this->table} WHERE id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();
        
        if (!$t) return false;
        
        $source_clause = $funding_source_id ? ", actual_funding_source_id = {$funding_source_id}" : "";
        
        if ($t['transaction_type'] === 'borrow' && $t['status'] === 'pending_finance') {
            // จ่ายเงินยืม -> ส่งต่อให้พัสดุดำเนินการ
            $sql = "UPDATE {$this->table} SET status = 'pending_supply', current_assignee = 'supply', updated_at = NOW(){$source_clause} WHERE id = ?";
            $msg = "จ่ายเงินยืมให้บุคลากร/พัสดุ และส่งต่อให้พัสดุ";
        } else {
            // โอนเงินเบิกจ่ายปกติ -> เสร็จสิ้น
            $sql = "UPDATE {$this->table} SET status = 'completed', current_assignee = NULL, updated_at = NOW(){$source_clause} WHERE id = ?";
            $msg = "โอนเงินและปิดรายการเรียบร้อย";
        }
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $transaction_id);
        
        if($stmt->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, $msg);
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
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "บันทึกค่าใช้จ่ายจริง: {$actual_amount} และส่งให้งานแผน");
            return true;
        }
        return false;
    }
}
?>