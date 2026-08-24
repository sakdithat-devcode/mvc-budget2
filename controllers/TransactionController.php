<?php
// ไฟล์: controllers/TransactionController.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/AuditLog.php';
require_once __DIR__ . '/../helpers/Notification.php';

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
    public function createTransaction(?int $project_id, int $created_by, string $type, float $amount, string $remark, ?int $funding_source_id = null): bool {
        $status = 'pending_supply'; // Default for purchase
        $assignee = 'supply';

        if (in_array($type, ['borrow', 'borrow_trip', 'borrow_project'])) {
            $status = 'pending_finance';
            $assignee = 'finance';
        }

        $sql = "INSERT INTO {$this->table} (project_id, created_by, transaction_type, amount, status, current_assignee, remark, actual_funding_source_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        
        // Since project_id can be null, we must bind it properly.
        // But bind_param expects variables and handles types.
        $stmt->bind_param("iisdsssi", $project_id, $created_by, $type, $amount, $status, $assignee, $remark, $funding_source_id);
        
        if ($stmt->execute()) {
            $transaction_id = $this->conn->insert_id;
            
            $type_label = "จัดซื้อ";
            if ($type === 'borrow_trip') $type_label = "ยืมเงินไปราชการ";
            if ($type === 'borrow_project') $type_label = "ยืมเงินโครงการ";
            if ($type === 'borrow') $type_label = "ยืมเงิน";
            
            AuditLog::logAction($this->conn, $transaction_id, null, $created_by, "สร้างรายการ (จองงบ): {$type_label} จำนวน {$amount}");
            
            // ส่งการแจ้งเตือน
            $p_res = $this->conn->query("SELECT name FROM projects WHERE id = $project_id");
            $p_name = ($p_res && $row = $p_res->fetch_assoc()) ? $row['name'] : "โครงการ #$project_id";
            $formatted_amt = number_format($amount, 2);
            
            if ($type === 'purchase') {
                Notification::send($this->conn, 'supply', 'มีรายการจัดซื้อใหม่', "โครงการ \"{$p_name}\" วงเงิน {$formatted_amt} บาท รอพัสดุดำเนินการ", '../../views/supply/record_expense.php');
            } else {
                Notification::send($this->conn, 'finance', 'มีคำขอยืมเงินใหม่', "โครงการ \"{$p_name}\" จำนวน {$formatted_amt} บาท ({$type_label}) รอการเงินจ่ายเงินยืม", '../../views/finance/loans.php');
            }

            return true;
        }
        return false;
    }
    
    // งานแผนกดตัดงบ แล้วส่งเรื่องต่อให้การเงิน
    public function planCutBudgetAndSendToFinance(int $transaction_id, int $user_id): bool {
        // Fetch transaction details
        $sql_select = "SELECT t.project_id, t.transaction_type, t.actual_amount, t.amount, p.name as project_name, p.allocated_amount, p.actual_amount as p_actual 
                       FROM {$this->table} t 
                       LEFT JOIN projects p ON t.project_id = p.id 
                       WHERE t.id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();
        
        if ($t) {
            $cut_amount = $t['actual_amount'] ?? $t['amount'];
            if ($t['project_id']) {
                $allocated = $t['allocated_amount'];
                $actual = $t['p_actual'];
                if (($actual + $cut_amount) > $allocated) {
                    throw new Exception("ยอดเงินเกินงบจริงคงเหลือที่ได้รับการจัดสรร");
                }
                
                // ตัดงบจริงจากโครงการ (ถ้ามีโครงการ)
                $sql = "UPDATE projects SET actual_amount = actual_amount + ? WHERE id = ?";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param("di", $cut_amount, $t['project_id']);
                $stmt->execute();
            }
        }

        $is_borrow = in_array($t['transaction_type'], ['borrow', 'borrow_trip', 'borrow_project']);
        
        if ($is_borrow) {
            $sql = "UPDATE {$this->table} SET status = 'completed', current_assignee = NULL, updated_at = NOW() WHERE id = ?";
        } else {
            $sql = "UPDATE {$this->table} SET status = 'pending_finance', current_assignee = 'finance', updated_at = NOW() WHERE id = ?";
        }
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $transaction_id);
        
        if($stmt->execute()) {
            $p_name = $t['project_name'] ?? "โครงการ #{$t['project_id']}";
            $amt = number_format($t['actual_amount'] ?? $t['amount'] ?? 0, 2);
            
            if ($is_borrow) {
                AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "งานแผนตัดงบ (ปิดรายการเงินยืม)");
                // แจ้งเตือนคนสร้าง (พัสดุหรือผู้ใช้ทั่วไป) ไม่ต้องแจ้งการเงิน
                Notification::send($this->conn, 'supply', 'รายการเงินยืมเสร็จสิ้น', "โครงการ \"{$p_name}\" ตัดยอดใช้จริง {$amt} บาท เรียบร้อยแล้ว", '../../views/shared/tracking.php');
            } else {
                AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "งานแผนตัดงบและส่งเรื่องให้การเงิน");
                Notification::send($this->conn, 'finance', 'งานแผนตัดงบเรียบร้อยแล้ว', "โครงการ \"{$p_name}\" ยอด {$amt} บาท รอการเงินโอนเบิกจ่าย", '../../views/finance/transfer.php');
            }
            
            return true;
        }
        return false;
    }
    
    // การเงินโอนเงินและปิดรายการ หรือถ้าเป็นเงินยืมให้ส่งไปพัสดุ
    public function financeTransferMoneyAndComplete(int $transaction_id, int $user_id, int $funding_source_id = null): bool {
        // Fetch transaction details
        $sql_select = "SELECT t.transaction_type, t.status, t.actual_amount, t.amount, p.name as project_name 
                       FROM {$this->table} t 
                       LEFT JOIN projects p ON t.project_id = p.id 
                       WHERE t.id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();
        
        if (!$t) return false;
        
        $source_clause = $funding_source_id ? ", actual_funding_source_id = {$funding_source_id}" : "";
        $p_name = $t['project_name'] ?? "โครงการ";
        $amt = number_format($t['actual_amount'] ?? $t['amount'] ?? 0, 2);
        
        if (in_array($t['transaction_type'], ['borrow', 'borrow_project']) && $t['status'] === 'pending_finance') {
            // จ่ายเงินยืมโครงการ -> ส่งต่อให้พัสดุดำเนินการ
            $sql = "UPDATE {$this->table} SET status = 'pending_supply', current_assignee = 'supply', updated_at = NOW(){$source_clause} WHERE id = ?";
            $msg = "จ่ายเงินยืมโครงการ และส่งต่อให้พัสดุ";
            Notification::send($this->conn, 'supply', 'การเงินจ่ายเงินยืมโครงการแล้ว', "โครงการ \"{$p_name}\" ได้รับเงินยืม {$amt} บาท รอพัสดุเคลียร์บิลที่หน้าเคลียร์เงินยืม", '../../views/supply/borrows_clear.php');
        } elseif ($t['transaction_type'] === 'borrow_trip' && $t['status'] === 'pending_finance') {
            // จ่ายเงินยืมไปราชการ -> ส่งต่อให้แผนตัดงบ
            $sql = "UPDATE {$this->table} SET status = 'pending_plan', current_assignee = 'plan', updated_at = NOW(){$source_clause} WHERE id = ?";
            $msg = "จ่ายเงินยืมไปราชการ และส่งต่อให้งานแผน";
            Notification::send($this->conn, 'plan', 'การเงินจ่ายเงินยืมไปราชการแล้ว', "รายการยืมไปราชการ {$amt} บาท รองานแผนตัดงบ", '../../views/plan/cut_budget.php');
        } else {
            // โอนเงินเบิกจ่ายปกติ -> เสร็จสิ้น
            $sql = "UPDATE {$this->table} SET status = 'completed', current_assignee = NULL, updated_at = NOW(){$source_clause} WHERE id = ?";
            $msg = "โอนเงินและปิดรายการเรียบร้อย";
            Notification::send($this->conn, 'plan', 'โอนเงินเบิกจ่ายเสร็จสิ้น', "โครงการ \"{$p_name}\" ยอด {$amt} บาท ได้รับการโอนเงินและปิดรายการแล้ว", '../../views/shared/tracking.php');
            Notification::send($this->conn, 'supply', 'โอนเงินเบิกจ่ายเสร็จสิ้น', "โครงการ \"{$p_name}\" ยอด {$amt} บาท ได้รับการโอนเงินและปิดรายการแล้ว", '../../views/shared/tracking.php');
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
        // Fetch transaction details
        $sql_select = "SELECT t.project_id, p.name as project_name 
                       FROM {$this->table} t 
                       LEFT JOIN projects p ON t.project_id = p.id 
                       WHERE t.id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();

        $sql = "UPDATE {$this->table} SET actual_amount = ?, status = 'pending_plan', current_assignee = 'plan', updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("di", $actual_amount, $transaction_id);
        
        if($stmt->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "บันทึกค่าใช้จ่ายจริง: {$actual_amount} และส่งให้งานแผน");
            
            $p_name = $t['project_name'] ?? "โครงการ";
            $amt = number_format($actual_amount, 2);
            Notification::send($this->conn, 'plan', 'พัสดุบันทึกค่าใช้จ่ายจริงแล้ว', "โครงการ \"{$p_name}\" ยอดใช้จริง {$amt} บาท รอฝ่ายแผนตัดงบประมาณ", '../../views/plan/cut_budget.php');
            
            return true;
        }
        return false;
    }
    
    // ตีกลับเอกสาร
    public function rejectTransaction(int $transaction_id, string $reason, int $user_id, string $current_role): bool {
        // Fetch transaction details
        $sql_select = "SELECT t.project_id, t.status, t.actual_amount, t.amount, p.name as project_name 
                       FROM {$this->table} t 
                       LEFT JOIN projects p ON t.project_id = p.id 
                       WHERE t.id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();
        
        if (!$t) return false;
        
        $new_status = 'pending_supply';
        $new_assignee = 'supply';
        
        // ถ้าเป็นการเงินตีกลับ แล้วรายการเป็นเงินยืมที่มาจากงานแผน ก็ให้ส่งกลับไปงานแผน?
        // ปกติให้ส่งกลับต้นทางคือพัสดุ (หรือตาม role แต่ default ให้กลับ supply)
        // หักยอด actual_amount คืนโครงการ ถ้าสถานะเป็น pending_finance (งานแผนเคยตัดงบไปแล้ว)
        if ($t['status'] === 'pending_finance') {
            $amount_to_subtract = $t['actual_amount'] ?? $t['amount'];
            $sql_proj = "UPDATE projects SET actual_amount = actual_amount - ? WHERE id = ?";
            $stmt_proj = $this->conn->prepare($sql_proj);
            $stmt_proj->bind_param("di", $amount_to_subtract, $t['project_id']);
            $stmt_proj->execute();
        }

        $sql = "UPDATE {$this->table} SET status = ?, current_assignee = ?, rejection_reason = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("sssi", $new_status, $new_assignee, $reason, $transaction_id);
        
        if($stmt->execute()) {
            $role_name = ($current_role === 'plan') ? 'งานแผน' : 'การเงิน';
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "{$role_name} ตีกลับเอกสาร: {$reason}");
            
            $p_name = $t['project_name'] ?? "โครงการ #{$t['project_id']}";
            Notification::send($this->conn, 'supply', 'รายการถูกตีกลับ', "โครงการ \"{$p_name}\" ถูกตีกลับโดย {$role_name} เหตุผล: {$reason}", '../../views/shared/tracking.php');
            
            return true;
        }
        return false;
    }
}
?>