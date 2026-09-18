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
    $amount = isset($_POST['amount']) && $_POST['amount'] !== '' ? (float)str_replace(',', '', $_POST['amount']) : null;
    $allocated_amount = isset($_POST['allocated_amount']) && $_POST['allocated_amount'] !== '' ? (float)str_replace(',', '', $_POST['allocated_amount']) : 0.0;
    
    $funding_source_id = !empty($_POST['funding_source_id']) ? (int)$_POST['funding_source_id'] : null;
    $other_funding_source = !empty($_POST['other_funding_source']) ? trim($_POST['other_funding_source']) : null;
    
    $period_id = !empty($_POST['period_id']) ? (int)$_POST['period_id'] : null;
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $is_ajax = !empty($_POST['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
    
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
    
    $attachment_file = null;
    if (isset($_FILES['attachment_file']) && $_FILES['attachment_file']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../../public/uploads/projects/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $filename = time() . '_' . basename($_FILES['attachment_file']['name']);
        if (move_uploaded_file($_FILES['attachment_file']['tmp_name'], $upload_dir . $filename)) {
            $attachment_file = $filename;
        }
    }
    
    try {
        if (empty($name) || empty($category_id) || $amount === null || $amount < 0) {
            $msg = "กรุณากรอกข้อมูลให้ครบถ้วน";
            if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
            $_SESSION['error'] = $msg;
        } else {
            $budgetCtrl = new BudgetController($conn);
            $project_id = $budgetCtrl->addProject($category_id, $name, $amount, $allocated_amount, $_SESSION['user_id'] ?? 0, $funding_source_id, $other_funding_source, $parent_id, $start_date, $end_date, $attachment_file);
            
            if ($project_id) {
                $msg = "เพิ่มโครงการเรียบร้อยแล้ว";
                if ($is_ajax) { echo json_encode(['status' => 'success', 'message' => $msg]); exit(); }
                $_SESSION['success'] = $msg;
            } else {
                $msg = "เกิดข้อผิดพลาดในการเพิ่มโครงการ";
                if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
                $_SESSION['error'] = $msg;
            }
        }
    } catch (Exception $e) {
        $msg = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
        $_SESSION['error'] = $msg;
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
