<?php
// ไฟล์: views/supply/purchases.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('supply');
$page_title = 'ข้อมูลการจัดซื้อ';

// ดึงรายการ transactions ทั้งหมดที่เป็นจัดซื้อ
$sql = "SELECT t.*, p.name as project_name, u.username as creator_name
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id 
        LEFT JOIN user u ON t.created_by = u.id
        WHERE t.transaction_type = 'purchase'
        ORDER BY t.id DESC";
$result = $conn->query($sql);
$transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// ดึงโครงการทั้งหมดที่ active
$projSql = "SELECT id, name, estimated_amount, allocated_amount, actual_amount FROM projects WHERE status = 'active' ORDER BY name ASC";
$projRes = $conn->query($projSql);
$projects = $projRes ? $projRes->fetch_all(MYSQLI_ASSOC) : [];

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
    <title>ข้อมูลการจัดซื้อ | งานพัสดุ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-bag-check text-primary me-2"></i> ข้อมูลและสถานะการจัดซื้อจัดจ้าง
                    </h4>
                    <p class="text-muted mb-0">บันทึกรายการจัดซื้อจัดจ้างและติดตามสถานะทั้งหมดในระบบ</p>
                </div>
                <button class="btn btn-primary shadow-sm px-4" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#addPurchaseModal">
                    <i class="bi bi-plus-lg me-1"></i> เพิ่มรายการจัดซื้อ
                </button>
            </div>

            <!-- สถานะงบประมาณรายโครงการ -->
            <div class="card card-modern border-0 mb-4 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 pb-2 px-4">
                    <h5 class="card-title text-dark fw-bold mb-0">
                        <i class="bi bi-pie-chart text-primary me-2"></i> สถานะงบประมาณรายโครงการ
                    </h5>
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
                                    <th>สถานะ</th>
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
                                    <td><i class="bi bi-folder2 me-2 text-primary"></i><?php echo htmlspecialchars($p['name']); ?></td>
                                    <td class="text-end fw-semibold">฿<?php echo number_format($alloc, 2); ?></td>
                                    <td class="text-end text-danger">฿<?php echo number_format($act, 2); ?></td>
                                    <td class="text-end text-<?php echo $color; ?> fw-bold">฿<?php echo number_format($rem, 2); ?></td>
                                    <td style="width: 150px;">
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-<?php echo $color; ?>" style="width: <?php echo min(100, $percent); ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- ประวัติการจัดซื้อ -->
            <div class="card card-modern border-0 shadow-sm">
                <div class="card-header bg-white border-0 pt-4 pb-2 px-4">
                    <h5 class="card-title text-dark fw-bold mb-0">
                        <i class="bi bi-clock-history text-info me-2"></i> ประวัติการจัดซื้อทั้งหมด
                    </h5>
                </div>
                <div class="card-body px-4 py-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>เลขที่</th>
                                    <th>โครงการ</th>
                                    <th>รายการ</th>
                                    <th>ผู้สร้าง</th>
                                    <th class="text-end">ยอดขอ (บาท)</th>
                                    <th class="text-end">ยอดจริง (บาท)</th>
                                    <th>วันที่</th>
                                    <th class="text-center">สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): 
                                    $statusClass = 'bg-secondary';
                                    $statusText = $t['status'];
                                    if ($t['status'] === 'pending_supply') { $statusClass = 'bg-warning text-dark'; $statusText = 'รอพัสดุดำเนินการ'; }
                                    elseif ($t['status'] === 'pending_plan') { $statusClass = 'bg-info text-dark'; $statusText = 'รอแผนตัดงบ'; }
                                    elseif ($t['status'] === 'pending_finance') { $statusClass = 'bg-primary'; $statusText = 'รอการเงินโอน'; }
                                    elseif ($t['status'] === 'completed') { $statusClass = 'bg-success'; $statusText = 'เสร็จสิ้น'; }
                                ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo str_pad($t['id'], 4, '0', STR_PAD_LEFT); ?></span></td>
                                    <td class="fw-medium"><?php echo htmlspecialchars($t['project_name']); ?></td>
                                    <td><?php echo htmlspecialchars($t['remark'] ?: '-'); ?></td>
                                    <td class="text-muted"><?php echo htmlspecialchars($t['creator_name'] ?? '-'); ?></td>
                                    <td class="text-end">฿<?php echo number_format($t['amount'], 2); ?></td>
                                    <td class="text-end fw-bold text-success">
                                        <?php echo isset($t['actual_amount']) && $t['actual_amount'] > 0 ? '฿'.number_format($t['actual_amount'], 2) : '-'; ?>
                                    </td>
                                    <td class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($t['updated_at'] ?? $t['created_at'])); ?></td>
                                    <td class="text-center">
                                        <span class="badge <?php echo $statusClass; ?> rounded-pill px-3"><?php echo $statusText; ?></span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($transactions)): ?>
                                <tr><td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                    ไม่มีประวัติการจัดซื้อ
                                </td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
                        <i class="bi bi-bag-plus text-primary me-2"></i> เพิ่มรายการจัดซื้อใหม่
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/supply/create_transaction.php" method="POST">
                    <input type="hidden" name="transaction_type" value="purchase">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">โครงการ <span class="text-danger">*</span></label>
                            <select name="project_id" class="form-select" required>
                                <option value="">-- เลือกโครงการ --</option>
                                <?php foreach ($projects as $p): 
                                    $rem = $p['estimated_amount'] - $p['actual_amount'];
                                ?>
                                <option value="<?php echo $p['id']; ?>">
                                    <?php echo htmlspecialchars($p['name']); ?> (คงเหลือ: ฿<?php echo number_format($rem, 2); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">รายการ/รายละเอียด <span class="text-danger">*</span></label>
                            <input type="text" name="remark" class="form-control" placeholder="เช่น ค่าวัสดุสำนักงาน, ค่าจ้างเหมาบริการ" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" name="amount" class="form-control" step="0.01" min="0.01" placeholder="0.00" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ร้านค้า/ผู้ขาย (ถ้ามี)</label>
                            <input type="text" name="vendor" class="form-control" placeholder="เช่น บริษัท เอ บี ซี จำกัด">
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                        <button type="button" class="btn btn-light px-4" style="border-radius: 8px;" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary px-4" style="border-radius: 8px;">
                            <i class="bi bi-save me-1"></i> บันทึกรายการจัดซื้อ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($message): ?>
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
            Toast.fire({
                icon: '<?php echo $messageType; ?>',
                title: '<?php echo addslashes($message); ?>'
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>
