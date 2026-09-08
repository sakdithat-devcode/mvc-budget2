<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/CSRF.php';
require_once __DIR__ . '/../../models/Notification.php';

Auth::requireRole('supply');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateToken();
    $transaction_id = intval($_POST['transaction_id'] ?? 0);
    
    if ($transaction_id > 0) {
        $sql = "UPDATE transactions SET status = 'pending_plan', current_assignee = 'plan', updated_at = NOW() WHERE id = ? AND status = 'pending_supply'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $transaction_id);
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $_SESSION['success'] = 'ส่งเรื่องให้แผนดำเนินการต่อสำเร็จ';
            Notification::send($conn, 'plan', 'มีรายการขอจัดซื้อ/ยืมเงินจากพัสดุ', "มีรายการส่งจากพัสดุ รอแผนพิจารณาอนุมัติ/ตัดงบ", '../../views/plan/cut_budget.php');
        } else {
            $_SESSION['error'] = 'ไม่สามารถทำรายการได้ หรือรายการถูกส่งไปแล้ว';
        }
    }
}

header('Location: ../../views/supply/purchases.php');
exit;
