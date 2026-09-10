<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/AuditLog.php';

Auth::requireRole('finance');
$user_id = $_SESSION['user_id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $action = $_POST['action'] ?? '';

    try {
        $fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;
        
        if ($action === 'add') {
            $funding_source_id = (int)($_POST['funding_source_id'] ?? 2); // Default 2 for เงินรายได้สถานศึกษา
            $description = trim($_POST['description'] ?? '');
            $amount = (float)($_POST['amount'] ?? 0);
            $date_received = trim($_POST['date_received'] ?? date('Y-m-d'));

            if (empty($description) || $amount <= 0 || $fiscal_year_id <= 0) {
                $_SESSION['error'] = 'กรุณากรอกข้อมูลให้ครบถ้วนและจำนวนเงินต้องมากกว่า 0 (หรือยังไม่ได้เลือกปีงบประมาณ)';
            } else {
                $sql = "INSERT INTO incomes (funding_source_id, description, amount, date_received, fiscal_year_id) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isdsi", $funding_source_id, $description, $amount, $date_received, $fiscal_year_id);
                if ($stmt->execute()) {
                    $new_id = $conn->insert_id;
                    AuditLog::logAction($conn, null, null, $user_id, "เพิ่มรายรับ (ID: {$new_id}): {$description} จำนวน {$amount} บาท");
                    $_SESSION['success'] = 'เพิ่มข้อมูลรายรับเรียบร้อยแล้ว';
                } else {
                    $_SESSION['error'] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $conn->error;
                }
            }
        } elseif ($action === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            $funding_source_id = (int)($_POST['funding_source_id'] ?? 2);
            $description = trim($_POST['description'] ?? '');
            $amount = (float)($_POST['amount'] ?? 0);
            $date_received = trim($_POST['date_received'] ?? '');

            if ($id <= 0 || empty($description) || $amount <= 0) {
                $_SESSION['error'] = 'ข้อมูลไม่ครบถ้วนหรือไม่ถูกต้อง';
            } else {
                $sql = "UPDATE incomes SET funding_source_id = ?, description = ?, amount = ?, date_received = ? WHERE id = ? AND fiscal_year_id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("isdsii", $funding_source_id, $description, $amount, $date_received, $id, $fiscal_year_id);
                if ($stmt->execute()) {
                    AuditLog::logAction($conn, null, null, $user_id, "แก้ไขข้อมูลรายรับ (ID: {$id})");
                    $_SESSION['success'] = 'อัปเดตข้อมูลรายรับเรียบร้อยแล้ว';
                } else {
                    $_SESSION['error'] = 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: ' . $conn->error;
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            
            if ($id <= 0) {
                $_SESSION['error'] = 'ไม่พบรหัสรายการที่ต้องการลบ';
            } else {
                $sql = "DELETE FROM incomes WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    AuditLog::logAction($conn, null, null, $user_id, "ลบข้อมูลรายรับ (ID: {$id})");
                    $_SESSION['success'] = 'ลบข้อมูลรายรับเรียบร้อยแล้ว';
                } else {
                    $_SESSION['error'] = 'เกิดข้อผิดพลาดในการลบข้อมูล: ' . $conn->error;
                }
            }
        }
    } catch (Exception $e) {
        $_SESSION['error'] = 'Exception: ' . $e->getMessage();
    }
}

header("Location: ../../views/finance/manage_incomes.php");
exit();
?>
