<?php
session_start(); // เปิดใช้งาน session เพื่อเก็บสถานะการล็อกอิน
require_once '../config/db.php'; // เชื่อมต่อฐานข้อมูล

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // ค้นหาผู้ใช้งานในตาราง user
    $sql = "SELECT * FROM user WHERE username = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // ตรวจสอบรหัสผ่าน (ในที่นี้เปรียบเทียบตรงๆ ก่อน ถ้าทำระบบ Password Hash ต้องใช้ password_verify)
        if ($password === $user['password']) {
            // ล็อกอินสำเร็จ: เก็บข้อมูลลง session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];

            // เปลี่ยนเส้นทางไปตาม Role ของผู้ใช้
            header("Location: ../views/" . $user['role'] . "/index.php");
            exit();
        } else {
            echo "รหัสผ่านไม่ถูกต้อง!";
        }
    } else {
        echo "ไม่พบชื่อผู้ใช้งานนี้ในระบบ!";
    }
}
?>