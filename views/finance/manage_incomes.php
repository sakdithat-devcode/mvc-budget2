<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('finance');
$page_title = 'จัดการรายรับ';

$current_fy = $_SESSION['fiscal_year_id'] ?? 0;

// ดึงข้อมูลรายรับเฉพาะงบรายได้สถานศึกษา (id = 2)
$sql = "SELECT i.*, f.name as funding_name 
        FROM incomes i 
        LEFT JOIN funding_sources f ON i.funding_source_id = f.id 
        WHERE i.funding_source_id = 2 AND i.fiscal_year_id = $current_fy
        ORDER BY i.date_received DESC, i.id DESC";
$result = $conn->query($sql);
$incomes = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$message = '';
if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    unset($_SESSION['error']);
}

// สรุปยอดรับรวม งบรายได้ (id=2)
$sql_incomes_total = "SELECT SUM(amount) as total_received FROM incomes WHERE funding_source_id = 2 AND fiscal_year_id = $current_fy";
$res_inc = $conn->query($sql_incomes_total);
$total_all_received = $res_inc ? floatval($res_inc->fetch_row()[0]) : 0;

// สรุปยอดจ่ายรวม งบรายได้ (id=2)
$sql_fund_summary = "SELECT 
                            SUM(CASE WHEN is_finance_paid = 1 THEN CASE WHEN transaction_type <> 'purchase' AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END ELSE 0 END) as total_used,
                            SUM(CASE WHEN is_finance_paid = 0 THEN IFNULL(actual_amount, amount) ELSE 0 END) as pending_transfer
                     FROM transactions 
                     WHERE actual_funding_source_id = 2 AND is_deleted = 0 AND status <> 'rejected' AND fiscal_year_id = $current_fy";
$res_summary = $conn->query($sql_fund_summary);
$row_sum = $res_summary ? $res_summary->fetch_assoc() : null;
$total_all_used = $row_sum ? floatval($row_sum['total_used']) : 0;
$total_all_pending = $row_sum ? floatval($row_sum['pending_transfer']) : 0;

