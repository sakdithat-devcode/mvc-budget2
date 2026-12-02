# MVC-BUDGET2 · Visual Acceptance

| ช่วง | สถานะ |
|---|---|
| Milestone B · Technical | ผ่านตาม [Test Report](UXUI_TEST_REPORT.md) |
| Milestone B · Visual | **FAIL — User Not Satisfied** ตาม feedback |
| Milestone B.1 · A/B/C | **Visual FAIL — User Not Satisfied** |
| Milestone B.2 · Concept D | ผ่านการทดสอบต้นแบบ · **รอตรวจรับ Visual Design** |
| นำไปใช้จริง / Milestone C | รออนุมัติ |

## ตรวจในรอบ B.1

| รายการ | ผล |
|---|---|
| เปิดหน้าปัจจุบันตาม role ใน Edge | PASS · 66 การเปิดหน้าในฐานทดสอบครบห้าบทบาท และตรวจ Apache เพิ่ม 4 หน้า ไม่มีการส่งฟอร์มธุรกรรม |
| CSS/JS/PHP ของ Preview | PASS · PHP และ JS syntax ผ่าน |
| Desktop/mobile และ document overflow | PASS · ต้นแบบ 3 แบบ × 7 ความกว้าง 360, 390, 768, 1024, 1280, 1440 และ 1920 px บน Edge |
| การใช้งาน Preview | PASS · ค้นหา, กรอง, ล้าง, แบ่งหน้า, เมนูแถว, detail, เพิ่ม, แก้ไข, จัดสรรจำลอง, required field, ล้างข้อมูลเมื่อ reload, เปิดเมนูมือถือและปิด dialog ด้วย Escape ที่จุดทดสอบ |
| กฎการเปิด Preview | PASS · admin test 200, guest test 302, plan test 403, Apache ฐานหลัก 404 |
| การทดสอบด้วยเครื่องจริง, screen reader และ WCAG ทั้งระบบ | NOT TESTED |
| การนำแบบใดไปใช้กับหน้าจริง | BLOCKED · รอผู้ใช้เลือกและอนุมัติ |

ใช้ [รายงาน Visual Audit](UXUI_VISUAL_AUDIT.md) สำหรับประเด็นที่พบจากหน้าเดิม และ [ตารางเปรียบเทียบ](UXUI_DESIGN_CONCEPTS.md) สำหรับการเลือกแบบ.

## ตรวจในรอบ B.2

| รายการ | ผล |
|---|---|
| PHP และ JavaScript syntax | PASS |
| Edge / viewport | PASS · 360, 390, 768, 1024, 1280, 1440, 1920 px; ไม่พบหน้าเลื่อนข้างหรือ console error ในเส้นทางทดสอบ |
| การใช้งาน | PASS · ค้นหา กรองประเภท แท็บสถานะ จำนวน/แบ่งหน้า เมนูแถว empty state การยุบ sidebar และเปิด/ปิด drawer มือถือ |
| รายละเอียด | PASS · เปิดด้วย Enter หรือเมนูแถว ไฮไลต์แถวเดียว ปิดด้วย Escape และคืน focus ให้ตัวเปิด บนจอ 390 px ตรวจตำแหน่ง bottom sheet |
| ธีมและคอนทราสต์ | PASS · วัดคู่สีของป้าย info/warning/success ใน light/dark ต่ำสุด 6.84:1 เป็นการวัดตัวอย่าง |
| ขอบเขต Preview | PASS · ผู้ใช้ห้าบทบาทเข้าได้ในฐานทดสอบและเห็นลิงก์ตามบทบาท Guest redirect 302, Apache ฐานหลัก 404 |
| อุปกรณ์จริง, screen reader, WCAG ครบทุกองค์ประกอบ | NOT TESTED |

รอตรวจรับ [Concept D หน้าติดตามรายการ](http://127.0.0.1:8097/dev/tracking-d.php) ก่อนเปลี่ยนหน้าจริงหรือขยายไปหน้าอื่น.

## Global UX Refinement — Production pilot

**การตรวจรับครั้งล่าสุดจากผู้ใช้คือ FAIL — User Not Satisfied.** รอบ Production Pilot ที่ปรับแล้วรอการตรวจรับ.

| หน้า | จุดที่เปรียบเทียบกับภาพเดิมและ Concept D |
| --- | --- |
| งานโครงการ | แถบเมนูสว่างและ Active Indigo, แถวคิวข้อมูลมีชื่อโครงการรองและยอดชิดขวา, ตัวกรองเป็นปุ่ม Chevron, การติดตามเดิมเป็นลิงก์นำทาง |
| ตัดงบประมาณ | ชื่อหน้ากับ Breadcrumb ตรงกับคิวและหน้าที่ฝ่ายแผน, ตัดงบรายการเดิมเป็นปุ่มรอง, สถานะคิวว่างเฉพาะงาน |
| อนุมัติเงินยืม | แบนเนอร์อธิบายการจองงบและส่งจ่าย, คิวว่างกระชับ, แถวบนมือถือให้อ่านยอด สถานะ และทำงานต่อได้ในแนวตั้ง |

[ภาพ Before / After ทั้งหมด](screenshots/global-ux-refinement/README.md). ภาพคิวว่างมาจาก XAMPP จริงและภาพที่มีรายการมาจากแอปเดียวกันบนฐานทดสอบ.

## Premium Fintech — Navy & Indigo Hybrid

**Visual Acceptance ล่าสุดจากผู้ใช้: FAIL.** รอบที่เพิ่ม Navy Sidebar, Slate canvas และ financial hero รอผู้ใช้ตรวจรับ. จุดตรวจรับคือความต่างระหว่าง Navigation และ Content, ลำดับยอดกองกลางกับยอดรอง, และความชัดเจนของยอดรอการเงินโอนในหน้าติดตาม. [เปรียบเทียบภาพก่อนและหลัง](screenshots/premium-fintech-refinement/README.md).

## Milestone C — สถานะตรวจรับ

ผู้ใช้อนุมัติ Master Design ตาม Premium Fintech Refinement แล้ว. การปรับ Shared Components ใน Milestone C รอตรวจรับและยังไม่มี View ที่ได้รับการตรวจรับรายหน้าในรอบนี้. [ภาพ XAMPP และฐานทดสอบก่อนและหลัง](screenshots/milestone-c/README.md). ผล Technical แสดงใน [Migration Matrix](UXUI_MIGRATION_MATRIX.md).
