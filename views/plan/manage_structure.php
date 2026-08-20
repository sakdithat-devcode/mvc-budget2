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
$total_actual = 0;
foreach ($projects as $p) {
    $cat_projects[$p['category_id']][] = $p;
    $total_estimated += $p['estimated_amount'];
    $total_actual += $p['actual_amount'];
}
$total_remaining = $total_estimated - $total_actual;
$overall_percent = $total_estimated > 0 ? min(100, ($total_actual / $total_estimated) * 100) : 0;

// คำนวณยอดเงินรายได้ที่รับเข้ามาจริง (สำหรับแสดงสถานะ)
$sql_incomes_total = "SELECT funding_source_id, SUM(amount) as total_received FROM incomes GROUP BY funding_source_id";
$res_inc = $conn->query($sql_incomes_total);
$incomes_summary = [];
if($res_inc) {
    while($r = $res_inc->fetch_assoc()) {
        $incomes_summary[$r['funding_source_id']] = $r['total_received'];
    }
}

// ยอดจัดสรรไปแล้วของแต่ละ funding_source (ID 2, 4, 5)
$allocated_summary = [];
foreach ($projects as $p) {
    $fs_id = $p['funding_source_id'];
    if (!isset($allocated_summary[$fs_id])) $allocated_summary[$fs_id] = 0;
    $allocated_summary[$fs_id] += $p['estimated_amount'];
}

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
                        <i class="bi bi-folder-plus icon-gradient-primary me-2"></i> จัดการโครงการและหมวดหมู่
                    </h4>
                    <p class="text-muted mb-0">รวมศูนย์การจัดการโครงการและการจัดสรรงบประมาณรายงวด</p>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <div class="input-group me-2" style="width: 250px;">
                        <span class="input-group-text bg-white border-end-0 text-muted border-secondary-subtle"><i class="bi bi-search"></i></span>
                        <input type="text" id="projectSearch" class="form-control border-start-0 ps-0 border-secondary-subtle" placeholder="ค้นหาโครงการ..." onkeyup="filterProjects()">
                    </div>
                    <button class="btn btn-outline-primary px-3 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="bi bi-folder-plus me-1"></i> เพิ่มหมวดหมู่
                    </button>
                    <button class="btn btn-primary px-3 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                        <i class="bi bi-plus-lg me-1"></i> เพิ่มโครงการ
                    </button>
                </div>
            </div>

            <!-- Income Validation Summary -->
            <div class="row g-2 mb-3">
                <?php foreach([2, 4, 5] as $track_id): 
                    $fs_name = '';
                    foreach($funding_sources as $fs) {
                        if($fs['id'] == $track_id) { $fs_name = $fs['name']; break; }
                    }
                    if(!$fs_name) continue;
                    
                    $inc = $incomes_summary[$track_id] ?? 0;
                    $alloc = $allocated_summary[$track_id] ?? 0;
                    $rem = $inc - $alloc;
                    
                    if($inc > 0 || $alloc > 0):
                ?>
                <div class="col-md-4">
                    <div class="alert <?php echo $rem < 0 ? 'alert-danger border-danger border-start border-4' : 'alert-info border-info border-start border-4'; ?> py-2 mb-0 shadow-sm d-flex justify-content-between align-items-center">
                        <div class="small fw-bold">
                            <i class="bi bi-wallet2 me-1"></i> <?php echo htmlspecialchars($fs_name); ?>
                        </div>
                        <div class="text-end small">
                            <div class="text-muted" style="font-size: 0.75rem;">รับเข้าจริง: ฿<?php echo number_format($inc, 2); ?></div>
                            <div class="<?php echo $rem < 0 ? 'text-danger fw-bold' : 'text-success fw-bold'; ?>" style="font-size: 0.8rem;">
                                <?php if($rem < 0): ?><i class="bi bi-exclamation-triangle-fill"></i> เกินงบ: ฿<?php echo number_format(abs($rem), 2); ?><?php else: ?>ว่างให้ตั้งงบ: ฿<?php echo number_format($rem, 2); ?><?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; endforeach; ?>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card summary-card bg-primary text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">งบประมาณตั้งไว้ทั้งหมด</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_estimated, 2); ?></h3>
                                </div>
                                <div class="fs-1 opacity-50"><i class="bi bi-cash-stack"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card summary-card bg-success text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">ใช้จ่ายจริงทั้งหมด</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_actual, 2); ?></h3>
                                </div>
                                <div class="fs-1 opacity-50"><i class="bi bi-cart-check"></i></div>
                            </div>
                            <div class="progress mt-3 bg-white bg-opacity-25" style="height: 4px;">
                                <div class="progress-bar bg-white" style="width: <?php echo $overall_percent; ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card summary-card bg-info text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">คงเหลือทั้งหมด</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_remaining, 2); ?></h3>
                                </div>
                                <div class="fs-1 opacity-50"><i class="bi bi-piggy-bank"></i></div>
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
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#addPeriodModal">
                            <i class="bi bi-plus-circle me-1"></i> เพิ่มงวดใหม่
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div id="installmentsForm">
                        <input type="hidden" id="formPeriodId" value="">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">หมวดหมู่ / ชื่อโครงการ</th>
                                        <th class="text-end view-header-amount" style="width: 180px;">งบประมาณรวม (฿)</th>
                                        <th class="text-end view-header-actual" style="width: 150px;">ใช้จ่ายจริง (฿)</th>
                                        <th class="text-end view-header-remain" style="width: 150px;">คงเหลือ (฿)</th>
                                        <th class="text-center view-header-action" style="width: 180px;">การทำงาน</th>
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
                                        <td colspan="4" class="ps-4 fw-bold text-dark border-bottom">
                                            <i class="bi bi-folder2-open text-primary me-2"></i>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                            <span class="badge bg-secondary ms-2 rounded-pill" style="font-size: 0.7rem;">
                                                <?php echo isset($cat_projects[$cat['id']]) ? count($cat_projects[$cat['id']]) : 0; ?> โครงการ
                                            </span>
                                        </td>
                                        <td class="text-center border-bottom">
                                            <a href="../../actions/plan/update_category_order.php?category_id=<?php echo $cat['id']; ?>&action=up" class="btn btn-sm btn-link text-secondary p-0 me-1" title="เลื่อนขึ้น"><i class="bi bi-arrow-up"></i></a>
                                            <a href="../../actions/plan/update_category_order.php?category_id=<?php echo $cat['id']; ?>&action=down" class="btn btn-sm btn-link text-secondary p-0 me-2" title="เลื่อนลง"><i class="bi bi-arrow-down"></i></a>
                                            <a href="../../actions/plan/delete_category.php?id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-link text-danger p-0" onclick="return confirm('ยืนยันลบหมวดหมู่? (ลบได้เฉพาะที่ไม่มีโครงการ)');" title="ลบหมวดหมู่">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    
                                        <?php 
                                        if (isset($cat_projects[$cat['id']]) && count($cat_projects[$cat['id']]) > 0):
                                            foreach ($cat_projects[$cat['id']] as $p):
                                                $p_rem = $p['estimated_amount'] - $p['actual_amount'];
                                                $pct = $p['estimated_amount'] > 0 ? min(100, ($p['actual_amount'] / $p['estimated_amount']) * 100) : 0;
                                                $pb_color = $pct > 90 ? 'bg-danger' : ($pct > 75 ? 'bg-warning' : 'bg-success');
                                                
                                                // ข้อมูลแต่ละงวดสำหรับ JS
                                                $period_data = isset($matrix[$cat['id']]['projects'][$p['id']]['installments']) 
                                                    ? $matrix[$cat['id']]['projects'][$p['id']]['installments'] 
                                                    : [];
                                                    
                                                // Modals for edit
                                                $cat_options = '';
                                                foreach ($categories as $c) {
                                                    $selected = ($c['id'] == $p['category_id']) ? 'selected' : '';
                                                    $cat_options .= '<option value="'.$c['id'].'" '.$selected.'>'.htmlspecialchars($c['name']).'</option>';
                                                }
                                                
                                                $fs_options = '<option value="">-- เลือกแหล่งเงิน --</option>';
                                                foreach ($funding_sources as $fs) {
                                                    $selected = ($fs['id'] == $p['funding_source_id']) ? 'selected' : '';
                                                    $fs_options .= '<option value="'.$fs['id'].'" '.$selected.'>'.htmlspecialchars($fs['name']).'</option>';
                                                }
                                                
                                                $et_options = '<option value="">-- เลือกหมวดรายจ่าย --</option>';
                                                foreach ($expenditure_types as $et) {
                                                    $selected = ($et['id'] == $p['expenditure_type_id']) ? 'selected' : '';
                                                    $et_options .= '<option value="'.$et['id'].'" '.$selected.'>'.htmlspecialchars($et['name']).'</option>';
                                                }
                                                
                                                $showOtherFS = ($p['funding_source_name'] === 'อื่นๆ') ? 'block' : 'none';
                                                
                                                // Create Modal HTML
                                                $modals_html .= '
                                                <div class="modal fade" id="editProjectModal'.$p['id'].'" tabindex="-1">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
                                                            <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-primary me-2"></i> แก้ไขโครงการ</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form action="../../actions/plan/edit_project.php" method="POST">
                                                                <input type="hidden" name="project_id" value="'.$p['id'].'">
                                                                <div class="modal-body p-4">
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">หมวดหมู่งบประมาณ</label>
                                                                        <select name="category_id" class="form-select" required>
                                                                            '.$cat_options.'
                                                                        </select>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">ชื่อโครงการ</label>
                                                                        <input type="text" name="name" class="form-control" value="'.htmlspecialchars($p['name']).'" required>
                                                                    </div>
                                                                    
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">แหล่งเงิน (Funding Source)</label>
                                                                        <select name="funding_source_id" class="form-select" id="editFundingSourceSelect'.$p['id'].'" onchange="toggleEditOtherFundingSource('.$p['id'].')" required>
                                                                            '.$fs_options.'
                                                                        </select>
                                                                    </div>
                                                                    <div class="mb-3" id="editOtherFundingSourceDiv'.$p['id'].'" style="display: '.$showOtherFS.';">
                                                                        <label class="form-label fw-bold">ระบุแหล่งเงินอื่น</label>
                                                                        <input type="text" name="other_funding_source" id="editOtherFundingSourceInput'.$p['id'].'" class="form-control" value="'.htmlspecialchars($p['other_funding_source'] ?? '').'">
                                                                    </div>

                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">หมวดรายจ่าย</label>
                                                                        <select name="expenditure_type_id" class="form-select" required>
                                                                            '.$et_options.'
                                                                        </select>
                                                                    </div>
                                                                    
                                                                    <hr class="my-4">
                                                                    <h6 class="fw-bold mb-3"><i class="bi bi-cash-coin text-success me-2"></i> จัดสรรงบประมาณรายงวด</h6>
                                                                    <div class="row g-2">';
                                                                    
                                                                    foreach ($periods as $prd) {
                                                                        $pid = $prd['id'];
                                                                        $pamt = isset($period_data[$pid]['amount']) ? $period_data[$pid]['amount'] : 0;
                                                                        $modals_html .= '
                                                                        <div class="col-md-6 mb-2">
                                                                            <label class="form-label small">'.htmlspecialchars($prd['name']).'</label>
                                                                            <div class="input-group input-group-sm">
                                                                                <span class="input-group-text">฿</span>
                                                                                <input type="number" name="period_amounts['.$pid.']" class="form-control" value="'.$pamt.'" step="0.01" min="0">
                                                                            </div>
                                                                        </div>';
                                                                    }
                                                                    
                                                                    $modals_html .= '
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
                                            
                                            <!-- These cells will be manipulated by JS based on view -->
                                            <td class="text-end fw-semibold cell-amount">
                                                <div class="view-all-content">
                                                    <?php echo number_format($p['estimated_amount'], 2); ?>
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
                                                        <div class="progress-bar <?php echo $pb_color; ?>" style="width: <?php echo $pct; ?>%"></div>
                                                    </div>
                                                </div>
                                                <div class="view-period-content d-none period-remain-display">
                                                    <div class="mb-1 remain-text">0.00</div>
                                                </div>
                                            </td>
                                            
                                            <td class="text-center cell-action">
                                                <!-- Action buttons -->
                                                <div class="d-flex justify-content-center gap-1">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editProjectModal<?php echo $p['id']; ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <a href="../../actions/plan/delete_project.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันลบ?');">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; 
                                        else: ?>
                                        <tr>
                                            <td colspan="5" class="indent-project text-muted fst-italic small py-2">
                                                - ไม่มีโครงการในหมวดหมู่นี้ -
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Footer bar for saving period (hidden in 'all' view) -->
                        <div id="savePeriodBar" class="card-footer bg-light border-top p-3 d-none d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted"><i class="bi bi-info-circle"></i> แก้ไขตัวเลขและกดบันทึก ข้อมูลรวมทุกงวดจะเป็นงบประมาณตั้งไว้ของโครงการอัตโนมัติ</span>
                            </div>
                            <div>
                                <button type="button" class="btn btn-outline-danger me-2" id="deletePeriodBtn" onclick="deleteCurrentPeriod()">ลบงวดนี้</button>
                                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-2"></i> บันทึกข้อมูลสำหรับงวดนี้</button>
                            </div>
                        </div>
                    </form>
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
                        
                        <div class="mb-3">
                            <label class="form-label-enterprise">งบประมาณเริ่มต้น (บาท)</label>
                            <input type="number" name="amount" class="form-control form-control-enterprise" step="0.01" value="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-enterprise">ระบุงวดที่ต้องการจัดสรรงบ (ถ้ามี)</label>
                            <select name="period_id" class="form-select form-control-enterprise">
                                <option value="">-- ไม่ระบุงวด (เป็นงบรวม) --</option>
                                <?php foreach ($periods as $period): ?>
                                <option value="<?php echo $period['id']; ?>"><?php echo htmlspecialchars($period['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted mt-1">หลังจากสร้างแล้ว คุณสามารถแก้ไขงบประมาณรายงวดได้ที่ตารางด้านหลัง</small>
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
    
    <!-- Modal: Add Period -->
    <div class="modal fade" id="addPeriodModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-calendar-plus text-primary me-2"></i> เพิ่มงวดใหม่</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_period.php" method="POST">
                    <input type="hidden" name="source" value="manage_structure">
                    <div class="modal-body p-4">
                        <div class="mb-0">
                            <label class="form-label-enterprise">ชื่องวด (เช่น งวด 1, Q1, ตุลา)</label>
                            <input type="text" name="name" class="form-control form-control-enterprise" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="submit" class="btn btn-primary w-100">สร้างงวดใหม่</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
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
        
        function changePeriodView() {
            const selector = document.getElementById('periodSelector');
            const periodId = selector.value;
            const periodName = selector.options[selector.selectedIndex].text;
            
            // Set form period ID
            document.getElementById('formPeriodId').value = periodId;
            
            const viewAllElems = document.querySelectorAll('.view-all-content');
            const viewPeriodElems = document.querySelectorAll('.view-period-content');
            const saveBar = document.getElementById('savePeriodBar');
            const headerAmount = document.querySelector('.view-header-amount');
            
            if (periodId === 'all') {
                // Show All view
                viewAllElems.forEach(el => el.classList.remove('d-none'));
                viewPeriodElems.forEach(el => el.classList.add('d-none'));
                saveBar.classList.remove('d-flex');
                saveBar.classList.add('d-none');
                headerAmount.innerText = 'งบประมาณรวม (฿)';
                
                // Show actual and remain columns
                document.querySelectorAll('.view-header-actual, .view-header-remain, .cell-actual, .cell-remain').forEach(el => {
                    el.style.display = 'table-cell';
                });
                
                // Set category row colspan back to 4
                document.querySelectorAll('.category-row > td:first-child').forEach(td => {
                    td.setAttribute('colspan', '4');
                });
            } else {
                // Show Period view
                viewAllElems.forEach(el => el.classList.add('d-none'));
                viewPeriodElems.forEach(el => el.classList.remove('d-none'));
                saveBar.classList.add('d-flex');
                saveBar.classList.remove('d-none');
                headerAmount.innerText = 'งบประมาณ ' + periodName + ' (฿)';
                
                // Populate text cells with data for the selected period
                document.querySelectorAll('.project-row').forEach(row => {
                    const periodsData = JSON.parse(row.dataset.periods || '{}');
                    const amtDisplay = row.querySelector('.period-amount-display');
                    const actDisplay = row.querySelector('.period-actual-display');
                    const remDisplay = row.querySelector('.period-remain-display .remain-text');
                    const cellActual = row.querySelector('.cell-actual');
                    const cellRemain = row.querySelector('.cell-remain');
                    
                    let pAmt = 0;
                    let pAct = 0;
                    if (periodsData[periodId]) {
                        pAmt = parseFloat(periodsData[periodId].amount || 0);
                        pAct = parseFloat(periodsData[periodId].actual_amount || 0);
                    }
                    
                    let pRem = pAmt - pAct;
                    
                    amtDisplay.innerText = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(pAmt);
                });
                
                // Hide actual and remain columns for period view
                document.querySelectorAll('.view-header-actual, .view-header-remain, .cell-actual, .cell-remain').forEach(el => {
                    el.style.display = 'none';
                });
                
                // Set category row colspan to 2 (since 2 columns are hidden)
                document.querySelectorAll('.category-row > td:first-child').forEach(td => {
                    td.setAttribute('colspan', '2');
                });
            }
        }
        
        function deleteCurrentPeriod() {
            const selector = document.getElementById('periodSelector');
            const periodId = selector.value;
            const periodName = selector.options[selector.selectedIndex].text;
            
            if (periodId === 'all') return;
            
            if (confirm('คุณแน่ใจหรือไม่ว่าต้องการลบ ' + periodName + '? \nข้อมูลเงินงบประมาณในงวดนี้จะหายไปทั้งหมด')) {
                window.location.href = '../../actions/plan/delete_period.php?id=' + periodId + '&source=manage_structure';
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
