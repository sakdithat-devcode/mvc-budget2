<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}

$page_title = 'ติดตามสถานะการเบิกจ่าย';

// Fetch all transactions
$sql = "SELECT t.*, p.name as project_name 
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id 
        ORDER BY t.updated_at DESC, t.id DESC 
        LIMIT 100";
$result = $conn->query($sql);
$transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

function getStatusBadge($status) {
    switch($status) {
        case 'pending_supply':
            return '<span class="badge bg-secondary"><i class="bi bi-box me-1"></i>รอดำเนินการ (พัสดุ)</span>';
        case 'pending_plan':
            return '<span class="badge bg-warning text-dark"><i class="bi bi-scissors me-1"></i>รอตัดงบ (แผน)</span>';
        case 'pending_finance':
            return '<span class="badge bg-info text-dark"><i class="bi bi-send-check me-1"></i>รอโอนเงิน (การเงิน)</span>';
        case 'completed':
            return '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>เสร็จสิ้น</span>';
        default:
            return '<span class="badge bg-light text-dark">'.$status.'</span>';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ติดตามสถานะ | ระบบงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-arrow-repeat text-primary me-2"></i> ติดตามสถานะการเบิกจ่าย
                    </h4>
                    <p class="text-muted mb-0">ภาพรวมรายการเบิกจ่ายทั้งหมดและสถานะปัจจุบัน</p>
                </div>
            </div>
            
            <div class="card card-modern border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="ps-4 py-3">รหัสรายการ</th>
                                    <th class="py-3">โครงการ</th>
                                    <th class="py-3">รายละเอียด</th>
                                    <th class="text-end py-3">ยอดเงิน (฿)</th>
                                    <th class="text-center py-3">สถานะล่าสุด</th>
                                    <th class="text-end pe-4 py-3">อัปเดตเมื่อ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td class="ps-4"><span class="badge bg-light text-dark border">#<?php echo $t['id']; ?></span></td>
                                    <td class="fw-bold text-dark"><?php echo htmlspecialchars($t['project_name']); ?></td>
                                    <td class="text-muted small"><?php echo htmlspecialchars($t['remark']); ?></td>
                                    <td class="text-end fw-bold text-danger">
                                        <?php echo number_format($t['actual_amount'] ?? $t['amount'], 2); ?>
                                    </td>
                                    <td class="text-center">
                                        <?php echo getStatusBadge($t['status']); ?>
                                    </td>
                                    <td class="text-end pe-4 text-muted small">
                                        <?php echo date('d/m/Y H:i', strtotime($t['updated_at'] ?? $t['created_at'])); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="bi bi-inbox fs-1 d-block mb-3 opacity-50"></i>
                                        ยังไม่มีรายการเบิกจ่ายในระบบ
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
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
