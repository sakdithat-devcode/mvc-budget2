# MVC-BUDGET2 · Design System

Milestone B · ติดตั้งระบบออกแบบกลางแล้ว ใช้จริงบน Pilot และรอตรวจรับด้าน Visual Design

## ทิศทาง

หน้าจอทำงานใช้หัวข้อสั้น ปุ่มหลักหนึ่งปุ่มต่อช่วงงาน และยอดเงินที่สะดุดตาก่อนตาราง คิวจัดซื้อต้องบอกได้ในแถวเดียวว่าเป็นงานอะไร อยู่ที่ฝ่ายไหน และยอดเท่าไร ใช้พื้นสว่าง เส้นขอบบาง มุมโค้งเฉพาะพื้นผิวที่โต้ตอบ และแสดงสีร่วมกับข้อความสถานะ

- ใช้หลักสรุปการเงินแล้วเจาะรายละเอียดจาก [Mercury Insights](https://support.mercury.com/hc/en-us/articles/44277089544084-Insights-page-overview) และ [Monarch Dashboard](https://help.monarch.com/hc/en-us/articles/360058127551-Customizing-Your-Dashboard).
- ใช้แนวทางค้นหาและกรองที่คงบริบทจาก [Stripe Dashboard](https://docs.stripe.com/dashboard/search) และทำให้ขั้นอนุมัติกับผู้รับผิดชอบเห็นชัดตามแนวทาง [Ramp](https://support.ramp.com/hc/en-us/articles/20843280013459-Setting-up-spend-request-approvals).
- ใช้แนวทาง navigation แบบกระชับและตำแหน่งคำสั่งคงที่ตาม brief อ้างอิง Linear โดยใช้โครงเมนูของ MVC-BUDGET2.

## สีและตัวอักษร

| Token ที่เสนอ | Light mode |
|---|---|
| `--color-primary` | `#0F172A` |
| `--color-accent` / `--color-accent-hover` | `#4F46E5` / `#4338CA` |
| `--color-background` / `--color-surface` / `--color-border` | `#F8FAFC` / `#FFFFFF` / `#E2E8F0` |
| `--color-text` / `--color-text-secondary` | `#0F172A` / `#64748B` |
| `--color-success` / `--color-warning` | `#059669` / `#D97706` |
| `--color-danger` / `--color-info` | `#DC2626` / `#2563EB` |

สีสถานะใช้ token คู่พื้นและตัวอักษร แยกค่าจากสีต้นทางเมื่อต้องเพิ่ม contrast ส่วน dark mode ใช้ชื่อ token เดียวกันและทวนทุกคู่สีอีกครั้ง การตั้งค่าธีม/สีจากผู้ดูแลและฟอนต์ส่วนบุคคลยังต้องใช้พฤติกรรมเดิม โดยออกแบบ token สำหรับค่าที่ผู้ใช้ปรับได้แยกจากค่าเริ่มต้น ตรวจข้อความรวมถึง placeholder ตาม [W3C Contrast Minimum](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum).

- ไทยใช้ IBM Plex Sans Thai และอังกฤษใช้ Inter เป็นค่าเริ่มต้น เสนอเก็บ WOFF2 ในโปรเจกต์หลังตรวจ license และ subset พร้อม fallback สำหรับ XAMPP.
- สเกลเริ่มต้น 12, 14, 16, 20, 24, 32 px และน้ำหนัก 400/500/600/700 ใช้ tabular numbers สำหรับยอดและตาราง.
- ระยะ 4, 8, 12, 16, 24, 32, 40, 48 px; มุมคอนโทรล 8–10 px, panel 12–16 px; ใช้ border เป็นหลักและเงาสำหรับ overlay.
- ใช้ Bootstrap Icons ชุดเดียวในช่วงแรกเพื่อลด dependency และแทน emoji ใน UI ที่ปรับ รักษาชื่อที่อ่านได้สำหรับไอคอนปุ่ม.

## Component architecture

| ชั้น | สัญญาของการนำกลับมาใช้ |
|---|---|
| Foundation | CSS token และ alias เข้าชื่อเดิม แยกพื้นผิว ตัวอักษร สีสถานะ โฟกัส ระยะ และ motion 150–250 ms รองรับ reduced motion |
| Layout | ใช้ `layouts/sidebar.php`, `navbar.php`, `footer.php` เดิมเป็นฐาน เพิ่ม partial เฉพาะส่วนที่ซ้ำและรักษา relative URL |
| Controls | Button, select, search, date, checkbox, radio, toggle และ input ใช้ label/description/error เชื่อมด้วย ID และอ่านได้จากคีย์บอร์ด |
| Data display | KPI, table, currency, badge, progress, breadcrumbs, pagination และ empty/error state ใช้ markup ตามชนิดข้อมูล ตารางจัดยอดชิดขวา |
| Overlays & feedback | ใช้ Bootstrap เดิมสำหรับ modal/dropdown/tooltip ที่ใช้อยู่ จัดมาตรฐาน confirmation, toast และคืน focus หลังปิด Skeleton ใช้เฉพาะบริเวณที่รอข้อมูลจริง |
| Behavior | ขยาย `interface.js` สำหรับ enhancement ที่ใช้ร่วมกัน คง JS เฉพาะหน้างบ/คิวเมื่อจำเป็น ทุกฟอร์มยังส่ง endpoint/CSRF/ชื่อฟิลด์เดิม |

พิจารณากราฟจากข้อมูลจริงใน Milestone D หลังตกลงนิยามยอด ใช้ตารางหรือข้อความที่เข้าถึงข้อมูลเดียวกันได้ ยังไม่มีเหตุให้เพิ่ม Tailwind, React, Vue หรือ framework build ใหม่.

## การใช้จริงใน Milestone B

| ไฟล์ | หน้าที่ |
|---|---|
| `assets/css/design-system.css` | จุดโหลดเดียวสำหรับ tokens, base และ components โหลดหลัง Bootstrap และ CSS เฉพาะหน้า |
| `assets/css/design/tokens.css` | ตัวแปรสีและ semantic pairs, type scale, spacing, geometry, motion, focus และ z-index |
| `assets/css/design/base.css` | Local font faces, typography, layout helpers, legacy aliases และ reduced motion ภายใต้ `.ds` |
| `assets/css/design/components.css` | สไตล์คอมโพเนนต์ ใช้โครงสร้าง Bootstrap เดิมสำหรับการเปิด/ปิด interactive UI |
| `assets/css/design/showcase.css`, `assets/js/design-showcase.js` | Layout และ interaction สำหรับ Showcase เท่านั้น |
| `assets/fonts/` | Inter Latin และ IBM Plex Sans Thai สี่น้ำหนัก พร้อม OFL ของทั้งสองชุด ไฟล์ WOFF2 มาจาก Google Fonts และโหลดผ่าน Apache/PHP จากโปรเจกต์โดยตรง |

เพิ่มคลาส `.ds` ให้พื้นที่ที่ปรับแล้ว ใช้ `.ds-panel` สำหรับพื้นผิว, `.ds-kpi` กับ `dt/dd` สำหรับยอด, `.ds-money` สำหรับตัวเลขเด่น และ `.ds-numeric` กับเซลล์จำนวนเงิน ข้อความสถานะใช้ `.ds-status` และ `data-tone` โดยคงข้อความอยู่ใน DOM ฟอร์มใช้ `.form-control`, `.form-select` และ `.form-check` พร้อม label และ `aria-describedby` ตามเดิม CSS ใหม่ให้ typography เริ่มต้นของ Pilot ส่วนตัวเลือกและค่าที่บันทึกในหน้าตั้งค่าส่วนตัวอยู่ในระบบเดิม.

หน้าที่ใช้จริงคือ `views/shared/operations.php` และ `views/shared/budget_workspace.php` หน้าอื่นที่ใช้ budget partial ได้สไตล์เดียวกัน การย้าย sidebar/header ทั้งระบบและการนำสไตล์ไปใช้กับ view อื่นอยู่ใน milestone ถัดไป.

## Financial terminology mapping

| ชื่อที่ใช้ | Backend / ความหมาย | ชื่อที่ต้องระวัง |
|---|---|---|
| กองกลางพร้อมจัดสรร | `getCentralFundSummary()['remaining']` ต่อชุดงบ | คนละฐานกับงบคงเหลือของโครงการ |
| งบที่จัดสรร | รวมวงเงินโครงการตามชุดงบ หลีกเลี่ยงการนับแม่/ลูกซ้ำตามข้อมูลเดิม | ไม่มีความหมายว่าโอนหรือจ่ายแล้ว |
| ตัดงบแล้ว | `projects.actual_amount` ในงบจริง/รายได้ รวมวงเงินที่ถูกกันตามเงื่อนไขเดิม | คำว่า “ใช้ไป” อาจทำให้เข้าใจว่าเป็นยอดจ่ายจริง |
| งบโครงการคงเหลือ | จัดสรรลบยอดตัดตามสูตรเดิม | ต้องแยกจากยอดจ่ายได้ |
| วงเงินที่ขอ / ยอดจัดซื้อจริง | `operation_requests.amount` / `accepted_amount` ตามขั้นตอนและประเภท | คิวงานเลือกแสดงยอดที่เกี่ยวข้องกับขั้นตอน ไม่ใช่ยอดเดียวกันทุกสถานะ |
| รอโอน / จ่ายแล้ว | รายการที่อยู่คิวการเงินใช้ยอดพร้อมเบิกลบที่จ่าย; ยอดจ่ายใช้ผลรวม `operation_payments` | แสดงเฉพาะยอดค้างที่อนุมัติแล้วในการเงิน |
| จ่ายสุทธิรวมเงินยืมค้าง | Operations summary รวมยอดจ่ายและยอดเงินยืมที่ฐานเดิมจัดเป็นเงินจ่าย | ใช้ชื่อเต็มเมื่อเทียบยอดกับหน้ารายละเอียดธุรกรรม |
| ยอดจ่ายได้ในระบบ | `Database::cashBalance()` ตามปีและแหล่งเงิน | ไม่ควรเรียกว่าเงินฝากธนาคาร |

Milestone B ใช้คำและสูตรจาก Backend เดิม ข้อเสนอสำหรับ D คือแยกยอดโอนจริงออกจากยอดตัดงบในทุก KPI และระบุองค์ประกอบเงินยืมเมื่อแสดงยอดรวม.

## เปิด Showcase

เปิด [Showcase สำหรับฐานทดสอบ](http://127.0.0.1:8097/dev/design-system.php) หลังเข้าสู่ระบบด้วยบัญชีผู้ดูแลฐานทดสอบ หน้าอนุญาตเฉพาะ loopback, `mvc_budget_test` และ role `admin` ตัวอย่างปุ่มและฟอร์มทำงานในเบราว์เซอร์ จึงไม่บันทึกธุรกรรมจริง.

หากพอร์ต 8097 ยังไม่เปิด ให้รันจากโฟลเดอร์โปรเจกต์ด้วย PHP ของ XAMPP

```powershell
$env:DB_NAME = 'mvc_budget_test'
& C:/xampp/php/php.exe -S 127.0.0.1:8097 -t .
```

## Global UX Refinement — Production pilot

`assets/css/design/tokens.css` เป็นแหล่งสีและ semantics สำหรับ Shell และ Pilot ทั้ง Light และ Dark. `fonts.css` รวม Inter และ IBM Plex Sans Thai แบบ local ไว้จุดเดียว ใช้ร่วมกันผ่าน `base.css` และ `production.css`. Scope ของ `production.css` คือ `.app-shell-sidebar`, `.app-navbar`, `.production-pilot` และโมดัลที่หน้า opt-in ด้วย `.pilot-page`. เนื้อหาหน้าอื่นยังใช้ stylesheet เดิม.

- `pilot-header.php` รับ `$page_title`, `$pageDescription` และ `$pageAction` ที่เป็นลิงก์รองหรือปุ่มเปิด Bootstrap Modal. ใช้ชื่อเดียวกับ breadcrumb ของ Navbar. อนุญาต action หลังตรวจสิทธิ์ใน View.
- `pilot-toolbar.php` รับ `$searchId`, `$searchPlaceholder`, `$search`, `$hasFilters` และ path ของ partial ฟิลด์ที่กำหนดโดย View. แบบฟอร์มใช้ GET เดิม. แสดงจำนวนรายการ **เฉพาะหน้าที่เปิด**. ล้างตัวกรองกลับคิวตัดงบหรือคิวเสร็จสิ้นเมื่อเข้าจากคิวดังกล่าว.
- `pilot-empty.php` รับ `$emptyState` ที่มี `type`, `title`, `description` ตามบริบท. รองรับ data, search, pending, restricted, loading และ error โดยใช้สถานะสามชนิดแรกในหน้าจริงรอบนี้. การจำกัดสิทธิ์จริงยังผ่าน Auth เดิม.
- `.ui-action` ใช้กับการกระทำรองและตัวเปิดตัวกรอง, `.ui-text-link` ใช้กับลิงก์ในข้อความ, `.ui-navigation-row` ใช้กับลิงก์ข้ามไปส่วนงานอื่น. `.pilot-disclosure` คงพฤติกรรม HTML details และเพิ่ม Chevron.
- `.pilot-table` ใช้หัวตารางโทนกลางและเส้นแบ่งแถว. ตารางเงินยืมจัดวางใหม่บนจอแคบโดยรักษาโครงสร้างและ ARIA ของตาราง. แถวงานโครงการลิงก์ถึงรายละเอียดเดิม. ยอดเงินบาทใช้ทศนิยมเดิม ตัวเลขความกว้างคงที่ และชิดขวา.
- `.pilot-info` ใช้กับคำอธิบายการจองงบและการส่งจ่าย. คำเตือน closed year และการยืนยันตีกลับยังใช้สถานะเตือน.

ดู [Component Inventory](UXUI_COMPONENT_INVENTORY.md) สำหรับขอบเขตแต่ละ View.

## Premium Fintech — Navy & Indigo Hybrid

| Surface | Light mode |
| --- | --- |
| Navigation | Navy `#142238`, hover `#223550`, active `#334B73`, ข้อความ `#B8C5D6` และขาวสำหรับเมนูที่เลือก |
| Application canvas | Slate `#E9EEF5` |
| Header, project workspace, tracking | `#FFFFFF` และเส้นขอบ `#D5DDE8` |
| Fund overview | Muted `#F1F5F9` |
| Primary balance | `#1E304B` และยอดสีขาว |
| Primary action | Indigo `#4F46E5`, hover `#4338CA` |

ปรับ token ใน `assets/css/design/tokens.css`. Shell ใช้ `production.css` ร่วมทุกบทบาท ส่วน `.premium-budget` ใช้กับหน้างบรายได้และงบจริงของฝ่ายแผน และ `.premium-tracking` ใช้กับหน้าติดตาม. มาตรฐานใช้ Inter และ IBM Plex Sans Thai, หัวหน้า 26–30px, หัวส่วน 17–18px, ยอดหลัก 26–32px บนเดสก์ท็อป, เนื้อหา 14px, ป้ายรอง 13px และ caption 12px. แท็บใช้เส้น Indigo ระบุเมนูปัจจุบัน. สถานะย้อนหลังของปีงบประมาณใช้ semantic warning แบบพื้นอ่อน. การ์ดติดตามใช้ตัวเลขที่อ่านได้ในทุกสถานะและลิงก์กรองตามเดิม.

## Master Design Lock — Milestone C

Navy & Indigo Hybrid ที่ผู้ใช้อนุมัติเป็นทิศทางหลัก. ค่าจาก Premium Fintech Refinement และภาพหน้าจอใน `docs/screenshots/premium-fintech-refinement/` เป็น reference. คง palette และ IBM Plex Sans Thai กับ Inter โดยตัวเลือกฟอนต์ส่วนบุคคลยังใช้ได้.

- `production.css` ดูแล Shell, Pilot และ Premium workspaces. `application.css` map Bootstrap และ legacy semantic variables ให้ใช้ Master Tokens เมื่อมี Sidebar ร่วม. Login อยู่ในขอบเขต Milestone F.
- Primary/secondary, tabs, pagination, accordion, dropdown, modal, alert, badge, toast, loading placeholder และ error feedback รับสถานะผ่าน class เดิม. Component กลางแบบ opt-in เช่น header, toolbar และ empty state ยังใช้ partial เดิม. ไม่มีปุ่มหรือ widget ใหม่เมื่อหน้าเดิมไม่มี action รองรับ.
- Interaction กลางคง semantic heading, คืน focus ให้ modal trigger เมื่อจำเป็น และเพิ่มคำอธิบายตารางเลื่อนด้วย `aria-describedby` โดยเก็บ accessible name เดิม. ตรวจซ้ำหลังเปิดแท็บ, modal และ disclosure. 
- CSS และ JavaScript รายหน้ายังอยู่เพื่อรักษาการทำงานเดิม. เลิกใช้ override รายหน้าเมื่อย้าย archetype นั้นใน milestone ที่เกี่ยวข้อง.
