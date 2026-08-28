<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('plan');

if (isset($_GET['id'])) {
    $transaction_id = (int)$_GET['id'];
    $user_id = $_SESSION['user_id'] ?? null;
    
    if ($transaction_id <= 0 || !$user_id) {
        $_SESSION['error'] = 'ข้อมูลรายการไม่ถูกต้อง';
    } else {
        try {
            // ตัดงบและส่งให้ Finance
            $transactionCtrl = new TransactionController($conn);
            $result = $transactionCtrl->planCutBudgetAndSendToFinance($transaction_id, $user_id);
            
            if ($result) {
                $_SESSION['success'] = 'ตัดงบเสร็จสิ้น และส่งให้ Finance';
                header('Location: ../../views/plan/slip.php?id=' . $transaction_id);
                exit();
            } else {
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการตัดงบ';
            }
        } catch (Exception $e) {
            $_SESSION['error'] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
} else {
    $_SESSION['error'] = 'ไม่พบรหัสรายการ';
}


header('Location: ../../views/plan/cut_budget.php');
exit();
?>
