<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $installments = $_POST['installments'] ?? [];
    
    $budgetCtrl = new BudgetController($conn);
    if ($budgetCtrl->saveInstallmentMatrix($installments, $_SESSION['user_id'])) {
        echo json_encode(['success' => true, 'message' => 'Autosave successful']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save data']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
