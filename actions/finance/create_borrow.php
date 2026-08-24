<?php
// ไฟล์: actions/finance/create_borrow.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('finance');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = intval($_POST['project_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $remark = trim($_POST['remark'] ?? '');
    $transaction_type = $_POST['transaction_type'] ?? 'borrow_trip';
    $funding_source_id = intval($_POST['funding_source_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    if ($amount <= 0 || empty($remark)) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        header("Location: ../../views/finance/loans.php");
        exit;
    }
    
    // ตรวจสอบเงื่อนไขโครงการ
    if ($transaction_type === 'borrow_trip') {
        $project_id = null; // ยืมเงินราชการไม่ต้องมีโครงการ
    } else {
        if ($project_id <= 0) {
            $_SESSION['error'] = 'กรุณาเลือกโครงการสำหรับการยืมเงินโครงการ';
            header("Location: ../../views/finance/loans.php");
            exit;
        }
        
        // ตรวจสอบงบคงเหลือของโครงการ
        $stmt = $conn->prepare("SELECT allocated_amount, actual_amount FROM projects WHERE id = ?");
        $stmt->bind_param("i", $project_id);
        $stmt->execute();
        $proj = $stmt->get_result()->fetch_assoc();

        if (!$proj) {
            $_SESSION['error'] = 'ไม่พบข้อมูลโครงการ';
            header("Location: ../../views/finance/loans.php");
            exit;
        }

        $remaining = $proj['allocated_amount'] - $proj['actual_amount'];
        if ($amount > $remaining) {
            $_SESSION['error'] = 'ยอดเงินเกินงบจริงคงเหลือที่ได้รับการจัดสรร (คงเหลือ ' . number_format($remaining, 2) . ' บาท)';
            header("Location: ../../views/finance/loans.php");
            exit;
        }
    }

    $transactionCtrl = new TransactionController($conn);
    if ($transactionCtrl->createTransaction($project_id, $user_id, $transaction_type, $amount, $remark, $funding_source_id)) {
        $_SESSION['success'] = 'สร้างคำขอยืมเงินเรียบร้อยแล้ว - โปรดดำเนินการจ่ายเงินยืมในขั้นตอนถัดไป';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการสร้างรายการเงินยืม';
    }
} else {
    $_SESSION['error'] = 'คำขอไม่ถูกต้อง';
}

header("Location: ../../views/finance/loans.php");
exit;
?>
