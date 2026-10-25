<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $username = $_SESSION['username'];

    if (mb_strlen($new_password) < 12) { $_SESSION['settings_error']='รหัสผ่านต้องยาวอย่างน้อย 12 ตัวอักษร'; header('Location: ../../views/settings/index_setting.php'); exit; }
    if ($new_password !== $confirm_password) {
        $_SESSION['settings_error'] = "รหัสผ่านใหม่ไม่ตรงกัน";
        header("Location: ../../views/settings/index_setting.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT password FROM user WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result && password_verify($current_password, $result['password'])) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_stmt = $conn->prepare("UPDATE user SET password = ? WHERE username = ?");
        $update_stmt->bind_param("ss", $hashed_password, $username);
        $update_stmt->execute();
        $_SESSION['settings_success'] = "เปลี่ยนรหัสผ่านสำเร็จ";
    } else {
        $_SESSION['settings_error'] = "รหัสผ่านปัจจุบันไม่ถูกต้อง";
    }
    header("Location: ../../views/settings/index_setting.php");
    exit();
}
