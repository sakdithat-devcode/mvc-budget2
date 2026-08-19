<?php
// ไฟล์: views/director/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('director');
$page_title = 'ภาพรวมผู้บริหาร';

$budgetCtrl = new BudgetController($conn);
$summary = [];
$detail = null;
$message = '';
$selectedCategoryId = $_GET['category_id'] ?? null;

try {
    $summary = $budgetCtrl->getDashboardSummary() ?? [];
    
    if ($selectedCategoryId) {
        $detail = $budgetCtrl->getProjectsByCategory((int)$selectedCategoryId);
    }
} catch (Exception $e) {
    $message = 'เกิดข้อผิดพลาด: ' . htmlspecialchars($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผู้บริหาร | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);">Dashboard ผู้บริหาร - ภาพรวมงบประมาณ</h4>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Summary Cards -->
            <div class="row mb-4 g-4">
                <?php 
                $totalEstimated = 0;
                $totalActual = 0;
                foreach ($summary as $cat):
                    $totalEstimated += $cat['total_estimated'] ?? 0;
                    $totalActual += $cat['total_actual'] ?? 0;
                endforeach;
                ?>
                <div class="col-md-3">
                    <div class="card card-modern h-100 border-start border-4 border-primary p-2">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">งบประมาณทั้งหมด</h6>
                            <h3 class="text-primary fw-bold mb-0">฿<?php echo number_format($totalEstimated, 0); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-modern h-100 border-start border-4 border-warning p-2">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">ใช้จ่ายไปแล้ว</h6>
                            <h3 class="text-warning fw-bold mb-0">฿<?php echo number_format($totalActual, 0); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-modern h-100 border-start border-4 border-success p-2">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">คงเหลือ</h6>
                            <h3 class="text-success fw-bold mb-0">฿<?php echo number_format($totalEstimated - $totalActual, 0); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-modern h-100 border-start border-4 border-info p-2">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">เปอร์เซนต์ใช้</h6>
                            <h3 class="text-info fw-bold mb-0"><?php echo $totalEstimated > 0 ? round(($totalActual / $totalEstimated) * 100) : 0; ?>%</h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Details Table -->
            <div class="card card-modern mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-4" style="color: var(--text-dark);">รายละเอียดตามหมวดหมู่</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #f8fafc;">
                                <tr>
                                    <th class="text-muted fw-semibold">หมวดหมู่</th>
                                    <th class="text-muted fw-semibold text-center">จำนวนโครงการ</th>
                                    <th class="text-muted fw-semibold text-end">งบประมาณ</th>
                                    <th class="text-muted fw-semibold text-end">ใช้จ่ายแล้ว</th>
                                    <th class="text-muted fw-semibold text-end">คงเหลือ</th>
                                    <th class="text-muted fw-semibold">ร้อยละใช้</th>
                                    <th class="text-muted fw-semibold text-center">Drill-Down</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($summary as $cat): ?>
                                <tr>
                                    <td><strong class="text-dark"><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                                    <td class="text-center"><span class="badge bg-light text-dark border"><?php echo $cat['project_count']; ?> โครงการ</span></td>
                                    <td class="text-end">฿<?php echo number_format($cat['total_estimated'], 2); ?></td>
                                    <td class="text-end text-danger">฿<?php echo number_format($cat['total_actual'], 2); ?></td>
                                    <td class="text-end text-success fw-semibold">฿<?php echo number_format($cat['remaining_budget'], 2); ?></td>
                                    <td style="width: 200px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 8px;">
                                                <div class="progress-bar bg-primary" style="width: <?php echo ($cat['total_estimated'] > 0) ? (($cat['total_actual'] / $cat['total_estimated']) * 100) : 0; ?>%">
                                                </div>
                                            </div>
                                            <span class="small text-muted"><?php echo ($cat['total_estimated'] > 0) ? round(($cat['total_actual'] / $cat['total_estimated']) * 100) : 0; ?>%</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <a href="?category_id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <i class="bi bi-search"></i> ดูรายละเอียด
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Detail Drill-Down -->
            <?php if (!empty($detail)): ?>
            <div class="card card-modern border-0">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-4 text-primary"><i class="bi bi-pin-angle me-2"></i> รายละเอียดโครงการในหมวดหมู่ที่เลือก</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-muted fw-semibold">รหัส</th>
                                    <th class="text-muted fw-semibold">ชื่อโครงการ</th>
                                    <th class="text-muted fw-semibold text-end">งบประมาณตั้งไว้</th>
                                    <th class="text-muted fw-semibold text-end">ใช้จ่ายจริง</th>
                                    <th class="text-muted fw-semibold text-end">คงเหลือ</th>
                                    <th class="text-muted fw-semibold text-center">สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detail as $proj): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo $proj['id']; ?></span></td>
                                    <td class="fw-medium text-dark"><?php echo htmlspecialchars($proj['name']); ?></td>
                                    <td class="text-end">฿<?php echo number_format($proj['estimated_amount'], 2); ?></td>
                                    <td class="text-end text-danger">฿<?php echo number_format($proj['actual_amount'], 2); ?></td>
                                    <td class="text-end text-success fw-semibold">฿<?php echo number_format($proj['estimated_amount'] - $proj['actual_amount'], 2); ?></td>
                                    <td class="text-center">
                                        <?php if($proj['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
