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

// ดึงข้อมูลแหล่งเงินรายได้ที่มีการรับเข้า
$sql_incomes_sources = "SELECT i.funding_source_id, fs.name as source_name, SUM(i.amount) as total_received 
                        FROM incomes i 
                        LEFT JOIN funding_sources fs ON i.funding_source_id = fs.id 
                        GROUP BY i.funding_source_id, fs.name";
$res_inc_src = $conn->query($sql_incomes_sources);
$income_sources = [];
$total_income_received = 0;

if ($res_inc_src) {
    while ($row = $res_inc_src->fetch_assoc()) {
        $income_sources[$row['funding_source_id']] = [
            'name' => $row['source_name'],
            'received' => $row['total_received'],
            'used' => 0
        ];
        $total_income_received += $row['total_received'];
    }
}

// จัดกลุ่มโครงการตามหมวดหมู่และแยกคำนวณงบประมาณ vs เงินรายได้
$cat_projects = [];
$total_budget_estimated = 0;
$total_budget_actual = 0;
$total_income_actual = 0;

foreach ($projects as $p) {
    $cat_projects[$p['category_id']][] = $p;
    
    // ตรวจสอบว่าโครงการนี้ใช้แหล่งเงินที่เป็นรายได้หรือไม่
    if (isset($income_sources[$p['funding_source_id']])) {
        $income_sources[$p['funding_source_id']]['used'] += $p['actual_amount'];
        $total_income_actual += $p['actual_amount'];
    } else {
        // ถือเป็นงบประมาณปกติ
        $total_budget_estimated += $p['estimated_amount'];
        $total_budget_actual += $p['actual_amount'];
    }
}

$total_budget_remaining = $total_budget_estimated - $total_budget_actual;
$budget_percent = $total_budget_estimated > 0 ? min(100, ($total_budget_actual / $total_budget_estimated) * 100) : 0;

$total_income_remaining = $total_income_received - $total_income_actual;
$income_percent = $total_income_received > 0 ? min(100, ($total_income_actual / $total_income_received) * 100) : 0;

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

            <!-- Budget Summary Cards -->
            <div class="d-flex align-items-center mb-3">
                <div class="bg-primary bg-opacity-10 p-2 rounded me-2"><i class="bi bi-cash-stack text-primary"></i></div>
                <h5 class="mb-0 fw-bold text-dark">ภาพรวมเงินงบประมาณ <span class="badge bg-light text-secondary border fw-normal ms-2" style="font-size: 0.8rem;">(ไม่รวมรายได้สถานศึกษา)</span></h5>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card summary-card bg-primary text-white shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 opacity-75">งบประมาณตั้งไว้ทั้งหมด</p>
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_budget_estimated, 2); ?></h3>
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
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_budget_actual, 2); ?></h3>
                                </div>
                                <div class="fs-1 opacity-50"><i class="bi bi-cart-check"></i></div>
                            </div>
                            <div class="progress mt-3 bg-white bg-opacity-25" style="height: 5px;">
                                <div class="progress-bar bg-white" style="width: <?php echo $budget_percent; ?>%"></div>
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
                                    <h3 class="mb-0 fw-bold">฿<?php echo number_format($total_budget_remaining, 2); ?></h3>
                                </div>
                                <div class="fs-1 opacity-50"><i class="bi bi-piggy-bank"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Income Summary Cards -->
            <div class="d-flex align-items-center mb-3">
                <div class="bg-warning bg-opacity-10 p-2 rounded me-2"><i class="bi bi-wallet2 text-warning" style="color: #d39e00 !important;"></i></div>
                <h5 class="mb-0 fw-bold text-dark">ภาพรวมเงินรายได้สถานศึกษา</h5>
            </div>
            
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card summary-card border shadow-sm h-100" style="background: linear-gradient(135deg, #fff8e1 0%, #ffecb3 100%); border-color: #ffe082 !important;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 fw-bold text-dark opacity-75">รายได้รับจริงทั้งหมด</p>
                                    <h3 class="mb-0 fw-bold text-dark" style="color: #f57f17 !important;">฿<?php echo number_format($total_income_received, 2); ?></h3>
                                </div>
                                <div class="fs-1" style="color: rgba(245, 127, 23, 0.2);"><i class="bi bi-wallet2"></i></div>
                            </div>
                            <?php if (!empty($income_sources)): ?>
                                <div class="mt-3">
                                    <?php foreach($income_sources as $src): ?>
                                        <div class="income-source-badge d-block text-start mb-1">
                                            <i class="bi bi-box-arrow-in-right me-1"></i> <?php echo htmlspecialchars($src['name']); ?>: ฿<?php echo number_format($src['received'], 2); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card summary-card bg-white border shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 text-muted">ใช้จ่ายจากเงินรายได้</p>
                                    <h3 class="mb-0 fw-bold text-success">฿<?php echo number_format($total_income_actual, 2); ?></h3>
                                </div>
                                <div class="fs-1 text-success opacity-25"><i class="bi bi-cart-check"></i></div>
                            </div>
                            <div class="progress mt-3 bg-light" style="height: 5px;">
                                <div class="progress-bar bg-warning" style="width: <?php echo $income_percent; ?>%"></div>
                            </div>
                            <p class="text-muted small mt-2 mb-0">ใช้ไปแล้ว <?php echo number_format($income_percent, 1); ?>%</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card summary-card bg-white border shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p class="mb-1 text-muted">คงเหลือเงินรายได้</p>
                                    <h3 class="mb-0 fw-bold text-info">฿<?php echo number_format($total_income_remaining, 2); ?></h3>
                                </div>
                                <div class="fs-1 text-info opacity-25"><i class="bi bi-piggy-bank"></i></div>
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
                                    <th class="text-end view-header-amount" style="width: 150px;">งบตามแผน (฿)</th>
                                    <th class="text-end view-header-allocated" style="width: 150px;">งบจัดสรร (฿)</th>
                                    <th class="text-end view-header-actual" style="width: 150px;">ใช้จ่ายจริง (฿)</th>
                                    <th class="text-end view-header-remain" style="width: 150px;">คงเหลือ (฿)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">
                                        <i class="bi bi-folder-x display-4 mb-3 d-block text-black-50"></i>
                                        ยังไม่มีข้อมูลหมวดหมู่และโครงการ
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
                                        
                                        <td class="text-end fw-semibold cell-amount">
                                            <div class="view-all-content text-muted">
                                                <?php echo number_format($p['estimated_amount'], 2); ?>
                                            </div>
                                            <div class="view-period-content d-none period-amount-display">
                                                0.00
                                            </div>
                                        </td>
                                        
                                        <td class="text-end fw-bold text-primary cell-allocated">
                                            <div class="view-all-content">
                                                <?php echo number_format($p['allocated_amount'], 2); ?>
                                            </div>
                                            <div class="view-period-content d-none">
                                                -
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
                                    </tr>
                                    <?php endforeach; 
                                    else: ?>
                                    <tr>
                                        <td colspan="4" class="indent-project text-muted fst-italic small py-2">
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
                        amtDisplay.innerText = amt.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                        if (amt > 0) {
                            amtDisplay.classList.add('text-primary', 'fw-bold');
                            amtDisplay.classList.remove('text-muted');
                        } else {
                            amtDisplay.classList.remove('text-primary', 'fw-bold');
                            amtDisplay.classList.add('text-muted');
                        }
                    } else {
                        amtDisplay.innerText = '0.00';
                        amtDisplay.classList.remove('text-primary', 'fw-bold');
                        amtDisplay.classList.add('text-muted');
                    }
                });
            }
        }
    </script>
</body>
</html>
