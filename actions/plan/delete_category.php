<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $category_id = (int)$_GET['id'];
    $budgetCtrl = new BudgetController($conn);
    
    if ($budgetCtrl->deleteCategory($category_id)) {
        $_SESSION['success'] = "ลบหมวดหมู่เรียบร้อยแล้ว";
    } else {
        $_SESSION['error'] = "ไม่สามารถลบหมวดหมู่นี้ได้ เนื่องจากมีโครงการที่กำลังใช้งานอยู่";
    }
} else {
    $_SESSION['error'] = "รหัสหมวดหมู่ไม่ถูกต้อง";
}

header("Location: ../../views/plan/categories.php");
exit();
?>
