# MVC-BUDGET2 · UX/UI Roadmap

| Milestone | ผลงานและเงื่อนไขตรวจรับ |
|---|---|
| **A · Project Audit** | Inventory, ผลกระทบ, baseline รันจริง, ข้อเสนอ component architecture และเอกสาร 5 ไฟล์ |
| **B · Design System** | ผ่านการทดสอบทางเทคนิค · Visual Acceptance FAIL ตาม feedback |
| **B.1 · Visual refinement** | ตรวจหน้าจอทั้ง 5 role และสร้างต้นแบบ A/B/C แยกจากระบบจริง รอผู้ใช้เลือกและอนุมัติก่อนปรับ production views |
| **B.2 · Art direction** | A/B/C ไม่ผ่าน Visual Acceptance สร้าง Concept D เฉพาะหน้าติดตามรายการ รอผู้ใช้ตรวจรับก่อนขยายขอบเขต |
| **C · Global Layout** | รอการอนุมัติโดยเฉพาะหลัง B.1 ปรับ sidebar/header ตาม role, desktop collapse, mobile drawer, breadcrumb และ focus/keyboard |
| **D · Dashboard** | จัดยอดการเงินและคิวงานด้วยนิยามจาก backend ผูก chart หรือ KPI กับปี/ขอบเขตเดิม ตรวจยอดรวมและกรณีว่างกับ DB |
| **E · Data Management** | ปรับตารางและตัวกรองทีละกลุ่ม เริ่มคิวงาน → จัดการงบ → รายรับและโอน → ผู้ใช้/ประวัติ ใช้ sorting และ pagination ตามขอบเขตข้อมูลจริง รักษา URL และสิทธิ์ |
| **F · Forms & Authentication** | ปรับฟอร์ม modal และ login เพิ่ม inline validation/submit state และรูปแบบยืนยันรายการ ทวนข้อผิดพลาด CSRF, keyboard และ request เดิม |
| **G · Responsive & Accessibility** | ตรวจ 360/390/768/1024/1280/1440/1920, light/dark, keyboard, touch, reduced motion และ WCAG 2.2 AA รายข้อที่เกี่ยวข้อง |
| **H · QA** | รัน syntax, render, browser, routing และสิทธิ์ รวมชุด CRUD และยอดการเงินบนฐานทดสอบ บันทึก PASS/FAIL/NOT TESTED/BLOCKED พร้อมขอบเขต |

## ลำดับและขอบเขต

เริ่มจากส่วนกลาง แล้วทดลองบนงานโครงการและจัดการงบจริงก่อนนำไปใช้กับหน้าอื่น เปรียบเทียบกับ baseline และตรวจ regression ก่อนย้ายไป milestone ถัดไป รายละเอียดแต่ละหน้าดูใน [Audit](UXUI_AUDIT.md)

หากพบว่าการปรับหน้าจอจำเป็นต้องเปลี่ยน schema, route, การอนุญาต, เงื่อนไขการเงิน หรือเพิ่ม endpoint ให้บันทึกผลกระทบและขออนุมัติก่อนเริ่มการเปลี่ยนส่วนนั้น งานเขียนข้อมูลใช้ฐานทดสอบแยก.

## Master Design Lock และลำดับหลัง Milestone C

- Master Design — APPROVED โดยผู้ใช้สำหรับ Navy & Indigo Hybrid.
- C — Shared implementation เสร็จ รอตรวจรับภาพ. [Migration Matrix](UXUI_MIGRATION_MATRIX.md) แสดงส่วนที่ยังใช้ Legacy ต่อหน้า.
- D — ยังไม่เริ่ม. เริ่ม Financial Dashboard หลังผู้ใช้ตรวจรับ C.
- E — Operational Workspaces. F — Forms & Authentication. G — Responsive & Accessibility รายองค์ประกอบ. H — Final QA รวม concurrency และ performance.
