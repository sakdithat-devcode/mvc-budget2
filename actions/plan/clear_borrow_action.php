<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $transaction_id = $_POST['transaction_id'] ?? 0;
    $user_id = $_SESSION['user_id'];

    if ($transaction_id <= 0) {
        $_SESSION['error'] = 'ข้อมูลไม่ถูกต้อง';
        header("Location: ../../views/plan/clear_borrow.php");
        exit;
    }

    $transactionCtrl = new TransactionController($conn);

    try {
        if ($transactionCtrl->planClearBorrow($transaction_id, $user_id)) {
            $_SESSION['success'] = 'ยืนยันเคลียร์เงินยืมสำเร็จ และคืนงบเข้าโครงการเรียบร้อยแล้ว';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการยืนยันเคลียร์เงินยืม';
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'ข้อผิดพลาด: ' . $e->getMessage();
    }
}

header("Location: ../../views/plan/clear_borrow.php");
exit;
