<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
require_once '../../controllers/BudgetController.php';
require_once '../../helpers/AuditLog.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('director');

$user = Auth::user();
$budgetCtrl = new BudgetController($conn);

// ดึงข้อมูลสรุปภาพรวม
$dashboard = $budgetCtrl->getDashboardSummary();
$auditLogs = AuditLog::getAllAuditLogs($conn);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 bg-light p-4">
                <?php include '../../layouts/sidebar.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 p-4">
                <h1 class="mb-4">📊 Dashboard - ผู้บริหาร</h1>
                <p class="text-muted">ยินดีต้อนรับ, <strong><?php echo $user['username']; ?></strong></p>
                
                <div class="alert alert-info" role="alert">
                    <strong>หน้าที่:</strong> ดู Dashboard ภาพรวมแบบคลิกเจาะลึก และตรวจสอบประวัติการทำงาน (Audit Trail)
                </div>
                
                <!-- Summary Cards -->
                <div class="row mb-4">
                    <?php 
                    $total_budget = 0;
                    $total_actual = 0;
                    foreach ($dashboard as $category) {
                        $total_budget += $category['total_estimated'] ?? 0;
                        $total_actual += $category['total_actual'] ?? 0;
                    }
                    ?>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <h6 class="card-title">งบประมาณการทั้งหมด</h6>
                                <h3><?php echo number_format($total_budget, 0); ?> บาท</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h6 class="card-title">งบจริงทั้งหมด</h6>
                                <h3><?php echo number_format($total_actual, 0); ?> บาท</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h6 class="card-title">คงเหลือ</h6>
                                <h3><?php echo number_format($total_budget - $total_actual, 0); ?> บาท</h3>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Summary by Category -->
                <div class="row">
                    <div class="col-12">
                        <h5 class="mb-3">สรุปตามหมวดหมู่</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>หมวดหมู่</th>
                                        <th>จำนวนโครงการ</th>
                                        <th>งบประมาณการ</th>
                                        <th>งบจริง</th>
                                        <th>คงเหลือ</th>
                                        <th>ร้อยละการใช้</th>
                                        <th>การกระทำ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($dashboard as $category) : ?>
                                    <?php 
                                    $estimated = $category['total_estimated'] ?? 0;
                                    $actual = $category['total_actual'] ?? 0;
                                    $usage_percent = $estimated > 0 ? ($actual / $estimated) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td><?php echo $category['category_name']; ?></td>
                                        <td><?php echo $category['project_count']; ?></td>
                                        <td><?php echo number_format($estimated, 2); ?></td>
                                        <td><?php echo number_format($actual, 2); ?></td>
                                        <td><?php echo number_format($estimated - $actual, 2); ?></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-success" role="progressbar" 
                                                     style="width: <?php echo $usage_percent; ?>%">
                                                    <?php echo round($usage_percent, 1); ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="drillDown(<?php echo $category['id']; ?>)">
                                                เจาะลึก
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Audit Trail -->
                <div class="row mt-5">
                    <div class="col-12">
                        <h5 class="mb-3">ประวัติการทำงาน (Audit Trail)</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>วันที่/เวลา</th>
                                        <th>ผู้ใช้งาน</th>
                                        <th>การกระทำ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($auditLogs, 0, 20) as $log) : ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                                        <td><?php echo $log['username'] ?? '-'; ?></td>
                                        <td><?php echo $log['action']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function drillDown(categoryId) {
            window.location.href = `drill_down.php?category_id=${categoryId}`;
        }
    </script>
</body>
</html>
