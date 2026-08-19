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
        <!-- Year Badge -->
        <div class="year-badge d-none d-sm-block">
            ปีการศึกษา 2569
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