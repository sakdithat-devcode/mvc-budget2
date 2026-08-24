<?php
// ไฟล์: views/plan/approve_borrow.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

$page_title = 'อนุมัติเงินยืม';

$transactionCtrl = new TransactionController($conn);
$transactions = $transactionCtrl->getAllTransactions('plan');
// กรองเฉพาะรายการเงินยืมที่รอแผนอนุมัติ/ระบุโครงการ (status = pending_plan, project_id is null or type is borrow)
$borrows = array_filter($transactions, function($t) {
    return in_array($t['transaction_type'], ['borrow', 'borrow_project', 'borrow_trip']) && $t['status'] === 'pending_plan';
});

$budgetCtrl = new BudgetController($conn);
$categories = $budgetCtrl->getAllCategories();
$projects = $budgetCtrl->getAllProjects();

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
    <title>อนุมัติเงินยืม | งานแผน</title>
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
                        <i class="bi bi-wallet2 text-primary me-2"></i> อนุมัติเงินยืม
                    </h4>
                    <p class="text-muted mb-0">เลือกโครงการและอนุมัติยอดเงินยืมที่การเงินส่งมา</p>
                </div>
            </div>
            
            <div class="alert bg-warning-subtle border-warning border-start border-4 shadow-sm mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-info-circle-fill fs-4 text-warning me-3"></i>
                    <div>
                        <h6 class="fw-bold text-warning-emphasis mb-1">การอนุมัติเงินยืม</h6>
                        <span class="text-warning-emphasis small">เลือกโครงการที่ต้องการให้เบิกเงินยืม ระบบจะทำการ "จองงบ" ไว้ล่วงหน้า เมื่อกดยืนยัน เรื่องจะถูกส่งกลับไปให้การเงินเพื่อทำการจ่ายเงินยืมต่อไป</span>
                    </div>
                </div>
            </div>
            
            <div class="card card-enterprise overflow-hidden border-0">
                <div class="card-header bg-white border-0 p-4">
                    <h5 class="fw-bold text-dark mb-0">รายการขอยืมเงินที่รอการอนุมัติ</h5>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-enterprise mb-0">
                        <thead style="background-color: #fef2f2;">
                            <tr>
                                <th class="text-primary fw-semibold ps-4">รายการ ID</th>
                                <th class="text-primary fw-semibold">รายละเอียด / ผู้ขอ</th>
                                <th class="text-primary fw-semibold">ประเภท</th>
                                <th class="text-primary fw-semibold text-end">ยอดเงินยืม</th>
                                <th class="text-primary fw-semibold text-center">สถานะ</th>
                                <th class="text-primary fw-semibold text-end pe-4">การกระทำ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($borrows as $t): ?>
                            <tr>
                                <td class="ps-4"><span class="badge bg-light text-muted border px-2 py-1">#<?php echo htmlspecialchars($t['id']); ?></span></td>
                                <td class="fw-bold text-dark">
                                    <div class="small text-muted fw-normal mt-1"><i class="bi bi-journal-text me-1"></i><?php echo htmlspecialchars($t['remark']); ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-finance info">
                                        <?php echo htmlspecialchars($t['transaction_type'] === 'borrow_trip' ? 'ไปราชการ' : 'เงินยืมโครงการ'); ?>
                                    </span>
                                </td>
                                <td class="text-end text-primary fw-bold">
                                    ฿<?php echo number_format($t['amount'], 2); ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge-finance warning">
                                        รออนุมัติ
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-primary px-3 rounded-pill me-1" style="font-size: 0.85rem;" onclick="openApproveModal(<?php echo $t['id']; ?>, <?php echo $t['amount']; ?>)">
                                        <i class="bi bi-check-circle me-1"></i> เลือกโครงการและอนุมัติ
                                    </button>
                                    <button class="btn btn-outline-danger px-3 rounded-pill" style="font-size: 0.85rem;" onclick="confirmReject(<?php echo $t['id']; ?>)">
                                        <i class="bi bi-x-circle me-1"></i> ตีกลับ
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($borrows)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-check-circle-fill fs-1 d-block text-success mb-3 opacity-50"></i>
                                    <h6 class="fw-bold text-dark">ยอดเยี่ยม!</h6>
                                    <span class="small">ไม่มีรายการคำขอยืมเงินที่รออนุมัติในขณะนี้</span>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal อนุมัติเงินยืม -->
    <div class="modal fade" id="approveModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header border-0 bg-light">
                    <h5 class="modal-title fw-bold"><i class="bi bi-diagram-3 text-primary me-2"></i> เลือกโครงการและอนุมัติ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/approve_borrow_action.php" method="POST">
                    <input type="hidden" name="transaction_id" id="approve_transaction_id">
                    <div class="modal-body p-4">
                        <div class="alert alert-warning small">
                            <i class="bi bi-info-circle me-1"></i> เลือกโครงการที่ต้องการให้ยืมเงิน (งบจะถูกจองไว้ทันที)
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">หมวดหมู่ <span class="text-danger">*</span></label>
                            <select id="approve_category" class="form-select" onchange="filterApproveProjectsByCategory()" required>
                                <option value="">-- เลือกหมวดหมู่ --</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">โครงการ <span class="text-danger">*</span></label>
                            <select name="project_id" id="approve_project" class="form-select" required disabled>
                                <option value="">-- กรุณาเลือกหมวดหมู่ก่อน --</option>
                                <?php foreach ($projects as $p): 
                                    $rem = $p['allocated_amount'] - $p['actual_amount'];
                                ?>
                                <option value="<?php echo $p['id']; ?>" data-category="<?php echo $p['category_id']; ?>">
                                    <?php echo htmlspecialchars($p['name']); ?> (คงเหลือ: ฿<?php echo number_format($rem, 2); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ยอดเงินยืม (บาท) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" id="approve_amount" class="form-control fw-bold text-primary" step="0.01" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary px-4">ยืนยันการอนุมัติ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function openApproveModal(id, amount) {
            document.getElementById('approve_transaction_id').value = id;
            document.getElementById('approve_amount').value = amount;
            new bootstrap.Modal(document.getElementById('approveModal')).show();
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
                    form.action = '../../actions/plan/reject_transaction.php';
                    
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
        
        function filterApproveProjectsByCategory() {
            const catId = document.getElementById('approve_category').value;
            const projectSelect = document.getElementById('approve_project');
            const options = projectSelect.querySelectorAll('option[data-category]');
            
            projectSelect.value = '';
            
            if (catId === '') {
                projectSelect.disabled = true;
                projectSelect.options[0].text = '-- กรุณาเลือกหมวดหมู่ก่อน --';
                options.forEach(opt => opt.style.display = 'none');
            } else {
                projectSelect.disabled = false;
                projectSelect.options[0].text = '-- เลือกโครงการ --';
                options.forEach(opt => {
                    if (opt.getAttribute('data-category') === catId) {
                        opt.style.display = '';
                    } else {
                        opt.style.display = 'none';
                    }
                });
            }
        }
        
        // Reset modal on open
        document.addEventListener('DOMContentLoaded', function() {
            const approveModal = document.getElementById('approveModal');
            if (approveModal) {
                approveModal.addEventListener('show.bs.modal', function () {
                    document.getElementById('approve_category').value = '';
                    filterApproveProjectsByCategory();
                });
            }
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
