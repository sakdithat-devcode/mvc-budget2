# MVC-BUDGET2 · Test Report

Milestone A baseline · 30 พฤศจิกายน 2569 · Windows/XAMPP, PHP 8.5.12, MariaDB 10.11.16, Edge ผ่าน Playwright

| ตรวจสอบ | สถานะ | ขอบเขตและผล |
|---|---|---|
| PHP syntax | PASS | `php -l` กับ PHP 120 ไฟล์ที่ Git ติดตามและมีอยู่ ไม่มี syntax error |
| DB connection และ consistency | PASS | `scripts/verify_database.php` ผ่านบนฐาน `mvc_budget`; พบ 20 ตาราง การตรวจนี้เป็นการอ่าน |
| Read-only render และ inline JavaScript | PASS | `tests/ui-review.cjs` ผ่าน 35 กรณี render รวม login และตัวแปร scope เพิ่มเติม ตรวจ JavaScript, โทเคนในฟอร์ม และ ID ซ้ำใน HTML ที่ render |
| ตัวจัดรูปแบบเงิน | PASS | `tests/currency.test.cjs` ผ่าน 7 ข้อ เป็นผลเฉพาะการจัดรูปแบบ |
| Browser route smoke และ login | PASS | เปิด 8 เส้นทางด้านล่างบนพอร์ต 8097 ได้ HTTP 200 หลังเข้าสู่ระบบด้วยบัญชีทดสอบครบ 5 role |
| Uncaught browser JavaScript | PASS | Playwright ไม่พบ `pageerror` ใน 8 เส้นทางที่สุ่มตรวจ ยังไม่ตรวจ console warnings/ความล้มเหลวของ external request ทุกหน้า |
| Responsive baseline | PASS | ไม่พบ document horizontal overflow ใน 8 เส้นทาง × 7 viewport widths เป็นการตรวจ layout เดสก์ท็อปที่จำลองขนาดบน Edge |
| Authorization แบบปฏิเสธและแยก role ทุก action | NOT TESTED | อ่าน guards จาก source และเข้า role home แล้ว การทดสอบ negative access ทั้งระบบอยู่ใน H |
| CRUD, ความถูกต้องของยอดธุรกรรม และ concurrency | NOT TESTED | รอบ A ยังไม่รันชุดทดสอบที่สร้างธุรกรรม ยอดที่ตรวจจาก DB เป็น consistency invariants |
| Keyboard, focus trap, touch, modal/dropdown และ dark mode ทุกหน้า | NOT TESTED | ต้องทำ interaction matrix ใน G–H |
| ตารางข้อมูลจำนวนมาก, chart และ performance | NOT TESTED | ยังไม่มี benchmark หรือผลทดสอบ chart สำหรับงานปรับใหม่ |
| WCAG 2.2 AA | NOT TESTED | ยังไม่ได้ประเมินตามเกณฑ์ทั้งหมด ไม่มีการรับรองจาก baseline นี้ |

ตรวจในเบราว์เซอร์ที่ความกว้าง **360, 390, 768, 1024, 1280, 1440, 1920 px** สูง 900 px กับ `auth/login.php`, `views/shared/operations.php`, `views/shared/projects.php`, `views/plan/manage_actual.php`, `views/director/index_director.php`, `views/finance/manage_incomes.php`, `views/supply/purchases.php`, `views/admin/users.php`. พอร์ต 8097 ใช้บัญชีและข้อมูลทดสอบ ส่วนการตรวจ schema consistency ใช้ฐานหลักแบบอ่านเท่านั้น.

Impeccable detector แบบ source คืน `[]` สำหรับ `views/shared/operations.php` ผลนี้ใช้กับไฟล์เป้าหมายเท่านั้น การตรวจข้ามหน้าด้วยมือพบการโหลด assets และ token drift ตาม [Audit](UXUI_AUDIT.md).

## Milestone B

