<?php
// ไฟล์: views/finance/loans.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
Auth::requireRole('finance');

require_once __DIR__ . '/../../controllers/TransactionController.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

$transactionCtrl = new TransactionController($conn);
$budgetCtrl = new BudgetController($conn);

// Fetch borrow transactions
$loans = $transactionCtrl->getAllTransactionsByTypes(['borrow', 'borrow_trip', 'borrow_project']);

// ดึงโครงการทั้งหมด
$projects = $budgetCtrl->getSpendingProjects();

// ดึงแหล่งเงิน
$sql_fs = "SELECT * FROM funding_sources WHERE id IN (1, 2) ORDER BY id ASC";
$res_fs = $conn->query($sql_fs);
$funding_sources = $res_fs ? $res_fs->fetch_all(MYSQLI_ASSOC) : [];

$current_fy = $_SESSION['fiscal_year_id'] ?? 0;

// คำนวณยอดเงินคงเหลือแต่ละกระเป๋า
$sql_incomes = "SELECT funding_source_id, SUM(amount) as total_received FROM incomes WHERE fiscal_year_id = $current_fy GROUP BY funding_source_id";
$res_inc = $conn->query($sql_incomes);
$incomes_data = [];
if($res_inc) { while($r = $res_inc->fetch_assoc()) { $incomes_data[$r['funding_source_id']] = $r['total_received']; } }

$sql_used = "SELECT actual_funding_source_id, SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total_used FROM transactions WHERE actual_funding_source_id IS NOT NULL AND is_finance_paid = 1 AND status != 'rejected' AND is_deleted = 0 AND fiscal_year_id = $current_fy GROUP BY actual_funding_source_id";
$res_used = $conn->query($sql_used);
$used_data = [];
if($res_used) { while($r = $res_used->fetch_assoc()) { $used_data[$r['actual_funding_source_id']] = $r['total_used']; } }

$sql_proj = "SELECT SUM(allocated_amount) as total_budget FROM projects WHERE budget_scope = 'actual' AND fiscal_year_id = $current_fy AND funding_source_id = 1 AND is_deleted = 0";
$res_proj = $conn->query($sql_proj);
$total_plan_budget = $res_proj ? floatval($res_proj->fetch_assoc()['total_budget']) : 0;

