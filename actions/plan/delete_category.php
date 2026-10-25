<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');
$scope=Database::scope((string)($_POST['budget_scope']??'actual'));

if (isset($_POST['id']) && is_numeric($_POST['id'])) {
    $category_id = (int)$_POST['id'];
    $budgetCtrl = new BudgetController($conn);
    $is_ajax = !empty($_POST['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
    
    if ($budgetCtrl->deleteCategory($category_id, $scope)) {
        $msg = "ลบหมวดหมู่เรียบร้อยแล้ว";
        if ($is_ajax) { echo json_encode(['status' => 'success', 'message' => $msg]); exit(); }
        $_SESSION['success'] = $msg;
    } else {
        $msg = "ไม่สามารถลบหมวดหมู่นี้ได้ เนื่องจากมีโครงการที่กำลังใช้งานอยู่";
        if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
        $_SESSION['error'] = $msg;
    }
} else {
    $is_ajax = !empty($_POST['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
    $msg = "รหัสหมวดหมู่ไม่ถูกต้อง";
    if (isset($is_ajax) && $is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
    $_SESSION['error'] = $msg;
}

if (isset($is_ajax) && $is_ajax) {
    exit();
}

header("Location: ../../views/plan/manage_actual.php");
exit();
?>
