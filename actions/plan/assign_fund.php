<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');
$scope=Database::scope((string)($_POST['budget_scope']??'actual'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = intval($_POST['project_id'] ?? 0);
    $funding_source_id = intval($_POST['funding_source_id'] ?? 0);
    
    if ($project_id > 0 && $funding_source_id > 0) {
        $budgetCtrl = new BudgetController($conn);
        $result = $budgetCtrl->assignProjectFundingSource($project_id, $funding_source_id, $_SESSION['user_id'], $scope);
        
        if ($result['success']) {
            echo json_encode(['status' => 'success', 'message' => $result['message']]);
        } else {
            echo json_encode(['status' => 'error', 'message' => $result['message']]);
        }
        exit();
    }
    echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน']);
    exit();
}
echo json_encode(['status' => 'error', 'message' => 'Invalid Request']);
exit();
?>
