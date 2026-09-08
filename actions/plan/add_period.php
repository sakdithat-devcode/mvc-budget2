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
    
    if (empty($name)) {
        $_SESSION['error'] = "กรุณากรอกชื่องวด";
    } else {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->addPeriod($name)) {
            $_SESSION['success'] = "เพิ่มงวดใหม่เรียบร้อยแล้ว";
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการเพิ่มงวด";
        }
    }
}
header("Location: ../../views/plan/installments.php");
exit();
?>
