<?php
// ไฟล์: actions/supply/create_transaction.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('supply');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = intval($_POST['project_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $remark = trim($_POST['remark'] ?? '');
    $vendor = trim($_POST['vendor'] ?? '');
    $transaction_type = $_POST['transaction_type'] ?? 'purchase';
    $user_id = $_SESSION['user_id'];

    // ตรวจสอบข้อมูล
    if ($project_id <= 0 || $amount <= 0 || empty($remark)) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        header("Location: ../../views/supply/purchases.php");
        exit;
    }

    // ตรวจสอบงบจัดสรรคงเหลือของโครงการ (งบจริง)
    $stmt = $conn->prepare("SELECT allocated_amount, actual_amount FROM projects WHERE id = ?");
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $proj = $stmt->get_result()->fetch_assoc();

    if (!$proj) {
        $_SESSION['error'] = 'ไม่พบข้อมูลโครงการ';
        header("Location: ../../views/supply/purchases.php");
        exit;
    }

    $remaining = $proj['allocated_amount'] - $proj['actual_amount'];
    if ($amount > $remaining) {
        $_SESSION['error'] = 'ยอดเงินเกินงบจริงคงเหลือที่ได้รับการจัดสรร (คงเหลือ ' . number_format($remaining, 2) . ' บาท)';
        header("Location: ../../views/supply/purchases.php");
        exit;
    }

    // เพิ่ม vendor ลงใน remark ถ้ามี
    $fullRemark = $remark;
    if (!empty($vendor) && $transaction_type === 'purchase') {
        $fullRemark .= ' | ผู้ขาย: ' . $vendor;
    }

    $transactionCtrl = new TransactionController($conn);
    if ($transactionCtrl->createTransaction($project_id, $user_id, $transaction_type, $amount, $fullRemark)) {
        if ($transaction_type === 'purchase') {
            $_SESSION['success'] = 'เพิ่มรายการจัดซื้อเรียบร้อยแล้ว - รายการจะปรากฏในหน้า "บันทึกค่าใช้จ่ายจริง" เพื่อบันทึกยอดจ่ายจริง';
        } else {
            $_SESSION['success'] = 'สร้างคำขอยืมเงินเรียบร้อยแล้ว - ส่งเรื่องไปยังการเงินแล้ว';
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
