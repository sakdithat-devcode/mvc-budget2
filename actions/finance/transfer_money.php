<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('finance');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['transaction_id'])) {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $transaction_id = (int)$_POST['transaction_id'];
    $funding_source_id = !empty($_POST['funding_source_id']) ? (int)$_POST['funding_source_id'] : null;
    $user_id = $_SESSION['user_id'] ?? null;
    
    if ($transaction_id <= 0 || !$user_id) {
        $_SESSION['error'] = 'ข้อมูลรายการไม่ถูกต้อง';
    } else {
        try {
            // โอนเงินและเสร็จสิ้นรายการ
            $transactionCtrl = new TransactionController($conn);
            $result = $transactionCtrl->financeTransferMoneyAndComplete($transaction_id, $user_id, $funding_source_id);
            
            if ($result) {
                $_SESSION['success'] = "โอนเงินเรียบร้อยแล้ว";
            } else {
                $_SESSION['error'] = "ไม่สามารถโอนเงินได้ กรุณาลองใหม่อีกครั้ง";
            }
        } catch (Exception $e) {
            $_SESSION['error'] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
} else {
    $_SESSION['error'] = 'ไม่พบรหัสรายการ';
}

header('Location: ../../views/finance/transfer.php');
exit();
?>
