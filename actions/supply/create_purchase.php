<?php
// ไฟล์: actions/supply/create_purchase.php
// พัสดุสร้างรายการจัดซื้อเอง (เพิ่มรายการจัดซื้อใหม่โดยฝ่ายพัสดุ)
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
    $user_id = $_SESSION['user_id'];

    // ตรวจสอบข้อมูล
    if ($project_id <= 0 || $amount <= 0 || empty($remark)) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        header("Location: ../../views/supply/purchases.php");
        exit;
    }

    // ตรวจสอบงบคงเหลือของโครงการ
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
    if (!empty($vendor)) {
        $fullRemark .= ' | ผู้ขาย: ' . $vendor;
    }

    // สร้าง transaction โดยตรง (status = pending_supply เพราะพัสดุสร้างเอง ต้องบันทึกยอดจริงก่อน)
    $transactionCtrl = new TransactionController($conn);
    if ($transactionCtrl->createTransaction($project_id, $user_id, 'purchase', $amount, $fullRemark)) {
        $_SESSION['success'] = 'เพิ่มรายการจัดซื้อเรียบร้อยแล้ว - รายการจะปรากฏในหน้า "บันทึกค่าใช้จ่ายจริง" เพื่อบันทึกยอดจ่ายจริง';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการเพิ่มรายการจัดซื้อ';
    }
} else {
    $_SESSION['error'] = 'คำขอไม่ถูกต้อง';
}

header("Location: ../../views/supply/purchases.php");
exit;
?>
