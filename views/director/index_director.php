<?php
// ไฟล์: views/director/index_director.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('director');
$page_title = 'ภาพรวมผู้บริหาร';

$budgetCtrl = new BudgetController($conn);
$transactionCtrl = new TransactionController($conn);

$dashboardData = [];
$detail = null;
$message = '';
$selectedCategoryId = $_GET['category_id'] ?? null;
$pendingTransactions = [];

try {
    $dashboardData = $budgetCtrl->getDashboardSummary() ?? ['categories' => [], 'funding_sources' => [], 'top_projects' => []];
    $pendingFunds = $budgetCtrl->getPendingFundsSummary();
    
    // ดึงรายการเดินเรื่องทั้งหมดแล้วกรองเฉพาะที่ค้างอยู่
    $allTransactions = $transactionCtrl->getAllTransactionsForTracking();
    $pendingTransactions = array_filter($allTransactions, function($t) {
        return in_array($t['status'], ['pending_supply', 'pending_plan', 'pending_plan_clear', 'pending_finance']);
    });
    
    if ($selectedCategoryId) {
        $detail = $budgetCtrl->getProjectsByCategory((int)$selectedCategoryId);
    }
} catch (Exception $e) {
    $message = 'เกิดข้อผิดพลาด: ' . htmlspecialchars($e->getMessage());
}

$categories = $dashboardData['categories'] ?? [];
$funding_sources = $dashboardData['funding_sources'] ?? [];
$top_projects = $dashboardData['top_projects'] ?? [];

$totalEstimated = 0;
$totalActual = 0;
$catNames = [];
$catEstimated = [];
$catActual = [];

foreach ($categories as $cat) {
    $totalEstimated += $cat['total_estimated'] ?? 0;
    $totalActual += $cat['total_actual'] ?? 0;
    
    $catNames[] = $cat['name'];
    $catEstimated[] = $cat['total_estimated'];
    $catActual[] = $cat['total_actual'];
}

