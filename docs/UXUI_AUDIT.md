# MVC-BUDGET2 · UX/UI Audit

Milestone A · 30 พฤศจิกายน 2569 · ตรวจโค้ดใน working tree ปัจจุบันและรัน baseline โดยไม่แก้หน้าเว็บ

## โครงสร้างและขอบเขตผลกระทบ

| ชั้นระบบ | สภาพปัจจุบันและขอบเขตที่ต้องรักษา |
|---|---|
| การเรียกหน้า | Apache บน XAMPP ให้บริการ `index.php`, `auth/`, `views/` และ `actions/` โดยตรง ไม่มี front controller สำหรับทุกหน้า ลิงก์และ form action จำนวนมากใช้ relative path การรวม layout ต้องคง URL, redirect และ query parameters |
| PHP MVC | มี 7 controllers และ 14 helpers ชั้นข้อมูลใช้ MySQLi และ `helpers/Database.php` ร่วมกับ SQL ใน controller และบาง view ไม่มีโฟลเดอร์ Models แยก การปรับหน้าทั้ง 34 view ต้องระวังบทบาทและเงื่อนไขที่ฝังใน PHP |
| ทางเขียนข้อมูล | พบ 44 action files รวม POST, API อ่านข้อมูล และ endpoint เดิม การเปลี่ยน UI ต้องคงชื่อ input, method, CSRF, idempotency token, version และพารามิเตอร์ปี/ชุดงบ |
| การยืนยันตัวตน | `auth/login.php` → `auth/process.php` → `AuthController` → redirect ตาม role ส่วนตัวช่วย `Auth` ตรวจ session, role, POST และ CSRF ในเส้นทางที่เกี่ยวข้อง และตรวจปีปิดตามเงื่อนไขปัจจุบัน |
| ฐานข้อมูล | MariaDB 10.11.16 มี 20 ตาราง ตรวจความสอดคล้องผ่าน มีบัญชีและสิทธิ์ ปีงบ แหล่งเงิน โครงการ กองกลาง รายรับ ธุรกรรมเดิม งานจัดซื้อ/จ่ายตรง การตรวจรับ การจ่าย ประวัติ และแจ้งเตือน แยก `estimated`, `actual`, `income` และขอบเขตปี |
| การเงิน | รักษา DECIMAL, ยอดกัน/ตัดงบ, ยอดตรวจรับ, ยอดชำระและเงินยืมตามนิยามเดิม แยกตัวเลขการเบิกจ่ายจากความก้าวหน้าโครงการ ห้ามอนุมานยอดธนาคารจากยอดคงเหลือในแอป |
| Frontend | ใช้ Bootstrap ที่เก็บในโปรเจกต์, Bootstrap Icons, CSS เฉพาะหน้า, Vanilla JS, ตัวจัดรูปแบบเงิน, SweetAlert2 และฟอนต์ผ่าน CDN พบการอ้าง Bootstrap ผ่าน CDN ในหน้า error log และ SweetAlert2 สองเวอร์ชันบนบางหน้า |
| Layout | มี partial ของ sidebar, navbar และ footer และมีสคริปต์ `interface.js` กลาง Sidebar ปัจจุบันมี mobile drawer แต่ desktop ใช้ความกว้างคงที่ ยังไม่พบการยุบ sidebar สำหรับ desktop |

### สิทธิ์และเส้นทางสำคัญ

- `admin` จัดการผู้ใช้ การตั้งค่า บันทึกระบบ และมีสิทธิ์จัดการปีร่วมกับ `plan`.
- `director` อ่านแดชบอร์ด การตรวจสอบ และรายละเอียดตามสิทธิ์เดิม.
- `plan` จัดการชุดงบ โครงการ ปีงบ สร้างรายการจ่ายตรง/จัดซื้อ และตัดงบตามสถานะ.
- `supply` ดำเนินงานจัดซื้อและบันทึกยอดส่งแผน รวมถึงเคลียร์บิลเงินยืมตามเมนูเดิม.
- `finance` จัดการรายรับ บันทึกการโอน และดำเนินงานเงินยืมตามเมนูเดิม.
- View ร่วมต้องทดสอบเมนูตามบทบาทและปุ่มตามสถานะของข้อมูลด้วย ปุ่มที่ซ่อนใน UI ไม่เปลี่ยนผลการตรวจสิทธิ์ฝั่งเซิร์ฟเวอร์.

