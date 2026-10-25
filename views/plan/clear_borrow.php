<?php
// ไฟล์: views/plan/clear_borrow.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
require_once __DIR__ . '/../../helpers/CSRF.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

$page_title = 'เคลียร์เงินยืม (คืนงบ)';

$transactionCtrl = new TransactionController($conn);
$budgetCtrl = new BudgetController($conn);
$categories = $budgetCtrl->getAllCategories();
$projects = $budgetCtrl->getSpendingProjects();
$transactions = $transactionCtrl->getAllTransactions('plan');
// กรองเฉพาะรายการเงินยืมที่พัสดุส่งมา (รวมที่ยังเป็น pending_plan และ pending_plan_clear)
$borrows = array_filter($transactions, function($t) {
    if ($t['transaction_type'] === 'borrow_trip') {
        return $t['status'] === 'pending_plan_clear'; // สำหรับยืมไปราชการ แสดงเฉพาะตอนเคลียร์
    }
    return in_array($t['transaction_type'], ['borrow', 'borrow_project']) 
        && in_array($t['status'], ['pending_plan', 'pending_plan_clear']);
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
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="d-flex" data-page="plan_clear_borrow">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="mb-1 fw-bold text-dark page-title">
                        <i class="bi bi-arrow-counterclockwise text-success me-2"></i> เคลียร์เงินยืม (คืนงบ)
                    </h1>
                    <p class="text-muted mb-0">ยืนยันการคืนเงินส่วนต่าง (เงินทอน) กลับเข้าโครงการ</p>
                </div>
            </div>
            
            <div class="alert bg-success-subtle border-success border-start border-4 shadow-sm mb-4" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill fs-4 text-success me-3"></i>
                    <div>
                        <h2 class="fw-bold text-success-emphasis mb-1 h6">การคืนงบประมาณ</h2>
                        <span class="text-success-emphasis small">รายการเหล่านี้คือเงินยืมที่พัสดุลงยอดจ่ายจริงตามบิลแล้ว หากมียอดคงเหลือ (เงินทอน) ระบบจะคืนเงินกลับเข้าโครงการโดยอัตโนมัติเมื่อท่านกดยืนยันเคลียร์เงินยืม</span>
                    </div>
                </div>
            </div>
            
            <div class="card card-enterprise overflow-hidden border-0">
                <div class="card-header bg-white border-0 p-4">
                    <h2 class="fw-bold text-dark mb-0 h5">รายการรอเคลียร์เงินยืม</h2>
                </div>
                
                <div id="workflowTableContainer">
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
                                    <?php if (empty($t['project_id']) && !$is_income): ?>
                                        <button class="btn btn-primary px-3 rounded-pill" onclick="openAssignModal(<?php echo $t['id']; ?>, <?php echo $t['actual_amount'] ?? $t['amount']; ?>, '<?php echo htmlspecialchars($fs_name, ENT_QUOTES); ?>')">
                                            <i class="bi bi-diagram-3 me-1"></i> เลือกโครงการและเคลียร์
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-success px-3 rounded-pill" onclick="confirmClear(<?php echo $t['id']; ?>)">
                                            <i class="bi bi-check2-all me-1"></i> ยืนยันเคลียร์เงินยืม
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($borrows)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="bi bi-check-circle-fill fs-1 d-block text-success mb-3 opacity-50"></i>
                                    <h2 class="fw-bold text-dark h6">ไม่มีรายการค้างเคลียร์</h2>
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
                    <p class="modal-title fw-bold h5" id="modalAssignTitle" role="heading" aria-level="2"><i class="bi bi-diagram-3 text-primary me-2"></i> เลือกโครงการที่ใช้เงินยืมและเคลียร์บิล</p>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                </div>
                <form action="../../actions/plan/clear_borrow_action.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo CSRF::generateToken(); ?>">
                    <input type="hidden" name="transaction_id" id="assign_transaction_id">
                    <div class="modal-body p-4">
                        <div id="modalAssignAlert" class="alert alert-warning small mb-3">
                            <i class="bi bi-info-circle me-1"></i> กรุณาเลือกโครงการเพื่อให้ระบบตัดงบประมาณจากการใช้เงินยืมนี้
                        </div>
                        
                        <div id="assign_project_selection_section">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">หมวดหมู่ <span class="text-danger">*</span></label>
                                <select id="assign_category" class="form-select" onchange="filterProjectsByCategory()" required>
                                    <option value="">-- เลือกหมวดหมู่ --</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">โครงการ <span class="text-danger">*</span></label>
                                <select name="project_id" id="assign_project" class="form-select" onchange="updateCalculation()" disabled required>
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
                        
                        <!-- Calculation Block -->
                        <div class="card bg-light border-0 mt-3 p-3 rounded-3" id="calc_block" style="display: none;">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">ยอดคงเหลือในโครงการ:</span>
                                <span class="fw-bold text-dark" id="calc_rem">฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">หักจ่ายเงินยืมรอบนี้:</span>
                                <span class="fw-bold text-danger" id="calc_deduct">-฿0.00</span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark">ยอดคงเหลือสุทธิ:</span>
                                <span class="fw-bold text-success fs-5" id="calc_net">฿0.00</span>
                            </div>
                        </div>
                        <input type="hidden" id="assign_amount_val" value="0">
                        
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                        <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" id="btnSubmitAssign" class="btn btn-primary px-4">ยืนยันเคลียร์เงินยืม</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmClear(id) {
            Swal.fire({
                title: 'ยืนยันการเคลียร์เงินยืม?',
                text: "ยอดเงินทอน (ถ้ามี) จะถูกคืนกลับเข้าโครงการทันที (หากเป็นยืมเงินโครงการ ระบบจะทำการตัดงบตามยอดที่ใช้จ่ายจริง)",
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

        function openAssignModal(id, amount, fundingSourceName) {
            document.getElementById('assign_transaction_id').value = id;
            document.getElementById('assign_amount_val').value = amount;
            
            const alertEl = document.getElementById('modalAssignAlert');
            alertEl.innerHTML = '<i class="bi bi-info-circle-fill me-1"></i> <strong>แหล่งเงิน: ' + (fundingSourceName || 'เงินอุดหนุน') + '</strong><br>กรุณาเลือกโครงการที่ต้องการตัดงบประมาณสำหรับการยืมเงินครั้งนี้';
            
            document.getElementById('assign_category').value = '';
            filterProjectsByCategory();
            
            new bootstrap.Modal(document.getElementById('assignModal')).show();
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
            
            if (!select.value) {
                calcBlock.style.display = 'none';
                return;
            }
            
            const option = select.options[select.selectedIndex];
            const remaining = parseFloat(option.getAttribute('data-remaining')) || 0;
            const deduct = parseFloat(document.getElementById('assign_amount_val').value.replace(/,/g, '')) || 0;
            const net = remaining - deduct;
            
            document.getElementById('calc_rem').innerText = '฿' + remaining.toLocaleString('en-US');
            document.getElementById('calc_deduct').innerText = '-฿' + deduct.toLocaleString('en-US');
            
            const netEl = document.getElementById('calc_net');
            netEl.innerText = '฿' + net.toLocaleString('en-US');
            
            if (net < 0) {
                netEl.className = 'fw-bold text-danger fs-5';
            } else {
                netEl.className = 'fw-bold text-success fs-5';
            }
            
            calcBlock.style.display = 'block';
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
