<?php
// ไฟล์: views/supply/record_expense.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('supply');

$transactions = [];
$sql = "SELECT * FROM transactions WHERE current_assignee = 'supply' ORDER BY id DESC LIMIT 10";
$result = $conn->query($sql);
$transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บันทึกค่าใช้จ่ายจริง | งานพัสดุ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2 class="mb-4">บันทึกค่าใช้จ่ายจริงจากการจัดซื้อจัดจ้าง</h2>
            
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">จำนวนรายการรอดำเนินการ</h5>
                    <h3 class="text-success"><?php echo count($transactions); ?></h3>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-success">
                        <tr>
                            <th>ID</th>
                            <th>รายการ</th>
                            <th>จำนวนเงิน</th>
                            <th>สถานะ</th>
                            <th>วันที่</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $t): ?>
                        <tr>
                            <td><?php echo $t['id']; ?></td>
                            <td>รายการ <?php echo $t['id']; ?></td>
                            <td><?php echo isset($t['amount']) ? number_format($t['amount'], 2) : '-'; ?></td>
                            <td>
                                <span class="badge bg-info">รอดำเนินการ</span>
                            </td>
                            <td><?php echo isset($t['created_at']) ? date('d/m/Y', strtotime($t['created_at'])) : '-'; ?></td>
                            <td>
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#recordModal">
                                    บันทึก
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modal บันทึก -->
    <div class="modal fade" id="recordModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">บันทึกค่าใช้จ่ายจริง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/supply/complete_purchase.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">หมายเลขรายการ</label>
                            <input type="number" name="transaction_id" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">จำนวนเงินจริง</label>
                            <input type="number" name="actual_amount" class="form-control" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">หมายเหตุ</label>
                            <textarea name="note" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
