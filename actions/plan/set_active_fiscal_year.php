<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('plan', 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fiscal_year_id = isset($_POST['fiscal_year_id']) ? (int)$_POST['fiscal_year_id'] : 0;
    
    if ($fiscal_year_id > 0) {
        $stmt_check = $conn->prepare("SELECT year_name FROM fiscal_years WHERE id = ?");
        $stmt_check->bind_param("i", $fiscal_year_id);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $year_name = $row['year_name'];
            
            // Set all to inactive
            $conn->query("UPDATE fiscal_years SET is_active = 0");
            
            // Set selected to active
            $stmt = $conn->prepare("UPDATE fiscal_years SET is_active = 1 WHERE id = ?");
            $stmt->bind_param("i", $fiscal_year_id);
            $stmt->execute();
            
            // Update system setting
            $stmt_set = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'current_fiscal_year'");
            $year_str = (string)$year_name;
            $stmt_set->bind_param("s", $year_str);
            $stmt_set->execute();
            
            // Set current user's session to the new active year and remove override
            $_SESSION['fiscal_year_id'] = $fiscal_year_id;
            $_SESSION['fiscal_year_name'] = $year_name;
            unset($_SESSION['fiscal_year_override']);

            $_SESSION['success'] = "ตั้งเป็นปีงบประมาณปัจจุบันของระบบสำเร็จ ผู้ใช้อื่นจะเปลี่ยนตามโดยอัตโนมัติ";
        }
    }
}
header("Location: " . $_SERVER['HTTP_REFERER']);
exit();
