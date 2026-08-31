<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('finance');
$page_title = 'จัดการรายรับ';

// ดึงข้อมูลรายรับพร้อมกับชื่อแหล่งเงิน
$sql = "SELECT i.*, f.name as funding_name 
        FROM incomes i 
        LEFT JOIN funding_sources f ON i.funding_source_id = f.id 
        ORDER BY i.date_received DESC, i.id DESC";
$result = $conn->query($sql);
$incomes = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// ดึงตัวเลือกแหล่งเงินทั้งหมด เพื่อดูทั้งงบประมาณและเงินรายได้
$sql_fs = "SELECT * FROM funding_sources ORDER BY id ASC";
$res_fs = $conn->query($sql_fs);
$funding_sources = $res_fs ? $res_fs->fetch_all(MYSQLI_ASSOC) : [];

$message = '';
if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    unset($_SESSION['error']);
}

// สรุปยอดรับรวมแยกตามแหล่งเงิน
$sql_incomes_total = "SELECT funding_source_id, SUM(amount) as total_received FROM incomes GROUP BY funding_source_id";
$res_inc = $conn->query($sql_incomes_total);
$incomes_summary = [];
if($res_inc) {
    while($r = $res_inc->fetch_assoc()) {
        $incomes_summary[$r['funding_source_id']] = $r['total_received'];
    }
}

// สรุปยอดจ่ายรวมและยอดรอโอนแยกตามแหล่งเงิน
$sql_fund_summary = "SELECT actual_funding_source_id, 
                            SUM(CASE WHEN is_finance_paid = 1 THEN IFNULL(actual_amount, amount) ELSE 0 END) as total_used,
                            SUM(CASE WHEN is_finance_paid = 0 THEN IFNULL(actual_amount, amount) ELSE 0 END) as pending_transfer
                     FROM transactions 
                     WHERE actual_funding_source_id IS NOT NULL AND is_deleted = 0
                     GROUP BY actual_funding_source_id";
$res_summary = $conn->query($sql_fund_summary);
$fund_summary = [];
$fund_pending = [];
if($res_summary) {
    while($r = $res_summary->fetch_assoc()) {
        $fund_summary[$r['actual_funding_source_id']] = $r['total_used'];
        $fund_pending[$r['actual_funding_source_id']] = $r['pending_transfer'];
    }
}

