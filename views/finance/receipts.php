<?php
// ไฟล์: views/finance/receipts.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('finance');

// Fetch completed transactions
$sql = "SELECT t.*, p.name as project_name 
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id 
        WHERE t.status = 'completed' AND t.is_deleted=0 AND t.fiscal_year_id=" . (int)$_SESSION['fiscal_year_id'] . "
        ORDER BY t.updated_at DESC";
$result = $conn->query($sql);
$transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$bills = array_filter($transactions, function($t) { return $t['transaction_type'] === 'purchase'; });
$change = array_filter($transactions, function($t) { return in_array($t['transaction_type'], ['borrow','borrow_trip','borrow_project'], true); });
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รับบิล &amp; เงินทอน | งานการเงิน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2 class="mb-4">รับบิล และเงินทอน</h2>
            
            <ul class="nav nav-tabs mb-4" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="bills-tab" data-bs-toggle="tab" data-bs-target="#bills">
                        📋 บิลจัดซื้อ (Purchases)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="change-tab" data-bs-toggle="tab" data-bs-target="#change">
                        💵 เงินทอน (Loans)
                    </button>
                </li>
            </ul>
            
            <div class="tab-content">
                <div id="bills" class="tab-pane fade show active">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-success">
                                <tr>
                                    <th>เลขที่</th>
                                    <th>โครงการ</th>
                                    <th>ใช้จ่ายจริง</th>
                                    <th>วันที่ปิดรายการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bills as $b): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($b['id']); ?></td>
                                    <td><?php echo htmlspecialchars($b['project_name']); ?></td>
                                    <td><?php echo number_format($b['actual_amount'] ?? $b['amount'], 2); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($b['updated_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($bills)): ?>
                                <tr><td colspan="4" class="text-center text-muted">ไม่มีรายการ</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div id="change" class="tab-pane fade">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-warning">
                                <tr>
                                    <th>เลขที่</th>
                                    <th>โครงการ</th>
                                    <th>ยืมไป</th>
                                    <th>ใช้จริง</th>
                                    <th>เงินทอน (คืน)</th>
                                    <th>วันที่ปิดรายการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($change as $c): ?>
                                <?php 
                                    $borrowed = $c['amount'];
                                    $spent = $c['actual_amount'] ?? $borrowed;
                                    $refund = $borrowed - $spent;
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($c['id']); ?></td>
                                    <td><?php echo htmlspecialchars($c['project_name']); ?></td>
                                    <td><?php echo number_format($borrowed, 2); ?></td>
                                    <td><?php echo number_format($spent, 2); ?></td>
                                    <td><strong class="text-success"><?php echo number_format($refund, 2); ?></strong></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($c['updated_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($change)): ?>
                                <tr><td colspan="6" class="text-center text-muted">ไม่มีรายการ</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
