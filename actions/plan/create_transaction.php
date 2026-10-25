<?php
// ไฟล์: actions/plan/create_transaction.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/TransactionController.php';

Auth::requireRole('plan');
Request::fail(410,'สร้างรายการจ่ายตรงหรือจัดซื้อที่เมนูงานโครงการและสถานะเงิน');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $project_id = intval($_POST['project_id']);
    $amount = floatval($_POST['amount']);
    $remark = $_POST['remark'] ?? '';
    $type = 'purchase'; // 'purchase' = จัดซื้อจัดจ้าง

    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("SELECT allocated_amount, actual_amount FROM projects WHERE budget_scope='actual' AND is_deleted=0 AND id = ?");
    $stmt->bind_param("i", $project_id);
    $stmt->execute();
    $proj = $stmt->get_result()->fetch_assoc();

    if (!$proj) {
        $_SESSION['error'] = 'ไม่พบข้อมูลโครงการ';
        $redirect = Request::back('../../views/plan/manage_actual.php');
        header("Location: " . $redirect);
        exit;
    }

    $remaining = $proj['allocated_amount'] - $proj['actual_amount'];
    if ($amount > $remaining) {
        $_SESSION['error'] = 'ยอดเงินที่ขอจัดซื้อเกินงบจัดสรรจริงที่เหลืออยู่ (' . number_format($remaining, 0) . ' บาท)';
        $redirect = Request::back('../../views/plan/manage_actual.php');
        header("Location: " . $redirect);
        exit;
    }

    $transactionCtrl = new TransactionController($conn);

    if ($transactionCtrl->createTransaction($project_id, $user_id, $type, $amount, $remark)) {
        $_SESSION['success'] = 'ส่งคำขอจัดซื้อไปยังพัสดุเรียบร้อยแล้ว';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการส่งคำขอจัดซื้อ';
    }
}

$redirect = Request::back('../../views/plan/manage_actual.php');
header("Location: " . $redirect);
exit;
?>
