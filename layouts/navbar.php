<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$username = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Unknown';
$user_initial = mb_substr($username, 0, 1, 'UTF-8');
$page_title = $page_title ?? 'หน้าหลัก';
?>
<nav class="navbar navbar-expand bg-white px-4 py-2">
  <div class="container-fluid p-0">
    <div class="d-flex align-items-center">
        <button class="navbar-toggler d-md-none me-3 border-0 bg-transparent nav-icon" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
            <i class="bi bi-list"></i>
        </button>
        <!-- Breadcrumbs Placeholder -->
        <div class="breadcrumb-text d-none d-sm-block">
            <a href="../../views/<?php echo $_SESSION['role'] ?? 'plan'; ?>/index_<?php echo $_SESSION['role'] ?? 'plan'; ?>.php" class="text-decoration-none text-dark">ระบบจัดการงบประมาณ</a> <span class="mx-2 text-muted">></span> <span class="active"><?php echo htmlspecialchars($page_title); ?></span>
        </div>
    </div>
    
    <div class="d-flex ms-auto align-items-center gap-4">
        <!-- Fiscal Year Switcher -->
        <?php
        if (!isset($_SESSION['fiscal_year_id'])) {
            $fy_res = $conn->query("SELECT id, year_name FROM fiscal_years WHERE is_active = 1 LIMIT 1");
            if ($fy_res && $fy_res->num_rows > 0) {
                $fy_row = $fy_res->fetch_assoc();
                $_SESSION['fiscal_year_id'] = $fy_row['id'];
                $_SESSION['fiscal_year_name'] = $fy_row['year_name'];
            }
        }
        $fiscal_years_res = $conn->query("SELECT id, year_name FROM fiscal_years ORDER BY year_name DESC");
        ?>
        <div class="dropdown d-none d-sm-block">
            <button class="btn btn-light btn-sm dropdown-toggle rounded-pill px-3 fw-bold" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="color: var(--brand-dark); background-color: #f3f6fa; border: 1px solid #e0e6ed;">
                <i class="bi bi-calendar3 me-1 text-primary"></i> ปีงบประมาณ <?php echo $_SESSION['fiscal_year_name'] ?? '2569'; ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius: 12px; overflow: hidden;">
                <li><h6 class="dropdown-header">เลือกปีงบประมาณ</h6></li>
                <?php if ($fiscal_years_res): while($fy = $fiscal_years_res->fetch_assoc()): ?>
                <li>
                    <form action="../../actions/switch_fiscal_year.php" method="POST" class="m-0 p-0">
                        <input type="hidden" name="fiscal_year_id" value="<?php echo $fy['id']; ?>">
                        <button type="submit" class="dropdown-item py-2 <?php echo (isset($_SESSION['fiscal_year_id']) && $_SESSION['fiscal_year_id'] == $fy['id']) ? 'active bg-primary text-white' : ''; ?>">
                            ปีงบประมาณ <?php echo htmlspecialchars($fy['year_name']); ?>
                        </button>
                    </form>
                </li>
                <?php endwhile; endif; ?>
            </ul>
        </div>
        
        <!-- Notification -->
        <div class="nav-icon">
            <i class="bi bi-bell"></i>
            <span class="indicator"></span>
        </div>
        
        <!-- Profile Dropdown -->
        <div class="user-profile dropdown" style="cursor: pointer;" data-bs-toggle="dropdown" aria-expanded="false">
            <div class="avatar-circle">
                <?php echo $user_initial; ?>
            </div>
            <div class="d-none d-md-block" style="line-height: 1.2;">
                <div style="font-size: 0.85rem; font-weight: 500; color: var(--text-dark);"><?php echo $username; ?></div>
                <div style="font-size: 0.75rem; color: var(--text-muted);">ผู้ใช้งาน</div>
            </div>
        </div>
        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm mt-2" style="border-radius: 10px;">
            <li><a class="dropdown-item py-2 text-muted" href="../../auth/logout.php"><i class="bi bi-box-arrow-right me-2"></i> ออกจากระบบ</a></li>
        </ul>
    </div>
  </div>
</nav>