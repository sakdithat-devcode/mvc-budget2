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

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 18, 2026 at 03:49 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mvc_budget`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) DEFAULT NULL,
  `project_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `budget_categories`
--

CREATE TABLE `budget_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `budget_categories`
--

INSERT INTO `budget_categories` (`id`, `name`) VALUES
(1, 'เงินเดือนและค่าตอบแทน'),
(2, 'สิ่งก่อสร้างและปรับปรุง'),
(3, 'ครุภัณฑ์และอุปกรณ์'),
(4, 'บริการและการประกอบการ');

-- --------------------------------------------------------

--
-- Table structure for table `projects`
--

CREATE TABLE `projects` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `estimated_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `actual_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `project_id` int(11) NOT NULL,
  `created_by` int(11) NOT NULL,
  `transaction_type` enum('purchase','borrow') NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `actual_amount` decimal(15,2) DEFAULT NULL,
  `status` enum('pending_supply','pending_plan','pending_finance','completed') NOT NULL,
  `current_assignee` enum('plan','supply','finance','director') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `remark` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('plan','supply','finance','director','admin') NOT NULL,
  `status` enum('active','inactive') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `username`, `password`, `role`, `status`) VALUES
(1, 'admin', '1234', 'admin', 'active'),
(3, 'director', '1234', 'director', 'active'),
(4, 'plan', '1234', 'plan', 'active'),
(5, 'supply', '1234', 'supply', 'active'),
(6, 'finance', '1234', 'finance', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `budget_categories`
--
ALTER TABLE `budget_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `budget_categories`
--
ALTER TABLE `budget_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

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
│   ├── plan/index_plan.php            [หน้า Plan]
    ├── admin/index_admin.php            [หน้า admin]
│   ├── supply/index_supply.php          [หน้า Supply]
│   ├── finance/index_finance.php         [หน้า Finance]
│   └── director/
│       ├── index_director.php             [Dashboard ผู้บริหาร]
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
