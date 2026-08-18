<?php
// ไฟล์: views/director/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('director');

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
        <div class="p-4">
            <h2>Dashboard ผู้บริหาร - ภาพรวมงบประมาณ</h2>
            
            <?php if ($message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Summary Cards -->
            <div class="row mb-4">
                <?php 
                $totalEstimated = 0;
                $totalActual = 0;
                foreach ($summary as $cat):
                    $totalEstimated += $cat['total_estimated'] ?? 0;
                    $totalActual += $cat['total_actual'] ?? 0;
                endforeach;
                ?>
                <div class="col-md-3">
                    <div class="card text-white bg-primary">
                        <div class="card-body">
                            <h6 class="card-title">งบประมาณทั้งหมด</h6>
                            <h3><?php echo number_format($totalEstimated, 0); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-warning">
                        <div class="card-body">
                            <h6 class="card-title">ใช้จ่ายไปแล้ว</h6>
                            <h3><?php echo number_format($totalActual, 0); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <h6 class="card-title">คงเหลือ</h6>
                            <h3><?php echo number_format($totalEstimated - $totalActual, 0); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-info">
                        <div class="card-body">
                            <h6 class="card-title">เปอร์เซนต์ใช้</h6>
                            <h3><?php echo $totalEstimated > 0 ? round(($totalActual / $totalEstimated) * 100) : 0; ?>%</h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Details Table -->
            <h5>รายละเอียดตามหมวดหมู่</h5>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>หมวดหมู่</th>
                            <th>จำนวนโครงการ</th>
                            <th>งบประมาณ</th>
                            <th>ใช้จ่ายแล้ว</th>
                            <th>คงเหลือ</th>
                            <th>ร้อยละใช้</th>
                            <th>Drill-Down</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($summary as $cat): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                            <td><?php echo $cat['project_count']; ?></td>
                            <td><?php echo number_format($cat['total_estimated'], 2); ?></td>
                            <td><?php echo number_format($cat['total_actual'], 2); ?></td>
                            <td><?php echo number_format($cat['remaining_budget'], 2); ?></td>
                            <td>
                                <div class="progress">
                                    <div class="progress-bar" style="width: <?php echo ($cat['total_estimated'] > 0) ? (($cat['total_actual'] / $cat['total_estimated']) * 100) : 0; ?>%">
                                        <?php echo ($cat['total_estimated'] > 0) ? round(($cat['total_actual'] / $cat['total_estimated']) * 100) : 0; ?>%
                                    </div>
                                </div>
                            </td>
                            <td>
                                <a href="?category_id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    📋 ดู
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Detail Drill-Down -->
            <?php if (!empty($detail)): ?>
            <div class="mt-5">
                <h5>📌 รายละเอียดโครงการในหมวดหมู่ที่เลือก</h5>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>รหัส</th>
                                <th>ชื่อโครงการ</th>
                                <th>งบประมาณตั้งไว้</th>
                                <th>ใช้จ่ายจริง</th>
                                <th>คงเหลือ</th>
                                <th>สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detail as $proj): ?>
                            <tr>
                                <td><?php echo $proj['id']; ?></td>
                                <td><?php echo htmlspecialchars($proj['name']); ?></td>
                                <td><?php echo number_format($proj['estimated_amount'], 2); ?></td>
                                <td><?php echo number_format($proj['actual_amount'], 2); ?></td>
                                <td><?php echo number_format($proj['estimated_amount'] - $proj['actual_amount'], 2); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $proj['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($proj['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
