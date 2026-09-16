<?php
// ไฟล์: views/supply/purchases.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
Auth::requireRole('supply');
$page_title = 'ขอจัดซื้อจัดจ้าง';

require_once __DIR__ . '/../../controllers/TransactionController.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

$transactionCtrl = new TransactionController($conn);
$budgetCtrl = new BudgetController($conn);

// ดึงรายการ transactions ที่ยังไม่เสร็จสิ้น (Active / In-progress)
$all_transactions = $transactionCtrl->getAllTransactionsByTypes(['purchase']);
$active_transactions = array_filter($all_transactions, function($t) {
    return $t['status'] !== 'completed' && $t['status'] !== 'rejected';
});

// ดึงโครงการทั้งหมดที่ active
$projects = $budgetCtrl->getAllProjects('active');

// Session messages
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
    <title>ขอจัดซื้อจัดจ้าง | งานพัสดุ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex bg-light" data-page="supply_purchase">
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
                        <i class="bi bi-cart-plus icon-gradient-primary me-2"></i> ขอจัดซื้อจัดจ้าง (งานพัสดุ)
                    </h4>
                    <p class="text-muted mb-0">สร้างรายการขอจัดซื้อใหม่ และตรวจสอบงบประมาณคงเหลือรายโครงการ</p>
                </div>
                <button class="btn btn-primary shadow-sm px-4 py-2" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#addPurchaseModal">
                    <i class="bi bi-plus-lg me-1"></i> เพิ่มรายการจัดซื้อ
                </button>
            </div>

            <!-- สถานะงบประมาณรายโครงการ -->
            <div class="card card-enterprise border-0 mb-4 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="card-title text-dark fw-bold mb-0">
                        <i class="bi bi-pie-chart text-primary me-2"></i> สถานะงบประมาณคงเหลือรายโครงการ
                    </h5>
                    <span class="text-muted small">ตรวจสอบยอดคงเหลือก่อนเปิดคำขอจัดซื้อ</span>
                </div>
                <div class="card-body px-4 py-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ชื่อโครงการ</th>
                                    <th class="text-end">งบที่ได้รับ (บาท)</th>
                                    <th class="text-end">ใช้ไปแล้ว (บาท)</th>
                                    <th class="text-end">คงเหลือ (บาท)</th>
                                    <th>สถานะงบ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($projects as $p): 
                                    $alloc = $p['allocated_amount'] ?? 0;
                                    $act = $p['actual_amount'] ?? 0;
                                    $rem = $alloc - $act;
                                    $percent = $alloc > 0 ? ($act / $alloc) * 100 : 0;
                                    $color = 'success';
                                    if ($percent >= 90) $color = 'danger';
                                    elseif ($percent >= 60) $color = 'warning';
                                ?>
                                <tr>
                                    <td><i class="bi bi-folder2 me-2 text-primary"></i><span class="fw-semibold text-dark"><?php echo htmlspecialchars($p['name']); ?></span></td>
                                    <td class="text-end fw-semibold">฿<?php echo number_format($alloc, 0); ?></td>
                                    <td class="text-end text-danger">฿<?php echo number_format($act, 0); ?></td>
                                    <td class="text-end text-<?php echo $color; ?> fw-bold">฿<?php echo number_format($rem, 0); ?></td>
                                    <td style="width: 160px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <?php 
                                                    $hex = '#198754';
                                                    if ($color == 'danger') $hex = '#dc3545';
                                                    if ($color == 'warning') $hex = '#ffc107';
                                                ?>
                                                <div class="progress-bar bg-<?php echo $color; ?>" role="progressbar" style="height: 100%; width: <?php echo number_format(min(100, $percent), 2, '.', ''); ?>%; background-color: <?php echo $hex; ?> !important;" aria-valuenow="<?php echo number_format($percent, 0); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                            <span class="small text-muted" style="font-size: 0.75rem;"><?php echo number_format($percent, 0); ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- รายการจัดซื้อที่กำลังดำเนินการ -->
            <div class="card card-enterprise border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="card-title text-dark fw-bold mb-0">
                        <i class="bi bi-hourglass-split text-warning me-2"></i> รายการจัดซื้อที่กำลังดำเนินการ (Active Requests)
                    </h5>
                    <a href="purchase_history.php" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                        <i class="bi bi-clock-history me-1"></i> ดูประวัติทั้งหมด
                    </a>
                </div>
                <div id="workflowTableContainer">
                <div class="card-body px-4 py-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>เลขที่</th>
                                    <th>ประเภท</th>
                                    <th>โครงการ / แหล่งเงิน</th>
                                    <th>รายการ</th>
                                    <th>ผู้สร้าง</th>
                                    <th class="text-end">ยอดขอ (บาท)</th>
                                    <th class="text-end">ยอดจริง (บาท)</th>
                                    <th>วันที่</th>
                                    <th class="text-center">สถานะ</th>
                                    <th class="text-center">การกระทำ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($active_transactions as $t): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark border">#<?php echo str_pad($t['id'], 4, '0', STR_PAD_LEFT); ?></span></td>
                                    <td>
                                        <?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?>
                                    </td>
                                    <td class="fw-medium">
                                        <?php echo htmlspecialchars($t['project_name'] ?: ($t['funding_source_name'] ?? '-')); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($t['remark'] ?: '-'); ?></td>
                                    <td class="text-muted"><?php echo htmlspecialchars($t['creator_name'] ?? '-'); ?></td>
                                    <td class="text-end fw-semibold">฿<?php echo number_format($t['amount'], 0); ?></td>
                                    <td class="text-end fw-bold text-success">
                                        <?php echo isset($t['actual_amount']) && $t['actual_amount'] > 0 ? '฿'.number_format($t['actual_amount'], 0) : '-'; ?>
                                    </td>
                                    <td class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($t['updated_at'] ?? $t['created_at'])); ?></td>
                                    <td class="text-center">
                                        <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($t['status'] === 'pending_supply'): ?>
                                            <form action="../../actions/supply/forward_to_plan.php" method="POST" class="d-inline">
                                                <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>
                                                <input type="hidden" name="transaction_id" value="<?php echo $t['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                                                    <i class="bi bi-send me-1"></i> ส่งให้แผน
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($active_transactions)): ?>
                                <tr><td colspan="10" class="text-center text-muted py-4">
                                    <i class="bi bi-check2-circle fs-2 d-block mb-2 text-success opacity-75"></i>
                                    ไม่มีรายการจัดซื้อที่ค้างดำเนินการในขณะนี้
                                </td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
