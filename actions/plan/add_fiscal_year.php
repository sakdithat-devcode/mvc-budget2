<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('plan', 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $year_name = isset($_POST['year_name']) ? (int)$_POST['year_name'] : 0;
    
    if ($year_name > 0) {
        // Check if year already exists
        $stmt_check = $conn->prepare("SELECT id FROM fiscal_years WHERE year_name = ?");
        $stmt_check->bind_param("i", $year_name);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['error'] = "ปีงบประมาณนี้มีอยู่แล้วในระบบ";
        } else {
            // Set all to inactive
            $conn->query("UPDATE fiscal_years SET is_active = 0");
            
            // Insert new year
            $stmt = $conn->prepare("INSERT INTO fiscal_years (year_name, is_active, is_closed) VALUES (?, 1, 0)");
            $stmt->bind_param("i", $year_name);
            
            if ($stmt->execute()) {
                $new_id = $conn->insert_id;
                
                // Update system setting
                $stmt_set = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = 'current_fiscal_year'");
                $year_str = (string)$year_name;
                $stmt_set->bind_param("s", $year_str);
                $stmt_set->execute();

                // Switch session to new year
                $_SESSION['fiscal_year_id'] = $new_id;
                $_SESSION['fiscal_year_name'] = $year_name;
                unset($_SESSION['fiscal_year_override']); // clear override if any
                
                $_SESSION['success'] = "เพิ่มและตั้งเป็นปีงบประมาณปัจจุบันสำเร็จ";
            } else {
                $_SESSION['error'] = "เกิดข้อผิดพลาดในการเพิ่มปีงบประมาณ: " . $conn->error;
            }
        }
    } else {
        $_SESSION['error'] = "กรุณากรอกตัวเลขปีงบประมาณที่ถูกต้อง";
    }
}
header("Location: " . $_SERVER['HTTP_REFERER']);
exit();
