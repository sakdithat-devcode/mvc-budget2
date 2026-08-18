<?php
// ไฟล์: views/finance/loans.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('finance');

// Fetch borrow transactions
$sql = "SELECT t.*, p.name as project_name, u.username as creator_name
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id 
        LEFT JOIN users u ON t.created_by = u.id
        WHERE t.transaction_type = 'borrow'
        ORDER BY t.id DESC";
$result = $conn->query($sql);
$loans = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการเงินยืม | งานการเงิน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2 class="mb-4">รายการเงินยืม</h2>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th>เลขที่</th>
                            <th>โครงการ</th>
                            <th>ผู้ขอยืม</th>
                            <th>จำนวนเงิน</th>
                            <th>วันที่ยืม</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loans as $l): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($l['id']); ?></td>
                            <td><?php echo htmlspecialchars($l['project_name']); ?></td>
                            <td><?php echo htmlspecialchars($l['creator_name']); ?></td>
                            <td><?php echo number_format($l['amount'], 2); ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($l['created_at'])); ?></td>
                            <td>
                                <?php 
                                $badgeClass = 'bg-secondary';
                                if ($l['status'] === 'completed') $badgeClass = 'bg-success';
                                elseif ($l['status'] === 'pending_finance') $badgeClass = 'bg-warning text-dark';
                                elseif ($l['status'] === 'pending_supply') $badgeClass = 'bg-info text-dark';
                                elseif ($l['status'] === 'pending_plan') $badgeClass = 'bg-primary';
                                ?>
                                <span class="badge <?php echo $badgeClass; ?>">
                                    <?php echo ucfirst($l['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($loans)): ?>
                        <tr><td colspan="6" class="text-center text-muted">ไม่มีรายการเงินยืม</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
