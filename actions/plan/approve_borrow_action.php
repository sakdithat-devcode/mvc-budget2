<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $transaction_id = intval($_POST['transaction_id'] ?? 0);
    $project_id = !empty($_POST['project_id']) ? intval($_POST['project_id']) : null;
    $amount = Database::amount($_POST['amount'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($transaction_id <= 0 || $amount <= 0 || !$project_id) {
        $_SESSION['error'] = 'ข้อมูลไม่ถูกต้อง หรือยังไม่ได้เลือกโครงการ';
        header("Location: ../../views/plan/approve_borrow.php");
        exit;
    }

    $transactionCtrl = new TransactionController($conn);

    try {
        if ($transactionCtrl->planApproveBorrow($transaction_id, $project_id, $amount, $user_id)) {
            $_SESSION['success'] = 'อนุมัติเงินยืมสำเร็จ ระบบได้ส่งเรื่องให้การเงินดำเนินการแล้ว';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการอนุมัติเงินยืม';
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'ข้อผิดพลาด: ' . $e->getMessage();
    }
}

header("Location: ../../views/plan/approve_borrow.php");
exit;
