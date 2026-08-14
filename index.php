<?php
session_start();

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/app/controllers/auth_controller.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (loginUser($username, $password)) {
        header('Location: index.php?page=dashboard');
        exit;
    }

    $_SESSION['login_error'] = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    header('Location: views/auth/login.php');
    exit;
}

if (($_GET['action'] ?? '') === 'logout') {
    logoutUser();
    header('Location: views/auth/login.php');
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: views/auth/login.php');
    exit;
}

$page = $_GET['page'] ?? 'dashboard';

switch ($page) {
    case 'manage_budget':
        require_once __DIR__ . '/views/plan/manage_budget.php';
        break;
    case 'budget_plan':
        require_once __DIR__ . '/views/plan/budget_plan.php';
        break;
    case 'dashboard':
    default:
        require_once __DIR__ . '/views/plan/dashboard.php';
        break;
}
