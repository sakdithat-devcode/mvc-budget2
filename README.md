# ระบบบริหารจัดการงบประมาณ (MVC Budget Management System)

## 📋 คำอธิบาย

ระบบการเงินแบบ Web-Based ที่ออกแบบมาสำหรับการจัดการงบประมาณ และการตัดสินใจด้านการเงินตามบทบาทของผู้ใช้งาน

---

## 👥 บทบาทและสิทธิ์ (Role-Based Access Control)

### 1. **งานแผน (Plan) 🎯**
- ✅ สร้างหมวดหมู่งบตายตัว
- ✅ เพิ่มโครงการอิสระ
- ✅ จัดการระบบปรับปรุงงบ
- ✅ ตัดงบประมาณออกจากระบบ
- ✅ ยืนยันการตัดงบ

### 2. **งานพัสดุ (Supply) 📦**
- ✅ บันทึกค่าใช้จ่ายจริง จากจัดซื้อจัดจ้าง
- ✅ ส่งยอดสุทธิให้งานแผน
- ✅ เพิ่มเติมข้อมูลการจัดซื้อ

### 3. **งานการเงิน (Finance) 💰**
- ✅ โอนเงินเบิกจ่าย
- ✅ จ่ายเงินยืมให้บุคลากร
- ✅ รับเคลียร์บิลพร้อมเงินทอน
- ✅ บันทึกรายการทางการเงิน

### 4. **ผู้บริหาร (Director) 👔**
- ✅ ดู Dashboard ภาพรวม (Drill-down ได้)
- ✅ ตรวจสอบประวัติการทำงาน (Audit Trail)
- ✅ วิเคราะห์งบประมาณ

---

## 🔄 เส้นทางการเงิน (Workflow)

### **เส้นทางที่ 1: สายงานจัดซื้อปกติ**
```
Plan ตั้งเรื่อง → "จองงบ" (ระบบอัตโนมัติ)
    ↓
Supply ดำเนินการจัดซื้อ → บันทึกยอดจ่ายจริง
    ↓
Plan ตัดงบ (คืนเงินเหลือเข้ากองกลาง)
    ↓
Finance โอนเงินเบิกจ่าย → ✅ เสร็จสิ้น
```

### **เส้นทางที่ 2: สายงานเงินยืม**
```
Finance จ่ายเงินยืม
    ↓
Supply นำเงินไปจัดซื้อตามระเบียบ
    ↓
Finance รับบิล + เงินทอน
    ↓
Plan บันทึกยอดใช้จ่ายจริง → ตัดงบโครงการ
    ↓
✅ เสร็จสิ้น
```

---

## 💾 ฐานข้อมูล (Database Schema)

### **1. Users (ผู้ใช้งาน)**
```sql
- id: INT (PK)
- username: VARCHAR(100)
- password: VARCHAR(255)
- role: ENUM('plan', 'supply', 'finance', 'director')
- status: ENUM('active', 'inactive')
```

### **2. Budget Categories (หมวดหมู่งบ)**
```sql
- id: INT (PK)
- name: VARCHAR(100)
```

### **3. Projects (โครงการ)**
```sql
- id: INT (PK)
- category_id: INT (FK)
- name: VARCHAR(255)
- estimated_amount: DECIMAL(15,2)  [งบประมาณการ]
- actual_amount: DECIMAL(15,2)     [งบที่ได้จริง]
- status: ENUM('active', 'inactive')
```

### **4. Transactions (รายการเบิก/ยืม)**
```sql
- id: INT (PK)
- project_id: INT (FK)
- created_by: INT (FK to User)
- transaction_type: ENUM('purchase', 'borrow')
- amount: DECIMAL(15,2)
- status: ENUM(
    'pending_supply',   [รอพัสดุ]
    'pending_plan',     [รอแผน ตัดงบ]
    'pending_finance',  [รอการเงิน โอนเงิน]
    'completed'         [เสร็จสิ้น]
  )
- current_assignee: ENUM('plan', 'supply', 'finance', 'director')
- created_at: TIMESTAMP
- remark: VARCHAR(255)
```

### **5. Audit Logs (บันทึกประวัติ)**
```sql
- id: INT (PK)
- transaction_id: INT (FK)
- user_id: INT (FK to User)
- action: VARCHAR(255)
- created_at: TIMESTAMP
```

---

## 📁 โครงสร้างไฟล์

