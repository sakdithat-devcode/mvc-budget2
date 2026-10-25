# MVC Budget

ระบบบริหารงบประมาณ PHP/MySQLi สำหรับผู้ดูแลระบบ ผู้บริหาร งานแผน งานพัสดุ และงานการเงิน

## สถานะเครื่องนี้

- ติดตั้งฐานข้อมูล `mvc_budget` แล้ว 15 ตาราง ไม่มีรายการการเงินตัวอย่างปะปน
- ปีงบประมาณเริ่มต้น **2570** ตามวันที่ 25 ตุลาคม 2569 ซึ่งอยู่ในปีงบประมาณที่เริ่มเดือนตุลาคม
- เปิดใช้งานที่ **http://localhost/mvc-budget2/**
- บัญชีเริ่มต้นชื่อ `admin` รหัสผ่านสุ่มอยู่ใน [storage/initial-admin.txt](storage/initial-admin.txt) ให้เปิดไฟล์จากเครื่องและเปลี่ยนรหัสผ่านหลังเข้าสู่ระบบ
- ฐานข้อมูล `mvc_budget_test` ใช้ทดสอบแยกจากฐานข้อมูลใช้งานจริง
- สำรองโค้ดก่อนแก้ที่ `storage/backups/source-20261025-120828/`
- ไฟล์ที่เลิกใช้ 49 ไฟล์อยู่ใน `storage/backups/unused-files/` รวมประมาณ 8.1 MiB เก็บไว้เพื่อย้อนกลับได้

## เอกสาร

- [คู่มือผู้ใช้](docs/user-guide.html)
- [ผลตรวจและรายการแก้ไข](docs/REVIEW.md)
- [SQL รวมสำหรับติดตั้งใหม่](database/mvc_budget.sql)
- [โครงสร้างตาราง](database/schema.sql) และ [ข้อมูลตั้งต้น](database/seed.sql)

## ติดตั้งบนเครื่องใหม่

ต้องใช้ PHP 8.0 ขึ้นไปพร้อม `mysqli`/mysqlnd, `mbstring`, `fileinfo` และ MySQL 8 หรือ MariaDB 10.4 ขึ้นไป ใช้ Apache 2.4 ที่อ่าน `.htaccess` ได้ ทดสอบจริงบน PHP 8.5.12 และ MariaDB 10.11.16

