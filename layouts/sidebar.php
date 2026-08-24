<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? 'unknown';
$username = $_SESSION['username'] ?? 'Guest';
$user_initial = mb_substr($username, 0, 1, 'UTF-8');

global $conn;
$sidebar_profile_pic = null;
require_once __DIR__ . '/../helpers/UserSettings.php';

if ($conn && $username !== 'Guest') {
    $stmt_sidebar = $conn->prepare("SELECT profile_pic FROM user WHERE username = ?");
    $stmt_sidebar->bind_param("s", $username);
    $stmt_sidebar->execute();
    if ($res_sidebar = $stmt_sidebar->get_result()->fetch_assoc()) {
        $sidebar_profile_pic = $res_sidebar['profile_pic'];
    }
}

$user_id_for_settings = $_SESSION['user_id'] ?? null;
$app_font = UserSettings::get($conn, $user_id_for_settings, 'font') ?? 'sarabun';
$app_theme = UserSettings::get($conn, $user_id_for_settings, 'theme') ?? 'light';
$current_lang = UserSettings::get($conn, $user_id_for_settings, 'language') ?? 'th';

require_once __DIR__ . '/../helpers/Language.php';
Language::setLang($current_lang);

require_once __DIR__ . '/../helpers/Settings.php';
$system_name = Settings::get($conn, 'system_name', 'MVC BUDGET PRO');
$primary_color = Settings::get($conn, 'primary_color', '#3b82f6');

