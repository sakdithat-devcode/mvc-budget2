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
        $fiscal_year_id = (int)($_SESSION['fiscal_year_id'] ?? 0);
        $sql = "SELECT t.*, p.name as project_name, fs.name as funding_source_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
                WHERE t.current_assignee = ? AND t.is_deleted = 0 AND t.fiscal_year_id = $fiscal_year_id
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("s", $assignee);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }

    public function getTransactionsByAssigneeExcludingType(string $assignee, string $excludedType): array {
        $fiscal_year_id = (int)($_SESSION['fiscal_year_id'] ?? 0);
        $sql = "SELECT t.*, p.name as project_name, fs.name as funding_source_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
                WHERE t.current_assignee = ? AND t.transaction_type != ? AND t.is_deleted = 0 AND t.fiscal_year_id = $fiscal_year_id
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("ss", $assignee, $excludedType);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }
    
    // ดึงรายการเดินเรื่องตามประเภท (เช่น purchase, borrow)
    public function getAllTransactionsByType(string $type): array {
        $fiscal_year_id = (int)($_SESSION['fiscal_year_id'] ?? 0);
        $sql = "SELECT t.*, p.name as project_name, u.username as creator_name, fs.name as funding_source_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN user u ON t.created_by = u.id
                LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
                WHERE t.transaction_type = ? AND t.is_deleted = 0 AND t.fiscal_year_id = $fiscal_year_id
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
        $fiscal_year_id = (int)($_SESSION['fiscal_year_id'] ?? 0);
        $typesStr = "'" . implode("','", array_map([$this->conn, 'real_escape_string'], $types)) . "'";
        $sql = "SELECT t.*, p.name as project_name, u.username as creator_name, fs.name as funding_source_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN user u ON t.created_by = u.id
                LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
                WHERE t.transaction_type IN ($typesStr) AND t.is_deleted = 0 AND t.fiscal_year_id = $fiscal_year_id
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }

    // ดึงรายการเดินเรื่องทั้งหมดสำหรับหน้า Tracking ของ ผอ.
    public function getAllTransactionsForTracking(): array {
        $fiscal_year_id = (int)($_SESSION['fiscal_year_id'] ?? 0);
        $sql = "SELECT t.*, p.name as project_name, u.username as creator_name, fs.name as funding_source_name 
                FROM {$this->table} t 
                LEFT JOIN projects p ON t.project_id = p.id 
                LEFT JOIN user u ON t.created_by = u.id
                LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
                WHERE t.is_deleted = 0 AND t.fiscal_year_id = $fiscal_year_id
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }


    // สร้างรายการ (จองงบ)
    public function createTransaction(?int $project_id, int $created_by, string $type, float $amount, string $remark, ?int $funding_source_id = null): int|bool {
        
        $status = 'pending_plan'; 
        $assignee = 'plan';
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;

        // ให้รายการใหม่ส่งไปที่แผน (pending_plan) ทันทีตามที่ผู้ใช้ร้องขอ

        $sql = "INSERT INTO {$this->table} (project_id, created_by, transaction_type, amount, status, current_assignee, remark, actual_funding_source_id, fiscal_year_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        
        $stmt->bind_param("iisdssssi", $project_id, $created_by, $type, $amount, $status, $assignee, $remark, $funding_source_id, $fiscal_year_id);
        
        if ($stmt->execute()) {
            $transaction_id = $this->conn->insert_id;
            
            $type_label = "จัดซื้อ";
            if ($type === 'borrow_trip') $type_label = "ยืมเงินไปราชการ";
            if ($type === 'borrow_project') $type_label = "ยืมเงินโครงการ";
            if ($type === 'borrow') $type_label = "ยืมเงิน";
            
            AuditLog::logAction($this->conn, $transaction_id, null, $created_by, "สร้างคำขอ: {$type_label} ยอดตั้งไว้ {$amount}");
            
            $formatted_amt = number_format($amount, 0);
            
            $desc = !empty($remark) ? $remark : "ไม่มีชื่อรายการ";
            if ($type === 'purchase') {
                Notification::send($this->conn, 'plan', 'มีคำขอจัดซื้อใหม่', "รายการ \"{$desc}\" ยอดเงิน {$formatted_amt} บาท รอแผนเลือกโครงการและตัดงบ", '../../views/plan/cut_budget.php');
            } elseif ($type === 'borrow_project') {
                Notification::send($this->conn, 'plan', 'มีคำขอยืมเงินโครงการ', "รายการ \"{$desc}\" ยอดเงิน {$formatted_amt} บาท รอแผนเลือกโครงการและอนุมัติ", '../../views/plan/clear_borrow.php');
            } else {
                Notification::send($this->conn, 'plan', 'มีคำขอยืมเงินไปราชการจากการเงิน', "รายการ \"{$desc}\" ยอดเงิน {$formatted_amt} บาท รอแผนอนุมัติ", '../../views/plan/approve_borrow.php');
            }

            return $transaction_id;
        }
        return false;
    }
    
    // การเงินสร้างรายการยืมเงินและโอนเงินทันที (ไม่ต้องรออนุมัติ ตัดยอดจากแหล่งเงินทันที และส่งเรื่องต่อไปตามประเภทการยืม)
    public function financeCreateDirectBorrow(int $created_by, string $type, float $amount, string $remark, int $funding_source_id, ?int $project_id = null): int|bool {
        if ($type === 'borrow_trip') {
            // 1. ยืมไปราชการ: การเงินโอนเงินแล้ว ส่งไปแผนให้ตัดงบ/ทำรายการไว้
            $status = 'pending_plan';
            $assignee = 'plan';
        } else {
            // 2. ยืมเงินโครงการ: การเงินโอนเงินแล้ว ต้องให้พัสดุทำการจัดซื้อจัดจ้างด้วย
            $status = 'pending_supply';
            $assignee = 'supply';
        }
        
        // Fetch funding source name
        $fs_name = 'แหล่งเงิน';
        $sql_fs = "SELECT name FROM funding_sources WHERE id = ?";
        $stmt_fs = $this->conn->prepare($sql_fs);
        if ($stmt_fs) {
            $stmt_fs->bind_param("i", $funding_source_id);
            $stmt_fs->execute();
            $fs_res = $stmt_fs->get_result()->fetch_assoc();
            if ($fs_res) $fs_name = $fs_res['name'];
        }

        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;
        $sql = "INSERT INTO {$this->table} (project_id, created_by, transaction_type, amount, status, current_assignee, remark, actual_funding_source_id, is_finance_paid, fiscal_year_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        
        $stmt->bind_param("iisdssssi", $project_id, $created_by, $type, $amount, $status, $assignee, $remark, $funding_source_id, $fiscal_year_id);
        
        if ($stmt->execute()) {
            $transaction_id = $this->conn->insert_id;
            
            $type_label = ($type === 'borrow_trip') ? "ยืมเงินไปราชการ" : (($type === 'borrow_project') ? "ยืมเงินโครงการ" : "ยืมเงิน");
            $formatted_amt = number_format($amount, 0);
            
            AuditLog::logAction($this->conn, $transaction_id, null, $created_by, "การเงินอนุมัติและโอนเงินยืมทันที: {$type_label} ยอด ฿{$formatted_amt} (ตัดจาก: {$fs_name})");
            
            if ($type === 'borrow_trip') {
                Notification::send($this->conn, 'plan', 'การเงินโอนจ่ายเงินยืมไปราชการแล้ว', "รายการ \"{$remark}\" ยอด {$formatted_amt} บาท รอแผนบันทึกตัดงบประมาณ", '../../views/plan/approve_borrow.php');
            } else {
                Notification::send($this->conn, 'plan', 'มีรายการยืมเงินโครงการ (การเงินโอนแล้ว)', "รายการ \"{$remark}\" ยอด {$formatted_amt} บาท รอแผนบันทึกตัดงบประมาณ", '../../views/plan/cut_budget.php');
            }
            
            return $transaction_id;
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
        try {
            $this->conn->begin_transaction();
            // Fetch transaction
            $sql_select = "SELECT t.*, fs.name as funding_source_name FROM {$this->table} t LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id WHERE t.id = ?";
            $stmt_select = $this->conn->prepare($sql_select);
            $stmt_select->bind_param("i", $transaction_id);
            $stmt_select->execute();
            $t = $stmt_select->get_result()->fetch_assoc();
            
            if (!$t) {
                $this->conn->rollback();
                return false;
            }

            $fs_name = $t['funding_source_name'] ?? 'เงินรายได้สถานศึกษา';
            $proj_name = !empty($t['remark']) ? $t['remark'] . " ({$fs_name})" : "เงินยืม ({$fs_name})";

            if ($project_id && $project_id > 0) {
                $stmt_proj = $this->conn->prepare("SELECT allocated_amount, actual_amount, name FROM projects WHERE id = ?");
                $stmt_proj->bind_param("i", $project_id);
                $stmt_proj->execute();
                $proj = $stmt_proj->get_result()->fetch_assoc();
                
                if (!$proj) throw new Exception("ไม่พบข้อมูลโครงการ");
                
                if (($proj['actual_amount'] + $amount) > $proj['allocated_amount']) {
                    throw new Exception("ยอดเงินเกินงบจริงคงเหลือที่ได้รับการจัดสรร");
                }
                
                $sql_upd_proj = "UPDATE projects SET actual_amount = actual_amount + ? WHERE id = ?";
                $stmt_upd_proj = $this->conn->prepare($sql_upd_proj);
                $stmt_upd_proj->bind_param("di", $amount, $project_id);
                $stmt_upd_proj->execute();
                $proj_name = $proj['name'];
                $fs_id = $proj['funding_source_id'] ?? 1; // Default to 1 (งบประมาณ)
            } else {
                $project_id = null;
                $fs_id = $t['actual_funding_source_id'] ?? 2;
            }
            
            $is_paid = isset($t['is_finance_paid']) && $t['is_finance_paid'] == 1;
            $new_status = $is_paid ? 'completed' : 'pending_finance';
            $new_assignee = $is_paid ? 'completed' : 'finance';
            
            // Update transaction
            $sql_upd_trans = "UPDATE {$this->table} SET project_id = ?, amount = ?, actual_amount = ?, status = ?, current_assignee = ?, actual_funding_source_id = ?, updated_at = NOW() WHERE id = ?";
            $stmt_upd_trans = $this->conn->prepare($sql_upd_trans);
            $stmt_upd_trans->bind_param("iddssii", $project_id, $amount, $amount, $new_status, $new_assignee, $fs_id, $transaction_id);
            
            if ($stmt_upd_trans->execute()) {
                if ($is_paid) {
                    AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "แผนอนุมัติเงินยืม (เสร็จสิ้น): {$proj_name} จำนวน " . number_format($amount, 0));
                } else {
                    AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "แผนอนุมัติเงินยืม: {$proj_name} จำนวน " . number_format($amount, 0));
                    Notification::send($this->conn, 'finance', 'แผนอนุมัติเงินยืมแล้ว', "รายการ \"{$proj_name}\" ยอด " . number_format($amount, 0) . " บาท รอการเงินโอนเบิกจ่าย", '../../views/finance/loans.php');
                }
                $this->conn->commit();
                return true;
            }
            $this->conn->rollback();
            return false;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }

    // แผนเคลียร์เงินยืม (คืนเงินทอน)
    public function planClearBorrow(int $transaction_id, int $user_id, ?int $project_id = null): bool {
        try {
            $this->conn->begin_transaction();
            // Fetch transaction details
            $sql_select = "SELECT t.project_id, t.amount, t.actual_amount, t.transaction_type, p.name as project_name, fs.name as funding_source_name 
                           FROM {$this->table} t 
                           LEFT JOIN projects p ON t.project_id = p.id 
                           LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
                           WHERE t.id = ?";
            $stmt_select = $this->conn->prepare($sql_select);
            $stmt_select->bind_param("i", $transaction_id);
            $stmt_select->execute();
            $t = $stmt_select->get_result()->fetch_assoc();
            
            if (!$t) {
                $this->conn->rollback();
                return false;
            }
            
            $borrowed = $t['amount'];
            $spent = $t['actual_amount'] ?? 0;
            $refund = $borrowed - $spent;
            $type = $t['transaction_type'];
            
            // ถ้ามีการส่ง project_id มาใหม่ ให้ยึดตามที่ส่งมา (สำหรับการเลือกโครงการใหม่)
            $final_project_id = $project_id ?: $t['project_id'];
            
            if ($final_project_id) {
                if ($type === 'borrow_project') {
                    // สำหรับ borrow_project ยังไม่เคยตัดงบ (ไม่ได้ผ่าน cut_budget.php) 
                    // ดังนั้นต้องตัดงบ "ยอดที่ใช้จ่ายจริง" ออกจากโครงการ
                    $sql = "UPDATE projects SET actual_amount = actual_amount + ? WHERE id = ?";
                    $stmt = $this->conn->prepare($sql);
                    $stmt->bind_param("di", $spent, $final_project_id);
                    $stmt->execute();
                } else {
                    // สำหรับ borrow และ borrow_trip เคยตัดงบไปเต็มจำนวน (amount) ตั้งแต่ตอนอนุมัติแล้ว 
                    // ดังนั้นต้องคืนเงินทอน (refund) เข้าโครงการ
                    if ($refund > 0) {
                        $sql = "UPDATE projects SET actual_amount = actual_amount - ? WHERE id = ?";
                        $stmt = $this->conn->prepare($sql);
                        $stmt->bind_param("di", $refund, $final_project_id);
                        $stmt->execute();
                    }
                }
            }
            
            $sql = "UPDATE {$this->table} SET project_id = ?, status = 'completed', current_assignee = NULL, updated_at = NOW() WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                $this->conn->rollback();
                return false;
            }
            $stmt->bind_param("ii", $final_project_id, $transaction_id);
            
            if($stmt->execute()) {
                $p_name = !empty($t['remark']) ? $t['remark'] : ($t['project_name'] ?? ($t['funding_source_name'] ?? "รายการเงินยืม"));
                AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "แผนเคลียร์เงินยืม (คืนเงินทอน: " . number_format($refund, 0) . " บาท)");
                Notification::send($this->conn, 'supply', 'เคลียร์เงินยืมเสร็จสิ้น', "รายการ \"{$p_name}\" แผนเคลียร์เงินทอนเข้าระบบแล้ว", '../../views/shared/tracking.php');
                $this->conn->commit();
                return true;
            }
            $this->conn->rollback();
            return false;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }
    
    // งานแผนเลือกโครงการและตัดงบสำหรับคำขอจากพัสดุ
    public function planAssignProjectAndCutBudget(int $transaction_id, ?int $project_id, float $amount, int $user_id): bool {
        try {
            $this->conn->begin_transaction();
            // Fetch transaction details
            $sql_select = "SELECT t.*, fs.name as funding_source_name FROM {$this->table} t LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id WHERE t.id = ?";
            $stmt_select = $this->conn->prepare($sql_select);
            $stmt_select->bind_param("i", $transaction_id);
            $stmt_select->execute();
            $t = $stmt_select->get_result()->fetch_assoc();
            
            if (!$t) {
                $this->conn->rollback();
                return false;
            }
            
            $remark_text = !empty($t['remark']) ? $t['remark'] : "รายการจัดซื้อ/ยืมเงิน";
            
            if ($project_id && $project_id > 0) {
                // Check project budget
                $stmt_proj = $this->conn->prepare("SELECT allocated_amount, actual_amount, name, funding_source_id FROM projects WHERE id = ?");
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
                $proj_name = $proj['name'];
                $p_name = "{$remark_text} ({$proj_name})";
                $fs_id = $proj['funding_source_id'] ?? 1; // Default to 1
            } else {
                $project_id = null;
                $fs_name = $t['funding_source_name'] ?? 'เงินรายได้สถานศึกษา';
                $fs_id = $t['actual_funding_source_id'] ?? 2; // Default to Income
                $p_name = "{$remark_text} ({$fs_name})";
            }
            
            $is_paid = isset($t['is_finance_paid']) && $t['is_finance_paid'] == 1;
            $new_status = $is_paid ? 'completed' : 'pending_finance';
            $new_assignee = $is_paid ? 'completed' : 'finance';
            
            // 2. Update transaction
            $sql_upd_trans = "UPDATE {$this->table} SET project_id = ?, amount = ?, actual_amount = ?, status = ?, current_assignee = ?, actual_funding_source_id = ?, updated_at = NOW() WHERE id = ?";
            $stmt_upd_trans = $this->conn->prepare($sql_upd_trans);
            $stmt_upd_trans->bind_param("iddssii", $project_id, $amount, $amount, $new_status, $new_assignee, $fs_id, $transaction_id);
            
            if ($stmt_upd_trans->execute()) {
                if ($is_paid) {
                    AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "แผนเลือกโครงการและตัดงบ (เสร็จสิ้น): {$p_name} จำนวน " . number_format($amount, 0));
                } else {
                    AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "แผนเลือกโครงการและตัดงบ: {$p_name} จำนวน " . number_format($amount, 0));
                    Notification::send($this->conn, 'finance', 'งานแผนตัดงบเรียบร้อยแล้ว', "รายการ \"{$p_name}\" ยอด " . number_format($amount, 0) . " บาท รอการเงินโอนเบิกจ่าย", '../../views/finance/transfer.php');
                }
                $this->conn->commit();
                return true;
            }
            $this->conn->rollback();
            return false;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }
    
    // งานแผนกดตัดงบ แล้วส่งเรื่องต่อให้การเงิน (กรณีมี project_id แล้ว เช่น เงินยืม)
    public function planCutBudgetAndSendToFinance(int $transaction_id, int $user_id): bool {
        try {
            $this->conn->begin_transaction();
            // Fetch transaction details
            $sql_select = "SELECT t.project_id, t.transaction_type, t.actual_amount, t.amount, t.actual_funding_source_id, t.remark, p.name as project_name, p.allocated_amount, p.actual_amount as p_actual, p.funding_source_id as p_fs_id 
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

            $fs_id = ($t && isset($t['p_fs_id'])) ? $t['p_fs_id'] : ($t['actual_funding_source_id'] ?? 1);
            if ($fs_id === null) $fs_id = 1;

            $is_paid = isset($t['is_finance_paid']) && $t['is_finance_paid'] == 1;
            $new_status = $is_paid ? 'completed' : 'pending_finance';
            $new_assignee = $is_paid ? 'completed' : 'finance';

            $sql = "UPDATE {$this->table} SET status = ?, current_assignee = ?, actual_funding_source_id = ?, updated_at = NOW() WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                $this->conn->rollback();
                return false;
            }
            $stmt->bind_param("ssii", $new_status, $new_assignee, $fs_id, $transaction_id);
            
            if($stmt->execute()) {
                $p_name = !empty($t['remark']) ? $t['remark'] : ($t['project_name'] ?? ($t['funding_source_name'] ?? "รายการ #{$transaction_id}"));
                $amt = number_format($t['actual_amount'] ?? $t['amount'] ?? 0, 0);
                
                if ($is_paid) {
                    AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "งานแผนตัดงบ (เสร็จสิ้น)");
                } else {
                    AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "งานแผนตัดงบและส่งเรื่องให้การเงิน");
                    Notification::send($this->conn, 'finance', 'งานแผนตัดงบ/อนุมัติเรียบร้อยแล้ว', "รายการ \"{$p_name}\" ยอด {$amt} บาท รอการเงินโอนเบิกจ่าย", '../../views/finance/transfer.php');
                }
                
                $this->conn->commit();
                return true;
            }
            $this->conn->rollback();
            return false;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }
    
    // การเงินโอนเงินและปิดรายการ หรือถ้าเป็นเงินยืมให้ส่งไปพัสดุ
    public function financeTransferMoneyAndComplete(int $transaction_id, int $user_id, int $funding_source_id = null): bool {
        try {
            $this->conn->begin_transaction();
            // Fetch transaction details
            $sql_select = "SELECT t.transaction_type, t.status, t.actual_amount, t.amount, t.remark, p.name as project_name 
                           FROM {$this->table} t 
                           LEFT JOIN projects p ON t.project_id = p.id 
                           WHERE t.id = ?";
            $stmt_select = $this->conn->prepare($sql_select);
            $stmt_select->bind_param("i", $transaction_id);
            $stmt_select->execute();
            $t = $stmt_select->get_result()->fetch_assoc();
            
            if (!$t) {
                $this->conn->rollback();
                return false;
            }
            
            $source_clause = $funding_source_id ? ", actual_funding_source_id = {$funding_source_id}" : "";
            $p_name = !empty($t['remark']) ? $t['remark'] : ($t['project_name'] ?? "รายการ #{$transaction_id}");
            $amt = number_format($t['actual_amount'] ?? $t['amount'] ?? 0, 0);
            
            if ($t['transaction_type'] === 'borrow_trip' && $t['status'] === 'pending_finance') {
                // จ่ายเงินยืมไปราชการ -> ส่งต่อให้พัสดุดำเนินการเคลียร์บิล
                $sql = "UPDATE {$this->table} SET status = 'pending_supply', current_assignee = 'supply', is_finance_paid = 1, updated_at = NOW(){$source_clause} WHERE id = ?";
                $msg = "จ่ายเงินยืมไปราชการ และส่งต่อให้พัสดุเคลียร์บิล";
                Notification::send($this->conn, 'supply', 'การเงินจ่ายเงินยืมแล้ว', "รายการ \"{$p_name}\" ได้รับเงินยืม {$amt} บาท รอพัสดุเคลียร์บิล", '../../views/supply/borrows_clear.php');
            } else {
                // โอนเงินเบิกจ่ายปกติ / ยืมเงินโครงการที่ผ่านพัสดุและแผนมาแล้ว -> เสร็จสิ้น
                $sql = "UPDATE {$this->table} SET status = 'completed', current_assignee = NULL, is_finance_paid = 1, updated_at = NOW(){$source_clause} WHERE id = ?";
                $msg = "โอนเงินและปิดรายการเรียบร้อย";
                Notification::send($this->conn, 'plan', 'โอนเงินเบิกจ่ายเสร็จสิ้น', "รายการ \"{$p_name}\" ยอด {$amt} บาท ได้รับการโอนเงินและปิดรายการแล้ว", '../../views/shared/tracking.php');
                Notification::send($this->conn, 'supply', 'โอนเงินเบิกจ่ายเสร็จสิ้น', "รายการ \"{$p_name}\" ยอด {$amt} บาท ได้รับการโอนเงินและปิดรายการแล้ว", '../../views/shared/tracking.php');
            }
            
            $stmt = $this->conn->prepare($sql);
            if (!$stmt) {
                $this->conn->rollback();
                return false;
            }
            $stmt->bind_param("i", $transaction_id);
            
            if($stmt->execute()) {
                AuditLog::logAction($this->conn, $transaction_id, null, $user_id, $msg);
                $this->conn->commit();
                return true;
            }
            $this->conn->rollback();
            return false;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }
    
    // พัสดุบันทึกค่าใช้จ่ายและส่งให้งานแผน (รองรับทั้งขั้นตอนจัดซื้อเริ่มต้น และขั้นตอนเคลียร์เงินยืม)
    public function supplyCompleteAndSendToPlan(int $transaction_id, float $actual_amount, int $user_id, bool $is_clearing = false): bool {
        // Fetch transaction details
        $sql_select = "SELECT t.*, p.name as project_name, fs.name as funding_source_name 
                       FROM {$this->table} t 
                       LEFT JOIN projects p ON t.project_id = p.id 
                       LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
                       WHERE t.id = ?";
        $stmt_select = $this->conn->prepare($sql_select);
        $stmt_select->bind_param("i", $transaction_id);
        $stmt_select->execute();
        $t = $stmt_select->get_result()->fetch_assoc();

        if (!$t) return false;

        $new_status = $is_clearing ? 'pending_plan_clear' : 'pending_plan';

        $sql = "UPDATE {$this->table} SET actual_amount = ?, status = ?, current_assignee = 'plan', updated_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("dsi", $actual_amount, $new_status, $transaction_id);
        
        if($stmt->execute()) {
            AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "บันทึกค่าใช้จ่ายจริง: " . number_format($actual_amount, 0) . " และส่งให้งานแผน");
            
            $p_name = $t['project_name'] ?? ($t['remark'] ?? ($t['funding_source_name'] ?? "รายการยืมเงิน/จัดซื้อ"));
            $amt = number_format($actual_amount, 0);
            if ($is_clearing) {
                Notification::send($this->conn, 'plan', 'พัสดุเคลียร์บิลเงินยืมแล้ว', "รายการ \"{$p_name}\" ยอดใช้จริง {$amt} บาท รอแผนยืนยันคืนงบ/เคลียร์เงินยืม", '../../views/plan/clear_borrow.php');
            } else {
                Notification::send($this->conn, 'plan', 'พัสดุบันทึกค่าใช้จ่ายจริงแล้ว', "รายการ \"{$p_name}\" ยอดใช้จริง {$amt} บาท รอฝ่ายแผนตัดงบประมาณ/อนุมัติ", '../../views/plan/cut_budget.php');
            }
            
            return true;
        }
        return false;
    }
    
    // ตีกลับเอกสาร
    public function rejectTransaction(int $transaction_id, string $reason, int $user_id, string $current_role): bool {
        try {
            $this->conn->begin_transaction();
            // Fetch transaction details
            $sql_select = "SELECT t.project_id, t.status, t.actual_amount, t.amount, t.remark, p.name as project_name 
                           FROM {$this->table} t 
                           LEFT JOIN projects p ON t.project_id = p.id 
                           WHERE t.id = ?";
            $stmt_select = $this->conn->prepare($sql_select);
            $stmt_select->bind_param("i", $transaction_id);
            $stmt_select->execute();
            $t = $stmt_select->get_result()->fetch_assoc();
            
            if (!$t) {
                $this->conn->rollback();
                return false;
            }
            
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
            if (!$stmt) {
                $this->conn->rollback();
                return false;
            }
            $stmt->bind_param("sssi", $new_status, $new_assignee, $reason, $transaction_id);
            
            if($stmt->execute()) {
                $role_name = ($current_role === 'plan') ? 'งานแผน' : 'การเงิน';
                AuditLog::logAction($this->conn, $transaction_id, null, $user_id, "{$role_name} ตีกลับเอกสาร: {$reason}");
                
                $p_name = $t['project_name'] ?? "โครงการ #{$t['project_id']}";
                Notification::send($this->conn, 'supply', 'รายการถูกตีกลับ', "โครงการ \"{$p_name}\" ถูกตีกลับโดย {$role_name} เหตุผล: {$reason}", '../../views/shared/tracking.php');
                
                $this->conn->commit();
                return true;
            }
            $this->conn->rollback();
            return false;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }
    
    // ดึงรายการเดินเรื่องทั้งหมดตาม project_id
    public function getTransactionsByProject(int $project_id): array {
        $sql = "SELECT t.*, u.username as creator_name, fs.name as funding_source_name 
                FROM {$this->table} t 
                LEFT JOIN user u ON t.created_by = u.id
                LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
                WHERE t.project_id = ? AND t.is_deleted = 0
                ORDER BY t.id DESC";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];
    }
}
?>