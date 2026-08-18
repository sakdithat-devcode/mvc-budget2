<?php
// ไฟล์: views/admin/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

// ตรวจสอบสิทธิ์ admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

$message = '';
if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    unset($_SESSION['error']);
}

// ดึงข้อมูลผู้ใช้ทั้งหมดจากฐานข้อมูล
$users = [];
try {
    $sql = "SELECT id, username, role, status, created_at FROM user ORDER BY created_at DESC";
    $result = $conn->query($sql);
    $users = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
} catch (Exception $e) {
    $message = 'เกิดข้อผิดพลาด: ' . htmlspecialchars($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h2>Admin Dashboard - จัดการระบบ</h2>
            
            <?php if ($message): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Admin Stats -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">จำนวนผู้ใช้</h6>
                            <h3 class="text-primary"><?php echo count($users); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">ผู้ใช้ที่ใช้งาน</h6>
                            <h3 class="text-success">
                                <?php echo count(array_filter($users, function($u) { return $u['status'] === 'active'; })); ?>
                            </h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">ผู้ใช้ที่ปิด</h6>
                            <h3 class="text-danger">
                                <?php echo count(array_filter($users, function($u) { return $u['status'] === 'inactive'; })); ?>
                            </h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="card-title">บทบาท</h6>
                            <h3 class="text-info">5</h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Users Table -->
            <h5 class="mt-5">รายชื่อผู้ใช้งาน</h5>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>ชื่อผู้ใช้</th>
                            <th>บทบาท</th>
                            <th>สถานะ</th>
                            <th>วันที่สร้าง</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['id']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td>
                                <span class="badge bg-secondary">
                                    <?php 
                                    $roleNames = [
                                        'director' => '👔 ผู้บริหาร',
                                        'plan' => '🎯 งานแผน',
                                        'supply' => '📦 งานพัสดุ',
                                        'finance' => '💰 งานการเงิน',
                                        'admin' => '⚙️ Admin'
                                    ];
                                    echo $roleNames[$user['role']] ?? $user['role'];
                                    ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                    <?php echo $user['status'] === 'active' ? '✓ ใช้งาน' : '✗ ปิด'; ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editUser(<?php echo $user['id']; ?>)">
                                    ✏️ แก้ไข
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- System Info -->
            <div class="mt-5 p-3 bg-light rounded">
                <h6>ข้อมูลระบบ</h6>
                <p class="text-muted small">
                    PHP: <?php echo phpversion(); ?> | 
                    MySQL: <?php echo $conn->server_info; ?> | 
                    Database: mvc_budget
                </p>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function editUser(id) {
            alert('ยังไม่พร้อมแก้ไข (ID: ' + id + ')');
        }
    </script>
</body>
</html>
