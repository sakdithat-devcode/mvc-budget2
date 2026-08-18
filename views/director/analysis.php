<?php
// ไฟล์: views/director/analysis.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('director');

$summary = ['total_budget' => 0, 'total_spent' => 0, 'total_remaining' => 0];
$sql = "SELECT 
    SUM(estimated_amount) as total_budget,
    SUM(actual_amount) as total_spent
FROM projects WHERE status = 'active'";
$result = $conn->query($sql);
if ($result) {
    $row = $result->fetch_assoc();
    $summary['total_budget'] = $row['total_budget'] ?? 0;
    $summary['total_spent'] = $row['total_spent'] ?? 0;
    $summary['total_remaining'] = $summary['total_budget'] - $summary['total_spent'];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>วิเคราะห์งบประมาณ | ผู้บริหาร</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2 class="mb-4">วิเคราะห์งบประมาณ</h2>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h6>งบประมาณทั้งหมด</h6>
                            <h3><?php echo number_format($summary['total_budget'], 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <h6>ใช้จ่ายแล้ว</h6>
                            <h3><?php echo number_format($summary['total_spent'], 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6>คงเหลือ</h6>
                            <h3><?php echo number_format($summary['total_remaining'], 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h6>ร้อยละการใช้</h6>
                            <h3>
                                <?php 
                                $percent = $summary['total_budget'] > 0 
                                    ? round(($summary['total_spent'] / $summary['total_budget']) * 100, 2) 
                                    : 0;
                                echo $percent . '%';
                                ?>
                            </h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">📊 การใช้งบประมาณตามหมวดหมู่</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted">ข้อมูลการใช้งบประมาณแยกตามประเภท/หมวดหมู่</p>
                            <div class="d-flex justify-content-around">
                                <div class="text-center">
                                    <h4>📋</h4>
                                    <p>โครงการ A</p>
                                    <small>75%</small>
                                </div>
                                <div class="text-center">
                                    <h4>📋</h4>
                                    <p>โครงการ B</p>
                                    <small>45%</small>
                                </div>
                                <div class="text-center">
                                    <h4>📋</h4>
                                    <p>โครงการ C</p>
                                    <small>90%</small>
                                </div>
                                <div class="text-center">
                                    <h4>📋</h4>
                                    <p>โครงการ D</p>
                                    <small>30%</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">💡 ข้อมูลเพิ่มเติม</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>จำนวนโครงการ</span>
                                    <strong>12</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>โครงการสำเร็จ</span>
                                    <strong>8</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>โครงการรอดำเนินการ</span>
                                    <strong>4</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>อัตราการเบิกจ่าย</span>
                                    <strong><?php echo $percent; ?>%</strong>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
