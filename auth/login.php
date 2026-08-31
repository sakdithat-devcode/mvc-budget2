<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// ถ้า login แล้ว ให้ redirect ไปตามบทบาท
if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | ระบบบริหารจัดการงบประมาณ</title>
    <!-- Bootstrap 5 -->
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <!-- เรียกใช้ไฟล์ CSS ของเรา -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>

<div class="login-card">
    <div class="text-center mb-5">
        <h4 class="text-primary-dark fw-bold">ระบบจัดการงบประมาณ</h4>
        <p class="text-muted">กรุณาเข้าสู่ระบบเพื่อดำเนินการต่อ</p>
    </div>
    
    <?php
    if (isset($_SESSION['error_message'])) {
        echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($_SESSION['error_message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
        unset($_SESSION['error_message']);
    }
    if (isset($_GET['logout'])) {
        echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
        echo 'ออกจากระบบเสร็จสิ้น';
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
    }
    ?>
    
    <form action="process.php" method="POST">
    <?php require_once __DIR__ . '/../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

        <div class="mb-4">
            <label for="username" class="form-label">ชื่อผู้ใช้งาน</label>
            <input type="text" class="form-control" id="username" name="username" placeholder="กรุณาระบุชื่อผู้ใช้งาน" required>
        </div>
        <div class="mb-5">
            <label for="password" class="form-label">รหัสผ่าน</label>
            <input type="password" class="form-control" id="password" name="password" placeholder="กรุณาระบุรหัสผ่าน" required>
        </div>
        <button type="submit" class="btn btn-primary-dark w-100 py-2 fw-bold">เข้าสู่ระบบ</button>
    </form>
</div>

<!-- Bootstrap JS -->
<script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
