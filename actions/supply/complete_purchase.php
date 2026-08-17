<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
require_once '../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('supply');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $transaction_id = $_POST['transaction_id'] ?? null;
    $actual_amount = $_POST['actual_amount'] ?? null;
    $user_id = $_SESSION['user_id'];
    
    // ตรวจสอบข้อมูล
    if (!$transaction_id || !$actual_amount) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        header('Location: ../../views/supply/index.php');
        exit();
    }
    
    // ส่งค่าใช้จ่ายจริงให้ Plan
    $transactionCtrl = new TransactionController($conn);
    $result = $transactionCtrl->supplyCompleteAndSendToPlan($transaction_id, $actual_amount, $user_id);
    
    if ($result) {
        $_SESSION['success'] = 'บันทึกค่าใช้จ่ายและส่งให้ Plan เสร็จสิ้น';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการบันทึกค่าใช้จ่าย';
    }
} else {
    $_SESSION['error'] = 'Request ไม่ถูกต้อง';
}

header('Location: ../../views/supply/index.php');
exit();
?>
