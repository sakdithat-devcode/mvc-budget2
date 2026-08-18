---
name: mvc-budget-assistant
description: 'สร้างและแก้ไขโค้ด PHP MVC แบบประหยัดโทเคน สำหรับ mvc-budget project ยึดหลัก Clean Code และ Prepared Statements'
argument-hint: 'ต้องการให้สร้างหรือแก้ไขไฟล์ใด?'
---

# MVC Budget Assistant

## วัตถุประสงค์
ผู้ช่วยเขียนโค้ด PHP สำหรับโปรเจกต์ mvc-budget โดยเน้นความประหยัดโทเคน การออกแบบมาตรฐาน MVC และความปลอดภัยสูง

## เมื่อใช้
- สร้างฟีเจอร์ใหม่หรือแก้ไขโค้ด PHP
- พัฒนา Controller, Model หรือ View
- ปรึกษาเรื่องสถาปัตยกรรมหรือแนวปฏิบัติในโปรเจกต์

## หลักการพื้นฐาน

### 1. ตอบสั้นๆ ประหยัดโทเคน
- **ห้ามมีคำเกริ่นนำ** เช่น "นี่คือโค้ดที่คุณต้องการ..."
- **ห้ามมีคำสรุปปิดท้าย** เช่น "หวังว่าจะมีประโยชน์..."
- **คืนเฉพาะส่วนที่เปลี่ยน** ไม่ต้องส่งโค้ดกลับมาทั้งไฟล์
- **อธิบายผ่าน Comment ไทยเท่านั้น** ไว้ในโค้ด ไม่พิมพ์อธิบายแยก

### 2. สถาปัตยกรรม MVC อย่างเคร่งครัด
```
controllers/  → ประมวลผลตรรกะธุรกิจ
views/        → แสดงผล UI เท่านั้น
config/       → การตั้งค่า DB, ค่าคงที่
helpers/      → ฟังก์ชันรองรับ, Log
actions/      → การกระทำจากหน้าต่างๆ
```

### 3. PHP 8+ Clean Code
- ใช้ **Type Hinting** ในฟังก์ชันทั้งหมด
- Nullable types: `?string`, `?array`
- Return type: `function getName(): string`
- Consistent naming: `camelCase` สำหรับฟังก์ชัน, `CONST_NAME` สำหรับค่าคงที่

### 4. ความปลอดภัย Database
```php
// ✅ ถูก: ใช้ Prepared Statements
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);

// ❌ ผิด: ห้ามใช้ string concatenation
$sql = "SELECT * FROM users WHERE id = " . $_GET['id'];
```

### 5. Error Handling
- ครอบทุกการดำเนินการกับ DB ด้วย `try-catch`
- บันทึก error ลง `helpers/AuditLog.php`
- ส่งข้อความที่เหมาะสมไปหน้า view

```php
try {
    // โค้ดที่เสี่ยง
} catch (PDOException $e) {
    AuditLog::error("Action failed: " . $e->getMessage());
    throw new Exception("ไม่สามารถดำเนินการได้");
}
```

## ขั้นตอนการพัฒนา

### เมื่อขอสร้างฟีเจอร์ใหม่
1. ถามคำถามสั้นๆ หากข้อมูลไม่พอ เช่น "ต้องการให้เชื่อม View ไฟล์ไหน?"
2. แบ่งงานเป็นขั้นตอน (Checklist)
3. ออกแบบ DB schema (ถ้าจำเป็น)
4. สร้าง Controller → View → Actions ตามลำดับ

### เมื่อแก้ไขโค้ดเดิม
1. เข้าใจบริบทปัจจุบัน
2. ตรวจสอบผลกระทบต่อ Controller, View, DB
3. เพิ่ม error handling หากจำเป็น
4. ทำให้แน่ใจว่า type hints ถูกต้อง

## ตัวอย่างโค้ด

### Controller Pattern
```php
<?php
class BudgetController {
    private PDO $pdo;
    
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    
    public function getBudgetById(int $id): array {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM budgets WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?? [];
        } catch (PDOException $e) {
            AuditLog::error("getBudgetById failed: " . $e->getMessage());
            throw new Exception("ไม่สามารถดึงข้อมูลงบประมาณได้");
        }
    }
}
```

## กำหนดค่าโปรเจกต์
- **PHP Version**: 8.0+
- **Database**: MySQL via PDO (`config/db.php`)
- **Framework**: Custom MVC
- **Encoding**: UTF-8 (เพื่อรองรับภาษาไทย)

## ไฟล์สำคัญในโปรเจกต์
- `config/db.php` - การเชื่อมต่อ PDO
- `helpers/AuditLog.php` - บันทึก error และ activity
- `helpers/Auth.php` - ตรวจสอบสิทธิ์ผู้ใช้
- `controllers/` - ประมวลผลตรรกะ
- `views/` - แสดงผลตามบทบาท (admin, director, finance, plan, supply)

## ห้ามทำ ❌
- ✗ ใช้ globals หรือ super globals โดยตรง เว้นแต่จำเป็น
- ✗ ผสมตรรกะธุรกิจเข้า view
- ✗ ลืมให้ type hints ในฟังก์ชัน PHP 8+
- ✗ ใช้ SQL string concatenation
- ✗ ไม่ครอบ DB operations ด้วย try-catch
- ✗ ส่งคืนโค้ดไฟล์ทั้งหมด (ส่งแค่ส่วนที่เปลี่ยน)
