<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/Database.php';
$username = $argv[1] ?? '';
$role = $argv[2] ?? 'admin';
if (!preg_match('/^[a-zA-Z0-9_.-]{3,100}$/D', $username) || !in_array($role, ['admin','director','plan','supply','finance'], true)) {
    fwrite(STDERR, "Usage: php scripts/create_user.php USERNAME ROLE\nPassword: BUDGET_NEW_PASSWORD environment variable or interactive input.\n"); exit(1);
}
$password = getenv('BUDGET_NEW_PASSWORD');
if ($password === false) {
    fwrite(STDOUT, "Password (input is visible): ");
    $password = rtrim((string)fgets(STDIN), "\r\n");
}
try {
    if (mb_strlen($password) < 12) throw new RuntimeException('รหัสผ่านต้องยาวอย่างน้อย 12 ตัวอักษร');
    Database::statement($conn, 'INSERT INTO `user`(username,password,role) VALUES(?,?,?)', [$username, password_hash($password, PASSWORD_DEFAULT), $role]);
    echo "Created user: $username ($role)\n";
} catch (Throwable $e) { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }