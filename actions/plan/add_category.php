<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'bi-folder');
    
    if (empty($name)) {
        $_SESSION['error'] = "กรุณากรอกชื่อหมวดหมู่";
    } else {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->addCategory($name, $icon)) {
            $_SESSION['success'] = "เพิ่มหมวดหมู่เรียบร้อยแล้ว";
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการเพิ่มหมวดหมู่";
        }
    }
}
$redirect = $_SERVER['HTTP_REFERER'] ?? '../../views/plan/categories.php';
header("Location: " . $redirect);
exit();
?>
