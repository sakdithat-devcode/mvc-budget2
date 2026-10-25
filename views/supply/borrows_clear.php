<?php
// ไฟล์: views/supply/record_expense.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/CSRF.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
Auth::requireRole('supply');

$transactions = [];
$sql = "SELECT t.*, p.name as project_name, fs.name as funding_source_name 
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id
        LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
        WHERE t.current_assignee = 'supply' AND t.transaction_type IN ('borrow', 'borrow_project', 'borrow_trip')
        AND t.is_deleted=0 AND t.fiscal_year_id=" . (int)$_SESSION['fiscal_year_id'] . " ORDER BY t.id DESC";
$result = $conn->query($sql);
$transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$page_title = 'เคลียร์เงินยืม';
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
    <title>เคลียร์เงินยืม | งานพัสดุ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
</head>
<body class="d-flex bg-light" data-page="supply_borrow">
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
                        <i class="bi bi-wallet2 icon-gradient-primary me-2"></i> เคลียร์เงินยืม
                    </h2>
                    <p class="text-muted mb-0">บันทึกยอดเงินจริงพร้อมแนบร้านค้าที่ซื้อ เพื่อทำหลักฐานและส่งตัดงบ/คืนงบ</p>
                </div>
            </div>
            
            <div id="workflowTableContainer">
            <div class="card card-enterprise border-0 overflow-hidden mb-4">
                <div class="card-header bg-white border-0 p-4">
                    <h2 class="fw-bold text-dark mb-0 h5">รายการที่รอดำเนินการ (Pending Requests)</h2>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-enterprise mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>โครงการ / แหล่งเงิน</th>
                                <th>ประเภท</th>
                                <th>รายการ / หมายเหตุ</th>
                                <th class="text-end">ยอดตั้งไว้ (บาท)</th>
                                <th>สถานะ</th>
                                <th>วันที่ขอ</th>
                                <th class="text-center pe-4">การกระทำ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $modals_html = '';
                            foreach ($transactions as $t): 
                                $displayName = $t['project_name'] ?: ($t['funding_source_name'] ?? 'เงินรายได้สถานศึกษา');
                                $modals_html .= '
                                    <!-- Modal บันทึก -->
                                    <div class="modal fade" id="recordModal'.$t['id'].'" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered text-start">
                                            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                    <p class="modal-title fw-bold text-dark h5" role="heading" aria-level="2">
                                                        <i class="bi bi-wallet2 text-primary me-2"></i> เคลียร์เงินยืมและบันทึกจัดซื้อ
                                                    </p>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button>
                                                </div>
                                                <form action="../../actions/supply/complete_borrow.php" method="POST">
