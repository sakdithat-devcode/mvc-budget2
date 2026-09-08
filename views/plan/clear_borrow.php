<?php
// ไฟล์: views/plan/clear_borrow.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
require_once __DIR__ . '/../../helpers/CSRF.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('plan');

$page_title = 'เคลียร์เงินยืม (คืนงบ)';

$transactionCtrl = new TransactionController($conn);
$transactions = $transactionCtrl->getAllTransactions('plan');
// กรองเฉพาะรายการเงินยืมที่พัสดุเคลียร์บิลแล้ว รอแผนยืนยัน (status = pending_plan_clear)
$borrows = array_filter($transactions, function($t) {
    return $t['status'] === 'pending_plan_clear';
});

$message = '';
$messageType = 'info';
if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    $messageType = 'success';
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    $messageType = 'error';
    unset($_SESSION['error']);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เคลียร์เงินยืม | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-arrow-counterclockwise text-success me-2"></i> เคลียร์เงินยืม (คืนงบ)
                    </h4>
                    <p class="text-muted mb-0">ยืนยันการคืนเงินส่วนต่าง (เงินทอน) กลับเข้าโครงการ</p>
                </div>
            </div>
            
            <div class="alert bg-success-subtle border-success border-start border-4 shadow-sm mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill fs-4 text-success me-3"></i>
                    <div>
                        <h6 class="fw-bold text-success-emphasis mb-1">การคืนงบประมาณ</h6>
                        <span class="text-success-emphasis small">รายการเหล่านี้คือเงินยืมที่พัสดุลงยอดจ่ายจริงตามบิลแล้ว หากมียอดคงเหลือ (เงินทอน) ระบบจะคืนเงินกลับเข้าโครงการโดยอัตโนมัติเมื่อท่านกดยืนยันเคลียร์เงินยืม</span>
                    </div>
                </div>
            </div>
            
            <div class="card card-enterprise overflow-hidden border-0">
                <div class="card-header bg-white border-0 p-4">
                    <h5 class="fw-bold text-dark mb-0">รายการรอเคลียร์เงินยืม</h5>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-enterprise mb-0">
                        <thead style="background-color: #f0fdf4;">
                            <tr>
                                <th class="text-success fw-semibold ps-4">โครงการ / รายการ</th>
                                <th class="text-success fw-semibold">ประเภท</th>
                                <th class="text-success fw-semibold">แหล่งเงิน</th>
                                <th class="text-success fw-semibold text-end">ยอดที่ยืมไป</th>
                                <th class="text-success fw-semibold text-end">จ่ายจริงตามบิล</th>
                                <th class="text-success fw-semibold text-end">ยอดเงินทอน (คืนงบ)</th>
                                <th class="text-success fw-semibold text-center">สถานะ</th>
                                <th class="text-success fw-semibold text-end pe-4">การกระทำ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($borrows as $t): 
                                $refund = $t['amount'] - $t['actual_amount'];
                                $is_income = (strpos($t['funding_source_name'] ?? '', 'เงินรายได้') !== false || ($t['actual_funding_source_id'] ?? 0) == 2);
                                $fs_name = $t['funding_source_name'] ?? ($is_income ? 'เงินรายได้สถานศึกษา' : 'เงินอุดหนุน');
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($t['project_name'] ?? ($fs_name)); ?></div>
                                    <div class="small text-muted fw-normal mt-1"><i class="bi bi-journal-text me-1"></i><?php echo htmlspecialchars($t['remark']); ?></div>
                                </td>
                                <td>
                                    <?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?>
                                </td>
                                <td>
                                    <?php echo BadgeHelper::getFundingSourceBadge($fs_name, $t['actual_funding_source_id']); ?>
                                </td>
                                <td class="text-end text-muted">
                                    ฿<?php echo number_format($t['amount'], 2); ?>
                                </td>
                                <td class="text-end fw-bold text-dark">
                                    ฿<?php echo number_format($t['actual_amount'], 2); ?>
                                </td>
                                <td class="text-end text-success fw-bold">
                                    +฿<?php echo number_format($refund, 2); ?>
                                </td>
                                <td class="text-center">
                                    <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-success px-3 rounded-pill" onclick="confirmClear(<?php echo $t['id']; ?>)">
                                        <i class="bi bi-check2-all me-1"></i> ยืนยันเคลียร์เงินยืม
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($borrows)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="bi bi-check-circle-fill fs-1 d-block text-success mb-3 opacity-50"></i>
                                    <h6 class="fw-bold text-dark">ไม่มีรายการค้างเคลียร์</h6>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmClear(id) {
            Swal.fire({
                title: 'ยืนยันการเคลียร์เงินยืม?',
                text: "ยอดเงินทอน (ถ้ามี) จะถูกคืนกลับเข้าโครงการทันที",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'ใช่, ยืนยัน',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '../../actions/plan/clear_borrow_action.php';
                    
                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'transaction_id';
                    idInput.value = id;
                    
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = 'csrf_token';
                    csrfInput.value = '<?php echo CSRF::generateToken(); ?>';
                    
                    form.appendChild(idInput);
                    form.appendChild(csrfInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($message): ?>
            Swal.fire({
                icon: '<?php echo $messageType; ?>',
                title: '<?php echo $messageType === "success" ? "สำเร็จ!" : "ข้อผิดพลาด!"; ?>',
                text: '<?php echo $message; ?>',
                confirmButtonColor: '#3b82f6'
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>