$opPaid=Database::row($conn,"SELECT COALESCE(SUM(a.amount),0) total FROM operation_payments a WHERE a.fiscal_year_id=? AND a.funding_source_id=2",[(int)$current_fy]);
$total_all_used+=(float)$opPaid['total'];
$opPending=Database::row($conn,"SELECT COALESCE(SUM(o.accepted_amount-COALESCE(x.paid,0)),0) total FROM operation_requests o JOIN projects p ON p.id=o.project_id LEFT JOIN (SELECT request_id,SUM(amount) paid FROM operation_payments GROUP BY request_id) x ON x.request_id=o.id WHERE o.fiscal_year_id=? AND p.budget_scope='income' AND o.stage IN('finance','delivery')",[(int)$current_fy]);
$total_all_pending+=(float)$opPending['total'];
$total_all_balance = Database::cashBalance($conn,2);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการรายรับ | งานการเงิน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="mb-0 fw-bold page-title" style="color: var(--brand-dark);">
                    <i class="bi bi-cash-stack me-2 text-success"></i> รายรับงบรายได้สถานศึกษา
                </h1>
                <button class="btn btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addIncomeModal">
                    <i class="bi bi-plus-lg"></i> เพิ่มรายรับ
                </button>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card bg-primary text-white border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #0d6efd, #0b5ed7) !important;">
                        <div class="card-body p-4 position-relative overflow-hidden">
                            <h2 class="card-title fw-normal mb-1 h6" style="opacity: 0.9;">รายรับทั้งหมด</h2>
                            <p class="fw-bold mb-0 h2 financial-number">฿<?php echo number_format($total_all_received, 2); ?></p>
                            <i class="bi bi-cash-stack position-absolute" style="font-size: 4rem; right: -10px; bottom: -15px; opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-success text-white border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #198754, #157347) !important;">
                        <div class="card-body p-4 position-relative overflow-hidden">
                            <h2 class="card-title fw-normal mb-1 h6" style="opacity: 0.9;">ใช้จ่ายทั้งหมด</h2>
                            <p class="fw-bold mb-0 h2 financial-number">฿<?php echo number_format($total_all_used, 2); ?></p>
                            <i class="bi bi-cart-check position-absolute" style="font-size: 4rem; right: -10px; bottom: -15px; opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-info text-white border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #0dcaf0, #0bacce) !important;">
                        <div class="card-body p-4 position-relative overflow-hidden">
                            <h2 class="card-title fw-normal mb-1 h6" style="opacity: 0.9;">คงเหลือทั้งหมด</h2>
                            <p class="fw-bold mb-0 h2 financial-number">฿<?php echo number_format($total_all_balance, 2); ?></p>
                            <i class="bi bi-piggy-bank position-absolute" style="font-size: 4rem; right: -10px; bottom: -15px; opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
            </div>

            </div>

            <h2 class="fw-bold mb-3 mt-4 h5" style="color: var(--brand-dark);">ประวัติการรับเงิน (งบรายได้สถานศึกษา)</h2>
            <div class="card card-modern border-0">
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #f8fafc;">
                                <tr>
                                    <th class="text-muted fw-semibold py-3">ID</th>
                                    <th class="text-muted fw-semibold py-3">วันที่รับเงิน</th>
                                    <th class="text-muted fw-semibold py-3">รายละเอียด (ที่มา)</th>
                                    <th class="text-muted fw-semibold py-3">ประเภทเงินรายได้</th>
                                    <th class="text-muted fw-semibold py-3 text-end">จำนวนเงิน</th>
                                    <th class="text-muted fw-semibold py-3 text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($incomes as $inc): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo $inc['id']; ?></span></td>
                                    <td><?php echo date('d/m/Y', strtotime($inc['date_received'])); ?></td>
                                    <td class="fw-medium"><?php echo htmlspecialchars($inc['description']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo htmlspecialchars($inc['funding_name'] ?? 'ไม่ระบุ'); ?>
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-success">
                                        ฿<?php echo number_format($inc['amount'], 2); ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-warning me-1" 
                                                data-bs-toggle="modal" data-bs-target="#editIncomeModal<?php echo $inc['id']; ?>" title="แก้ไข">
                                            <i class="bi bi-pencil me-1"></i>แก้ไข
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" 
                                                data-bs-toggle="modal" data-bs-target="#deleteIncomeModal<?php echo $inc['id']; ?>" title="ลบ">
                                            <i class="bi bi-trash me-1"></i>ลบ
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($incomes)): ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state py-5 text-center">
                                            <i class="bi bi-inboxes text-muted fs-1 mb-3"></i>
                                            <h2 class="empty-state-title h6">ยังไม่มีรายการรับเงิน</h2>
                                            <p class="empty-state-desc text-muted">คลิกปุ่ม "เพิ่มรายรับ" เพื่อเริ่มบันทึกข้อมูลเงินรายได้</p>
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

    <!-- Add Modal -->
    <div class="modal fade" id="addIncomeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <p class="modal-title fw-bold text-dark h5" role="heading" aria-level="2"><i class="bi bi-plus-circle text-success me-2"></i> เพิ่มรายการรับเงิน</p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                </div>
                <form action="../../actions/finance/manage_income.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="action" value="add"><input type="hidden" name="receipt_token" value="<?= bin2hex(random_bytes(16)) ?>">
                    <div class="px-4 pt-3"><label class="form-label" for="incomeReference">เลขอ้างอิงใบรับเงิน</label><input class="form-control" id="incomeReference" placeholder="เช่น RC-2570-001" name="receipt_reference" maxlength="100" required><p class="form-text">เลขอ้างอิงต้องไม่ซ้ำในปีงบประมาณเดียวกัน รายรับนี้จะเข้ากองกลางงบรายได้ครั้งเดียว</p></div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">วันที่รับเงิน <span class="text-danger">*</span></label>
                            <input type="date" name="date_received" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">รายละเอียดที่มาของเงิน <span class="text-danger">*</span></label>
                            <input type="text" name="description" class="form-control" placeholder="เช่น ค่าเทอม, เงินบริจาค..." required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="numeric" name="amount" id="addIncomeAmount" class="form-control currency-input fw-bold text-success" placeholder="0" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ประเภทเงินรายได้</label>
                            <input type="text" class="form-control" value="งบรายได้สถานศึกษา" disabled>
                            <input type="hidden" name="funding_source_id" value="2">
                        </div>

                        <!-- Slip Preview -->
                        <div class="slip-preview bg-light p-3 rounded-3 border mt-3 d-none" id="addSlipPreview">
                            <div class="d-flex align-items-center mb-2 pb-2 border-bottom text-muted small fw-bold">
                                <i class="bi bi-receipt-cutoff me-1 text-primary"></i> สลิปจำลองยอดเงินคงเหลือ
                            </div>
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">ยอดคงเหลือเดิม:</span>
                                <span class="fw-bold text-dark" id="addSlipBalance">฿<?php echo number_format($total_all_balance, 2); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2 small pb-2 border-bottom">
                                <span class="text-muted">รับเข้ารอบนี้:</span>
                                <span class="fw-bold text-success" id="addSlipIncome">+฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold text-dark">ยอดเงินคงเหลือใหม่:</span>
                                <span class="fw-bold text-primary fs-5" id="addSlipNet">฿0.00</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-success px-4">บันทึกรายรับ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit & Delete Modals -->
    <?php foreach ($incomes as $inc): ?>
    <!-- Edit Modal -->
    <div class="modal fade" id="editIncomeModal<?php echo $inc['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <p class="modal-title fw-bold text-dark h5" role="heading" aria-level="2"><i class="bi bi-pencil-square text-primary me-2"></i> แก้ไขรายการรับเงิน (ID: <?php echo $inc['id']; ?>)</p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                </div>
                <form action="../../actions/finance/manage_income.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $inc['id']; ?>">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">วันที่รับเงิน <span class="text-danger">*</span></label>
                            <input type="date" name="date_received" class="form-control" value="<?php echo htmlspecialchars($inc['date_received']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">รายละเอียดที่มาของเงิน <span class="text-danger">*</span></label>
                            <input type="text" name="description" class="form-control" placeholder="เช่น ค่าธรรมเนียมการศึกษา" value="<?php echo htmlspecialchars($inc['description']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="numeric" name="amount" class="form-control currency-input" placeholder="เช่น 1,500.00" value="<?php echo number_format($inc['amount'], 0, '.', ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ประเภทเงินรายได้</label>
                            <input type="text" class="form-control" value="งบรายได้สถานศึกษา" disabled>
                            <input type="hidden" name="funding_source_id" value="2">
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary px-4">บันทึกการแก้ไข</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteIncomeModal<?php echo $inc['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <p class="modal-title fw-bold text-danger h5" role="heading" aria-level="2"><i class="bi bi-exclamation-triangle text-danger me-2"></i> ยืนยันการลบ</p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                </div>
                <form action="../../actions/finance/manage_income.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $inc['id']; ?>">
                    <div class="modal-body p-4 text-center">
                        <p class="mb-1">คุณแน่ใจหรือไม่ว่าต้องการลบรายการรับเงินนี้?</p>
                        <h2 class="text-dark fw-bold mb-0 h4">"<?php echo htmlspecialchars($inc['description']); ?>"</h2>
                        <p class="text-danger mt-2 fw-semibold">จำนวน ฿<?php echo number_format($inc['amount'], 2); ?></p>
                        <small class="text-muted">การกระทำนี้ไม่สามารถกู้คืนได้</small>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 justify-content-center">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-danger px-4">ลบรายการ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/currency-formatter.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Add Slip Preview Logic
            const addAmountInput = document.getElementById('addIncomeAmount');
            const addSlipPreview = document.getElementById('addSlipPreview');
            const addSlipIncome = document.getElementById('addSlipIncome');
            const addSlipNet = document.getElementById('addSlipNet');
            const currentBalance = <?php echo $total_all_balance; ?>;

            if (addAmountInput) {
                addAmountInput.addEventListener('input', function() {
                    const amount = parseFloat(this.value.replace(/,/g, '')) || 0;
                    if (amount > 0) {
                        const net = currentBalance + amount;
                        addSlipIncome.textContent = '+฿' + amount.toLocaleString('en-US');
                        addSlipNet.textContent = '฿' + net.toLocaleString('en-US');
                        addSlipPreview.classList.remove('d-none');
                    } else {
                        addSlipPreview.classList.add('d-none');
                    }
                });
            }

            <?php if ($message): ?>
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
            Toast.fire({
                icon: '<?php echo isset($_SESSION['error']) ? 'error' : 'success'; ?>',
                title: <?php echo json_encode($message, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>
