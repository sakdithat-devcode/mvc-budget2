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
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);"><i class="bi bi-scissors text-danger me-2"></i> ตัดงบประมาณ</h4>
            </div>
            
            <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
                <div>
                    <strong>ข้อควรระวัง:</strong> การตัดงบจะคืนเงินที่เหลือจากการใช้จ่ายจริงเข้าสู่กองกลางทันที
                </div>
            </div>
            
            <div class="card card-modern">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-4" style="color: var(--text-dark);">รายการที่รอการตัดงบ</h5>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #fff5f5;">
                                <tr>
                                    <th class="text-danger fw-semibold">รายการ ID</th>
                                    <th class="text-danger fw-semibold">โครงการ</th>
                                    <th class="text-danger fw-semibold">ประเภท</th>
                                    <th class="text-danger fw-semibold text-end">ใช้จ่ายแล้ว (จริง)</th>
                                    <th class="text-danger fw-semibold text-center">สถานะ</th>
                                    <th class="text-danger fw-semibold text-end">การกระทำ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo htmlspecialchars($t['id']); ?></span></td>
                                    <td class="fw-medium text-dark"><?php echo htmlspecialchars($t['project_name']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo htmlspecialchars($t['transaction_type'] === 'purchase' ? 'จัดซื้อจัดจ้าง' : 'เงินยืม'); ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-danger fw-bold">
                                        ฿<?php echo number_format($t['actual_amount'] ?? $t['amount'], 2); ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3">
                                            <?php echo htmlspecialchars($t['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="../../actions/plan/cut_budget.php?id=<?php echo $t['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันการตัดงบรายการนี้และส่งเรื่องให้การเงินใช่หรือไม่?')">
                                            <i class="bi bi-scissors"></i> ตัดงบ
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="bi bi-check2-circle fs-1 d-block text-success mb-2"></i>
                                        ไม่มีรายการที่ต้องตัดงบในขณะนี้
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
