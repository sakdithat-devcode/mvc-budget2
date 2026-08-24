<?php
// ไฟล์: views/plan/manage_structure.php
// หน้าจัดการหมวดหมู่และโครงการ (รวมศูนย์ตามที่ผู้ใช้วาด Draft มา)
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

$budgetCtrl = new BudgetController($conn);
$periods = $budgetCtrl->getActivePeriods();
$matrix = $budgetCtrl->getInstallmentMatrix();

// ดึงหมวดหมู่
$sql_cat = "SELECT * FROM budget_categories ORDER BY sort_order ASC, id ASC";
$res_cat = $conn->query($sql_cat);
$categories = $res_cat ? $res_cat->fetch_all(MYSQLI_ASSOC) : [];

// ดึงโครงการ
$fiscal_year_id = $_SESSION['fiscal_year_id'] ?? null;
$sql_proj = "SELECT p.*, fs.name as funding_source_name, et.name as expenditure_type_name 
             FROM projects p 
             LEFT JOIN funding_sources fs ON p.funding_source_id = fs.id 
             LEFT JOIN expenditure_types et ON p.expenditure_type_id = et.id 
             WHERE 1=1 ";
if ($fiscal_year_id) {
    $sql_proj .= " AND p.fiscal_year_id = $fiscal_year_id ";
}
$sql_proj .= " ORDER BY p.id DESC";
$res_proj = $conn->query($sql_proj);
$projects = $res_proj ? $res_proj->fetch_all(MYSQLI_ASSOC) : [];

// ดึง Funding Sources
$sql_fs = "SELECT * FROM funding_sources ORDER BY id ASC";
$res_fs = $conn->query($sql_fs);
$funding_sources = $res_fs ? $res_fs->fetch_all(MYSQLI_ASSOC) : [];

// ดึง Expenditure Types
$sql_et = "SELECT * FROM expenditure_types ORDER BY id ASC";
$res_et = $conn->query($sql_et);
$expenditure_types = $res_et ? $res_et->fetch_all(MYSQLI_ASSOC) : [];

// จัดกลุ่มโครงการตามหมวดหมู่
$cat_projects = [];
$total_estimated = 0;
$total_allocated = 0;
$total_actual = 0;
foreach ($projects as $p) {
    $cat_projects[$p['category_id']][] = $p;
    $total_estimated += $p['estimated_amount'];
    $total_allocated += $p['allocated_amount'];
    $total_actual += $p['actual_amount'];
}

// ดึงยอดเงินกองกลาง (Global Budget Pool)
$global_pool = $budgetCtrl->getGlobalBudgetPoolTotal($fiscal_year_id ?? 0);
$pool_remaining = $global_pool - $total_allocated;

$overall_percent = $global_pool > 0 ? min(100, ($total_allocated / $global_pool) * 100) : 0;

// Removed income summary and allocated summary per user request
$message = '';
$messageType = 'info';
if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    $messageType = 'success';
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    $messageType = 'error';
    unset($_SESSION['error']);
}

