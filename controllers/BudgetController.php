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
        $sql = "SELECT p.*, bc.name as category_name, fs.name as funding_source_name
                FROM {$this->table} p 
                LEFT JOIN budget_categories bc ON p.category_id = bc.id 
                LEFT JOIN funding_sources fs ON p.funding_source_id = fs.id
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
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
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
    
    // --- Central Fund Methods ---
    
    public function getCentralFundSummary(int $fiscal_year_id, ?int $funding_source_id = null) {
        $sql = "SELECT 
                    amount_type, 
                    transaction_type, 
                    SUM(amount) as total_amount 
                FROM central_fund_transactions 
                WHERE fiscal_year_id = ? ";
                
        if ($funding_source_id !== null) {
            $sql .= " AND funding_source_id = ? ";
        }
        
        $sql .= " GROUP BY amount_type, transaction_type";
        
        $stmt = $this->conn->prepare($sql);
        
        if ($funding_source_id !== null) {
            $stmt->bind_param("ii", $fiscal_year_id, $funding_source_id);
        } else {
            $stmt->bind_param("i", $fiscal_year_id);
        }
        
        $stmt->execute();
        $res = $stmt->get_result();
        
        $summary = [
            'estimated' => ['added' => 0, 'allocated' => 0, 'remaining' => 0],
            'actual' => ['added' => 0, 'allocated' => 0, 'remaining' => 0]
        ];
        
        while ($row = $res->fetch_assoc()) {
            $type = $row['amount_type'];
            $ttype = $row['transaction_type'];
            $amt = (float)$row['total_amount'];
            
            if ($ttype === 'add' || $ttype === 'initial' || $ttype === 'return') {
                $summary[$type]['added'] += $amt;
            } elseif ($ttype === 'allocate') {
                $summary[$type]['allocated'] += $amt;
            }
        }
        
        $summary['estimated']['remaining'] = $summary['estimated']['added'] - $summary['estimated']['allocated'];
        $summary['actual']['remaining'] = $summary['actual']['added'] - $summary['actual']['allocated'];
        
        return $summary;
    }

    public function addCentralFundTransaction(int $fiscal_year_id, ?int $funding_source_id, string $amount_type, string $transaction_type, float $amount, string $description, ?int $project_id, int $user_id): bool {
        $sql = "INSERT INTO central_fund_transactions (fiscal_year_id, funding_source_id, amount_type, transaction_type, amount, description, project_id, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("iissssii", $fiscal_year_id, $funding_source_id, $amount_type, $transaction_type, $amount, $description, $project_id, $user_id);
        return $stmt->execute();
    }
    
    public function deleteCentralFundTransaction(int $transaction_id, int $deleted_by): bool {
        // Just completely delete the row as per user request
        $sql = "DELETE FROM central_fund_transactions WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $transaction_id);
        
        if ($stmt->execute()) {
            AuditLog::logAction($this->conn, null, null, $deleted_by, "ลบรายการประวัติกองกลาง ID: {$transaction_id}");
            return true;
        }
        return false;
    }
    
    /**
     * ฟังก์ชัน: เพิ่มโครงการใหม่ (สิทธิ์: Plan)
     */
    public function addProject(int $category_id, string $name, float $estimated_amount, float $allocated_amount, int $created_by, $funding_source_id = null, $other_funding_source = null, $parent_id = null, $start_date = null, $end_date = null, $attachment_file = null): int|false {
        $status = 'active';
        $actual_amount = 0.0;
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;
        $current_fs = !empty($funding_source_id) ? (int)$funding_source_id : null;
        
        // Check Central Fund balances
        $summary = $this->getCentralFundSummary($fiscal_year_id, $current_fs);
        if ($estimated_amount > 0 && $summary['estimated']['remaining'] < $estimated_amount) {
            throw new Exception("ยอดเงินกองกลาง (เงินประมาณการ) คงเหลือไม่เพียงพอ! (คงเหลือ: ฿" . number_format($summary['estimated']['remaining'], 2) . ")");
        }
        if ($allocated_amount > 0 && $summary['actual']['remaining'] < $allocated_amount) {
            throw new Exception("ยอดเงินกองกลาง (งบจัดสรร) คงเหลือไม่เพียงพอ! (คงเหลือ: ฿" . number_format($summary['actual']['remaining'], 2) . ")");
        }
        
        $sql = "INSERT INTO {$this->table} (category_id, name, estimated_amount, allocated_amount, actual_amount, status, funding_source_id, other_funding_source, fiscal_year_id, parent_id, start_date, end_date, attachment_file) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("isdddsissssss", $category_id, $name, $estimated_amount, $allocated_amount, $actual_amount, $status, $funding_source_id, $other_funding_source, $fiscal_year_id, $parent_id, $start_date, $end_date, $attachment_file);
        
        if ($stmt->execute()) {
            $project_id = $this->conn->insert_id;
            
            if ($estimated_amount > 0) {
                $this->addCentralFundTransaction($fiscal_year_id, $current_fs, 'estimated', 'allocate', $estimated_amount, 'จัดสรรเข้าโครงการ: ' . $name, $project_id, $created_by);
            }
            if ($allocated_amount > 0) {
                $this->addCentralFundTransaction($fiscal_year_id, $current_fs, 'actual', 'allocate', $allocated_amount, 'จัดสรรเข้าโครงการ: ' . $name, $project_id, $created_by);
            }
            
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
    public function editProject(int $project_id, int $category_id, string $name, float $estimated_amount, float $allocated_amount, int $updated_by, $funding_source_id = null, $other_funding_source = null, $parent_id = null, $start_date = null, $end_date = null, $attachment_file = null): bool {
        // Get old amounts
        $old_project = $this->getProjectDetail($project_id);
        if (!$old_project) return false;
        
        $fiscal_year_id = $old_project['fiscal_year_id'] ?? ($_SESSION['fiscal_year_id'] ?? 0);
        $current_fs = !empty($funding_source_id) ? (int)$funding_source_id : (!empty($old_project['funding_source_id']) ? (int)$old_project['funding_source_id'] : null);
        
        $diff_est = $estimated_amount - (float)$old_project['estimated_amount'];
        $diff_act = $allocated_amount - (float)$old_project['allocated_amount'];
        
        // ตรวจสอบยอดเงินกองกลางคงเหลือ
        $summary = $this->getCentralFundSummary($fiscal_year_id, $current_fs);
        if ($diff_est > 0 && $summary['estimated']['remaining'] < $diff_est) {
            throw new Exception("ยอดเงินกองกลาง (เงินประมาณการ) คงเหลือไม่เพียงพอ! (คงเหลือ: ฿" . number_format($summary['estimated']['remaining'], 2) . ")");
        }
        if ($diff_act > 0 && $summary['actual']['remaining'] < $diff_act) {
            throw new Exception("ยอดเงินกองกลาง (งบจัดสรร) คงเหลือไม่เพียงพอ! (คงเหลือ: ฿" . number_format($summary['actual']['remaining'], 2) . ")");
        }
        
        // เก็บค่าวันที่เดิมไว้หากไม่ได้ส่งมาในฟอร์ม
        if ($start_date === null && !empty($old_project['start_date'])) {
            $start_date = $old_project['start_date'];
        }
        if ($end_date === null && !empty($old_project['end_date'])) {
            $end_date = $old_project['end_date'];
        }

        $attachment_sql = "";
        if ($attachment_file !== null) {
            $attachment_sql = ", attachment_file = ?";
        }
        
        $sql = "UPDATE {$this->table} SET category_id = ?, name = ?, estimated_amount = ?, allocated_amount = ?, funding_source_id = ?, other_funding_source = ?, parent_id = ?, start_date = ?, end_date = ? {$attachment_sql} WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        
        if ($attachment_file !== null) {
            $stmt->bind_param("isddisisssi", $category_id, $name, $estimated_amount, $allocated_amount, $funding_source_id, $other_funding_source, $parent_id, $start_date, $end_date, $attachment_file, $project_id);
        } else {
            $stmt->bind_param("isddisissi", $category_id, $name, $estimated_amount, $allocated_amount, $funding_source_id, $other_funding_source, $parent_id, $start_date, $end_date, $project_id);
        }
        
        if ($stmt->execute()) {
            if ($diff_est > 0) {
                $this->addCentralFundTransaction($fiscal_year_id, $current_fs, 'estimated', 'allocate', $diff_est, 'เพิ่มงบประมาณโครงการ: ' . $name, $project_id, $updated_by);
            } elseif ($diff_est < 0) {
                $this->addCentralFundTransaction($fiscal_year_id, $current_fs, 'estimated', 'return', abs($diff_est), 'ลดงบประมาณโครงการ (คืนกองกลาง): ' . $name, $project_id, $updated_by);
            }
            
            if ($diff_act > 0) {
                $this->addCentralFundTransaction($fiscal_year_id, $current_fs, 'actual', 'allocate', $diff_act, 'เพิ่มงบจัดสรรโครงการ: ' . $name, $project_id, $updated_by);
            } elseif ($diff_act < 0) {
                $this->addCentralFundTransaction($fiscal_year_id, $current_fs, 'actual', 'return', abs($diff_act), 'ลดงบจัดสรรโครงการ (คืนกองกลาง): ' . $name, $project_id, $updated_by);
            }
            
            AuditLog::logAction($this->conn, null, $project_id, $updated_by, "แก้ไขข้อมูลโครงการ: {$name}");
            return true;
        }
        return false;
    }

    /**
     * ฟังก์ชัน: ลบโครงการ (ลบได้เฉพาะโครงการที่ยังไม่มีการเบิกจ่ายจริง)
     */
    public function deleteProject(int $project_id, int $deleted_by): bool {
        $check_sql = "SELECT name, funding_source_id, estimated_amount, allocated_amount, actual_amount, fiscal_year_id FROM {$this->table} WHERE id = ?";
        $check_stmt = $this->conn->prepare($check_sql);
        $check_stmt->bind_param("i", $project_id);
        $check_stmt->execute();
        $res = $check_stmt->get_result()->fetch_assoc();
        
        if (!$res || $res['actual_amount'] > 0) {
            return false; // ไม่ให้ลบถ้ามีการเบิกจ่ายแล้ว
        }
        
        $sql = "UPDATE {$this->table} SET is_deleted = 1 WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $project_id);
        
        if ($stmt->execute()) {
            // Auto refund
            if (!empty($res['funding_source_id'])) {
                if ($res['estimated_amount'] > 0) {
                    $this->addCentralFundTransaction($res['fiscal_year_id'], $res['funding_source_id'], 'estimated', 'return', $res['estimated_amount'], 'คืนเงินจากการลบโครงการ: ' . $res['name'], $project_id, $deleted_by);
                }
                if ($res['allocated_amount'] > 0) {
                    $this->addCentralFundTransaction($res['fiscal_year_id'], $res['funding_source_id'], 'actual', 'return', $res['allocated_amount'], 'คืนเงินจากการลบโครงการ: ' . $res['name'], $project_id, $deleted_by);
                }
            }
            
            AuditLog::logAction($this->conn, null, $project_id, $deleted_by, "ลบโครงการ (Soft Delete)");
            return true;
        }
        return false;
    }

    /**
     * ฟังก์ชัน: ผูกแหล่งเงินและตัดกองกลางสำหรับโครงการที่ยังไม่ได้ระบุแหล่งเงิน (สิทธิ์: Plan)
     */
    public function assignProjectFundingSource(int $project_id, int $funding_source_id, int $updated_by): array {
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;
        
        $sql = "SELECT name, funding_source_id, estimated_amount, allocated_amount, actual_amount, fiscal_year_id FROM {$this->table} WHERE id = ? AND is_deleted = 0";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        $project = $stmt->get_result()->fetch_assoc();
        
        if (!$project) return ['success' => false, 'message' => 'ไม่พบโครงการ'];
        if (!empty($project['funding_source_id'])) return ['success' => false, 'message' => 'โครงการนี้ถูกผูกแหล่งเงินไว้แล้ว'];
        
        $summary = $this->getCentralFundSummary($fiscal_year_id, null);
        if ($project['estimated_amount'] > 0 && $summary['estimated']['remaining'] < $project['estimated_amount']) {
            return ['success' => false, 'message' => 'ยอดเงินกองกลาง (เงินประมาณการ) คงเหลือไม่เพียงพอ!'];
        }
        if ($project['allocated_amount'] > 0 && $summary['actual']['remaining'] < $project['allocated_amount']) {
            return ['success' => false, 'message' => 'ยอดเงินกองกลาง (งบจัดสรร) คงเหลือไม่เพียงพอ!'];
        }
        
        $this->conn->begin_transaction();
        try {
            $upd = "UPDATE {$this->table} SET funding_source_id = ? WHERE id = ?";
            $updStmt = $this->conn->prepare($upd);
            $updStmt->bind_param("ii", $funding_source_id, $project_id);
            $updStmt->execute();
            
            if ($project['estimated_amount'] > 0) {
                $this->addCentralFundTransaction($project['fiscal_year_id'], $funding_source_id, 'estimated', 'allocate', $project['estimated_amount'], 'จัดสรรเข้าโครงการ (ผูกทีหลัง): ' . $project['name'], $project_id, $updated_by);
            }
            if ($project['allocated_amount'] > 0) {
                $this->addCentralFundTransaction($project['fiscal_year_id'], $funding_source_id, 'actual', 'allocate', $project['allocated_amount'], 'จัดสรรเข้าโครงการ (ผูกทีหลัง): ' . $project['name'], $project_id, $updated_by);
            }
            
            AuditLog::logAction($this->conn, null, $project_id, $updated_by, "ผูกแหล่งเงินโครงการ: {$project['name']}");
            $this->conn->commit();
            return ['success' => true, 'message' => 'ผูกแหล่งเงินเรียบร้อยแล้ว'];
        } catch (Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล'];
        }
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
     * ฟังก์ชัน: ดูสถานะเงินค้างเบิกจ่ายและรอตัดงบ (สิทธิ์: Director)
     */
    public function getPendingFundsSummary() {
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? null;
        
        $sql = "SELECT t.status, SUM(IFNULL(t.actual_amount, t.amount)) as total_amount 
                FROM transactions t
                LEFT JOIN projects p ON t.project_id = p.id
                WHERE t.status NOT IN ('completed', 'rejected') AND t.is_deleted = 0 ";
                
        if ($fiscal_year_id) {
            $sql .= " AND (p.fiscal_year_id = " . intval($fiscal_year_id) . " OR t.project_id IS NULL) ";
        }
        
        $sql .= " GROUP BY t.status";
        
        $result = $this->conn->query($sql);
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        
        $summary = [
            'total_pending' => 0,
            'pending_supply' => 0,
            'pending_plan' => 0,
            'pending_plan_clear' => 0,
            'pending_finance' => 0,
        ];
        
        foreach ($rows as $row) {
            $amt = (float)$row['total_amount'];
            $summary['total_pending'] += $amt;
            
            if ($row['status'] === 'pending_supply') {
                $summary['pending_supply'] += $amt;
            } elseif ($row['status'] === 'pending_plan') {
                $summary['pending_plan'] += $amt;
            } elseif ($row['status'] === 'pending_plan_clear') {
                $summary['pending_plan_clear'] += $amt;
            } elseif ($row['status'] === 'pending_finance') {
                $summary['pending_finance'] += $amt;
            } else {
                // อื่นๆ ถ้ามีก็บวกเข้า total_pending ไว้
            }
        }
        
        return $summary;
    }
    
    /**
     * ฟังก์ชัน: ดูรายละเอียดโครงการ (Drill-down)
     */
    public function getProjectDetail($project_id) {
        $sql = "SELECT p.*, bc.name as category_name, fs.name as funding_source_name
                FROM {$this->table} p 
                LEFT JOIN budget_categories bc ON p.category_id = bc.id 
                LEFT JOIN funding_sources fs ON p.funding_source_id = fs.id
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
        // Soft delete งวดเวลา (เปลี่ยนสถานะเป็น inactive) เพื่อป้องกันข้อมูล project_installments สูญหาย
        $sql = "UPDATE budget_periods SET status = 'inactive' WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $result = $stmt->execute();
        
        // เราไม่ต้องคำนวณยอดใหม่ทันที หรือถ้าต้องการคำนวณใหม่ก็คำนวณโดยอาจจะตัด period ที่ inactive ออก
        // แต่เพื่อคงยอดประวัติการเงินไว้ เราจะไม่ลบ project_installments 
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
}
?>
