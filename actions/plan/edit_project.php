<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = intval($_POST['project_id'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    
    $funding_source_id = !empty($_POST['funding_source_id']) ? (int)$_POST['funding_source_id'] : null;
    $other_funding_source = !empty($_POST['other_funding_source']) ? trim($_POST['other_funding_source']) : null;
    $expenditure_type_id = !empty($_POST['expenditure_type_id']) ? (int)$_POST['expenditure_type_id'] : null;
    
    if ($project_id <= 0 || $category_id <= 0 || empty($name)) {
        $_SESSION['error'] = 'ข้อมูลไม่ถูกต้อง';
    } else {
        $is_valid = true;
        $period_amounts = isset($_POST['period_amounts']) && is_array($_POST['period_amounts']) ? $_POST['period_amounts'] : [];
        $total_new_amount = array_sum($period_amounts);
        
        $tracked_incomes = [2, 4, 5];
        if ($funding_source_id && in_array($funding_source_id, $tracked_incomes)) {
            $sql_inc = "SELECT SUM(amount) as total_received FROM incomes WHERE funding_source_id = ?";
            $stmt_inc = $conn->prepare($sql_inc);
            $stmt_inc->bind_param("i", $funding_source_id);
            $stmt_inc->execute();
            $inc = $stmt_inc->get_result()->fetch_assoc()['total_received'] ?? 0;

            $sql_alloc = "SELECT SUM(estimated_amount) as total_alloc FROM projects WHERE funding_source_id = ? AND id != ?";
            $stmt_alloc = $conn->prepare($sql_alloc);
            $stmt_alloc->bind_param("ii", $funding_source_id, $project_id);
            $stmt_alloc->execute();
            $alloc = $stmt_alloc->get_result()->fetch_assoc()['total_alloc'] ?? 0;

            if (($alloc + $total_new_amount) > $inc) {
                $_SESSION['error'] = "ล้มเหลว! ยอดแก้งบเกินเงินที่มีจริง (รับจริง: " . number_format($inc, 2) . ", โครงการอื่นจองแล้ว: " . number_format($alloc, 2) . ")";
                $is_valid = false;
            }
        }

        if ($is_valid) {
            $budgetCtrl = new BudgetController($conn);
            // We pass 0 for amount because saveInstallmentMatrix will recalculate and update estimated_amount
        if ($budgetCtrl->editProject($project_id, $category_id, $name, 0, $_SESSION['user_id'], $funding_source_id, $other_funding_source, $expenditure_type_id)) {
            
            // Save period amounts
            $period_amounts = isset($_POST['period_amounts']) && is_array($_POST['period_amounts']) ? $_POST['period_amounts'] : [];
            if (!empty($period_amounts)) {
                $dataToSave = [$project_id => $period_amounts];
                $budgetCtrl->saveInstallmentMatrix($dataToSave, $_SESSION['user_id']);
            }
            
            $_SESSION['success'] = 'แก้ไขโครงการเรียบร้อยแล้ว';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการแก้ไขโครงการ';
        }
        } // end is_valid
    }
}

$redirect = $_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_structure.php';
header("Location: " . $redirect);
exit;
?>
