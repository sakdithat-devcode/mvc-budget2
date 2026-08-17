<?php
session_start();
// ตรวจสอบสิทธิ์ว่าเป็น Admin หรือไม่ (ถ้าเราเพิ่ม role 'admin' แล้ว)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <title>Admin Dashboard</title>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <h3>ยินดีต้อนรับสู่ระบบหลังบ้าน (Admin)</h3>
            <p>เลือกเมนูด้านซ้ายเพื่อจัดการผู้ใช้งานหรือตรวจสอบรายการ</p>
        </div>
    </div>
</body>
</html>