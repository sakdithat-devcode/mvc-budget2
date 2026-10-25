<?php
// ไฟล์: views/plan/cut_budget.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('plan');

$page_title = 'ตัดงบประมาณ';

$transactionCtrl = new TransactionController($conn);
$transactions = $transactionCtrl->getAllTransactions('plan');
$transactions = array_filter($transactions, function($t) {
    return $t['transaction_type'] === 'purchase' && $t['status'] === 'pending_plan';
});

require_once __DIR__ . '/../../controllers/BudgetController.php';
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
    <title>ตัดงบประมาณ | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
</head>
<body class="d-flex" data-page="plan_cut_budget">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $messageType === 'error' ? 'danger' : ($messageType === 'success' ? 'success' : 'info') ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-<?= $messageType === 'error' ? 'exclamation-triangle-fill' : 'check-circle-fill' ?> fs-4 me-3"></i>
                        <div>
                            <h1 class="fw-bold mb-1 page-title"><?= $messageType === 'error' ? 'เกิดข้อผิดพลาด' : 'สำเร็จ' ?></h1>
                            <span><?= htmlspecialchars($message) ?></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1 fw-bold text-dark h4">
                        <i class="bi bi-scissors icon-gradient-danger me-2"></i> ตัดงบประมาณ
                    </h2>
                    <p class="text-muted mb-0">ตรวจสอบและอนุมัติการตัดงบสำหรับรายการจัดซื้อและยืมเงินโครงการ</p>
                </div>
            </div>
            
            <div class="alert bg-info-subtle border-info border-start border-4 shadow-sm mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-info-circle-fill fs-4 text-info me-3"></i>
                    <div>
                        <h2 class="fw-bold text-info mb-1 h6">การตัดงบ (อนุมัติยอดเบิกจ่าย)</h2>
                        <span class="text-info-emphasis small">การกระทำนี้คือการยืนยันอนุมัติยอดที่พัสดุเบิกจ่าย โดยระบบจะบันทึกยอดเข้าโครงการ (ถ้าเป็นเงินอุดหนุน) และส่งเรื่องต่อให้การเงินโอนเบิกจ่าย</span>
                    </div>
                </div>
            </div>
            
            <div class="card card-enterprise overflow-hidden border-0">
                <div class="card-header bg-white border-0 p-4">
                    <h2 class="fw-bold text-dark mb-0 h5">รายการเบิกจ่าย/โครงการ ที่สามารถตัดงบได้</h2>
                </div>
                
                <div id="workflowTableContainer">
                <div class="table-responsive">
                    <table class="table table-enterprise mb-0">
                        <thead style="background-color: #fef2f2;">
                            <tr>
                                <th class="text-danger fw-semibold ps-4">รายการ ID</th>
                                <th class="text-danger fw-semibold">โครงการ / รายการ</th>
                                <th class="text-danger fw-semibold">ประเภท</th>
                                <th class="text-danger fw-semibold">แหล่งเงิน</th>
                                <th class="text-danger fw-semibold text-end">ใช้จ่ายจริง</th>
                                <th class="text-danger fw-semibold text-center">สถานะ</th>
                                <th class="text-danger fw-semibold text-end pe-4">การกระทำ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $t): 
                                $is_income = (strpos($t['funding_source_name'] ?? '', 'เงินรายได้') !== false || ($t['actual_funding_source_id'] ?? 0) == 2);
                                $fs_name = $t['funding_source_name'] ?? ($is_income ? 'เงินรายได้สถานศึกษา' : 'เงินอุดหนุน');
                            ?>
                            <tr>
                                <td class="ps-4"><span class="badge bg-light text-muted border px-2 py-1">#<?php echo htmlspecialchars($t['id']); ?></span></td>
                                <td class="fw-bold text-dark">
                                    <?php if (empty($t['project_id'])): ?>
                                        <?php if ($is_income): ?>
                                            <span><?php echo htmlspecialchars($t['remark']); ?></span>
                                            <div class="small text-muted fw-normal mt-1"><i class="bi bi-info-circle me-1"></i>เงินรายได้สถานศึกษา (ไม่ต้องระบุโครงการ)</div>
                                        <?php else: ?>
                                            <span class="text-warning"><i class="bi bi-exclamation-triangle-fill me-1"></i> รอเลือกโครงการ (พัสดุ: <?php echo htmlspecialchars($t['remark']); ?>)</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($t['project_name']); ?>
                                        <div class="small text-muted fw-normal mt-1"><i class="bi bi-journal-text me-1"></i><?php echo htmlspecialchars($t['remark']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?>
                                </td>
                                <td>
                                    <?php echo BadgeHelper::getFundingSourceBadge($fs_name, $t['actual_funding_source_id']); ?>
                                </td>
                                <td class="text-end text-danger fw-bold">
                                    ฿<?php echo number_format($t['actual_amount'] ?? $t['amount'], 2); ?>
                                </td>
                                <td class="text-center">
                                    <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if (empty($t['project_id'])): ?>
                                        <?php if ($is_income): ?>
                                            <button class="btn btn-outline-success px-3 rounded-pill me-1" style="font-size: 0.85rem;" onclick="openAssignModal(<?php echo $t['id']; ?>, <?php echo $t['actual_amount'] ?? $t['amount']; ?>, true, '<?php echo htmlspecialchars($fs_name, ENT_QUOTES); ?>')">
                                                <i class="bi bi-check-circle me-1"></i> อนุมัติ/ตัดงบ (เงินรายได้)
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-outline-primary px-3 rounded-pill me-1" style="font-size: 0.85rem;" onclick="openAssignModal(<?php echo $t['id']; ?>, <?php echo $t['actual_amount'] ?? $t['amount']; ?>, false, '<?php echo htmlspecialchars($fs_name, ENT_QUOTES); ?>')">
                                                <i class="bi bi-diagram-3 me-1"></i> เลือกโครงการและตัดงบ
                                            </button>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <button class="btn btn-outline-info px-3 rounded-pill me-1" style="font-size: 0.85rem;" onclick="confirmCut(<?php echo $t['id']; ?>)">
                                            <i class="bi bi-scissors me-1"></i> ยืนยันตัดงบ
                                        </button>
                                    <?php endif; ?>
                                    <button class="btn btn-outline-danger px-3 rounded-pill" style="font-size: 0.85rem;" onclick="confirmReject(<?php echo $t['id']; ?>)">
                                        <i class="bi bi-x-circle me-1"></i> ตีกลับ
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="bi bi-check-circle-fill fs-1 d-block text-success mb-3 opacity-50"></i>
                                    <h2 class="fw-bold text-dark h6">ยอดเยี่ยม!</h2>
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
    </div>
    
    <!-- Modal เลือกโครงการตัดงบ -->
    <div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <p class="modal-title fw-bold h5" id="modalAssignTitle" role="heading" aria-level="2"><i class="bi bi-diagram-3 text-primary me-2"></i> เลือกโครงการและตัดงบ</p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                </div>
                <form action="../../actions/plan/assign_project.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="transaction_id" id="assign_transaction_id">
                    <div class="modal-body p-4">
                        <div id="modalAssignAlert" class="alert alert-warning small mb-3">
                            <i class="bi bi-info-circle me-1"></i> กรุณาเลือกโครงการที่ต้องการให้พัสดุเบิกจ่าย หากยอดเงินไม่ตรง สามารถแก้ไขได้
                        </div>
                        
                        <div id="assign_project_selection_section">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">หมวดหมู่ <span class="text-danger">*</span></label>
                                <select id="assign_category" class="form-select" onchange="filterProjectsByCategory()">
                                    <option value="">-- เลือกหมวดหมู่ --</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">โครงการ <span class="text-danger">*</span></label>
                                <select name="project_id" id="assign_project" class="form-select" onchange="updateCalculation()" disabled>
                                    <option value="">-- กรุณาเลือกหมวดหมู่ก่อน --</option>
                                    <?php foreach ($projects as $p): 
                                        $rem = $p['allocated_amount'] - $p['actual_amount'];
                                    ?>
                                    <option value="<?php echo $p['id']; ?>" data-category="<?php echo $p['category_id']; ?>" data-remaining="<?php echo $rem; ?>">
                                        <?php echo htmlspecialchars($p['name']); ?> (คงเหลือ: ฿<?php echo number_format($rem, 2); ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">จำนวนเงินที่ต้องตัดงบ (บาท) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="numeric" name="amount" id="assign_amount" class="form-control fw-bold text-danger currency-input" oninput="updateCalculation()" required>
                        </div>
                        
                        <!-- Slip Preview -->
                        <div class="slip-preview bg-light p-3 rounded-3 border mt-3 d-none" id="calc_block">
                            <div class="d-flex align-items-center mb-2 pb-2 border-bottom text-muted small fw-bold">
                                <i class="bi bi-receipt-cutoff me-1 text-primary"></i> สลิปจำลองการตัดงบ
                            </div>
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">ยอดคงเหลือในโครงการ:</span>
                                <span class="fw-bold text-dark" id="calc_rem">฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2 small pb-2 border-bottom">
                                <span class="text-muted">หักตัดงบรอบนี้:</span>
                                <span class="fw-bold text-danger" id="calc_deduct">-฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold text-dark">ยอดเงินคงเหลือสุทธิ:</span>
                                <span class="fw-bold text-success fs-5" id="calc_net">฿0.00</span>
                            </div>
                            <div class="text-danger small mt-2 d-none" id="calc_warning">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> ยอดเงินโครงการไม่เพียงพอสำหรับการตัดงบครั้งนี้
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" id="btnSubmitAssign" class="btn btn-primary px-4">ยืนยันการตัดงบ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/currency-formatter.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function openAssignModal(id, amount, isIncome, fundingSourceName) {
            document.getElementById('assign_transaction_id').value = id;
            document.getElementById('assign_amount').value = amount;
            
            const titleEl = document.getElementById('modalAssignTitle');
            const alertEl = document.getElementById('modalAssignAlert');
            const projectSection = document.getElementById('assign_project_selection_section');
            const catSelect = document.getElementById('assign_category');
            const projSelect = document.getElementById('assign_project');
            const submitBtn = document.getElementById('btnSubmitAssign');
            
            if (isIncome) {
                titleEl.innerHTML = '<i class="bi bi-check-circle text-success me-2"></i> อนุมัติ/ตัดงบ (เงินรายได้สถานศึกษา)';
                alertEl.className = 'alert alert-success small mb-3';
                alertEl.innerHTML = '<i class="bi bi-info-circle-fill me-1"></i> <strong>แหล่งเงิน: เงินรายได้สถานศึกษา</strong><br>รายการนี้ใช้เงินรายได้สถานศึกษา ไม่จำเป็นต้องเลือกโครงการงบประมาณ ระบบจะอนุมัติและส่งให้การเงินโอนเบิกจ่ายต่อไป';
                
                projectSection.classList.add('d-none');
                catSelect.removeAttribute('required');
                projSelect.removeAttribute('required');
                projSelect.value = '';
                
                submitBtn.className = 'btn btn-success px-4';
                submitBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i> ยืนยันอนุมัติ (เงินรายได้)';
            } else {
                titleEl.innerHTML = '<i class="bi bi-diagram-3 text-primary me-2"></i> เลือกโครงการและตัดงบ';
                alertEl.className = 'alert alert-warning small mb-3';
                alertEl.innerHTML = '<i class="bi bi-info-circle-fill me-1"></i> <strong>แหล่งเงิน: ' + (fundingSourceName || 'เงินอุดหนุน') + '</strong><br>กรุณาเลือกโครงการที่ต้องการให้พัสดุเบิกจ่าย หากยอดเงินไม่ตรง สามารถแก้ไขได้';
                
                projectSection.classList.remove('d-none');
                catSelect.setAttribute('required', 'required');
                projSelect.setAttribute('required', 'required');
                
                catSelect.value = '';
                filterProjectsByCategory();
                
                submitBtn.className = 'btn btn-primary px-4';
                submitBtn.innerHTML = 'ยืนยันการตัดงบ';
            }
            
            new bootstrap.Modal(document.getElementById('assignModal')).show();
        }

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
        
        function filterProjectsByCategory() {
            const catId = document.getElementById('assign_category').value;
            const projectSelect = document.getElementById('assign_project');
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
            updateCalculation();
        }
        
        function updateCalculation() {
            const select = document.getElementById('assign_project');
            const calcBlock = document.getElementById('calc_block');
            const amountInput = document.getElementById('assign_amount');
            
            const amount = parseFloat(amountInput.value.replace(/,/g, '')) || 0;
            
            if (amount === 0 && (!select || !select.value)) {
                if (calcBlock) calcBlock.classList.add('d-none');
                return;
            }
            
            if (calcBlock) calcBlock.classList.remove('d-none');
            
            const calcRem = document.getElementById('calc_rem');
            const calcDeduct = document.getElementById('calc_deduct');
            const calcNet = document.getElementById('calc_net');
            const calcWarning = document.getElementById('calc_warning');
            
            calcDeduct.innerText = '-฿' + amount.toLocaleString('en-US');
            
            if (select && select.value) {
                const option = select.options[select.selectedIndex];
                const remaining = parseFloat(option.getAttribute('data-remaining')) || 0;
                const net = remaining - amount;
                
                calcRem.innerText = '฿' + remaining.toLocaleString('en-US');
                calcNet.innerText = '฿' + net.toLocaleString('en-US');
                
                if (net < 0) {
                    calcNet.classList.remove('text-success', 'text-muted');
                    calcNet.classList.add('text-danger');
                    if (calcWarning) calcWarning.classList.remove('d-none');
                } else {
                    calcNet.classList.remove('text-danger', 'text-muted');
                    calcNet.classList.add('text-success');
                    if (calcWarning) calcWarning.classList.add('d-none');
                }
            } else {
                calcRem.innerText = 'กรุณาเลือกโครงการ';
                calcNet.innerText = '-';
                calcNet.classList.remove('text-success', 'text-danger');
                calcNet.classList.add('text-muted');
                if (calcWarning) calcWarning.classList.add('d-none');
            }
        }
        
        // Reset modal on open
        document.addEventListener('DOMContentLoaded', function() {
            const assignModal = document.getElementById('assignModal');
            if (assignModal) {
                assignModal.addEventListener('show.bs.modal', function () {
                    document.getElementById('assign_category').value = '';
                    filterProjectsByCategory();
                });
            }
            
        });
    </script>
</body>
</html>
