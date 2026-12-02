<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/Notification.php';
require_once __DIR__ . '/../helpers/UserSettings.php';
require_once __DIR__ . '/../helpers/CSRF.php';
require_once __DIR__ . '/../helpers/FiscalYear.php';
require_once __DIR__ . '/../helpers/SystemLog.php';
$username = htmlspecialchars($_SESSION['username'] ?? 'Unknown', ENT_QUOTES, 'UTF-8');
$user_role = $_SESSION['role'] ?? 'plan';
$user_id = $_SESSION['user_id'] ?? null;
$user_initial = htmlspecialchars(mb_substr($_SESSION['username'] ?? 'U', 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8');
$page_title = $page_title ?? 'หน้าหลัก';
$notifications_enabled = UserSettings::get($conn, $user_id, 'notif_system');
$active_fy_id = $_SESSION['fiscal_year_id'] ?? null;
$unread_count = !$notifications_enabled ? 0 : Notification::getUnreadCount($conn, $user_role, $user_id, $active_fy_id);
$notifications = !$notifications_enabled ? [] : Notification::getRecent($conn, $user_role, $user_id, 8, $active_fy_id);
$active_fy = null;
$active_fy_res = $conn->query("SELECT id, year_name, is_closed FROM fiscal_years WHERE is_active = 1 LIMIT 1");
if ($active_fy_res && $active_fy_res->num_rows > 0) $active_fy = $active_fy_res->fetch_assoc();
if ($active_fy && empty($_SESSION['fiscal_year_override'])) {
    $_SESSION['fiscal_year_id'] = $active_fy['id'];
    $_SESSION['fiscal_year_name'] = $active_fy['year_name'];
} elseif (!isset($_SESSION['fiscal_year_id']) && $active_fy) {
    $_SESSION['fiscal_year_id'] = $active_fy['id'];
    $_SESSION['fiscal_year_name'] = $active_fy['year_name'];
}
$current_fy_is_closed = FiscalYear::isClosed($conn, $_SESSION['fiscal_year_id'] ?? 0);
$fiscal_years_res = $conn->query("SELECT id, year_name, is_active, is_closed FROM fiscal_years ORDER BY year_name DESC");
$fiscal_years = $fiscal_years_res ? $fiscal_years_res->fetch_all(MYSQLI_ASSOC) : [];
$is_viewing_old = !empty($_SESSION['fiscal_year_override']) && (($active_fy['id'] ?? null) != ($_SESSION['fiscal_year_id'] ?? 0));
$btn_class = $is_viewing_old ? 'btn-warning' : ($current_fy_is_closed ? 'btn-outline-danger' : 'btn-outline-primary');
$btn_icon = $is_viewing_old ? 'bi-clock-history' : ($current_fy_is_closed ? 'bi-lock' : 'bi-calendar3');
$role_names = ['admin'=>'ผู้ดูแลระบบ','director'=>'ผู้บริหาร','plan'=>'งานแผน','supply'=>'งานพัสดุ','finance'=>'งานการเงิน'];
$error_count = 0;
if ($user_role === 'admin') foreach (SystemLog::recent(100) as $line) if (preg_match('/error|fatal|exception|parse/i', $line)) ++$error_count;
?>
<meta name="csrf-token" content="<?= htmlspecialchars(CSRF::generateToken(), ENT_QUOTES, 'UTF-8') ?>">
<script src="../../assets/js/security.js"></script>
<link rel="stylesheet" href="../../assets/css/design/production.css?v=milestone-c">
<link rel="stylesheet" href="../../assets/css/design/application.css?v=milestone-c">
<script src="../../assets/js/interface.js?v=milestone-c" defer></script>
<nav class="navbar navbar-expand app-navbar" aria-label="แถบเครื่องมือหลัก">
  <div class="container-fluid p-0">
    <div class="app-header-identity">
      <button class="nav-icon d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-label="เปิดเมนูหลัก"><i class="bi bi-list" aria-hidden="true"></i></button>
      <button class="nav-icon d-none d-md-inline-flex" id="appSidebarToggle" type="button" aria-controls="sidebarMenu" aria-expanded="true" aria-label="ย่อหรือขยายเมนูหลัก" title="ย่อหรือขยายเมนูหลัก"><i class="bi bi-layout-sidebar" aria-hidden="true"></i></button>
      <div class="breadcrumb-text">
        <a href="../../index.php" class="breadcrumb-brand text-decoration-none"><?= htmlspecialchars(Settings::get($conn, 'system_name', 'ระบบจัดการงบประมาณ'), ENT_QUOTES, 'UTF-8') ?></a>
        <span class="breadcrumb-separator mx-2" aria-hidden="true">/</span>
        <span class="active" aria-current="page"><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    </div>
    <div class="app-header-actions">
      <div class="dropdown fiscal-year-dropdown">
        <button class="btn <?= $btn_class ?> dropdown-toggle year-toggle" id="fiscalYearMenu" type="button" data-bs-toggle="dropdown" aria-expanded="false">
          <i class="bi <?= $btn_icon ?>" aria-hidden="true"></i>
          <span class="year-full">ปีงบประมาณ</span><span class="year-short">ปี</span>
          <?= htmlspecialchars((string)($_SESSION['fiscal_year_name'] ?? 'ยังไม่ได้เลือก'), ENT_QUOTES, 'UTF-8') ?>
          <span class="badge bg-light text-dark year-state"><?= $is_viewing_old ? 'ย้อนหลัง' : ($current_fy_is_closed ? 'ปิดบัญชีแล้ว' : 'ปัจจุบัน') ?></span>
        </button>
        <div class="dropdown-menu dropdown-menu-end fiscal-year-menu" aria-labelledby="fiscalYearMenu">
          <?php if (in_array($user_role, ['plan','admin'], true)): ?>
          <div class="mb-3">
            <p class="fw-semibold mb-1">ปีปัจจุบันของระบบ</p>
            <p class="small text-muted mb-2">การตั้งค่าปีปัจจุบันมีผลกับผู้ใช้ทุกฝ่าย</p>
            <?php foreach ($fiscal_years as $fy): if ($fy['is_closed']) continue; ?>
            <form action="../../actions/plan/set_active_fiscal_year.php" method="POST" onsubmit="return confirm('ยืนยันตั้งปี <?= (int)$fy['year_name'] ?> เป็นปีปัจจุบันของทุกฝ่าย?');">
              <?= CSRF::generateTokenField() ?>
              <input type="hidden" name="fiscal_year_id" value="<?= (int)$fy['id'] ?>">
              <button class="dropdown-item justify-content-between <?= $fy['is_active'] ? 'bg-primary-subtle' : '' ?>" type="submit">
                <span>ปีงบประมาณ <?= (int)$fy['year_name'] ?></span>
                <?php if ($fy['is_active']): ?><span class="badge bg-primary text-white">ปัจจุบัน</span><?php else: ?><span class="small text-muted">เลือก</span><?php endif; ?>
              </button>
            </form>
            <?php endforeach; ?>
          </div>
          <hr>
          <?php endif; ?>
          <p class="fw-semibold mb-1">ดูข้อมูลย้อนหลัง</p>
          <p class="small text-muted mb-2">เปลี่ยนปีที่แสดงเฉพาะหน้าจอของคุณ</p>
          <div class="fiscal-year-list">
            <?php foreach ($fiscal_years as $fy): ?>
            <div class="d-flex align-items-center gap-1 mb-1">
              <form action="../../actions/switch_fiscal_year.php" method="POST" class="flex-grow-1">
                <?= CSRF::generateTokenField() ?>
                <input type="hidden" name="fiscal_year_id" value="<?= (int)$fy['id'] ?>">
                <button class="dropdown-item <?= $is_viewing_old && ($_SESSION['fiscal_year_id'] ?? 0) == $fy['id'] ? 'bg-warning-subtle' : '' ?>" type="submit">
                  <i class="bi <?= $fy['is_closed'] ? 'bi-lock' : 'bi-folder2-open' ?>" aria-hidden="true"></i>
                  ปีงบประมาณ <?= (int)$fy['year_name'] ?>
                  <?php if ($fy['is_closed']): ?><span class="badge bg-light text-dark ms-auto">ปิดแล้ว</span><?php endif; ?>
                </button>
              </form>
              <?php if (in_array($user_role, ['plan','admin'], true) && !$fy['is_closed']): ?>
              <form action="../../actions/plan/close_fiscal_year.php" method="POST" onsubmit="return confirm('ยืนยันปิดปีงบประมาณ <?= (int)$fy['year_name'] ?>? เมื่อปิดแล้วจะไม่สามารถแก้ไขข้อมูลของปีนี้ได้');">
                <?= CSRF::generateTokenField() ?>
                <input type="hidden" name="fiscal_year_id" value="<?= (int)$fy['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="ปิดปีงบประมาณ <?= (int)$fy['year_name'] ?>" title="ปิดปีงบประมาณ"><i class="bi bi-lock" aria-hidden="true"></i></button>
              </form>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
          <?php if (in_array($user_role, ['plan','admin'], true)): ?>
          <hr>
          <button type="button" class="dropdown-item text-primary" data-bs-toggle="modal" data-bs-target="#addFiscalYearModal"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มปีงบประมาณใหม่</button>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($error_count > 0): ?>
      <a href="../../views/shared/error_log.php" class="btn btn-sm btn-outline-danger error-log-link" title="ดูบันทึกข้อผิดพลาดของระบบ" aria-label="บันทึกข้อผิดพลาดของระบบ <?= (int)$error_count ?> รายการ">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> <span class="error-log-label">บันทึกระบบ</span>
      </a>
      <?php endif; ?>
      <div class="dropdown">
        <button class="nav-icon dropdown-toggle" id="notificationDropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="การแจ้งเตือน<?= $unread_count ? ' ยังไม่อ่าน '.(int)$unread_count.' รายการ' : '' ?>">
          <i class="bi bi-bell" aria-hidden="true"></i>
          <?php if ($unread_count > 0): ?><span class="indicator" id="notifIndicator" aria-hidden="true"></span><?php endif; ?>
        </button>
        <div class="dropdown-menu dropdown-menu-end notif-dropdown-menu" aria-labelledby="notificationDropdown">
          <div class="notif-heading">
            <span class="fw-semibold d-flex align-items-center gap-2">การแจ้งเตือน <?php if ($unread_count > 0): ?><span class="badge bg-danger text-white" id="notifBadgeCount"><?= (int)$unread_count ?> ใหม่</span><?php endif; ?></span>
            <?php if ($unread_count > 0): ?><button class="btn btn-link btn-sm text-decoration-none" type="button" id="btnMarkAllRead" onclick="markAllNotificationsRead(event)">อ่านทั้งหมด</button><?php endif; ?>
          </div>
          <div class="notif-scroll-area">
            <?php if (!$notifications): ?>
            <div class="empty-state" id="notifEmptyState"><i class="bi bi-bell-slash empty-state-icon d-block" aria-hidden="true"></i><p class="fw-semibold mb-1">ไม่มีการแจ้งเตือน</p><p class="small text-muted mb-0">รายการที่ส่งถึงคุณจะปรากฏที่นี่</p></div>
            <?php else: ?>
            <div class="list-group list-group-flush" id="notifListContainer">
              <?php foreach ($notifications as $n):
                $link = !empty($n['link']) ? htmlspecialchars($n['link'], ENT_QUOTES, 'UTF-8') : '#';
                $created_time = strtotime($n['created_at']); $diff = time() - $created_time;
                $time_ago = $diff < 60 ? 'เมื่อสักครู่' : ($diff < 3600 ? floor($diff/60).' นาทีที่แล้ว' : ($diff < 86400 ? floor($diff/3600).' ชั่วโมงที่แล้ว' : date('d/m/y H:i', $created_time)));
              ?>
              <a href="<?= $link ?>" class="list-group-item list-group-item-action notif-item <?= $n['is_read'] ? '' : 'notif-unread' ?>" data-id="<?= (int)$n['id'] ?>" onclick="handleNotifClick(<?= (int)$n['id'] ?>, this.getAttribute('href'), event)">
                <div class="d-flex gap-2">
                  <div class="notif-icon-circle bg-primary-subtle"><i class="bi bi-bell" aria-hidden="true"></i></div>
                  <div class="flex-grow-1">
                    <h6><?= htmlspecialchars($n['title'] ?? 'แจ้งเตือนใหม่', ENT_QUOTES, 'UTF-8') ?></h6>
                    <p class="mb-1"><?= htmlspecialchars($n['message'], ENT_QUOTES, 'UTF-8') ?></p>
                    <small class="text-muted"><?= $time_ago ?></small>
                  </div>
                </div>
              </a>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
          <div class="notif-footer"><a href="../../views/shared/tracking.php" class="text-decoration-none">ดูสถานะรายการทั้งหมด <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
        </div>
      </div>
      <div class="dropdown">
        <button class="user-profile" id="profileDropdown" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="เมนูบัญชี <?= $username ?>">
          <span class="avatar-circle" aria-hidden="true"><?= $user_initial ?></span>
          <span class="profile-details"><span class="fw-semibold"><?= $username ?></span><small><?= $role_names[$user_role] ?? 'ผู้ใช้งาน' ?></small></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
          <li><a class="dropdown-item" href="../../views/settings/index_setting.php"><i class="bi bi-person-gear" aria-hidden="true"></i>การตั้งค่าส่วนตัว</a></li>
          <li><a class="dropdown-item" href="../../docs/user-guide.html"><i class="bi bi-book" aria-hidden="true"></i>คู่มือการใช้งาน</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="../../auth/logout.php"><i class="bi bi-box-arrow-right" aria-hidden="true"></i>ออกจากระบบ</a></li>
        </ul>
      </div>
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
<?php if (in_array($user_role, ['plan','admin'], true)): ?>
<div class="modal fade" id="addFiscalYearModal" tabindex="-1" aria-labelledby="addFiscalYearModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form action="../../actions/plan/add_fiscal_year.php" method="POST">
        <?= CSRF::generateTokenField() ?>
        <div class="modal-header"><p class="modal-title h2" id="addFiscalYearModalLabel" role="heading" aria-level="2">เพิ่มปีงบประมาณใหม่</p><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button></div>
        <div class="modal-body">
          <p class="text-muted">ปีใหม่จะเป็นปีปัจจุบันของระบบ ผู้ใช้ทุกฝ่ายจะเปลี่ยนมาใช้ปีนี้เป็นหลัก</p>
          <label class="form-label" for="year_name">ปีงบประมาณ (พ.ศ.)</label>
          <input type="number" class="form-control" id="year_name" name="year_name" required min="2560" max="2600" placeholder="เช่น <?= date('Y') + 544 ?>">
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button><button type="submit" class="btn btn-primary">บันทึกและตั้งเป็นปีปัจจุบัน</button></div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>
