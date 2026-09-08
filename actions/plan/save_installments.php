<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $installments = $_POST['installments'] ?? [];
    
    $budgetCtrl = new BudgetController($conn);
    if ($budgetCtrl->saveInstallmentMatrix($installments, $_SESSION['user_id'])) {
        $_SESSION['success'] = "บันทึกข้อมูลตารางงบประมาณเรียบร้อยแล้ว";
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
    }
}
header("Location: ../../views/plan/installments.php");
exit();
?>
