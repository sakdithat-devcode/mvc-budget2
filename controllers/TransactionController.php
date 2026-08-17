<?php
// ไฟล์: controllers/TransactionController.php
// จัดการรายการเบิก ยืม และการไหลของงบประมาณ

session_start();
require_once '../config/db.php';
require_once '../helpers/AuditLog.php';

class TransactionController {
    private $conn;
    private $table = 'transactions';
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * ฟังก์ชัน: เพิ่มรายการเบิกจ่าย (สิทธิ์: Plan)
     * สถานะเริ่มต้น: pending_supply
     */
    public function createPurchaseTransaction($project_id, $amount, $remark, $created_by) {
        $transaction_type = 'purchase';
        $status = 'pending_supply';
        $current_assignee = 'supply';
        
        $sql = "INSERT INTO {$this->table} 
                (project_id, created_by, transaction_type, amount, status, current_assignee, remark) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iissss", $project_id, $created_by, $transaction_type, $amount, $status, $current_assignee, $remark);
        
        if ($stmt->execute()) {
            $transaction_id = $this->conn->insert_id;
            
            AuditLog::logAction(
                $this->conn,
                $transaction_id,
                $created_by,
                "สร้างรายการเบิกจ่าย - จำนวนเงิน: {$amount} บาท"
            );
            
            return $transaction_id;
        }
        return false;
    }
    
    /**
     * ฟังก์ชัน: เพิ่มรายการเงินยืม (สิทธิ์: Finance)
     * สถานะเริ่มต้น: pending_supply
     */
    public function createBorrowTransaction($project_id, $amount, $remark, $created_by) {
        $transaction_type = 'borrow';
        $status = 'pending_supply';
        $current_assignee = 'supply';
        
        $sql = "INSERT INTO {$this->table} 
                (project_id, created_by, transaction_type, amount, status, current_assignee, remark) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iissss", $project_id, $created_by, $transaction_type, $amount, $status, $current_assignee, $remark);
        
        if ($stmt->execute()) {
            $transaction_id = $this->conn->insert_id;
            
            AuditLog::logAction(
                $this->conn,
                $transaction_id,
                $created_by,
                "สร้างรายการเงินยืม - จำนวนเงิน: {$amount} บาท"
            );
            
            return $transaction_id;
        }
        return false;
    }
    
    /**
     * ฟังก์ชัน: ดูรายการเบิก/ยืมทั้งหมด
     */
    public function getAllTransactions($filter_status = null, $filter_assignee = null) {
        $sql = "SELECT t.*, p.name as project_name, u.username as created_by_user 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN user u ON t.created_by = u.id 
                WHERE 1=1";
        
        if ($filter_status) {
            $sql .= " AND t.status = ?";
        }
        if ($filter_assignee) {
            $sql .= " AND t.current_assignee = ?";
        }
        
        $sql .= " ORDER BY t.created_at DESC";
        
        $stmt = $this->conn->prepare($sql);
        
        if ($filter_status && $filter_assignee) {
            $stmt->bind_param("ss", $filter_status, $filter_assignee);
        } elseif ($filter_status) {
            $stmt->bind_param("s", $filter_status);
        } elseif ($filter_assignee) {
            $stmt->bind_param("s", $filter_assignee);
        }
        
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * ฟังก์ชัน: เปลี่ยนสถานะรายการเบิก/ยืม
     * Workflow: pending_supply → pending_plan → pending_finance → completed
     */
    public function updateTransactionStatus($transaction_id, $new_status, $next_assignee, $updated_by) {
        $sql = "UPDATE {$this->table} 
                SET status = ?, current_assignee = ? 
                WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssi", $new_status, $next_assignee, $transaction_id);
        
        if ($stmt->execute()) {
            $status_text = $this->getStatusText($new_status);
            AuditLog::logAction(
                $this->conn,
                $transaction_id,
                $updated_by,
                "เปลี่ยนสถานะเป็น: {$status_text}"
            );
            return true;
        }
        return false;
    }
    
    /**
     * ฟังก์ชัน: Supply ส่งยอดค่าใช้จ่ายจริง → Plan ตัดงบ
     */
    public function supplyCompleteAndSendToPlan($transaction_id, $actual_amount, $supply_user_id) {
        $status = 'pending_plan';
        $current_assignee = 'plan';
        
        $sql = "UPDATE {$this->table} 
                SET status = ?, current_assignee = ?, amount = ? 
                WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssdi", $status, $current_assignee, $actual_amount, $transaction_id);
        
        if ($stmt->execute()) {
            AuditLog::logAction(
                $this->conn,
                $transaction_id,
                $supply_user_id,
                "Supply ส่งยอดค่าใช้จ่ายจริง {$actual_amount} บาท ให้ Plan"
            );
            return true;
        }
        return false;
    }
    
    /**
     * ฟังก์ชัน: Plan ตัดงบ → Finance
     */
    public function planCutBudgetAndSendToFinance($transaction_id, $plan_user_id) {
        $status = 'pending_finance';
        $current_assignee = 'finance';
        
        $sql = "UPDATE {$this->table} 
                SET status = ?, current_assignee = ? 
                WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssi", $status, $current_assignee, $transaction_id);
        
        if ($stmt->execute()) {
            AuditLog::logAction(
                $this->conn,
                $transaction_id,
                $plan_user_id,
                "Plan ตัดงบประมาณเสร็จสิ้น ส่งให้ Finance"
            );
            return true;
        }
        return false;
    }
    
    /**
     * ฟังก์ชัน: Finance โอนเงิน → Completed
     */
    public function financeTransferMoneyAndComplete($transaction_id, $finance_user_id) {
        $status = 'completed';
        $current_assignee = 'director';
        
        $sql = "UPDATE {$this->table} 
                SET status = ?, current_assignee = ? 
                WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssi", $status, $current_assignee, $transaction_id);
        
        if ($stmt->execute()) {
            AuditLog::logAction(
                $this->conn,
                $transaction_id,
                $finance_user_id,
                "Finance โอนเงินเสร็จสิ้น - รายการเสร็จสิ้น"
            );
            return true;
        }
        return false;
    }
    
    /**
     * ฟังก์ชัน: ดูรายละเอียดรายการเบิก/ยืม
     */
    public function getTransactionDetail($transaction_id) {
        $sql = "SELECT t.*, p.name as project_name, u.username as created_by_user 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN user u ON t.created_by = u.id 
                WHERE t.id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $transaction_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    
    /**
     * ฟังก์ชัน: Helper - แปลงสถานะเป็นข้อความไทย
     */
    private function getStatusText($status) {
        $status_map = [
            'pending_supply' => 'รอการจัดซื้อจัดจ้าง (Supply)',
            'pending_plan' => 'รอการตัดงบ (Plan)',
            'pending_finance' => 'รอการโอนเงิน (Finance)',
            'completed' => 'เสร็จสิ้น'
        ];
        return $status_map[$status] ?? $status;
    }
}
?>
