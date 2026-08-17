<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
require_once '../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('finance');

if (isset($_GET['id'])) {
    $transaction_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];
    
    // โอนเงินและเสร็จสิ้นรายการ
    $transactionCtrl = new TransactionController($conn);
    $result = $transactionCtrl->financeTransferMoneyAndComplete($transaction_id, $user_id);
    
    if ($result) {
        $_SESSION['success'] = 'โอนเงินเสร็จสิ้น';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการโอนเงิน';
    }
} else {
    $_SESSION['error'] = 'ไม่พบรหัสรายการ';
}

header('Location: ../../views/finance/index.php');
exit();
?>
