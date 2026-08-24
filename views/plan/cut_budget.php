<?php
// ไฟล์: views/plan/cut_budget.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('plan');

$page_title = 'ตัดงบประมาณ';

$transactionCtrl = new TransactionController($conn);
$transactions = $transactionCtrl->getAllTransactions('plan');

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
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-scissors icon-gradient-danger me-2"></i> ตัดงบประมาณ
                    </h4>
                    <p class="text-muted mb-0">เคลียร์ยอดเงินคงเหลือจากโครงการที่เสร็จสิ้นกลับเข้าสู่ระบบ</p>
                </div>
            </div>
            
            <div class="alert bg-info-subtle border-info border-start border-4 shadow-sm mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-info-circle-fill fs-4 text-info me-3"></i>
                    <div>
                        <h6 class="fw-bold text-info mb-1">การตัดงบ (อนุมัติยอดเบิกจ่าย)</h6>
                        <span class="text-info-emphasis small">การกระทำนี้คือการยืนยันอนุมัติยอดที่พัสดุเบิกจ่าย โดยระบบจะบันทึกยอดเข้าโครงการ และส่งเรื่องต่อให้การเงิน (โครงการยังคงเปิดใช้งานได้ตามปกติ)</span>
                    </div>
                </div>
            </div>
            
            <div class="card card-enterprise overflow-hidden border-0">
                <div class="card-header bg-white border-0 p-4">
                    <h5 class="fw-bold text-dark mb-0">รายการเบิกจ่าย/โครงการ ที่สามารถตัดงบได้</h5>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-enterprise mb-0">
                        <thead style="background-color: #fef2f2;">
                            <tr>
                                <th class="text-danger fw-semibold ps-4">รายการ ID</th>
                                <th class="text-danger fw-semibold">โครงการอ้างอิง</th>
                                <th class="text-danger fw-semibold">ประเภท</th>
                                <th class="text-danger fw-semibold text-end">ใช้จ่ายจริง</th>
                                <th class="text-danger fw-semibold text-center">สถานะ</th>
                                <th class="text-danger fw-semibold text-end pe-4">การกระทำ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $t): ?>
                            <tr>
                                <td class="ps-4"><span class="badge bg-light text-muted border px-2 py-1">#<?php echo htmlspecialchars($t['id']); ?></span></td>
                                <td class="fw-bold text-dark"><?php echo htmlspecialchars($t['project_name']); ?></td>
                                <td>
                                    <span class="badge badge-finance info">
                                        <?php echo htmlspecialchars($t['transaction_type'] === 'purchase' ? 'จัดซื้อจัดจ้าง' : 'เงินยืม'); ?>
                                    </span>
                                </td>
                                <td class="text-end text-danger fw-bold">
                                    ฿<?php echo number_format($t['actual_amount'] ?? $t['amount'], 2); ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge-finance warning">
                                        <?php echo htmlspecialchars($t['status']); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-outline-info px-3 rounded-pill me-1" style="font-size: 0.85rem;" onclick="confirmCut(<?php echo $t['id']; ?>)">
                                        <i class="bi bi-scissors me-1"></i> ยืนยันตัดงบ
                                    </button>
                                    <button class="btn btn-outline-danger px-3 rounded-pill" style="font-size: 0.85rem;" onclick="confirmReject(<?php echo $t['id']; ?>)">
                                        <i class="bi bi-x-circle me-1"></i> ตีกลับ
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-check-circle-fill fs-1 d-block text-success mb-3 opacity-50"></i>
                                    <h6 class="fw-bold text-dark">ยอดเยี่ยม!</h6>
                                    <span class="small">ไม่มีรายการที่รอดำเนินการตัดงบในขณะนี้</span>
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
        function confirmCut(id) {
            Swal.fire({
                title: 'ยืนยันการตัดงบ (อนุมัติยอด)?',
                html: 'ระบบจะส่งเรื่องต่อไปยังงานการเงินเพื่อดำเนินการโอนเงิน',
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#0dcaf0',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'ใช่, ดำเนินการตัดงบ',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `../../actions/plan/cut_budget.php?id=${id}`;
                }
            });
        }

        function confirmReject(id) {
            Swal.fire({
                title: 'ยืนยันการตีกลับ?',
                text: 'กรุณาระบุเหตุผลในการตีกลับรายการนี้',
                input: 'textarea',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'ยืนยันการตีกลับ',
                cancelButtonText: 'ยกเลิก',
                inputValidator: (value) => {
                    if (!value) {
                        return 'กรุณาระบุเหตุผลในการตีกลับ!';
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '../../actions/shared/reject_transaction.php';
                    
                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'transaction_id';
                    idInput.value = id;
                    
                    const reasonInput = document.createElement('input');
                    reasonInput.type = 'hidden';
                    reasonInput.name = 'rejection_reason';
                    reasonInput.value = result.value;
                    
                    form.appendChild(idInput);
                    form.appendChild(reasonInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($message): ?>
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
            Toast.fire({
                icon: '<?php echo $messageType; ?>',
                title: '<?php echo addslashes($message); ?>'
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>
