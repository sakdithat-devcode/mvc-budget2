<?php
// ไฟล์: views/shared/projects.php
// หน้าดูภาพรวมหมวดหมู่และโครงการ (Read-only) สำหรับทุกฝ่าย
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

// ตรวจสอบว่าล็อกอินแล้ว
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}

$budgetCtrl = new BudgetController($conn);

// ดึงหมวดหมู่และโครงการ
$categories = $budgetCtrl->getAllCategories();
$projects = $budgetCtrl->getProjectHierarchy();

$current_fy = $_SESSION['fiscal_year_id'] ?? 0;

// ดึงยอดที่โอนเงินจริงแล้ว (Finance Paid) ของแต่ละโครงการ
$sql_fp = "SELECT t.project_id, SUM(CASE WHEN t.transaction_type <> 'purchase' AND t.is_finance_paid=1 AND t.status <> 'completed' THEN t.amount ELSE IFNULL(t.actual_amount, t.amount) END) as total_paid FROM transactions t LEFT JOIN projects p ON t.project_id = p.id WHERE t.is_finance_paid = 1 AND t.status != 'rejected' AND t.is_deleted = 0 AND t.fiscal_year_id = $current_fy AND ((p.funding_source_id = 1 OR p.funding_source_id IS NULL) AND t.actual_funding_source_id = 1 OR p.funding_source_id = 2 AND t.actual_funding_source_id = 2) GROUP BY t.project_id";
$res_fp = $conn->query($sql_fp);
$finance_paid_data = [];
if($res_fp) { while($r = $res_fp->fetch_assoc()) { $finance_paid_data[$r['project_id']] = $r['total_paid']; } }

$cat_projects = [];
$matrix = [];
$periods = [];
$budget_allocated = 0;
$budget_actual = 0;
$budget_finance_paid = 0;
$income_allocated = 0;
$income_actual = 0;
$income_finance_paid = 0;

foreach ($projects as $p) {
    $cat_projects[$p['category_id']][] = $p;
    if ($p['funding_source_id'] == 2) {
        $income_allocated += $p['allocated_amount'];
        $income_actual += $p['actual_amount'];
        $income_finance_paid += $finance_paid_data[$p['id']] ?? 0;
    } else {
        // Default to Budget for null or 1 (งบประมาณ)
        $budget_allocated += $p['allocated_amount'];
        $budget_actual += $p['actual_amount'];
        $budget_finance_paid += $finance_paid_data[$p['id']] ?? 0;
    }
}

$budget_remaining = $budget_allocated - $budget_actual;

// ดึงยอดเงินรายได้ทั้งหมด
$res_inc = $conn->query("SELECT SUM(amount) as total_received FROM incomes WHERE funding_source_id = 2 AND fiscal_year_id = $current_fy");
$total_income = 0;
if ($res_inc && $row = $res_inc->fetch_assoc()) {
    $total_income = (float)$row['total_received'];
}

// ดึงยอด "ใช้ไปแล้ว" ของงบรายได้สถานศึกษา (อนุมัติแล้ว)
$sql_income_used = "SELECT SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total_used FROM transactions WHERE actual_funding_source_id = 2 AND status NOT IN ('pending_supply', 'pending_plan', 'rejected') AND is_deleted = 0 AND fiscal_year_id = $current_fy";
$res_income_used = $conn->query($sql_income_used);
$income_actual = 0;
if ($res_income_used && $row = $res_income_used->fetch_assoc()) {
    $income_actual = (float)$row['total_used'];
}

$income_remaining = $total_income - $income_actual;

// คำนวณยอดโอนเงินจริงเฉพาะรายได้ (การเงินตัดจากบัญชีรายได้) เพื่อให้บัตรสรุปยอดรายได้ตรงกับเงินฝาก
$sql_fs_used = "SELECT SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total_used FROM transactions WHERE actual_funding_source_id = 2 AND is_finance_paid = 1 AND status != 'rejected' AND is_deleted = 0 AND fiscal_year_id = $current_fy";
$res_fs_used = $conn->query($sql_fs_used);
$income_finance_paid = ($res_fs_used && $row = $res_fs_used->fetch_assoc()) ? floatval($row['total_used']) : 0;

