<?php
// ไฟล์: actions/shared/reject_transaction.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole(['plan','finance']);
// Only allow 'plan' or 'finance' roles to reject
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['plan', 'finance'])) {
    $_SESSION['error'] = 'คุณไม่มีสิทธิ์ตีกลับเอกสาร';
    header("Location: ../../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $transaction_id = intval($_POST['transaction_id'] ?? 0);
    $reason = trim($_POST['rejection_reason'] ?? '');
    
    // Validate inputs
    if ($transaction_id <= 0 || empty($reason)) {
        $_SESSION['error'] = 'ข้อมูลไม่ครบถ้วน กรุณาระบุเหตุผลในการตีกลับ';
        
        // Redirect back to the correct page based on role
        if ($_SESSION['role'] === 'plan') {
            header("Location: ../../views/plan/cut_budget.php");
        } else {
            header("Location: ../../views/finance/transfer.php");
        }
        exit();
    }
    
    $transactionCtrl = new TransactionController($conn);
    $result = $transactionCtrl->rejectTransaction($transaction_id, $reason, $_SESSION['user_id'], $_SESSION['role']);
    
    if ($result) {
        $_SESSION['success'] = 'ตีกลับเอกสารเรียบร้อยแล้ว';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการตีกลับเอกสาร';
    }
    
    // Redirect back
    if ($_SESSION['role'] === 'plan') {
        header("Location: ../../views/plan/cut_budget.php");
    } else {
        header("Location: ../../views/finance/transfer.php");
    }
    exit();
}
?>
