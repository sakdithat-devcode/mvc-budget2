<?php
// ไฟล์: views/finance/transfer.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('finance');

$transactions = [];
$sql = "SELECT * FROM transactions WHERE status = 'pending_finance' ORDER BY id DESC LIMIT 15";
$result = $conn->query($sql);
$transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โอนเงินเบิกจ่าย | งานการเงิน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2 class="mb-4">โอนเงินเบิกจ่าย</h2>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h6>รอโอนเงิน</h6>
                            <h3><?php echo count($transactions); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6>โอนแล้ว</h6>
                            <h3>
                                <?php
                                $sql_completed = "SELECT COUNT(*) as count FROM transactions WHERE status = 'completed'";
                                $result_completed = $conn->query($sql_completed);
                                $completed_count = $result_completed ? $result_completed->fetch_assoc()['count'] : 0;
                                echo $completed_count;
                                ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead class="table-info">
                        <tr>
                            <th>ID</th>
                            <th>จำนวนเงิน</th>
                            <th>โครงการ</th>
                            <th>สถานะ</th>
                            <th>วันที่</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?php echo $t['id']; ?></td>
                            <td><strong><?php echo isset($t['amount']) ? number_format($t['amount'], 2) : '-'; ?></strong></td>
                            <td><?php echo $t['project_id'] ?? '-'; ?></td>
                            <td><span class="badge bg-warning">รอโอน</span></td>
                            <td><?php echo isset($t['created_at']) ? date('d/m/Y', strtotime($t['created_at'])) : '-'; ?></td>
                            <td>
                                <a href="../../actions/finance/transfer_money.php?id=<?php echo $t['id']; ?>" 
                                   class="btn btn-sm btn-success" onclick="return confirm('โอนเงินใช่หรือไม่?')">
                                    โอนเงิน
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
