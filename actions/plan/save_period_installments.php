<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $period_id = intval($_POST['period_id'] ?? 0);
    $amounts = $_POST['amounts'] ?? [];
    
    if ($period_id > 0 && !empty($amounts)) {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->savePeriodInstallments($period_id, $amounts, $_SESSION['user_id'])) {
            $_SESSION['success'] = "บันทึกข้อมูลการจัดสรรงวดเรียบร้อยแล้ว";
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการบันทึกข้อมูลงวด";
        }
    } else {
        $_SESSION['error'] = "ข้อมูลไม่ครบถ้วน กรุณาเลือกงวดให้ถูกต้อง";
    }
}

header("Location: ../../views/plan/manage_estimated.php");
exit();
?>
