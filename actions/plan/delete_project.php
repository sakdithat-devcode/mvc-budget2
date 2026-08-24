<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if (isset($_GET['id'])) {
    $project_id = intval($_GET['id']);
    
    if ($project_id > 0) {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->deleteProject($project_id, $_SESSION['user_id'])) {
            $_SESSION['success'] = 'ลบโครงการเรียบร้อยแล้ว';
        } else {
            $_SESSION['error'] = 'ไม่สามารถลบได้ (อาจมีการเบิกจ่ายไปแล้ว)';
        }
    }
}

$redirect = $_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php';
header("Location: " . $redirect);
exit;
?>
