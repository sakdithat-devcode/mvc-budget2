<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? 'unknown';
$username = $_SESSION['username'] ?? 'Guest';
?>
<style>
    .sidebar {
        width: 280px;
        background: #4a5fc1;
        min-height: 100vh;
        overflow-y: auto;
    }
    .sidebar-menu {
        margin-top: 1rem;
    }
    .menu-item {
        color: rgba(255,255,255,0.85) !important;
        padding: 0.75rem 1rem;
        border-left: 3px solid transparent;
        transition: all 0.3s ease;
    }
    .menu-item:hover {
        background-color: rgba(255,255,255,0.1);
        border-left-color: #fff;
        color: #fff !important;
    }
    .menu-item.active {
        background-color: rgba(255,255,255,0.2);
        border-left-color: #fff;
        color: #fff;
    }
    .submenu-item {
        color: rgba(255,255,255,0.75) !important;
        padding: 0.5rem 1rem 0.5rem 2.5rem;
        font-size: 0.9rem;
        border-left: 3px solid transparent;
    }
    .submenu-item:hover {
        background-color: rgba(255,255,255,0.1);
        border-left-color: rgba(255,255,255,0.5);
        color: #fff !important;
    }
    .collapse-header {
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .collapse-header::after {
        content: '▼';
        font-size: 0.7rem;
        transition: transform 0.3s;
    }
    .collapse-header[aria-expanded="true"]::after {
        transform: rotate(180deg);
    }
</style>

<div class="sidebar p-3 text-white">
    <div class="mb-4">
        <h5 class="fw-bold mb-1">ระบบบริหาร</h5>
        <small class="text-white-50">งบประมาณ</small>
    </div>
    
    <hr class="text-white-50">
    
    <nav class="sidebar-menu">
        <?php if ($role == 'director'): ?>
            <!-- Director Menu -->
            <div class="menu-item">
                <a href="../../views/director/index.php" class="nav-link text-decoration-none text-white d-block">
                    Dashboard
                </a>
            </div>
            
            <div class="mb-2">
                <div class="collapse-header menu-item" data-bs-toggle="collapse" data-bs-target="#directorMenu">
                    รายงาน &amp; การวิเคราะห์
                </div>
                <div class="collapse" id="directorMenu">
                    <a href="../../views/director/audit.php" class="submenu-item nav-link text-decoration-none">
                        บันทึกการทำงาน
                    </a>
                    <a href="../../views/director/analysis.php" class="submenu-item nav-link text-decoration-none">
                        วิเคราะห์งบประมาณ
                    </a>
                </div>
            </div>
        
        <?php elseif ($role == 'plan'): ?>
            <!-- Plan Menu -->
            <div class="menu-item">
                <a href="../../views/plan/index.php" class="nav-link text-decoration-none text-white d-block">
                    Dashboard
                </a>
            </div>
            
            <div class="mb-2">
                <div class="collapse-header menu-item" data-bs-toggle="collapse" data-bs-target="#planMenu">
                    จัดการโครงการ
                </div>
                <div class="collapse" id="planMenu">
                    <a href="../../views/plan/categories.php" class="submenu-item nav-link text-decoration-none">
                        หมวดหมู่งบตายตัว
                    </a>
                    <a href="../../views/plan/add_project.php" class="submenu-item nav-link text-decoration-none">
                        เพิ่มโครงการใหม่
                    </a>
                    <a href="../../views/plan/adjust_budget.php" class="submenu-item nav-link text-decoration-none">
                        ปรับปรุงงบประมาณ
                    </a>
                    <a href="../../views/plan/cut_budget.php" class="submenu-item nav-link text-decoration-none">
                        ตัดงบประมาณ
                    </a>
                </div>
            </div>
        
        <?php elseif ($role == 'supply'): ?>
            <!-- Supply Menu -->
            <div class="menu-item">
                <a href="../../views/supply/index.php" class="nav-link text-decoration-none text-white d-block">
                    Dashboard
                </a>
            </div>
            
            <div class="mb-2">
                <div class="collapse-header menu-item" data-bs-toggle="collapse" data-bs-target="#supplyMenu">
                    จัดการการจัดซื้อ
                </div>
                <div class="collapse" id="supplyMenu">
                    <a href="../../views/supply/record_expense.php" class="submenu-item nav-link text-decoration-none">
                        บันทึกค่าใช้จ่ายจริง
                    </a>
                    <a href="../../views/supply/purchases.php" class="submenu-item nav-link text-decoration-none">
                        ข้อมูลการจัดซื้อ
                    </a>
                </div>
            </div>
        
        <?php elseif ($role == 'finance'): ?>
            <!-- Finance Menu -->
            <div class="menu-item">
                <a href="../../views/finance/index.php" class="nav-link text-decoration-none text-white d-block">
                    Dashboard
                </a>
            </div>
            
            <div class="mb-2">
                <div class="collapse-header menu-item" data-bs-toggle="collapse" data-bs-target="#financeMenu">
                    จัดการเงิน
                </div>
                <div class="collapse" id="financeMenu">
                    <a href="../../views/finance/transfer.php" class="submenu-item nav-link text-decoration-none">
                        โอนเงินเบิกจ่าย
                    </a>
                    <a href="../../views/finance/loans.php" class="submenu-item nav-link text-decoration-none">
                        จ่ายเงินยืมบุคลากร
                    </a>
                    <a href="../../views/finance/receipts.php" class="submenu-item nav-link text-decoration-none">
                        รับบิล &amp; เงินทอน
                    </a>
                </div>
            </div>
        
        <?php elseif ($role == 'admin'): ?>
            <!-- Admin Menu -->
            <div class="menu-item">
                <a href="../../views/admin/index.php" class="nav-link text-decoration-none text-white d-block">
                    Admin Dashboard
                </a>
            </div>
            
            <div class="mb-2">
                <div class="collapse-header menu-item" data-bs-toggle="collapse" data-bs-target="#adminMenu">
                    จัดการระบบ
                </div>
                <div class="collapse" id="adminMenu">
                    <a href="../../views/admin/users.php" class="submenu-item nav-link text-decoration-none">
                        จัดการผู้ใช้
                    </a>
                    <a href="../../views/admin/logs.php" class="submenu-item nav-link text-decoration-none">
                        บันทึกระบบ
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </nav>
    
    <hr class="text-white-50 my-4">
    
    <!-- User Info -->
    <div class="small text-white-50 mb-3">
        <p class="mb-1"><strong class="text-white">ผู้ใช้:</strong></p>
        <p class="mb-2"><?php echo htmlspecialchars($username); ?></p>
        <p class="mb-1"><strong class="text-white">บทบาท:</strong></p>
        <p>
            <?php 
            $role_text = [
                'director' => 'ผู้บริหาร',
                'plan' => 'งานแผน',
                'supply' => 'งานพัสดุ',
                'finance' => 'งานการเงิน',
                'admin' => 'Admin'
            ];
            echo $role_text[$role] ?? $role;
            ?>
        </p>
    </div>
    
    <hr class="text-white-50">
    <a class="menu-item nav-link text-decoration-none text-warning" href="../../auth/logout.php">
        ออกจากระบบ
    </a>
</div>

<script>
    // Set active menu based on current URL
    document.querySelectorAll('.sidebar-menu a').forEach(link => {
        if (link.href === window.location.href) {
            link.parentElement.classList.add('active');
        }
    });
</script>

