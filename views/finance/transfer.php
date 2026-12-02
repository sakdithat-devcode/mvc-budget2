<?php
// ไฟล์: views/finance/transfer.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
Auth::requireRole('finance');

$transactions = [];
$current_fy = $_SESSION['fiscal_year_id'] ?? 0;
$sql = "SELECT t.*, p.name as project_name, fs.name as funding_source_name 
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id 
        LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id 
        WHERE t.status = 'pending_finance' AND t.fiscal_year_id = $current_fy
        ORDER BY t.id DESC LIMIT 25";
$result = $conn->query($sql);
$transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$sql_fs = "SELECT * FROM funding_sources ORDER BY id ASC";
$res_fs = $conn->query($sql_fs);
$funding_sources = $res_fs ? $res_fs->fetch_all(MYSQLI_ASSOC) : [];

// คำนวณยอดเงินคงเหลือแต่ละกระเป๋า
$sql_incomes = "SELECT funding_source_id, SUM(amount) as total_received FROM incomes WHERE fiscal_year_id = $current_fy GROUP BY funding_source_id";
$res_inc = $conn->query($sql_incomes);
$incomes_data = [];
if($res_inc) { while($r = $res_inc->fetch_assoc()) { $incomes_data[$r['funding_source_id']] = $r['total_received']; } }

