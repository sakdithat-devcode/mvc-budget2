<?php
// ไฟล์: views/plan/manage_structure.php
// หน้าจัดการหมวดหมู่และโครงการ (รวมศูนย์ตามที่ผู้ใช้วาด Draft มา)
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/CSRF.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

$budgetCtrl = new BudgetController($conn);
$periods = $budgetCtrl->getActivePeriods();
$matrix = $budgetCtrl->getInstallmentMatrix();

// ดึงหมวดหมู่และโครงการ (ใช้ Controller)
$categories = $budgetCtrl->getAllCategories();
$projects = $budgetCtrl->getProjectHierarchy();

// ดึง Funding Sources
$funding_sources = $budgetCtrl->getFundingSources();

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
$fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;

// Fetch Central Fund Summaries
$central_funds = [];
foreach ($funding_sources as $fs) {
    $central_funds[$fs['id']] = $budgetCtrl->getCentralFundSummary($fiscal_year_id, $fs['id']);
}

$total_remaining = $total_allocated - $total_actual;
$overall_percent = $total_allocated > 0 ? min(100, ($total_actual / $total_allocated) * 100) : 0;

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
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $messageType === 'error' ? 'danger' : ($messageType === 'success' ? 'success' : 'info') ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-<?= $messageType === 'error' ? 'exclamation-triangle-fill' : 'check-circle-fill' ?> fs-4 me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1"><?= $messageType === 'error' ? 'เกิดข้อผิดพลาด' : 'สำเร็จ' ?></h6>
                            <span><?= htmlspecialchars($message) ?></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3 mb-4">
                <div>
                    <h4 class="mb-1 fw-bold theme-text">
                        <i class="bi bi-folder-plus icon-gradient-primary me-2"></i> จัดการโครงการและงบประมาณ
                    </h4>
                    <p class="text-muted mb-0">ระบบจัดการโครงสร้าง และกำหนดงบประมาณ (งบขอตั้งและงบจริง)</p>
                </div>
                <div class="d-flex flex-column flex-sm-row gap-2 align-items-stretch align-items-sm-center ms-auto">
                    <div class="input-group mb-2 mb-sm-0" style="max-width: 300px;">
                        <span class="input-group-text bg-white border-end-0 text-muted border-secondary-subtle"><i class="bi bi-search"></i></span>
                        <input type="text" id="projectSearch" class="form-control border-start-0 ps-0 border-secondary-subtle" placeholder="ค้นหาโครงการ..." onkeyup="filterProjects()">
                    </div>
                    <div class="d-flex gap-2">
                        <?php if (!$current_fy_is_closed): ?>
                        <button class="btn btn-outline-primary px-3 py-2 rounded-3 text-nowrap" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                            <i class="bi bi-folder-plus me-1"></i> <span class="d-none d-sm-inline">เพิ่มหมวดหมู่</span><span class="d-inline d-sm-none">หมวดหมู่</span>
                        </button>
                        <button class="btn btn-primary px-3 py-2 rounded-3 text-nowrap" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                            <i class="bi bi-plus-lg me-1"></i> <span class="d-none d-sm-inline">เพิ่มโครงการ</span><span class="d-inline d-sm-none">โครงการ</span>
                        </button>
                        <?php else: ?>
                        <button class="btn btn-secondary px-3 py-2 rounded-3" disabled title="ปีงบประมาณถูกปิดแล้ว">
                            <i class="bi bi-lock-fill me-1"></i> ปิดปีงบแล้ว
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


            <div id="summaryCardsContainer">
            
            <!-- Central Fund Summary -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold theme-text mb-0"><i class="bi bi-bank me-2"></i>เงินกองกลางคงเหลือ (Central Fund)</h6>
            </div>
            
            <?php 
                $cf = $budgetCtrl->getCentralFundSummary($fiscal_year_id, null);
            ?>
            <div class="card shadow-sm border-0 mb-4 rounded-4 bg-white">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-wallet2 me-2 text-primary"></i>เงินกองกลางทั้งหมด (รวมทุกแหล่งเงิน)</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div class="text-muted small">เงินกองกลาง (ประมาณการ) คงเหลือ</div>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-outline-info py-0 px-2" style="font-size: 0.75rem;" onclick="openHistoryModal('estimated')" title="ดูประวัติ">
                                            <i class="bi bi-clock-history"></i> <span>ประวัติ</span>
                                        </button>
                                        <?php if (!$current_fy_is_closed): ?>
                                        <button class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="openAddFundModal('estimated')">
                                            <i class="bi bi-plus"></i> <span>เพิ่มเงิน</span>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <h4 class="mb-0 fw-bold <?php echo $cf['estimated']['remaining'] > 0 ? 'text-success' : 'text-secondary'; ?>">
                                    ฿<?php echo number_format($cf['estimated']['remaining'], 0); ?>
                                </h4>
                                <div class="text-muted small mt-2" style="font-size: 0.75rem;">
                                    รวมรับ: ฿<?php echo number_format($cf['estimated']['added'], 0); ?> | จัดสรรแล้ว: ฿<?php echo number_format($cf['estimated']['allocated'], 0); ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div class="text-muted small">เงินกองกลาง (งบจัดสรร) คงเหลือ</div>
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-outline-info py-0 px-2" style="font-size: 0.75rem;" onclick="openHistoryModal('actual')" title="ดูประวัติ">
                                            <i class="bi bi-clock-history"></i> <span>ประวัติ</span>
                                        </button>
                                        <?php if (!$current_fy_is_closed): ?>
                                        <button class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="openAddFundModal('actual')">
                                            <i class="bi bi-plus"></i> <span>เพิ่มเงิน</span>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <h4 class="mb-0 fw-bold <?php echo $cf['actual']['remaining'] > 0 ? 'text-primary' : 'text-secondary'; ?>">
                                    ฿<?php echo number_format($cf['actual']['remaining'], 0); ?>
                                </h4>
                                <div class="text-muted small mt-2" style="font-size: 0.75rem;">
                                    รวมรับ: ฿<?php echo number_format($cf['actual']['added'], 0); ?> | จัดสรรแล้ว: ฿<?php echo number_format($cf['actual']['allocated'], 0); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <hr class="my-4 text-muted">

            <!-- Summary Cards: แผนงบประมาณการ (Requested) -->
            <h6 class="fw-bold mb-3 theme-text"><i class="bi bi-journal-text me-2"></i>แผนขอตั้งงบประมาณ</h6>
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card summary-card bg-primary text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">งบประมาณตั้งไว้รวม</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_estimated, 0); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-wallet2 fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Cards: งบประมาณที่ได้รับจัดสรรจริง (Actual Allocated) -->
            <h6 class="fw-bold mb-3 text-secondary" style="color: #6c757d;"><i class="bi bi-diagram-3 me-2"></i>งบประมาณที่จัดสรรจริง</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card summary-card bg-info text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">จัดสรรเข้าโครงการแล้ว</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_allocated, 0); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-diagram-3 fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card summary-card bg-success text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">เบิกจ่ายจริงสะสม</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_actual, 0); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-check2-circle fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card summary-card bg-secondary bg-gradient text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">งบคงเหลือสุทธิ (จากที่จัดสรร)</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_remaining, 0); ?></h3>
                                </div>
                                <div class="bg-white bg-opacity-25 p-3 rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                                    <i class="bi bi-piggy-bank fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div>

            <div id="projectTableContainer">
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
                                        <th class="ps-4" style="width: 35%">หมวดหมู่ / ชื่อโครงการ</th>
                                        <th class="text-end view-header-amount" style="width: 15%">งบขอตั้ง (฿)</th>
                                        <th class="text-end view-header-allocated" style="width: 15%">งบจัดสรร (฿)</th>
                                        <th class="text-end view-header-actual" style="width: 15%">ใช้จ่ายจริง (฿)</th>
                                        <th class="text-center view-header-action" style="width: 20%">การทำงาน</th>
                                    </tr>
                                </thead>
                                    <?php 
                                    $modals_html = '';
                                    
                                    if (empty($categories)): ?>
                                    <tbody>
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="bi bi-folder-x display-4 mb-3 d-block text-black-50"></i>
                                            ยังไม่มีหมวดหมู่งบประมาณ กรุณาเพิ่มหมวดหมู่ก่อน
                                        </td>
                                    </tr>
                                    </tbody>
                                    <?php endif; ?>
                                    
                                    <?php foreach ($categories as $cat): ?>
                                    <tbody class="category-group" data-category-id="<?php echo $cat['id']; ?>">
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
                                            <div class="d-flex justify-content-center gap-2">
                                                <?php if (!$current_fy_is_closed): ?>
                                                <button onclick="moveCategory(this, <?php echo $cat['id']; ?>, 'up')" class="btn btn-sm btn-outline-secondary" title="เลื่อนขึ้น"><i class="bi bi-arrow-up"></i> <span class="d-none d-md-inline">ขึ้น</span></button>
                                                <button onclick="moveCategory(this, <?php echo $cat['id']; ?>, 'down')" class="btn btn-sm btn-outline-secondary" title="เลื่อนลง"><i class="bi bi-arrow-down"></i> <span class="d-none d-md-inline">ลง</span></button>
                                                <a href="../../actions/plan/delete_category.php?id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-danger text-decoration-none" onclick="return confirm('ยืนยันลบหมวดหมู่? (ลบได้เฉพาะที่ไม่มีโครงการ)');" title="ลบหมวดหมู่">
                                                    <i class="bi bi-trash"></i> <span class="d-none d-md-inline">ลบ</span>
                                                </a>
                                                <?php else: ?>
                                                <span class="text-muted"><i class="bi bi-lock"></i></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    
                                        <?php 
                                        if (isset($cat_projects[$cat['id']]) && count($cat_projects[$cat['id']]) > 0):
                                            $renderProject = function($p, $isSub) use (&$modals_html, $categories, $matrix, $cat, $current_fy_is_closed, $funding_sources) {
                                                $p_rem = $p['allocated_amount'] - $p['actual_amount'];
                                                $pct = $p['allocated_amount'] > 0 ? min(100, ($p['actual_amount'] / $p['allocated_amount']) * 100) : 0;
                                                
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
                                                
                                                $readonly_parent = (!$isSub && !empty($p['sub_projects'])) ? 'readonly title="คำนวณจากโครงการย่อยอัตโนมัติ"' : '';
                                                
                                                // Create Modal HTML
                                                $modals_html .= '
                                                <div class="modal fade" id="editProjectModal'.$p['id'].'" tabindex="-1">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
                                                            <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-primary me-2"></i> แก้ไขโครงการ</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form action="../../actions/plan/edit_project.php" method="POST" enctype="multipart/form-data">
' . CSRF::generateTokenField() . '

                                                                <input type="hidden" name="project_id" value="'.$p['id'].'">
                                                                <input type="hidden" name="parent_id" value="'.($p['parent_id'] ?? '').'">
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
                                                                    
                                                                        <input type="hidden" name="funding_source_id" value="'.$p['funding_source_id'].'">
                                                                        
                                                                    <div class="row mb-3">
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-bold">วันที่เริ่มต้น</label>
                                                                            <input type="date" name="start_date" class="form-control" value="'.($p['start_date'] ?? '').'">
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-bold">วันที่สิ้นสุด</label>
                                                                            <input type="date" name="end_date" class="form-control" value="'.($p['end_date'] ?? '').'">
                                                                        </div>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">แนบใบรายงานโครงการ / เอกสารอ้างอิง</label>
                                                                        <input type="file" name="attachment_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                                                        '.(!empty($p['attachment_file']) ? '<div class="form-text mt-2"><i class="bi bi-paperclip"></i> ไฟล์ปัจจุบัน: <a href="../../public/uploads/projects/'.htmlspecialchars($p['attachment_file']).'" target="_blank">ดูไฟล์ที่แนบไว้</a></div>' : '<div class="form-text text-muted">รองรับไฟล์ PDF, รูปภาพ หรือเอกสาร Word</div>').'
                                                                    </div>
                                                                    
                                                                    <div class="row mb-3">
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-bold">งบตามแผน (งบขอตั้ง)</label>
                                                                            <div class="input-group">
                                                                                <span class="input-group-text">฿</span>
                                                                                <input type="text" inputmode="decimal" name="amount" class="form-control currency-input" value="'.number_format($p['estimated_amount'], 0).'" required '.$readonly_parent.'>
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-bold text-primary">งบจัดสรรจริง (งบที่อนุมัติแล้ว)</label>
                                                                            <div class="input-group">
                                                                                <span class="input-group-text bg-light text-primary border-primary-subtle">฿</span>
                                                                                <input type="text" inputmode="decimal" name="allocated_amount" class="form-control border-primary-subtle currency-input" value="'.number_format($p['allocated_amount'], 0).'" '.$readonly_parent.'>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer border-0 p-4 pt-0">
                                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                                                                    <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                                
                                                <!-- Return Budget Modal -->
                                                <div class="modal fade" id="returnBudgetModal'.$p['id'].'" tabindex="-1">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
                                                            <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-arrow-return-left text-success me-2"></i> คืนงบประมาณ: '.htmlspecialchars($p['name']).'</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form action="../../actions/plan/return_budget.php" method="POST">
' . CSRF::generateTokenField() . '
                                                                <input type="hidden" name="project_id" value="'.$p['id'].'">
                                                                <div class="modal-body p-4">
                                                                    <div class="alert alert-info">
                                                                        <strong>ยอดเงินที่สามารถคืนได้:</strong><br>
                                                                        - เงินประมาณการ: ฿'.number_format($p['estimated_amount'], 0).'<br>
                                                                        - งบจัดสรรคงเหลือ: ฿'.number_format($p['allocated_amount'] - $p['actual_amount'], 0).'
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold text-success">คืนเงินประมาณการ (฿)</label>
                                                                        <input type="text" inputmode="decimal" name="return_estimated" class="form-control currency-input" placeholder="0" value="0">
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold text-primary">คืนงบจัดสรรคงเหลือ (฿)</label>
                                                                        <input type="text" inputmode="decimal" name="return_allocated" class="form-control border-primary-subtle currency-input" placeholder="0" value="0">
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">หมายเหตุ (ที่มา/เหตุผล)</label>
                                                                        <input type="text" name="reason" class="form-control" value="คืนงบประมาณคงเหลือ" required>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer border-0 p-4 pt-0">
                                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                                                                    <button type="submit" class="btn btn-success">ยืนยันการคืนงบ</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>';
                                                
                                                $indent_class = $isSub ? 'ps-5' : 'indent-project';
                                                $icon = $isSub ? '<i class="bi bi-arrow-return-right text-muted me-2"></i> ' : '';
                                                $bg_class = $isSub ? 'bg-light bg-opacity-50' : '';
                                                ?>
                                                
                                                <tr class="project-row <?php echo $bg_class; ?>" data-project-id="<?php echo $p['id']; ?>" data-estimated="<?php echo number_format($p['estimated_amount'], 0); ?>" data-periods='<?php echo json_encode($period_data); ?>'>
                                                    <td class="<?php echo $indent_class; ?> text-dark">
                                                        <?php echo $icon . htmlspecialchars($p['name']); ?>
                                                        <?php if ($p['status'] !== 'active'): ?>
                                                            <span class="badge bg-secondary ms-1">ปิด/ระงับ</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    
                                                    <td class="text-end fw-semibold text-muted cell-amount">
                                                        <?php echo number_format($p['estimated_amount'], 0); ?>
                                                    </td>

                                                    <td class="text-end fw-bold text-primary cell-allocated">
                                                        <?php echo number_format($p['allocated_amount'], 0); ?>
                                                    </td>
                                                    
                                                    <td class="text-end fw-semibold text-danger cell-actual">
                                                        <?php echo number_format($p['actual_amount'], 0); ?>
                                                    </td>

                                                    <td class="text-center cell-action">
                                                        <div class="d-flex justify-content-center gap-1">
                                                            <?php if (!$current_fy_is_closed): ?>
                                                            <?php if (empty($p['funding_source_id'])): ?>
                                                            <button type="button" class="btn btn-sm btn-outline-info" onclick="openAssignFundModal(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['name'], ENT_QUOTES); ?>')" title="ผูกแหล่งเงิน">
                                                                <i class="bi bi-link-45deg"></i> <span class="d-none d-md-inline">ผูกแหล่งเงิน</span>
                                                            </button>
                                                            <?php endif; ?>
                                                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editProjectModal<?php echo $p['id']; ?>" title="แก้ไข">
                                                                <i class="bi bi-pencil"></i> <span class="d-none d-md-inline">แก้ไข</span>
                                                            </button>
                                                            <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#returnBudgetModal<?php echo $p['id']; ?>" title="คืนงบ">
                                                                <i class="bi bi-arrow-return-left"></i> <span class="d-none d-md-inline">คืนงบ</span>
                                                            </button>
                                                            <a href="../../actions/plan/delete_project.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger" title="ลบ">
                                                                <i class="bi bi-trash"></i> <span class="d-none d-md-inline">ลบ</span>
                                                            </a>
                                                            <?php else: ?>
                                                            <span class="text-muted"><i class="bi bi-lock"></i></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php
                                            };
                                            
                                            foreach ($cat_projects[$cat['id']] as $p) {
                                                $renderProject($p, false);
                                                if (!empty($p['sub_projects'])) {
                                                    foreach ($p['sub_projects'] as $sub) {
                                                        $renderProject($sub, true);
                                                    }
                                                }
                                            }
                                        else: ?>
                                        <tr>
                                            <td colspan="6" class="indent-project text-muted fst-italic small py-2">
                                                - ไม่มีโครงการในหมวดหมู่นี้ -
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                    <?php endforeach; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            </div>
            
        </div>
    </div>
    
    <!-- Modals -->
    <div id="modalsContainer">
    <?php echo $modals_html; ?>
    </div>
    
    <!-- Modal: Add Category -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-folder-plus text-primary me-2"></i> เพิ่มหมวดหมู่ใหม่</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_category.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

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

    <!-- Modal: Add Central Fund -->
    <div class="modal fade" id="addCentralFundModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-bank text-success me-2"></i> เพิ่มเงินเข้ากองกลาง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/manage_central_fund.php" method="POST">
                    <?php echo CSRF::generateTokenField(); ?>
                    <div class="modal-body p-4">
                        <input type="hidden" name="amount_type" value="">
                        <div class="mb-3 p-3 bg-white rounded border border-success-subtle text-center" id="addCentralFundSubtitle">
                            <!-- JS will populate this -->
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">แหล่งเงิน</label>
                            <select name="funding_source_id" class="form-select" required>
                                <option value="">-- เลือกแหล่งเงิน --</option>
                                <?php foreach ($funding_sources as $fs): ?>
                                <option value="<?php echo $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">จำนวนเงิน (฿)</label>
                            <input type="text" inputmode="decimal" name="amount" class="form-control currency-input" required placeholder="0">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">ที่มาของเงิน / เหตุผลที่เพิ่ม</label>
                            <input type="text" name="description" class="form-control" required placeholder="เช่น ได้รับจัดสรรเพิ่มเติม, โอนจากส่วนอื่น">
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-success">ยืนยันการเพิ่มเงิน</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Assign Fund -->
    <div class="modal fade" id="assignFundModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-link-45deg text-info me-2"></i> ผูกแหล่งเงินให้โครงการ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="assignFundForm" onsubmit="submitAssignFund(event)">
                    <div class="modal-body p-4">
                        <input type="hidden" name="project_id" id="assign_project_id">
                        <div class="alert alert-info">
                            <strong>โครงการ:</strong> <span id="assign_project_name"></span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-enterprise">เลือกแหล่งเงิน <span class="text-danger">*</span></label>
                            <select name="funding_source_id" class="form-select form-select-enterprise" required>
                                <option value="">-- เลือกแหล่งเงิน --</option>
                                <?php foreach ($funding_sources as $fs): ?>
                                    <option value="<?php echo $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-info text-white">ผูกแหล่งเงิน</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Central Fund History -->
    <div class="modal fade" id="centralFundHistoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-clock-history text-info me-2"></i> ประวัติเงินกองกลาง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3 text-center" id="centralFundHistorySubtitle">
                        <!-- JS will populate this -->
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover border">
                            <thead class="table-light text-nowrap">
                                <tr>
                                    <th>วัน/เวลา</th>
                                    <th>รายการ</th>
                                    <th>รายละเอียด</th>
                                    <th class="text-end">จำนวนเงิน (฿)</th>
                                    <th>ผู้ทำรายการ</th>
                                    <th class="text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="centralFundHistoryTableBody">
                                <tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary"></span> กำลังโหลดข้อมูล...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
                </div>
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
                <form action="../../actions/plan/add_project.php" method="POST" enctype="multipart/form-data">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="source" value="manage_structure">
                    <input type="hidden" name="parent_id" id="addProjectParentId" value="">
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
                        
                        <input type="hidden" name="funding_source_id" value="">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label-enterprise">งบตามแผน (งบขอตั้ง)</label>
                                <input type="text" inputmode="decimal" name="amount" class="form-control form-control-enterprise currency-input" value="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label-enterprise text-primary">งบจัดสรรจริง (ถ้ารู้แล้ว)</label>
                                <input type="text" inputmode="decimal" name="allocated_amount" class="form-control form-control-enterprise border-primary-subtle currency-input" value="0">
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
    

    
    </div>

    <script>
        async function openHistoryModal(amountType) {
            let typeName = amountType === 'estimated' ? 'เงินประมาณการ (ยอดขอตั้ง)' : 'เงินงบจัดสรร (ยอดจัดสรรจริง)';
            document.getElementById('centralFundHistorySubtitle').innerHTML = 'แหล่งเงิน: <span class="fw-bold text-primary">รวมทุกแหล่งเงิน</span><br>ประเภท: <span class="fw-bold text-success">' + typeName + '</span>';
            
            const tbody = document.getElementById('centralFundHistoryTableBody');
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary"></span> กำลังโหลดข้อมูล...</td></tr>';
            
            var modal = new bootstrap.Modal(document.getElementById('centralFundHistoryModal'));
            modal.show();
            
            try {
                const response = await fetch(`../../actions/api/get_central_fund_history.php?amount_type=${amountType}`);
                const result = await response.json();
                
                if (result.status === 'success') {
                    if (result.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-3 text-muted">ไม่พบประวัติรายการ</td></tr>';
                    } else {
                        let html = '';
                        result.data.forEach(item => {
                            let descriptionText = item.description || '-';
                            if (item.project_name) {
                                descriptionText += ` <span class="badge bg-light text-dark border">โครงการ: ${item.project_name}</span>`;
                            }
                            if (item.funding_source_name) {
                                descriptionText += ` <span class="badge bg-info-subtle text-info border border-info-subtle">แหล่งเงิน: ${item.funding_source_name}</span>`;
                            }
                            html += `
                                <tr>
                                    <td class="small text-muted text-nowrap">${item.created_at_formatted}</td>
                                    <td class="text-nowrap">${item.type_label}</td>
                                    <td>${descriptionText}</td>
                                    <td class="text-end fw-bold ${item.color_class} text-nowrap">${item.sign}${item.amount_formatted}</td>
                                    <td class="small text-nowrap">${item.created_by_name || '-'}</td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-danger py-0 px-2" onclick="deleteCentralFundTransaction(${item.id})" title="ลบรายการนี้">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            `;
                        });
                        tbody.innerHTML = html;
                    }
                } else {
                    tbody.innerHTML = `<tr><td colspan="5" class="text-center py-3 text-danger">เกิดข้อผิดพลาด: ${result.message}</td></tr>`;
                }
            } catch (error) {
                console.error("Error fetching history:", error);
                tbody.innerHTML = '<tr><td colspan="5" class="text-center py-3 text-danger">ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้</td></tr>';
            }
        }

        async function deleteCentralFundTransaction(transactionId) {
            if (!confirm('ยืนยันที่จะลบรายการประวัตินี้ทิ้งไปเลยหรือไม่? การกระทำนี้ไม่สามารถยกเลิกได้ และจะทำให้ยอดเงินกองกลางเปลี่ยนไป')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('transaction_id', transactionId);
            
            try {
                const response = await fetch('../../actions/plan/delete_central_fund_txn.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.status === 'success') {
                    alert(result.message);
                    location.reload();
                } else {
                    alert(result.message || 'เกิดข้อผิดพลาด');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
            }
        }

        function openAddFundModal(amountType) {
            document.querySelector('#addCentralFundModal input[name="amount_type"]').value = amountType;
            
            let typeName = amountType === 'estimated' ? 'เงินประมาณการ (ยอดขอตั้ง)' : 'เงินงบจัดสรร (ยอดจัดสรรจริง)';
            document.getElementById('addCentralFundSubtitle').innerHTML = 'ประเภท: <span class="fw-bold text-success">' + typeName + '</span>';
            
            var modal = new bootstrap.Modal(document.getElementById('addCentralFundModal'));
            modal.show();
        }

        function openAssignFundModal(projectId, projectName) {
            document.getElementById('assign_project_id').value = projectId;
            document.getElementById('assign_project_name').textContent = projectName;
            
            const modal = new bootstrap.Modal(document.getElementById('assignFundModal'));
            modal.show();
        }

        async function submitAssignFund(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            
            try {
                const response = await fetch('../../actions/plan/assign_fund.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.status === 'success') {
                    alert(result.message);
                    location.reload();
                } else {
                    alert(result.message || 'เกิดข้อผิดพลาด');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
            }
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
        
        function openAddSubProject(parentId, categoryId) {
            document.getElementById('addProjectParentId').value = parentId;
            var catSelect = document.querySelector('#addProjectModal select[name="category_id"]');
            if (catSelect) {
                catSelect.value = categoryId;
                // Optional: disable category select for sub-projects to keep them in same category
            }
            
            // Change title
            document.querySelector('#addProjectModal .modal-title').innerHTML = '<i class="bi bi-plus-circle text-primary me-2"></i> เพิ่มโครงการย่อย';
            
            var modal = new bootstrap.Modal(document.getElementById('addProjectModal'));
            modal.show();
        }

        // Reset the modal when hidden
        document.getElementById('addProjectModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('addProjectParentId').value = '';
            document.querySelector('#addProjectModal .modal-title').innerHTML = '<i class="bi bi-plus-lg text-primary me-2"></i> สร้างโครงการใหม่';
        });

        function moveCategory(btn, categoryId, action) {
            let currentTbody = btn.closest('.category-group');
            if (!currentTbody) return;

            fetch('../../actions/plan/update_category_order.php?category_id=' + categoryId + '&action=' + action)
                .then(response => {
                    if (action === 'up') {
                        let prevTbody = currentTbody.previousElementSibling;
                        if (prevTbody && prevTbody.classList.contains('category-group')) {
                            prevTbody.parentNode.insertBefore(currentTbody, prevTbody);
                        }
                    } else if (action === 'down') {
                        let nextTbody = currentTbody.nextElementSibling;
                        if (nextTbody && nextTbody.classList.contains('category-group')) {
                            nextTbody.parentNode.insertBefore(nextTbody, currentTbody);
                        }
                    }
                })
                .catch(err => console.error("Error:", err));
        }
    </script>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/currency-formatter.js?v=<?php echo time(); ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        // --- ระบบ AJAX สำหรับจัดการโครงการโดยไม่รีเฟรช ---
        async function handleAjaxFormSubmit(event) {
            event.preventDefault();
            const form = event.target;
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> กำลังบันทึก...';
            submitBtn.disabled = true;

            try {
                const formData = new FormData(form);
                formData.append('ajax', '1'); // บอก Backend ว่านี่คือ AJAX

                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();

                if (data.status === 'success') {
                    // ปิด Modal (ถ้าอยู่ใน Modal)
                    const modalEl = form.closest('.modal');
                    if (modalEl) {
                        const modalInstance = bootstrap.Modal.getInstance(modalEl);
                        if (modalInstance) {
                            modalInstance.hide();
                        }
                    }
                    
                    // ล้างข้อมูลฟอร์ม
                    form.reset();

                    // แจ้งเตือนสำเร็จ
                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    });

                    // อัปเดตข้อมูลบนหน้าจอ
                    refreshPageData();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'เกิดข้อผิดพลาด',
                        text: data.message || 'ไม่สามารถดำเนินการได้'
                    });
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'ข้อผิดพลาดระบบ',
                    text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้'
                });
            } finally {
                submitBtn.innerHTML = originalBtnText;
                submitBtn.disabled = false;
            }
        }

        async function handleAjaxDelete(event) {
            event.preventDefault();
            const url = event.currentTarget.href;
            
            const result = await Swal.fire({
                title: 'ยืนยันการลบ?',
                text: "คุณแน่ใจหรือไม่ที่จะลบรายการนี้?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก'
            });

            if (result.isConfirmed) {
                try {
                    // แนบ ?ajax=1 ไปกับ URL
                    const ajaxUrl = url + (url.includes('?') ? '&' : '?') + 'ajax=1';
                    const response = await fetch(ajaxUrl, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    
                    const data = await response.json();
                    
                    if (data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'ลบสำเร็จ',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });
                        refreshPageData();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'ลบไม่สำเร็จ',
                            text: data.message || 'ไม่สามารถลบรายการนี้ได้'
                        });
                    }
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'ข้อผิดพลาดระบบ',
                        text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้'
                    });
                }
            }
        }

        async function refreshPageData() {
            try {
                // ดึงหน้าเดิมมาเพื่อสกัดเอา HTML ใหม่
                const response = await fetch(window.location.href);
                const htmlText = await response.text();
                
                // สร้าง DOM เสมือนเพื่อดึง element
                const parser = new DOMParser();
                const doc = parser.parseFromString(htmlText, 'text/html');
                
                // อัปเดต Summary Cards
                const newSummary = doc.getElementById('summaryCardsContainer');
                if (newSummary) {
                    document.getElementById('summaryCardsContainer').innerHTML = newSummary.innerHTML;
                }
                
                // อัปเดตตารางโครงการ
                const newTable = doc.getElementById('projectTableContainer');
                if (newTable) {
                    document.getElementById('projectTableContainer').innerHTML = newTable.innerHTML;
                    
                    // อัปเดต Modals ด้วย (เพราะปุ่มแก้ไขอยู่ในตาราง แต่ modal อยู่ข้างนอก)
                    const newModals = doc.getElementById('modalsContainer');
                    if (newModals) {
                        document.getElementById('modalsContainer').innerHTML = newModals.innerHTML;
                    }
                    
                    // อัปเดต Modal สร้างโครงการ เพื่อให้ dropdown อัปเดตตามหมวดหมู่ใหม่
                    const newAddProjectModal = doc.getElementById('addProjectModal');
                    if (newAddProjectModal) {
                        document.getElementById('addProjectModal').innerHTML = newAddProjectModal.innerHTML;
                    }

                    // เนื่องจากตารางใหม่ถูกเพิ่มเข้ามา ต้อง bind event ใหม่ให้ฟอร์มใน modals และปุ่มลบ
                    bindAjaxEvents();
                    
                    // อัปเดตสคริปต์ลูกน้ำสำหรับช่องกรอกตัวเลข
                    if (typeof window.initCurrencyFormatters === 'function') {
                        window.initCurrencyFormatters(document.getElementById('modalsContainer'));
                        window.initCurrencyFormatters(document.getElementById('projectTableContainer'));
                    }
                }
            } catch (error) {
                console.error("Error refreshing data:", error);
            }
        }

        function bindAjaxEvents() {
            // ดักจับการส่งฟอร์มทั้งหมดในหน้านี้ (ที่มี action)
            const forms = document.querySelectorAll('form[action]');
            forms.forEach(form => {
                // ยกเลิก event เดิมก่อนกันซ้ำ
                form.removeEventListener('submit', handleAjaxFormSubmit);
                form.addEventListener('submit', handleAjaxFormSubmit);
            });

            // ดักจับปุ่มลบ (ลบหมวดหมู่ และลบโครงการ)
            const deleteLinks = document.querySelectorAll('a.btn-outline-danger[href*="delete_"]');
            deleteLinks.forEach(link => {
                // เอา onclick="return confirm(...)" ออกเพื่อใช้ Swal แทน
                link.removeAttribute('onclick');
                link.removeEventListener('click', handleAjaxDelete);
                link.addEventListener('click', handleAjaxDelete);
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            bindAjaxEvents();
        });
    </script>
</body>
</html>
