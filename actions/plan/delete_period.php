<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $budgetCtrl = new BudgetController($conn);
    
    if ($budgetCtrl->deletePeriod($id)) {
        $_SESSION['success'] = "ลบงวดเรียบร้อยแล้ว ยอดรวมของโครงการถูกอัปเดต";
    } else {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการลบงวด";
    }
}

$source = $_GET['source'] ?? '';
if ($source === 'manage_structure') {
    header("Location: ../../views/plan/manage_structure.php");
} else {
    header("Location: ../../views/plan/installments.php");
}
exit();
?>