## รายการหน้าที่ตรวจและจะปรับ

ชื่อไฟล์ในตารางอยู่ใต้ `views/` ยกเว้นที่ระบุ นับ 34 view รวม wrapper และ partial

| พื้นที่ | หน้าหรือไฟล์ | ผลกระทบ UX และจุดตรวจซ้ำ |
|---|---|---|
| เข้าสู่ระบบ | `auth/login.php`; เส้นทางประกอบ `index.php`, `auth/process.php`, `auth/logout.php` | ฟอร์มเข้าสู่ระบบ ข้อผิดพลาด แสดงรหัสผ่าน โฟกัส เมนูเริ่มต้นของแต่ละ role |
| ผู้ดูแลระบบ | `admin/index_admin.php`, `admin/users.php`, `admin/settings.php`, `admin/logs.php`, `shared/error_log.php` | แยก KPI ระบบออกจากคิวการเงิน ตารางผู้ใช้ เพิ่ม/แก้ไข สิทธิ์ และการยืนยันก่อนเปลี่ยนสถานะ |
| ผู้บริหาร | `director/index_director.php`, `director/drill_down.php`, `director/audit.php`, `director/audit_log.php` | KPI เงินและงานที่ต้องตรวจ แยกงบจริง/รายได้ และ drill-down ภายใต้สิทธิ์อ่าน |
| งานแผน | `plan/manage_actual.php`, `plan/manage_income.php`, `plan/manage_estimated.php`, `plan/budget_project.php`, `plan/installments.php`, `plan/cut_budget.php`, `plan/approve_borrow.php`, `plan/clear_borrow.php` | สรุปยอดก่อนรายละเอียด ลดปุ่มซ้ำ โครงการและกองกลาง ปีปิด งวด และเส้นทางเดิม |
| การเงิน | `finance/manage_incomes.php`, `finance/loans.php`, `finance/receipts.php`, `finance/transfer.php` | อ่านยอด/เลขอ้างอิงง่าย แยกรายรับ โอน และเงินยืม ตรวจพฤติกรรม CRUD และการปฏิเสธยอดเกิน |
| พัสดุ | `supply/purchases.php`, `supply/legacy_purchases.php`, `supply/purchase_history.php`, `supply/borrows_clear.php` | คิวและคำสั่งตามขั้นตอน รายการเก่าและรายการใหม่ยังเปิดจาก URL เดิม |
| หน้าร่วม | `shared/operations.php`, `shared/operation_detail.php`, `shared/tracking.php`, `shared/projects.php`, `shared/estimated_projects.php`, `shared/income_projects.php`, `shared/project_details.php`, `shared/budget_workspace.php` | อ่านยอดและสถานะเร็วขึ้น ทดสอบ wrapper และ partial ตามขอบเขตปี/ชุดงบ/role |
| ตั้งค่าส่วนตัว | `settings/index_setting.php` | แท็บ การตั้งค่าฟอนต์/ธีม แจ้งเตือน โปรไฟล์ เปลี่ยนรหัส และบันทึกผลตามพฤติกรรมเดิม |
| คู่มือ | `docs/user-guide.html` | อัปเดตชื่อปุ่มและเส้นทางที่ผู้ใช้เห็นหลัง Milestone ที่เกี่ยวข้องผ่าน |

## ข้อค้นพบ