$page_title = 'จัดการโครงการและหมวดหมู่';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการโครงการและหมวดหมู่ | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        .category-row {
            /* Styles moved to style.css for dark mode support */
        }
        .project-row td {
            vertical-align: middle;
        }
        .indent-project {
            padding-left: 2.5rem !important;
            position: relative;
        }
        .indent-project::before {
            content: "";
            position: absolute;
            left: 1rem;
            top: 50%;
            width: 1rem;
            height: 1px;
            background-color: #dee2e6;
        }
        .indent-project::after {
            content: "";
            position: absolute;
            left: 1rem;
            top: 0;
            width: 1px;
            height: 50%;
            background-color: #dee2e6;
        }
        .period-input {
            width: 120px;
            text-align: right;
            display: inline-block;
        }
        .progress-slim {
            height: 6px;
            border-radius: 3px;
            background-color: #e9ecef;
            margin-top: 5px;
        }
        .summary-card {
            border-radius: 12px;
            border: none;
            transition: transform 0.2s;
        }
        .summary-card:hover {
            transform: translateY(-2px);
        }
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
                        <i class="bi bi-cash-coin icon-gradient-primary me-2"></i> จัดสรรเงินเข้าโครงการ (งบจริง)
                    </h4>
                    <p class="text-muted mb-0">ระบบบันทึกและตรวจสอบเงินจัดสรรจริงสำหรับแต่ละโครงการ</p>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <div class="input-group me-2" style="width: 250px;">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="projectSearch" class="form-control border-start-0 ps-0" placeholder="ค้นหาโครงการ..." onkeyup="filterProjects()">
                    </div>
                    <button class="btn btn-primary px-3 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#addGlobalPoolModal">
                        <i class="bi bi-wallet2 me-1"></i> นำเงินเข้าระบบ (กองกลาง)
                    </button>
                </div>
            </div>


            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card summary-card bg-primary text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">งบจริงรวมทั้งหมด (กองกลาง)</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($global_pool, 2); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-wallet2 fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card summary-card bg-info text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">จัดสรรให้โครงการแล้ว</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_allocated, 2); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-diagram-3 fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card summary-card bg-success text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">ใช้จ่ายจริงทั้งหมด</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_actual, 2); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-cart-check fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card summary-card <?php echo $pool_remaining >= 0 ? 'bg-warning' : 'bg-danger'; ?> text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75 text-dark">คงเหลือรอจัดสรร (กองกลาง)</p>
                                    <h3 class="mb-0 fw-bold text-dark">฿<?php echo number_format($pool_remaining, 2); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-piggy-bank fs-4 text-dark"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-enterprise border-0 shadow-sm">
                <div class="card-header bg-white border-bottom p-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-list-task me-2 text-primary"></i> รายการโครงการ</h5>
                </div>
                <div class="card-body p-0">
                    <div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">หมวดหมู่ / ชื่อโครงการ</th>
                                        <th class="text-end view-header-amount" style="width: 150px;">งบตามแผน (฿)</th>
                                        <th class="text-end view-header-allocated" style="width: 150px;">งบจัดสรร (฿)</th>
                                        <th class="text-end view-header-actual" style="width: 150px;">ใช้จ่ายจริง (฿)</th>
                                        <th class="text-end view-header-remain" style="width: 150px;">คงเหลือ (฿)</th>
                                        <th class="text-center view-header-action" style="width: 120px;">การทำงาน</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $modals_html = '';
                                    
                                    if (empty($categories)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="bi bi-folder-x display-4 mb-3 d-block text-black-50"></i>
                                            ยังไม่มีหมวดหมู่งบประมาณ กรุณาเพิ่มหมวดหมู่ก่อน
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                    
                                    <?php foreach ($categories as $cat): ?>
                                    <!-- Category Row -->
                                    <tr class="category-row">
                                        <td colspan="5" class="ps-4 fw-bold text-dark border-bottom">
                                            <i class="bi bi-folder2-open text-primary me-2"></i>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                            <span class="badge bg-secondary ms-2 rounded-pill" style="font-size: 0.7rem;">
                                                <?php echo isset($cat_projects[$cat['id']]) ? count($cat_projects[$cat['id']]) : 0; ?> โครงการ
                                            </span>
                                        </td>
                                        <td class="text-center border-bottom">
                                            <!-- การจัดการหมวดหมู่ไปทำที่หน้างบขอตั้ง -->
                                        </td>
                                    </tr>
                                    
                                        <?php 
                                        if (isset($cat_projects[$cat['id']]) && count($cat_projects[$cat['id']]) > 0):
                                            foreach ($cat_projects[$cat['id']] as $p):
                                                $p_rem = $p['allocated_amount'] - $p['actual_amount'];
                                                $pct = $p['allocated_amount'] > 0 ? min(100, ($p['actual_amount'] / $p['allocated_amount']) * 100) : 0;
                                                $pb_color = $pct > 90 ? 'bg-danger' : ($pct > 75 ? 'bg-warning' : 'bg-success');
                                                
                                                // ข้อมูลแต่ละงวดสำหรับ JS
                                                $period_data = isset($matrix[$cat['id']]['projects'][$p['id']]['installments']) 
                                                    ? $matrix[$cat['id']]['projects'][$p['id']]['installments'] 
                                                    : [];
                                                    
                                                // Modals for edit
                                                
                                                // Create Modal HTML (For Top Up)
                                                $modals_html .= '
                                                <div class="modal fade" id="topupProjectModal'.$p['id'].'" tabindex="-1">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                                            <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-cash-stack text-success me-2"></i> เพิ่มเงินเข้าโครงการ</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form action="../../actions/plan/add_allocation.php" method="POST">
                                                                <input type="hidden" name="project_id" value="'.$p['id'].'">
                                                                <div class="modal-body p-4">
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">ชื่อโครงการ</label>
                                                                        <input type="text" class="form-control" value="'.htmlspecialchars($p['name']).'" readonly>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold text-primary">จำนวนเงินที่เพิ่ม (บาท)</label>
                                                                        <input type="number" name="amount" class="form-control border-primary-subtle" step="0.01" min="0.01" required>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">หมายเหตุ (อ้างอิง)</label>
                                                                        <input type="text" name="remark" class="form-control" placeholder="เช่น อนุมัติงวด 1, เงินอุดหนุนเพิ่มเติม" required>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer border-0 p-4 pt-0">
                                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                                                                    <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>';
                                        ?>
                                        <!-- Project Row -->
                                        <tr class="project-row" data-project-id="<?php echo $p['id']; ?>" data-estimated="<?php echo number_format($p['estimated_amount'], 2); ?>" data-periods='<?php echo json_encode($period_data); ?>'>
                                            <td class="indent-project text-dark">
                                                <?php echo htmlspecialchars($p['name']); ?>
                                                <?php if ($p['status'] !== 'active'): ?>
                                                    <span class="badge bg-secondary ms-1">ปิด/ระงับ</span>
                                                <?php endif; ?>
                                                <div class="small text-muted mt-1">
                                                    <?php 
                                                    $fs_text = $p['funding_source_name'] ?? '-';
                                                    if ($fs_text === 'อื่นๆ' && !empty($p['other_funding_source'])) {
                                                        $fs_text .= ' (' . $p['other_funding_source'] . ')';
                                                    }
                                                    echo '<span class="badge bg-light text-dark border me-1"><i class="bi bi-wallet2"></i> ' . htmlspecialchars($fs_text) . '</span>';
                                                    if (!empty($p['expenditure_type_name'])) {
                                                        echo '<span class="badge bg-light text-dark border me-1"><i class="bi bi-tags"></i> ' . htmlspecialchars($p['expenditure_type_name']) . '</span>';
                                                    }
                                                    ?>
                                                </div>
                                            </td>
                                            
                                            <td class="text-end fw-semibold text-muted cell-amount">
                                                <?php echo number_format($p['estimated_amount'], 2); ?>
                                            </td>

                                            <td class="text-end fw-bold text-primary cell-allocated">
                                                <?php echo number_format($p['allocated_amount'], 2); ?>
                                            </td>
                                            
                                            <td class="text-end fw-semibold text-danger cell-actual">
                                                <?php echo number_format($p['actual_amount'], 2); ?>
                                            </td>
                                            
                                            <td class="text-end fw-bold text-success cell-remain">
                                                <div class="mb-1"><?php echo number_format($p_rem, 2); ?></div>
                                                <div class="progress progress-slim">
                                                    <div class="progress-bar <?php echo $pb_color; ?>" style="width: <?php echo $pct; ?>%"></div>
                                                </div>
                                            </td>
                                            
                                            <td class="text-center cell-action">
                                                <div class="d-flex justify-content-center gap-1">
                                                    <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#topupProjectModal<?php echo $p['id']; ?>" title="เพิ่มเงินเข้า">
                                                        <i class="bi bi-plus-circle"></i> เติมเงิน
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-info" onclick="viewHistory(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['name'], ENT_QUOTES); ?>')" title="ประวัติเงินเข้า">
                                                        <i class="bi bi-clock-history"></i> ประวัติ
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; 
                                        else: ?>
                                        <tr>
                                            <td colspan="6" class="indent-project text-muted fst-italic small py-2">
                                                - ไม่มีโครงการในหมวดหมู่นี้ -
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    
    <!-- Modals -->
    <?php echo $modals_html; ?>
    
    <!-- Modal: Add Category -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-folder-plus text-primary me-2"></i> เพิ่มหมวดหมู่ใหม่</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_category.php" method="POST">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label-enterprise">ชื่อหมวดหมู่</label>
                            <input type="text" name="name" class="form-control form-control-enterprise" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">บันทึกหมวดหมู่</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Add Project -->
    <div class="modal fade" id="addProjectModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-plus-lg text-primary me-2"></i> สร้างโครงการใหม่</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_project.php" method="POST">
                    <input type="hidden" name="source" value="manage_structure">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label-enterprise">หมวดหมู่งบประมาณ</label>
                            <select name="category_id" class="form-select form-control-enterprise" required>
                                <option value="">-- เลือกหมวดหมู่ --</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-enterprise">ชื่อโครงการ</label>
                            <input type="text" name="name" class="form-control form-control-enterprise" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label-enterprise">แหล่งเงิน (Funding Source)</label>
                            <select name="funding_source_id" class="form-select form-control-enterprise" id="fundingSourceSelect" onchange="toggleOtherFundingSource()" required>
                                <option value="">-- เลือกแหล่งเงิน --</option>
                                <?php foreach ($funding_sources as $fs): ?>
                                <option value="<?php echo $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3" id="otherFundingSourceDiv" style="display: none;">
                            <label class="form-label-enterprise">ระบุแหล่งเงินอื่น</label>
                            <input type="text" name="other_funding_source" id="otherFundingSourceInput" class="form-control form-control-enterprise">
                        </div>

                        <div class="mb-3">
                            <label class="form-label-enterprise">หมวดรายจ่าย</label>
                            <select name="expenditure_type_id" class="form-select form-control-enterprise" required>
                                <option value="">-- เลือกหมวดรายจ่าย --</option>
                                <?php foreach ($expenditure_types as $et): ?>
                                <option value="<?php echo $et['id']; ?>"><?php echo htmlspecialchars($et['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label-enterprise">งบตามแผน (งบขอตั้ง)</label>
                                <input type="number" name="amount" class="form-control form-control-enterprise" step="0.01" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-enterprise text-primary">งบจัดสรรจริง (ถ้ารู้แล้ว)</label>
                                <input type="number" name="allocated_amount" class="form-control form-control-enterprise border-primary-subtle" step="0.01" value="0">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">บันทึกโครงการ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    

    
    <!-- Modal: View History -->
    <div class="modal fade" id="historyModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-clock-history text-primary me-2"></i> ประวัติเงินเข้า: <span id="historyProjectName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>วันที่ทำรายการ</th>
                                    <th>หมายเหตุ</th>
                                    <th class="text-end">จำนวนเงิน (฿)</th>
                                    <th>ผู้ทำรายการ</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody">
                                <!-- Data will be loaded here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal: Add Global Pool -->
    <div class="modal fade" id="addGlobalPoolModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-wallet2 text-primary me-2"></i> นำเงินเข้าระบบ (กองกลาง)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_global_pool.php" method="POST">
                    <div class="modal-body p-4">
                        <div class="alert alert-info border-0 bg-info bg-opacity-10 mb-4">
                            <div class="d-flex">
                                <i class="bi bi-info-circle-fill text-info fs-4 me-3"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">กองกลางปัจจุบัน</h6>
                                    <p class="mb-0">เงินรอจัดสรร: <strong class="fs-5 text-primary">฿<?php echo number_format($pool_remaining, 2); ?></strong></p>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-enterprise fw-bold">จำนวนเงินที่ได้รับ (บาท)</label>
                            <input type="number" name="amount" class="form-control form-control-enterprise border-primary-subtle" step="0.01" min="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-enterprise fw-bold">หมายเหตุ / แหล่งที่มา</label>
                            <input type="text" name="remark" class="form-control form-control-enterprise" placeholder="เช่น เงินอุดหนุนงวด 1, ค่าเทอม" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">บันทึกเงินเข้าระบบ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function viewHistory(projectId, projectName) {
            document.getElementById('historyProjectName').textContent = projectName;
            document.getElementById('historyTableBody').innerHTML = '<tr><td colspan="4" class="text-center py-4">กำลังโหลดข้อมูล...</td></tr>';
            
            const modal = new bootstrap.Modal(document.getElementById('historyModal'));
            modal.show();
            
            fetch('../../actions/plan/get_allocations.php?project_id=' + projectId)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        let html = '';
                        let total = 0;
                        if (data.data.length === 0) {
                            html = '<tr><td colspan="4" class="text-center text-muted py-4">ไม่มีประวัติเงินเข้า</td></tr>';
                        } else {
                            data.data.forEach(row => {
                                total += parseFloat(row.amount);
                                html += `
                                    <tr>
                                        <td>${row.created_at}</td>
                                        <td>${row.remark}</td>
                                        <td class="text-end fw-bold text-success">${new Intl.NumberFormat('en-US', {minimumFractionDigits: 2}).format(row.amount)}</td>
                                        <td>${row.creator_name || '-'}</td>
                                    </tr>
                                `;
                            });
                            html += `
                                <tr class="table-light">
                                    <td colspan="2" class="text-end fw-bold">รวมเงินเข้าทั้งหมด:</td>
                                    <td class="text-end fw-bold text-primary">${new Intl.NumberFormat('en-US', {minimumFractionDigits: 2}).format(total)}</td>
                                    <td></td>
                                </tr>
                            `;
                        }
                        document.getElementById('historyTableBody').innerHTML = html;
                    } else {
                        document.getElementById('historyTableBody').innerHTML = '<tr><td colspan="4" class="text-center text-danger py-4">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>';
                    }
                })
                .catch(err => {
                    console.error(err);
                    document.getElementById('historyTableBody').innerHTML = '<tr><td colspan="4" class="text-center text-danger py-4">ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้</td></tr>';
                });
        }
        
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
        
        function toggleOtherFundingSource() {
            var select = document.getElementById('fundingSourceSelect');
            var otherDiv = document.getElementById('otherFundingSourceDiv');
            var otherInput = document.getElementById('otherFundingSourceInput');
            var selectedText = select.options[select.selectedIndex].text;
            if (selectedText === 'อื่นๆ') {
                otherDiv.style.display = 'block';
                otherInput.setAttribute('required', 'required');
            } else {
                otherDiv.style.display = 'none';
                otherInput.removeAttribute('required');
                otherInput.value = '';
            }
        }
        
        function toggleEditOtherFundingSource(projectId) {
            var select = document.getElementById('editFundingSourceSelect' + projectId);
            var otherDiv = document.getElementById('editOtherFundingSourceDiv' + projectId);
            var otherInput = document.getElementById('editOtherFundingSourceInput' + projectId);
            if(select.selectedIndex === -1) return;
            var selectedText = select.options[select.selectedIndex].text;
            if (selectedText === 'อื่นๆ') {
                otherDiv.style.display = 'block';
                otherInput.setAttribute('required', 'required');
            } else {
                otherDiv.style.display = 'none';
                otherInput.removeAttribute('required');
                otherInput.value = '';
            }
        }
        

    </script>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($message): ?>
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
            Toast.fire({
                icon: '<?php echo $messageType; ?>',
                title: '<?php echo addslashes($message); ?>'
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>
