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
    require_once __DIR__ . '/../../helpers/CSRF.php';
    require_once __DIR__ . '/../../helpers/FiscalYear.php';
    
    if (FiscalYear::isClosed($conn, $_SESSION['fiscal_year_id'] ?? 0)) {
        $_SESSION['error'] = "ไม่สามารถดำเนินการได้ เนื่องจากปีงบประมาณนี้ถูกปิดแล้ว";
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
        exit();
    }
    
    CSRF::validateToken();

    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $name = !empty($_POST['name']) ? trim($_POST['name']) : null;
    $amount = !empty($_POST['amount']) ? (float)$_POST['amount'] : null;
    $allocated_amount = !empty($_POST['allocated_amount']) ? (float)$_POST['allocated_amount'] : 0.0;
    
    $funding_source_id = !empty($_POST['funding_source_id']) ? (int)$_POST['funding_source_id'] : null;
    $other_funding_source = !empty($_POST['other_funding_source']) ? trim($_POST['other_funding_source']) : null;
    
    $period_id = !empty($_POST['period_id']) ? (int)$_POST['period_id'] : null;
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    try {
        if (empty($name) || empty($category_id) || $amount < 0) {
            $_SESSION['error'] = "กรุณากรอกข้อมูลให้ครบถ้วน";
        } else {
            $budgetCtrl = new BudgetController($conn);
            $project_id = $budgetCtrl->addProject($category_id, $name, $amount, $allocated_amount, $_SESSION['user_id'] ?? 0, $funding_source_id, $other_funding_source, $parent_id);
            
            if ($project_id) {
                $_SESSION['success'] = "เพิ่มโครงการเรียบร้อยแล้ว";
            } else {
                $_SESSION['error'] = "เกิดข้อผิดพลาดในการเพิ่มโครงการ";
            }
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    }
    
    $redirect = $_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php';
    header('Location: ' . $redirect);
    exit();
} else {
    $redirect = $_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php';
    header('Location: ' . $redirect);
    exit();
}
?>
