<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/BadgeHelper.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../auth/login.php");
    exit();
}

$page_title = 'ติดตามสถานะการเบิกจ่าย';

$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';

$current_fy = $_SESSION['fiscal_year_id'] ?? 0;

// Build query dynamically
$sql = "SELECT t.*, p.name as project_name, fs.name as funding_source_name 
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id 
        LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
        WHERE t.is_deleted = 0 AND t.fiscal_year_id = $current_fy ";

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

if (!empty($type_filter)) {
    $sql .= " AND t.transaction_type = ? ";
    $params[] = $type_filter;
    $types .= "s";
}

$sql .= " ORDER BY t.updated_at DESC, t.id DESC LIMIT 100";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC) ?? [];

// Summary Stats (Query totals so they don't change when filtering)
$count_sql = "SELECT status, COUNT(*) as count FROM transactions WHERE is_deleted = 0 AND fiscal_year_id = $current_fy GROUP BY status";
$count_result = $conn->query($count_sql);
$counts = [];
if ($count_result) {
    while ($row = $count_result->fetch_assoc()) {
        $counts[$row['status']] = $row['count'];
    }
}

$count_supply = $counts['pending_supply'] ?? 0;
$count_plan = ($counts['pending_plan'] ?? 0) + ($counts['pending_plan_clear'] ?? 0);
$count_finance = $counts['pending_finance'] ?? 0;
$count_completed = $counts['completed'] ?? 0;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ติดตามสถานะ | ระบบงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .card-hover:hover {
            transform: translateY(-3px);
            transition: all 0.2s ease;
            cursor: pointer;
            box-shadow: 0 .5rem 1rem rgba(0,0,0,.15)!important;
        }
    </style>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="mb-1 fw-bold text-dark page-title">
                        <i class="bi bi-arrow-repeat text-primary me-2"></i> ติดตามสถานะการเบิกจ่าย
                    </h1>
                    <p class="text-muted mb-0">ติดตามสถานะปัจจุบันของคำขอทั้งหมดในระบบ</p>
                </div>
            </div>
            
            <!-- Summary Dashboard -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-sm-6">
                    <a href="tracking.php?status=pending_supply" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-info bg-opacity-10 h-100 card-hover">
                            <div class="card-body p-3">
                                <div class="text-muted small fw-bold mb-1"><i class="bi bi-box-seam me-1"></i> รอพัสดุดำเนินการ</div>
                                <div class="fs-3 fw-bold text-info"><?php echo $count_supply; ?> <span class="fs-6 fw-normal">รายการ</span></div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="tracking.php?status=pending_plan" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-warning bg-opacity-10 h-100 card-hover">
                            <div class="card-body p-3">
                                <div class="text-muted small fw-bold mb-1"><i class="bi bi-calculator me-1"></i> รอแผนอนุมัติ/ตัดงบ</div>
                                <div class="fs-3 fw-bold text-warning-emphasis"><?php echo $count_plan; ?> <span class="fs-6 fw-normal">รายการ</span></div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="tracking.php?status=pending_finance" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-primary bg-opacity-10 h-100 card-hover">
                            <div class="card-body p-3">
                                <div class="text-muted small fw-bold mb-1"><i class="bi bi-cash-stack me-1"></i> รอการเงินโอน</div>
                                <div class="fs-3 fw-bold text-primary"><?php echo $count_finance; ?> <span class="fs-6 fw-normal">รายการ</span></div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="tracking.php?status=completed" class="text-decoration-none">
                        <div class="card border-0 shadow-sm bg-success bg-opacity-10 h-100 card-hover">
                            <div class="card-body p-3">
                                <div class="text-muted small fw-bold mb-1"><i class="bi bi-check-circle-fill me-1"></i> เสร็จสิ้นแล้ว</div>
                                <div class="fs-3 fw-bold text-success"><?php echo $count_completed; ?> <span class="fs-6 fw-normal">รายการ</span></div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
            
            <!-- Search & Filter Form -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <form method="GET" action="tracking.php" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label text-muted small">ค้นหารายการ</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="รหัสรายการ, ชื่อโครงการ, รายละเอียด..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small">ประเภทรายการ (ปกติ vs เงินยืม)</label>
                            <select name="type" class="form-select">
                                <option value="">-- ประเภททั้งหมด --</option>
                                <option value="purchase" <?php echo $type_filter === 'purchase' ? 'selected' : ''; ?>>🛍️ จัดซื้อจัดจ้าง (ปกติ)</option>
                                <option value="borrow_trip" <?php echo $type_filter === 'borrow_trip' ? 'selected' : ''; ?>>✈️ ยืมเงินไปราชการ</option>
                                <option value="borrow_project" <?php echo $type_filter === 'borrow_project' ? 'selected' : ''; ?>>📁 ยืมเงินโครงการ</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small">สถานะ</label>
                            <select name="status" class="form-select">
                                <option value="">-- สถานะทั้งหมด --</option>
                                <option value="pending_plan" <?php echo $status_filter === 'pending_plan' ? 'selected' : ''; ?>>รอแผน (อนุมัติ/ตัดงบ)</option>
                                <option value="pending_plan_clear" <?php echo $status_filter === 'pending_plan_clear' ? 'selected' : ''; ?>>รอแผนเคลียร์เงินยืม</option>
                                <option value="pending_finance" <?php echo $status_filter === 'pending_finance' ? 'selected' : ''; ?>>รอการเงินโอนเบิกจ่าย</option>
                                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>เสร็จสิ้น</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-filter"></i> กรอง</button>
                            <?php if(!empty($search) || !empty($status_filter) || !empty($type_filter)): ?>
                                <a href="tracking.php" class="btn btn-light"><i class="bi bi-x-circle"></i></a>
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
                                    <th class="py-3">ประเภทรายการ</th>
                                    <th class="py-3">โครงการ / แหล่งเงิน</th>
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
                                    <td>
                                        <?php echo BadgeHelper::getTypeBadge($t['transaction_type']); ?>
                                    </td>
                                    <td class="fw-bold text-dark">
                                        <?php if (empty($t['project_id'])): ?>
                                            <?php echo BadgeHelper::getFundingSourceBadge($t['funding_source_name'], $t['actual_funding_source_id']); ?>
                                        <?php else: ?>
                                            <div><?php echo htmlspecialchars($t['project_name']); ?></div>
                                            <?php if (!empty($t['funding_source_name'])): ?>
                                                <div class="mt-1"><?php echo BadgeHelper::getFundingSourceBadge($t['funding_source_name'], $t['actual_funding_source_id']); ?></div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="text-dark fw-medium"><?php echo htmlspecialchars($t['remark']); ?></div>
                                        <?php if (!empty($t['rejection_reason'])): ?>
                                            <div class="mt-1 small text-danger">
                                                <i class="bi bi-exclamation-triangle-fill"></i> เหตุผลที่ถูกตีกลับ: <?php echo htmlspecialchars($t['rejection_reason']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end fw-bold text-primary">
                                        ฿<?php echo number_format($t['actual_amount'] ?? $t['amount'], 2); ?>
                                    </td>
                                    <td class="text-center">
                                        <?php echo BadgeHelper::getStatusBadge($t['status']); ?>
                                    </td>
                                    <td class="text-end pe-4 text-muted small">
                                        <?php echo date('d/m/Y H:i', strtotime($t['updated_at'] ?? $t['created_at'])); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">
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
