<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

// Allow any logged in user except admin (who has their own settings maybe)
if (!isset($_SESSION['role']) || $_SESSION['role'] === 'admin') {
    header("Location: ../../index.php");
    exit();
}

require_once __DIR__ . '/../../helpers/UserSettings.php';
require_once __DIR__ . '/../../helpers/CSRF.php';

$stmt = $conn->prepare("SELECT profile_pic FROM user WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();
$profile_pic = $user_data['profile_pic'] ?? null;

$app_font = UserSettings::get($conn, $_SESSION['user_id'], 'font');
$app_theme = UserSettings::get($conn, $_SESSION['user_id'], 'theme');
$app_lang = UserSettings::get($conn, $_SESSION['user_id'], 'language');
$notif_email = UserSettings::get($conn, $_SESSION['user_id'], 'notif_email');
$notif_system = UserSettings::get($conn, $_SESSION['user_id'], 'notif_system');

require_once __DIR__ . '/../../helpers/Language.php';
Language::setLang($app_lang);

$page_title = __('settings_title');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>การตั้งค่า | MVC BUDGET PRO</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=<?= time() ?>" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold theme-text">
                        <i class="bi bi-gear icon-gradient-primary me-2"></i> <?php echo __('settings_title'); ?>
                    </h4>
                    <p class="text-muted mb-0">ปรับแต่งการแสดงผลและข้อมูลส่วนตัวของคุณ</p>
                </div>
            </div>

            <!-- Settings UI (LINE Style) -->
            <div class="settings-container shadow-sm border" style="display: flex; min-height: 600px; border-radius: 12px; overflow: hidden;">
                <!-- Sidebar -->
                <div class="settings-sidebar" style="width: 250px; padding: 1.5rem 0; border-right: 1px solid var(--border-color);">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active fw-bold text-primary" href="#" onclick="switchTab('basic', this)" style="border-left: 4px solid var(--brand-primary);">
                                <i class="bi bi-sliders me-2"></i> <?php echo __('settings_basic'); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-secondary" href="#" onclick="switchTab('profile', this)" style="border-left: 4px solid transparent;">
                                <i class="bi bi-person me-2"></i> <?php echo __('settings_profile'); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-secondary" href="#" onclick="switchTab('notifications', this)" style="border-left: 4px solid transparent;">
                                <i class="bi bi-bell me-2"></i> <?php echo __('settings_notifications'); ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-secondary" href="#" onclick="switchTab('about', this)" style="border-left: 4px solid transparent;">
                                <i class="bi bi-info-circle me-2"></i> เกี่ยวกับระบบ
                            </a>
                        </li>
                    </ul>
                </div>
                
                <!-- Content Area -->
                <div class="settings-content flex-grow-1 p-5">
                    <!-- Tab: Basic -->
                    <div id="tab-basic" class="settings-tab-content">
                        <h2 class="settings-section-title"><?php echo __('settings_basic'); ?></h2>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="setting-item">
                                    <label class="setting-label"><?php echo __('settings_language'); ?></label>
                                    <select id="setting-lang" class="form-select form-select-sm form-control-enterprise w-75">
                                        <option value="th" <?php echo $app_lang == 'th' ? 'selected' : ''; ?>>ภาษาไทย (Thai)</option>
                                        <option value="en" <?php echo $app_lang == 'en' ? 'selected' : ''; ?>>English (US)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="setting-item">
                                    <label class="setting-label"><?php echo __('settings_font'); ?></label>
                                    <select id="setting-font" class="form-select form-select-sm form-control-enterprise w-75">
                                        <option value="sarabun" <?php echo $app_font == 'sarabun' ? 'selected' : ''; ?>>Sarabun (ค่าเริ่มต้น)</option>
                                        <option value="prompt" <?php echo $app_font == 'prompt' ? 'selected' : ''; ?>>Prompt (ทันสมัย)</option>
                                        <option value="kanit" <?php echo $app_font == 'kanit' ? 'selected' : ''; ?>>Kanit (กึ่งทางการ)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="setting-item">
                            <label class="setting-label"><?php echo __('settings_theme'); ?></label>
                            
                            <div class="theme-selector d-flex gap-4 mt-3">
                                <label class="theme-option text-center cursor-pointer">
                                    <input type="radio" name="theme" value="light" class="d-none" <?php echo $app_theme == 'light' ? 'checked' : ''; ?>>
                                    <div class="theme-preview light rounded border" style="width:100px; height:70px; background:#f8fafc; cursor:pointer;"></div>
                                    <span class="small fw-semibold text-muted mt-2 d-block"><?php echo __('settings_theme_light'); ?></span>
                                </label>
                                <label class="theme-option text-center cursor-pointer">
                                    <input type="radio" name="theme" value="dark" class="d-none" <?php echo $app_theme == 'dark' ? 'checked' : ''; ?>>
                                    <div class="theme-preview dark rounded border" style="width:100px; height:70px; background:#1e293b; cursor:pointer;"></div>
                                    <span class="small fw-semibold text-muted mt-2 d-block"><?php echo __('settings_theme_dark'); ?></span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mt-5">
                            <button class="btn btn-primary px-4 rounded-3" onclick="saveBasicSettings()"><i class="bi bi-save me-2"></i> <?php echo __('settings_save'); ?></button>
                            <span id="saveSuccessMsg" class="text-success ms-3 fw-bold d-none"><i class="bi bi-check-circle"></i> บันทึกเรียบร้อย</span>
                        </div>
                    </div>
                    
                    <!-- Tab: Profile (Hidden by default) -->
                    <div id="tab-profile" class="settings-tab-content d-none">
                        <h2 class="settings-section-title"><?php echo __('settings_profile'); ?></h2>
                        
                        <?php 
                        $settings_msg = '';
                        $settings_msg_type = 'success';
                        if (isset($_SESSION['settings_success'])) {
                            $settings_msg = $_SESSION['settings_success'];
                            unset($_SESSION['settings_success']);
                        } elseif (isset($_SESSION['settings_error'])) {
                            $settings_msg = $_SESSION['settings_error'];
                            $settings_msg_type = 'error';
                            unset($_SESSION['settings_error']);
                        }
                        ?>

                        <form action="../../actions/settings/update_profile.php" method="POST" enctype="multipart/form-data">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                            <input type="hidden" name="csrf_token" value="<?php echo CSRF::generateToken(); ?>">
                            <div class="d-flex align-items-center gap-4 mb-4">
                                <?php if ($profile_pic): ?>
                                    <div class="avatar-circle shadow d-flex align-items-center justify-content-center overflow-hidden" style="width: 80px; height: 80px; border-radius: 50%;">
                                        <img src="../../assets/images/profiles/<?= htmlspecialchars($profile_pic) ?>" alt="Profile" style="width:100%; height:100%; object-fit:cover;">
                                    </div>
                                <?php else: ?>
                                    <div class="avatar-circle shadow text-white d-flex align-items-center justify-content-center fw-bold" style="background-color: var(--brand-primary); width: 80px; height: 80px; font-size: 2rem; border-radius: 50%;">
                                        <?= htmlspecialchars(mb_substr($_SESSION['username'] ?? 'G', 0, 1, 'UTF-8')) ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <input type="file" name="profile_image" class="form-control form-control-sm mb-2" accept="image/jpeg,image/png,image/gif" required>
                                    <button type="submit" class="btn btn-sm btn-outline-primary"><?php echo __('profile_save_pic'); ?></button>
                                </div>
                            </div>
                        </form>
                        
                        <hr class="my-4">
                        <h5 class="fw-bold mb-3"><?php echo __('profile_change_pwd'); ?></h5>
                        <form action="../../actions/settings/change_password.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <input type="password" name="current_password" class="form-control form-control-enterprise" placeholder="<?php echo __('pwd_current'); ?>" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <input type="password" name="new_password" class="form-control form-control-enterprise" placeholder="<?php echo __('pwd_new'); ?>" required minlength="6">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <input type="password" name="confirm_password" class="form-control form-control-enterprise" placeholder="<?php echo __('pwd_confirm'); ?>" required minlength="6">
                                </div>
                            </div>
                            <div class="mt-3">
                                <button type="submit" class="btn btn-primary px-4 rounded-3"><?php echo __('profile_change_pwd'); ?></button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Tab: Notifications (Hidden by default) -->
                    <div id="tab-notifications" class="settings-tab-content d-none">
                        <h2 class="settings-section-title"><?php echo __('settings_notifications'); ?></h2>
                        
                        <div class="ms-4 mt-4">
                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" id="notifCheck1" <?php echo $notif_email ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-bold" for="notifCheck1">
                                    <?php echo __('notif_email'); ?>
                                </label>
                                <p class="text-muted small mt-1"><?php echo __('notif_email_desc'); ?></p>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="notifCheck2" <?php echo $notif_system ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-bold" for="notifCheck2">
                                    <?php echo __('notif_system'); ?>
                                </label>
                                <p class="text-muted small mt-1"><?php echo __('notif_system_desc'); ?></p>
                            </div>
                        </div>
                        
                        <div class="mt-5">
                            <button class="btn btn-primary px-4 rounded-3" onclick="saveBasicSettings()"><i class="bi bi-save me-2"></i> <?php echo __('settings_save'); ?></button>
                        </div>
                    </div>
                    
                    <!-- Tab: About (Hidden by default) -->
                    <div id="tab-about" class="settings-tab-content d-none">
                        <h2 class="settings-section-title">เกี่ยวกับระบบ</h2>
                        <div class="text-center py-5">
                            <div class="brand-icon mx-auto shadow-sm mb-3" style="width: 60px; height: 60px; border-radius: 16px;">
                                <i class="bi bi-wallet2 text-white fs-3"></i>
                            </div>
                            <h4 class="fw-bold">MVC BUDGET PRO</h4>
                            <p class="text-muted mb-4">ระบบบริหารงบประมาณวิทยาลัย เวอร์ชั่น 1.0.0</p>
                            
                            <div class="d-inline-flex gap-2">
                                <button class="btn btn-outline-secondary btn-sm rounded-pill px-3">ตรวจสอบอัปเดต</button>
                                <button class="btn btn-outline-secondary btn-sm rounded-pill px-3">คู่มือการใช้งาน</button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
            
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // SweetAlert2 Global settings Toast
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        <?php if ($settings_msg): ?>
        Toast.fire({
            icon: '<?php echo $settings_msg_type; ?>',
            title: '<?php echo addslashes($settings_msg); ?>'
        });
        // Switch to profile tab if there is a profile error/success
        document.addEventListener('DOMContentLoaded', function() {
            const profileTabBtn = document.querySelector('a[onclick="switchTab(\'profile\', this)"]');
            if(profileTabBtn) {
                profileTabBtn.click();
            }
        });
        <?php endif; ?>
        // Load initial settings
        document.addEventListener('DOMContentLoaded', function() {
            localStorage.setItem('app_font', '<?= $app_font ?>');
            localStorage.setItem('app_theme', '<?= $app_theme ?>');
            
            applySettings();
        });

        function saveBasicSettings() {
            const font = document.getElementById('setting-font').value;
            const theme = document.querySelector('input[name="theme"]:checked').value;
            const lang = document.getElementById('setting-lang').value;
            const notifEmail = document.getElementById('notifCheck1').checked ? 1 : 0;
            const notifSystem = document.getElementById('notifCheck2').checked ? 1 : 0;
            
            fetch('../../actions/settings/save_preferences.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `font=${font}&theme=${theme}&language=${lang}&notif_email=${notifEmail}&notif_system=${notifSystem}`
            }).then(() => {
                localStorage.setItem('app_font', font);
                localStorage.setItem('app_theme', theme);
                
                applySettings();
                
                // Show success message and reload for language
                Toast.fire({
                    icon: 'success',
                    title: 'บันทึกเรียบร้อย'
                });
                setTimeout(() => {
                    window.location.reload(); // Reload to apply language
                }, 1000);
            });
        }
        
        function applySettings() {
            const font = localStorage.getItem('app_font') || 'sarabun';
            const theme = localStorage.getItem('app_theme') || 'light';
            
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
            
            // Theme selection border styling
            document.querySelectorAll('.theme-preview').forEach(el => {
                el.style.borderColor = '#e2e8f0';
                el.style.boxShadow = 'none';
            });
            const checkedInput = document.querySelector('input[name="theme"]:checked');
            if (checkedInput) {
                const preview = checkedInput.nextElementSibling;
                preview.style.borderColor = 'var(--brand-primary)';
                preview.style.boxShadow = '0 0 0 3px rgba(59, 130, 246, 0.2)';
            }
        }

        function switchTab(tabId, element) {
            // Remove active styles from all links
            document.querySelectorAll('.settings-sidebar .nav-link').forEach(link => {
                link.classList.remove('active', 'fw-bold', 'text-primary');
                link.classList.add('text-secondary');
                link.style.borderLeftColor = '';
                link.style.background = '';
            });
            // Add active styles to clicked link
            element.classList.remove('text-secondary');
            element.classList.add('active', 'fw-bold', 'text-primary');
            
            // Hide all tab contents
            document.querySelectorAll('.settings-tab-content').forEach(content => {
                content.classList.add('d-none');
            });
            // Show selected tab content
            document.getElementById('tab-' + tabId).classList.remove('d-none');
        }
    </script>
</body>
</html>
