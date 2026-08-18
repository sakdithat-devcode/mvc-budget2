<?php
// ไฟล์: views/finance/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('finance');

$transactionCtrl = new TransactionController($conn);
$transactions = [];
$message = '';

try {
    $transactions = $transactionCtrl->getAllTransactions('finance') ?? [];
} catch (Exception $e) {
    $message = 'เกิดข้อผิดพลาด: ' . htmlspecialchars($e->getMessage());
}

if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    unset($_SESSION['error']);
}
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
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2>งานการเงิน - โอนเงินและจ่ายเงิน</h2>
            
            <?php if ($message): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">รายการรอดำเนินการ</h6>
                            <h3 class="text-primary"><?php echo count(array_filter($transactions, function($t) { return $t['status'] === 'pending'; })); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">ทั้งหมด</h6>
                            <h3 class="text-success"><?php echo count($transactions); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <h5 class="mt-4">รายการเงิน</h5>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>โครงการ</th>
                            <th>จำนวนเงิน</th>
                            <th>ประเภท</th>
                            <th>สถานะ</th>
                            <th>วันที่</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($t['id']); ?></td>
                            <td><?php echo htmlspecialchars($t['project_name'] ?? '-'); ?></td>
                            <td><?php echo isset($t['actual_amount']) && $t['actual_amount'] > 0 ? number_format($t['actual_amount'], 2) : number_format($t['amount'], 2); ?></td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo htmlspecialchars($t['transaction_type'] === 'purchase' ? 'จัดซื้อ' : 'เงินยืม'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $t['status'] === 'pending_finance' ? 'warning text-dark' : 'success'; ?>">
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?></td>
                            <td>
                                <a href="../../actions/finance/transfer_money.php?id=<?php echo $t['id']; ?>" 
                                   class="btn btn-sm btn-success" onclick="return confirm('ดำเนินการโอน/จ่ายเงินใช่หรือไม่?')">
                                    ดำเนินการ
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">ไม่มีรายการ</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
