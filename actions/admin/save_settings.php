<?php
// ไฟล์: actions/admin/save_settings.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Settings.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = 'ไม่มีสิทธิ์เข้าถึง';
    header("Location: ../../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $system_name = $_POST['system_name'] ?? 'MVC BUDGET PRO';
    $current_fiscal_year = $_POST['current_fiscal_year'] ?? '2569';
    $primary_color = $_POST['primary_color'] ?? '#3b82f6';
    $allow_borrow = isset($_POST['allow_borrow']) ? '1' : '0';

    Settings::set($conn, 'system_name', $system_name);
    Settings::set($conn, 'current_fiscal_year', $current_fiscal_year);
    Settings::set($conn, 'primary_color', $primary_color);
    Settings::set($conn, 'allow_borrow', $allow_borrow);
    
    // Create Audit Log
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("INSERT INTO audit_logs (transaction_id, project_id, user_id, action, created_at) VALUES (NULL, NULL, ?, 'Admin Updated System Settings', NOW())");
    if ($stmt) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
    }

    $_SESSION['success'] = 'บันทึกการตั้งค่าสำเร็จ';
} else {
    $_SESSION['error'] = 'Invalid Request';
}

header("Location: ../../views/admin/settings.php");
exit();
?>
