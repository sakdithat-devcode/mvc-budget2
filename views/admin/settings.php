<?php
// ไฟล์: views/admin/settings.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../helpers/Settings.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

$page_title = 'ตั้งค่าระบบ';
$message = '';
if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    unset($_SESSION['error']);
}

$system_name = Settings::get($conn, 'system_name', 'MVC BUDGET PRO');
$current_fiscal_year = Settings::get($conn, 'current_fiscal_year', '2569');
$primary_color = Settings::get($conn, 'primary_color', '#3b82f6');
$allow_borrow = Settings::get($conn, 'allow_borrow', '1');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $messageType === 'error' ? 'danger' : ($messageType === 'success' ? 'success' : 'info') ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-<?= $messageType === 'error' ? 'exclamation-triangle-fill' : 'check-circle-fill' ?> fs-4 me-3"></i>
                        <div>
                            <h1 class="fw-bold mb-1 page-title"><?= $messageType === 'error' ? 'เกิดข้อผิดพลาด' : 'สำเร็จ' ?></h1>
                            <span><?= htmlspecialchars($message) ?></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <h2 class="mb-4 fw-bold h4" style="color: var(--brand-dark);">การตั้งค่าระบบ (System Settings)</h2>
            
            <div class="card card-modern border-0">
                <div class="card-body p-4">
                    <form action="../../actions/admin/save_settings.php" method="POST">
    <?php require_once __DIR__ . '/../../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                        <div class="mb-4">
                            <label for="system_name" class="form-label fw-bold">ชื่อระบบ (System Name)</label>
                            <input type="text" class="form-control" id="system_name" name="system_name" value="<?php echo htmlspecialchars($system_name); ?>" required>
                            <div class="form-text">ชื่อที่จะแสดงในแถบเมนูด้านซ้ายและ Navbar</div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="current_fiscal_year" class="form-label fw-bold">ปีงบประมาณเริ่มต้น</label>
                            <input type="text" class="form-control" id="current_fiscal_year" readonly title="เปลี่ยนปีงบประมาณจากเมนูด้านบน" value="<?php echo htmlspecialchars($current_fiscal_year); ?>" required>
                        </div>
                        
                        <div class="mb-4">
                            <label for="primary_color" class="form-label fw-bold">สีหลักของระบบ (Primary Color)</label>
                            <input type="color" class="form-control form-control-color" id="primary_color" name="primary_color" value="<?php echo htmlspecialchars($primary_color); ?>" title="เลือกสีระบบ">
                            <div class="form-text">สีของเมนู ปุ่มหลัก และกราฟิกต่างๆ ในระบบ</div>
                        </div>
                        
                        <div class="mb-4 form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="allow_borrow" name="allow_borrow" value="1" <?php echo $allow_borrow == '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-bold" for="allow_borrow">อนุญาตให้ทำรายการยืมเงิน (Borrowing)</label>
                        </div>
                        
                        <hr>
                        <button type="submit" class="btn btn-success px-4 rounded-pill">
                            <i class="bi bi-save me-2"></i> บันทึกการตั้งค่า
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        
    </script>
</body>
</html>
