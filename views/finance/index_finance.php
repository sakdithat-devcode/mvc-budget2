<?php
// ไฟล์: views/finance/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('finance');
$page_title = 'โอนเงินและจ่ายเงิน';

$transactionCtrl = new TransactionController($conn);
$transactions = [];
$message = '';

try {
    $transactions = $transactionCtrl->getAllTransactions('finance') ?? [];
    
    // ดึงแหล่งเงินทั้งหมด
    $sql_fs = "SELECT * FROM funding_sources ORDER BY id ASC";
    $res_fs = $conn->query($sql_fs);
    $funding_sources = $res_fs ? $res_fs->fetch_all(MYSQLI_ASSOC) : [];
    
    // สรุปยอดจ่ายแยกตามแหล่งเงิน (ที่ดำเนินการแล้ว)
    $sql_fund_summary = "SELECT fs.id, fs.name, SUM(IFNULL(t.actual_amount, t.amount)) as total_used 
                         FROM transactions t 
                         JOIN funding_sources fs ON t.actual_funding_source_id = fs.id 
                         WHERE t.actual_funding_source_id IS NOT NULL 
                         GROUP BY fs.id";
    $res_summary = $conn->query($sql_fund_summary);
    $fund_summary = [];
    if($res_summary) {
        while($r = $res_summary->fetch_assoc()) {
            $fund_summary[$r['id']] = $r;
        }
    }

    // สรุปยอดรับเข้าแยกตามแหล่งเงิน
    $sql_incomes_total = "SELECT funding_source_id, SUM(amount) as total_received FROM incomes GROUP BY funding_source_id";
    $res_inc = $conn->query($sql_incomes_total);
    $incomes_summary = [];
    if($res_inc) {
        while($r = $res_inc->fetch_assoc()) {
            $incomes_summary[$r['funding_source_id']] = $r['total_received'];
        }
    }
    
    // ดึงยอดงบประมาณ (allocated_amount จากโครงการทั้งหมด) มาเป็นยอดรับของ งบประมาณ (ID=1)
    $sql_proj_total = "SELECT SUM(allocated_amount) as total_budget FROM projects";
    $res_proj = $conn->query($sql_proj_total);
    $total_plan_budget = $res_proj ? floatval($res_proj->fetch_assoc()['total_budget']) : 0;
    $incomes_summary[1] = $total_plan_budget;
    
    $display_funds = [];
    foreach($funding_sources as $fs) {
        $id = $fs['id'];
        $received = floatval($incomes_summary[$id] ?? 0);
        $used = floatval($fund_summary[$id]['total_used'] ?? 0);
        
        if ($received > 0 || $used > 0) {
            $display_funds[] = [
                'name' => $fs['name'],
                'received' => $received,
                'used' => $used,
                'balance' => $received - $used,
                'is_income_tracked' => in_array($id, [2, 4, 5]) // ID 2,4,5 are income types that we track
            ];
        }
    }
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
    <title>งานการเงิน | ระบบบริหารจัดการงบประมาณ</title>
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
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);">งานการเงิน - โอนเงินและจ่ายเงิน</h4>
            </div>
            
            <!-- Alerts handled by SweetAlert2 -->
            
            <div class="row mb-4 g-4">
                <div class="col-md-6">
                    <div class="card card-modern h-100 border-start border-4 border-warning">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">รายการรอดำเนินการ</h6>
                            <h3 class="text-dark fw-bold mb-0"><?php echo count(array_filter($transactions, function($t) { return $t['status'] === 'pending'; })); ?> <span class="fs-6 text-muted fw-normal">รายการ</span></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card card-modern h-100 border-start border-4 border-success">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">ทั้งหมด</h6>
                            <h3 class="text-dark fw-bold mb-0"><?php echo count($transactions); ?> <span class="fs-6 text-muted fw-normal">รายการ</span></h3>
                        </div>
                    </div>
                </div>
                
                <?php foreach ($display_funds as $fund): ?>
                <div class="col-md-3">
                    <div class="card card-modern h-100 border-start border-4 <?php echo $fund['balance'] < 0 ? 'border-danger' : 'border-info'; ?>">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold mb-3"><?php echo htmlspecialchars($fund['name']); ?></h6>
                            
                            <?php if($fund['is_income_tracked']): ?>
                                <div class="d-flex justify-content-between mb-1">
                                    <small class="text-success">ยอดรับ:</small>
                                    <small class="fw-bold">฿<?php echo number_format($fund['received'], 2); ?></small>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <small class="text-danger">ยอดจ่าย:</small>
                                    <small class="fw-bold">฿<?php echo number_format($fund['used'], 2); ?></small>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted fw-bold">คงเหลือ:</small>
                                    <h5 class="<?php echo $fund['balance'] < 0 ? 'text-danger' : 'text-primary'; ?> fw-bold mb-0">฿<?php echo number_format($fund['balance'], 2); ?></h5>
                                </div>
                            <?php else: ?>
                                <div class="d-flex justify-content-between align-items-center mt-4">
                                    <small class="text-muted fw-bold">ยอดเบิกจ่าย:</small>
                                    <h5 class="text-danger fw-bold mb-0">฿<?php echo number_format($fund['used'], 2); ?></h5>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="card card-modern">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-4" style="color: var(--text-dark);">รายการเงิน</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #f8fafc;">
                                <tr>
                                    <th class="text-muted fw-semibold">ID</th>
                                    <th class="text-muted fw-semibold">โครงการ</th>
                                    <th class="text-muted fw-semibold">จำนวนเงิน</th>
                                    <th class="text-muted fw-semibold">ประเภท</th>
                                    <th class="text-muted fw-semibold">สถานะ</th>
                                    <th class="text-muted fw-semibold">วันที่</th>
                                    <th class="text-muted fw-semibold text-end">การกระทำ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo htmlspecialchars($t['id']); ?></span></td>
                                    <td class="fw-medium"><?php echo htmlspecialchars($t['project_name'] ?? '-'); ?></td>
                                    <td class="text-success fw-semibold">฿<?php echo isset($t['actual_amount']) && $t['actual_amount'] > 0 ? number_format($t['actual_amount'], 2) : number_format($t['amount'], 2); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo htmlspecialchars($t['transaction_type'] === 'purchase' ? 'จัดซื้อ' : 'เงินยืม'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if($t['status'] === 'pending_finance'): ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3">
                                                <?php echo ucfirst($t['status']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">
                                                <?php echo ucfirst($t['status']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?></td>
                                    <td class="text-end">
                                        <?php if($t['status'] === 'pending_finance'): ?>
                                            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#transferModal<?php echo $t['id']; ?>">
                                                ดำเนินการ
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-secondary" disabled>ดำเนินการแล้ว</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <i class="bi bi-wallet2 empty-state-icon"></i>
                                            <h6 class="empty-state-title">ไม่มีรายการรอดำเนินการ</h6>
                                            <p class="empty-state-desc">ยังไม่มีการร้องขอโอนเงินหรือจ่ายเงินในขณะนี้</p>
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
    
    <!-- Modals -->
    <?php foreach ($transactions as $t): 
        if($t['status'] !== 'pending_finance') continue;
    ?>
    <div class="modal fade" id="transferModal<?php echo $t['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-send-check text-success me-2"></i> ดำเนินการจ่ายเงิน (ID: <?php echo $t['id']; ?>)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/finance/transfer_money.php" method="POST">
                    <input type="hidden" name="transaction_id" value="<?php echo $t['id']; ?>">
                    <div class="modal-body p-4">
                        <div class="mb-3 text-center">
                            <p class="text-muted mb-1">ยอดเงิน</p>
                            <h2 class="fw-bold text-dark">฿<?php echo isset($t['actual_amount']) && $t['actual_amount'] > 0 ? number_format($t['actual_amount'], 2) : number_format($t['amount'], 2); ?></h2>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">เลือกแหล่งเงินที่ต้องการตัดจ่าย <span class="text-danger">*</span></label>
                            <select name="funding_source_id" class="form-select" required>
                                <option value="">-- กรุณาเลือกกระเป๋าเงิน --</option>
                                <?php foreach ($funding_sources as $fs): ?>
                                <option value="<?php echo $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-success px-4" onclick="return confirm('ยืนยันการตัดเงินจากแหล่งที่เลือก?')">ยืนยันการจ่าย</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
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
