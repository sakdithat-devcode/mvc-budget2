<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('supply');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $transaction_id = !empty($_POST['transaction_id']) ? (int)$_POST['transaction_id'] : null;
    $actual_amount = isset($_POST['actual_amount']) ? Database::amount($_POST['actual_amount']) : null;
    $user_id = $_SESSION['user_id'] ?? null;
    
    // ตรวจสอบข้อมูล
    if (!$transaction_id || $actual_amount === null || $actual_amount < 0 || !$user_id) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน และจำนวนเงินต้องไม่ติดลบ';
        header('Location: ../../views/supply/purchases.php');
        exit();
    }
    
    try {
        // ส่งค่าใช้จ่ายจริงให้ Plan
        $transactionCtrl = new TransactionController($conn);
        $result = $transactionCtrl->supplyCompleteAndSendToPlan($transaction_id, $actual_amount, $user_id);
        
        if ($result) {
            $_SESSION['success'] = 'บันทึกค่าใช้จ่ายและส่งให้ Plan เสร็จสิ้น';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการบันทึกค่าใช้จ่าย';
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    }
} else {
    $_SESSION['error'] = 'Request ไม่ถูกต้อง';
}

header('Location: ../../views/supply/purchases.php');
exit();
?>
