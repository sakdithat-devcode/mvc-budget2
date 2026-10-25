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

require_once __DIR__.'/../helpers/UserSettings.php';
$notifications_enabled=UserSettings::get($conn, $user_id, 'notif_system');
// Fetch notifications for current user, role, and active fiscal year
$active_fy_id = $_SESSION['fiscal_year_id'] ?? null;
$unread_count = !$notifications_enabled ? 0 : Notification::getUnreadCount($conn, $user_role, $user_id, $active_fy_id);
$notifications = !$notifications_enabled ? [] : Notification::getRecent($conn, $user_role, $user_id, 8, $active_fy_id);
?>
<?php require_once __DIR__.'/../helpers/CSRF.php'; ?>
<meta name="csrf-token" content="<?= htmlspecialchars(CSRF::generateToken(), ENT_QUOTES, 'UTF-8') ?>">
<script src="../../assets/js/security.js"></script>
<nav class="navbar navbar-expand bg-white shadow-sm border-0 px-4 py-2">
  <div class="container-fluid p-0">
    <div class="d-flex align-items-center">
        <button class="navbar-toggler d-md-none me-3 border-0 bg-transparent nav-icon" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu">
            <i class="bi bi-list"></i>
        </button>
        <!-- Breadcrumbs Placeholder -->
        <div class="breadcrumb-text d-none d-sm-block">
            <a href="../../index.php" class="text-decoration-none text-dark"><?php echo htmlspecialchars(Settings::get($conn, 'system_name', 'ระบบจัดการงบประมาณ')); ?></a> <span class="mx-2 text-muted">></span> <span class="active"><?php echo htmlspecialchars($page_title); ?></span>
        </div>
    </div>
    
    <div class="d-flex ms-auto align-items-center gap-4">
        <!-- Fiscal Year Switcher -->
        <?php
        // Fetch the global active fiscal year
        $active_fy = null;
        $active_fy_res = $conn->query("SELECT id, year_name, is_closed FROM fiscal_years WHERE is_active = 1 LIMIT 1");
        if ($active_fy_res && $active_fy_res->num_rows > 0) {
            $active_fy = $active_fy_res->fetch_assoc();
        }

        // Force switch if user hasn't explicitly overridden
        if ($active_fy && empty($_SESSION['fiscal_year_override'])) {
            $_SESSION['fiscal_year_id'] = $active_fy['id'];
            $_SESSION['fiscal_year_name'] = $active_fy['year_name'];
        } elseif (!isset($_SESSION['fiscal_year_id']) && $active_fy) {
            $_SESSION['fiscal_year_id'] = $active_fy['id'];
            $_SESSION['fiscal_year_name'] = $active_fy['year_name'];
        }
        
        require_once __DIR__ . '/../helpers/FiscalYear.php';
        $current_fy_is_closed = FiscalYear::isClosed($conn, $_SESSION['fiscal_year_id'] ?? 0);

        $fiscal_years_res = $conn->query("SELECT id, year_name, is_active, is_closed FROM fiscal_years ORDER BY year_name DESC");
        ?>
        <div class="dropdown d-none d-sm-block">
            <?php 
                $is_viewing_old = !empty($_SESSION['fiscal_year_override']) && (($active_fy['id'] ?? null) != ($_SESSION['fiscal_year_id'] ?? 0));
                $btn_class = $is_viewing_old ? 'btn-warning text-dark' : ($current_fy_is_closed ? 'btn-outline-danger' : 'btn-primary');
                $btn_icon = $is_viewing_old ? 'bi-clock-history' : ($current_fy_is_closed ? 'bi-lock-fill' : 'bi-calendar-check');
            ?>
            <button class="btn <?php echo $btn_class; ?> dropdown-toggle rounded-pill px-4 fw-bold shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="border: 2px solid rgba(0,0,0,0.1);">
                <i class="bi <?php echo $btn_icon; ?> me-2"></i> 
                ปีงบประมาณ <?php echo $_SESSION['fiscal_year_name'] ?? ''; ?>
                <?php if($is_viewing_old): ?>
                    <span class="badge bg-dark ms-1">ดูย้อนหลัง</span>
                <?php elseif($current_fy_is_closed): ?>
                    <span class="badge bg-danger ms-1">ปิดบัญชีแล้ว</span>
                <?php else: ?>
                    <span class="badge bg-light text-primary ms-1">ปัจจุบัน</span>
                <?php endif; ?>
            </button>
            
            <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-3" style="border-radius: 16px; min-width: 320px;">
                
                <?php if (in_array($user_role, ['plan', 'admin'])): ?>
                <!-- Section 1: เปลี่ยนปีปัจจุบันของระบบ -->
                <div class="mb-3">
                    <h6 class="dropdown-header px-1 text-primary fw-bold border-bottom pb-2 mb-2">
                        <i class="bi bi-globe me-1"></i> ตั้งเป็นปีปัจจุบัน (เปลี่ยนทั้งระบบ)
                    </h6>
                    <p class="text-muted small px-1 mb-2" style="font-size: 0.75rem;">เมื่อเปลี่ยน ทุกฝ่ายจะสลับมาใช้ปีนี้เป็นหลัก</p>
                    
                    <?php 
                    $fiscal_years_res->data_seek(0);
                    while($fy = $fiscal_years_res->fetch_assoc()): 
                        if ($fy['is_closed']) continue; // Don't allow setting closed year as active easily
                    ?>
                    <form action="../../actions/plan/set_active_fiscal_year.php" method="POST" class="mb-1" onsubmit="return confirm('ยืนยันตั้งปี <?php echo $fy['year_name']; ?>
