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
    $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;
    
    if (FiscalYear::isClosed($conn, $fiscal_year_id)) {
        $_SESSION['error'] = "ปีงบประมาณนี้ถูกปิดแล้ว ไม่สามารถคืนงบได้";
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
        exit();
    }
    
    CSRF::validateToken();

    $project_id = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null;
    $return_est = isset($_POST['return_estimated']) && $_POST['return_estimated'] !== '' ? (float)str_replace(',', '', $_POST['return_estimated']) : 0;
    $return_alloc = isset($_POST['return_allocated']) && $_POST['return_allocated'] !== '' ? (float)str_replace(',', '', $_POST['return_allocated']) : 0;
    $reason = !empty($_POST['reason']) ? trim($_POST['reason']) : 'คืนงบประมาณคงเหลือ';
    
    if (!$project_id || ($return_est <= 0 && $return_alloc <= 0)) {
        $_SESSION['error'] = "กรุณาระบุจำนวนเงินที่ต้องการคืนอย่างน้อย 1 รายการ";
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
        exit();
    }
    
    $budgetCtrl = new BudgetController($conn);
    $project = $budgetCtrl->getProjectDetail($project_id);
    
    if (!$project) {
        $_SESSION['error'] = "ไม่พบโครงการ";
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
        exit();
    }
    
    // Check constraints
    if ($return_est > $project['estimated_amount']) {
        $_SESSION['error'] = "ยอดคืนเงินประมาณการต้องไม่เกินงบประมาณการทั้งหมด";
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
        exit();
    }
    
    $max_alloc_return = $project['allocated_amount'] - $project['actual_amount'];
    if ($return_alloc > $max_alloc_return) {
        $_SESSION['error'] = "ยอดคืนงบจัดสรรต้องไม่เกินงบจัดสรรคงเหลือ (งบจัดสรร - ใช้จ่ายจริง)";
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
        exit();
    }
    
    try {
        $conn->begin_transaction();
        
        $new_est = $project['estimated_amount'] - $return_est;
        $new_alloc = $project['allocated_amount'] - $return_alloc;
        
        // Update project directly without editProject (so we can log custom transaction)
        $sql = "UPDATE projects SET estimated_amount = ?, allocated_amount = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ddi", $new_est, $new_alloc, $project_id);
        $stmt->execute();
        
        $fs = $project['funding_source_id'];
        
        if ($return_est > 0) {
            $budgetCtrl->addCentralFundTransaction($fiscal_year_id, $fs, 'estimated', 'return', $return_est, "คืนงบจากโครงการ: {$project['name']} ({$reason})", $project_id, $_SESSION['user_id']);
        }
        if ($return_alloc > 0) {
            $budgetCtrl->addCentralFundTransaction($fiscal_year_id, $fs, 'actual', 'return', $return_alloc, "คืนงบจากโครงการ: {$project['name']} ({$reason})", $project_id, $_SESSION['user_id']);
        }
        
        require_once __DIR__ . '/../../models/AuditLog.php';
        AuditLog::logAction($conn, null, $project_id, $_SESSION['user_id'], "คืนงบประมาณเข้ากองกลาง: {$project['name']}");
        
        $conn->commit();
        $_SESSION['success'] = "คืนงบประมาณเข้ากองกลางสำเร็จ";
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "เกิดข้อผิดพลาด: " . $e->getMessage();
    }
    
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '../../views/plan/manage_estimated.php'));
    exit();
} else {
    header('Location: ../../views/plan/manage_estimated.php');
    exit();
}
