<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../index.php");
    exit();
}

require_once '../../helpers/CSRF.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {
    require_once __DIR__ . '/../helpers/CSRF.php';
    CSRF::validateToken();

    if (!isset($_POST['csrf_token']) || !CSRF::validateToken($_POST['csrf_token'])) {
        $_SESSION['settings_error'] = "คำขอไม่ถูกต้อง (Invalid CSRF Token)";
        header("Location: ../../views/settings/index_setting.php");
        exit();
    }
    
    $username = $_SESSION['username'];
    $file = $_FILES['profile_image'];
    
    // Check for errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['settings_error'] = "เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ";
        header("Location: ../../views/settings/index_setting.php");
        exit();
    }
    
    // Validate file type using server-side inspection
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($mime_type, $allowed_types)) {
        $_SESSION['settings_error'] = "อนุญาตเฉพาะไฟล์ JPG, PNG และ GIF เท่านั้น";
        header("Location: ../../views/settings/index_setting.php");
        exit();
    }
    
    // Process upload
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $username . '_' . time() . '.' . $ext;
    $target_dir = '../../assets/images/profiles/';
    
    if (move_uploaded_file($file['tmp_name'], $target_dir . $filename)) {
        // Update DB
        $stmt = $conn->prepare("UPDATE user SET profile_pic = ? WHERE username = ?");
        $stmt->bind_param("ss", $filename, $username);
        $stmt->execute();
        $_SESSION['settings_success'] = "เปลี่ยนรูปโปรไฟล์สำเร็จ";
    } else {
        $_SESSION['settings_error'] = "ไม่สามารถบันทึกไฟล์รูปภาพได้";
    }
    header("Location: ../../views/settings/index_setting.php");
    exit();
}
