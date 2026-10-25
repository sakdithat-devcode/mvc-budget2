<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/Request.php';
require_once __DIR__ . '/CSRF.php';
final class Auth {
    public static function requireRole(string|array $role): void {
        if (!isset($_SESSION['user_id'])) {
            if (Request::isJson()) Request::fail(401,'กรุณาเข้าสู่ระบบ');
            header('Location: '.Request::basePath().'/auth/login.php'); exit;
        }
        if (!self::hasRole($role)) Request::fail(403,'คุณไม่มีสิทธิ์เข้าถึงรายการนี้');
        // ทุก action ที่เปลี่ยนข้อมูลต้องเป็น POST และมี CSRF
        $script=$_SERVER['SCRIPT_NAME']??'';
        if (str_contains($script,'/actions/') && !str_contains($script,'/actions/api/')) {
            if (($_SERVER['REQUEST_METHOD']??'GET')!=='POST') { header('Allow: POST'); Request::fail(405,'ต้องส่งคำขอด้วย POST'); }
            CSRF::validateToken();
            if ((str_contains($script,'/actions/plan/') || str_contains($script,'/actions/finance/') || str_contains($script,'/actions/supply/')) && !in_array(basename($script),['add_fiscal_year.php','set_active_fiscal_year.php','close_fiscal_year.php'],true)) {
                global $conn;
                require_once __DIR__.'/FiscalYear.php';
                if (FiscalYear::isClosed($conn,(int)($_SESSION['fiscal_year_id']??0))) Request::fail(409,'ปีงบประมาณนี้ปิดแล้ว ไม่สามารถแก้ไขได้');
            }
        }
    }
    public static function hasRole(string|array $role): bool { return isset($_SESSION['user_id']) && in_array($_SESSION['role']??'',(array)$role,true); }
    public static function user(): array { return ['id'=>$_SESSION['user_id']??null,'username'=>$_SESSION['username']??'Unknown','role'=>$_SESSION['role']??null]; }
}