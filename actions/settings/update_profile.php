<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/Upload.php';
require_once __DIR__.'/../../helpers/Database.php';
Auth::requireRole(['admin','director','plan','supply','finance']);
try {
    $file=Upload::save($_FILES['profile_image']??[],__DIR__.'/../../assets/images/profiles/',true);
    if (!$file) throw new RuntimeException('กรุณาเลือกรูปภาพ');
    Database::statement($conn,'UPDATE `user` SET profile_pic=? WHERE id=?',[$file,(int)$_SESSION['user_id']]);
    $_SESSION['settings_success']='เปลี่ยนรูปโปรไฟล์สำเร็จ';
} catch (Throwable $e) { $_SESSION['settings_error']=$e instanceof mysqli_sql_exception?'ไม่สามารถบันทึกข้อมูลได้':$e->getMessage(); }
header('Location: ../../views/settings/index_setting.php'); exit;