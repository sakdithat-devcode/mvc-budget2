<?php
// ไฟล์: actions/supply/create_purchase.php
// พัสดุสร้างรายการจัดซื้อเอง (เพิ่มรายการจัดซื้อใหม่โดยฝ่ายพัสดุ)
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
    $user_id = $_SESSION['user_id'];

    // ตรวจสอบข้อมูล
    if ($amount <= 0 || empty($remark)) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        header("Location: ../../views/supply/purchases.php");
        exit;
    }

    // เพิ่ม vendor ลงใน remark ถ้ามี
    $fullRemark = $remark;
    if (!empty($vendor)) {
        $fullRemark .= ' | ผู้ขาย: ' . $vendor;
    }

    // สร้าง transaction (project_id เป็น null จะไปรอที่หน้าแผน)
    $transactionCtrl = new TransactionController($conn);
    if ($transactionCtrl->createTransaction(null, $user_id, 'purchase', $amount, $fullRemark)) {
        $_SESSION['success'] = 'เพิ่มคำขอจัดซื้อเรียบร้อยแล้ว รายการรอดำเนินการที่หน้า "บันทึกค่าใช้จ่ายจริง"';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการเพิ่มคำขอจัดซื้อ';
    }
} else {
    $_SESSION['error'] = 'คำขอไม่ถูกต้อง';
}

header("Location: ../../views/supply/purchases.php");
exit;
?>
