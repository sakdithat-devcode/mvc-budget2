<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
require_once '../../controllers/TransactionController.php';
require_once '../../helpers/AuditLog.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('supply');

$user = Auth::user();
$transactionCtrl = new TransactionController($conn);

// ดึงข้อมูลรายการที่ต้องจัดซื้อจัดจ้าง
$transactions = $transactionCtrl->getAllTransactions(null, 'supply');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>งานพัสดุ | ระบบบริหารจัดการงบประมาณ</title>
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
                <h1 class="mb-4">📦 งานพัสดุ</h1>
                <p class="text-muted">ยินดีต้อนรับ, <strong><?php echo $user['username']; ?></strong></p>
                
                <div class="alert alert-info" role="alert">
                    <strong>หน้าที่:</strong> บันทึกค่าใช้จ่ายจริง จากการจัดซื้อจัดจ้าง และส่งยอดสุทธิให้งานแผน
                </div>
                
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
                                <td><span class="badge bg-secondary">รอการดำเนินการ</span></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($trans['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#inputActualModal<?php echo $trans['id']; ?>">
                                        บันทึกค่าใช้จ่าย
                                    </button>
                                </td>
                            </tr>
                            
                            <!-- Modal: Input Actual Amount -->
                            <div class="modal fade" id="inputActualModal<?php echo $trans['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">บันทึกค่าใช้จ่ายจริง</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <form action="../../actions/supply/complete_purchase.php" method="POST">
                                            <div class="modal-body">
                                                <input type="hidden" name="transaction_id" value="<?php echo $trans['id']; ?>">
                                                <div class="mb-3">
                                                    <label class="form-label">โครงการ</label>
                                                    <input type="text" class="form-control" value="<?php echo $trans['project_name']; ?>" disabled>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">งบประมาณการ</label>
                                                    <input type="text" class="form-control" value="<?php echo number_format($trans['amount'], 2); ?>" disabled>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="actual_amount" class="form-label">ค่าใช้จ่ายจริง (บาท)</label>
                                                    <input type="number" class="form-control" id="actual_amount" name="actual_amount" step="0.01" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label for="remark" class="form-label">หมายเหตุ</label>
                                                    <textarea class="form-control" id="remark" name="remark" rows="3"></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                                                <button type="submit" class="btn btn-success">ส่งให้แผน</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (empty($transactions)) : ?>
                <div class="alert alert-info text-center" role="alert">
                    ไม่มีรายการที่รอการดำเนินการ
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
