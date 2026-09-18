<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

// Check login and role
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}


$project_id = $_GET['id'] ?? null;
if (!$project_id) {
    header("Location: ../../views/shared/projects.php");
    exit();
}

$budgetCtrl = new BudgetController($conn);
$transCtrl = new TransactionController($conn);

$project = $budgetCtrl->getProjectDetail($project_id);
if (!$project) {
    $_SESSION['error'] = 'ไม่พบข้อมูลโครงการ';
    header("Location: ../../views/shared/projects.php");
    exit();
}

$transactions = $transCtrl->getTransactionsByProject($project_id);

$p_rem = $project['allocated_amount'] - $project['actual_amount'];
$pct = $project['allocated_amount'] > 0 ? min(100, ($project['actual_amount'] / $project['allocated_amount']) * 100) : 0;
$pb_color = $pct > 90 ? 'bg-danger' : ($pct > 75 ? 'bg-warning' : 'bg-success');

$system_name = 'MVC BUDGET PRO';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดประวัติการใช้เงินโครงการ | <?php echo $system_name; ?></title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        @media (min-width: 768px) {
            .custom-border-md-start {
                border-left: 1px solid #dee2e6 !important;
            }
        }
        @media (max-width: 767px) {
            .custom-border-md-start {
                border-top: 1px dashed #dee2e6 !important;
            }
        }
    </style>