// คำนวณ เบิกจ่ายบัญชี (การเงินโอนแล้ว) ของงบประมาณทำใน loop ด้านบนแล้ว เพื่อให้ตรงกับตาราง
$sql_budget_paid = "SELECT SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total FROM transactions WHERE actual_funding_source_id = 1 AND is_finance_paid = 1 AND status != 'rejected' AND is_deleted = 0 AND fiscal_year_id = $current_fy";
$res_budget_paid = $conn->query($sql_budget_paid);
$budget_finance_paid = ($res_budget_paid && $row = $res_budget_paid->fetch_assoc()) ? floatval($row['total']) : 0;

$budget_bank_remaining = $budget_allocated - $budget_finance_paid;
$income_bank_remaining = $total_income - $income_finance_paid;

// คำนวณส่วนต่างเพื่อให้ตัวเลขสอดคล้องกัน (อธิบายว่าทำไม ใช้ไปแล้ว != โอนแล้ว)

// 1. เงินงบประมาณ: แผนตัดงบแล้ว แต่การเงินยังไม่โอน (รอโอน)
$sql_budget_wait_transfer = "SELECT SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total FROM transactions 
    WHERE status = 'pending_finance' AND is_deleted = 0 AND fiscal_year_id = $current_fy 
    AND project_id IN (SELECT id FROM projects WHERE funding_source_id = 1 OR funding_source_id IS NULL)";
$res_bw = $conn->query($sql_budget_wait_transfer);
$budget_wait_transfer = ($res_bw && $row = $res_bw->fetch_assoc()) ? floatval($row['total']) : 0;

// 2. เงินงบประมาณ: การเงินโอนแล้ว แต่ยังไม่เคลียร์เข้าโครงการ (เงินยืมรอเคลียร์ / รอแผนตัดงบ)
$sql_budget_borrow_unsettled = "SELECT SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total FROM transactions 
    WHERE is_finance_paid = 1 AND status IN ('pending_plan', 'pending_supply', 'borrow_finance_paid', 'pending_plan_clear') 
    AND is_deleted = 0 AND fiscal_year_id = $current_fy AND actual_funding_source_id = 1";
$res_bbu = $conn->query($sql_budget_borrow_unsettled);
$budget_borrow_unsettled = ($res_bbu && $row = $res_bbu->fetch_assoc()) ? floatval($row['total']) : 0;

// 3. เงินงบประมาณ: โครงการเป็นเงินงบ แต่เบิกจ่ายจริงจากเงินรายได้
$sql_budget_cross = "SELECT SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total FROM transactions 
    WHERE status = 'completed' AND is_finance_paid = 1 AND is_deleted = 0 AND fiscal_year_id = $current_fy 
    AND actual_funding_source_id = 2 
    AND project_id IN (SELECT id FROM projects WHERE funding_source_id = 1 OR funding_source_id IS NULL)";
$res_bc = $conn->query($sql_budget_cross);
$budget_cross_amt = ($res_bc && $row = $res_bc->fetch_assoc()) ? floatval($row['total']) : 0;

// รายได้สถานศึกษา
// 1. รายได้: แผนตัดงบแล้ว แต่การเงินยังไม่โอน
$sql_income_wait_transfer = "SELECT SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total FROM transactions 
    WHERE status = 'pending_finance' AND is_deleted = 0 AND fiscal_year_id = $current_fy 
    AND project_id IN (SELECT id FROM projects WHERE funding_source_id = 2)";
$res_iw = $conn->query($sql_income_wait_transfer);
$income_wait_transfer = ($res_iw && $row = $res_iw->fetch_assoc()) ? floatval($row['total']) : 0;

