<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = intval($_POST['project_id'] ?? 0);
    $transaction_type = $_POST['transaction_type'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $remark = trim($_POST['remark'] ?? '');
    
    if ($project_id > 0 && $amount > 0 && in_array($transaction_type, ['purchase', 'borrow'])) {
        $transactionCtrl = new TransactionController($conn);
        if ($transactionCtrl->createTransaction($project_id, $_SESSION['user_id'], $transaction_type, $amount, $remark)) {
            $_SESSION['success'] = "สร้างรายการจองงบสำเร็จ";
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการสร้างรายการ";
        }
    } else {
        $_SESSION['error'] = "ข้อมูลไม่ถูกต้อง";
    }
}
header("Location: ../../views/plan/index_plan.php");
exit();
?>
