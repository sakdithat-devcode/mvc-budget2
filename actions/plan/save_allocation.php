<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('plan');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_ids = $_POST['project_ids'] ?? [];
    $allocated_amounts = $_POST['allocated_amounts'] ?? [];

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("UPDATE projects SET allocated_amount = ? WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Prepare statement failed: " . $conn->error);
        }

        foreach ($project_ids as $p_id) {
            $p_id = intval($p_id);
            $amount = floatval($allocated_amounts[$p_id] ?? 0);
            
            $stmt->bind_param("di", $amount, $p_id);
            $stmt->execute();
        }

        $conn->commit();
        $_SESSION['success'] = 'บันทึกการจัดสรรงบประมาณเรียบร้อยแล้ว';
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = 'เกิดข้อผิดพลาดในการบันทึก: ' . $e->getMessage();
    }
} else {
    $_SESSION['error'] = 'คำขอไม่ถูกต้อง';
}

header("Location: ../../views/plan/allocate_budget.php");
exit;
?>
