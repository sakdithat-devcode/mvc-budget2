<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');
$scope=Database::scope((string)($_POST['budget_scope']??'actual'));

if (isset($_POST['id'])) {
    $project_id = intval($_POST['id']);
    $is_ajax = !empty($_POST['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
    
    if ($project_id > 0) {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->deleteProject($project_id, $_SESSION['user_id'], $scope)) {
            $msg = 'ลบโครงการเรียบร้อยแล้ว';
            if ($is_ajax) { echo json_encode(['status' => 'success', 'message' => $msg]); exit(); }
            $_SESSION['success'] = $msg;
        } else {
            $msg = 'ไม่สามารถลบได้ (อาจมีการเบิกจ่ายไปแล้ว)';
            if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
            $_SESSION['error'] = $msg;
        }
    } else if (isset($is_ajax) && $is_ajax) {
        echo json_encode(['status' => 'error', 'message' => 'รหัสโครงการไม่ถูกต้อง']);
        exit();
    }
}

if (isset($is_ajax) && $is_ajax) {
    exit();
}

$redirect = Request::back('../../views/plan/manage_actual.php');
header("Location: " . $redirect);
exit;
?>
