<?php
// ไฟล์: views/supply/purchase_history.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';
Auth::requireRole('supply');
$page_title = 'ประวัติการจัดซื้อจัดจ้าง';

require_once __DIR__ . '/../../controllers/TransactionController.php';
$transactionCtrl = new TransactionController($conn);

// ดึงรายการ transactions ทั้งหมดที่เป็นจัดซื้อและยืมเงินโครงการ
$transactions = $transactionCtrl->getAllTransactionsByTypes(['purchase', 'borrow_project']);

// คำนวณสรุปยอด
$total_count = count($transactions);
$total_requested = 0;
$total_actual_spent = 0;
$completed_count = 0;

foreach ($transactions as $t) {
    $total_requested += (float)$t['amount'];
    if (isset($t['actual_amount']) && $t['actual_amount'] > 0) {
        $total_actual_spent += (float)$t['actual_amount'];
    }
    if ($t['status'] === 'completed') {
        $completed_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการจัดซื้อจัดจ้าง | งานพัสดุ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
</head>
<body class="d-flex bg-light">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="mb-1 fw-bold text-dark page-title">
                        <i class="bi bi-clock-history icon-gradient-primary me-2"></i> ประวัติการจัดซื้อจัดจ้างทั้งหมด
                    </h1>
                    <p class="text-muted mb-0">ตรวจสอบประวัติการจัดซื้อ ยอดเบิกจ่ายจริง และสถานะความคืบหน้าของเอกสาร</p>
                </div>
                <a href="purchases.php" class="btn btn-primary shadow-sm px-4 py-2" style="border-radius: 8px;">
                    <i class="bi bi-cart-plus me-1"></i> ขอจัดซื้อใหม่
                </a>
            </div>

            <!-- Summary Cards -->
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
                <div class="col">
                    <div class="card card-enterprise border p-3 bg-white shadow-sm h-100">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle p-3 bg-primary-subtle text-primary me-3">
                                <i class="bi bi-receipt fs-4"></i>
                            </div>
                            <div>
                                <span class="text-muted small fw-semibold">รายการทั้งหมด</span>
                                <p class="fw-bold mb-0 text-dark h4 financial-number"><?php echo number_format($total_count); ?> <small class="fs-6 text-muted">รายการ</small></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card card-enterprise border p-3 bg-white shadow-sm h-100">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle p-3 bg-info-subtle text-info me-3">
                                <i class="bi bi-cash-stack fs-4"></i>
                            </div>
                            <div>
                                <span class="text-muted small fw-semibold">ยอดขอตั้งรวม</span>
                                <p class="fw-bold mb-0 text-dark h4 financial-number">฿<?php echo number_format($total_requested, 2); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card card-enterprise border p-3 bg-white shadow-sm h-100">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle p-3 bg-success-subtle text-success me-3">
                                <i class="bi bi-wallet-check fs-4"></i>
                            </div>
                            <div>
                                <span class="text-muted small fw-semibold">ยอดจ่ายจริงรวม</span>
                                <p class="fw-bold mb-0 text-success h4 financial-number">฿<?php echo number_format($total_actual_spent, 2); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card card-enterprise border p-3 bg-white shadow-sm h-100">
                        <div class="d-flex align-items-center">
                            <div class="rounded-circle p-3 bg-secondary-subtle text-secondary me-3">
                                <i class="bi bi-check2-all fs-4"></i>
                            </div>
                            <div>
                                <span class="text-muted small fw-semibold">เสร็จสิ้นแล้ว</span>
                                <p class="fw-bold mb-0 text-dark h4 financial-number"><?php echo number_format($completed_count); ?> <small class="fs-6 text-muted">รายการ</small></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="card card-enterprise border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 pb-3 px-4">
                    <div class="row g-2 align-items-center justify-content-between">
                        <div class="col-md-4">
                            <h2 class="card-title text-dark fw-bold mb-0 h5">
                                <i class="bi bi-list-ul text-primary me-2"></i> รายการประวัติ
                            </h2>
                        </div>
                        <div class="col-md-6 d-flex gap-2">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" id="searchInput" class="form-control border-start-0 ps-0 bg-light" placeholder="ค้นหาเลขที่, โครงการ, รายการ..." onkeyup="filterTable()">
                            </div>
                            <select id="typeFilter" class="form-select bg-light" style="width: 180px;" onchange="filterTable()">
                                <option value="">ทุกประเภท</option>
                                <option value="จัดซื้อจัดจ้าง">จัดซื้อจัดจ้าง (ปกติ)</option>
                                <option value="ยืมเงินโครงการ">ยืมเงินโครงการ</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-body px-4 py-2">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="historyTable">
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
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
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
                                    <td class="text-end">฿<?php echo number_format($t['amount'], 2); ?></td>
                                    <td class="text-end fw-bold text-success">
                                        <?php echo isset($t['actual_amount']) && $t['actual_amount'] > 0 ? '฿'.number_format($t['actual_amount'], 2) : '-'; ?>
                                    </td>
                                    <td class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($t['updated_at'] ?? $t['created_at'])); ?></td>
                                    <td class="text-center">
                                        <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($transactions)): ?>
                                <tr><td colspan="9" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox fs-1 d-block mb-3 opacity-50"></i>
                                    ยังไม่มีประวัติการจัดซื้อในระบบ
                                </td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function filterTable() {
            let input = document.getElementById("searchInput").value.toLowerCase();
            let typeFilter = document.getElementById("typeFilter").value.toLowerCase();
            let table = document.getElementById("historyTable");
            let tr = table.getElementsByTagName("tr");

            for (let i = 1; i < tr.length; i++) {
                let text = tr[i].textContent.toLowerCase();
                let matchesSearch = text.includes(input);
                let matchesType = (typeFilter === "" || text.includes(typeFilter));
                tr[i].style.display = (matchesSearch && matchesType) ? "" : "none";
            }
        }
    </script>
</body>
</html>
