<?php
// ไฟล์: controllers/BudgetController.php
// จัดการการสร้างหมวดหมู่งบ และเพิ่มโครงการ

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/AuditLog.php';

class BudgetController {
    private $conn;
    private $table = 'projects';
    
    public function __construct($conn) {
        $this->conn = $conn;
    }
    
    /**
     * ฟังก์ชัน: ดูรายการโครงการทั้งหมด
     */
    public function getAllProjects() {
        $sql = "SELECT p.*, bc.name as category_name, fs.name as funding_source_name, et.name as expenditure_type_name
                FROM {$this->table} p 
                LEFT JOIN budget_categories bc ON p.category_id = bc.id 
                LEFT JOIN funding_sources fs ON p.funding_source_id = fs.id
                LEFT JOIN expenditure_types et ON p.expenditure_type_id = et.id
                ORDER BY p.id DESC";
        $result = $this->conn->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * ฟังก์ชัน: ดูรายการหมวดหมู่ทั้งหมด
     */
    public function getAllCategories() {
        $sql = "SELECT * FROM budget_categories ORDER BY id";
        $result = $this->conn->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getFundingSources() {
        $sql = "SELECT * FROM funding_sources ORDER BY id";
        $result = $this->conn->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getExpenditureTypes() {
        $sql = "SELECT * FROM expenditure_types ORDER BY id";
        $result = $this->conn->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * ฟังก์ชัน: เพิ่มหมวดหมู่งบตายตัว (เป็นแค่หัวข้อ ไม่เก็บงบ)
     */
    public function addCategory(string $name, string $icon = 'bi-folder'): bool {
        $sql = "INSERT INTO budget_categories (name, icon) VALUES (?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("ss", $name, $icon);
        return $stmt->execute();
    }
    
    /**
     * ฟังก์ชัน: ลบหมวดหมู่งบตายตัว
     */
    public function deleteCategory(int $category_id): bool {
        // ตรวจสอบว่ามีโครงการใช้งานหมวดหมู่นี้อยู่หรือไม่
        $check_sql = "SELECT id FROM {$this->table} WHERE category_id = ?";
        $check_stmt = $this->conn->prepare($check_sql);
        $check_stmt->bind_param("i", $category_id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            return false; // ไม่สามารถลบได้เพราะมีโครงการใช้งานอยู่
        }
        
        $sql = "DELETE FROM budget_categories WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $category_id);
        return $stmt->execute();
    }
    
    /**
     * ฟังก์ชัน: ดูโครงการตามหมวดหมู่
     */
    public function getProjectsByCategory($category_id) {
        $sql = "SELECT * FROM {$this->table} WHERE category_id = ? AND status = 'active'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * ฟังก์ชัน: เพิ่มโครงการใหม่ (สิทธิ์: Plan)
     */
    public function addProject(int $category_id, string $name, float $estimated_amount, int $created_by, $funding_source_id = null, $other_funding_source = null, $expenditure_type_id = null): int|false {
        $status = 'active';
        $actual_amount = 0.0;
        
        $sql = "INSERT INTO {$this->table} (category_id, name, estimated_amount, actual_amount, status, funding_source_id, other_funding_source, expenditure_type_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("isddisii", $category_id, $name, $estimated_amount, $actual_amount, $status, $funding_source_id, $other_funding_source, $expenditure_type_id);
        
        if ($stmt->execute()) {
            $project_id = $this->conn->insert_id;
            
            // Seed the initial amount to the first active period
            $pRes = $this->conn->query("SELECT id FROM budget_periods WHERE status = 'active' ORDER BY order_num ASC LIMIT 1");
            if ($pRes && $pRow = $pRes->fetch_assoc()) {
                $periodId = $pRow['id'];
                $seedSql = "INSERT INTO project_installments (project_id, period_id, amount) VALUES (?, ?, ?)";
                $seedStmt = $this->conn->prepare($seedSql);
                $seedStmt->bind_param("iid", $project_id, $periodId, $estimated_amount);
                $seedStmt->execute();
            }

            // บันทึก Audit Log
            AuditLog::logAction(
                $this->conn,
                null,
                $project_id,
                $created_by,
                "เพิ่มโครงการใหม่: {$name} (หมวดหมู่ ID: {$category_id})"
            );
            
            return $project_id;
        }
        return false;
    }
    
    /**
     * ฟังก์ชัน: ปรับปรุงยอดงบประมาณจริง (สิทธิ์: Supply)
     */
    public function updateActualAmount(int $project_id, float $actual_amount, int $updated_by): bool {
        $sql = "UPDATE {$this->table} SET actual_amount = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("di", $actual_amount, $project_id);
        
        if ($stmt->execute()) {
            AuditLog::logAction(
                $this->conn,
                null,
                $project_id,
                $updated_by,
                "ปรับปรุงยอดงบประมาณจริงของโครงการ ID: {$project_id}"
            );
            return true;
        }
        return false;
    }

    /**
     * ฟังก์ชัน: แก้ไขโครงการ (สิทธิ์: Plan)
     */
    public function editProject(int $project_id, int $category_id, string $name, float $estimated_amount, int $updated_by, $funding_source_id = null, $other_funding_source = null, $expenditure_type_id = null): bool {
        $sql = "UPDATE {$this->table} SET category_id = ?, name = ?, estimated_amount = ?, funding_source_id = ?, other_funding_source = ?, expenditure_type_id = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("isdisii", $category_id, $name, $estimated_amount, $funding_source_id, $other_funding_source, $expenditure_type_id, $project_id);
        
        if ($stmt->execute()) {
            AuditLog::logAction($this->conn, null, $project_id, $updated_by, "แก้ไขข้อมูลโครงการ: {$name}");
            return true;
        }
        return false;
    }

    /**
     * ฟังก์ชัน: ลบโครงการ (ลบได้เฉพาะโครงการที่ยังไม่มีการเบิกจ่ายจริง)
     */
    public function deleteProject(int $project_id, int $deleted_by): bool {
        // ตรวจสอบว่ามีการใช้จ่ายไปแล้วหรือไม่
        $check_sql = "SELECT actual_amount FROM {$this->table} WHERE id = ?";
        $check_stmt = $this->conn->prepare($check_sql);
        $check_stmt->bind_param("i", $project_id);
        $check_stmt->execute();
        $res = $check_stmt->get_result()->fetch_assoc();

        if (!$res || $res['actual_amount'] > 0) {
            return false; // ห้ามลบถ้ามีการเบิกจ่ายแล้ว
        }

        // ลบจาก project_installments ก่อน
        $this->conn->query("DELETE FROM project_installments WHERE project_id = $project_id");

        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $project_id);
        
        if ($stmt->execute()) {
            AuditLog::logAction($this->conn, null, null, $deleted_by, "ลบโครงการ ID: {$project_id}");
            return true;
        }
        return false;
    }

    /**
     * ฟังก์ชัน: ตัดงบประมาณ (สิทธิ์: Plan)
     */
    public function cutBudget(int $project_id, int $user_id): bool {
        $sql = "UPDATE {$this->table} SET status = 'inactive' WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $project_id);
        if ($stmt->execute()) {
            AuditLog::logAction($this->conn, null, $project_id, $user_id, "ตัดงบประมาณและปิดโครงการ ID: {$project_id}");
            return true;
        }
        return false;
    }

    /**
     * ฟังก์ชัน: ปรับปรุงงบประมาณ (เพิ่ม/ลดงบประมาณ)
     */
    public function adjustBudget(int $project_id, float $amount, string $type, int $user_id): bool {
        $project = $this->getProjectDetail($project_id);
        if (!$project) return false;

        $new_amount = $project['estimated_amount'];
        if ($type === 'increase') {
            $new_amount += $amount;
        } elseif ($type === 'decrease') {
            $new_amount -= $amount;
        }

        $sql = "UPDATE {$this->table} SET estimated_amount = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("di", $new_amount, $project_id);
        if ($stmt->execute()) {
            $action_text = $type === 'increase' ? "เพิ่มงบประมาณ" : "ลดงบประมาณ";
            AuditLog::logAction($this->conn, null, $project_id, $user_id, "{$action_text} จำนวน {$amount} ของโครงการ ID: {$project_id}");
            return true;
        }
        return false;
    }
    
    /**
     * ฟังก์ชัน: ดู Dashboard ภาพรวม (สิทธิ์: Director)
     */
    public function getDashboardSummary() {
        $sql = "SELECT 
                    bc.id,
                    bc.name as category_name,
                    COUNT(p.id) as project_count,
                    SUM(p.estimated_amount) as total_estimated,
                    SUM(p.actual_amount) as total_actual,
                    (SUM(p.estimated_amount) - SUM(p.actual_amount)) as remaining_budget
                FROM budget_categories bc
                LEFT JOIN {$this->table} p ON bc.id = p.category_id
                GROUP BY bc.id, bc.name
                ORDER BY bc.id";
        
        $result = $this->conn->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * ฟังก์ชัน: ดูรายละเอียดโครงการ (Drill-down)
     */
    public function getProjectDetail($project_id) {
        $sql = "SELECT p.*, bc.name as category_name, fs.name as funding_source_name, et.name as expenditure_type_name
                FROM {$this->table} p 
                LEFT JOIN budget_categories bc ON p.category_id = bc.id 
                LEFT JOIN funding_sources fs ON p.funding_source_id = fs.id
                LEFT JOIN expenditure_types et ON p.expenditure_type_id = et.id
                WHERE p.id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
    /**
     * ฟังก์ชัน: จัดการงวด (Periods)
     */
    public function getActivePeriods() {
        $sql = "SELECT * FROM budget_periods WHERE status = 'active' ORDER BY order_num, id";
        $result = $this->conn->query($sql);
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function addPeriod(string $name): bool {
        // หา order_num สูงสุด
        $res = $this->conn->query("SELECT MAX(order_num) as max_order FROM budget_periods");
        $row = $res->fetch_assoc();
        $order = ($row['max_order'] ?? 0) + 1;
        
        $sql = "INSERT INTO budget_periods (name, order_num) VALUES (?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("si", $name, $order);
        return $stmt->execute();
    }

    public function deletePeriod(int $id): bool {
        // ลบงวด (จะลบข้อมูลใน project_installments ด้วยเพราะมี ON DELETE CASCADE)
        $sql = "DELETE FROM budget_periods WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $result = $stmt->execute();
        
        if ($result) {
            // อัปเดตยอดรวมให้ทุกโครงการใหม่
            $this->conn->query("
                UPDATE projects p 
                SET estimated_amount = (
                    SELECT COALESCE(SUM(amount), 0) 
                    FROM project_installments 
                    WHERE project_id = p.id
                )
            ");
        }
        return $result;
    }

    /**
     * ฟังก์ชัน: ดึงข้อมูลตาราง Matrix แจกแจงงวด
     */
    public function getInstallmentMatrix() {
        // ดึงโครงการทั้งหมดและงวดที่เกี่ยวข้อง
        $sql = "SELECT p.id as project_id, p.name as project_name, p.category_id, bc.name as category_name,
                       pi.period_id, pi.amount
                FROM projects p
                LEFT JOIN budget_categories bc ON p.category_id = bc.id
                LEFT JOIN project_installments pi ON p.id = pi.project_id
                WHERE p.status = 'active'
                ORDER BY bc.id, p.id";
        
        $result = $this->conn->query($sql);
        $raw = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        
        $matrix = [];
        foreach ($raw as $row) {
            $catId = $row['category_id'];
            $projId = $row['project_id'];
            
            if (!isset($matrix[$catId])) {
                $matrix[$catId] = [
                    'category_name' => $row['category_name'],
                    'projects' => []
                ];
            }
            if (!isset($matrix[$catId]['projects'][$projId])) {
                $matrix[$catId]['projects'][$projId] = [
                    'project_name' => $row['project_name'],
                    'installments' => []
                ];
            }
            
            if ($row['period_id']) {
                $matrix[$catId]['projects'][$projId]['installments'][$row['period_id']] = $row['amount'];
            }
        }
        return $matrix;
    }

    /**
     * ฟังก์ชัน: บันทึกตาราง Matrix แจกแจงงวด และอัปเดตยอดรวมใน projects
     */
    public function saveInstallmentMatrix(array $data, int $user_id): bool {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("INSERT INTO project_installments (project_id, period_id, amount) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE amount = ?");
            
            foreach ($data as $projId => $periods) {
                $total_estimated = 0;
                foreach ($periods as $periodId => $amount) {
                    $amt = (float)str_replace(',', '', $amount);
                    if ($amt < 0) $amt = 0;
                    
                    $stmt->bind_param("iidd", $projId, $periodId, $amt, $amt);
                    $stmt->execute();
                    
                    $total_estimated += $amt;
                }
                
                // อัปเดตยอด estimated_amount ใน projects ด้วยผลรวมของทุกงวด
                $upd = $this->conn->prepare("UPDATE projects SET estimated_amount = ? WHERE id = ?");
                $upd->bind_param("di", $total_estimated, $projId);
                $upd->execute();
            }
            
            AuditLog::logAction($this->conn, null, null, $user_id, "อัปเดตข้อมูลตารางงบประมาณแบบงวด (Matrix)");
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }
}
?>
