<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $name = !empty($_POST['name']) ? trim($_POST['name']) : null;
    $amount = !empty($_POST['amount']) ? (float)$_POST['amount'] : null;
    
    $funding_source_id = !empty($_POST['funding_source_id']) ? (int)$_POST['funding_source_id'] : null;
    $other_funding_source = !empty($_POST['other_funding_source']) ? trim($_POST['other_funding_source']) : null;
    $expenditure_type_id = !empty($_POST['expenditure_type_id']) ? (int)$_POST['expenditure_type_id'] : null;
    
    $period_id = !empty($_POST['period_id']) ? (int)$_POST['period_id'] : null;
    
    try {
        if (empty($name) || empty($category_id) || $amount < 0) {
            $_SESSION['error'] = "กรุณากรอกข้อมูลให้ครบถ้วน";
        } else {
            $is_valid = true;
            $tracked_incomes = [2, 4, 5];
            if ($funding_source_id && in_array($funding_source_id, $tracked_incomes)) {
                $sql_inc = "SELECT SUM(amount) as total_received FROM incomes WHERE funding_source_id = ?";
                $stmt_inc = $conn->prepare($sql_inc);
                $stmt_inc->bind_param("i", $funding_source_id);
                $stmt_inc->execute();
                $inc = $stmt_inc->get_result()->fetch_assoc()['total_received'] ?? 0;

                $sql_alloc = "SELECT SUM(estimated_amount) as total_alloc FROM projects WHERE funding_source_id = ?";
                $stmt_alloc = $conn->prepare($sql_alloc);
                $stmt_alloc->bind_param("i", $funding_source_id);
                $stmt_alloc->execute();
                $alloc = $stmt_alloc->get_result()->fetch_assoc()['total_alloc'] ?? 0;

                if (($alloc + $amount) > $inc) {
                    $_SESSION['error'] = "ล้มเหลว! ยอดตั้งโครงการเกินยอดเงินที่มีจริง (รับจริง: " . number_format($inc, 2) . ", ตั้งงบไปแล้ว: " . number_format($alloc, 2) . ")";
                    $is_valid = false;
                }
            }

            if ($is_valid) {
            $budgetCtrl = new BudgetController($conn);
            $project_id = $budgetCtrl->addProject($category_id, $name, $amount, $_SESSION['user_id'] ?? 0, $funding_source_id, $other_funding_source, $expenditure_type_id);
            
            if ($project_id) {
                if ($period_id) {
                    // จัดสรรงบลงงวดที่เลือกทันที
                    $budgetCtrl->savePeriodInstallments($period_id, [$project_id => $amount], $_SESSION['user_id'] ?? 0);
                }
                $_SESSION['success'] = "เพิ่มโครงการเรียบร้อยแล้ว";
            } else {
                $_SESSION['error'] = "เกิดข้อผิดพลาดในการเพิ่มโครงการ";
            }
            } // end is_valid
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    }
    
    $redirect = $_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_structure.php';
    header('Location: ' . $redirect);
    exit();
} else {
    $redirect = $_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_structure.php';
    header('Location: ' . $redirect);
    exit();
}
?>
