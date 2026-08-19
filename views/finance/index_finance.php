<?php
// ไฟล์: views/finance/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('finance');
$page_title = 'โอนเงินและจ่ายเงิน';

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
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);">งานการเงิน - โอนเงินและจ่ายเงิน</h4>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-info-circle me-2"></i> <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row mb-4 g-4">
                <div class="col-md-6">
                    <div class="card card-modern h-100 border-start border-4 border-warning">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">รายการรอดำเนินการ</h6>
                            <h3 class="text-dark fw-bold mb-0"><?php echo count(array_filter($transactions, function($t) { return $t['status'] === 'pending'; })); ?> <span class="fs-6 text-muted fw-normal">รายการ</span></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card card-modern h-100 border-start border-4 border-success">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">ทั้งหมด</h6>
                            <h3 class="text-dark fw-bold mb-0"><?php echo count($transactions); ?> <span class="fs-6 text-muted fw-normal">รายการ</span></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card card-modern">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-4" style="color: var(--text-dark);">รายการเงิน</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #f8fafc;">
                                <tr>
                                    <th class="text-muted fw-semibold">ID</th>
                                    <th class="text-muted fw-semibold">โครงการ</th>
                                    <th class="text-muted fw-semibold">จำนวนเงิน</th>
                                    <th class="text-muted fw-semibold">ประเภท</th>
                                    <th class="text-muted fw-semibold">สถานะ</th>
                                    <th class="text-muted fw-semibold">วันที่</th>
                                    <th class="text-muted fw-semibold text-end">การกระทำ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo htmlspecialchars($t['id']); ?></span></td>
                                    <td class="fw-medium"><?php echo htmlspecialchars($t['project_name'] ?? '-'); ?></td>
                                    <td class="text-success fw-semibold">฿<?php echo isset($t['actual_amount']) && $t['actual_amount'] > 0 ? number_format($t['actual_amount'], 2) : number_format($t['amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo htmlspecialchars($t['transaction_type'] === 'purchase' ? 'จัดซื้อ' : 'เงินยืม'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($t['status'] === 'pending_finance'): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3">
                                                <?php echo ucfirst($t['status']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">
                                                <?php echo ucfirst($t['status']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?></td>
                                    <td class="text-end">
                                        <a href="../../actions/finance/transfer_money.php?id=<?php echo $t['id']; ?>" 
                                           class="btn btn-sm btn-outline-success" onclick="return confirm('ดำเนินการโอน/จ่ายเงินใช่หรือไม่?')">
                                            ดำเนินการ
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        <i class="bi bi-wallet2 fs-2 d-block mb-2 text-black-50"></i>
                                        ไม่มีรายการเงิน
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
