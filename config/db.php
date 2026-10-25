<?php
if (PHP_SAPI !== 'cli' && getenv('DB_NAME')!=='mvc_budget_test' && is_file(__DIR__.'/../storage/maintenance.flag')) { http_response_code(503); header('Retry-After: 60'); exit('Budget workspace update in progress. Please try again shortly.'); }

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Bangkok');
require_once __DIR__ . '/../helpers/Settings.php';
require_once __DIR__ . '/../helpers/Database.php';
require_once __DIR__ . '/../helpers/Request.php';
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors','0');
    ini_set('log_errors','1');
    ini_set('error_log', __DIR__.'/../storage/app.log');
    set_exception_handler(function(Throwable $e): void {
        error_log((string)$e);
        $message=($e instanceof InvalidArgumentException || ($e instanceof RuntimeException && !($e instanceof mysqli_sql_exception)))?$e->getMessage():'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาตรวจบันทึกระบบ';
        if (Request::isJson()) Request::fail(422,$message);
        if (str_contains($_SERVER['SCRIPT_NAME']??'','/actions/')) {
            $_SESSION['error']=$message;
            header('Location: '.Request::back(Request::basePath().'/index.php')); exit;
        }
        Request::fail(500,'ไม่สามารถแสดงข้อมูลได้ กรุณาติดต่อผู้ดูแลระบบ');
    });
}
require_once __DIR__ . '/../helpers/FiscalYear.php';
$config = require __DIR__ . '/database.php';
try {
    $conn = new mysqli($config['host'], $config['username'], $config['password'], $config['database'], $config['port']);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
    // เลือกปีก่อนที่ Controller จะอ่านข้อมูล ไม่รอจนถึง navbar
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
        $stmt=$conn->prepare('SELECT role,status,is_deleted FROM `user` WHERE id=?');
        $stmt->bind_param('i',$_SESSION['user_id']); $stmt->execute();
        $current=$stmt->get_result()->fetch_assoc();
        if (!$current || $current['status']!=='active' || $current['is_deleted']) {
            $_SESSION=[]; session_regenerate_id(true);
            if(Request::isJson()) Request::fail(401,'บัญชีถูกปิดใช้งาน กรุณาเข้าสู่ระบบใหม่');
            header('Location: '.Request::basePath().'/auth/login.php'); exit;
        }
        $_SESSION['role']=$current['role'];
        FiscalYear::syncSession($conn);
    }
} catch (mysqli_sql_exception $e) {
    error_log('Database connection/setup: ' . $e->getMessage());
    if (PHP_SAPI === 'cli') {
        throw $e;
    }
    http_response_code(503);
    exit('ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาตรวจการตั้งค่าและติดตั้งฐานข้อมูลตาม README.md');
}