$fs_balances = [];
foreach($funding_sources as $fs) {
    $id = $fs['id'];
    if($id == 1) { 
        $received = $total_plan_budget; // งบประมาณ ถือยอดจัดสรรเป็นรายรับ
    } else {
        $received = floatval($incomes_data[$id] ?? 0);
    }
    $used = floatval($used_data[$id] ?? 0);
    $fs_balances[$id] = Database::cashBalance($conn,(int)$id);
}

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
$page_title = 'รายการเงินยืม';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการเงินยืม | งานการเงิน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex" data-page="finance_active_loans">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="mb-1 fw-bold text-dark page-title">
                        <i class="bi bi-wallet2 icon-gradient-primary me-2"></i> รายการเงินยืม
                    </h1>
                    <p class="text-muted mb-0">สร้างรายการเงินยืม ตัดจ่ายงบประมาณ และติดตามสถานะการเคลียร์บิล</p>
                </div>
                <button class="btn btn-primary shadow-sm px-4 py-2" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#addBorrowModal">
                    <i class="bi bi-send-check me-1"></i> จ่ายเงินยืม / โอนเงินยืม
                </button>
            </div>

            <!-- กล่องแสดงสถานะกระเป๋าเงิน -->
            <div class="row g-3 mb-4">
                <?php foreach ($funding_sources as $fs): 
                    $bal = $fs_balances[$fs['id']] ?? 0;
                    $is_income = ($fs['id'] == 2);
                    $iconClass = $is_income ? 'bi-cash-coin text-success' : 'bi-bank text-primary';
                    $bgClass = $is_income ? 'border-success-subtle' : 'border-primary-subtle';
                ?>
                <div class="col-md-6">
                    <div class="card card-enterprise border p-3 <?php echo $bgClass; ?>">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle p-3 bg-light me-3">
                                <i class="bi <?php echo $iconClass; ?> fs-3"></i>
                            </div>
                            <div>
                                <span class="text-muted small fw-semibold">เงินในบัญชี: <?php echo htmlspecialchars($fs['name']); ?></span>
                                <p class="fw-bold mb-0 text-dark h4 financial-number">฿<?php echo number_format($bal, 2); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="card card-enterprise border-0 overflow-hidden shadow-sm">
                <div class="card-header bg-white border-0 p-4">
                    <h2 class="fw-bold text-dark mb-0 h5">ประวัติรายการเงินยืมทั้งหมด</h2>
                </div>
                <div id="workflowTableContainer">
                <div class="table-responsive">
                    <table class="table table-enterprise mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">เลขที่</th>
                                <th>แหล่งเงิน / โครงการ</th>
                                <th>ประเภท</th>
                                <th>รายละเอียด / ผู้ยืม</th>
                                <th>ผู้ทำรายการ</th>
                                <th class="text-end">จำนวนเงิน</th>
                                <th>วันที่ยืม</th>
                                <th class="text-center pe-4">สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($loans as $l): ?>
                            <tr>
                                <td class="ps-4 text-muted"><span class="badge bg-light text-dark border">#<?php echo htmlspecialchars($l['id']); ?></span></td>
                                <td>
                                    <?php if (!empty($l['project_name'])): ?>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($l['project_name']); ?></div>
                                        <?php if (!empty($l['funding_source_name'])): ?>
                                            <div class="mt-1"><?php echo BadgeHelper::getFundingSourceBadge($l['funding_source_name'], $l['actual_funding_source_id']); ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php echo BadgeHelper::getFundingSourceBadge($l['funding_source_name'] ?? 'เงินรายได้สถานศึกษา', $l['actual_funding_source_id'] ?? 2); ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo BadgeHelper::getTypeBadge($l['transaction_type']); ?>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark"><?php echo htmlspecialchars($l['remark']); ?></div>
                                </td>
                                <td><span class="text-muted small"><?php echo htmlspecialchars($l['creator_name']); ?></span></td>
                                <td class="text-end fw-bold text-primary">฿<?php echo number_format($l['amount'], 2); ?></td>
                                <td><span class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($l['created_at'])); ?></span></td>
                                <td class="text-center pe-4">
                                    <?php echo BadgeHelper::getStatusBadge($l['status']); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($loans)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-1 d-block mb-3 opacity-50"></i>
                                    ยังไม่มีรายการเงินยืมในระบบ
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                </div>
        </div>
    </div>
    
    <!-- Modal เพิ่มรายการเงินยืม และโอนเงินทันที -->
    <div class="modal fade" id="addBorrowModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <p class="modal-title fw-bold text-dark h5" role="heading" aria-level="2">
                        <i class="bi bi-send-check text-success me-2"></i> สร้างรายการยืมเงินและโอนเงินทันที
                    </p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                </div>
                <form action="../../actions/finance/create_borrow.php" method="POST" id="formAddBorrow">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <div class="modal-body p-4">
                        <div class="alert alert-info small mb-3">
                            <i class="bi bi-info-circle-fill me-1"></i> การเงินสามารถสั่งจ่ายเงินยืมได้ทันทีโดยไม่ต้องรออนุมัติ ระบบจะตัดเงินจากกระเป๋าที่เลือกและส่งเรื่องต่อไปยังงานพัสดุเพื่อเตรียมเคลียร์บิล
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ประเภทการยืม <span class="text-danger">*</span></label>
                            <select name="transaction_type" class="form-select" required>
                                <option value="borrow_trip">ยืมเงินไปราชการ</option>
                                <option value="borrow_project">ยืมเงินโครงการ</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">เลือกแหล่งเงินที่จะตัดจ่าย <span class="text-danger">*</span></label>
                            <select name="funding_source_id" id="borrow_funding_source" class="form-select" required>
                                <option value="">-- กรุณาเลือกแหล่งเงินที่จะตัด --</option>
                                <?php foreach ($funding_sources as $fs): 
                                    $bal = $fs_balances[$fs['id']] ?? 0;
                                ?>
                                <option value="<?php echo $fs['id']; ?>" data-balance="<?php echo $bal; ?>">
                                    <?php echo htmlspecialchars($fs['name']); ?> (คงเหลือ: ฿<?php echo number_format($bal, 2); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted d-block mt-1">งบประมาณจะถูกหักออกจากแหล่งเงินนี้ทันที</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">รายละเอียด / วัตถุประสงค์การยืม <span class="text-danger">*</span></label>
                            <input type="text" name="remark" class="form-control" placeholder="เช่น ค่าเดินทางไปราชการประชุม กทม., ยืมเงินจัดกิจกรรม..." required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">จำนวนเงินที่ขอยืม (บาท) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="numeric" name="amount" id="borrow_amount" class="form-control fw-bold text-primary currency-input" placeholder="0" required>
                        </div>

                        <!-- Slip Preview -->
                        <div class="slip-preview bg-light p-3 rounded-3 border d-none" id="borrowSlipPreview">
                            <div class="d-flex align-items-center mb-2 pb-2 border-bottom text-muted small fw-bold">
                                <i class="bi bi-receipt-cutoff me-1 text-primary"></i> สลิปจำลองการตัดงบ / ยอดเงินคงเหลือ
                            </div>
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">ยอดคงเหลือในกระเป๋า:</span>
                                <span class="fw-bold text-dark" id="slipBalance">฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2 small pb-2 border-bottom">
                                <span class="text-muted">หักจ่ายเงินยืมรอบนี้:</span>
                                <span class="fw-bold text-danger" id="slipDeduct">-฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold text-dark">ยอดคงเหลือสุทธิ:</span>
                                <span class="fw-bold text-success fs-5" id="slipNet">฿0.00</span>
                            </div>
                            <div class="text-danger small mt-2 d-none" id="slipWarning">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> ยอดเงินในกระเป๋าไม่เพียงพอสำหรับการยืมครั้งนี้
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-success px-4" id="btnSubmitBorrow">
                            <i class="bi bi-send-check me-1"></i> ยืนยันการโอนเงินยืม
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/currency-formatter.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        const fsBalances = <?php echo json_encode($fs_balances); ?>;

        function updateSlipPreview() {
            const fsSelect = document.getElementById('borrow_funding_source');
            const amountInput = document.getElementById('borrow_amount');
            const slipPreview = document.getElementById('borrowSlipPreview');
            const slipBalance = document.getElementById('slipBalance');
            const slipDeduct = document.getElementById('slipDeduct');
            const slipNet = document.getElementById('slipNet');
            const slipWarning = document.getElementById('slipWarning');

            const fsId = fsSelect.value;
            const amount = parseFloat(amountInput.value.replace(/,/g, '')) || 0;

            if (fsId && fsBalances[fsId] !== undefined) {
                const balance = parseFloat(fsBalances[fsId]) || 0;
                const net = balance - amount;

                slipBalance.textContent = '฿' + balance.toLocaleString('en-US');
                slipDeduct.textContent = '-฿' + amount.toLocaleString('en-US');
                slipNet.textContent = '฿' + net.toLocaleString('en-US');

                if (net < 0) {
                    slipNet.classList.remove('text-success');
                    slipNet.classList.add('text-danger');
                    slipWarning.classList.remove('d-none');
                } else {
                    slipNet.classList.remove('text-danger');
                    slipNet.classList.add('text-success');
                    slipWarning.classList.add('d-none');
                }

                slipPreview.classList.remove('d-none');
            } else {
                slipPreview.classList.add('d-none');
            }
        }

        document.getElementById('borrow_funding_source').addEventListener('change', updateSlipPreview);
        document.getElementById('borrow_amount').addEventListener('input', updateSlipPreview);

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
