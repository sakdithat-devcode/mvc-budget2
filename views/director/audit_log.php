<?php
// ไฟล์: views/director/audit_log.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('director');

// Fetch audit logs
$sql = "SELECT a.*, u.username, u.role, t.transaction_type, 
        COALESCE(p_trans.name, p_direct.name) as project_name 
        FROM audit_logs a
        LEFT JOIN user u ON a.user_id = u.id
        LEFT JOIN transactions t ON a.transaction_id = t.id
        LEFT JOIN projects p_trans ON t.project_id = p_trans.id
        LEFT JOIN projects p_direct ON a.project_id = p_direct.id
        ORDER BY a.created_at DESC
        LIMIT 200";
$result = $conn->query($sql);
$logs = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$page_title = 'ประวัติการตรวจสอบ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการตรวจสอบ (Audit Log) | ผู้บริหาร</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <h1 class="mb-4 page-title">📜 ประวัติการตรวจสอบ (Audit Log)</h1>
            
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>วันเวลา</th>
                            <th>ผู้ดำเนินการ</th>
                            <th>บทบาท</th>
                            <th>รายละเอียด</th>
                            <th>รายการที่เกี่ยวข้อง</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($log['username'] ?? 'Unknown'); ?></td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php echo ucfirst($log['role'] ?? '-'); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($log['action']); ?></td>
                            <td>
                                <?php if ($log['transaction_id']): ?>
                                    <small>รายการ (Tx) ID: <?php echo $log['transaction_id']; ?></small>
                                    <?php if ($log['project_name']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($log['project_name']); ?></small>
                                    <?php endif; ?>
                                <?php elseif ($log['project_id']): ?>
                                    <small>โครงการ ID: <?php echo $log['project_id']; ?></small>
                                    <?php if ($log['project_name']): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($log['project_name']); ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($logs)): ?>
                        <tr><td colspan="5" class="text-center text-muted">ไม่มีประวัติการกระทำ</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
