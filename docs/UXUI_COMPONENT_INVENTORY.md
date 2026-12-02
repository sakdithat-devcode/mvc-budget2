# Component Inventory — Global UX Refinement

ตรวจโครงสร้าง View PHP ทั้ง 34 ไฟล์และตรวจการ render ผ่านชุดทดสอบ. ตารางนี้ระบุที่มาของหน้าตาและขอบเขตแก้ไข เนื่องจากหน้า wrapper บางไฟล์โหลด Shell ผ่าน workspace ร่วม.

## Root cause

- Milestone B ใช้ `.ds` เฉพาะหน้าที่เลือก ขณะที่ Navbar และ Sidebar ยังรับ rules จาก `assets/css/style.css` เช่นพื้น navy และสถานะปัจจุบันแบบปุ่มทึบ.
- งานโครงการใช้หัวข้อเดียวสำหรับหลายคิวและแสดงรายการเดิมเป็นลิงก์ข้อความ. Details และตัวกรองใช้ marker เริ่มต้นของเบราว์เซอร์.
- อนุมัติเงินยืมใช้ utility สีและ inline style แยกจากรายการงาน. หัวตารางสีน้ำเงิน ปุ่มทรงเม็ด และกรอบเหลืองมีน้ำหนักเกินข้อมูลหลัก.
- Concept D มีแนวทาง Shell และตารางชัดเจน แต่ Prototype ใช้ข้อมูลตัวอย่างและอยู่คนละจุดเข้าถึง. Production Pilot นำลำดับข้อมูลและรูปทรงมาใช้ผ่าน action และข้อมูลจริงในแต่ละคิว.

## Components

| องค์ประกอบ | มาตรฐานรอบนี้ | ส่วนที่ยังใช้ของเดิม |
| --- | --- | --- |
| Shell และเมนู | Light/Dark, active แบบ Indigo, collapse เดสก์ท็อปและ mobile drawer | รายการเมนู เงื่อนไขสิทธิ์ fiscal selector profile และ notification ใช้ backend/markup หลักเดิม |
| Header, toolbar, empty | PHP partials, query เดิม, focus และ Chevron | หน้าอื่นยังใช้หัวเรื่องและชุดฟิลเตอร์รายหน้า |
| ตารางและแถว | Header โทนกลางและยอดชิดขวา, แถวเงินยืม reflow ในจอแคบ | ตาราง CRUD และตารางรายงานอื่นยังใช้ Bootstrap หรือ CSS รายหน้า |
| Modal และ Alert | รูปทรงและโฟกัสของ Pilot, แบนเนอร์ข้อมูลการจองงบ | Modal/Toast/Confirmation ของหน้าอื่นยังใช้ Bootstrap หรือ SweetAlert เดิม |
| ลิงก์ | Primary, secondary, navigation row และ text link ใน Pilot | ลิงก์ในเนื้อหาหน้าอื่นยังใช้ระดับเดิม |

## Views

| View | Shell | เนื้อหา |
| --- | --- | --- |
| `views/admin/index_admin.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/admin/logs.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/admin/settings.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/admin/users.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/director/audit.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/director/audit_log.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/director/drill_down.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/director/index_director.php` | ผ่าน operations.php | ใช้เนื้อหา Pilot จาก View ร่วม |
| `views/finance/loans.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/finance/manage_incomes.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/finance/receipts.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/finance/transfer.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/plan/approve_borrow.php` | ร่วมโดยตรง | Production Pilot: เงินยืมไปราชการ |
| `views/plan/budget_project.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/plan/clear_borrow.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/plan/cut_budget.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/plan/installments.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/plan/manage_actual.php` | ผ่าน View ปลายทางหรือ wrapper | พื้นที่งบเดิม / wrapper |
| `views/plan/manage_estimated.php` | ผ่าน View ปลายทางหรือ wrapper | พื้นที่งบเดิม / wrapper |
| `views/plan/manage_income.php` | ผ่าน View ปลายทางหรือ wrapper | พื้นที่งบเดิม / wrapper |
| `views/settings/index_setting.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/shared/budget_workspace.php` | ร่วมโดยตรง | Design System เดิมบางส่วนและ CSS สำหรับงบ |
| `views/shared/error_log.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/shared/estimated_projects.php` | ผ่าน View ปลายทางหรือ wrapper | พื้นที่งบเดิม / wrapper |
| `views/shared/income_projects.php` | ผ่าน View ปลายทางหรือ wrapper | พื้นที่งบเดิม / wrapper |
| `views/shared/operation_detail.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/shared/operations.php` | ร่วมโดยตรง | Production Pilot: งานโครงการและคิวตัดงบ |
| `views/shared/project_details.php` | ผ่าน plan/budget_project.php | เดิมตามหน้า |
| `views/shared/projects.php` | ผ่าน View ปลายทางหรือ wrapper | พื้นที่งบเดิม / wrapper |
| `views/shared/tracking.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/supply/borrows_clear.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/supply/legacy_purchases.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/supply/purchase_history.php` | ร่วมโดยตรง | เดิมตามหน้า |
| `views/supply/purchases.php` | ผ่าน operations.php | ใช้เนื้อหา Pilot จาก View ร่วม |

## Milestone C

[Migration Matrix ทั้ง 34 Views](UXUI_MIGRATION_MATRIX.md) เป็นรายการล่าสุด. เจาะลึกโครงการและ Error Log ใช้ Sidebar, Navbar และ CSS ร่วมครบแล้ว. ตารางประวัติพัสดุใช้การ์ดสองคอลัมน์ช่วงแท็บเล็ต. รายงานส่วนประกอบด้านล่างระบุขอบเขตการเปลี่ยนแปลงในรอบนี้.

| กลุ่ม | การปรับ Shared |
| --- | --- |
| Shell และ typography | Breadcrumb ที่ขาดถูกเติม. Font scale และสีจาก Master Tokens ผ่าน Shell ทั้ง 34 Views |
| Buttons, links, tabs, pagination | สีตามบทบาท, active/hover/disabled/focus, link แบบข้อความรักษา anchor เดิม |
| Forms และ filters | ขนาดและโฟกัสร่วม. ชื่อฟิลด์ ตัวกรอง และ validation เดิม |
| Data tables | ตัวเลข tabular และชื่อ scroll region. ป้ายเลื่อนเชื่อมกับ accessible description |
| Alerts, badges, empty, loading, errors | semantic fills, empty spacing, placeholder และ field error tokens |
| Modal, drawer, dropdown, toast | ธีมร่วมและ focus fallback สำหรับ modal. คง Bootstrap data attributes และ event handlers |
| Disclosure และ accordion | Chevron สำหรับ details เดิมและโทเคน Bootstrap Accordion. คง keyboard toggle แบบ native |
