<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('supply');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $transaction_id = intval($_POST['transaction_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $remark = trim($_POST['remark'] ?? '');
    $user_id = $_SESSION['user_id'];

    if ($transaction_id <= 0 || $amount <= 0 || empty($remark)) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน และยอดตั้งไว้ต้องมากกว่า 0';
        header("Location: ../../views/supply/record_expense.php");
        exit;
    }

    $transactionCtrl = new TransactionController($conn);

    if ($transactionCtrl->editTransaction($transaction_id, $amount, $remark, $user_id)) {
        $_SESSION['success'] = 'แก้ไขรายการคำขอสำเร็จ';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการแก้ไขรายการคำขอ';
    }
}

header("Location: ../../views/supply/record_expense.php");
exit;
