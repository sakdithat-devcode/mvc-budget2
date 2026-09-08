<?php
// ไฟล์: actions/plan/assign_project.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $transaction_id = !empty($_POST['transaction_id']) ? (int)$_POST['transaction_id'] : null;
    $project_id = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null;
    $amount = !empty($_POST['amount']) ? (float)$_POST['amount'] : null;
    $user_id = $_SESSION['user_id'] ?? null;
    
    if (!$transaction_id || !$amount || $amount <= 0 || !$user_id || !$project_id) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน และเลือกโครงการที่ต้องการตัดงบ';
    } else {
        try {
            $transactionCtrl = new TransactionController($conn);
            $result = $transactionCtrl->planAssignProjectAndCutBudget($transaction_id, $project_id, $amount, $user_id);
            
            if ($result) {
                $_SESSION['success'] = 'เลือกโครงการและตัดงบเสร็จสิ้น ส่งเรื่องให้การเงินแล้ว';
                header('Location: ../../views/plan/cut_budget.php');
                exit();
            } else {
                $_SESSION['error'] = 'เกิดข้อผิดพลาดในการตัดงบ (ข้อมูลคำขออาจไม่ถูกต้อง)';
            }
        } catch (Exception $e) {
            $_SESSION['error'] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
} else {
    $_SESSION['error'] = 'Request ไม่ถูกต้อง';
}

header('Location: ../../views/plan/cut_budget.php');
exit();
?>
