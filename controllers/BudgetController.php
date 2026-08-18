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
        $sql = "SELECT p.*, bc.name as category_name FROM {$this->table} p 
                LEFT JOIN budget_categories bc ON p.category_id = bc.id 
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

    /**
     * ฟังก์ชัน: เพิ่มหมวดหมู่งบตายตัว
     */
    public function addCategory(string $name): bool {
        $sql = "INSERT INTO budget_categories (name) VALUES (?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("s", $name);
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
    public function addProject(int $category_id, string $name, float $estimated_amount, int $created_by): int|false {
        $status = 'active';
        $actual_amount = 0.0;
        
        $sql = "INSERT INTO {$this->table} (category_id, name, estimated_amount, actual_amount, status) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("isdds", $category_id, $name, $estimated_amount, $actual_amount, $status);
        
        if ($stmt->execute()) {
            $project_id = $this->conn->insert_id;
            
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
        $sql = "SELECT p.*, bc.name as category_name FROM {$this->table} p 
                LEFT JOIN budget_categories bc ON p.category_id = bc.id 
                WHERE p.id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}
?>