// Inject Theme & Font globally
echo "<script>
    if ('$app_theme' === 'dark') {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
    const font = '$app_font';
    if (font === 'prompt') document.body.style.fontFamily = \"'Prompt', sans-serif\";
    else if (font === 'kanit') document.body.style.fontFamily = \"'Kanit', sans-serif\";
    else document.body.style.fontFamily = \"'Sarabun', sans-serif\";
</script>";
echo "<style>
    :root {
        --brand-primary: {$primary_color};
    }
</style>";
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
                    <h6><?php echo htmlspecialchars($system_name); ?></h6>
                    <small>ระบบบริหารงบประมาณวิทยาลัย</small>
                </div>
            </div>
        </div>
        
        <div class="menu-section-title px-4 mt-2"><?php echo __('menu_main'); ?></div>
        
        <!-- Main Navigation -->
        <nav class="sidebar-menu flex-grow-1">
            <div class="menu-item">
                <a href="../../views/shared/projects.php" class="nav-link">
                    <i class="bi bi-folder2-open"></i>
                    <span><?php echo __('menu_projects_overview'); ?></span>
                </a>
            </div>
            
            <?php if ($role == 'director'): ?>
                <div class="menu-item">
                    <a href="../../views/director/index_director.php" class="nav-link">
                        <i class="bi bi-grid-1x2"></i>
                        <span><?php echo __('menu_dashboard'); ?></span>
                    </a>
                </div>
                <div class="menu-section-title px-4 mt-4"><?php echo __('menu_reports'); ?></div>
                <div class="menu-item">
                    <a href="../../views/director/audit.php" class="nav-link">
                        <i class="bi bi-journal-text"></i>
                        <span><?php echo __('menu_audit_logs'); ?></span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/director/analysis.php" class="nav-link">
                        <i class="bi bi-graph-up"></i>
                        <span><?php echo __('menu_budget_analysis'); ?></span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/shared/tracking.php" class="nav-link">
                        <i class="bi bi-arrow-repeat"></i>
                        <span><?php echo __('menu_tracking'); ?></span>
                    </a>
                </div>
            
            <?php elseif ($role == 'plan'): ?>
                <div class="menu-section-title px-4 mt-4"><?php echo __('menu_manage_projects'); ?></div>
                <div class="menu-item">
                    <a href="../../views/plan/manage_estimated.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_estimated.php' ? 'active' : ''; ?>">
                        <i class="bi bi-folder-plus"></i>
                        <span>จัดการโครงการและงบประมาณ</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/plan/installments.php" class="nav-link">
                        <i class="bi bi-calendar-check"></i>
                        <span><?php echo __('menu_installments'); ?></span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="../../views/plan/cut_budget.php" class="nav-link">
                        <i class="bi bi-scissors"></i>
                        <span><?php echo __('menu_cut_budget'); ?></span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/shared/tracking.php" class="nav-link">
                        <i class="bi bi-arrow-repeat"></i>
                        <span><?php echo __('menu_tracking'); ?></span>
                    </a>
                </div>

                <div class="menu-section-title px-4 mt-4">ระบบเงินยืม</div>
                <div class="menu-item">
                    <a href="../../views/plan/approve_borrow.php" class="nav-link">
                        <i class="bi bi-wallet2"></i>
                        <span>อนุมัติเงินยืม</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/plan/clear_borrow.php" class="nav-link">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>เคลียร์เงินยืม (คืนงบ)</span>
                    </a>
                </div>
            
            <?php elseif ($role == 'supply'): ?>
                <div class="menu-section-title px-4 mt-4"><?php echo __('menu_supply_management'); ?></div>
                <div class="menu-item">
                    <a href="../../views/supply/record_expense.php" class="nav-link">
                        <i class="bi bi-receipt"></i>
                        <span><?php echo __('menu_record_expense'); ?></span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/supply/borrows_clear.php" class="nav-link">
                        <i class="bi bi-wallet2"></i>
                        <span>เคลียร์เงินยืม</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/supply/purchases.php" class="nav-link">
                        <i class="bi bi-bag-check"></i>
                        <span><?php echo __('menu_purchases'); ?></span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/shared/tracking.php" class="nav-link">
                        <i class="bi bi-arrow-repeat"></i>
                        <span><?php echo __('menu_tracking'); ?></span>
                    </a>
                </div>
            
            <?php elseif ($role == 'finance'): ?>
                <div class="menu-section-title px-4 mt-4"><?php echo __('menu_finance_management'); ?></div>
                <div class="menu-item">
                    <a href="../../views/finance/manage_incomes.php" class="nav-link">
                        <i class="bi bi-wallet2"></i>
                        <span>จัดการรายรับ (Income)</span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/finance/transfer.php" class="nav-link">
                        <i class="bi bi-send-check"></i>
                        <span><?php echo __('menu_transfer'); ?></span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/shared/tracking.php" class="nav-link">
                        <i class="bi bi-arrow-repeat"></i>
                        <span><?php echo __('menu_tracking'); ?></span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/finance/loans.php" class="nav-link">
                        <i class="bi bi-cash-coin"></i>
                        <span><?php echo __('menu_loans'); ?></span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/finance/receipts.php" class="nav-link">
                        <i class="bi bi-file-earmark-check"></i>
                        <span><?php echo __('menu_receipts'); ?></span>
                    </a>
                </div>
            
            <?php elseif ($role == 'admin'): ?>
                <div class="menu-item">
                    <a href="../../views/admin/index_admin.php" class="nav-link">
                        <i class="bi bi-shield-lock"></i>
                        <span>Admin Dashboard</span>
                    </a>
                </div>
                <div class="menu-section-title px-4 mt-4"><?php echo __('menu_system_management'); ?></div>
                <div class="menu-item">
                    <a href="../../views/admin/users.php" class="nav-link">
                        <i class="bi bi-people"></i>
                        <span><?php echo __('menu_users'); ?></span>
                    </a>
                </div>
                <div class="menu-item">
                    <a href="../../views/admin/logs.php" class="nav-link">
                        <i class="bi bi-journal-code"></i>
                        <span><?php echo __('menu_system_logs'); ?></span>
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if ($role !== 'admin' && $role !== 'unknown'): ?>
                <div class="mt-4"></div>
                <div class="menu-section-title px-4"><?php echo __('menu_settings'); ?></div>
                <div class="menu-item">
                    <a href="../../views/settings/index_setting.php" class="nav-link">
                        <i class="bi bi-gear"></i>
                        <span><?php echo __('menu_settings'); ?></span>
                    </a>
                </div>
            <?php endif; ?>
        </nav>
        
        <!-- User Info Footer -->
        <div class="mt-auto pt-3 px-4" style="border-top: 1px solid rgba(255,255,255,0.05);">
            <div class="d-flex align-items-center justify-content-between mb-3 text-white">
                <div class="d-flex align-items-center gap-2">
                    <?php if ($sidebar_profile_pic): ?>
                    <div class="avatar-circle shadow-sm d-flex align-items-center justify-content-center overflow-hidden" style="width: 40px; height: 40px; border-radius: 50%;">
                        <img src="../../assets/images/profiles/<?= htmlspecialchars($sidebar_profile_pic) ?>" alt="Profile" style="width:100%; height:100%; object-fit:cover;">
                    </div>
                    <?php else: ?>
                    <div class="avatar-circle shadow-sm text-white d-flex align-items-center justify-content-center fw-bold" style="background-color: var(--brand-primary); width: 40px; height: 40px; border-radius: 50%;">
                        <?php echo htmlspecialchars($user_initial); ?>
                    </div>
                    <?php endif; ?>
                    <div>
                        <p class="mb-0 fw-semibold text-white" style="font-size: 0.9rem;"><?php echo htmlspecialchars($username); ?></p>
                        <p class="mb-0 text-white-50" style="font-size: 0.75rem;">
                            <?php 
                            $role_text = [
                                'director' => __('role_director'),
                                'plan' => __('role_plan'),
                                'supply' => __('role_supply'),
                                'finance' => __('role_finance'),
                                'admin' => __('role_admin')
                            ];
                            echo $role_text[$role] ?? $role;
                            ?>
                        </p>
                    </div>
                </div>
                <a href="../../auth/logout.php" class="text-white-50 text-decoration-none hover-text-white" title="<?php echo __('menu_logout'); ?>">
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

    <?php if (!empty($sidebar_preferences)): ?>
    document.addEventListener('DOMContentLoaded', function() {
        const font = '<?= $sidebar_preferences['font'] ?? 'sarabun' ?>';
        const theme = '<?= $sidebar_preferences['theme'] ?? 'light' ?>';
        
        // Apply Font
        if (font === 'prompt') document.body.style.fontFamily = "'Prompt', sans-serif";
        else if (font === 'kanit') document.body.style.fontFamily = "'Kanit', sans-serif";
        else document.body.style.fontFamily = "'Sarabun', sans-serif";
        
        // Apply Theme (True Dark Mode via data attribute)
        if (theme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        
        // Apply Primary Color from Settings
        document.documentElement.style.setProperty('--brand-primary', '<?php echo $primary_color; ?>');
    });
    <?php endif; ?>
</script>
