<?php
// ไฟล์: actions/supply/create_transaction.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('supply');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $amount = Database::amount($_POST['amount'] ?? 0);
    $remark = trim($_POST['remark'] ?? '');
    $vendor = trim($_POST['vendor'] ?? '');
    $transaction_type = $_POST['transaction_type'] ?? 'purchase';
    $user_id = $_SESSION['user_id'];

    // ตรวจสอบข้อมูล
    if ($amount <= 0 || empty($remark)) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        header("Location: ../../views/supply/purchases.php");
        exit;
    }

    // เพิ่ม vendor ลงใน remark ถ้ามี
    $fullRemark = $remark;
    if (!empty($vendor) && $transaction_type === 'purchase') {
        $fullRemark .= ' | ผู้ขาย: ' . $vendor;
    }

    $transactionCtrl = new TransactionController($conn);
    if ($transactionCtrl->createTransaction(null, $user_id, $transaction_type, $amount, $fullRemark)) {
        if ($transaction_type === 'purchase') {
            $_SESSION['success'] = 'เพิ่มคำขอจัดซื้อเรียบร้อยแล้ว รายการจะถูกส่งไปให้แผนเพื่อเลือกโครงการตัดงบ';
        } else {
            $_SESSION['success'] = 'สร้างคำขอยืมเงินเรียบร้อยแล้ว - ส่งเรื่องไปยังแผน/การเงินแล้ว';
        }
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการสร้างรายการ';
    }
} else {
    $_SESSION['error'] = 'คำขอไม่ถูกต้อง';
}

header("Location: ../../views/supply/purchases.php");
exit;
?>
