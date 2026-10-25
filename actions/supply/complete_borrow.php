<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('supply');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $transaction_id = !empty($_POST['transaction_id']) ? (int)$_POST['transaction_id'] : null;
    $actual_amount = isset($_POST['actual_amount']) ? Database::amount($_POST['actual_amount']) : null;
    $user_id = $_SESSION['user_id'] ?? null;
    
    // ตรวจสอบข้อมูล
    if (!$transaction_id || $actual_amount === null || $actual_amount < 0 || !$user_id) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน และจำนวนเงินต้องไม่ติดลบ';
        header('Location: ../../views/supply/purchases.php');
        exit();
    }
    
    try {
        // ส่งค่าใช้จ่ายจริงให้ Plan (ขั้นตอนเคลียร์เงินยืม)
        $transactionCtrl = new TransactionController($conn);
        $result = $transactionCtrl->supplyCompleteAndSendToPlan($transaction_id, $actual_amount, $user_id, true);
        
        if ($result) {
            // Update vendor name
            $vendor = $_POST['vendor_name'] ?? '';
            if (!empty($vendor)) {
                $stmt = $conn->prepare("UPDATE transactions SET remark = CONCAT(remark, ' (ผู้ขาย: ', ?, ')') WHERE id = ?");
                $stmt->bind_param("si", $vendor, $transaction_id);
                $stmt->execute();
            }
            $_SESSION['success'] = 'เคลียร์ยอดเงินยืมและส่งให้งานแผนตัดงบเสร็จสิ้น';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการบันทึกค่าใช้จ่าย';
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    }
} else {
    $_SESSION['error'] = 'Request ไม่ถูกต้อง';
}

header('Location: ../../views/supply/borrows_clear.php');
exit();
?>
