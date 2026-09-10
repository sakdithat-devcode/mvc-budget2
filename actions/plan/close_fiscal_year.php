<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('plan', 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fiscal_year_id = isset($_POST['fiscal_year_id']) ? (int)$_POST['fiscal_year_id'] : 0;
    
    if ($fiscal_year_id > 0) {
        $stmt = $conn->prepare("UPDATE fiscal_years SET is_closed = 1 WHERE id = ?");
        $stmt->bind_param("i", $fiscal_year_id);
        if ($stmt->execute()) {
            $_SESSION['success'] = "ปิดปีงบประมาณสำเร็จ ข้อมูลในปีนี้จะไม่สามารถแก้ไขได้อีก";
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการปิดปีงบประมาณ";
        }
    }
}
header("Location: " . $_SERVER['HTTP_REFERER']);
exit();
