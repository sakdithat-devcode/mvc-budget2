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
    $project_name = !empty($_POST['project_name']) ? trim($_POST['project_name']) : null;
    $amount = !empty($_POST['amount']) ? (float)$_POST['amount'] : null;
    $user_id = $_SESSION['user_id'] ?? null;
    
    // ตรวจสอบข้อมูล
    if (!$category_id || !$project_name || !$amount || $amount <= 0) {
        $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วน และจำนวนเงินต้องมากกว่า 0';
        header('Location: ' . __DIR__ . '/../../views/plan/index.php');
        exit();
    }
    
    try {
        // สร้างโครงการ
        $budgetCtrl = new BudgetController($conn);
        $result = $budgetCtrl->addProject($category_id, $project_name, $amount, $user_id);
        
        if ($result) {
            $_SESSION['success'] = 'เพิ่มโครงการสำเร็จ';
        } else {
            $_SESSION['error'] = 'เกิดข้อผิดพลาดในการเพิ่มโครงการ';
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    }
    
    header('Location: ' . __DIR__ . '/../../views/plan/index.php');
    exit();
} else {
    header('Location: ' . __DIR__ . '/../../views/plan/index.php');
    exit();
}
?>
