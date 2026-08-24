<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = intval($_POST['project_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $remark = trim($_POST['remark'] ?? '');
    
    if ($project_id <= 0 || $amount <= 0) {
        $_SESSION['error'] = 'ข้อมูลไม่ถูกต้อง กรุณาระบุจำนวนเงินที่มากกว่า 0';
    } else {
        $budgetCtrl = new BudgetController($conn);
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 1;
        $available_pool = $budgetCtrl->getAvailableGlobalPool($fiscal_year_id);
        
        if ($amount > $available_pool) {
            $_SESSION['error'] = 'ยอดเงินกองกลางไม่เพียงพอสำหรับการจัดสรร (คงเหลือ: ฿' . number_format($available_pool, 2) . ')';
        } else {
            if ($budgetCtrl->addAllocation($project_id, $amount, $remark, $_SESSION['user_id'])) {
                $_SESSION['success'] = 'จัดสรรเงินเข้าโครงการเรียบร้อยแล้ว';
            } else {
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการจัดสรรเงิน';
            }
        }
    }
}

header("Location: ../../views/plan/manage_structure.php");
exit;
?>
