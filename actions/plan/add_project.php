<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
require_once '../../controllers/BudgetController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = $_POST['category_id'] ?? null;
    $project_name = $_POST['project_name'] ?? null;
    $amount = $_POST['amount'] ?? null;
    $user_id = $_SESSION['user_id'];
    
    // ตรวจสอบข้อมูล
    if (!$category_id || !$project_name || !$amount) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        header('Location: ../../views/plan/index.php');
        exit();
    }
    
    // สร้างโครงการ
    $budgetCtrl = new BudgetController($conn);
    $result = $budgetCtrl->addProject($category_id, $project_name, $amount, $user_id);
    
    if ($result) {
        $_SESSION['success'] = 'เพิ่มโครงการสำเร็จ';
    } else {
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการเพิ่มโครงการ';
    }
    
    header('Location: ../../views/plan/index.php');
    exit();
} else {
    header('Location: ../../views/plan/index.php');
    exit();
}
?>
