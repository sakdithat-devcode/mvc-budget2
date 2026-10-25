<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');
$scope=Database::scope((string)($_POST['budget_scope']??'actual'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? 'bi-folder');
    $is_ajax = !empty($_POST['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
    
    if (empty($name)) {
        $msg = "กรุณากรอกชื่อหมวดหมู่";
        if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
        $_SESSION['error'] = $msg;
    } else {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->addCategory($name, $icon, $scope)) {
            $msg = "เพิ่มหมวดหมู่เรียบร้อยแล้ว";
            if ($is_ajax) { echo json_encode(['status' => 'success', 'message' => $msg]); exit(); }
            $_SESSION['success'] = $msg;
        } else {
            $msg = "เกิดข้อผิดพลาดในการเพิ่มหมวดหมู่";
            if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
            $_SESSION['error'] = $msg;
        }
    }
}
$redirect = Request::back('../../views/plan/manage_'.($scope==='estimated'?'estimated':'actual').'.php');
header("Location: " . $redirect);
exit();
?>
