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
    <title>Dashboard ผู้บริหาร | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">📊 Dashboard ผู้บริหาร</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="navbar-text text-white me-3">
                            👤 <?php echo htmlspecialchars($user['username']); ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-warning" href="../../auth/logout.php">🚪 ออกจากระบบ</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <div class="container-fluid">
        <h2 class="mb-4">🎯 Dashboard - ระบบบริหารจัดการงบประมาณ</h2>
        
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
            <div class="col-md-3 mb-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h6 class="card-title">งบประมาณการทั้งหมด</h6>
                        <h3><?php echo number_format($total_budget, 0); ?></h3>
                        <small>บาท</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h6 class="card-title">งบจริงทั้งหมด</h6>
                        <h3><?php echo number_format($total_actual, 0); ?></h3>
                        <small>บาท</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h6 class="card-title">คงเหลือ</h6>
                        <h3><?php echo number_format($total_budget - $total_actual, 0); ?></h3>
                        <small>บาท</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h6 class="card-title">จำนวนโครงการ</h6>
                        <h3><?php 
                        $total_projects = 0;
                        foreach ($dashboard as $cat) {
                            $total_projects += $cat['project_count'] ?? 0;
                        }
                        echo $total_projects;
                        ?></h3>
                        <small>โครงการ</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Summary Table -->
        <div class="row">
            <div class="col-12">
                <h5 class="mb-3">📋 สรุปตามหมวดหมู่</h5>
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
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
                                <td><strong><?php echo htmlspecialchars($category['category_name']); ?></strong></td>
                                <td><?php echo $category['project_count']; ?></td>
                                <td><?php echo number_format($estimated, 2); ?></td>
                                <td><?php echo number_format($actual, 2); ?></td>
                                <td><?php echo number_format($estimated - $actual, 2); ?></td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar" role="progressbar" 
                                             style="width: <?php echo $usage_percent; ?>%;
                                                    background-color: <?php echo $usage_percent > 80 ? '#dc3545' : ($usage_percent > 50 ? '#ffc107' : '#28a745'); ?>">
                                            <?php echo round($usage_percent, 1); ?>%
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="drill_down.php?category_id=<?php echo $category['id']; ?>" 
                                       class="btn btn-sm btn-info">
                                        เจาะลึก
                                    </a>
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
                <h5 class="mb-3">📝 ประวัติการทำงาน (Audit Trail)</h5>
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
                            <?php foreach (array_slice($auditLogs, 0, 30) as $log) : ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($log['username'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($log['action']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (empty($auditLogs)) : ?>
                <div class="alert alert-info" role="alert">
                    ยังไม่มีประวัติการทำงาน
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <footer class="bg-light text-center py-3 mt-5">
        <p class="text-muted mb-0">ระบบบริหารจัดการงบประมาณ v1.0</p>
    </footer>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
