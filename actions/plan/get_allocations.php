<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

header('Content-Type: application/json');

$project_id = intval($_GET['project_id'] ?? 0);

if ($project_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid project ID']);
    exit;
}

$budgetCtrl = new BudgetController($conn);
$allocations = $budgetCtrl->getAllocations($project_id);

echo json_encode(['status' => 'success', 'data' => $allocations]);
exit;
?>