| ตรวจสอบ | สถานะ | หลักฐาน |
|---|---|---|
| PHP/JS syntax | PASS | ตรวจ PHP ของ Pilot/Showcase และ syntax สคริปต์ Showcase |
| Browser console และรูปแบบ | PASS | Edge/Playwright ไม่พบ console errors หรือ uncaught exceptions ระหว่างทดสอบ Pilot และ Showcase; ฟอนต์ทั้งสองชุดโหลดได้ |
| Responsive และ horizontal overflow | PASS | 2 Pilot × 7 ขนาด × 2 ธีม = 28 กรณี ขนาด 360/390/768/1024/1280/1440/1920 px ไม่พบ document overflow; Showcase ตรวจ 1440/390 px |
| Keyboard, modal, visible focus | PASS | เปิด modal ทั้งสอง Pilot ด้วย Enter, ตรวจวง focus ในช่องกรอก, ปิดด้วย Escape และคืน focus ไปที่ปุ่มเดิม |
| Contrast ที่วัด | PASS | การรันล่าสุดวัดปุ่มหลักทั้งสอง Pilot ใน light/dark ต่ำสุด 5.92:1; ตัวอย่างป้ายสถานะสี่แบบและข้อความช่องกรอกใน Showcase ต่ำสุด 6.84:1 |
| Form validation และ Showcase | PASS | ช่อง required ทั้งสอง Pilot รายงาน value missing; Showcase ตรวจกรณีว่างและกรอกผ่าน, toast, ยืนยัน modal, ค้นหา, แบ่งหน้า, dropdown และ tooltip ที่เปิดด้วย focus |
| Authorization Showcase | PASS | admin 200, guest redirect 302, plan 403 และ Apache ฐานหลัก 404 |
| CRUD และ workflow | PASS | ฐานทดสอบผ่าน PHP regression 77, workflow 52, HTTP budget scopes 38 และ HTTP workflows 45 |
| ตัวเลขและความสอดคล้องของฐาน | PASS | Currency formatter 7 ข้อ, ทดสอบจ่ายพร้อมกัน, DB consistency; ใช้ฐานทดสอบในการสร้างธุรกรรม |
| Shared view regression | PASS | `tests/ui-review.cjs` ผ่าน 35 render cases รวม inline JS, โทเคนในฟอร์ม และ ID |
| HTTP smoke ข้ามบทบาท | PASS | 76 checks จากสำเนาชั่วคราวของสคริปต์เดิม ใช้พาธ Node.js ที่มีในเครื่องและไฟล์ JS ชั่วคราวนอกโปรเจกต์ ครอบคลุมหน้าหลัก การตั้งค่า และการเข้าถึงตามสิทธิ์ |
| สคริปต์ HTTP smoke ต้นฉบับ | BLOCKED | พาธ Node.js แบบตายตัวไม่มีในเครื่อง สคริปต์เดิมคงอยู่ กรณีทดสอบไอคอนกรอกผิดหนึ่งข้อถูกข้ามในสำเนาชั่วคราวและยังเป็น NOT TESTED ในรอบนี้ |
| Tooltip/Dropdown ด้วย touch, screen reader, WCAG 2.2 AA ทั้งระบบ | NOT TESTED | รอตรวจตาม matrix ใน G–H |
| ประสิทธิภาพภายใต้ข้อมูลจำนวนมากและอุปกรณ์จริง | NOT TESTED | ยังไม่มี benchmark สำหรับรอบนี้ |

ภาพ [ก่อนปรับ](screenshots/milestone-b/before/) และ [หลังปรับ](screenshots/milestone-b/after/) ใช้ข้อมูลทดสอบทั้งคู่ ปีและรายการในภาพอาจต่างกันเพราะชุด regression สร้าง fixture ใหม่ระหว่างรอบ.

## Global UX Refinement — Production pilot

