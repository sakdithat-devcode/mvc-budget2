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
$page_title = 'ผู้ดูแลระบบ';

$message = '';
$messageType = 'info';
if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    $messageType='success';
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    $messageType='error';
    unset($_SESSION['error']);
}

// ดึงข้อมูลผู้ใช้ทั้งหมดจากฐานข้อมูล
$users = [];
try {
    $sql = "SELECT id, username, role, status, created_at FROM user WHERE is_deleted=0 ORDER BY created_at DESC";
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
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $messageType === 'error' ? 'danger' : ($messageType === 'success' ? 'success' : 'info') ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-<?= $messageType === 'error' ? 'exclamation-triangle-fill' : 'check-circle-fill' ?> fs-4 me-3"></i>
                        <div>
                            <h1 class="fw-bold mb-1 page-title"><?= $messageType === 'error' ? 'เกิดข้อผิดพลาด' : 'สำเร็จ' ?></h1>
                            <span><?= htmlspecialchars($message) ?></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0 fw-bold h4" style="color: var(--brand-dark);">Admin Dashboard - จัดการระบบ</h2>
            </div>
            
            <!-- Alerts handled by SweetAlert2 -->
            
            <!-- Admin Stats -->
            <div class="row mb-4 g-4">
                <div class="col-md-3">
                    <div class="card card-modern h-100 p-2">
                        <div class="card-body">
                            <h2 class="card-title text-muted fw-semibold h6">จำนวนผู้ใช้ทั้งหมด</h2>
                            <p class="text-primary fw-bold mb-0 h3 financial-number"><?php echo count($users); ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-modern h-100 p-2 border-start border-4 border-success">
                        <div class="card-body">
                            <h2 class="card-title text-muted fw-semibold h6">ผู้ใช้ที่ใช้งาน (Active)</h2>
                            <p class="text-success fw-bold mb-0 h3 financial-number">
                                <?php echo count(array_filter($users, function($u) { return $u['status'] === 'active'; })); ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-modern h-100 p-2 border-start border-4 border-danger">
                        <div class="card-body">
                            <h2 class="card-title text-muted fw-semibold h6">ผู้ใช้ที่ปิด (Inactive)</h2>
                            <p class="text-danger fw-bold mb-0 h3 financial-number">
                                <?php echo count(array_filter($users, function($u) { return $u['status'] === 'inactive'; })); ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-modern h-100 p-2 border-start border-4 border-info">
                        <div class="card-body">
                            <h2 class="card-title text-muted fw-semibold h6">จำนวนบทบาทระบบ</h2>
                            <h2 class="text-info fw-bold mb-0 h3">5</h2>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Users Table -->
            <div class="card card-modern mb-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2 class="fw-semibold mb-0 h5" style="color: var(--text-dark);">รายชื่อผู้ใช้งานระบบ</h2>
                        <a href="users.php" class="btn btn-primary px-4" style="border-radius: 8px;">
                            <i class="bi bi-person-plus me-2"></i> เพิ่มผู้ใช้ใหม่
                        </a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #f8fafc;">
                                <tr>
                                    <th class="text-muted fw-semibold">ID</th>
                                    <th class="text-muted fw-semibold">ชื่อผู้ใช้</th>
                                    <th class="text-muted fw-semibold">บทบาท</th>
                                    <th class="text-muted fw-semibold text-center">สถานะ</th>
                                    <th class="text-muted fw-semibold">วันที่สร้าง</th>
                                    <th class="text-muted fw-semibold text-end">การกระทำ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo htmlspecialchars($user['id']); ?></span></td>
                                    <td class="fw-medium text-dark d-flex align-items-center gap-2">
                                        <div class="avatar-circle" style="width: 32px; height: 32px; font-size: 0.85rem;">
                                            <?php echo htmlspecialchars(mb_substr($user['username'], 0, 1, 'UTF-8')); ?>
                                        </div>
                                        <?php echo htmlspecialchars($user['username']); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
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
                                    <td class="text-center">
                                        <?php if($user['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">
                                                <i class="bi bi-check-circle me-1"></i> ใช้งาน
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3">
                                                <i class="bi bi-x-circle me-1"></i> ปิดใช้งาน
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-warning" onclick="editUser(<?php echo $user['id']; ?>)">
                                            <i class="bi bi-pencil-square me-1"></i>แก้ไข
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- System Info -->
            <div class="card border-0 bg-light rounded-4">
                <div class="card-body p-4 d-flex align-items-center justify-content-between">
                    <div>
                        <h2 class="mb-1 fw-bold text-dark h6"><i class="bi bi-server me-2"></i> ข้อมูลระบบ (System Information)</h2>
                        <p class="text-muted small mb-0 mt-2">
                            <span class="me-3"><i class="bi bi-code-slash"></i> PHP: <?php echo phpversion(); ?></span>
                            <span class="me-3"><i class="bi bi-database"></i> MySQL: <?php echo $conn->server_info; ?></span>
                            <span><i class="bi bi-hdd-network"></i> Database: mvc_budget</span>
                        </p>
                    </div>
                    <div>
                        <span class="badge bg-secondary rounded-pill px-3">System Healthy</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function editUser(id) { window.location.href = 'users.php?edit=' + encodeURIComponent(id); }

        // SweetAlert2 Toast for Messages
        
    </script>
</body>
</html>
