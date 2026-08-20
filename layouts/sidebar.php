<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? 'unknown';
$username = $_SESSION['username'] ?? 'Guest';
$user_initial = mb_substr($username, 0, 1, 'UTF-8');
?>

<div class="sidebar offcanvas-md offcanvas-start py-4 d-flex flex-column" tabindex="-1" id="sidebarMenu" aria-labelledby="sidebarMenuLabel">
    <div class="offcanvas-header d-md-none px-4">
        <h5 class="offcanvas-title text-white fw-bold" id="sidebarMenuLabel">เมนูหลัก</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-0 flex-grow-1">
        
        <!-- Brand Area -->
        <div class="px-4 mb-4 d-none d-md-block">
            <div class="sidebar-brand">
                <div class="brand-icon shadow-sm">
                    <i class="bi bi-wallet2 text-white fs-5"></i>
                </div>
                <div class="brand-text text-white">
                    <h6>MVC BUDGET PRO</h6>
                    <small>ระบบบริหารงบประมาณวิทยาลัย</small>
                </div>
            </div>
        </div>
        
        <div class="menu-section-title px-4 mt-2">เมนูหลัก</div>
        
        <!-- Main Navigation -->
        <nav class="sidebar-menu flex-grow-1">
            <?php if ($role == 'director'): ?>
                <div class="menu-item">
                    <a href="../../views/director/index_director.php" class="nav-link">
                        <i class="bi bi-grid-1x2"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="menu-section-title px-4 mt-4">รายงาน & การวิเคราะห์</div>
                <div class="menu-item">
                    <a href="../../views/director/audit.php" class="nav-link">
                        <i class="bi bi-journal-text"></i>
                        <span>บันทึกการทำงาน</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/director/analysis.php" class="nav-link">
                        <i class="bi bi-graph-up"></i>
                        <span>วิเคราะห์งบประมาณ</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/director/tracking.php" class="nav-link">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>ติดตามสถานะเบิกจ่าย</span>
                    </a>
                </div>
            
            <?php elseif ($role == 'plan'): ?>
                <div class="menu-section-title px-4 mt-4">จัดการโครงการ</div>
                <div class="menu-item">
                    <a href="../../views/plan/manage_structure.php" class="nav-link">
                        <i class="bi bi-folder-plus"></i>
                        <span>จัดการโครงการและหมวดหมู่</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/plan/installments.php" class="nav-link">
                        <i class="bi bi-calendar-check"></i>
                        <span>แผนงบประมาณรายงวด</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="../../views/plan/cut_budget.php" class="nav-link">
                        <i class="bi bi-scissors"></i>
                        <span>ตัดงบประมาณ</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/plan/tracking.php" class="nav-link">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>ติดตามสถานะเบิกจ่าย</span>
                    </a>
                </div>
            
            <?php elseif ($role == 'supply'): ?>
                <div class="menu-item">
                    <a href="../../views/supply/index_supply.php" class="nav-link">
                        <i class="bi bi-grid-1x2"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="menu-section-title px-4 mt-4">จัดการการจัดซื้อ</div>
                <div class="menu-item">
                    <a href="../../views/supply/record_expense.php" class="nav-link">
                        <i class="bi bi-receipt"></i>
                        <span>บันทึกค่าใช้จ่ายจริง</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/supply/purchases.php" class="nav-link">
                        <i class="bi bi-bag-check"></i>
                        <span>ข้อมูลการจัดซื้อ</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/supply/tracking.php" class="nav-link">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>ติดตามสถานะเบิกจ่าย</span>
                    </a>
                </div>
            
            <?php elseif ($role == 'finance'): ?>
                <div class="menu-item">
                    <a href="../../views/finance/index_finance.php" class="nav-link">
                        <i class="bi bi-grid-1x2"></i>
                        <span>Dashboard</span>
                    </a>
                </div>
                <div class="menu-section-title px-4 mt-4">จัดการเงิน</div>
                <div class="menu-item">
                    <a href="../../views/finance/transfer.php" class="nav-link">
                        <i class="bi bi-send-check"></i>
                        <span>โอนเงินเบิกจ่าย</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/finance/tracking.php" class="nav-link">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>ติดตามสถานะเบิกจ่าย</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/finance/loans.php" class="nav-link">
                        <i class="bi bi-cash-coin"></i>
                        <span>จ่ายเงินยืมบุคลากร</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/finance/receipts.php" class="nav-link">
                        <i class="bi bi-file-earmark-check"></i>
                        <span>รับบิล & เงินทอน</span>
                    </a>
                </div>
            
            <?php elseif ($role == 'admin'): ?>
                <div class="menu-item">
                    <a href="../../views/admin/index_admin.php" class="nav-link">
                        <i class="bi bi-shield-lock"></i>
                        <span>Admin Dashboard</span>
                    </a>
                </div>
                <div class="menu-section-title px-4 mt-4">จัดการระบบ</div>
                <div class="menu-item">
                    <a href="../../views/admin/users.php" class="nav-link">
                        <i class="bi bi-people"></i>
                        <span>จัดการผู้ใช้</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/admin/logs.php" class="nav-link">
                        <i class="bi bi-journal-code"></i>
                        <span>บันทึกระบบ</span>
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if ($role !== 'admin' && $role !== 'unknown'): ?>
                <div class="mt-4"></div>
                <div class="menu-section-title px-4">การตั้งค่า</div>
                <div class="menu-item">
                    <a href="../../views/settings/index_setting.php" class="nav-link">
                        <i class="bi bi-gear"></i>
                        <span>การตั้งค่า</span>
                    </a>
                </div>
            <?php endif; ?>
        </nav>
        
        <!-- User Info Footer -->
        <div class="mt-auto pt-3 px-4" style="border-top: 1px solid rgba(255,255,255,0.05);">
            <div class="d-flex align-items-center justify-content-between mb-3 text-white">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar-circle shadow-sm text-white d-flex align-items-center justify-content-center fw-bold" style="background-color: var(--brand-primary); width: 40px; height: 40px; border-radius: 50%;">
                        <?php echo htmlspecialchars($user_initial); ?>
                    </div>
                    <div>
                        <p class="mb-0 fw-semibold text-white" style="font-size: 0.9rem;"><?php echo htmlspecialchars($username); ?></p>
                        <p class="mb-0 text-white-50" style="font-size: 0.75rem;">
                            <?php 
                            $role_text = [
                                'director' => 'ผู้บริหาร',
                                'plan' => 'ฝ่ายแผนงาน',
                                'supply' => 'งานพัสดุ',
                                'finance' => 'งานการเงิน',
                                'admin' => 'ผู้ดูแลระบบ'
                            ];
                            echo $role_text[$role] ?? $role;
                            ?>
                        </p>
                    </div>
                </div>
                <a href="../../auth/logout.php" class="text-white-50 text-decoration-none hover-text-white" title="ออกจากระบบ">
                    <i class="bi bi-box-arrow-right fs-5"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.sidebar-menu a').forEach(link => {
        // Checking for partial match (so sub-pages light up the main nav link too)
        // Adjust logic if needed. Exact match:
        if (window.location.href.includes(link.getAttribute('href').replace('../../', ''))) {
            link.parentElement.classList.add('active');
        }
    });
</script>
