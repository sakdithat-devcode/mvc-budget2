<?php
// ไฟล์: views/finance/loans.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('finance');

require_once __DIR__ . '/../../controllers/TransactionController.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

$transactionCtrl = new TransactionController($conn);
$budgetCtrl = new BudgetController($conn);

// Fetch borrow transactions
$loans = $transactionCtrl->getAllTransactionsByTypes(['borrow', 'borrow_trip', 'borrow_project']);

// ดึงโครงการทั้งหมด
$projects = $budgetCtrl->getAllProjects('active');

// ดึงแหล่งเงิน
$sql_fs = "SELECT * FROM funding_sources WHERE id IN (1, 2) ORDER BY id ASC";
$res_fs = $conn->query($sql_fs);
$funding_sources = $res_fs ? $res_fs->fetch_all(MYSQLI_ASSOC) : [];

// Session messages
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
    <title>รายการเงินยืม | งานการเงิน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">รายการเงินยืม</h2>
                <button class="btn btn-primary shadow-sm px-4" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#addBorrowModal">
                    <i class="bi bi-plus-lg me-1"></i> เพิ่มรายการเงินยืม
                </button>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th>เลขที่</th>
                            <th>โครงการ</th>
                            <th>ประเภท</th>
                            <th>รายละเอียด</th>
                            <th>ผู้ขอยืม</th>
                            <th>จำนวนเงิน</th>
                            <th>วันที่ยืม</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loans as $l): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($l['id']); ?></td>
                            <td><?php echo htmlspecialchars($l['project_name']); ?></td>
                            <td>
                                <?php 
                                    if ($l['transaction_type'] === 'borrow_trip') echo '<span class="badge bg-warning text-dark">ไปราชการ</span>';
                                    elseif ($l['transaction_type'] === 'borrow_project') echo '<span class="badge bg-primary">ยืมเงินโครงการ</span>';
                                    else echo '<span class="badge bg-info text-dark">ยืมเงิน</span>';
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($l['remark']); ?></td>
                            <td><?php echo htmlspecialchars($l['creator_name']); ?></td>
                            <td><?php echo number_format($l['amount'], 2); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($l['created_at'])); ?></td>
                            <td>
                                <?php 
                                $badgeClass = 'bg-secondary';
                                if ($l['status'] === 'completed') $badgeClass = 'bg-success';
                                elseif ($l['status'] === 'pending_finance') $badgeClass = 'bg-warning text-dark';
                                elseif ($l['status'] === 'pending_supply') $badgeClass = 'bg-info text-dark';
                                elseif ($l['status'] === 'pending_plan') $badgeClass = 'bg-primary';
                                ?>
                                <span class="badge <?php echo $badgeClass; ?>">
                                    <?php echo ucfirst($l['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($loans)): ?>
                        <tr><td colspan="6" class="text-center text-muted">ไม่มีรายการเงินยืม</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modal เพิ่มรายการเงินยืม -->
    <div class="modal fade" id="addBorrowModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="bi bi-cash-stack text-primary me-2"></i> สร้างคำขอยืมเงินใหม่
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/finance/create_borrow.php" method="POST">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ประเภทการยืม <span class="text-danger">*</span></label>
                            <select name="transaction_type" class="form-select" required>
                                <option value="borrow_trip">ยืมเงินไปราชการ</option>
                                <option value="borrow_project">ยืมเงินโครงการ</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">แหล่งเงิน (Funding Source) <span class="text-danger">*</span></label>
                            <select name="funding_source_id" class="form-select" required>
                                <option value="">-- กรุณาเลือกแหล่งเงิน --</option>
                                <?php foreach ($funding_sources as $fs): ?>
                                <option value="<?php echo $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted d-block mt-1">เงินที่จะใช้จ่ายสำหรับการยืมครั้งนี้</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">รายละเอียด <span class="text-danger">*</span></label>
                            <input type="text" name="remark" class="form-control" placeholder="เช่น ค่าเดินทางไปประชุม, ยืมเงินจัดงาน..." required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" placeholder="0.00" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary px-4">สร้างคำขอยืมเงิน</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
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
                icon: '<?php echo $messageType; ?>',
                title: '<?php echo $message; ?>'
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>
