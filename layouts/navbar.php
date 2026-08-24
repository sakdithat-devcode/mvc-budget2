<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/Notification.php';

$username = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Unknown';
$user_role = $_SESSION['role'] ?? 'plan';
$user_id = $_SESSION['user_id'] ?? null;
$user_initial = mb_substr($username, 0, 1, 'UTF-8');
$page_title = $page_title ?? 'หน้าหลัก';

// Fetch notifications for current user and role
$unread_count = Notification::getUnreadCount($conn, $user_role, $user_id);
$notifications = Notification::getRecent($conn, $user_role, $user_id, 8);
?>
<nav class="navbar navbar-expand bg-white shadow-sm border-0 px-4 py-2">
  <div class="container-fluid p-0">
    <div class="d-flex align-items-center">
        <button class="navbar-toggler d-md-none me-3 border-0 bg-transparent nav-icon" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
            <i class="bi bi-list"></i>
        </button>
        <!-- Breadcrumbs Placeholder -->
        <div class="breadcrumb-text d-none d-sm-block">
            <a href="../../views/<?php echo $_SESSION['role'] ?? 'plan'; ?>/index_<?php echo $_SESSION['role'] ?? 'plan'; ?>.php" class="text-decoration-none text-dark"><?php echo htmlspecialchars(Settings::get($conn, 'system_name', 'ระบบจัดการงบประมาณ')); ?></a> <span class="mx-2 text-muted">></span> <span class="active"><?php echo htmlspecialchars($page_title); ?></span>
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
        
        <!-- Notification Dropdown -->
        <div class="dropdown">
            <div class="nav-icon dropdown-toggle" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false" role="button" title="การแจ้งเตือน">
                <i class="bi bi-bell"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="indicator" id="notifIndicator"></span>
                <?php endif; ?>
            </div>
            <div class="dropdown-menu dropdown-menu-end notif-dropdown-menu p-0" aria-labelledby="notificationDropdown" style="width: 350px; border-radius: 14px; overflow: hidden; margin-top: 10px;">
                <!-- Header -->
                <div class="d-flex align-items-center justify-content-between px-3 py-2 bg-light border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold text-dark" style="font-size: 0.9rem;"><i class="bi bi-bell-fill text-primary me-1"></i> การแจ้งเตือน</span>
                        <?php if ($unread_count > 0): ?>
                            <span class="badge bg-danger rounded-pill px-2" id="notifBadgeCount" style="font-size: 0.7rem;"><?= $unread_count ?> ใหม่</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($unread_count > 0): ?>
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-primary fw-medium" id="btnMarkAllRead" style="font-size: 0.78rem;" onclick="markAllNotificationsRead(event)">
                            อ่านทั้งหมด
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Notifications List -->
                <div class="notif-scroll-area" style="max-height: 340px; overflow-y: auto;">
                    <?php if (empty($notifications)): ?>
                        <div class="text-center py-4 px-3 text-muted" id="notifEmptyState">
                            <i class="bi bi-bell-slash text-secondary opacity-50 fs-2 d-block mb-1"></i>
                            <div class="fw-semibold" style="font-size: 0.85rem;">ไม่มีการแจ้งเตือน</div>
                            <small class="text-muted" style="font-size: 0.75rem;">เมื่อมีรายการส่งถึงคุณ จะปรากฏที่นี่</small>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush" id="notifListContainer">
                            <?php foreach ($notifications as $n): ?>
                                <?php
                                    $link = !empty($n['link']) ? htmlspecialchars($n['link']) : 'javascript:void(0);';
                                    $created_time = strtotime($n['created_at']);
                                    $diff = time() - $created_time;
                                    if ($diff < 60) {
                                        $time_ago = 'เมื่อสักครู่';
                                    } elseif ($diff < 3600) {
                                        $time_ago = floor($diff / 60) . ' นาทีที่แล้ว';
                                    } elseif ($diff < 86400) {
                                        $time_ago = floor($diff / 3600) . ' ชั่วโมงที่แล้ว';
                                    } else {
                                        $time_ago = date('d/m/y H:i', $created_time);
                                    }
                                ?>
                                <a href="<?= $link ?>" class="list-group-item list-group-item-action py-2 px-3 border-bottom notif-item <?= $n['is_read'] ? '' : 'notif-unread' ?>" data-id="<?= $n['id'] ?>" onclick="handleNotifClick(<?= $n['id'] ?>, '<?= $link ?>', event)">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="notif-icon-circle mt-1 flex-shrink-0 <?= $n['is_read'] ? 'bg-light text-muted' : 'bg-primary-subtle text-primary' ?>">
                                            <i class="bi bi-bell-fill" style="font-size: 0.8rem;"></i>
                                        </div>
                                        <div class="flex-grow-1" style="min-width: 0;">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <h6 class="mb-0 text-dark fw-bold text-truncate" style="font-size: 0.82rem;"><?= htmlspecialchars($n['title'] ?? 'แจ้งเตือนระบบ') ?></h6>
                                                <small class="text-muted flex-shrink-0 ms-2" style="font-size: 0.7rem;"><?= $time_ago ?></small>
                                            </div>
                                            <p class="mb-0 text-secondary text-break" style="font-size: 0.78rem; line-height: 1.35;"><?= htmlspecialchars($n['message']) ?></p>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Footer -->
                <div class="text-center py-2 bg-light border-top">
                    <a href="../../views/shared/tracking.php" class="text-decoration-none text-primary fw-medium" style="font-size: 0.78rem;">
                        ติดตามสถานะเอกสารทั้งหมด <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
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

<script>
function handleNotifClick(id, link, event) {
    if (id) {
        fetch('../../actions/notifications/mark_as_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(id)
        }).catch(console.error);
    }

    if (link && link !== 'javascript:void(0);' && link !== '#') {
        event.preventDefault();
        window.location.href = link;
    }
}

function markAllNotificationsRead(event) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }
    fetch('../../actions/notifications/mark_as_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=mark_all'
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const indicator = document.getElementById('notifIndicator');
            if (indicator) indicator.remove();
            
            const badge = document.getElementById('notifBadgeCount');
            if (badge) badge.remove();

            const btn = document.getElementById('btnMarkAllRead');
            if (btn) btn.remove();

            document.querySelectorAll('.notif-item.notif-unread').forEach(el => {
                el.classList.remove('notif-unread');
                const icon = el.querySelector('.notif-icon-circle');
                if (icon) {
                    icon.classList.remove('bg-primary-subtle', 'text-primary');
                    icon.classList.add('bg-light', 'text-muted');
                }
            });
        }
    })
    .catch(console.error);
}
</script>