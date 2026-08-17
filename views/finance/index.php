<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
require_once '../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('finance');

$user = Auth::user();
$transactionCtrl = new TransactionController($conn);

// ดึงข้อมูลรายการที่รอการโอนเงิน
$transactions = $transactionCtrl->getAllTransactions(null, 'finance');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>งานการเงิน | ระบบบริหารจัดการงบประมาณ</title>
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
                <h1 class="mb-4">💰 งานการเงิน</h1>
                <p class="text-muted">ยินดีต้อนรับ, <strong><?php echo $user['username']; ?></strong></p>
                
                <div class="alert alert-info" role="alert">
                    <strong>หน้าที่:</strong> โอนเงินเบิกจ่าย และจ่ายเงินยืมให้บุคลากร รับเคลียร์บิลพร้อมเงินทอน
                </div>
                
                <!-- Nav Tabs -->
                <ul class="nav nav-tabs mb-4" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" href="#transfer" data-bs-toggle="tab">ยอดที่รอโอนเงิน</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#history" data-bs-toggle="tab">ประวัติการโอนเงิน</a>
                    </li>
                </ul>
                
                <div class="tab-content">
                    <!-- Tab: Transfer Pending -->
                    <div class="tab-pane fade show active" id="transfer">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>รหัส</th>
                                        <th>โครงการ</th>
                                        <th>ประเภท</th>
                                        <th>จำนวนเงิน</th>
                                        <th>สถานะ</th>
                                        <th>วันที่สร้าง</th>
                                        <th>การกระทำ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $trans) : ?>
                                    <tr>
                                        <td>#<?php echo $trans['id']; ?></td>
                                        <td><?php echo $trans['project_name']; ?></td>
                                        <td>
                                            <?php if ($trans['transaction_type'] == 'purchase') : ?>
                                            <span class="badge bg-primary">เบิกจ่าย</span>
                                            <?php else : ?>
                                            <span class="badge bg-warning">เงินยืม</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo number_format($trans['amount'], 2); ?> บาท</td>
                                        <td><span class="badge bg-warning">รอการโอนเงิน</span></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($trans['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-success" onclick="confirmTransfer(<?php echo $trans['id']; ?>)">
                                                ยืนยันโอนเงิน
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <?php if (empty($transactions)) : ?>
                        <div class="alert alert-info text-center" role="alert">
                            ไม่มีรายการที่รอการโอนเงิน
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Tab: History -->
                    <div class="tab-pane fade" id="history">
                        <p class="text-muted">ประวัติการโอนเงิน</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmTransfer(transactionId) {
            if (confirm('ยืนยันการโอนเงินหรือไม่?')) {
                window.location.href = `../../actions/finance/transfer_money.php?id=${transactionId}`;
            }
        }
    </script>
</body>
</html>