| การตรวจ | สถานะ | หลักฐาน |
| --- | --- | --- |
| XAMPP และ test server | PASS | HTTP 200 สำหรับ Pilot ทั้ง 3 URL หลังลงชื่อเข้าใช้และมีภาพคิวว่างจริงบน XAMPP. สร้างข้อมูลสำหรับภาพ populated ใน `mvc_budget_test` เท่านั้น |
| Responsive ใน Edge | PASS | 84 กรณีจาก 3 หน้า × 2 ชุดข้อมูล × 2 ธีม × 7 ความกว้าง (360, 390, 768, 1024, 1280, 1440 และ 1920px) ตรวจ document overflow. พบ overflow ที่ตารางเงินยืมเมื่อเริ่มทดสอบ แก้ reflow แล้วตรวจซ้ำผ่าน |
| JavaScript และการ render | PASS | Edge ไม่มี uncaught page error ในการจับภาพและทดสอบ interaction, `node --check` ผ่าน และ `tests/ui-review.cjs` รายงาน 35 render snapshots รวม Login และชุด scope |
| คีย์บอร์ดและ Modal | PASS | เปิด/ปิด drawer ด้วย Escape, เปิด details และตัวกรองด้วย Enter, เปิด Modal สร้างงานและอนุมัติแล้วปิดด้วย Escape พร้อมคืนโฟกัส, required validation ของชื่อรายการ |
| คิวและตัวกรอง | PASS | Breadcrumb, active menu, ชื่อหน้าตรงกันในคิวตัดงบ, ค้นหาไม่พบแสดง empty state, ล้างตัวกรองแล้วกลับคิวตัดงบ, เปิดตัวเลือกปีงบประมาณได้ |
| สิทธิ์และ sidebar | PASS | ลงชื่อเข้าด้วยบัญชีทดสอบครบ plan, supply, finance, director, admin. หน้าอนุมัติเปิดได้เฉพาะ plan, ผู้ไม่เข้าสู่ระบบถูกส่งไป Login. Collapse/expand และ mobile drawer ผ่านทุกบทบาท |
| Contrast เฉพาะตัวอย่าง | PASS | ข้อความปุ่มค้นหา ปุ่มหลัก และเมนู Active มี contrast อย่างน้อย 6.28:1 ใน Light/Dark ตามสีที่คำนวณจาก Edge |
| ความสอดคล้องยอดและ CRUD | PASS | ค่าแสดงของรายการจัดซื้อหลังพัสดุยืนยัน ฿25.00, modal เงินยืม ฿20.00. ชุดทดสอบฐานแยกผ่าน 77 regression, 38 scoped HTTP, 52 workflow และ 45 HTTP workflow checks |
| Visual review | ตรวจภาพแล้ว / รอผู้ใช้ | [36 ภาพก่อนและหลัง](screenshots/global-ux-refinement/README.md) ครบ Desktop Light, Desktop Dark และ Mobile ทั้งกรณีว่างและมีข้อมูล |
| WCAG 2.2 AA ทั้งระบบ, Screen reader แบบ manual, Safari/Firefox และอุปกรณ์จริง | NOT TESTED | Coverage รอบนี้คือ browser Edge, ตัวอย่าง contrast, keyboard interactions และการคัดกรอง overflow |
| ภาพทุกหน้า/ทุกบทบาท | NOT TESTED | Browser visual review ครอบคลุม 3 URL. หน้าอื่นตรวจ render และผลของ shared shell ผ่านตัวอย่างและ role ของ browser test |
| การเขียนข้อมูลในฐานจริง | NOT TESTED | บันทึกรายการและทดสอบ flow ที่แก้ข้อมูลวางไว้ในฐานทดสอบทั้งหมด |

การตรวจรับภาพล่าสุดจากผู้ใช้ **FAIL — User Not Satisfied**. การตรวจรับ Production Pilot รอบนี้ยังเปิดอยู่.

## Premium Fintech — Navy & Indigo Hybrid

| ขอบเขต | สถานะ | หลักฐาน |
| --- | --- | --- |
| Browser และ responsive | PASS | Edge เปิด 6 URL จริงบน XAMPP และ test server, เก็บ Desktop 1440px Light/Dark, Tablet 768px, Mobile 390px. ตรวจ horizontal overflow ที่ 360, 390, 768, 1024, 1280, 1440 และ 1920px ในสองธีม รวม 252 กรณีจาก XAMPP, ปีปัจจุบันฐานทดสอบ และปีทดสอบ 2594 |
| Empty และ populated | PASS | บันทึกภาพทั้งสองสถานะ. ตรวจพบอย่างน้อยหนึ่งแถวที่ render จากฐานข้อมูลจริงของ test server ในทั้งหก URL เมื่อเลือกปีทดสอบ 2594. ไม่มีการเขียนข้อมูลเพิ่มในฐาน XAMPP |
| คีย์บอร์ดและสิทธิ์ | PASS | ลงชื่อเข้าด้วยบัญชีทดสอบ 5 บทบาท, sidebar collapse, mobile drawer เปิดและปิดด้วย Escape, เปิดประวัติกองกลางด้วย Enter และคืนโฟกัสเมื่อปิด, ตรวจสิทธิ์เข้าหน้างบรายได้ของฝ่ายแผน |
| Tabs, search และ tracking | PASS | สลับแท็บไปงบจริง, ค้นหาโครงการแล้วได้ empty state, กดการ์ดรอการเงินโอนแล้ว select และ URL ตรงกัน, ล้างตัวกรองกลับรายการทั้งหมด. ไม่มี uncaught page errors ในการตรวจ browser รอบนี้ |
| Contrast ตัวอย่าง | PASS | วัดคู่สีจาก Edge ทั้งสองธีม. ป้ายและยอดกองกลาง 7.59:1 และ 13.29:1, ข้อความ Sidebar 9.12:1, ปุ่มหลัก 6.29:1 |
| ค่าขนาดใหญ่และข้อความยาว | PASS | ทดสอบข้อความหัวหน้าไทยยาวและยอด ฿9,999,999,999,999.99 ที่ 360px ด้วยการเปลี่ยนค่าใน DOM ชั่วคราวในเบราว์เซอร์ทดสอบ. ตรวจเฉพาะ layout โดยไม่บันทึกข้อมูล |
| Regression | PASS | PHP syntax ของไฟล์ที่แก้, 35 render snapshots, 77 regression checks, 38 scoped HTTP checks, 52 workflow checks และ 45 HTTP workflow checks |
| Visual acceptance | รอผู้ใช้ตรวจรับ | [ภาพเปรียบเทียบ](screenshots/premium-fintech-refinement/README.md) |
| Safari, Firefox, อุปกรณ์จริง และ WCAG ทั้งระบบ | NOT TESTED | รอบนี้ตรวจด้วย Edge, คีย์บอร์ด และคู่สีตัวอย่าง |

