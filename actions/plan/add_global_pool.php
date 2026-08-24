<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = floatval($_POST['amount'] ?? 0);
    $remark = trim($_POST['remark'] ?? '');
    $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 1; // Default or fetched from session
    
    if ($amount <= 0) {
        $_SESSION['error'] = 'ข้อมูลไม่ถูกต้อง กรุณาระบุจำนวนเงินที่มากกว่า 0';
    } else {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->addGlobalBudgetPool($fiscal_year_id, $amount, $remark, $_SESSION['user_id'])) {
            $_SESSION['success'] = 'นำเงินเข้าระบบกองกลางเรียบร้อยแล้ว';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการเพิ่มเงินเข้ากองกลาง';
        }
    }
}

header("Location: ../../views/plan/manage_estimated.php");
exit;
?>