' . CSRF::generateTokenField() . '

                                                    <div class="modal-body p-4">
                                                        <input type="hidden" name="transaction_id" value="'.$t['id'].'">
                                                        <p class="text-muted mb-3">รหัสคำขอ: <strong>#'.$t['id'].'</strong><br>
                                                        โครงการ/แหล่งเงิน: <strong>'.htmlspecialchars($displayName).'</strong><br>
                                                        ยอดที่ขอไว้: <strong class="text-primary">'.number_format($t['amount'], 2).' บาท</strong></p>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label-enterprise">ร้านค้า/ผู้ขาย (Vendor) <span class="text-danger">*</span></label>
                                                            <input type="text" name="vendor_name" class="form-control form-control-enterprise" placeholder="ระบุชื่อร้านค้าที่จัดซื้อ" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label-enterprise">ยอดเงินที่จ่ายจริงตามบิล (บาท) <span class="text-danger">*</span></label>
                                                            <input type="text" inputmode="numeric" name="actual_amount" class="form-control form-control-enterprise currency-input clear-amount-input" data-id="'.$t['id'].'" data-amount="'.$t['amount'].'" value="'.number_format($t['amount'], 0, '.', '').'" required>
                                                            <small class="text-muted mt-1 d-block">หากมีเงินทอน ให้ใส่เฉพาะยอดที่จ่ายจริงตามบิลเท่านั้น</small>
                                                        </div>
                                                        
                                                        <!-- Slip Preview -->
                                                        <div class="slip-preview bg-light p-3 rounded-3 border mt-3 d-none" id="clearSlipPreview'.$t['id'].'">
                                                            <div class="d-flex align-items-center mb-2 pb-2 border-bottom text-muted small fw-bold">
                                                                <i class="bi bi-receipt-cutoff me-1 text-primary"></i> สลิปคำนวณเงินทอน
                                                            </div>
                                                            <div class="d-flex justify-content-between mb-2 small">
                                                                <span class="text-muted">ยอดที่ยืมไป:</span>
                                                                <span class="fw-bold text-dark">฿'.number_format($t['amount'], 2).'</span>
                                                            </div>
                                                            <div class="d-flex justify-content-between mb-2 small pb-2 border-bottom">
                                                                <span class="text-muted">จ่ายจริงตามบิล:</span>
                                                                <span class="fw-bold text-danger" id="clearSlipActual'.$t['id'].'">-฿0.00</span>
                                                            </div>
                                                            <div class="d-flex justify-content-between">
                                                                <span class="fw-bold text-dark">ยอดเงินทอน (ต้องส่งคืน):</span>
                                                                <span class="fw-bold text-success fs-5" id="clearSlipChange'.$t['id'].'">฿0.00</span>
                                                            </div>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label-enterprise">หมายเหตุเพิ่มเติม</label>
                                                            <textarea name="note" class="form-control form-control-enterprise" rows="2" placeholder="ใส่เลขที่ใบเสร็จ หรือข้อความเตือนความจำ"></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                                                        <button type="button" class="btn btn-light px-4" style="border-radius: 8px;" data-bs-dismiss="modal">ยกเลิก</button>
                                                        <button type="submit" class="btn btn-primary px-4" style="border-radius: 8px;">ส่งยอดให้งานแผน</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>';
                            ?>
                            <tr>
                                <td class="ps-4 text-muted">#<?php echo str_pad($t['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($displayName); ?></div>
                                </td>
                                <td>
                                    <?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?>
                                </td>
                                <td><?php echo htmlspecialchars($t['remark']); ?></td>
                                <td class="text-end fw-semibold">฿<?php echo number_format($t['amount'], 2); ?></td>
                                <td>
                                    <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?></td>
                                <td class="text-center pe-4">
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#recordModal<?php echo $t['id']; ?>">
                                        บันทึกยอดจริง
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                    ไม่มีรายการขอจัดซื้อที่รอดำเนินการ
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Modals -->
            <?php echo $modals_html ?? ''; ?>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/currency-formatter.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('input', function(e) {
            if (e.target && e.target.classList.contains('clear-amount-input')) {
                const input = e.target;
                const id = input.getAttribute('data-id');
                const borrowed = parseFloat(input.getAttribute('data-amount')) || 0;
                const actual = parseFloat(input.value.replace(/,/g, '')) || 0;
                const change = borrowed - actual;
                
                const preview = document.getElementById('clearSlipPreview' + id);
                const actualEl = document.getElementById('clearSlipActual' + id);
                const changeEl = document.getElementById('clearSlipChange' + id);
                
                if (actual >= 0) {
                    actualEl.textContent = '-฿' + actual.toLocaleString('en-US');
                    changeEl.textContent = '฿' + (change > 0 ? change : 0).toLocaleString('en-US');
                    
                    if (change < 0) {
                        changeEl.classList.remove('text-success');
                        changeEl.classList.add('text-danger');
                        changeEl.textContent = 'เกินงบ: -฿' + Math.abs(change).toLocaleString('en-US');
                    } else {
                        changeEl.classList.remove('text-danger');
                        changeEl.classList.add('text-success');
                    }
                    
                    preview.classList.remove('d-none');
                } else {
                    preview.classList.add('d-none');
                }
            }
        });
        
        document.addEventListener('DOMContentLoaded', function() {
            const amountInputs = document.querySelectorAll('.clear-amount-input');
            amountInputs.forEach(input => {
                if (input.value) {
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        });
    </script>
</body>
</html>
