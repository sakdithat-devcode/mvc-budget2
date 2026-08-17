<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
require_once '../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('plan');

if (isset($_GET['id'])) {
    $transaction_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];
    
    // ตัดงบและส่งให้ Finance
    $transactionCtrl = new TransactionController($conn);
    $result = $transactionCtrl->planCutBudgetAndSendToFinance($transaction_id, $user_id);
    
    if ($result) {
        $_SESSION['success'] = 'ตัดงบเสร็จสิ้น และส่งให้ Finance';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการตัดงบ';
    }
} else {
    $_SESSION['error'] = 'ไม่พบรหัสรายการ';
}

header('Location: ../../views/plan/index.php');
exit();
?>
