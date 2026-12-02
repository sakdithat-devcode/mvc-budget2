# MVC-BUDGET2 · ความคืบหน้า UX/UI

อัปเดต 30 พฤศจิกายน 2569

| Milestone | สถานะ | หลักฐาน / งานถัดไป |
|---|---|---|
| A | เสร็จ | ตรวจโครงสร้าง, inventory, baseline และจัดทำข้อเสนอ |
| B | Technical ผ่าน · **Visual FAIL** | ผู้ใช้ขอปรับภาพและการใช้งาน |
| B.1 | **Visual FAIL** | ตรวจภาพจริงทุก role แล้ว ผู้ใช้ยังไม่รับ A/B/C |
| B.2 | สร้าง Concept D · รอตรวจรับ Visual Design | ต้นแบบเฉพาะหน้าติดตามรายการ |
| C–H | ยังไม่เริ่ม | รอการอนุมัติแยก |

## Baseline จาก Milestone A

- ตรวจ Git ก่อนเริ่ม พบบน `main` มี 17 ไฟล์แก้ค้างที่เกี่ยวกับ workflow, CSS/JS, layout, views, docs และชุดทดสอบ ใช้สถานะนั้นเป็นฐานตรวจ ไม่มีการ reset หรือ discard.
- เพิ่มเอกสาร `UXUI_AUDIT.md`, `DESIGN_SYSTEM.md`, `UXUI_ROADMAP.md`, `UXUI_PROGRESS.md`, `UXUI_TEST_REPORT.md` ภายใต้ `docs/`.
- งานที่ทดสอบแล้วและช่องว่างอยู่ใน [รายงานผลทดสอบ](UXUI_TEST_REPORT.md).

## Milestone B

- ก่อนเริ่มอ่าน Git diff พบ 18 tracked files ที่เปลี่ยนจาก HEAD และเอกสารใหม่ 5 ไฟล์ ตัวเลข 17 ใน Audit เป็นจำนวนตอนเริ่ม A. ใช้ working tree เดิมเป็นฐาน.
- สร้าง `assets/css/design-system.css`, โฟลเดอร์ `assets/css/design/`, `assets/fonts/`, `assets/js/design-showcase.js`, `dev/design-system.php` และหลักฐานใน `docs/screenshots/milestone-b/`.
- แก้ `views/shared/operations.php`, `views/shared/budget_workspace.php`, `assets/css/operations.css` และ `assets/css/budget-workspace.css` เพื่อใช้ระบบกลางและแก้การชนกับ dark-mode overrides เดิม.
- ความเสี่ยงที่ตรวจในรอบนี้คือ Bootstrap variables, ธีมและ focus ใน modal, scope รายได้/ประมาณการที่ใช้ budget partial ร่วมกัน และหน้าที่ใช้ไฟล์ operations CSS ร่วมกัน การตรวจทั้งระบบด้วยอุปกรณ์จริงยังอยู่ใน G–H.
- ยืนยันค่าเงินและ approval ผ่านชุดทดสอบเดิมบนฐานทดสอบ ไม่มีการแก้ controller, schema หรือ endpoint เดิมใน Milestone B.
- ขั้นถัดไปคือการตรวจรับภาพและคอมโพเนนต์โดยผู้ใช้.

## Milestone B.1

- เพิ่ม `dev/fintech-concepts.php`, `assets/css/design/concepts.css`, `assets/js/fintech-concepts.js` สำหรับต้นแบบแยกจากหน้าจริง.
- เพิ่ม [Visual Audit](UXUI_VISUAL_AUDIT.md), [Concepts](UXUI_DESIGN_CONCEPTS.md), [Visual Acceptance](UXUI_VISUAL_ACCEPTANCE.md) และภาพใน `docs/screenshots/milestone-b1/`.
- รักษา working tree เดิมและกติกาการเงิน ใช้ฐานทดสอบตรวจหน้าตาม role และใช้ข้อมูลจำลองในต้นแบบ แยกข้อเสนอเรื่องรวมคิวเดิมกับคิวใหม่ไว้รออนุมัติ.
- พบการ์ดรอโอนอ่านยากและหน้ารายรับมีช่องว่างยาวก่อนประวัติ เก็บหลักฐานแล้ว รอแนวทางที่ผู้ใช้เลือกก่อนแก้หน้าจริง.

## Milestone B.2

