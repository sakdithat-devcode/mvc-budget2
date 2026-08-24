<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transaction_id = $_POST['transaction_id'] ?? 0;
    $project_id = $_POST['project_id'] ?? null; // อาจจะเป็น null ถ้าเป็นยืมไปราชการแล้วไม่ให้เลือกโครงการ
    $amount = $_POST['amount'] ?? 0;
    $user_id = $_SESSION['user_id'];

    if ($transaction_id <= 0 || $amount <= 0) {
        $_SESSION['error'] = 'ข้อมูลไม่ถูกต้อง';
        header("Location: ../../views/plan/approve_borrow.php");
        exit;
    }

    // ถ้าเลือก "-- เลือกโครงการ --" (value="") ให้ส่งไปเป็น null (ในกรณีที่ยอมให้ไม่มีโครงการ)
    // แต่จาก UI เรา require project_id เอาไว้ จึงน่าจะบังคับให้เลือกเสมอ ยกเว้นบางประเภท
    if ($project_id === "") {
        $project_id = null;
    }

    $transactionCtrl = new TransactionController($conn);

    try {
        if ($transactionCtrl->planApproveBorrow($transaction_id, $project_id, $amount, $user_id)) {
            $_SESSION['success'] = 'อนุมัติเงินยืมและจองงบสำเร็จ ระบบได้ส่งเรื่องให้การเงินแล้ว';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการอนุมัติเงินยืม';
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'ข้อผิดพลาด: ' . $e->getMessage();
    }
}

header("Location: ../../views/plan/approve_borrow.php");
exit;
