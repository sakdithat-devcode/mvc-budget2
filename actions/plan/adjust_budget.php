<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = intval($_POST['project_id'] ?? 0);
    $adjust_type = $_POST['adjust_type'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    
    if ($project_id > 0 && $amount > 0 && in_array($adjust_type, ['increase', 'decrease'])) {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->adjustBudget($project_id, $amount, $adjust_type, $_SESSION['user_id'])) {
            $_SESSION['success'] = "ปรับปรุงงบประมาณเรียบร้อยแล้ว";
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการปรับปรุงงบประมาณ";
        }
    } else {
        $_SESSION['error'] = "ข้อมูลไม่ถูกต้อง";
    }
}
header("Location: ../../views/plan/adjust_budget.php");
exit();
?>
