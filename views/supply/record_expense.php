<?php
// ไฟล์: views/supply/record_expense.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
Auth::requireRole('supply');

require_once __DIR__ . '/../../controllers/TransactionController.php';

$transactionCtrl = new TransactionController($conn);
$transactions = $transactionCtrl->getAllTransactions('supply');
$transactions = array_filter($transactions, function($t) {
    return in_array($t['transaction_type'], ['purchase', 'borrow_project']) && $t['status'] === 'pending_supply';
});

$page_title = 'บันทึกค่าใช้จ่ายจริง';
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
    <title>บันทึกค่าใช้จ่ายจริง | งานพัสดุ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
</head>
<body class="d-flex bg-light">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $messageType === 'error' ? 'danger' : ($messageType === 'success' ? 'success' : 'info') ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-<?= $messageType === 'error' ? 'exclamation-triangle-fill' : 'check-circle-fill' ?> fs-4 me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1"><?= $messageType === 'error' ? 'เกิดข้อผิดพลาด' : 'สำเร็จ' ?></h6>
                            <span><?= htmlspecialchars($message) ?></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-receipt icon-gradient-primary me-2"></i> บันทึกค่าใช้จ่ายจริง (จัดซื้อ/ยืมเงินโครงการ)
                    </h4>
                    <p class="text-muted mb-0">บันทึกยอดเงินจริงหลังจากดำเนินการจัดซื้อหรือเตรียมยืมเงินโครงการเสร็จสิ้น เพื่อส่งต่อให้แผน</p>
                </div>
            </div>
            
            <div class="card card-enterprise border-0 overflow-hidden mb-4">
                <div class="card-header bg-white border-0 p-4">
                    <h5 class="fw-bold text-dark mb-0">รายการรอดำเนินการ (Pending Requests)</h5>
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
                                $displayName = $t['project_name'] ?: ($t['funding_source_name'] ?? 'ยืมเงินโครงการ');
                                $modals_html .= '
                                    <!-- Modal บันทึก -->
                                    <div class="modal fade" id="recordModal'.$t['id'].'" tabindex="-1">
                                        <div class="modal-dialog modal-dialog-centered text-start">
                                            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                    <h5 class="modal-title fw-bold text-dark">
                                                        <i class="bi bi-receipt text-primary me-2"></i> บันทึกค่าใช้จ่ายจริง
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="../../actions/supply/complete_purchase.php" method="POST">
                                                    <div class="modal-body p-4">
                                                        <input type="hidden" name="transaction_id" value="'.$t['id'].'">
                                                        <p class="text-muted mb-3">รหัสคำขอ: <strong>#'.$t['id'].'</strong><br>
                                                        โครงการ/แหล่งเงิน: <strong>'.htmlspecialchars($displayName).'</strong><br>
                                                        ยอดที่ขอไว้: <strong class="text-primary">'.number_format($t['amount'], 2).' บาท</strong></p>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label-enterprise">ยอดเงินที่จ่ายจริง (บาท)</label>
                                                            <input type="number" name="actual_amount" class="form-control form-control-enterprise" step="0.01" value="'.$t['amount'].'" required>
                                                            <small class="text-muted mt-1 d-block">ระบบดึงยอดที่ขอไว้มาเป็นค่าเริ่มต้น หากจ่ายจริงน้อยกว่าให้แก้ไขได้เลย</small>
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
                                $modals_html .= '
                                    <!-- Modal แก้ไข -->
                                    <div class="modal fade" id="editModal'.$t['id'].'" tabindex="-1">
                                        <div class="modal-dialog modal-dialog-centered text-start">
                                            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                                                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                    <h5 class="modal-title fw-bold text-dark">
                                                        <i class="bi bi-pencil-square text-warning me-2"></i> แก้ไขคำขอจัดซื้อ
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="../../actions/supply/edit_purchase.php" method="POST">
                                                    <div class="modal-body p-4">
                                                        <input type="hidden" name="transaction_id" value="'.$t['id'].'">
                                                        <p class="text-muted mb-3">รหัสคำขอ: <strong>#'.$t['id'].'</strong></p>
                                                        
                                                        <div class="mb-3">
                                                            <label class="form-label-enterprise">รายการที่ต้องการซื้อ / หมายเหตุ</label>
                                                            <textarea name="remark" class="form-control form-control-enterprise" rows="3" required>'.htmlspecialchars($t['remark']).'</textarea>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label-enterprise">ยอดเงินที่ตั้งไว้ (บาท)</label>
                                                            <input type="number" name="amount" class="form-control form-control-enterprise" step="0.01" value="'.$t['amount'].'" required>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                                                        <button type="button" class="btn btn-light px-4" style="border-radius: 8px;" data-bs-dismiss="modal">ยกเลิก</button>
                                                        <button type="submit" class="btn btn-warning px-4" style="border-radius: 8px;">บันทึกการแก้ไข</button>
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
                                <td><?php echo nl2br(htmlspecialchars($t['remark'])); ?></td>
                                <td class="text-end fw-semibold">฿<?php echo number_format($t['amount'], 2); ?></td>
                                <td>
                                    <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($t['created_at'])); ?></td>
                                <td class="text-center pe-4 d-flex gap-2 justify-content-center">
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $t['id']; ?>" title="แก้ไขคำขอ">
                                        <i class="bi bi-pencil-square me-1"></i>แก้ไขคำขอ
                                    </button>
                                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#recordModal<?php echo $t['id']; ?>">
                                        <i class="bi bi-check2-square me-1"></i>บันทึกยอดจริง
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
        </div>
    </div>
    
    <!-- Modals (Moved outside of table to fix layout flickering) -->
    <?php echo $modals_html ?? ''; ?>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            
        });
    </script>
</body>
</html>
