<?php
session_start();

// ถ้า login แล้ว ให้ redirect ไปตามบทบาท
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
    $redirect_map = [
        'director' => 'views/director/index_director.php',
        'plan' => 'views/shared/operations.php',
        'supply' => 'views/supply/purchases.php',
        'finance' => 'views/shared/operations.php?owner=payable',
        'admin' => 'views/admin/index_admin.php'
    ];
    
    $target = $redirect_map[$role] ?? 'auth/login.php';
    header("Location: $target");
    exit();
}

// ถ้ายังไม่ login ให้ไป login page
header("Location: auth/login.php");
exit();
?>
