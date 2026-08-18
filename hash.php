<?php
// ไฟล์นี้ใช้ชั่วคราวเพื่อสร้างรหัสผ่านแบบ Hash
$password = "1234";
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

echo "รหัสผ่านเดิม: " . $password . "<br><br>";
echo "รหัสผ่านที่เข้ารหัสแล้ว (คัดลอกข้อความด้านล่างนี้ไปใส่ในฐานข้อมูล): <br>";
echo "<strong>" . $hashed_password . "</strong>";
?>