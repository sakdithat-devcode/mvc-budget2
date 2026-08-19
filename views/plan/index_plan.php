<?php
// ไฟล์: views/plan/index_plan.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

$budgetCtrl = new BudgetController($conn);
$projects = [];
$message = '';
$messageType = 'info';
$total_estimated = 0;
$total_actual = 0;
$total_projects = 0;

try {
    $projects = $budgetCtrl->getAllProjects();
    foreach ($projects as $p) {
        if ($p['status'] === 'active') {
            $total_estimated += $p['estimated_amount'];
            $total_actual += $p['actual_amount'];
            $total_projects++;
        }
    }
} catch (Exception $e) {
    $message = 'เกิดข้อผิดพลาด: ' . htmlspecialchars($e->getMessage());
    $messageType = 'error';
}

if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    $messageType = 'success';
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    $messageType = 'error';
    unset($_SESSION['error']);
}

$total_remaining = $total_estimated - $total_actual;
$percent_used = $total_estimated > 0 ? ($total_actual / $total_estimated) * 100 : 0;

// Set page title for navbar breadcrumbs
$page_title = 'แดชบอร์ดภาพรวม';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
</head>
<body class="d-flex bg-light">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-grid-1x2-fill icon-gradient-primary me-2"></i> แดชบอร์ดภาพรวม
                    </h4>
                    <p class="text-muted mb-0">ภาพรวมการจัดสรรและเบิกจ่ายงบประมาณ</p>
                </div>
                <div class="text-end">
                    <span class="badge badge-finance info px-3 py-2 fs-6">
                        <i class="bi bi-calendar3 me-1"></i> ปีการศึกษา 2569
                    </span>
                </div>
            </div>
            
            <!-- KPI Cards -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="card card-enterprise p-4 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <span class="text-muted fw-semibold" style="font-size: 0.85rem; letter-spacing: 0.5px;">งบประมาณตั้งไว้</span>
                                <h3 class="fw-bold mb-0 mt-1 text-dark">฿<?php echo number_format($total_estimated, 2); ?></h3>
                            </div>
                            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="bi bi-wallet2 fs-4"></i>
                            </div>
                        </div>
                        <div class="mt-auto">
                            <span class="badge badge-finance info"><i class="bi bi-stack me-1"></i> <?php echo $total_projects; ?> โครงการที่กำลังดำเนินการ</span>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card card-enterprise p-4 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <span class="text-muted fw-semibold" style="font-size: 0.85rem; letter-spacing: 0.5px;">เบิกจ่ายจริง</span>
                                <h3 class="fw-bold mb-0 mt-1 text-danger">฿<?php echo number_format($total_actual, 2); ?></h3>
                            </div>
                            <div class="bg-danger bg-opacity-10 text-danger rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="bi bi-graph-down-arrow fs-4"></i>
                            </div>
                        </div>
                        <div class="mt-auto">
                            <div class="d-flex justify-content-between text-muted small mb-1">
                                <span>อัตราการเบิกจ่าย</span>
                                <span class="fw-bold text-dark"><?php echo number_format($percent_used, 1); ?>%</span>
                            </div>
                            <div class="progress-finance">
                                <div class="progress-bar bg-danger" style="width: <?php echo min(100, $percent_used); ?>%;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card card-enterprise p-4 h-100">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <span class="text-muted fw-semibold" style="font-size: 0.85rem; letter-spacing: 0.5px;">งบคงเหลือ</span>
                                <h3 class="fw-bold mb-0 mt-1 text-success">฿<?php echo number_format($total_remaining, 2); ?></h3>
                            </div>
                            <div class="bg-success bg-opacity-10 text-success rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                                <i class="bi bi-cash-stack fs-4"></i>
                            </div>
                        </div>
                        <div class="mt-auto">
                            <span class="text-muted small"><i class="bi bi-check-circle-fill text-success me-1"></i> งบประมาณพร้อมใช้งาน</span>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card card-enterprise p-4 h-100 d-flex flex-column justify-content-center align-items-center text-center">
                        <h6 class="text-muted fw-semibold mb-3">เมนูด่วน (QUICK ACTIONS)</h6>
                        <div class="d-grid gap-2 w-100">
                            <a href="categories.php" class="btn btn-light border text-start">
                                <i class="bi bi-folder2-open text-primary me-2"></i> จัดการหมวดหมู่
                            </a>
                            <a href="installments.php" class="btn btn-light border text-start">
                                <i class="bi bi-calendar3-range text-info me-2"></i> แผนงบรายงวด
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detailed Project Grid -->
            <div class="card card-enterprise border-0 overflow-hidden">
                <div class="card-header bg-white border-0 p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">แฟ้มโครงการ (Project Portfolio)</h5>
                        <p class="text-muted small mb-0">รายละเอียดงบประมาณรายโครงการ เปรียบเทียบแผนและการเบิกจ่ายจริง</p>
                    </div>
                    <div>
                        <a href="add_project.php" class="btn btn-primary px-4" style="border-radius: 8px;">
                            <i class="bi bi-plus-lg me-2"></i> สร้างโครงการ
                        </a>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-enterprise mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">รายละเอียดโครงการ</th>
                                <th>หมวดหมู่</th>
                                <th class="text-end">งบประมาณที่ตั้งไว้ (แผน)</th>
                                <th class="text-end">ใช้ไป (จริง)</th>
                                <th class="text-end">คงเหลือ</th>
                                <th>การใช้จ่าย</th>
                                <th class="text-center pe-4">สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $modals_html = ''; // เก็บ modal HTML ไว้ render นอกตาราง
                            foreach ($projects as $p): 
                                $p_estimated = $p['estimated_amount'];
                                $p_actual = $p['actual_amount'];
                                $p_rem = $p_estimated - $p_actual;
                                $p_pct = $p_estimated > 0 ? ($p_actual / $p_estimated) * 100 : 0;
                                
                                $status_badge = $p['status'] === 'active' ? 
                                    '<span class="badge-finance success"><i class="bi bi-record-circle-fill me-1"></i> กำลังดำเนินการ</span>' : 
                                    '<span class="badge-finance danger"><i class="bi bi-x-circle-fill me-1"></i> ระงับ/เสร็จสิ้น</span>';
                                    
                                $p_color = 'bg-success';
                                if ($p_pct > 80) $p_color = 'bg-danger';
                                elseif ($p_pct > 50) $p_color = 'bg-warning';
                                
                                // สร้าง modal HTML เก็บไว้ (จะ render นอกตาราง)
                                if ($p['status'] === 'active' && $p_rem > 0) {
                                    $p_name_safe = htmlspecialchars($p['name']);
                                    $p_rem_fmt = number_format($p_rem, 2);
                                    $modals_html .= '
                                    <div class="modal fade" id="requestPurchaseModal'.$p['id'].'" tabindex="-1">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                    <h5 class="modal-title fw-bold text-dark">
                                                        <i class="bi bi-cart-plus text-primary me-2"></i> ขอจัดซื้อ/จองงบ
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="../../actions/plan/create_transaction.php" method="POST">
                                                    <input type="hidden" name="project_id" value="'.$p['id'].'">
                                                    <div class="modal-body p-4">
                                                        <p class="text-muted mb-3">โครงการ: <strong class="text-dark">'.$p_name_safe.'</strong><br>
                                                        คงเหลือ: <strong class="text-success">'.$p_rem_fmt.' บาท</strong></p>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">ยอดเงินที่ขออนุมัติ (บาท)</label>
                                                            <input type="number" name="amount" class="form-control" max="'.$p_rem.'" step="0.01" min="0.01" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-semibold">รายการ/หมายเหตุ</label>
                                                            <input type="text" name="remark" class="form-control" placeholder="เช่น ค่าวัสดุสำนักงาน" required>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                                                        <button type="button" class="btn btn-light px-4" style="border-radius: 8px;" data-bs-dismiss="modal">ยกเลิก</button>
                                                        <button type="submit" class="btn btn-primary px-4" style="border-radius: 8px;">ส่งเรื่องให้พัสดุ</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>';
                                }
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($p['name']); ?></div>
                                    <div class="text-muted small mt-1">ID: #<?php echo str_pad($p['id'], 4, '0', STR_PAD_LEFT); ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1"><i class="bi bi-folder2 me-1"></i> <?php echo htmlspecialchars($p['category_name'] ?? '-'); ?></span>
                                </td>
                                <td class="text-end fw-semibold">฿<?php echo number_format($p_estimated, 2); ?></td>
                                <td class="text-end fw-semibold text-danger">฿<?php echo number_format($p_actual, 2); ?></td>
                                <td class="text-end fw-bold text-success">฿<?php echo number_format($p_rem, 2); ?></td>
                                <td style="width: 150px;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="small fw-bold text-muted"><?php echo number_format($p_pct, 1); ?>%</span>
                                    </div>
                                    <div class="progress-finance">
                                        <div class="progress-bar <?php echo $p_color; ?>" style="width: <?php echo min(100, $p_pct); ?>%;"></div>
                                    </div>
                                </td>
                                <td class="text-center pe-4">
                                    <?php echo $status_badge; ?>
                                    <?php if ($p['status'] === 'active' && $p_rem > 0): ?>
                                    <button class="btn btn-sm btn-outline-primary mt-2" data-bs-toggle="modal" data-bs-target="#requestPurchaseModal<?php echo $p['id']; ?>">
                                        <i class="bi bi-cart-plus"></i> ขอจัดซื้อ
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
    
    <!-- Modal ทั้งหมด (render นอกตารางเพื่อป้องกัน z-index bug) -->
    <?php echo $modals_html; ?>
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