// 2. รายได้: การเงินโอนแล้ว แต่ยังไม่เคลียร์เข้าโครงการ
$sql_income_borrow_unsettled = "SELECT SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total FROM transactions 
    WHERE is_finance_paid = 1 AND status IN ('pending_plan', 'pending_supply', 'borrow_finance_paid', 'pending_plan_clear') 
    AND is_deleted = 0 AND fiscal_year_id = $current_fy AND actual_funding_source_id = 2";
$res_ibu = $conn->query($sql_income_borrow_unsettled);
$income_borrow_unsettled = ($res_ibu && $row = $res_ibu->fetch_assoc()) ? floatval($row['total']) : 0;

$page_title = 'ภาพรวมโครงการและงบประมาณ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ภาพรวมโครงการ | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .project-row td { vertical-align: middle; }
        .indent-project { padding-left: 2.5rem !important; position: relative; }
        .indent-project::before {
            content: ""; position: absolute; left: 1rem; top: 50%;
            width: 1rem; height: 1px; background-color: #dee2e6;
        }
        .indent-project::after {
            content: ""; position: absolute; left: 1rem; top: 0;
            width: 1px; height: 50%; background-color: #dee2e6;
        }
        .progress-slim { height: 6px; border-radius: 3px; background-color: #e9ecef; margin-top: 5px; }
        .summary-card { border-radius: 12px; border: none; transition: transform 0.2s; }
        .summary-card:hover { transform: translateY(-2px); }
        .income-source-badge { font-size: 0.8rem; background-color: rgba(255,193,7,0.2); color: #856404; padding: 4px 8px; border-radius: 6px; display: inline-block; margin-top: 4px; border: 1px solid rgba(255,193,7,0.3); }
    </style>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold theme-text">
                        <i class="bi bi-folder2-open icon-gradient-primary me-2"></i> ภาพรวมโครงการและงบประมาณ
                    </h4>
                    <p class="text-muted mb-0">ดูรายละเอียดหมวดหมู่ โครงการ และสถานะการเบิกจ่าย แยกตามประเภทเงิน</p>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <div class="input-group me-2" style="width: 250px;">
                        <span class="input-group-text bg-white border-end-0 text-muted border-secondary-subtle"><i class="bi bi-search"></i></span>
                        <input type="text" id="projectSearch" class="form-control border-start-0 ps-0 border-secondary-subtle" placeholder="ค้นหาโครงการ..." onkeyup="filterProjects()">
                    </div>
                </div>
            </div>


            <!-- Summary Cards: เงินงบประมาณ -->
            <h6 class="fw-bold mb-3 theme-text"><i class="bi bi-wallet2 me-2"></i>เงินงบประมาณ (อุดหนุน/ทั่วไป)</h6>
            <div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
                <div class="col">
                    <div class="card summary-card bg-info text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">จัดสรรเข้าโครงการแล้ว</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($budget_allocated, 2); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-diagram-3 fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card summary-card bg-success text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">ใช้ไปแล้ว (เบิกจ่ายจริง)</p>
                                    <h3 class="mb-0 fw-bold" style="cursor: help;" title="ยอดที่หักจากโควตาโครงการ">฿<?php echo number_format($budget_actual, 2); ?></h3>
                                    <?php if($budget_wait_transfer > 0 || $budget_cross_amt > 0 || $budget_borrow_unsettled > 0): ?>
                                    <div class="small mt-2 p-2 bg-black bg-opacity-25 rounded border border-white border-opacity-25" style="line-height: 1.3;">
                                        <div class="opacity-75 mb-1" style="font-size: 0.75rem; font-weight: 500;">รายละเอียดส่วนต่างบัญชี:</div>
                                        <?php if($budget_wait_transfer > 0): ?>
                                        <div style="font-size: 0.75rem;"><i class="bi bi-hourglass-split me-1"></i> โครงการใช้แล้ว รอการเงินโอน: <span class="fw-bold">฿<?php echo number_format($budget_wait_transfer, 2); ?></span></div>
                                        <?php endif; ?>
                                        <?php if($budget_borrow_unsettled > 0): ?>
                                        <div style="font-size: 0.75rem;"><i class="bi bi-person-bounding-box me-1"></i> การเงินโอนแล้ว (เงินยืมรอเคลียร์): <span class="fw-bold">฿<?php echo number_format($budget_borrow_unsettled, 2); ?></span></div>
                                        <?php endif; ?>
                                        <?php if($budget_cross_amt > 0): ?>
                                        <div style="font-size: 0.75rem;"><i class="bi bi-arrow-left-right me-1"></i> โครงการงบฯ แต่จ่ายจากรายได้: <span class="fw-bold">฿<?php echo number_format($budget_cross_amt, 2); ?></span></div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; align-self: flex-start;">
                                    <i class="bi bi-check2-circle fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card summary-card bg-secondary text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">คงเหลือ</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($budget_remaining, 2); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-wallet fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row row-cols-1 row-cols-md-2 g-3 mb-5">
                <div class="col">
                    <div class="card summary-card border-info text-dark shadow-sm h-100 bg-white" style="border-width: 2px;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 text-info fw-bold"><i class="bi bi-send-check me-1"></i> เบิกจ่ายบัญชี (การเงินโอนแล้ว)</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($budget_finance_paid, 2); ?></h3>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded-circle d-flex align-items-center justify-content-center text-info" style="width: 50px; height: 50px;">
                                    <i class="bi bi-cash-stack fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card summary-card border-primary text-dark shadow-sm h-100 bg-white" style="border-width: 2px;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 text-primary fw-bold"><i class="bi bi-bank me-1"></i> คงเหลือบัญชี</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($budget_bank_remaining, 2); ?></h3>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded-circle d-flex align-items-center justify-content-center text-primary" style="width: 50px; height: 50px;">
                                    <i class="bi bi-safe fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards: เงินรายได้สถานศึกษา -->
            <h6 class="fw-bold mb-3 text-secondary" style="color: #6c757d;"><i class="bi bi-cash-stack me-2"></i>เงินรายได้สถานศึกษา</h6>
            <div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
                <div class="col">
                    <div class="card summary-card bg-primary bg-gradient text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">รายได้สะสม</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_income, 2); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-cash fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card summary-card bg-success text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">ใช้ไปแล้ว (เบิกจ่ายจริง)</p>
                                    <h3 class="mb-0 fw-bold" style="cursor: help;" title="ยอดที่หักจากโควตาโครงการ">฿<?php echo number_format($income_actual, 2); ?></h3>
                                    <?php if($income_wait_transfer > 0 || $income_borrow_unsettled > 0): ?>
                                    <div class="small mt-2 p-2 bg-black bg-opacity-25 rounded border border-white border-opacity-25" style="line-height: 1.3;">
                                        <div class="opacity-75 mb-1" style="font-size: 0.75rem; font-weight: 500;">รายละเอียดส่วนต่างบัญชี:</div>
                                        <?php if($income_wait_transfer > 0): ?>
                                        <div style="font-size: 0.75rem;"><i class="bi bi-hourglass-split me-1"></i> โครงการใช้แล้ว รอการเงินโอน: <span class="fw-bold">฿<?php echo number_format($income_wait_transfer, 2); ?></span></div>
                                        <?php endif; ?>
                                        <?php if($income_borrow_unsettled > 0): ?>
                                        <div style="font-size: 0.75rem;"><i class="bi bi-person-bounding-box me-1"></i> การเงินโอนแล้ว (เงินยืมรอเคลียร์): <span class="fw-bold">฿<?php echo number_format($income_borrow_unsettled, 2); ?></span></div>
                                        <?php endif; ?>
                                          
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-cart-check fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card summary-card bg-secondary bg-gradient text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">คงเหลือ</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($income_remaining, 2); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-piggy-bank fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row row-cols-1 row-cols-md-2 g-3 mb-5">
                <div class="col">
                    <div class="card summary-card border-info text-dark shadow-sm h-100 bg-white" style="border-width: 2px;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 text-info fw-bold"><i class="bi bi-send-check me-1"></i> เบิกจ่ายบัญชี (การเงินโอนแล้ว)</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($income_finance_paid, 2); ?></h3>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded-circle d-flex align-items-center justify-content-center text-info" style="width: 50px; height: 50px;">
                                    <i class="bi bi-cash-stack fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card summary-card border-success text-dark shadow-sm h-100 bg-white" style="border-width: 2px;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 text-success fw-bold"><i class="bi bi-bank me-1"></i> คงเหลือบัญชี</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($income_bank_remaining, 2); ?></h3>
                                </div>
                                <div class="bg-success bg-opacity-10 p-3 rounded-circle d-flex align-items-center justify-content-center text-success" style="width: 50px; height: 50px;">
                                    <i class="bi bi-safe fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-enterprise border-0 shadow-sm">
                <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <label class="fw-bold mb-0">มุมมองตาราง:</label>
                        <select id="periodSelector" class="form-select form-select-sm" style="width: 200px;" onchange="changePeriodView()">
                            <option value="all">ทั้งหมด (ภาพรวม)</option>
                            <?php foreach ($periods as $period): ?>
                            <option value="<?php echo $period['id']; ?>"><?php echo htmlspecialchars($period['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">หมวดหมู่ / ชื่อโครงการ</th>
                                    <th class="text-end view-header-amount" style="width: 120px;">งบจริง (฿)</th>
                                    <th class="text-end view-header-actual" style="width: 120px;">ใช้จ่ายจริง (฿)</th>
                                    <th class="text-end view-header-remain" style="width: 120px;">คงเหลืองบ (฿)</th>
                                    <th class="text-end view-header-finance" style="width: 120px;">เบิกจ่ายบัญชี (฿)</th>
                                    <th class="text-end view-header-bank" style="width: 120px;">คงเหลือบัญชี (฿)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-folder-x display-4 mb-3 d-block text-black-50"></i>
                                        ยังไม่มีข้อมูลหมวดหมู่และโครงการ
                                    </td>
                                </tr>
                                <?php endif; ?>
                                
                                <?php foreach ($categories as $cat): 
                                    if (!isset($cat_projects[$cat['id']]) || count($cat_projects[$cat['id']]) == 0) {
                                        continue;
                                    }
                                ?>
                                <!-- Category Row -->
                                <tr class="category-row">
                                    <td colspan="6" class="ps-4 fw-bold text-dark border-bottom">
                                        <i class="bi bi-folder2-open text-primary me-2"></i>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                        <span class="badge bg-secondary ms-2 rounded-pill" style="font-size: 0.7rem;">
                                            <?php echo isset($cat_projects[$cat['id']]) ? count($cat_projects[$cat['id']]) : 0; ?> โครงการ
                                        </span>
                                    </td>
                                </tr>
                                
                                    <?php 
                                        $renderProject = function($p, $isSub) use ($matrix, $cat, $finance_paid_data, &$renderProject) {
                                            $p_rem = $p['allocated_amount'] - $p['actual_amount'];
                                            $f_paid = $finance_paid_data[$p['id']] ?? 0;
                                            $f_rem = $p['allocated_amount'] - $f_paid;
                                            $pct = $p['allocated_amount'] > 0 ? min(100, ($p['actual_amount'] / $p['allocated_amount']) * 100) : 0;
                                            $pb_color = $pct > 90 ? 'bg-danger' : ($pct > 75 ? 'bg-warning' : 'bg-success');
                                            
                                            // ข้อมูลแต่ละงวดสำหรับ JS
                                            $period_data = isset($matrix[$cat['id']]['projects'][$p['id']]['installments']) 
                                                ? $matrix[$cat['id']]['projects'][$p['id']]['installments'] 
                                                : [];
                                                
                                            $indent_class = $isSub ? 'ps-5' : 'indent-project';
                                            $bg_class = $isSub ? 'bg-light' : '';
                                    ?>
                                    <!-- Project Row -->
                                    <tr class="project-row <?php echo $bg_class; ?>" data-project-id="<?php echo $p['id']; ?>" data-estimated="<?php echo number_format($p['estimated_amount'], 2); ?>" data-periods='<?php echo json_encode($period_data); ?>'>
                                        <td class="<?php echo $indent_class; ?> text-dark align-middle">
                                            <?php if ($isSub): ?><i class="bi bi-arrow-return-right text-muted me-2"></i><?php endif; ?>
                                            <?php echo htmlspecialchars($p['name']); ?>
                                            <?php if ($p['status'] !== 'active'): ?>
                                                <span class="badge bg-secondary ms-1">ปิด/ระงับ</span>
                                            <?php endif; ?>
                                              <a href="../../views/shared/project_details.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary ms-2 py-0 px-2 rounded-pill text-nowrap" style="font-size: 0.75rem;" title="ประวัติใช้เงิน"><i class="bi bi-search"></i><span class="d-none d-md-inline ms-1">ประวัติใช้เงิน</span></a>
                                              
                                            <?php if (!empty($p['start_date']) || !empty($p['end_date'])): ?>
                                            <div class="mt-1 text-muted" style="font-size: 0.75rem;">
                                                <i class="bi bi-calendar3"></i> 
                                                <?php 
                                                    $start = !empty($p['start_date']) ? date('d/m/Y', strtotime($p['start_date'])) : '-';
                                                    $end = !empty($p['end_date']) ? date('d/m/Y', strtotime($p['end_date'])) : '-';
                                                    echo "$start ถึง $end";
                                                ?>
                                            </div>
                                            <?php endif; ?>
                                            <?php if (!empty($p['attachment_file'])): ?>
                                            <div class="mt-1" style="font-size: 0.75rem;">
                                                <i class="bi bi-paperclip text-primary"></i> 
                                                <a href="../../public/uploads/projects/<?php echo htmlspecialchars($p['attachment_file']); ?>" target="_blank" class="text-decoration-none">ไฟล์แนบโครงการ</a>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <td class="text-end fw-semibold cell-amount">
                                            <div class="view-all-content text-primary fw-bold">
                                                <?php echo number_format($p['allocated_amount'], 2); ?>
                                            </div>
                                            <div class="view-period-content d-none period-amount-display">
                                                0.00
                                            </div>
                                        </td>
                                        
                                        <td class="text-end fw-semibold text-danger cell-actual">
                                            <div class="view-all-content">
                                                <?php echo number_format($p['actual_amount'], 2); ?>
                                            </div>
                                            <div class="view-period-content d-none period-actual-display">
                                                0.00
                                            </div>
                                        </td>
                                        
                                        <td class="text-end fw-bold text-success cell-remain">
                                            <div class="view-all-content">
                                                <div class="mb-1"><?php echo number_format($p_rem, 2); ?></div>
                                                <div class="progress progress-slim">
                                                    <?php 
                                                        $hex_pb = '#198754';
                                                        if ($pb_color == 'bg-danger') $hex_pb = '#dc3545';
                                                        if ($pb_color == 'bg-warning') $hex_pb = '#ffc107';
                                                    ?>
                                                    <div class="progress-bar <?php echo $pb_color; ?>" role="progressbar" style="height: 100%; width: <?php echo number_format(min(100, $pct), 2, '.', ''); ?>%; background-color: <?php echo $hex_pb; ?> !important;"></div>
                                                </div>
                                            </div>
                                            <div class="view-period-content d-none period-remain-display">
                                                <div class="mb-1 remain-text">0</div>
                                            </div>
                                        </td>
                                        <td class="text-end fw-semibold text-info cell-finance-paid">
                                            <div class="view-all-content">
                                                <?php echo number_format($f_paid, 2); ?>
                                            </div>
                                            <div class="view-period-content d-none period-finance-display">0</div>
                                        </td>
                                        <td class="text-end fw-bold text-primary cell-bank-remain">
                                            <div class="view-all-content">
                                                <?php echo number_format($f_rem, 2); ?>
                                            </div>
                                            <div class="view-period-content d-none period-bank-display">0</div>
                                        </td>
                                    </tr>
                                    <?php 
                                        }; // End closure
                                        
                                        foreach ($cat_projects[$cat['id']] as $p) {
                                            $renderProject($p, false);
                                            if (!empty($p['sub_projects'])) {
                                                foreach ($p['sub_projects'] as $sub) {
                                                    $renderProject($sub, true);
                                                }
                                            }
                                        }
                                    ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterProjects() {
            let input = document.getElementById('projectSearch');
            let filter = input.value.toLowerCase();
            let rows = document.querySelectorAll('.project-row');
            
            rows.forEach(row => {
                let text = row.querySelector('.indent-project').textContent || row.querySelector('.indent-project').innerText;
                if (text.toLowerCase().indexOf(filter) > -1) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        }
        
        function changePeriodView() {
            const selector = document.getElementById('periodSelector');
            const periodId = selector.value;
            const periodName = selector.options[selector.selectedIndex].text;
            
            const viewAllElems = document.querySelectorAll('.view-all-content');
            const viewPeriodElems = document.querySelectorAll('.view-period-content');
            const headerAmount = document.querySelector('.view-header-amount');
            
            if (periodId === 'all') {
                viewAllElems.forEach(el => el.classList.remove('d-none'));
                viewPeriodElems.forEach(el => el.classList.add('d-none'));
                headerAmount.innerText = 'งบประมาณรวม (฿)';
                
                document.querySelectorAll('.view-header-actual, .view-header-remain, .cell-actual, .cell-remain').forEach(el => {
                    el.style.display = 'table-cell';
                });
                
                document.querySelectorAll('.category-row > td:first-child').forEach(td => {
                    td.setAttribute('colspan', '4');
                });
            } else {
                viewAllElems.forEach(el => el.classList.add('d-none'));
                viewPeriodElems.forEach(el => el.classList.remove('d-none'));
                headerAmount.innerText = 'งบประมาณ ' + periodName + ' (฿)';
                
                document.querySelectorAll('.view-header-actual, .view-header-remain, .cell-actual, .cell-remain').forEach(el => {
                    el.style.display = 'none';
                });
                
                document.querySelectorAll('.category-row > td:first-child').forEach(td => {
                    td.setAttribute('colspan', '2');
                });
                
                document.querySelectorAll('.project-row').forEach(row => {
                    const periodsData = JSON.parse(row.getAttribute('data-periods') || '{}');
                    const amtDisplay = row.querySelector('.period-amount-display');
                    
                    if (periodsData[periodId]) {
                        const amt = parseFloat(periodsData[periodId].amount) || 0;
                        amtDisplay.innerText = amt.toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 2});
                        if (amt > 0) {
                            amtDisplay.classList.add('text-primary', 'fw-bold');
                            amtDisplay.classList.remove('text-muted');
                        } else {
                            amtDisplay.classList.remove('text-primary', 'fw-bold');
                            amtDisplay.classList.add('text-muted');
                        }
                    } else {
                        amtDisplay.innerText = '0';
                        amtDisplay.classList.remove('text-primary', 'fw-bold');
                        amtDisplay.classList.add('text-muted');
                    }
                });
            }
        }
    </script>
</body>
</html>
