<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}

$page_title = 'ติดตามสถานะการเบิกจ่าย';

$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query dynamically
$sql = "SELECT t.*, p.name as project_name 
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id 
        WHERE 1=1 ";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (t.id = ? OR p.name LIKE ? OR t.remark LIKE ?) ";
    $search_id = intval(str_replace('#', '', $search));
    $search_like = "%{$search}%";
    $params[] = $search_id;
    $params[] = $search_like;
    $params[] = $search_like;
    $types .= "iss";
}

if (!empty($status_filter)) {
    $sql .= " AND t.status = ? ";
    $params[] = $status_filter;
    $types .= "s";
}

$sql .= " ORDER BY t.updated_at DESC, t.id DESC LIMIT 100";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];

function getStatusBadge($status) {
    switch ($status) {
        case 'pending_supply': return '<span class="badge bg-info text-dark rounded-pill px-3"><i class="bi bi-box me-1"></i>รอพัสดุ</span>';
        case 'pending_plan': return '<span class="badge bg-warning text-dark rounded-pill px-3"><i class="bi bi-calculator me-1"></i>รองานแผนอนุมัติ</span>';
        case 'pending_plan_clear': return '<span class="badge bg-success bg-opacity-75 text-white rounded-pill px-3"><i class="bi bi-arrow-counterclockwise me-1"></i>รอแผนเคลียร์เงินยืม</span>';
        case 'pending_finance': return '<span class="badge bg-primary rounded-pill px-3"><i class="bi bi-cash me-1"></i>รอการเงินเบิกจ่าย</span>';
        case 'completed': return '<span class="badge bg-success rounded-pill px-3"><i class="bi bi-check-circle me-1"></i>เสร็จสิ้น</span>';
        case 'rejected': return '<span class="badge bg-danger rounded-pill px-3"><i class="bi bi-x-circle me-1"></i>ตีกลับ</span>';
        default: return '<span class="badge bg-secondary rounded-pill px-3">'.$status.'</span>';
    }
}

function getTransactionTypeBadge($type) {
    switch ($type) {
        case 'purchase': return '<span class="badge bg-secondary rounded-pill px-2">จัดซื้อจัดจ้าง</span>';
        case 'borrow': return '<span class="badge bg-info text-dark rounded-pill px-2">ยืมเงิน</span>';
        case 'borrow_trip': return '<span class="badge bg-warning text-dark rounded-pill px-2">ไปราชการ</span>';
        case 'borrow_project': return '<span class="badge bg-primary rounded-pill px-2">ยืมเงินโครงการ</span>';
        default: return '<span class="badge bg-light text-dark rounded-pill px-2">'.$type.'</span>';
    }
}

// Summary Stats
$count_supply = 0;
$count_plan = 0;
$count_finance = 0;
$count_completed = 0;

foreach ($transactions as $t) {
    if ($t['status'] === 'pending_supply') $count_supply++;
    elseif ($t['status'] === 'pending_plan') $count_plan++;
    elseif ($t['status'] === 'pending_finance') $count_finance++;
    elseif ($t['status'] === 'completed') $count_completed++;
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
            
            <!-- Summary Dashboard (4 Cards) -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm bg-info bg-opacity-10">
                        <div class="card-body">
                            <div class="text-muted small fw-bold mb-1"><i class="bi bi-box me-1"></i> ค้างอยู่ที่พัสดุ</div>
                            <div class="fs-3 fw-bold text-info-emphasis"><?php echo $count_supply; ?> <span class="fs-6 fw-normal">รายการ</span></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm bg-warning bg-opacity-10">
                        <div class="card-body">
                            <div class="text-muted small fw-bold mb-1"><i class="bi bi-calculator me-1"></i> รอแผนระบุโครงการ/ตัดงบ</div>
                            <div class="fs-3 fw-bold text-warning-emphasis"><?php echo $count_plan; ?> <span class="fs-6 fw-normal">รายการ</span></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm bg-primary bg-opacity-10">
                        <div class="card-body">
                            <div class="text-muted small fw-bold mb-1"><i class="bi bi-cash me-1"></i> รอการเงินจ่ายเงิน/โอนเงิน</div>
                            <div class="fs-3 fw-bold text-primary"><?php echo $count_finance; ?> <span class="fs-6 fw-normal">รายการ</span></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm bg-success bg-opacity-10">
                        <div class="card-body">
                            <div class="text-muted small fw-bold mb-1"><i class="bi bi-check-circle me-1"></i> เสร็จสิ้นแล้ว</div>
                            <div class="fs-3 fw-bold text-success"><?php echo $count_completed; ?> <span class="fs-6 fw-normal">รายการ</span></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Search & Filter Form -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <form method="GET" action="tracking.php" class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label text-muted small">ค้นหารายการ</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="รหัสรายการ, ชื่อโครงการ, รายละเอียด..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">สถานะ</label>
                            <select name="status" class="form-select">
                                <option value="">-- สถานะทั้งหมด --</option>
                                <option value="pending_supply" <?php echo $status_filter === 'pending_supply' ? 'selected' : ''; ?>>รอดำเนินการ (พัสดุ) / ตีกลับ</option>
                                <option value="pending_plan" <?php echo $status_filter === 'pending_plan' ? 'selected' : ''; ?>>รออนุมัติ / ตัดงบ (แผน)</option>
                                <option value="pending_plan_clear" <?php echo $status_filter === 'pending_plan_clear' ? 'selected' : ''; ?>>รอแผนเคลียร์เงินยืม</option>
                                <option value="pending_finance" <?php echo $status_filter === 'pending_finance' ? 'selected' : ''; ?>>รอโอนเงิน (การเงิน)</option>
                                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>เสร็จสิ้น</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-filter"></i> กรองข้อมูล</button>
                            <?php if(!empty($search) || !empty($status_filter)): ?>
                                <a href="tracking.php" class="btn btn-light"><i class="bi bi-x-circle"></i> ล้างค่า</a>
                            <?php endif; ?>
                        </div>
                    </form>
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
                                    <td class="fw-bold text-dark">
                                        <?php if (empty($t['project_id'])): ?>
                                            <span class="text-warning fst-italic"><i class="bi bi-hourglass-split me-1"></i> (รอแผนระบุโครงการ)</span>
                                        <?php else: ?>
                                            <?php echo htmlspecialchars($t['project_name']); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="mb-1"><?php echo getTransactionTypeBadge($t['transaction_type']); ?></div>
                                        <div class="text-muted small"><?php echo htmlspecialchars($t['remark']); ?></div>
                                        <?php if (!empty($t['rejection_reason'])): ?>
                                            <div class="mt-1 small text-danger">
                                                <i class="bi bi-exclamation-triangle-fill"></i> เหตุผลที่ถูกตีกลับ: <?php echo htmlspecialchars($t['rejection_reason']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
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