<?php require_once __DIR__ . '/../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?> เป็นปีปัจจุบัน? ทุกฝ่ายจะถูกเปลี่ยนมาใช้ปีนี้');">
                        <input type="hidden" name="fiscal_year_id" value="<?php echo $fy['id']; ?>">
                        <button type="submit" class="dropdown-item py-2 rounded d-flex justify-content-between align-items-center <?php echo $fy['is_active'] ? 'bg-primary-subtle text-primary fw-bold' : ''; ?>">
                            <span>ปีงบประมาณ <?php echo htmlspecialchars($fy['year_name']); ?></span>
                            <?php if ($fy['is_active']): ?>
                                <i class="bi bi-check-circle-fill"></i>
                            <?php else: ?>
                                <span class="badge bg-secondary">เลือก</span>
                            <?php endif; ?>
                        </button>
                    </form>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>

                <!-- Section 2: ดูย้อนหลัง -->
                <div>
                    <h6 class="dropdown-header px-1 text-warning-emphasis fw-bold border-bottom pb-2 mb-2">
                        <i class="bi bi-clock-history me-1"></i> ดูข้อมูลย้อนหลัง (เฉพาะคุณ)
                    </h6>
                    <p class="text-muted small px-1 mb-2" style="font-size: 0.75rem;">เปลี่ยนหน้าจอเพื่อดูข้อมูลเก่า โดยไม่กระทบคนอื่น</p>
                    
                    <div style="max-height: 150px; overflow-y: auto;">
                        <?php 
                        $fiscal_years_res->data_seek(0);
                        while($fy = $fiscal_years_res->fetch_assoc()): 
                        ?>
                        <div class="d-flex align-items-center mb-1">
                            <form action="../../actions/switch_fiscal_year.php" method="POST" class="flex-grow-1 m-0 p-0">
                                <?php require_once __DIR__ . '/../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>
                                <input type="hidden" name="fiscal_year_id" value="<?php echo $fy['id']; ?>">
                                <button type="submit" class="dropdown-item py-2 rounded d-flex align-items-center <?php echo (isset($_SESSION['fiscal_year_id']) && $_SESSION['fiscal_year_id'] == $fy['id'] && $is_viewing_old) ? 'bg-warning-subtle text-dark fw-bold' : ''; ?>">
                                    <?php echo $fy['is_closed'] ? '<i class="bi bi-lock-fill text-danger me-2"></i>' : '<i class="bi bi-folder2-open text-muted me-2"></i>'; ?>
                                    ปีงบประมาณ <?php echo htmlspecialchars($fy['year_name']); ?>
                                </button>
                            </form>
                            <?php if (in_array($user_role, ['plan', 'admin']) && !$fy['is_closed']): ?>
                                <form action="../../actions/plan/close_fiscal_year.php" method="POST" class="m-0 p-0 ms-1" onsubmit="return confirm('คุณแน่ใจหรือไม่ที่จะ ปิด ปีงบประมาณ <?php echo $fy['year_name']; ?>