1. คัดลอกโปรเจกต์ไว้ใต้ document root และเปิด Apache กับ MySQL
2. ถ้าการเชื่อมต่อต่างจาก XAMPP มาตรฐาน ให้คัดลอก `config/database.local.example.php` เป็น `config/database.local.php` แล้วตั้งค่า ใช้ environment `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, `DB_NAME` ได้เช่นกัน โดย local config มีลำดับความสำคัญสูงกว่า environment
3. เปิด PowerShell ในโฟลเดอร์โปรเจกต์แล้วรัน:

```powershell
& C:/xampp/php/php.exe scripts/install.php
& C:/xampp/php/php.exe scripts/create_user.php admin admin
```

คำสั่งที่สองจะให้พิมพ์รหัสผ่าน ความยาวอย่างน้อย 12 ตัวอักษร ช่องรับของ CLI นี้มองเห็นข้อความที่พิมพ์ได้ หรือกำหนด `BUDGET_NEW_PASSWORD` ผ่าน environment เครื่องมือติดตั้งปฏิเสธฐานข้อมูลที่มีตารางอยู่แล้ว เพื่อไม่เปลี่ยนข้อมูลเดิม

ทางเลือก: นำเข้า `database/mvc_budget.sql` ด้วย phpMyAdmin สำหรับฐานข้อมูลใหม่ชื่อ `mvc_budget` แล้วรันเฉพาะ `scripts/create_user.php` เพื่อสร้างบัญชี ไม่มีรหัสผ่านสำเร็จรูปอยู่ใน SQL

เครื่องนี้ติดตั้งเสร็จแล้ว **ไม่ต้องรัน install ซ้ำ**

## เริ่มบันทึกข้อมูล

1. ล็อกอินเป็น admin แล้วสร้างผู้ใช้แต่ละฝ่ายที่เมนูจัดการผู้ใช้
2. งานแผนเพิ่มเงินกองกลางแยกตามแหล่งเงิน และแยกเงินประมาณการกับงบจัดสรรจริง
3. สร้างโครงการ ถ้ายังไม่เลือกแหล่งเงินถือเป็นรายการรอผูกแหล่งเงินและจะยังไม่ตัดกองกลาง
4. งานการเงินเพิ่มรายรับจริงสำหรับเงินรายได้สถานศึกษา ก่อนนำไปจ่ายเงินยืมหรือเบิกจ่าย
5. ทดสอบกระบวนการด้วยข้อมูลที่ตรวจสอบยอดได้ก่อนใช้กับงานจริง

## ตารางฐานข้อมูล

| ตาราง | หน้าที่ |
|---|---|
| `user` | บัญชี รหัสผ่าน hash บทบาท สถานะ และรูปโปรไฟล์ |
| `user_settings` | ฟอนต์ ธีม ภาษา และการแจ้งเตือนรายคน |
| `fiscal_years` | ปีงบประมาณ ปีปัจจุบัน และสถานะปิดปี |
| `system_settings` | ชื่อระบบ สี และการเปิดใช้เงินยืม |
| `funding_sources` | แหล่งเงิน โดย 1=เงินอุดหนุน 2=รายได้สถานศึกษา 3=อื่น ๆ |
| `budget_categories` | หมวดงบประมาณและลำดับแสดงผล |
| `budget_periods` | งวดเวลา เริ่มต้น 4 ไตรมาส |
| `projects` | โครงการ/โครงการย่อย งบประมาณ และยอดตัดงบ |
| `project_installments` | แจกแจงประมาณการแต่ละโครงการตามงวด |
| `transactions` | จัดซื้อ เงินยืม ยอดที่จ่าย และยอดที่กันงบไว้ |
| `incomes` | รายรับจริงตามแหล่งเงินและปี |
| `central_fund_transactions` | สมุดรายการเพิ่ม จัดสรร และคืนกองกลาง |
| `audit_logs` | ประวัติการดำเนินการ รวมประวัติระดับระบบ |
| `notifications` | การแจ้งเตือนตามผู้รับ/บทบาท/ปี |
| `notification_reads` | สถานะอ่านแยกรายคน ไม่กระทบคนอื่นในบทบาทเดียวกัน |

จำนวนเงินใช้ `DECIMAL(15,2)` และมี Foreign Key, Check Constraint, Unique Key โครงการ/งวด และดัชนีสำหรับค้นตามปีและขั้นตอน ระบบใช้ InnoDB และ UTF-8 (`utf8mb4`)

```mermaid
erDiagram
 fiscal_years ||--o{ projects : contains
 fiscal_years ||--o{ transactions : contains
 budget_categories ||--o{ projects : groups
 funding_sources ||--o{ projects : funds
 projects o|--o{ projects : parent
 projects o|--o{ transactions : charged
 projects ||--o{ project_installments : distributes
 budget_periods ||--o{ project_installments : schedules
 funding_sources ||--o{ incomes : receives
 projects o|--o{ central_fund_transactions : ledger
 user ||--o{ transactions : creates
 user ||--o{ audit_logs : performs
 user ||--o| user_settings : configures
 notifications ||--o{ notification_reads : read_status
 user ||--o{ notification_reads : reads
```

## หลักการยอดเงิน

- `projects.estimated_amount` คือยอดประมาณการ และต้องตรงกับผลรวมงวด
- `projects.allocated_amount` คืองบจัดสรรจริง
- `projects.actual_amount` คือยอดที่แผนตัดงบ/กันงบไว้ รวมเงินยืมที่อนุมัติแล้วและยังไม่เคลียร์ ไม่ใช่ยอดโอนธนาคารอย่างเดียว
- `transactions.budget_reserved_amount` ระบุส่วนที่รวมอยู่ในยอดตัดงบของโครงการ เพื่อคืนหรือปรับยอดได้ครั้งเดียว
- กองกลาง = เพิ่ม/ยอดตั้งต้น/คืน − จัดสรร แยกปี แหล่งเงิน และประเภทเงิน
- เงินคงเหลือที่อนุญาตให้โอนของแหล่งเงิน 1 อ้างงบจัดสรรของโครงการแหล่งเงิน 1 ตามแนวทางเดิมของโปรเจกต์ ส่วนแหล่งเงิน 2/3 อ้างรายรับจริงของแหล่งเงินนั้น
- เงินยืมที่โอนแล้วและยังไม่เคลียร์ กันเงินสดเต็มยอด แม้พัสดุบันทึกยอดใช้จริงแล้ว เงินทอนจะกลับเป็นยอดคงเหลือเมื่อแผนยืนยันเคลียร์
- เปลี่ยนแหล่งเงินของโครงการที่มีรายการแล้วไม่ได้ และรายการจ่ายแล้วต้องใช้โครงการจากแหล่งเงินเดียวกัน
- โครงการแม่รวมยอดจากลูกเท่านั้น ตั้งงบและเบิกจ่ายที่โครงการย่อย ระดับโครงการย่อยรองรับ 1 ชั้น และใช้หมวด/แหล่งเงินเดียวกับแม่
- จำนวนเงินยอมรับสตางค์ไม่เกิน 2 ตำแหน่ง ยอดใช้จริงเป็นศูนย์ได้ แต่ยอดคำขอและรายรับต้องมากกว่าศูนย์

## เครื่องมือตรวจสอบ

```powershell
& C:/xampp/php/php.exe scripts/inspect_database.php
& C:/xampp/php/php.exe scripts/inspect_database.php incomes
& C:/xampp/php/php.exe scripts/verify_database.php
```

ตัวตรวจความสอดคล้องตรวจยอดกันงบ งวด กองกลางติดลบ และการอ้างข้อมูลข้ามปี โดยไม่แก้ข้อมูลอัตโนมัติ

## ทดสอบ

ใช้เฉพาะฐานข้อมูลชื่อที่ลงท้าย `_test` สคริปต์ regression จะปฏิเสธฐานข้อมูลอื่น และเพิ่ม fixture ในปีใหม่ของฐานข้อมูลทดสอบทุกครั้ง

```powershell
$env:DB_NAME='mvc_budget_test'
# รัน install เฉพาะครั้งแรกที่ยังไม่มีฐานข้อมูลทดสอบ
& C:/xampp/php/php.exe scripts/install.php
& C:/xampp/php/php.exe tests/regression.php
& C:/xampp/php/php.exe scripts/verify_database.php
& 'C:/Program Files/nodejs/node.exe' tests/currency.test.cjs
# เปิดใน terminal อีกหน้าหนึ่ง โดยกำหนด DB_NAME เดียวกัน
& C:/xampp/php/php.exe -S 127.0.0.1:8097 -t .
# รันหลังเปิด server แล้ว
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tests/http_smoke.ps1
Remove-Item Env:DB_NAME
```

`http_smoke.ps1` ใช้บัญชี `test_admin`/`test_director`/`test_plan`/`test_finance`/`test_supply` ที่สร้างโดย regression พร้อมรหัสทดสอบเฉพาะฐานข้อมูลทดสอบ ห้ามย้ายบัญชีเหล่านี้ไปฐานข้อมูลจริง สคริปต์ HTTP ยังตรวจ syntax ของ JavaScript หลัง PHP render ด้วย Node.js ตาม path Windows ที่ระบุในไฟล์

## สำรองและสิ่งที่ยังไม่เชื่อมต่อ

- สำรองฐานข้อมูลจริงก่อนย้ายเครื่องหรืออัปเกรด โค้ดสำรองใน `storage/backups` เป็นการสำรองซอร์ส ไม่ใช่ข้อมูลรายการใน MySQL
- สคริปต์ migration เก่าที่มี `TRUNCATE` ถูกย้ายไปสำรอง ไม่ควรรันกับฐานข้อมูลใช้งานจริง
- โครงสร้างนี้สำหรับติดตั้งใหม่ ไม่ใช่ migration อัตโนมัติสำหรับฐานข้อมูลเก่าที่ไม่ทราบ schema
- การโอนเงินคือการบันทึกสถานะภายในระบบ ยังไม่เชื่อมธนาคารจริง
- ไม่มีบริการส่งอีเมล จึงปิดตัวเลือกอีเมลไว้ หน้าเว็บยังใช้ CDN สำหรับฟอนต์ ไอคอน SweetAlert2 และกราฟบางหน้า จึงยังต้องใช้อินเทอร์เน็ต
- ทดสอบธุรกรรม HTTP และ JavaScript แล้ว แต่ยังไม่ได้ทดสอบ layout ใน browser จริง การใช้งานพร้อมกันจำนวนมาก หรือ restore backup บนอีกเครื่อง
- การป้องกันการเข้าถึงโฟลเดอร์ภายในพึ่ง Apache `.htaccess` ถ้าเปลี่ยนเป็น Nginx หรือ PHP built-in server ต้องตั้งกฎปฏิเสธ `storage`, `config`, `database`, `scripts`, `tests`, `.git`, `.github`, `.vscode` เพิ่ม
## Separate estimated and actual budgets
The two menus now own independent categories, projects and central funds. Disbursement uses actual projects only; installments use estimated projects only. Existing databases must run scripts/split_budget_scopes.php after backup, rather than importing the fresh-install SQL. See [scope design, migration and tests](docs/BUDGET-SCOPES.md).

## Project operations and independent income
Plan starts direct payments and procurement from the operations menu. Income owns separate projects and central funds, linked once to finance receipts. Directors have a read-only live overview. See [workflow, migration and verification](docs/OPERATIONS-WORKFLOW.md).