$sql_used = "SELECT actual_funding_source_id, SUM(CASE WHEN transaction_type <> 'purchase' AND is_finance_paid=1 AND status <> 'completed' THEN amount ELSE IFNULL(actual_amount, amount) END) as total_used FROM transactions WHERE actual_funding_source_id IS NOT NULL AND is_finance_paid = 1 AND is_deleted = 0 AND fiscal_year_id = $current_fy GROUP BY actual_funding_source_id";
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
$page_title = 'โอนเงินเบิกจ่าย';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โอนเงินเบิกจ่าย | งานการเงิน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
</head>
<body class="d-flex" data-page="finance_transfer">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <h1 class="mb-4 page-title">โอนเงินเบิกจ่าย</h1><p><a class="btn btn-primary" href="../shared/operations.php?owner=payable">จ่ายตรงและงานจัดซื้อใหม่ที่พร้อมจ่าย</a></p><p class="text-muted">ตารางด้านล่างเป็นเงินยืมและรายการเดิม</p>
            
            <!-- กล่องแสดงสถานะกระเป๋าเงิน -->
            <div class="row g-3 mb-4">
                <?php foreach ($funding_sources as $fs): 
                    if (!in_array($fs['id'], [1, 2])) continue;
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
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h2 class="h6">รอโอนเงิน</h2>
                            <p class="h3 financial-number"><?php echo count($transactions); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h2 class="h6">โอนแล้ว</h2>
                            <h3>
                                <?php
                                $sql_completed = "SELECT COUNT(*) as count FROM transactions WHERE status = 'completed' AND is_deleted = 0 AND fiscal_year_id = $current_fy";
                                $result_completed = $conn->query($sql_completed);
                                $completed_count = $result_completed ? $result_completed->fetch_assoc()['count'] : 0;
                                echo $completed_count;
                                ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div id="workflowTableContainer">
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead class="table-info">
                        <tr>
                            <th>ID</th>
                            <th>ประเภท</th>
                            <th>จำนวนเงิน</th>
                            <th>โครงการ / แหล่งเงิน</th>
                            <th>รายละเอียด</th>
                            <th>สถานะ</th>
                            <th>วันที่</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><span class="badge bg-light text-dark border">#<?php echo $t['id']; ?></span></td>
                            <td>
                                <?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?>
                            </td>
                            <td><strong class="text-primary fs-6">฿<?php echo number_format($t['actual_amount'] ?? $t['amount'], 2); ?></strong></td>
                            <td>
                                <?php if (!empty($t['project_name'])): ?>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($t['project_name']); ?></div>
                                    <?php if (!empty($t['funding_source_name'])): ?>
                                        <div class="mt-1"><?php echo BadgeHelper::getFundingSourceBadge($t['funding_source_name'], $t['actual_funding_source_id']); ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php echo BadgeHelper::getFundingSourceBadge($t['funding_source_name'] ?? 'เงินรายได้สถานศึกษา', $t['actual_funding_source_id'] ?? 2); ?>
                                <?php endif; ?>
                            </td>
                            <td><span class="text-muted small"><?php echo htmlspecialchars($t['remark'] ?: '-'); ?></span></td>
                            <td><span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>รอโอนเงิน</span></td>
                            <td><span class="text-muted small"><?php echo isset($t['created_at']) ? date('d/m/Y H:i', strtotime($t['created_at'])) : '-'; ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-success me-1 px-3" data-bs-toggle="modal" data-bs-target="#transferModal<?php echo $t['id']; ?>">
                                    <i class="bi bi-send-check me-1"></i> โอนเงิน
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmReject(<?php echo $t['id']; ?>)">
                                    <i class="bi bi-x-circle"></i> ตีกลับ
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($transactions)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">ไม่มีรายการรอโอนเงิน</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </div>
        </div>
    </div>
    
    <!-- Modals -->
    <?php foreach ($transactions as $t): 
        $transferAmount = $t['actual_amount'] ?? $t['amount'];
    ?>
    <div class="modal fade" id="transferModal<?php echo $t['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <div>
                        <p class="modal-title fw-bold text-dark h5" role="heading" aria-level="2"><i class="bi bi-send-check text-success me-2"></i> โอนเงินเบิกจ่าย (ID: #<?php echo $t['id']; ?>)</p>
                        <div class="mt-1"><?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                </div>
                <form action="../../actions/finance/transfer_money.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="transaction_id" value="<?php echo $t['id']; ?>">
                    <div class="modal-body p-4">
                        <div class="mb-3 text-center">
                            <p class="text-muted mb-1">ยอดเงินที่ต้องการโอน</p>
                            <p class="fw-bold text-dark h2 financial-number">฿<?php echo number_format($transferAmount, 2); ?></p>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">เลือกแหล่งเงินที่ต้องการตัดจ่าย <span class="text-danger">*</span></label>
                            <select name="funding_source_id" class="form-select fs-select" data-tx-id="<?php echo $t['id']; ?>" data-amount="<?php echo $transferAmount; ?>" required>
                                <option value="" selected>-- กรุณาเลือกกระเป๋าเงิน --</option>
                                <?php foreach ($funding_sources as $fs): 
                                    if(!in_array($fs['id'], [1, 2])) continue;
                                ?>
                                <option value="<?php echo $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Slip Preview -->
                        <div class="slip-preview bg-light p-3 rounded-3 border mt-3 d-none" id="slipPreview<?php echo $t['id']; ?>">
                            <div class="d-flex align-items-center mb-2 pb-2 border-bottom text-muted small fw-bold">
                                <i class="bi bi-receipt-cutoff me-1 text-primary"></i> สลิปจำลองการตัดงบ / ยอดเงินคงเหลือ
                            </div>
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">ยอดคงเหลือในกระเป๋า:</span>
                                <span class="fw-bold text-dark" id="slipBalance<?php echo $t['id']; ?>">฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2 small pb-2 border-bottom">
                                <span class="text-muted">หักโอนจ่ายรอบนี้:</span>
                                <span class="fw-bold text-danger">-฿<?php echo isset($t['amount']) ? number_format($t['amount'], 2) : '0.00'; ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold text-dark">ยอดเงินคงเหลือสุทธิ:</span>
                                <span class="fw-bold text-success fs-5" id="slipNet<?php echo $t['id']; ?>">฿0.00</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-success px-4" onclick="return confirm('ยืนยันการทำรายการด้วยแหล่งเงินที่เลือก?')">ยืนยันโอนเงิน</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
            </div>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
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
        
        const fsBalances = <?php echo json_encode($fs_balances); ?>;
        
        document.addEventListener('change', function(e) {
            if (e.target && e.target.classList.contains('fs-select')) {
                const select = e.target;
                const txId = select.getAttribute('data-tx-id');
                const txAmount = parseFloat(select.getAttribute('data-amount')) || 0;
                const slipPreview = document.getElementById('slipPreview' + txId);
                const slipBalance = document.getElementById('slipBalance' + txId);
                const slipNet = document.getElementById('slipNet' + txId);
                
                if (select.value && fsBalances[select.value] !== undefined) {
                    const balance = parseFloat(fsBalances[select.value]);
                    const net = balance - txAmount;
                    
                    slipBalance.textContent = '฿' + balance.toLocaleString('en-US');
                    slipNet.textContent = '฿' + net.toLocaleString('en-US');
                    
                    if (net < 0) {
                        slipNet.classList.remove('text-success');
                        slipNet.classList.add('text-danger');
                    } else {
                        slipNet.classList.remove('text-danger');
                        slipNet.classList.add('text-success');
                    }
                    
                    slipPreview.classList.remove('d-none');
                } else {
                    slipPreview.classList.add('d-none');
                }
            }
        });
    </script>
</body>
</html>