require_once __DIR__ . '/../../controllers/BudgetController.php';

$transactionCtrl = new TransactionController($conn);
$budgetCtrl = new BudgetController($conn);

// ดึงรายการ transactions ที่ยังไม่เสร็จสิ้น (Active / In-progress)
$all_transactions = $transactionCtrl->getAllTransactionsByTypes(['purchase']);
$active_transactions = array_filter($all_transactions, function($t) {
    return $t['status'] !== 'completed' && $t['status'] !== 'rejected';
});

// ดึงโครงการทั้งหมดที่ active
$projects = $budgetCtrl->getAllProjects('active');

// Session messages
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
    <title>ขอจัดซื้อจัดจ้าง | งานพัสดุ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex bg-light" data-page="supply_purchase">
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
                        <i class="bi bi-cart-plus icon-gradient-primary me-2"></i> ขอจัดซื้อจัดจ้าง (งานพัสดุ)
                    </h4>
                    <p class="text-muted mb-0">สร้างรายการขอจัดซื้อใหม่ และตรวจสอบงบประมาณคงเหลือรายโครงการ</p>
                </div>
                <button class="btn btn-primary shadow-sm px-4 py-2" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#addPurchaseModal">
                    <i class="bi bi-plus-lg me-1"></i> เพิ่มรายการจัดซื้อ
                </button>
            </div>

            <!-- สถานะงบประมาณรายโครงการ -->
            <div class="card card-enterprise border-0 mb-4 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="card-title text-dark fw-bold mb-0">
                        <i class="bi bi-pie-chart text-primary me-2"></i> สถานะงบประมาณคงเหลือรายโครงการ
                    </h5>
                    <span class="text-muted small">ตรวจสอบยอดคงเหลือก่อนเปิดคำขอจัดซื้อ</span>
                </div>
                <div class="card-body px-4 py-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ชื่อโครงการ</th>
                                    <th class="text-end">งบที่ได้รับ (บาท)</th>
                                    <th class="text-end">ใช้ไปแล้ว (บาท)</th>
                                    <th class="text-end">คงเหลือ (บาท)</th>
                                    <th>สถานะงบ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($projects as $p): 
                                    $alloc = $p['allocated_amount'] ?? 0;
                                    $act = $p['actual_amount'] ?? 0;
                                    $rem = $alloc - $act;
                                    $percent = $alloc > 0 ? ($act / $alloc) * 100 : 0;
                                    $color = 'success';
                                    if ($percent >= 90) $color = 'danger';
                                    elseif ($percent >= 60) $color = 'warning';
                                ?>
                                <tr>
                                    <td><i class="bi bi-folder2 me-2 text-primary"></i><span class="fw-semibold text-dark"><?php echo htmlspecialchars($p['name']); ?></span></td>
                                    <td class="text-end fw-semibold">฿<?php echo number_format($alloc, 0); ?></td>
                                    <td class="text-end text-danger">฿<?php echo number_format($act, 0); ?></td>
                                    <td class="text-end text-<?php echo $color; ?> fw-bold">฿<?php echo number_format($rem, 0); ?></td>
                                    <td style="width: 160px;">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 6px;">
                                                <?php 
                                                    $hex = '#198754';
                                                    if ($color == 'danger') $hex = '#dc3545';
                                                    if ($color == 'warning') $hex = '#ffc107';
                                                ?>
                                                <div class="progress-bar bg-<?php echo $color; ?>" role="progressbar" style="height: 100%; width: <?php echo number_format(min(100, $percent), 2, '.', ''); ?>%; background-color: <?php echo $hex; ?> !important;" aria-valuenow="<?php echo number_format($percent, 0); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                            <span class="small text-muted" style="font-size: 0.75rem;"><?php echo number_format($percent, 0); ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- รายการจัดซื้อที่กำลังดำเนินการ -->
            <div class="card card-enterprise border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 pb-2 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="card-title text-dark fw-bold mb-0">
                        <i class="bi bi-hourglass-split text-warning me-2"></i> รายการจัดซื้อที่กำลังดำเนินการ (Active Requests)
                    </h5>
                    <a href="purchase_history.php" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                        <i class="bi bi-clock-history me-1"></i> ดูประวัติทั้งหมด
                    </a>
                </div>
                <div id="workflowTableContainer">
                <div class="card-body px-4 py-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>เลขที่</th>
                                    <th>ประเภท</th>
                                    <th>โครงการ / แหล่งเงิน</th>
                                    <th>รายการ</th>
                                    <th>ผู้สร้าง</th>
                                    <th class="text-end">ยอดขอ (บาท)</th>
                                    <th class="text-end">ยอดจริง (บาท)</th>
                                    <th>วันที่</th>
                                    <th class="text-center">สถานะ</th>
                                    <th class="text-center">การกระทำ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($active_transactions as $t): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark border">#<?php echo str_pad($t['id'], 4, '0', STR_PAD_LEFT); ?></span></td>
                                    <td>
                                        <?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?>
                                    </td>
                                    <td class="fw-medium">
                                        <?php echo htmlspecialchars($t['project_name'] ?: ($t['funding_source_name'] ?? '-')); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($t['remark'] ?: '-'); ?></td>
                                    <td class="text-muted"><?php echo htmlspecialchars($t['creator_name'] ?? '-'); ?></td>
                                    <td class="text-end fw-semibold">฿<?php echo number_format($t['amount'], 0); ?></td>
                                    <td class="text-end fw-bold text-success">
                                        <?php echo isset($t['actual_amount']) && $t['actual_amount'] > 0 ? '฿'.number_format($t['actual_amount'], 0) : '-'; ?>
                                    </td>
                                    <td class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($t['updated_at'] ?? $t['created_at'])); ?></td>
                                    <td class="text-center">
                                        <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($t['status'] === 'pending_supply'): ?>
                                            <form action="../../actions/supply/forward_to_plan.php" method="POST" class="d-inline">
                                                <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>
                                                <input type="hidden" name="transaction_id" value="<?php echo $t['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary" style="border-radius: 8px;">
                                                    <i class="bi bi-send me-1"></i> ส่งให้แผน
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($active_transactions)): ?>
                                <tr><td colspan="10" class="text-center text-muted py-4">
                                    <i class="bi bi-check2-circle fs-2 d-block mb-2 text-success opacity-75"></i>
                                    ไม่มีรายการจัดซื้อที่ค้างดำเนินการในขณะนี้
                                </td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal เพิ่มรายการจัดซื้อ -->
    <div class="modal fade" id="addPurchaseModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="bi bi-cart-plus text-primary me-2"></i> เพิ่มรายการจัดซื้อใหม่
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/supply/create_transaction.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="transaction_type" value="purchase">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">รายการ/รายละเอียด <span class="text-danger">*</span></label>
                            <input type="text" name="remark" class="form-control" placeholder="เช่น ค่าวัสดุสำนักงาน, ค่าจ้างเหมาบริการ" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">จำนวนเงินที่ขอตั้งไว้ (บาท) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="numeric" name="amount" id="purchaseAmountInput" class="form-control currency-input fw-bold text-primary" placeholder="0" required>
                        </div>
                        
                        <!-- Slip Preview -->
                        <div class="slip-preview bg-light p-3 rounded-3 border mt-3 d-none" id="purchaseSlipPreview">
                            <div class="d-flex align-items-center mb-2 pb-2 border-bottom text-muted small fw-bold">
                                <i class="bi bi-receipt-cutoff me-1 text-primary"></i> สรุปยอดคำขอจัดซื้อ
                            </div>
                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">ยอดเงินที่ขอตั้งไว้:</span>
                                <span class="fw-bold text-primary fs-5" id="purchaseSlipAmount">฿0.00</span>
                            </div>
                            <div class="d-flex justify-content-between mt-2 pt-2 border-top">
                                <span class="fw-bold text-muted small"><i class="bi bi-info-circle me-1"></i> สถานะ:</span>
                                <span class="text-muted small text-end">รอให้งานแผนเลือกโครงการ<br>เพื่อตัดงบประมาณในขั้นตอนถัดไป</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ร้านค้า/ผู้ขาย (ถ้ามี)</label>
                            <input type="text" name="vendor" class="form-control" placeholder="เช่น บริษัท เอ บี ซี จำกัด">
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                        <button type="button" class="btn btn-light px-4" style="border-radius: 8px;" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary px-4" style="border-radius: 8px;">
                            <i class="bi bi-save me-1"></i> บันทึกคำขอจัดซื้อ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/currency-formatter.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const amountInput = document.getElementById('purchaseAmountInput');
            const preview = document.getElementById('purchaseSlipPreview');
            const slipAmount = document.getElementById('purchaseSlipAmount');
            
            if (amountInput) {
                amountInput.addEventListener('input', function() {
                    const amount = parseFloat(this.value.replace(/,/g, '')) || 0;
                    if (amount > 0) {
                        slipAmount.textContent = '฿' + amount.toLocaleString('en-US');
                        preview.classList.remove('d-none');
                    } else {
                        preview.classList.add('d-none');
                    }
                });
            }
        });
    </script>
</body>
</html>
