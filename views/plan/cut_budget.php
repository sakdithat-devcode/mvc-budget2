<?php
// ไฟล์: views/plan/cut_budget.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('plan');

$transactionCtrl = new TransactionController($conn);
$transactions = $transactionCtrl->getAllTransactions('plan');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตัดงบประมาณ | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2 class="mb-4">✂️ ตัดงบประมาณ</h2>
            
            <div class="alert alert-warning">
                การตัดงบจะคืนเงินเหลือเข้ากองกลาง
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead class="table-danger">
                        <tr>
                            <th>รายการ ID</th>
                            <th>โครงการ</th>
                            <th>ประเภท</th>
                            <th>ใช้จ่ายแล้ว (จริง)</th>
                            <th>สถานะ</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($t['id']); ?></td>
                            <td><?php echo htmlspecialchars($t['project_name']); ?></td>
                            <td><?php echo htmlspecialchars($t['transaction_type'] === 'purchase' ? 'จัดซื้อจัดจ้าง' : 'เงินยืม'); ?></td>
                            <td><strong><?php echo number_format($t['actual_amount'] ?? $t['amount'], 2); ?></strong></td>
                            <td><?php echo htmlspecialchars($t['status']); ?></td>
                            <td>
                                <a href="../../actions/plan/cut_budget.php?id=<?php echo $t['id']; ?>" 
                                   class="btn btn-sm btn-danger" onclick="return confirm('ตัดงบนี้และส่งเรื่องให้การเงินใช่หรือไม่?')">
                                    ตัดงบ
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?>
                        <tr><td colspan="6" class="text-center text-muted">ไม่มีรายการที่ต้องตัดงบ</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
