<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');
$scope=Database::scope((string)($_POST['budget_scope']??'actual'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transaction_id = intval($_POST['transaction_id'] ?? 0);
    
    if ($transaction_id > 0) {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->deleteCentralFundTransaction($transaction_id, $_SESSION['user_id'], $scope)) {
            echo json_encode(['status' => 'success', 'message' => 'ลบรายการประวัติสำเร็จ']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถลบรายการประวัติได้']);
        }
        exit();
    }
    echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน']);
    exit();
}
echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
exit();
?>
