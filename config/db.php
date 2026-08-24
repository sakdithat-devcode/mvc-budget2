<?php
$host = 'localhost';
$username = 'root';
$password = '';
$dbname = 'mvc_budget';

// สร้างการเชื่อมต่อแบบ MySQLi
$conn = new mysqli($host, $username, $password, $dbname);

// ตรวจสอบว่าเชื่อมต่อสำเร็จหรือไม่
if ($conn->connect_error) {
    die("การเชื่อมต่อล้มเหลว: " . $conn->connect_error);
}

// ตั้งค่าให้รองรับภาษาไทย (สำคัญมากเพื่อไม่ให้สระหรือวรรณยุกต์เป็นภาษาต่างดาว)
$conn->set_charset("utf8mb4");

require_once __DIR__ . '/../helpers/Settings.php';
?>