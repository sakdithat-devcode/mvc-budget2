<?php
// ไฟล์: views/director/projects.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('director');

$budgetCtrl = new BudgetController($conn);
$projects = $budgetCtrl->getAllProjects() ?? [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โครงการทั้งหมด | ผู้บริหาร</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2 class="mb-4">โครงการทั้งหมด</h2>
            
            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>หมวดหมู่</th>
                            <th>ชื่อโครงการ</th>
                            <th>งบประมาณตั้งไว้</th>
                            <th>ใช้จ่ายจริง</th>
                            <th>คงเหลือ</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $proj): ?>
                        <tr>
                            <td><?php echo $proj['id']; ?></td>
                            <td><?php echo htmlspecialchars($proj['category_name'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($proj['name']); ?></td>
                            <td><?php echo number_format($proj['estimated_amount'], 2); ?></td>
                            <td><?php echo number_format($proj['actual_amount'], 2); ?></td>
                            <td>
                                <strong>
                                    <?php echo number_format($proj['estimated_amount'] - $proj['actual_amount'], 2); ?>
                                </strong>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $proj['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($proj['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($projects)): ?>
                        <tr><td colspan="7" class="text-center text-muted">ไม่มีโครงการ</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