<?php require_once __DIR__ . '/../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>?');">
                                    <input type="hidden" name="fiscal_year_id" value="<?php echo $fy['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-light text-danger" title="ปิดปีงบประมาณ"><i class="bi bi-lock-fill"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                
                <?php if (in_array($user_role, ['plan', 'admin'])): ?>
                <hr class="dropdown-divider my-3">
                <button class="dropdown-item text-success fw-bold text-center rounded py-2" data-bs-toggle="modal" data-bs-target="#addFiscalYearModal">
                    <i class="bi bi-plus-circle-fill me-1"></i> สร้างปีงบประมาณใหม่
                </button>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- System Error Indicator -->
        <?php
        require_once __DIR__.'/../helpers/SystemLog.php';
        $has_errors = false;
        $error_count = 0;
        if ($user_role === 'admin') {
            foreach (SystemLog::recent(100) as $line) {
                if (preg_match('/error|fatal|exception|parse/i', $line)) ++$error_count;
            }
            $has_errors = $error_count > 0;
        }
        ?>
        <?php if ($has_errors): ?>
            <a href="../../views/shared/error_log.php" class="btn btn-sm btn-danger d-flex align-items-center me-2 shadow-sm pulse-danger rounded-pill px-3" title="มีข้อผิดพลาดในระบบ">
                <i class="bi bi-bug-fill me-1"></i> มีบั๊ก! (<?= $error_count ?>)
            </a>
            <style>
                .pulse-danger {
                    animation: pulse-red 2s infinite;
                }
                @keyframes pulse-red {
                    0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); }
                    70% { box-shadow: 0 0 0 6px rgba(220, 53, 69, 0); }
                    100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
                }
            </style>
        <?php endif; ?>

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
                                <a href="<?= $link ?>" class="list-group-item list-group-item-action py-2 px-3 border-bottom notif-item <?= $n['is_read'] ? '' : 'notif-unread' ?>" data-id="<?= $n['id'] ?>" onclick="handleNotifClick(<?= (int)$n['id'] ?>, this.getAttribute('href'), event)">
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

<?php if (in_array($user_role, ['plan', 'admin'])): ?>
<!-- Add Fiscal Year Modal -->
<div class="modal fade" id="addFiscalYearModal" tabindex="-1" aria-labelledby="addFiscalYearModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow" style="border-radius: 12px;">
      <form action="../../actions/plan/add_fiscal_year.php" method="POST">
<?php require_once __DIR__ . '/../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>
        <div class="modal-header border-bottom-0 pb-0">
          <h5 class="modal-title fw-bold" id="addFiscalYearModalLabel">เพิ่มปีงบประมาณใหม่</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body py-4">
          <p class="text-muted small mb-3">เมื่อเพิ่มปีงบประมาณใหม่ ระบบจะตั้งให้เป็นปีงบประมาณปัจจุบันโดยอัตโนมัติ และผู้ใช้อื่นจะถูกเปลี่ยนมาใช้ปีนี้ด้วย (รีระบบใหม่)</p>
          <div class="mb-3">
            <label for="year_name" class="form-label fw-bold">ปีงบประมาณ (พ.ศ.)</label>
            <input type="number" class="form-control" id="year_name" name="year_name" required placeholder="เช่น <?php echo (date('Y') + 543 + 1); ?>" min="2560" max="2600">
          </div>
        </div>
        <div class="modal-footer border-top-0 pt-0">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
          <button type="submit" class="btn btn-primary px-4">บันทึกและตั้งเป็นปีปัจจุบัน</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>