```
mvc-budget/
├── auth/
│   ├── login.php          [หน้า Login]
│   ├── process.php        [ประมวลผล Login]
│   └── logout.php         [ออกจากระบบ]
│
├── config/
│   └── db.php             [เชื่อมต่อฐานข้อมูล]
│
├── controllers/
│   ├── AuthController.php       [จัดการ Auth]
│   ├── BudgetController.php     [จัดการงบประมาณ]
│   └── TransactionController.php [จัดการรายการเบิก/ยืม]
│
├── helpers/
│   ├── Auth.php           [Helper ตรวจสอบสิทธิ์]
│   └── AuditLog.php       [Helper บันทึกประวัติ]
│
├── actions/
│   ├── plan/
│   │   ├── add_project.php       [เพิ่มโครงการ]
│   │   └── cut_budget.php        [ตัดงบ]
│   ├── supply/
│   │   └── complete_purchase.php [บันทึกค่าใช้จ่ายจริง]
│   └── finance/
│       └── transfer_money.php    [โอนเงิน]
│
├── views/
│   ├── plan/index.php            [หน้า Plan]
│   ├── supply/index.php          [หน้า Supply]
│   ├── finance/index.php         [หน้า Finance]
│   └── director/
│       ├── index.php             [Dashboard ผู้บริหาร]
│       └── drill_down.php        [เจาะลึกโครงการ]
│
├── layouts/
│   ├── sidebar.php        [Sidebar]
│   ├── navbar.php         [Navbar]
│   └── footer.php         [Footer]
│
├── assets/
│   ├── css/
│   │   ├── bootstrap.min.css
│   │   └── style.css
│   └── js/
│       └── bootstrap.bundle.min.js
│
├── index.php              [หน้า index หลัก]
└── mvc_budget.sql         [Database backup]
```

---

## 🚀 วิธีการใช้งาน

### **1. Setup ฐานข้อมูล**
```sql
-- Import ไฟล์ mvc_budget.sql
-- ใช้ phpMyAdmin หรือ MySQL CLI
```

### **2. ข้อมูลเข้าสู่ระบบ (Sample Data)**
| Username | Password | Role    |
|----------|----------|---------|
| director    | 1234   | director|
| plan     | 1234 | plan    |
| supply   | 1234   | supply  |
| finance  | 1234  | finance |
| admin  | 1234  | admin |


### **3. เข้าสู่ระบบ**
```
URL: http://localhost/mvc-budget/auth/login.php
```

### **4. ตัวอย่าง Workflow**
1. **Plan** สร้างโครงการ "ปรับปรุงห้อง IT" งบ 50,000 บาท
2. **Supply** รับรายการ → ดำเนินการจัดซื้อ → บันทึกยอดจ่ายจริง 48,000 บาท
3. **Plan** ตัดงบ → ระบบคืนเงินเหลือ 2,000 บาท เข้ากองกลาง
4. **Finance** ตรวจสอบ → โอนเงิน 48,000 บาท
5. **Director** ดู Dashboard → เห็นสรุปภาพรวม

---

## 📊 Features

✅ **Role-Based Access Control** - สิทธิ์ตามบทบาท  
✅ **Workflow Management** - ขั้นตอนการทำงานชัดเจน  
✅ **Budget Tracking** - ติดตามงบประมาณ  
✅ **Audit Trail** - บันทึกประวัติการทำงาน  
✅ **Dashboard** - ภาพรวมแบบ Drill-down  
✅ **Responsive Design** - ใช้ได้ทั่วไป  

---

## 🔐 ความปลอดภัย

- ⚠️ **ลงชื่อเข้าใช้งาน**: ปัจจุบันตรวจสอบรหัสผ่านแบบ Plain (แนะนำใช้ password_hash)
- ⚠️ **Session Management**: ควรตั้งเวลา Session Timeout
- ⚠️ **SQL Injection**: ใช้ Prepared Statements (ปลอดภัย)
- ✅ **CSRF Protection**: ควรเพิ่ม CSRF Token

---

## 📝 หมายเหตุ

- ระบบนี้เป็นโครงร่างพื้นฐาน (Skeleton)
- แนะนำให้ใช้ Password Hash สำหรับความปลอดภัย
- สามารถปรับปรุงเพิ่มเติมตามความต้องการ

---

## 📧 ติดต่อ

หากมีคำถามหรือข้อเสนอแนะ สามารถติดต่อได้

---

**Created:** 2026-08-17  
**Version:** 1.0 (Beta)  
**Status:** Development
