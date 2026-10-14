<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_ajax = !empty($_POST['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');

    require_once __DIR__ . '/../../helpers/CSRF.php';
    require_once __DIR__ . '/../../helpers/FiscalYear.php';
    
    $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;
    if (FiscalYear::isClosed($conn, $fiscal_year_id)) {
        $msg = 'ไม่สามารถดำเนินการได้ เนื่องจากปีงบประมาณนี้ถูกปิดแล้ว';
        if ($is_ajax) { 
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => $msg]); 
            exit(); 
        }
        $_SESSION['error'] = $msg;
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
        exit();
    }
    
    CSRF::validateToken();

    $project_id = intval($_POST['project_id'] ?? 0);
    $category_id = intval($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $amount = floatval(str_replace(',', '', $_POST['amount'] ?? '0'));
    $allocated_amount = isset($_POST['allocated_amount']) && $_POST['allocated_amount'] !== '' ? floatval(str_replace(',', '', $_POST['allocated_amount'])) : 0.0;
    
    $funding_source_id = !empty($_POST['funding_source_id']) ? (int)$_POST['funding_source_id'] : null;
    $other_funding_source = !empty($_POST['other_funding_source']) ? trim($_POST['other_funding_source']) : null;
    $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;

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
        if ($project_id <= 0 || $category_id <= 0 || empty($name)) {
            $msg = 'ข้อมูลไม่ถูกต้อง กรุณากรอกชื่อโครงการและเลือกหมวดหมู่ให้ครบถ้วน';
            if ($is_ajax) { 
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['status' => 'error', 'message' => $msg]); 
                exit(); 
            }
            $_SESSION['error'] = $msg;
        } else {
            $budgetCtrl = new BudgetController($conn);
            if ($budgetCtrl->editProject($project_id, $category_id, $name, $amount, $allocated_amount, $_SESSION['user_id'] ?? 0, $funding_source_id, $other_funding_source, $parent_id, $start_date, $end_date, $attachment_file)) {
                $msg = 'แก้ไขโครงการเรียบร้อยแล้ว';
                if ($is_ajax) { 
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['status' => 'success', 'message' => $msg]); 
                    exit(); 
                }
                $_SESSION['success'] = $msg;
            } else {
                $msg = 'เกิดข้อผิดพลาดในการแก้ไขโครงการ';
                if ($is_ajax) { 
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['status' => 'error', 'message' => $msg]); 
                    exit(); 
                }
                $_SESSION['error'] = $msg;
            }
        }
    } catch (\Throwable $e) {
        $msg = $e->getMessage();
        if ($is_ajax) { 
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['status' => 'error', 'message' => $msg]); 
            exit(); 
        }
        $_SESSION['error'] = $msg;
    }
}

if (isset($is_ajax) && $is_ajax) {
    exit(); // Just in case
}

$redirect = $_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php';
header("Location: " . $redirect);
exit;
?>
