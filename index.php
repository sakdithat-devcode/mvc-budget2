<?php
session_start();

// ถ้า login แล้ว ให้ redirect ไปตามบทบาท
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    $redirect_map = [
        'director' => 'views/director/index.php',
        'plan' => 'views/plan/index.php',
        'supply' => 'views/supply/index.php',
        'finance' => 'views/finance/index.php',
        'admin' => 'views/admin/index.php'
    ];
    
    $target = $redirect_map[$role] ?? 'auth/login.php';
    header("Location: $target");
    exit();
}

// ถ้ายังไม่ login ให้ไป login page
header("Location: auth/login.php");
exit();
?>