- เปรียบเทียบภาพ A/B/C ทั้งเดสก์ท็อปและมือถือ แล้วสร้าง Concept D ใน `dev/tracking-d.php` โดยแยก stylesheet และ script ออกจากต้นแบบเดิม.
- ปรับเฉพาะหน้าติดตามรายการตัวอย่าง ใช้ sidebar สว่างยุบได้ แยกเครื่องมือพัฒนาออกจากเมนูงาน แสดงสรุปการเงินในแผงเดียว จัดตารางใหม่ และเปิดรายละเอียดเมื่อเลือกแถวเท่านั้น.
- รักษาหน้าระบบจริงและต้นแบบ A/B/C ใช้ข้อมูลจำลองเฉพาะใน Concept D รอผู้ใช้ตรวจรับ.

## Global UX Refinement — Production pilot

- เก็บภาพก่อนแก้ผ่าน XAMPP และ test server. เปรียบเทียบ Concept D กับหน้าจริง พบว่าคิวใช้หัวข้อร่วมกัน ปุ่มรองเป็นลิงก์ดิบ, details ใช้เครื่องหมายเริ่มต้น และคำอธิบายจองงบถูกเน้นเหมือนคำเตือน.
- แก้แถบนำทางร่วมและเนื้อหาสาม URL ที่ได้รับอนุญาต พร้อมรองรับตารางเงินยืมในจอแคบและโมดัลคืนโฟกัส. คง Controller, Model, action routes, schema และสูตรเดิม.
- ไฟล์หลักที่แก้คือ `layouts/sidebar.php`, `layouts/navbar.php`, `assets/js/interface.js`, `assets/css/design/base.css`, `views/shared/operations.php` และ `views/plan/approve_borrow.php`. เพิ่ม `assets/css/design/production.css`, `assets/css/design/fonts.css` และ partials ใน `layouts/components/`.
- หลักฐานภาพ 36 ภาพใน [Global UX Refinement](screenshots/global-ux-refinement/README.md). สถานะการยอมรับเดิม **FAIL — User Not Satisfied**. ชุดปรับปรุงนี้รอผู้ใช้ตรวจรับก่อนขยายเนื้อหาหน้าอื่น.

## Premium Fintech — Navy & Indigo Hybrid

- ผู้ใช้แจ้งว่า Production Pilot ก่อนหน้าขาวเกินไป. รอบนี้เพิ่มมิติด้วย Navy Sidebar, Slate canvas, white workspace และ financial hero โดยคง navigation เดิม.
- หน้างบรายได้และงบจริงจัดลำดับเป็นหัวหน้า แท็บ ยอดสรุป กองกลาง และพื้นที่โครงการที่รวมค้นหา กรอง และรายการ. หน้าติดตามสถานะจากภาพปรับการ์ดที่ตัวเลขกลืนกับพื้นหลังและรวมตัวกรองกับตาราง.
- แก้ `assets/css/design/tokens.css`, `assets/css/design/production.css`, `layouts/sidebar.php`, `layouts/navbar.php`, `views/shared/budget_workspace.php` และ `views/shared/tracking.php`. งานโครงการ คิวตัดงบ และอนุมัติเงินยืมรับสีและ typography ผ่าน Shell/DS ร่วม.
- [หลักฐานภาพ](screenshots/premium-fintech-refinement/README.md). ชุดนี้รอผู้ใช้ตรวจรับก่อนเริ่ม Milestone ถัดไป.

## Milestone C — Global Design Consistency

- ตรวจ 34 Views, ใช้ Shared Layer ครบ 34, ผ่าน Edge route/overflow smoke ครบ 34. รอบ C ปรับเนื้อหาใหม่ทั้งหน้า 0. Pilot จากรอบก่อนมี 5 ไฟล์หลัก และ 2 aliases ใช้เนื้อหาเดียวกัน. อีก 27 ไฟล์ยังมีเนื้อหาแบบเดิมหรือผสม. Visual Acceptance รายหน้าใน C ผ่านแล้ว 0 รายการ.
- เพิ่ม `assets/css/design/application.css`; แก้ `assets/js/interface.js`, `layouts/navbar.php`, `layouts/sidebar.php` และ `tests/ui-review.cjs`.
- แก้ breadcrumbs ใน `views/admin/logs.php`, `views/director/audit.php`, `views/director/audit_log.php`, `views/finance/loans.php`, `views/finance/receipts.php` และ `views/finance/transfer.php`.
- เชื่อม Shell ให้ `views/director/drill_down.php` และ `views/shared/error_log.php`. แก้ grid ที่ล้นขอบใน `views/supply/purchase_history.php`.
- [Migration Matrix](UXUI_MIGRATION_MATRIX.md) · [ภาพ Before / After](screenshots/milestone-c/README.md)