</head>
<body class="d-flex bg-light">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        
        <div class="content-wrapper p-4">
            
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold theme-text">
                        <i class="bi bi-file-earmark-bar-graph icon-gradient-primary me-2"></i> ความเคลื่อนไหวและสถานะการดำเนินงาน
                    </h4>
                    <p class="text-muted mb-0">ติดตามเอกสารและเบิกจ่ายของโครงการ: <span class="fw-bold text-dark"><?php echo htmlspecialchars($project['name']); ?></span></p>
                </div>
                <div>
                    <a href="../../views/shared/projects.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับไปหน้าภาพรวม</a>
                </div>
            </div>

            <!-- Project Summary -->
            <div class="card shadow-sm border-0 mb-4 rounded-4">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-md-5">
                            <h5 class="fw-bold mb-3"><?php echo htmlspecialchars($project['name']); ?></h5>
                            <div class="mb-2"><span class="text-muted">หมวดหมู่:</span> <?php echo htmlspecialchars($project['category_name'] ?? '-'); ?></div>
                            <div class="mb-2"><span class="text-muted">แหล่งเงิน:</span> <?php echo htmlspecialchars($project['funding_source_name'] ?? '-'); ?></div>
                            <div><span class="text-muted">สถานะ:</span> 
                                <?php if ($project['status'] === 'active'): ?>
                                    <span class="badge bg-success">ดำเนินการ</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">ปิด/ระงับ</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($project['start_date']) || !empty($project['end_date'])): ?>
                            <div class="mt-2"><span class="text-muted"><i class="bi bi-calendar3"></i> ระยะเวลา:</span> 
                                <?php 
                                    $start = !empty($project['start_date']) ? date('d/m/Y', strtotime($project['start_date'])) : 'ไม่ได้ระบุ';
                                    $end = !empty($project['end_date']) ? date('d/m/Y', strtotime($project['end_date'])) : 'ไม่ได้ระบุ';
                                    echo "$start - $end";
                                ?>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($project['attachment_file'])): ?>
                            <div class="mt-2">
                                <span class="text-muted"><i class="bi bi-paperclip"></i> เอกสารแนบ:</span> 
                                <a href="../../public/uploads/projects/<?php echo htmlspecialchars($project['attachment_file']); ?>" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-pill">
                                    <i class="bi bi-download"></i> ดาวน์โหลด
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                          <div class="col-md-7 mt-4 mt-md-0 pt-4 pt-md-0 custom-border-md-start ps-md-4">
                            <div class="row text-center mb-3">
                                <div class="col">
                                    <div class="text-muted small mb-1">งบประมาณที่จัดสรร (฿)</div>
                                    <h4 class="fw-bold text-primary"><?php echo number_format($project['allocated_amount'], 0); ?></h4>
                                </div>
                                <div class="col">
                                    <div class="text-muted small mb-1">ใช้จ่ายจริงแล้ว (฿)</div>
                                    <h4 class="fw-bold text-danger"><?php echo number_format($project['actual_amount'], 0); ?></h4>
                                </div>
                                <div class="col">
                                    <div class="text-muted small mb-1">งบประมาณคงเหลือ (฿)</div>
                                    <h4 class="fw-bold text-success"><?php echo number_format($p_rem, 0); ?></h4>
                                </div>
                            </div>
                            <div class="progress" style="height: 10px; border-radius: 5px;">
                                <div class="progress-bar <?php echo $pb_color; ?> progress-bar-striped progress-bar-animated" style="width: <?php echo $pct; ?>%"></div>
                            </div>
                            <div class="text-end text-muted small mt-1">อัตราการเบิกจ่าย <?php echo number_format($pct, 0); ?>%</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transactions Tracking Table -->
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-header bg-white border-bottom p-3">
                    <h5 class="mb-0 fw-bold theme-text"><i class="bi bi-list-task me-2"></i>รายการและสถานะปัจจุบัน</h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">ID</th>
                                    <th>ประเภท</th>
                                    <th>รายละเอียด/รายการ</th>
                                    <th>ยอดเงิน (฿)</th>
                                    <th>สร้างโดย</th>
                                    <th>วันที่อัปเดตล่าสุด</th>
                                    <th>สถานะล่าสุด (ค้างอยู่ที่ใคร)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox display-4 mb-3 d-block text-black-50"></i>
                                        ยังไม่มีรายการเบิกจ่ายหรือยืมเงินในโครงการนี้
                                    </td>
                                </tr>
                                <?php endif; ?>
                                
                                <?php foreach ($transactions as $t): 
                                    // แปลงประเภท
                                    $type_str = $t['transaction_type'];
                                    $type_color = 'bg-secondary';
                                    if ($t['transaction_type'] === 'purchase') { $type_str = 'ขอจัดซื้อ'; $type_color = 'bg-primary'; }
                                    if ($t['transaction_type'] === 'borrow') { $type_str = 'ยืมเงิน'; $type_color = 'bg-warning text-dark'; }
                                    if ($t['transaction_type'] === 'borrow_trip') { $type_str = 'ยืมไปราชการ'; $type_color = 'bg-warning text-dark'; }
                                    if ($t['transaction_type'] === 'borrow_project') { $type_str = 'ยืมเงินโครงการ'; $type_color = 'bg-warning text-dark'; }

                                    // สถานะและแผนก
                                    $status_badge = 'bg-secondary';
                                    $status_text = 'ไม่ทราบสถานะ';
                                    
                                    if ($t['status'] === 'pending_plan') { $status_text = 'รอแผน (ตัดงบ/อนุมัติ)'; $status_badge = 'bg-warning text-dark'; }
                                    if ($t['status'] === 'pending_supply') { $status_text = 'รอพัสดุ (ดำเนินการ)'; $status_badge = 'bg-info text-dark'; }
                                    if ($t['status'] === 'pending_plan_clear') { $status_text = 'รอแผนเคลียร์เงินยืม'; $status_badge = 'bg-warning text-dark'; }
                                    if ($t['status'] === 'pending_finance') { $status_text = 'รอการเงิน (โอนเบิกจ่าย)'; $status_badge = 'bg-primary'; }
                                    if ($t['status'] === 'completed') { $status_text = 'เสร็จสิ้น (จ่ายแล้ว)'; $status_badge = 'bg-success'; }
                                ?>
                                <tr>
                                    <td class="ps-4 text-muted fw-bold">#<?php echo $t['id']; ?></td>
                                    <td><span class="badge <?php echo $type_color; ?>"><?php echo $type_str; ?></span></td>
                                    <td>
                                        <?php echo htmlspecialchars($t['remark'] ?: 'รายการทั่วไป'); ?>
                                        <?php if($t['is_finance_paid']): ?>
                                            <span class="badge bg-success ms-1" style="font-size:0.6rem;">โอนแล้ว</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold text-dark">
                                        <?php 
                                        $display_amt = $t['actual_amount'] > 0 ? $t['actual_amount'] : $t['amount'];
                                        echo number_format($display_amt, 0); 
                                        ?>
                                    </td>
                                    <td><i class="bi bi-person me-1"></i><?php echo htmlspecialchars($t['creator_name']); ?></td>
                                    <td class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($t['updated_at'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo $status_badge; ?> px-3 py-2 rounded-pill">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