| ระดับ | หลักฐานและผลกระทบ | การปรับที่เสนอ |
|---|---|---|
| P1 | `style.css`, CSS เฉพาะหน้า และ inline styles ใช้ Bootstrap classes ผสมกับสีเฉพาะหน้า ทำให้แก้ contrast และธีมข้ามหน้าได้ยาก | B กำหนด token semantics และ component overrides; G ตรวจคู่สีแต่ละสถานะ |
| P1 | `views/*` ประกอบ head, layout และโหลด dependencies เองหลายจุด เช่น `views/shared/error_log.php` ใช้ Bootstrap CDN และหน้าเงินยืม/จัดซื้อเดิมโหลด SweetAlert2 ซ้ำ | B–C รวมการโหลด assets และกำหนด layout contract โดยรักษาลำดับ script ที่ฟอร์มเดิมต้องใช้ |
| P1 | `OperationsController::summary()` แยกยอดตามชุดงบ แต่คำและตำแหน่งยอดใน `operations.php`, หน้ารายละเอียดและ workspace ยังต่างกัน | D กำหนด dictionary ของ KPI จากข้อมูลเดิม และแสดงลำดับ ยอด → งานที่ต้องจัดการ → รายละเอียด |
| P2 | `shared/operations.php` ใช้ค้นหา/ตัวกรองฝั่งเซิร์ฟเวอร์และหน้า 100 รายการ แต่บางตาราง render PHP และกรองเฉพาะรายการที่โหลดมา | E ระบุขอบเขตของตัวกรองก่อนเพิ่ม sorting/pagination และคง query state |
| P2 | `assets/js/interface.js` ช่วยติด label และ placeholder แต่บางฟอร์มยังพึ่ง fallback และรูปแบบ error/confirm ต่างกัน | F กำหนด field contract, ป้องกัน submit ซ้ำโดยคง native validation และเพิ่มตัวอย่างเฉพาะ field |
| P2 | Toolbar มือถือมี drawer แล้ว แต่ไม่มีตัวเลือกยุบ desktop และคำยาวทำให้เมนูบางรายการขึ้นหลายบรรทัด | C จัดกลุ่มเมนู เพิ่มโหมดยุบที่มี keyboard label และ tooltip |
| P2 | `assets/js/operations.js` ดึง HTML และแทนหลายส่วนบนรอบ refresh แม้ข้อมูลยังเหมือนเดิม | C–G วัด network/render cost ก่อนปรับ กลไก polling ต้องรักษาโฟกัสและสิทธิ์ |
| P2 | ผล PHP syntax และ render ผ่าน แต่ยังไม่ครอบคลุม focus trap, contrast ทุกสถานะ, touch, ตารางปริมาณมาก และ external assets | G–H ใช้ matrix ที่บันทึก width, mode, role และผลจริง |

### คะแนน audit

ประมาณการเชิงตรวจแบบมีหลักฐานจาก source และตัวอย่างหน้าที่รันจริง คะแนนนี้ไม่ใช่ผลรับรอง WCAG

| ด้าน | คะแนน /4 | เหตุผล |
|---|---:|---|
| Accessibility | 2 | มี label, focus styles และ CSRF form structure; ยังต้องตรวจ keyboard และ contrast ตามสถานะ |
| Performance | 2 | มี local Bootstrap แต่มีโหลดซ้ำและการ refresh หลายส่วน; ยังไม่มี benchmark |
| Theming | 2 | มี light/dark และ variables; มี style/สีรายหน้าที่ยังไม่รวม |
| Responsive | 3 | หน้าตัวอย่างไม่ล้น viewport ที่ 7 ขนาด แต่ยังไม่ตรวจ gesture และ modal ทุกหน้า |
| Implementation integrity | 2 | รูปแบบใหม่และเดิมอยู่ร่วมกัน; detector หน้า operations ไม่คืนรายการ แต่พบ drift จากการอ่าน source ข้ามหน้า |
| **รวม** | **11/20** | baseline ใช้งานได้และยังมีงานปรับมาตรฐานร่วม |

## แหล่งข้อมูลสำหรับแดชบอร์ด

- KPI กองกลาง/จัดสรร/ตัดงบ/คงเหลืออ่านจาก Budget และ Operations summaries เดิม แยกชุดและปี พร้อมระบุยกมาหรือยอดรวมตามนิยามของรายงานที่ใช้จริง.
- คิวงานใช้ owner และ stage เดิม แยกคิวตัดงบ ตรวจรับ และรอโอน ความก้าวหน้าใช้ฟิลด์โครงการเดิม.
- แนวโน้มที่มีวันที่ชำระชัดเจนใช้ `operation_payments.paid_date` และรายรับใช้วันที่รับเงินจริง ถ้ารายการเดิมไม่มีวันที่จ่ายที่ยืนยันได้ ให้จำกัดขอบเขตกราฟและระบุแหล่งข้อมูลบนหน้า.
- การใช้จ่ายรายหมวดอ่านจากโครงการ/ยอดที่ผูกกับโครงการ โดยทวนการรวมโครงการแม่และลูก ยอดเงินใกล้หมดเสนอเป็นสัญญาณเชิงรายงานที่กำหนดเกณฑ์ก่อนเปิดใช้.
- พิจารณา export และ bulk เฉพาะกรณีที่มี endpoint และสิทธิ์รองรับ โดยไม่แสดงคำสั่งที่ยังใช้งานไม่ได้.
