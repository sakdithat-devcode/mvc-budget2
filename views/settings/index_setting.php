<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

// Allow any logged in user except admin (who has their own settings maybe)
if (!isset($_SESSION['role']) || $_SESSION['role'] === 'admin') {
    header("Location: ../../index.php");
    exit();
}

$page_title = 'การตั้งค่า';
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
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-gear icon-gradient-primary me-2"></i> การตั้งค่า
                    </h4>
                    <p class="text-muted mb-0">ปรับแต่งการแสดงผลและข้อมูลส่วนตัวของคุณ</p>
                </div>
            </div>

            <!-- Settings UI (LINE Style) -->
            <div class="settings-container shadow-sm border" style="display: flex; min-height: 600px; background: #fff; border-radius: 12px; overflow: hidden;">
                <!-- Sidebar -->
                <div class="settings-sidebar border-end bg-light" style="width: 250px; padding: 1.5rem 0;">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active fw-bold text-primary" href="#" onclick="switchTab('basic', this)" style="border-left: 4px solid var(--brand-primary); background: #e0e7ff;">
                                <i class="bi bi-sliders me-2"></i> พื้นฐาน (Basic)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-secondary" href="#" onclick="switchTab('profile', this)" style="border-left: 4px solid transparent;">
                                <i class="bi bi-person me-2"></i> โปรไฟล์ (Profile)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-secondary" href="#" onclick="switchTab('notifications', this)" style="border-left: 4px solid transparent;">
                                <i class="bi bi-bell me-2"></i> แจ้งเตือน (Notifications)
                            </a>
                        </li>
                        <li class="nav-item mt-4">
                            <div class="px-4 text-muted small fw-bold mb-2">ข้อมูลระบบ</div>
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
                        <h2 class="settings-section-title">การตั้งค่าพื้นฐาน (Basic)</h2>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="setting-item">
                                    <label class="setting-label">ภาษา (Language)</label>
                                    <select class="form-select form-select-sm form-control-enterprise w-75">
                                        <option value="th" selected>ภาษาไทย (Thai)</option>
                                        <option value="en">English (US)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="setting-item">
                                    <label class="setting-label">รูปแบบฟอนต์ (Font)</label>
                                    <select class="form-select form-select-sm form-control-enterprise w-75">
                                        <option value="sarabun" selected>Sarabun (ค่าเริ่มต้น)</option>
                                        <option value="prompt">Prompt (ทันสมัย)</option>
                                        <option value="kanit">Kanit (กึ่งทางการ)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="setting-item">
                            <label class="setting-label">โหมดการแสดงผล (Display mode)</label>
                            <p class="setting-desc">เลือกธีมที่ต้องการใช้งานสำหรับระบบ (ฟังก์ชันนี้อยู่ระหว่างการพัฒนา)</p>
                            
                            <div class="theme-selector d-flex gap-4 mt-3">
                                <label class="theme-option text-center cursor-pointer">
                                    <input type="radio" name="theme" value="light" class="d-none" checked>
                                    <div class="theme-preview light rounded border" style="width:100px; height:70px; background:#f8fafc; cursor:pointer;"></div>
                                    <span class="small fw-semibold text-muted mt-2 d-block">โหมดสว่าง</span>
                                </label>
                                <label class="theme-option text-center cursor-pointer">
                                    <input type="radio" name="theme" value="dark" class="d-none">
                                    <div class="theme-preview dark rounded border" style="width:100px; height:70px; background:#1e293b; cursor:pointer;"></div>
                                    <span class="small fw-semibold text-muted mt-2 d-block">โหมดมืด</span>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mt-5">
                            <button class="btn btn-primary px-4 rounded-3" onclick="saveBasicSettings()"><i class="bi bi-save me-2"></i> บันทึกการตั้งค่าพื้นฐาน</button>
                            <span id="saveSuccessMsg" class="text-success ms-3 fw-bold d-none"><i class="bi bi-check-circle"></i> บันทึกเรียบร้อย</span>
                        </div>
                    </div>
                    
                    <!-- Tab: Profile (Hidden by default) -->
                    <div id="tab-profile" class="settings-tab-content d-none">
                        <h2 class="settings-section-title">โปรไฟล์ (Profile)</h2>
                        <div class="d-flex align-items-center gap-4 mb-4">
                            <div class="avatar-circle shadow text-white d-flex align-items-center justify-content-center fw-bold" style="background-color: var(--brand-primary); width: 80px; height: 80px; font-size: 2rem;">
                                <?php echo htmlspecialchars(mb_substr($_SESSION['username'] ?? 'G', 0, 1, 'UTF-8')); ?>
                            </div>
                            <div>
                                <button class="btn btn-sm btn-outline-secondary">เปลี่ยนรูปโปรไฟล์</button>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label-enterprise">ชื่อผู้ใช้งาน</label>
                                <input type="text" class="form-control form-control-enterprise" value="<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>" readonly>
                                <small class="text-muted mt-1 d-block">ไม่สามารถเปลี่ยนชื่อผู้ใช้งานได้ หากต้องการเปลี่ยนกรุณาติดต่อผู้ดูแลระบบ</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label-enterprise">สิทธิ์การใช้งาน</label>
                                <input type="text" class="form-control form-control-enterprise bg-light" value="<?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?>" readonly>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        <h5 class="fw-bold mb-3">เปลี่ยนรหัสผ่าน</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <input type="password" class="form-control form-control-enterprise" placeholder="รหัสผ่านปัจจุบัน">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <input type="password" class="form-control form-control-enterprise" placeholder="รหัสผ่านใหม่">
                            </div>
                            <div class="col-md-6 mb-3">
                                <input type="password" class="form-control form-control-enterprise" placeholder="ยืนยันรหัสผ่านใหม่">
                            </div>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-primary px-4 rounded-3">เปลี่ยนรหัสผ่าน</button>
                        </div>
                    </div>
                    
                    <!-- Tab: Notifications (Hidden by default) -->
                    <div id="tab-notifications" class="settings-tab-content d-none">
                        <h2 class="settings-section-title">การแจ้งเตือน (Notifications)</h2>
                        
                        <div class="form-check form-switch mb-4 d-flex align-items-center gap-2">
                            <input class="form-check-input" type="checkbox" id="notifSwitch1" style="transform: scale(1.2);" checked>
                            <label class="form-check-label fw-bold" for="notifSwitch1">เปิดรับการแจ้งเตือนทั้งหมดในระบบ</label>
                        </div>
                        
                        <div class="ms-4">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="notifCheck1" checked>
                                <label class="form-check-label" for="notifCheck1">
                                    เมื่อมีการสร้างโครงการใหม่
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="notifCheck2" checked>
                                <label class="form-check-label" for="notifCheck2">
                                    เมื่อมีการอนุมัติเบิกจ่าย
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="notifCheck3" checked>
                                <label class="form-check-label" for="notifCheck3">
                                    แจ้งเตือนงบประมาณคงเหลือน้อยกว่า 10%
                                </label>
                            </div>
                        </div>
                        
                        <div class="mt-5">
                            <button class="btn btn-primary px-4 rounded-3"><i class="bi bi-save me-2"></i> บันทึกการตั้งค่า</button>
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
    <script>
        // Load initial settings
        document.addEventListener('DOMContentLoaded', function() {
            const savedFont = localStorage.getItem('app_font') || 'sarabun';
            const savedTheme = localStorage.getItem('app_theme') || 'light';
            
            document.querySelector('select:nth-of-type(1)[class*="w-75"]').parentNode.nextElementSibling.querySelector('select').value = savedFont;
            document.querySelector(`input[name="theme"][value="${savedTheme}"]`).checked = true;
            
            applySettings();
        });

        function saveBasicSettings() {
            // Get font select (second select on the page)
            const selects = document.querySelectorAll('.settings-tab-content select');
            const font = selects[1].value;
            const theme = document.querySelector('input[name="theme"]:checked').value;
            
            localStorage.setItem('app_font', font);
            localStorage.setItem('app_theme', theme);
            
            applySettings();
            
            // Show success message
            const msg = document.getElementById('saveSuccessMsg');
            msg.classList.remove('d-none');
            setTimeout(() => msg.classList.add('d-none'), 3000);
        }
        
        function applySettings() {
            const font = localStorage.getItem('app_font') || 'sarabun';
            const theme = localStorage.getItem('app_theme') || 'light';
            
            // Apply Font
            if (font === 'prompt') document.body.style.fontFamily = "'Prompt', sans-serif";
            else if (font === 'kanit') document.body.style.fontFamily = "'Kanit', sans-serif";
            else document.body.style.fontFamily = "'Sarabun', sans-serif";
            
            // Apply Theme (Basic Dark Mode toggle via body class)
            if (theme === 'dark') {
                document.body.classList.add('bg-dark');
                document.querySelector('.content-wrapper').classList.add('bg-dark', 'text-white');
                document.querySelectorAll('.settings-container').forEach(el => {
                    el.style.background = '#212529'; 
                    el.style.color = '#fff';
                });
                document.querySelectorAll('.settings-sidebar').forEach(el => {
                    el.classList.remove('bg-light');
                    el.style.background = '#343a40';
                });
                document.querySelectorAll('.settings-section-title, .setting-label, h4.text-dark').forEach(el => {
                    el.classList.remove('text-dark');
                    el.style.color = '#fff';
                });
            } else {
                document.body.classList.remove('bg-dark');
                document.querySelector('.content-wrapper').classList.remove('bg-dark', 'text-white');
                document.querySelectorAll('.settings-container').forEach(el => {
                    el.style.background = '#fff'; 
                    el.style.color = 'inherit';
                });
                document.querySelectorAll('.settings-sidebar').forEach(el => {
                    el.classList.add('bg-light');
                    el.style.background = '';
                });
                document.querySelectorAll('.settings-section-title, .setting-label, h4').forEach(el => {
                    el.style.color = '';
                });
                document.querySelector('h4.mb-1').classList.add('text-dark');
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
                link.style.borderLeftColor = 'transparent';
                link.style.background = 'transparent';
            });
            // Add active styles to clicked link
            element.classList.remove('text-secondary');
            element.classList.add('active', 'fw-bold', 'text-primary');
            element.style.borderLeftColor = 'var(--brand-primary)';
            element.style.background = localStorage.getItem('app_theme') === 'dark' ? 'rgba(59, 130, 246, 0.2)' : '#e0e7ff';
            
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
