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
    public function getAllProjects($status = null) {
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? null;
        $sql = "SELECT p.*, bc.name as category_name, fs.name as funding_source_name, et.name as expenditure_type_name
                FROM {$this->table} p 
                LEFT JOIN budget_categories bc ON p.category_id = bc.id 
                LEFT JOIN funding_sources fs ON p.funding_source_id = fs.id
                LEFT JOIN expenditure_types et ON p.expenditure_type_id = et.id
                WHERE p.is_deleted = 0 ";
        
        if ($fiscal_year_id) {
            $sql .= " AND p.fiscal_year_id = $fiscal_year_id ";
        }
        if ($status) {
            $sql .= " AND p.status = '" . $this->conn->real_escape_string($status) . "' ";
        }
        
        $sql .= " ORDER BY p.parent_id ASC, p.name ASC";
        $result = $this->conn->query($sql);
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    
    public function getProjectHierarchy($status = null) {
        $projects = $this->getAllProjects($status);
        $parents = [];
        $children = [];
        
        foreach ($projects as $p) {
            if ($p['parent_id']) {
                $children[$p['parent_id']][] = $p;
            } else {
                $parents[$p['id']] = $p;
                $parents[$p['id']]['sub_projects'] = [];
            }
        }

        foreach ($children as $parent_id => $subs) {
            if (isset($parents[$parent_id])) {
                $parents[$parent_id]['sub_projects'] = $subs;
                // Sum from children
                $parents[$parent_id]['estimated_amount'] = 0;
                $parents[$parent_id]['allocated_amount'] = 0;
                $parents[$parent_id]['actual_amount'] = 0;
                foreach ($subs as $sub) {
                    $parents[$parent_id]['estimated_amount'] += $sub['estimated_amount'];
                    $parents[$parent_id]['allocated_amount'] += $sub['allocated_amount'];
                    $parents[$parent_id]['actual_amount'] += $sub['actual_amount'];
                }
            }
        }
        
        return $parents;
    }
    
    /**
     * ฟังก์ชัน: ดูรายการหมวดหมู่ทั้งหมด
     */
    public function getAllCategories() {
        $sql = "SELECT * FROM budget_categories WHERE is_deleted = 0 ORDER BY sort_order ASC, id ASC";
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
        // Find max sort_order
        $max_res = $this->conn->query("SELECT MAX(sort_order) as max_order FROM budget_categories");
        $max_row = $max_res->fetch_assoc();
        $next_order = ($max_row['max_order'] ?? 0) + 1;
        
        $sql = "INSERT INTO budget_categories (name, icon, sort_order) VALUES (?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("ssi", $name, $icon, $next_order);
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
        
        $sql = "UPDATE budget_categories SET is_deleted = 1 WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $category_id);
        return $stmt->execute();
    }
    
    /**
     * ฟังก์ชัน: ดูโครงการตามหมวดหมู่
     */
    public function getProjectsByCategory($category_id) {
        $sql = "SELECT * FROM {$this->table} WHERE category_id = ? AND status = 'active' AND is_deleted = 0";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    
    /**
     * ฟังก์ชัน: เพิ่มโครงการใหม่ (สิทธิ์: Plan)
     */
    public function addProject(int $category_id, string $name, float $estimated_amount, float $allocated_amount, int $created_by, $funding_source_id = null, $other_funding_source = null, $expenditure_type_id = null, $parent_id = null): int|false {
        $status = 'active';
        $actual_amount = 0.0;
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? null;
        
        $sql = "INSERT INTO {$this->table} (category_id, name, estimated_amount, allocated_amount, actual_amount, status, funding_source_id, other_funding_source, expenditure_type_id, fiscal_year_id, parent_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("isdddsisiis", $category_id, $name, $estimated_amount, $allocated_amount, $actual_amount, $status, $funding_source_id, $other_funding_source, $expenditure_type_id, $fiscal_year_id, $parent_id);
        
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
    public function editProject(int $project_id, int $category_id, string $name, float $estimated_amount, float $allocated_amount, int $updated_by, $funding_source_id = null, $other_funding_source = null, $expenditure_type_id = null, $parent_id = null): bool {
        $sql = "UPDATE {$this->table} SET category_id = ?, name = ?, estimated_amount = ?, allocated_amount = ?, funding_source_id = ?, other_funding_source = ?, expenditure_type_id = ?, parent_id = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("isddisiis", $category_id, $name, $estimated_amount, $allocated_amount, $funding_source_id, $other_funding_source, $expenditure_type_id, $parent_id, $project_id);
        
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

        // ลบจาก project_installments ก่อน (Soft delete for installments is not needed as they are dependent, or we can just leave them)
        // We will just do soft delete on project
        
        $sql = "UPDATE {$this->table} SET is_deleted = 1 WHERE id = ?";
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
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? null;
        
        // Category Summary
        $sql = "SELECT c.id, c.name, 
                       SUM(p.estimated_amount) as total_estimated,
                       SUM(p.actual_amount) as total_actual
                FROM budget_categories c
                LEFT JOIN {$this->table} p ON c.id = p.category_id ";
                
        if ($fiscal_year_id) {
            $sql .= " AND p.fiscal_year_id = $fiscal_year_id ";
        }
        
        $sql .= " GROUP BY c.id, c.name";
        $result = $this->conn->query($sql);
        $summary = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        
        // Funding Source Summary
        $sql_fs = "SELECT fs.name, 
                          SUM(p.estimated_amount) as total_estimated,
                          SUM(p.actual_amount) as total_actual
                   FROM funding_sources fs
                   LEFT JOIN {$this->table} p ON fs.id = p.funding_source_id ";
                   
        if ($fiscal_year_id) {
            $sql_fs .= " AND p.fiscal_year_id = $fiscal_year_id ";
        }
        
        $sql_fs .= " GROUP BY fs.id, fs.name";
        $result_fs = $this->conn->query($sql_fs);
        $funding_summary = $result_fs ? $result_fs->fetch_all(MYSQLI_ASSOC) : [];
        
        // Top 5 Projects
        $sql_top = "SELECT p.name, p.actual_amount, p.estimated_amount, bc.name as category_name
                    FROM {$this->table} p
                    LEFT JOIN budget_categories bc ON p.category_id = bc.id
                    WHERE 1=1 ";
        if ($fiscal_year_id) {
            $sql_top .= " AND p.fiscal_year_id = $fiscal_year_id ";
        }
        $sql_top .= " ORDER BY p.actual_amount DESC LIMIT 5";
        $result_top = $this->conn->query($sql_top);
        $top_projects = $result_top ? $result_top->fetch_all(MYSQLI_ASSOC) : [];
        
        return [
            'categories' => $summary,
            'funding_sources' => $funding_summary,
            'top_projects' => $top_projects
        ];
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
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? null;
        
        $sql = "SELECT p.id as project_id, p.name as project_name, p.category_id, bc.name as category_name, 
                       pi.period_id, pi.amount, pi.actual_amount
                FROM projects p
                LEFT JOIN budget_categories bc ON p.category_id = bc.id
                LEFT JOIN project_installments pi ON p.id = pi.project_id
                WHERE p.status = 'active' ";
        
        if ($fiscal_year_id) {
            $sql .= " AND p.fiscal_year_id = $fiscal_year_id ";
        }
        $sql .= " ORDER BY bc.sort_order ASC, bc.id ASC, p.id";
        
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
                $matrix[$catId]['projects'][$projId]['installments'][$row['period_id']] = [
                    'amount' => $row['amount'],
                    'actual_amount' => $row['actual_amount']
                ];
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
    
    /**
     * ฟังก์ชัน: บันทึกข้อมูลเฉพาะงวด (จากหน้า Manage Structure)
     */
    public function savePeriodInstallments(int $period_id, array $data, int $user_id): bool {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("INSERT INTO project_installments (project_id, period_id, amount) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE amount = ?");
            
            foreach ($data as $projId => $amount) {
                $amt = (float)str_replace(',', '', $amount);
                if ($amt < 0) $amt = 0;
                
                $stmt->bind_param("iidd", $projId, $period_id, $amt, $amt);
                $stmt->execute();
                
                // อัปเดตยอด estimated_amount ใน projects ด้วยผลรวมของทุกงวด
                $upd = $this->conn->prepare("
                    UPDATE projects p 
                    SET estimated_amount = (
                        SELECT COALESCE(SUM(amount), 0) 
                        FROM project_installments 
                        WHERE project_id = ?
                    ) 
                    WHERE id = ?
                ");
                $upd->bind_param("ii", $projId, $projId);
                $upd->execute();
            }
            
            AuditLog::logAction($this->conn, null, null, $user_id, "อัปเดตข้อมูลการจัดสรรงบประมาณ (งวดที่ {$period_id})");
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollback();
            return false;
        }
    }

    /**
     * ฟังก์ชัน: เพิ่มเงินเข้ากองกลาง (Global Budget Pool)
     */
    public function addGlobalBudgetPool(int $fiscal_year_id, float $amount, string $remark, int $user_id): bool {
        $stmt = $this->conn->prepare("INSERT INTO global_budget_pool (fiscal_year_id, amount, remark, created_by) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("idsi", $fiscal_year_id, $amount, $remark, $user_id);
        if ($stmt->execute()) {
            AuditLog::logAction($this->conn, null, null, $user_id, "นำเงินเข้าระบบกองกลาง " . number_format($amount, 2) . " บาท (" . $remark . ")");
            return true;
        }
        return false;
    }

    /**
     * ฟังก์ชัน: ดึงยอดเงินรวมของกองกลางประจำปี
     */
    public function getGlobalBudgetPoolTotal(int $fiscal_year_id): float {
        $stmt = $this->conn->prepare("SELECT SUM(amount) as total FROM global_budget_pool WHERE fiscal_year_id = ?");
        $stmt->bind_param("i", $fiscal_year_id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        return $res ? (float)$res['total'] : 0.0;
    }

    /**
     * ฟังก์ชัน: ดึงยอดเงินกองกลางคงเหลือ (รอจัดสรร)
     */
    public function getAvailableGlobalPool(int $fiscal_year_id): float {
        $total_pool = $this->getGlobalBudgetPoolTotal($fiscal_year_id);
        
        $sql_alloc = "SELECT SUM(allocated_amount) as total_alloc FROM projects WHERE fiscal_year_id = ?";
        $stmt_alloc = $this->conn->prepare($sql_alloc);
        $stmt_alloc->bind_param("i", $fiscal_year_id);
        $stmt_alloc->execute();
        $res_alloc = $stmt_alloc->get_result()->fetch_assoc();
        $total_alloc = $res_alloc ? (float)$res_alloc['total_alloc'] : 0.0;
        
        return $total_pool - $total_alloc;
    }

    /**
     * ฟังก์ชัน: ดึงประวัติการนำเงินเข้ากองกลาง
     */
    public function getGlobalBudgetPoolHistory(int $fiscal_year_id): array {
        $stmt = $this->conn->prepare("
            SELECT p.*, u.username as creator_name
            FROM global_budget_pool p
            LEFT JOIN user u ON p.created_by = u.id
            WHERE p.fiscal_year_id = ?
            ORDER BY p.created_at DESC
        ");
        $stmt->bind_param("i", $fiscal_year_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $history = [];
        while ($row = $result->fetch_assoc()) {
            $history[] = $row;
        }
        return $history;
    }

    /**
     * ฟังก์ชัน: เพิ่มเงินเข้าโครงการ (งบจริง)
     */
    public function addAllocation(int $project_id, float $amount, string $remark, int $user_id): bool {
        $this->conn->begin_transaction();
        try {
            // 1. บันทึกประวัติ
            $stmt = $this->conn->prepare("INSERT INTO project_allocations (project_id, amount, remark, created_by) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("idsi", $project_id, $amount, $remark, $user_id);
            $stmt->execute();
            
            // 2. เพิ่มยอดเข้า allocated_amount
            $upd = $this->conn->prepare("UPDATE projects SET allocated_amount = allocated_amount + ? WHERE id = ?");
            $upd->bind_param("di", $amount, $project_id);
            $upd->execute();
            
            // 3. บันทึก Log
            AuditLog::logAction($this->conn, null, $project_id, $user_id, "เพิ่มเงินจัดสรรจริง " . number_format($amount, 2) . " บาท (" . $remark . ")");
            
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Add allocation error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * ฟังก์ชัน: ดึงประวัติเงินเข้าโครงการ
     */
    public function getAllocations(int $project_id): array {
        $stmt = $this->conn->prepare("
            SELECT a.*, u.username as creator_name
            FROM project_allocations a
            LEFT JOIN user u ON a.created_by = u.id
            WHERE a.project_id = ?
            ORDER BY a.created_at DESC
        ");
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $allocs = [];
        while ($row = $result->fetch_assoc()) {
            $allocs[] = $row;
        }
        return $allocs;
    }
}
?>
