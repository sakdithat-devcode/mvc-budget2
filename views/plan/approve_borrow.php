<?php
// ไฟล์: views/plan/approve_borrow.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

$page_title = 'อนุมัติเงินยืม';

$transactionCtrl = new TransactionController($conn);
$transactions = $transactionCtrl->getAllTransactions('plan');
// กรองเฉพาะรายการเงินยืมที่รอแผนอนุมัติ/ระบุโครงการ (status = pending_plan, project_id is null or type is borrow)
$borrows = array_filter($transactions, function($t) {
    // แสดงเฉพาะรายการ "ยืมเงินไปราชการ" ที่รอแผนอนุมัติ (pending_plan)
    return $t['transaction_type'] === 'borrow_trip' && $t['status'] === 'pending_plan';
});

$budgetCtrl = new BudgetController($conn);
$categories = $budgetCtrl->getAllCategories();
$projects = $budgetCtrl->getSpendingProjects();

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
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="d-flex" data-page="plan_borrow_trip">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="mb-1 fw-bold text-dark page-title">
                        <i class="bi bi-wallet2 text-primary me-2"></i> อนุมัติเงินยืม
                    </h1>
                    <p class="text-muted mb-0">เลือกโครงการและอนุมัติยอดเงินยืมที่การเงินส่งมา</p>
                </div>
            </div>
            
            <div class="alert bg-warning-subtle border-warning border-start border-4 shadow-sm mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-info-circle-fill fs-4 text-warning me-3"></i>
                    <div>
                        <h2 class="fw-bold text-warning-emphasis mb-1 h6">การอนุมัติเงินยืม</h2>
                        <span class="text-warning-emphasis small">เลือกโครงการที่ต้องการให้เบิกเงินยืม ระบบจะทำการ "จองงบ" ไว้ล่วงหน้า เมื่อกดยืนยัน เรื่องจะถูกส่งกลับไปให้การเงินเพื่อทำการจ่ายเงินยืมต่อไป</span>
                    </div>
                </div>
            </div>
            
            <div class="card card-enterprise overflow-hidden border-0">
                <div class="card-header bg-white border-0 p-4">
                    <h2 class="fw-bold text-dark mb-0 h5">รายการขอยืมเงินที่รอการอนุมัติ</h2>
                </div>
                
                <div id="workflowTableContainer">
                <div class="table-responsive">
                    <table class="table table-enterprise mb-0">
                        <thead style="background-color: #fef2f2;">
                            <tr>
                                <th class="text-primary fw-semibold ps-4">รายการ ID</th>
                                <th class="text-primary fw-semibold">รายละเอียด / ผู้ขอ</th>
                                <th class="text-primary fw-semibold">ประเภท</th>
                                <th class="text-primary fw-semibold">แหล่งเงิน</th>
                                <th class="text-primary fw-semibold text-end">ยอดเงินยืม</th>
                                <th class="text-primary fw-semibold text-center">สถานะ</th>
                                <th class="text-primary fw-semibold text-end pe-4">การกระทำ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($borrows as $t): 
                                $is_income = (strpos($t['funding_source_name'] ?? '', 'เงินรายได้') !== false || ($t['actual_funding_source_id'] ?? 0) == 2);
                                $fs_name = $t['funding_source_name'] ?? ($is_income ? 'เงินรายได้สถานศึกษา' : 'เงินอุดหนุน');
                            ?>
                            <tr>
                                <td class="ps-4"><span class="badge bg-light text-muted border px-2 py-1">#<?php echo htmlspecialchars($t['id']); ?></span></td>
                                <td class="fw-bold text-dark">
                                    <div class="small text-muted fw-normal mt-1"><i class="bi bi-journal-text me-1"></i><?php echo htmlspecialchars($t['remark']); ?></div>
                                </td>
                                <td>
                                    <?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?>
                                </td>
                                <td>
                                    <?php echo BadgeHelper::getFundingSourceBadge($fs_name, $t['actual_funding_source_id']); ?>
                                </td>
                                <td class="text-end text-primary fw-bold">
                                    ฿<?php echo number_format($t['amount'], 2); ?>
                                </td>
                                <td class="text-center">
                                    <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if ($is_income): ?>
                                        <button class="btn btn-success px-3 rounded-pill me-1" style="font-size: 0.85rem;" onclick="openApproveModal(<?php echo $t['id']; ?>, <?php echo $t['amount']; ?>, true, '<?php echo htmlspecialchars($fs_name, ENT_QUOTES); ?>')">
                                            <i class="bi bi-check-circle me-1"></i> อนุมัติเงินยืม
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-primary px-3 rounded-pill me-1" style="font-size: 0.85rem;" onclick="openApproveModal(<?php echo $t['id']; ?>, <?php echo $t['amount']; ?>, false, '<?php echo htmlspecialchars($fs_name, ENT_QUOTES); ?>')">
                                            <i class="bi bi-diagram-3 me-1"></i> เลือกโครงการและอนุมัติ
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-outline-danger px-3 rounded-pill" style="font-size: 0.85rem;" onclick="confirmReject(<?php echo $t['id']; ?>)">
                                        <i class="bi bi-x-circle me-1"></i> ตีกลับ
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($borrows)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="bi bi-check-circle-fill fs-1 d-block text-success mb-3 opacity-50"></i>
                                    <h2 class="fw-bold text-dark h6">ยอดเยี่ยม!</h2>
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
    </div>
    
    <!-- Modal อนุมัติเงินยืม -->
    <div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <p class="modal-title fw-bold h5" id="modalApproveTitle" role="heading" aria-level="2"><i class="bi bi-diagram-3 text-primary me-2"></i> เลือกโครงการและอนุมัติ</p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                </div>
                <form action="../../actions/plan/approve_borrow_action.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="transaction_id" id="approve_transaction_id">
                    <div class="modal-body p-4">
                        <div id="modalApproveAlert" class="alert alert-warning small mb-3">
                            <i class="bi bi-info-circle me-1"></i> เลือกโครงการที่ต้องการให้ยืมเงิน (งบจะถูกจองไว้ทันที)
                        </div>
                        
                        <div id="project_selection_section">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">หมวดหมู่ <span class="text-danger">*</span></label>
                                <select id="approve_category" class="form-select" onchange="filterApproveProjectsByCategory()">
                                    <option value="">-- เลือกหมวดหมู่ --</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">โครงการ <span class="text-danger">*</span></label>
                                <select name="project_id" id="approve_project" class="form-select" disabled>
                                    <option value="">-- กรุณาเลือกหมวดหมู่ก่อน --</option>
                                    <?php foreach ($projects as $p): 
                                        $rem = $p['allocated_amount'] - $p['actual_amount'];
                                    ?>
                                    <option value="<?php echo $p['id']; ?>" data-category="<?php echo $p['category_id']; ?>" data-rem="<?php echo $rem; ?>">
                                        <?php echo htmlspecialchars($p['name']); ?> (คงเหลือ: ฿<?php echo number_format($rem, 2); ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ยอดเงินยืม (บาท) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="numeric" name="amount" id="approve_amount" class="form-control fw-bold text-primary currency-input" required>
                        </div>
                        
                        <!-- Slip Preview -->
                        <div class="slip-preview bg-light p-3 rounded-3 border d-none" id="approveSlipPreview">
                            <div class="d-flex align-items-center mb-2 pb-2 border-bottom text-muted small fw-bold">
                                <i class="bi bi-receipt-cutoff me-1 text-primary"></i> สลิปจำลองการจองงบประมาณ
                            </div>
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">ยอดคงเหลือในโครงการ:</span>
                                <span class="fw-bold text-dark" id="slipBalance">฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2 small pb-2 border-bottom">
                                <span class="text-muted">หักจองงบยืมรอบนี้:</span>
                                <span class="fw-bold text-danger" id="slipDeduct">-฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold text-dark">ยอดคงเหลือสุทธิ:</span>
                                <span class="fw-bold text-success fs-5" id="slipNet">฿0.00</span>
                            </div>
                            <div class="text-danger small mt-2 d-none" id="slipWarning">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> ยอดเงินโครงการไม่เพียงพอสำหรับการยืมครั้งนี้
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" id="btnSubmitApprove" class="btn btn-primary px-4">ยืนยันการอนุมัติ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/currency-formatter.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function openApproveModal(id, amount, isIncome, fundingSourceName) {
            document.getElementById('approve_transaction_id').value = id;
            document.getElementById('approve_amount').value = amount;
            
            const titleEl = document.getElementById('modalApproveTitle');
            const alertEl = document.getElementById('modalApproveAlert');
            const projectSection = document.getElementById('project_selection_section');
            const catSelect = document.getElementById('approve_category');
            const projSelect = document.getElementById('approve_project');
            const submitBtn = document.getElementById('btnSubmitApprove');
            
            if (isIncome) {
                titleEl.innerHTML = '<i class="bi bi-check-circle text-success me-2"></i> อนุมัติเงินยืม (เงินรายได้สถานศึกษา)';
                alertEl.className = 'alert alert-success small mb-3';
                alertEl.innerHTML = '<i class="bi bi-info-circle-fill me-1"></i> <strong>แหล่งเงิน: เงินรายได้สถานศึกษา</strong><br>รายการนี้ใช้เงินรายได้สถานศึกษา ไม่จำเป็นต้องเลือกโครงการงบประมาณ ระบบจะอนุมัติและส่งให้การเงินจ่ายเงินยืมต่อไป';
                
                projectSection.classList.add('d-none');
                document.getElementById('approveSlipPreview').classList.add('d-none');
                
                catSelect.removeAttribute('required');
                projSelect.removeAttribute('required');
                projSelect.value = '';
                
                submitBtn.className = 'btn btn-success px-4';
                submitBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i> ยืนยันการอนุมัติ (เงินรายได้)';
            } else {
                titleEl.innerHTML = '<i class="bi bi-diagram-3 text-primary me-2"></i> เลือกโครงการและอนุมัติ';
                alertEl.className = 'alert alert-warning small mb-3';
                alertEl.innerHTML = '<i class="bi bi-info-circle-fill me-1"></i> <strong>แหล่งเงิน: ' + (fundingSourceName || 'เงินอุดหนุน') + '</strong><br>กรุณาเลือกโครงการที่ต้องการให้ยืมเงิน (งบจะถูกจองไว้ทันที)';
                
                projectSection.classList.remove('d-none');
                catSelect.setAttribute('required', 'required');
                projSelect.setAttribute('required', 'required');
                
                catSelect.value = '';
                filterApproveProjectsByCategory();
                
                submitBtn.className = 'btn btn-primary px-4';
                submitBtn.innerHTML = 'ยืนยันการอนุมัติ';
                updateSlipPreview();
            }
            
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
                    form.action = '../../actions/shared/reject_transaction.php';
                    
                    const idInput = document.createElement('input');
                    idInput.type = 'hidden';
                    idInput.name = 'transaction_id';
                    idInput.value = id;
                    
                    const reasonInput = document.createElement('input');
                    reasonInput.type = 'hidden';
                    reasonInput.name = 'rejection_reason';
                    reasonInput.value = result.value;
                    
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = 'csrf_token';
                    csrfInput.value = '<?php echo CSRF::generateToken(); ?>';
                    
                    form.appendChild(idInput);
                    form.appendChild(reasonInput);
                    form.appendChild(csrfInput);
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
            updateSlipPreview();
        }
        
        function updateSlipPreview() {
            const projSelect = document.getElementById('approve_project');
            const amountInput = document.getElementById('approve_amount');
            const slipPreview = document.getElementById('approveSlipPreview');
            const slipBalance = document.getElementById('slipBalance');
            const slipDeduct = document.getElementById('slipDeduct');
            const slipNet = document.getElementById('slipNet');
            const slipWarning = document.getElementById('slipWarning');
            const isIncome = document.getElementById('project_selection_section').classList.contains('d-none');
            
            if (isIncome) {
                slipPreview.classList.add('d-none');
                return;
            }

            const amount = parseFloat(amountInput.value.replace(/,/g, '')) || 0;
            
            if (amount === 0 && (!projSelect || !projSelect.value)) {
                slipPreview.classList.add('d-none');
                return;
            }
            
            slipPreview.classList.remove('d-none');
            slipDeduct.textContent = '-฿' + amount.toLocaleString('en-US');
            
            if (projSelect && projSelect.value) {
                const selectedOption = projSelect.options[projSelect.selectedIndex];
                const balance = parseFloat(selectedOption.getAttribute('data-rem')) || 0;
                const net = balance - amount;

                slipBalance.textContent = '฿' + balance.toLocaleString('en-US');
                slipNet.textContent = '฿' + net.toLocaleString('en-US');

                if (net < 0) {
                    slipNet.classList.remove('text-success', 'text-muted');
                    slipNet.classList.add('text-danger');
                    slipWarning.classList.remove('d-none');
                } else {
                    slipNet.classList.remove('text-danger', 'text-muted');
                    slipNet.classList.add('text-success');
                    slipWarning.classList.add('d-none');
                }
            } else {
                slipBalance.textContent = 'กรุณาเลือกโครงการ';
                slipNet.textContent = '-';
                slipNet.classList.remove('text-success', 'text-danger');
                slipNet.classList.add('text-muted');
                slipWarning.classList.add('d-none');
            }
        }
        
        document.getElementById('approve_project').addEventListener('change', updateSlipPreview);
        document.getElementById('approve_amount').addEventListener('input', updateSlipPreview);
        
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
