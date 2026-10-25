<?php
// ไฟล์: actions/finance/create_borrow.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('finance');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $project_id = intval($_POST['project_id'] ?? 0);
    $amount = Database::amount($_POST['amount'] ?? 0);
    $remark = trim($_POST['remark'] ?? '');
    $transaction_type = $_POST['transaction_type'] ?? 'borrow_trip';
    $funding_source_id = intval($_POST['funding_source_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($amount <= 0 || empty($remark) || $funding_source_id <= 0) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลและเลือกแหล่งเงินให้ครบถ้วน';
        header("Location: ../../views/finance/loans.php");
        exit;
    }

    $transactionCtrl = new TransactionController($conn);
    $txId = $transactionCtrl->financeCreateDirectBorrow($user_id, $transaction_type, $amount, $remark, $funding_source_id, $project_id ?: null);
    if ($txId) {
        $_SESSION['success'] = 'โอนเงินยืมสำเร็จ! ระบบได้ตัดยอดเงินจากแหล่งเงินที่เลือกเรียบร้อยแล้ว และส่งเรื่องต่อไปยังงานพัสดุเพื่อเตรียมเคลียร์บิล';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการทำรายการโอนเงินยืม';
    }
} else {
    $_SESSION['error'] = 'คำขอไม่ถูกต้อง';
}

header("Location: ../../views/finance/loans.php");
exit;
?>
