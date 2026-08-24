<?php
// ไฟล์: controllers/TransactionController.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/AuditLog.php';
require_once __DIR__ . '/../helpers/Notification.php';

class TransactionController {
    // Constants for Status
    public const STATUS_PENDING_SUPPLY = 'pending_supply';
    public const STATUS_PENDING_PLAN = 'pending_plan';
    public const STATUS_PENDING_FINANCE = 'pending_finance';
    public const STATUS_COMPLETED = 'completed';

    // Constants for Assignee
    public const ASSIGNEE_SUPPLY = 'supply';
    public const ASSIGNEE_PLAN = 'plan';
    public const ASSIGNEE_FINANCE = 'finance';
    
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
                WHERE t.current_assignee = ? AND t.is_deleted = 0
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("s", $assignee);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }

    public function getTransactionsByAssigneeExcludingType(string $assignee, string $excludedType): array {
        $sql = "SELECT t.*, p.name as project_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                WHERE t.current_assignee = ? AND t.transaction_type != ? AND t.is_deleted = 0
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("ss", $assignee, $excludedType);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }
    
    // ดึงรายการเดินเรื่องตามประเภท (เช่น purchase, borrow)
    public function getAllTransactionsByType(string $type): array {
        $sql = "SELECT t.*, p.name as project_name, u.username as creator_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN user u ON t.created_by = u.id
                WHERE t.transaction_type = ? AND t.is_deleted = 0
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("s", $type);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }
    
    // ดึงรายการเดินเรื่องตามประเภท (หลายประเภท)
    public function getAllTransactionsByTypes(array $types): array {
        if (empty($types)) return [];
        $typesStr = "'" . implode("','", array_map([$this->conn, 'real_escape_string'], $types)) . "'";
        $sql = "SELECT t.*, p.name as project_name, u.username as creator_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN user u ON t.created_by = u.id
                WHERE t.transaction_type IN ($typesStr) AND t.is_deleted = 0
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }

    // ดึงรายการเดินเรื่องทั้งหมดสำหรับหน้า Tracking ของ ผอ.
    public function getAllTransactionsForTracking(): array {
        $sql = "SELECT t.*, p.name as project_name, u.username as creator_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN user u ON t.created_by = u.id
                WHERE t.is_deleted = 0
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }


    // สร้างรายการ (จองงบ)
    public function createTransaction(?int $project_id, int $created_by, string $type, float $amount, string $remark, ?int $funding_source_id = null): bool {
        
        $status = 'pending_plan'; 
        $assignee = 'plan';

        if ($type === 'purchase') {
            // ระบบใหม่: จัดซื้อ จะค้างอยู่ที่พัสดุก่อน จนกว่าพัสดุจะส่งให้แผน
            $status = 'pending_supply';
            $assignee = 'supply';
        }

        $sql = "INSERT INTO {$this->table} (project_id, created_by, transaction_type, amount, status, current_assignee, remark, actual_funding_source_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        
        $stmt->bind_param("iisdsssi", $project_id, $created_by, $type, $amount, $status, $assignee, $remark, $funding_source_id);
        
        if ($stmt->execute()) {
            $transaction_id = $this->conn->insert_id;
            
            $type_label = "จัดซื้อ";
            if ($type === 'borrow_trip') $type_label = "ยืมเงินไปราชการ";
            if ($type === 'borrow_project') $type_label = "ยืมเงินโครงการ";
            if ($type === 'borrow') $type_label = "ยืมเงิน";
            
            AuditLog::logAction($this->conn, $transaction_id, null, $created_by, "สร้างคำขอ: {$type_label} ยอดตั้งไว้ {$amount}");
            
            $formatted_amt = number_format($amount, 2);
            
            if ($type === 'purchase') {
                // Not sending notification to Plan yet, as it stays with Supply.
            } else {
                Notification::send($this->conn, 'plan', 'มีคำขอยืมเงินใหม่จากการเงิน', "ยอดเงิน {$formatted_amt} บาท รอแผนอนุมัติและเลือกโครงการ", '../../views/plan/approve_borrow.php');
            }

            return true;
        }
        return false;
    }
    
    // แก้ไขรายการคำขอ
    public function editTransaction(int $transaction_id, float $amount, string $remark, int $user_id): bool {
        $sql = "UPDATE {$this->table} SET amount = ?, remark = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        
        $stmt->bind_param("dsi", $amount, $remark, $transaction_id);
        
        if ($stmt->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "แก้ไขคำขอ: ปรับยอดเป็น {$amount}, หมายเหตุ: {$remark}");
            return true;
        }
        return false;
    }

    // แผนอนุมัติเงินยืมและจองงบ
    public function planApproveBorrow(int $transaction_id, ?int $project_id, float $amount, int $user_id): bool {
        // Fetch transaction
        $sql_select = "SELECT * FROM {$this->table} WHERE id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();
        
        if (!$t) return false;

        $proj_name = "ยืมเงินไปราชการ";
        if ($project_id) {
            $stmt_proj = $this->conn->prepare("SELECT allocated_amount, actual_amount, name FROM projects WHERE id = ?");
            $stmt_proj->bind_param("i", $project_id);
            $stmt_proj->execute();
            $proj = $stmt_proj->get_result()->fetch_assoc();
            
            if (!$proj) throw new Exception("ไม่พบข้อมูลโครงการ");
            
            if (($proj['actual_amount'] + $amount) > $proj['allocated_amount']) {
                throw new Exception("ยอดเงินเกินงบจริงคงเหลือที่ได้รับการจัดสรร");
            }
            
            // จองงบ (บวกเพิ่มไปใน actual_amount ก่อน)
            $sql_upd_proj = "UPDATE projects SET actual_amount = actual_amount + ? WHERE id = ?";
            $stmt_upd_proj = $this->conn->prepare($sql_upd_proj);
            $stmt_upd_proj->bind_param("di", $amount, $project_id);
            $stmt_upd_proj->execute();
            $proj_name = $proj['name'];
        }
        
        // Update transaction
        $sql_upd_trans = "UPDATE {$this->table} SET project_id = ?, amount = ?, status = 'pending_finance', current_assignee = 'finance', updated_at = NOW() WHERE id = ?";
        $stmt_upd_trans = $this->conn->prepare($sql_upd_trans);
        $stmt_upd_trans->bind_param("idi", $project_id, $amount, $transaction_id);
        
        if ($stmt_upd_trans->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "แผนอนุมัติเงินยืม: {$proj_name} จำนวน " . number_format($amount, 2));
            Notification::send($this->conn, 'finance', 'แผนอนุมัติเงินยืมแล้ว', "โครงการ \"{$proj_name}\" ยอด " . number_format($amount, 2) . " บาท รอการเงินโอนเบิกจ่าย", '../../views/finance/loans.php');
            return true;
        }
        return false;
    }

    // แผนเคลียร์เงินยืม (คืนเงินทอน)
    public function planClearBorrow(int $transaction_id, int $user_id): bool {
        // Fetch transaction details
        $sql_select = "SELECT t.project_id, t.amount, t.actual_amount, p.name as project_name 
                       FROM {$this->table} t 
                       LEFT JOIN projects p ON t.project_id = p.id 
                       WHERE t.id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();
        
        if (!$t) return false;
        
        $borrowed = $t['amount'];
        $spent = $t['actual_amount'];
        $refund = $borrowed - $spent;
        
        if ($t['project_id'] && $refund > 0) {
            // คืนเงินส่วนต่างเข้าโครงการ
            $sql = "UPDATE projects SET actual_amount = actual_amount - ? WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("di", $refund, $t['project_id']);
            $stmt->execute();
        }
        
        $sql = "UPDATE {$this->table} SET status = 'completed', current_assignee = NULL, updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $transaction_id);
        
        if($stmt->execute()) {
            $p_name = $t['project_name'] ?? "ยืมเงินราชการ";
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "แผนเคลียร์เงินยืม (คืนเงินทอน: " . number_format($refund, 2) . " บาท)");
            Notification::send($this->conn, 'supply', 'เคลียร์เงินยืมเสร็จสิ้น', "รายการ \"{$p_name}\" แผนเคลียร์เงินทอนเข้าระบบแล้ว", '../../views/shared/tracking.php');
            return true;
        }
        return false;
    }
    
    // งานแผนเลือกโครงการและตัดงบสำหรับคำขอจากพัสดุ
    public function planAssignProjectAndCutBudget(int $transaction_id, int $project_id, float $amount, int $user_id): bool {
        // Fetch transaction details
        $sql_select = "SELECT * FROM {$this->table} WHERE id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();
        
        if (!$t) return false;
        
        // Check project budget
        $stmt_proj = $this->conn->prepare("SELECT allocated_amount, actual_amount, name FROM projects WHERE id = ?");
        $stmt_proj->bind_param("i", $project_id);
        $stmt_proj->execute();
        $proj = $stmt_proj->get_result()->fetch_assoc();
        
        if (!$proj) throw new Exception("ไม่พบข้อมูลโครงการ");
        
        if (($proj['actual_amount'] + $amount) > $proj['allocated_amount']) {
            throw new Exception("ยอดเงินเกินงบจริงคงเหลือที่ได้รับการจัดสรร");
        }
        
        // 1. Update project actual amount
        $sql_upd_proj = "UPDATE projects SET actual_amount = actual_amount + ? WHERE id = ?";
        $stmt_upd_proj = $this->conn->prepare($sql_upd_proj);
        $stmt_upd_proj->bind_param("di", $amount, $project_id);
        $stmt_upd_proj->execute();
        
        // 2. Update transaction
        $sql_upd_trans = "UPDATE {$this->table} SET project_id = ?, amount = ?, actual_amount = ?, status = 'pending_finance', current_assignee = 'finance', updated_at = NOW() WHERE id = ?";
        $stmt_upd_trans = $this->conn->prepare($sql_upd_trans);
        $stmt_upd_trans->bind_param("iddi", $project_id, $amount, $amount, $transaction_id);
        
        if ($stmt_upd_trans->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "แผนเลือกโครงการและตัดงบ: {$proj['name']} จำนวน " . number_format($amount, 2));
            Notification::send($this->conn, 'finance', 'งานแผนตัดงบเรียบร้อยแล้ว', "โครงการ \"{$proj['name']}\" ยอด " . number_format($amount, 2) . " บาท รอการเงินโอนเบิกจ่าย", '../../views/finance/transfer.php');
            return true;
        }
        return false;
    }
    
    // งานแผนกดตัดงบ แล้วส่งเรื่องต่อให้การเงิน (กรณีมี project_id แล้ว เช่น เงินยืม)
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
        
        if (in_array($t['transaction_type'], ['borrow', 'borrow_project', 'borrow_trip']) && $t['status'] === 'pending_finance') {
            // จ่ายเงินยืม -> ส่งต่อให้พัสดุดำเนินการเคลียร์บิล
            $sql = "UPDATE {$this->table} SET status = 'pending_supply', current_assignee = 'supply', updated_at = NOW(){$source_clause} WHERE id = ?";
            $msg = "จ่ายเงินยืม และส่งต่อให้พัสดุเคลียร์บิล";
            Notification::send($this->conn, 'supply', 'การเงินจ่ายเงินยืมแล้ว', "รายการ \"{$p_name}\" ได้รับเงินยืม {$amt} บาท รอพัสดุเคลียร์บิล", '../../views/supply/borrows_clear.php');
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
        $sql_select = "SELECT t.project_id, t.transaction_type, p.name as project_name 
                       FROM {$this->table} t 
                       LEFT JOIN projects p ON t.project_id = p.id 
                       WHERE t.id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();

        $is_borrow = in_array($t['transaction_type'], ['borrow', 'borrow_project', 'borrow_trip']);
        $new_status = $is_borrow ? 'pending_plan_clear' : 'pending_plan';

        $sql = "UPDATE {$this->table} SET actual_amount = ?, status = ?, current_assignee = 'plan', updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("dsi", $actual_amount, $new_status, $transaction_id);
        
        if($stmt->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "บันทึกค่าใช้จ่ายจริง: {$actual_amount} และส่งให้งานแผน");
            
            $p_name = $t['project_name'] ?? "รายการยืมเงิน";
            $amt = number_format($actual_amount, 2);
            if ($is_borrow) {
                Notification::send($this->conn, 'plan', 'พัสดุเคลียร์บิลเงินยืมแล้ว', "รายการ \"{$p_name}\" ยอดใช้จริง {$amt} บาท รอแผนยืนยันคืนงบ/เคลียร์เงินยืม", '../../views/plan/clear_borrow.php');
            } else {
                Notification::send($this->conn, 'plan', 'พัสดุบันทึกค่าใช้จ่ายจริงแล้ว', "โครงการ \"{$p_name}\" ยอดใช้จริง {$amt} บาท รอฝ่ายแผนตัดงบประมาณ", '../../views/plan/cut_budget.php');
            }
            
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