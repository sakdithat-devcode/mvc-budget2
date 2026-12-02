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
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <main class="content-wrapper production-pilot premium-tracking">
            <?php
            $pageDescription = 'ติดตามสถานะล่าสุดของรายการเบิกจ่ายและคำขอเงินยืมในปีงบประมาณที่เลือก';
            $pageAction = null;
            include __DIR__ . '/../../layouts/components/pilot-header.php';
            $statusCards = [
                'pending_supply' => ['box-seam', 'รอพัสดุดำเนินการ', $count_supply],
                'pending_plan' => ['calculator', 'รอแผนอนุมัติ/ตัดงบ', $count_plan],
                'pending_finance' => ['cash-stack', 'รอการเงินโอน', $count_finance],
                'completed' => ['check-circle', 'เสร็จสิ้นแล้ว', $count_completed],
            ];
            ?>
            <nav class="tracking-overview" aria-label="กรองตามสถานะการเบิกจ่าย">
                <?php foreach ($statusCards as $status => [$icon, $label, $count]): ?>
                    <a class="tracking-metric" href="tracking.php?status=<?= $status ?>" <?= $status_filter === $status ? 'aria-current="true"' : '' ?>>
                        <span class="tracking-label"><i class="bi bi-<?= $icon ?>" aria-hidden="true"></i><?= $label ?></span>
                        <span class="tracking-value"><?= (int)$count ?> <small>รายการ</small></span>
                        <i class="bi bi-chevron-right tracking-chevron" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </nav>
            <section class="pilot-panel" aria-labelledby="trackingListTitle">
                <div class="pilot-panel-heading"><h2 id="trackingListTitle">รายการเบิกจ่าย</h2><span class="pilot-count"><?= count($transactions) ?> รายการที่แสดง</span></div>
                    <form method="GET" action="tracking.php" class="tracking-toolbar" role="search">
                        <div class="col-md-4">
                            <label class="form-label text-muted small">ค้นหารายการ</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" name="search" class="form-control border-start-0 ps-0" placeholder="รหัสรายการ, ชื่อโครงการ, รายละเอียด..." value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small">ประเภทรายการ</label>
                            <select name="type" class="form-select">
                                <option value="">-- ประเภททั้งหมด --</option>
                                <option value="purchase" <?php echo $type_filter === 'purchase' ? 'selected' : ''; ?>>จัดซื้อจัดจ้าง (ปกติ)</option>
                                <option value="borrow_trip" <?php echo $type_filter === 'borrow_trip' ? 'selected' : ''; ?>>ยืมเงินไปราชการ</option>
                                <option value="borrow_project" <?php echo $type_filter === 'borrow_project' ? 'selected' : ''; ?>>ยืมเงินโครงการ</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small">สถานะ</label>
                            <select name="status" class="form-select">
                                <option value="">ทุกสถานะ</option>
                                <option value="pending_supply" <?= $status_filter === 'pending_supply' ? 'selected' : '' ?>>รอพัสดุดำเนินการ</option>
                                <option value="pending_plan" <?php echo $status_filter === 'pending_plan' ? 'selected' : ''; ?>>รอแผน (อนุมัติ/ตัดงบ)</option>
                                <option value="pending_plan_clear" <?php echo $status_filter === 'pending_plan_clear' ? 'selected' : ''; ?>>รอแผนเคลียร์เงินยืม</option>
                                <option value="pending_finance" <?php echo $status_filter === 'pending_finance' ? 'selected' : ''; ?>>รอการเงินโอนเบิกจ่าย</option>
                                <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>เสร็จสิ้น</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-filter"></i> กรอง</button>
                            <?php if(!empty($search) || !empty($status_filter) || !empty($type_filter)): ?>
                                <a href="tracking.php" class="btn btn-outline-secondary" aria-label="ล้างตัวกรอง"><i class="bi bi-x-circle"></i></a>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php if ($transactions): ?><div class="table-responsive">
                        <table class="table pilot-table tracking-table align-middle mb-0">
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
                                    <td class="text-end pilot-money">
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
                            </tbody>
                        </table>
                    </div>
                    <?php else:
                        $filtered = $search !== '' || $status_filter !== '' || $type_filter !== '';
                        $emptyState = [
                            'type' => $filtered ? 'search' : 'data',
                            'title' => $filtered ? 'ไม่พบรายการตามตัวกรอง' : 'ยังไม่มีรายการเบิกจ่าย',
                            'description' => $filtered ? 'เปลี่ยนคำค้นหรือล้างตัวกรองเพื่อดูรายการอื่น' : 'รายการจะแสดงที่นี่เมื่อมีคำขอในปีงบประมาณที่เลือก',
                        ];
                        include __DIR__ . '/../../layouts/components/pilot-empty.php';
                    endif; ?>
            </section>
        </main>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
