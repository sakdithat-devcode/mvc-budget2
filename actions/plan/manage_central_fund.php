<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';
require_once __DIR__ . '/../../helpers/CSRF.php';
require_once __DIR__ . '/../../helpers/FiscalYear.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $is_ajax = !empty($_POST['ajax']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');
    $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;
    
    if (FiscalYear::isClosed($conn, $fiscal_year_id)) {
        $msg = "ปีงบประมาณนี้ถูกปิดแล้ว ไม่สามารถเพิ่มเงินกองกลางได้";
        if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
        $_SESSION['error'] = $msg;
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
        exit();
    }
    
    CSRF::validateToken();

    $funding_source_id = !empty($_POST['funding_source_id']) ? (int)$_POST['funding_source_id'] : null;
    $amount_type = !empty($_POST['amount_type']) && in_array($_POST['amount_type'], ['estimated', 'actual']) ? $_POST['amount_type'] : null;
    $amount = isset($_POST['amount']) && $_POST['amount'] !== '' ? (float)str_replace(',', '', $_POST['amount']) : null;
    $description = isset($_POST['description']) && trim($_POST['description']) !== '' ? trim($_POST['description']) : null;
    
    if (!$funding_source_id || !$amount_type || $amount === null || $amount <= 0 || $description === null) {
        $msg = "กรุณากรอกข้อมูลให้ครบถ้วนและถูกต้อง (ยอดเงินต้องมากกว่า 0)";
        if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
        $_SESSION['error'] = $msg;
    } else {
        try {
            $budgetCtrl = new BudgetController($conn);
            $success = $budgetCtrl->addCentralFundTransaction(
                $fiscal_year_id,
                $funding_source_id,
                $amount_type,
                'add',
                $amount,
                $description,
                null,
                $_SESSION['user_id']
            );
            
            if ($success) {
                $msg = "เพิ่มเงินเข้ากองกลางสำเร็จ";
                if ($is_ajax) { echo json_encode(['status' => 'success', 'message' => $msg]); exit(); }
                $_SESSION['success'] = $msg;
            } else {
                $msg = "เกิดข้อผิดพลาดในการเพิ่มเงินเข้ากองกลาง";
                if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
                $_SESSION['error'] = $msg;
            }
        } catch (Exception $e) {
            $msg = $e->getMessage();
            if ($is_ajax) { echo json_encode(['status' => 'error', 'message' => $msg]); exit(); }
            $_SESSION['error'] = $msg;
        }
    }
    
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
    exit();
} else {
    header('Location: ../../views/plan/manage_estimated.php');
    exit();
}
