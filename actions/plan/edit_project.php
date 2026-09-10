<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    require_once __DIR__ . '/../../helpers/FiscalYear.php';
    
    if (FiscalYear::isClosed($conn, $_SESSION['fiscal_year_id'] ?? 0)) {
        $_SESSION['error'] = 'ไม่สามารถดำเนินการได้ เนื่องจากปีงบประมาณนี้ถูกปิดแล้ว';
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
        exit();
    }
    
    CSRF::validateToken();

    $project_id = intval($_POST['project_id'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $allocated_amount = isset($_POST['allocated_amount']) ? floatval($_POST['allocated_amount']) : 0;
    
    $funding_source_id = !empty($_POST['funding_source_id']) ? (int)$_POST['funding_source_id'] : null;
    $other_funding_source = !empty($_POST['other_funding_source']) ? trim($_POST['other_funding_source']) : null;
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;

    if ($project_id <= 0 || $category_id <= 0 || empty($name)) {
        $_SESSION['error'] = 'ข้อมูลไม่ถูกต้อง';
    } else {
        $budgetCtrl = new BudgetController($conn);
        if ($budgetCtrl->editProject($project_id, $category_id, $name, $amount, $allocated_amount, $_SESSION['user_id'], $funding_source_id, $other_funding_source, $parent_id)) {
            $_SESSION['success'] = 'แก้ไขโครงการเรียบร้อยแล้ว';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการแก้ไขโครงการ';
        }
    }
}

$redirect = $_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php';
header("Location: " . $redirect);
exit;
?>