$totalRemaining = $totalEstimated - $totalActual;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผู้บริหาร | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex bg-light" data-page="director_dashboard">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1 d-flex flex-column" style="min-width: 0;">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4 flex-grow-1 overflow-auto">
            <div id="workflowTableContainer">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);">Dashboard ผู้บริหาร - ภาพรวมงบประมาณ</h4>
            </div>
            
            <!-- Pending Funds Breakdown -->
            <div class="card card-modern shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-semibold text-dark mb-0"><i class="bi bi-hourglass-split text-warning me-2"></i> สถานะเงินค้าง / รอดำเนินการ (Pending)</h5>
                        <h4 class="fw-bold text-warning mb-0">รวม ฿<?php echo number_format($pendingFunds['total_pending'], 2); ?></h4>
                    </div>
                    
                    <?php 
                        $total_p = $pendingFunds['total_pending'] > 0 ? $pendingFunds['total_pending'] : 1; // กันหาร 0
                        $pct_supply = ($pendingFunds['pending_supply'] / $total_p) * 100;
                        $pct_plan = ($pendingFunds['pending_plan'] / $total_p) * 100;
                        $pct_clear = ($pendingFunds['pending_plan_clear'] / $total_p) * 100;
                        $pct_finance = ($pendingFunds['pending_finance'] / $total_p) * 100;
                    ?>
                    
                    <div class="progress mb-3" style="height: 25px; border-radius: 10px;">
                        <?php if($pendingFunds['pending_supply'] > 0): ?>
                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?php echo $pct_supply; ?>%" title="รอพัสดุ: ฿<?php echo number_format($pendingFunds['pending_supply'], 2); ?>">รอพัสดุ</div>
                        <?php endif; ?>
                        
                        <?php if($pendingFunds['pending_plan'] > 0): ?>
                        <div class="progress-bar bg-warning text-dark" role="progressbar" style="width: <?php echo $pct_plan; ?>%" title="รองานแผนตัดงบ: ฿<?php echo number_format($pendingFunds['pending_plan'], 2); ?>">รอตัดงบ</div>
                        <?php endif; ?>
                        
                        <?php if($pendingFunds['pending_plan_clear'] > 0): ?>
                        <div class="progress-bar bg-info text-dark" role="progressbar" style="width: <?php echo $pct_clear; ?>%" title="รองานแผนเคลียร์เงินยืม: ฿<?php echo number_format($pendingFunds['pending_plan_clear'], 2); ?>">รอเคลียร์เงินยืม</div>
                        <?php endif; ?>
                        
                        <?php if($pendingFunds['pending_finance'] > 0): ?>
                        <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $pct_finance; ?>%" title="รอการเงินโอน: ฿<?php echo number_format($pendingFunds['pending_finance'], 2); ?>">รอการเงินโอน</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="row g-3 mt-2 text-center">
                        <div class="col-md-3">
                            <a href="../shared/tracking.php?status=pending_supply" class="text-decoration-none">
                                <div class="p-3 bg-light rounded border border-primary-subtle h-100 card-hover">
                                    <div class="text-muted small fw-bold mb-1">📦 รอพัสดุ (รอเสนอซื้อ/เคลียร์บิล)</div>
                                    <h5 class="fw-bold text-primary mb-0">฿<?php echo number_format($pendingFunds['pending_supply'], 2); ?></h5>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="../shared/tracking.php?status=pending_plan" class="text-decoration-none">
                                <div class="p-3 bg-light rounded border border-warning-subtle h-100 card-hover">
                                    <div class="text-muted small fw-bold mb-1">📋 รองานแผน (รอตัดงบ)</div>
                                    <h5 class="fw-bold text-warning mb-0">฿<?php echo number_format($pendingFunds['pending_plan'], 2); ?></h5>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="../shared/tracking.php?status=pending_plan_clear" class="text-decoration-none">
                                <div class="p-3 bg-light rounded border border-info-subtle h-100 card-hover">
                                    <div class="text-muted small fw-bold mb-1">🔄 รองานแผน (รออนุมัติเคลียร์)</div>
                                    <h5 class="fw-bold text-info mb-0">฿<?php echo number_format($pendingFunds['pending_plan_clear'], 2); ?></h5>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="../shared/tracking.php?status=pending_finance" class="text-decoration-none">
                                <div class="p-3 bg-light rounded border border-success-subtle h-100 card-hover">
                                    <div class="text-muted small fw-bold mb-1">💰 รอการเงิน (รอโอนเงิน)</div>
                                    <h5 class="fw-bold text-success mb-0">฿<?php echo number_format($pendingFunds['pending_finance'], 2); ?></h5>
                                </div>
                            </a>
                        </div>
                    </div>
                    
                    <?php if (!empty($pendingTransactions)): ?>
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="fw-bold text-secondary mb-3"><i class="bi bi-list-ul me-2"></i>รายละเอียดรายการที่รอดำเนินการ</h6>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size: 0.9rem;">
                                <thead class="table-light text-secondary">
                                    <tr>
                                        <th style="width: 10%;">เลขที่</th>
                                        <th style="width: 15%;">ประเภท</th>
                                        <th style="width: 25%;">โครงการ / แหล่งเงิน</th>
                                        <th style="width: 20%;">รายการ</th>
                                        <th style="width: 15%;">ยอดเงิน (บาท)</th>
                                        <th style="width: 15%;">สถานะ/ผู้รับผิดชอบ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingTransactions as $t): 
                                        $type_badge = '';
                                        $type_label = '';
                                        if ($t['transaction_type'] === 'purchase') {
                                            $type_badge = 'bg-primary-subtle text-primary';
                                            $type_label = '<i class="bi bi-cart me-1"></i> จัดซื้อจัดจ้าง';
                                        } elseif ($t['transaction_type'] === 'borrow') {
                                            $type_badge = 'bg-warning-subtle text-warning text-dark';
                                            $type_label = '<i class="bi bi-cash me-1"></i> ยืมเงิน';
                                        } elseif ($t['transaction_type'] === 'borrow_trip') {
                                            $type_badge = 'bg-info-subtle text-info text-dark';
                                            $type_label = '<i class="bi bi-briefcase me-1"></i> ยืมไปราชการ';
                                        } elseif ($t['transaction_type'] === 'borrow_project') {
                                            $type_badge = 'bg-secondary-subtle text-secondary';
                                            $type_label = '<i class="bi bi-folder me-1"></i> ยืมเงินโครงการ';
                                        }

                                        $status_label = '';
                                        if ($t['status'] === 'pending_supply') $status_label = '<span class="badge bg-primary">รอพัสดุ</span>';
                                        elseif ($t['status'] === 'pending_plan') $status_label = '<span class="badge bg-warning text-dark">รองานแผนตัดงบ</span>';
                                        elseif ($t['status'] === 'pending_plan_clear') $status_label = '<span class="badge bg-info text-dark">รองานแผนเคลียร์ยืม</span>';
                                        elseif ($t['status'] === 'pending_finance') $status_label = '<span class="badge bg-success">รอการเงินโอน</span>';
                                    ?>
                                    <tr>
                                        <td class="fw-bold text-muted">#<?php echo str_pad($t['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                        <td><span class="badge rounded-pill <?php echo $type_badge; ?> px-2 py-1"><?php echo $type_label; ?></span></td>
                                        <td>
                                            <div class="fw-bold text-dark text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($t['project_name'] ?? '-'); ?>">
                                                <?php echo htmlspecialchars($t['project_name'] ?? '-'); ?>
                                            </div>
                                            <?php if($t['funding_source_name']): ?>
                                                <div class="small text-muted"><i class="bi bi-wallet2 me-1"></i><?php echo htmlspecialchars($t['funding_source_name']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($t['remark']); ?>">
                                                <?php echo htmlspecialchars($t['remark']); ?>
                                            </div>
                                            <div class="small text-muted"><i class="bi bi-person me-1"></i><?php echo htmlspecialchars($t['creator_name']); ?></div>
                                        </td>
                                        <td class="fw-bold text-danger">฿<?php echo number_format($t['amount'], 2); ?></td>
                                        <td><?php echo $status_label; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Removed Charts, Tables, and Drill-Down as requested -->
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/live-updates.js"></script>
    <script>
        // Charts removed

        // SweetAlert2 Toast for Error Messages
        <?php if ($message): ?>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });
        Toast.fire({
            icon: 'error',
            title: <?php echo json_encode($message, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
        });
        <?php endif; ?>
    </script>
</body>
</html>
