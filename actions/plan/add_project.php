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
    
    try {
        if (empty($name) || empty($category_id) || $amount <= 0) {
            $_SESSION['error'] = "กรุณากรอกข้อมูลให้ครบถ้วนและจำนวนเงินต้องมากกว่า 0";
        } else {
            $budgetCtrl = new BudgetController($conn);
            $project_id = $budgetCtrl->addProject($category_id, $name, $amount, $_SESSION['user_id'] ?? 0);
            
            if ($project_id) {
                $_SESSION['success'] = "เพิ่มโครงการเรียบร้อยแล้ว";
            } else {
                $_SESSION['error'] = "เกิดข้อผิดพลาดในการเพิ่มโครงการ";
            }
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    }
    
    header('Location: ../../views/plan/index_plan.php');
    exit();
} else {
    header('Location: ../../views/plan/index_plan.php');
    exit();
}
?>
