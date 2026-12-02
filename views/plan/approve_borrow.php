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
<body class="d-flex pilot-page" data-page="plan_borrow_trip">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <main class="content-wrapper production-pilot">
            <?php
            $pageDescription = 'ตรวจคำขอยืมเงินไปราชการก่อนส่งให้ฝ่ายการเงินจ่าย';
            $pageAction = null;
            include __DIR__ . '/../../layouts/components/pilot-header.php';
            ?>
            <aside class="pilot-info" aria-labelledby="borrowInfoTitle">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                <div>
                    <h2 id="borrowInfoTitle">การจองงบและจ่ายเงิน</h2>
                    <p>เมื่อรายการต้องระบุโครงการ ให้เลือกโครงการที่จะใช้จ่าย ระบบจะจองงบเมื่อยืนยัน แล้วส่งคำขอให้ฝ่ายการเงินจ่ายเงินยืม</p>
                </div>
            </aside>
            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= $messageType === 'error' ? 'danger' : 'success' ?>" role="<?= $messageType === 'error' ? 'alert' : 'status' ?>">
                    <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <section class="pilot-panel" aria-labelledby="borrowQueueTitle">
                <div class="pilot-panel-heading">
                    <h2 id="borrowQueueTitle">คำขอรออนุมัติ</h2>
                    <span class="pilot-count"><?= count($borrows) ?> รายการ</span>
                </div>
                <?php if ($borrows): ?>
                <div class="table-responsive">
                    <table class="table pilot-table pilot-borrow-table mb-0" role="table" aria-labelledby="borrowQueueTitle">
                        <thead role="rowgroup">
                            <tr role="row">
                                <th role="columnheader" scope="col" class="fw-semibold ps-4">รายการ ID</th>
                                <th role="columnheader" scope="col" class="fw-semibold">รายละเอียด / ผู้ขอ</th>
                                <th role="columnheader" scope="col" class="fw-semibold">ประเภท</th>
                                <th role="columnheader" scope="col" class="fw-semibold">แหล่งเงิน</th>
                                <th role="columnheader" scope="col" class="fw-semibold text-end">ยอดเงินยืม</th>
                                <th role="columnheader" scope="col" class="fw-semibold text-center">สถานะ</th>
                                <th role="columnheader" scope="col" class="fw-semibold text-end pe-4">การกระทำ</th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            <?php foreach ($borrows as $t): 
                                $is_income = (strpos($t['funding_source_name'] ?? '', 'เงินรายได้') !== false || ($t['actual_funding_source_id'] ?? 0) == 2);
                                $fs_name = $t['funding_source_name'] ?? ($is_income ? 'เงินรายได้สถานศึกษา' : 'เงินอุดหนุน');
                            ?>
                            <tr role="row">
                                <td role="cell" class="ps-4"><span class="badge bg-light text-muted border px-2 py-1">#<?php echo htmlspecialchars($t['id']); ?></span></td>
                                <td role="cell" class="fw-bold text-dark">
                                    <div class="small text-muted fw-normal mt-1"><i class="bi bi-journal-text me-1"></i><?php echo htmlspecialchars($t['remark']); ?></div>
                                </td>
                                <td role="cell">
                                    <?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?>
                                </td>
                                <td role="cell">
                                    <?php echo BadgeHelper::getFundingSourceBadge($fs_name, $t['actual_funding_source_id']); ?>
                                </td>
                                <td role="cell" class="text-end pilot-money">
                                    ฿<?php echo number_format($t['amount'], 2); ?>
                                </td>
                                <td role="cell" class="text-center">
                                    <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                </td>
                                <td role="cell" class="text-end pe-4 pilot-row-actions">
                                    <?php if ($is_income): ?>
                                        <button class="btn btn-primary" type="button" data-approve-id="<?= (int)$t['id'] ?>" data-approve-amount="<?= htmlspecialchars((string)$t['amount'], ENT_QUOTES, 'UTF-8') ?>" data-approve-income="true" data-approve-source="<?= htmlspecialchars($fs_name, ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="bi bi-check-circle me-1"></i> อนุมัติเงินยืม
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-primary" type="button" data-approve-id="<?= (int)$t['id'] ?>" data-approve-amount="<?= htmlspecialchars((string)$t['amount'], ENT_QUOTES, 'UTF-8') ?>" data-approve-income="false" data-approve-source="<?= htmlspecialchars($fs_name, ENT_QUOTES, 'UTF-8') ?>">
                                            <i class="bi bi-diagram-3 me-1"></i> เลือกโครงการและอนุมัติ
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-outline-danger" type="button" onclick="confirmReject(<?php echo $t['id']; ?>)">
                                        <i class="bi bi-x-circle me-1"></i> ตีกลับ
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else:
                    $emptyState = ['type'=>'pending','title'=>'ไม่มีคำขอยืมเงินรออนุมัติ','description'=>'ขณะนี้ไม่มีรายการที่ต้องดำเนินการ'];
                    include __DIR__ . '/../../layouts/components/pilot-empty.php';
                endif; ?>
            </section>
        </main>
    </div>
    
    <!-- Modal อนุมัติเงินยืม -->
    <div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <p class="modal-title fw-bold h5" id="modalApproveTitle" role="heading" aria-level="2"><i class="bi bi-diagram-3 text-primary me-2"></i> เลือกโครงการและอนุมัติ</p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                </div>
                <form action="../../actions/plan/approve_borrow_action.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="transaction_id" id="approve_transaction_id">
                    <div class="modal-body p-4">
                        <div id="modalApproveAlert" class="alert alert-info small mb-3">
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
        const approvalModal = document.getElementById('approveModal');
        let approvalTrigger;
        document.querySelectorAll('[data-approve-id]').forEach(button => {
            button.addEventListener('click', () => {
                approvalTrigger = button;
                const {approveId, approveAmount, approveIncome, approveSource} = button.dataset;
                openApproveModal(approveId, approveAmount, approveIncome === 'true', approveSource);
            });
        });
        approvalModal.addEventListener('hidden.bs.modal', () => approvalTrigger?.focus());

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
                alertEl.className = 'alert alert-info small mb-3';
                alertEl.textContent = 'แหล่งเงิน: ' + (fundingSourceName || 'เงินอุดหนุน') + ' · เลือกโครงการที่ต้องการให้ยืมเงิน ระบบจะจองงบเมื่อยืนยัน';
                
                projectSection.classList.remove('d-none');
                catSelect.setAttribute('required', 'required');
                projSelect.setAttribute('required', 'required');
                
                catSelect.value = '';
                filterApproveProjectsByCategory();
                
                submitBtn.className = 'btn btn-primary px-4';
                submitBtn.innerHTML = 'ยืนยันการอนุมัติ';
                updateSlipPreview();
            }
            
            bootstrap.Modal.getOrCreateInstance(approvalModal).show(approvalTrigger);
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
        });
    </script>
</body>
</html>
