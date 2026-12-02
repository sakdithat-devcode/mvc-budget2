<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
require_once '../../controllers/BudgetController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('director');

$user = Auth::user();
$budgetCtrl = new BudgetController($conn);

// ดึงรหัส category
$category_id = $_GET['category_id'] ?? null;

if (!$category_id) {
    header('Location: index.php');
    exit();
}

// ดึงโครงการตามหมวดหมู่
$projects = $budgetCtrl->getProjectsByCategory($category_id);
$page_title = 'เจาะลึกโครงการตามหมวดหมู่';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เจาะลึก | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <main class="content-wrapper">
            <a href="index_director.php" class="btn btn-outline-secondary mb-3"><i class="bi bi-arrow-left" aria-hidden="true"></i> ย้อนกลับ</a>
            <h1 class="page-title mb-4"><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h1>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>รหัส</th>
                                <th>ชื่อโครงการ</th>
                                <th>งบจัดสรรจริง</th>
                                <th>งบจริง</th>
                                <th>คงเหลือ</th>
                                <th>สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $project) : ?>
                            <tr>
                                <td>#<?php echo $project['id']; ?></td>
                                <td><?php echo htmlspecialchars($project['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo number_format($project['allocated_amount'], 2); ?></td>
                                <td><?php echo number_format($project['actual_amount'], 2); ?></td>
                                <td><?php echo number_format($project['allocated_amount'] - $project['actual_amount'], 2); ?></td>
                                <td>
                                    <?php if ($project['status'] == 'active') : ?>
                                    <span class="badge bg-success">ใช้งาน</span>
                                    <?php else : ?>
                                    <span class="badge bg-secondary">ไม่ใช้งาน</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (empty($projects)) : ?>
                <div class="alert alert-info text-center" role="alert">
                    ไม่มีโครงการในหมวดหมู่นี้
                </div>
                <?php endif; ?>
        </main>
    </div>

    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