ตารางงบและตารางติดตามที่กว้างยังเลื่อนในกรอบตารางบนมือถือ. ภาพ Before / After จากปีปัจจุบันฐานทดสอบอาจแสดงคิวว่างตามข้อมูลจริง ส่วนภาพหลังของปี 2594 ใช้ยืนยัน populated state.

## Milestone C — Global Design Consistency

| ขอบเขต | สถานะ | ผลที่ตรวจจริง |
| --- | --- | --- |
| Shared Shell และ Responsive | PASS | Edge เปิด 34 View paths จากฐานทดสอบด้วยบัญชีที่มีสิทธิ์. ตรวจ 7 ความกว้าง 360, 390, 768, 1024, 1280, 1440 และ 1920px ใน Light/Dark รวม 476 กรณี. รอบแรกพบ Error Log ขาด Sidebar และ purchase_history ล้น 14px ที่ 768px. แก้และตรวจซ้ำครบ 34 ผ่าน |
| XAMPP ก่อน/หลัง | PASS | 8 เส้นทางบน XAMPP เทียบกับเส้นทางเดียวกันบนฐานทดสอบ. มีภาพ Desktop Light/Dark, Tablet, Mobile. ชุดนี้แสดง Shell และ interaction กลาง ส่วนภาพ Pilot ที่มีข้อมูลแยกปีอยู่ใน Premium Fintech |
| Interaction | PASS | Collapse/Drawer ทั้ง 5 บทบาท, modal history เปิดด้วย Enter และคืน focus, settings tabs ใช้ลูกศร, disclosure ใช้ Enter, ตารางกว้างได้ scroll tabindex และ description, dropdown ปีและ notification เปิดได้, ตัวกรองและ tab งบทำงานเดิม |
| ตัวอย่าง Contrast | PASS | Settings active tab ใน Dark 8.10:1, primary action 6.29:1, Sidebar 9.12:1 และยอดหลัก 13.29:1 จากสีที่คำนวณใน Edge |
| Syntax และ read-only render | PASS | PHP lint, JavaScript syntax และ diff check. `tests/ui-review.cjs` ผ่าน 36 snapshots ได้แก่ 34 Views, รายละเอียดงบ scope เพิ่ม 1 และ Login 1. เพิ่ม assertion ว่าหน้า View มี Shared Shell และ CSS |
| Regression ฐานทดสอบ | PASS | 77 regression, 38 scoped HTTP, 52 workflow และ 45 HTTP workflow checks รวม 212 |
| WCAG ทั้งระบบ, screen reader, Safari/Firefox, concurrency และ performance | NOT TESTED | การผ่าน Edge overflow และ keyboard แบบตัวอย่างครอบคลุมเฉพาะสิ่งที่ระบุ. Concurrency และ performance อยู่ใน Final QA |
| Visual Acceptance รายหน้า | รอตรวจรับ | ผู้ใช้อนุมัติเฉพาะ Master Design ในคำสั่งรอบนี้. [ชุดภาพ Before / After](screenshots/milestone-c/README.md) |

งานรอบนี้ทดสอบที่กระทบข้อมูลผ่านฐานทดสอบ การจับภาพ XAMPP ใช้การอ่านหน้าจอหลัง Login.
