<?php
// ไฟล์: views/finance/transfer.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('finance');

$transactions = [];
$sql = "SELECT * FROM transactions WHERE status = 'pending_finance' ORDER BY id DESC LIMIT 15";
$result = $conn->query($sql);
$transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$sql_fs = "SELECT * FROM funding_sources ORDER BY id ASC";
$res_fs = $conn->query($sql_fs);
$funding_sources = $res_fs ? $res_fs->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โอนเงินเบิกจ่าย | งานการเงิน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2 class="mb-4">โอนเงินเบิกจ่าย</h2>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h6>รอโอนเงิน</h6>
                            <h3><?php echo count($transactions); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6>โอนแล้ว</h6>
                            <h3>
                                <?php
                                $sql_completed = "SELECT COUNT(*) as count FROM transactions WHERE status = 'completed'";
                                $result_completed = $conn->query($sql_completed);
                                $completed_count = $result_completed ? $result_completed->fetch_assoc()['count'] : 0;
                                echo $completed_count;
                                ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead class="table-info">
                        <tr>
                            <th>ID</th>
                            <th>จำนวนเงิน</th>
                            <th>โครงการ</th>
                            <th>สถานะ</th>
                            <th>วันที่</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?php echo $t['id']; ?></td>
                            <td><strong><?php echo isset($t['amount']) ? number_format($t['amount'], 2) : '-'; ?></strong></td>
                            <td><?php echo $t['project_id'] ?? '-'; ?></td>
                            <td><span class="badge bg-warning">รอโอน</span></td>
                            <td><?php echo isset($t['created_at']) ? date('d/m/Y', strtotime($t['created_at'])) : '-'; ?></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#transferModal<?php echo $t['id']; ?>">
                                    โอนเงิน
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modals -->
    <?php foreach ($transactions as $t): ?>
    <div class="modal fade" id="transferModal<?php echo $t['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-send-check text-success me-2"></i> โอนเงินเบิกจ่าย (ID: <?php echo $t['id']; ?>)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/finance/transfer_money.php" method="POST">
                    <input type="hidden" name="transaction_id" value="<?php echo $t['id']; ?>">
                    <div class="modal-body p-4">
                        <div class="mb-3 text-center">
                            <p class="text-muted mb-1">ยอดเงินที่ต้องการโอน</p>
                            <h2 class="fw-bold text-dark">฿<?php echo isset($t['amount']) ? number_format($t['amount'], 2) : '0.00'; ?></h2>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">เลือกแหล่งเงินที่ต้องการตัดจ่าย <span class="text-danger">*</span></label>
                            <select name="funding_source_id" class="form-select" required>
                                <option value="">-- กรุณาเลือกกระเป๋าเงิน --</option>
                                <?php foreach ($funding_sources as $fs): ?>
                                <option value="<?php echo $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted mt-1">ยอดเงินจะถูกบันทึกว่าดึงออกจากแหล่งเงินนี้</small>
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

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
