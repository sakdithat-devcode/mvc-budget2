<?php
// ไฟล์: views/supply/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('supply');
$page_title = 'หน้าหลักงานพัสดุ';

$transactionCtrl = new TransactionController($conn);
$transactions = [];
$message = '';

try {
    $transactions = $transactionCtrl->getAllTransactions('supply') ?? [];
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
    <title>งานพัสดุ | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);">งานพัสดุ - บันทึกค่าใช้จ่ายจริง</h4>
            </div>
            
            <!-- Alerts handled by SweetAlert2 -->
            
            <div class="card card-modern">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-semibold mb-0" style="color: var(--text-dark);">รายการรอดำเนินการ</h5>
                        <button class="btn btn-primary px-4" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#completeModal">
                            <i class="bi bi-plus-lg me-2"></i> บันทึกค่าใช้จ่าย
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #f8fafc;">
                                <tr>
                                    <th class="text-muted fw-semibold">ID</th>
                                    <th class="text-muted fw-semibold">โครงการ</th>
                                    <th class="text-muted fw-semibold">งบประมาณ</th>
                                    <th class="text-muted fw-semibold">สถานะ</th>
                                    <th class="text-muted fw-semibold">ผู้รับผิดชอบ</th>
                                    <th class="text-muted fw-semibold">วันที่</th>
                                    <th class="text-muted fw-semibold text-end">การกระทำ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo htmlspecialchars($t['id']); ?></span></td>
                                    <td class="fw-medium"><?php echo htmlspecialchars($t['project_name'] ?? '-'); ?></td>
                                    <td>฿<?php echo isset($t['amount']) ? number_format($t['amount'], 2) : '-'; ?></td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3">
                                            <?php echo ucfirst($t['status'] ?? 'pending'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($t['current_assignee'] ?? '-'); ?></td>
                                    <td class="text-muted"><?php echo isset($t['created_at']) ? date('d/m/Y', strtotime($t['created_at'])) : '-'; ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-success" 
                                                onclick="editTransaction(<?php echo $t['id']; ?>, '<?php echo htmlspecialchars($t['project_name'] ?? ''); ?>')">
                                            บันทึกแล้ว
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="bi bi-inbox empty-state-icon"></i>
                                            <h6 class="empty-state-title">ไม่มีรายการรอดำเนินการ</h6>
                                            <p class="empty-state-desc">ยังไม่มีการร้องขอบันทึกค่าใช้จ่ายในขณะนี้</p>
                                        </div>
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
    
    <!-- Modal บันทึกค่าใช้จ่าย -->
    <div class="modal fade" id="completeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">บันทึกค่าใช้จ่ายจริง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/supply/complete_purchase.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">หมายเลขรายการ</label>
                            <input type="number" name="transaction_id" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">จำนวนเงินจริง</label>
                            <input type="number" name="actual_amount" class="form-control" step="0.01" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function editTransaction(id, name) {
            document.querySelector('input[name="transaction_id"]').value = id;
            new bootstrap.Modal(document.getElementById('completeModal')).show();
        }

        // SweetAlert2 Toast for Messages
        <?php if ($message): ?>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });
        Toast.fire({
            icon: '<?php echo isset($_SESSION['error']) ? 'error' : 'info'; ?>',
            title: '<?php echo addslashes($message); ?>'
        });
        <?php endif; ?>
    </script>
</body>
</html>
