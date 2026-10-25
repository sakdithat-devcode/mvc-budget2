<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Bangkok');
$config = require __DIR__ . '/../config/database.php';
try {
    if (!preg_match('/^[a-zA-Z0-9_]+$/D', $config['database'])) throw new RuntimeException('ชื่อฐานข้อมูลไม่ถูกต้อง');
    $conn = new mysqli($config['host'], $config['username'], $config['password'], '', $config['port']);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+07:00'");
    $name = $config['database'];
    $exists = $conn->query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '" . $conn->real_escape_string($name) . "'")->num_rows > 0;
    if ($exists) {
        $conn->select_db($name);
        if ($conn->query('SHOW TABLES')->num_rows > 0) throw new RuntimeException('ฐานข้อมูลมีตารางอยู่แล้ว เครื่องมือติดตั้งจะไม่เปลี่ยนข้อมูลเดิม');
    } else {
        $conn->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->select_db($name);
    }
    foreach (['schema.sql','workflows.sql','seed.sql'] as $file) {
        $conn->multi_query(file_get_contents(__DIR__ . '/../database/' . $file));
        do { if ($result = $conn->store_result()) $result->free(); } while ($conn->more_results() && $conn->next_result());
    }
    echo "Database installed: $name\nCreate an administrator using scripts/create_user.php.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}