$total_all_received = 0;
$total_all_used = 0;
$total_all_pending = 0;
$summary_table = [];
foreach($funding_sources as $fs) {
    $id = $fs['id'];
    $received = floatval($incomes_summary[$id] ?? 0);
    $used = floatval($fund_summary[$id] ?? 0);
    $pending = floatval($fund_pending[$id] ?? 0);
    // คงเหลือในบัญชีจริง คือ รับ - จ่ายจริงที่โอนแล้ว
    $balance = $received - $used;
    
    $total_all_received += $received;
    $total_all_used += $used;
    $total_all_pending += $pending;
    
    $summary_table[] = [
        'name' => $fs['name'],
        'received' => $received,
        'used' => $used,
        'pending' => $pending,
        'balance' => $balance
    ];
}
$total_all_balance = $total_all_received - $total_all_used;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการรายรับ | งานการเงิน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);">
                    <i class="bi bi-cash-stack me-2 text-success"></i> จัดการรายรับ (ภาพรวมบัญชีทั้งหมด)
                </h4>
                <button class="btn btn-success rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addIncomeModal">
                    <i class="bi bi-plus-lg"></i> เพิ่มรายรับ
                </button>
            </div>

            <!-- Summary Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card bg-primary text-white border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #0d6efd, #0b5ed7) !important;">
                        <div class="card-body p-4 position-relative overflow-hidden">
                            <h6 class="card-title fw-normal mb-1" style="opacity: 0.9;">รายรับทั้งหมด</h6>
                            <h2 class="fw-bold mb-0">฿<?php echo number_format($total_all_received, 2); ?></h2>
                            <i class="bi bi-cash-stack position-absolute" style="font-size: 4rem; right: -10px; bottom: -15px; opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-success text-white border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #198754, #157347) !important;">
                        <div class="card-body p-4 position-relative overflow-hidden">
                            <h6 class="card-title fw-normal mb-1" style="opacity: 0.9;">ใช้จ่ายทั้งหมด</h6>
                            <h2 class="fw-bold mb-0">฿<?php echo number_format($total_all_used, 2); ?></h2>
                            <i class="bi bi-cart-check position-absolute" style="font-size: 4rem; right: -10px; bottom: -15px; opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-info text-white border-0 shadow-sm h-100" style="border-radius: 12px; background: linear-gradient(135deg, #0dcaf0, #0bacce) !important;">
                        <div class="card-body p-4 position-relative overflow-hidden">
                            <h6 class="card-title fw-normal mb-1" style="opacity: 0.9;">คงเหลือทั้งหมด</h6>
                            <h2 class="fw-bold mb-0">฿<?php echo number_format($total_all_balance, 2); ?></h2>
                            <i class="bi bi-piggy-bank position-absolute" style="font-size: 4rem; right: -10px; bottom: -15px; opacity: 0.2;"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Summary Table -->
            <div class="card card-modern border-0 mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4" style="color: var(--brand-dark);">ภาพรวมแหล่งเงินรายได้</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr style="border-bottom: 2px solid #edf2f7;">
                                    <th class="text-muted fw-semibold py-2 border-0">ประเภทเงิน / แหล่งเงิน</th>
                                    <th class="text-muted fw-semibold py-2 border-0 text-end">ยอดรับรวม (฿)</th>
                                    <th class="text-muted fw-semibold py-2 border-0 text-end">ใช้จ่ายจริงแล้ว (฿)</th>
                                    <th class="text-muted fw-semibold py-2 border-0 text-end text-warning">รอโอน (฿)</th>
                                    <th class="text-muted fw-semibold py-2 border-0 text-end">คงเหลือในบัญชี (฿)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($summary_table as $sum): ?>
                                <tr>
                                    <td class="fw-medium">
                                        <i class="bi bi-wallet2 text-primary me-2"></i> 
                                        <?php echo htmlspecialchars($sum['name']); ?>
                                    </td>
                                    <td class="text-end fw-bold text-dark"><?php echo number_format($sum['received'], 2); ?></td>
                                    <td class="text-end text-danger"><?php echo number_format($sum['used'], 2); ?></td>
                                    <td class="text-end text-warning"><?php echo number_format($sum['pending'], 2); ?></td>
                                    <td class="text-end fw-bold text-success">
                                        <?php echo number_format($sum['balance'], 2); ?>
                                        <?php if($sum['pending'] > 0): ?>
                                            <div class="small text-muted fw-normal mt-1">หลังหักรอโอน: ฿<?php echo number_format($sum['balance'] - $sum['pending'], 2); ?></div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold mb-3 mt-4" style="color: var(--brand-dark);">ประวัติการรับเงิน</h5>
            <div class="card card-modern border-0">
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #f8fafc;">
                                <tr>
                                    <th class="text-muted fw-semibold py-3">ID</th>
                                    <th class="text-muted fw-semibold py-3">วันที่รับเงิน</th>
                                    <th class="text-muted fw-semibold py-3">รายละเอียด (ที่มา)</th>
                                    <th class="text-muted fw-semibold py-3">ประเภทเงินรายได้</th>
                                    <th class="text-muted fw-semibold py-3 text-end">จำนวนเงิน</th>
                                    <th class="text-muted fw-semibold py-3 text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($incomes as $inc): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo $inc['id']; ?></span></td>
                                    <td><?php echo date('d/m/Y', strtotime($inc['date_received'])); ?></td>
                                    <td class="fw-medium"><?php echo htmlspecialchars($inc['description']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo htmlspecialchars($inc['funding_name'] ?? 'ไม่ระบุ'); ?>
                                        </span>
                                    </td>
                                    <td class="text-end fw-bold text-success">
                                        ฿<?php echo number_format($inc['amount'], 2); ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-warning me-1" 
                                                data-bs-toggle="modal" data-bs-target="#editIncomeModal<?php echo $inc['id']; ?>" title="แก้ไข">
                                            <i class="bi bi-pencil me-1"></i>แก้ไข
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" 
                                                data-bs-toggle="modal" data-bs-target="#deleteIncomeModal<?php echo $inc['id']; ?>" title="ลบ">
                                            <i class="bi bi-trash me-1"></i>ลบ
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($incomes)): ?>
                                <tr>
                                    <td colspan="6">
                                        <div class="empty-state py-5 text-center">
                                            <i class="bi bi-inboxes text-muted fs-1 mb-3"></i>
                                            <h6 class="empty-state-title">ยังไม่มีรายการรับเงิน</h6>
                                            <p class="empty-state-desc text-muted">คลิกปุ่ม "เพิ่มรายรับ" เพื่อเริ่มบันทึกข้อมูลเงินรายได้</p>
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

    <!-- Add Modal -->
    <div class="modal fade" id="addIncomeModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-plus-circle text-success me-2"></i> เพิ่มรายการรับเงิน</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/finance/manage_income.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="action" value="add">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">วันที่รับเงิน <span class="text-danger">*</span></label>
                            <input type="date" name="date_received" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">รายละเอียดที่มาของเงิน <span class="text-danger">*</span></label>
                            <input type="text" name="description" class="form-control" placeholder="เช่น ค่าเทอม, เงินบริจาค..." required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control" placeholder="0.00" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ประเภทเงินรายได้ <span class="text-danger">*</span></label>
                            <select name="funding_source_id" class="form-select" required>
                                <?php foreach ($funding_sources as $fs): ?>
                                <option value="<?php echo $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-success px-4">บันทึกรายรับ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit & Delete Modals -->
    <?php foreach ($incomes as $inc): ?>
    <!-- Edit Modal -->
    <div class="modal fade" id="editIncomeModal<?php echo $inc['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-primary me-2"></i> แก้ไขรายการรับเงิน (ID: <?php echo $inc['id']; ?>)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/finance/manage_income.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $inc['id']; ?>">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">วันที่รับเงิน <span class="text-danger">*</span></label>
                            <input type="date" name="date_received" class="form-control" value="<?php echo htmlspecialchars($inc['date_received']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">รายละเอียดที่มาของเงิน <span class="text-danger">*</span></label>
                            <input type="text" name="description" class="form-control" value="<?php echo htmlspecialchars($inc['description']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control" value="<?php echo htmlspecialchars($inc['amount']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ประเภทเงินรายได้ <span class="text-danger">*</span></label>
                            <select name="funding_source_id" class="form-select" required>
                                <?php foreach ($funding_sources as $fs): ?>
                                <option value="<?php echo $fs['id']; ?>" <?php echo $fs['id'] == $inc['funding_source_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($fs['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary px-4">บันทึกการแก้ไข</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteIncomeModal<?php echo $inc['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle text-danger me-2"></i> ยืนยันการลบ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/finance/manage_income.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $inc['id']; ?>">
                    <div class="modal-body p-4 text-center">
                        <p class="mb-1">คุณแน่ใจหรือไม่ว่าต้องการลบรายการรับเงินนี้?</p>
                        <h4 class="text-dark fw-bold mb-0">"<?php echo htmlspecialchars($inc['description']); ?>"</h4>
                        <p class="text-danger mt-2 fw-semibold">จำนวน ฿<?php echo number_format($inc['amount'], 2); ?></p>
                        <small class="text-muted">การกระทำนี้ไม่สามารถกู้คืนได้</small>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 justify-content-center">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-danger px-4">ลบรายการ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        <?php if ($message): ?>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
        Toast.fire({
            icon: '<?php echo isset($_SESSION['error']) ? 'error' : 'success'; ?>',
            title: '<?php echo addslashes($message); ?>'
        });
        <?php endif; ?>
    </script>
</body>
</html>
