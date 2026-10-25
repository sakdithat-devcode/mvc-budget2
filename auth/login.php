<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css?v=ui2" rel="stylesheet">
    <link href="../assets/css/login.css" rel="stylesheet">
    <script src="../assets/js/interface.js" defer></script>
</head>
<body class="login-page">
    

    <main class="login-card" id="mainContent">
        <!-- Header -->
        <div class="card-header-band">
            <div class="seal">
                <i class="bi bi-bank"></i>
            </div>
            <h1>ระบบบริหารจัดการงบประมาณ</h1>
            <p>Budget Management System</p>
        </div>

        <!-- Body -->
        <div class="card-body-area">
            <div class="section-title">
                <i class="bi bi-shield-lock-fill"></i>
                ลงชื่อเข้าใช้งานระบบ
            </div>

            <?php
            if (isset($_SESSION['error_message'])) {
                echo '<div class="alert-box err" role="alert">';
                echo '<i class="bi bi-exclamation-triangle-fill"></i>';
                echo '<span>' . htmlspecialchars($_SESSION['error_message']) . '</span>';
                echo '<button class="close-btn" type="button" aria-label="Close message" onclick="this.parentElement.remove()">&times;</button>';
                echo '</div>';
                unset($_SESSION['error_message']);
            }
            if (isset($_GET['logout'])) {
                echo '<div class="alert-box suc" role="status">';
                echo '<i class="bi bi-check-circle-fill"></i>';
                echo '<span>ออกจากระบบเรียบร้อยแล้ว</span>';
                echo '<button class="close-btn" type="button" aria-label="Close message" onclick="this.parentElement.remove()">&times;</button>';
                echo '</div>';
            }
            ?>

            <form action="process.php" method="POST" id="loginForm">
                <?php require_once __DIR__ . '/../helpers/CSRF.php'; echo CSRF::generateTokenField(); ?>

                <div class="field">
                    <label for="username">ชื่อผู้ใช้งาน <span class="req">*</span></label>
                    <div class="field-input">
                        <input type="text" id="username" name="username" placeholder="ระบุชื่อผู้ใช้งาน" required autofocus autocomplete="username">
                        <i class="bi bi-person ico"></i>
                    </div>
                </div>

                <div class="field">
                    <label for="password">รหัสผ่าน <span class="req">*</span></label>
                    <div class="field-input">
                        <input type="password" id="password" name="password" placeholder="ระบุรหัสผ่าน" required autocomplete="current-password">
                        <button type="button" class="ico click" id="togglePw" aria-label="แสดงรหัสผ่าน" aria-pressed="false"><i class="bi bi-eye-slash" aria-hidden="true"></i></button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="btnLogin">
                    <i class="bi bi-box-arrow-in-right"></i>
                    <span>เข้าสู่ระบบ</span>
                </button>
            </form>
        </div>

        <!-- Footer -->
        <div class="card-footer-area">
            &copy; <?php echo date('Y') + 543; ?> ระบบบริหารจัดการงบประมาณ &mdash; สงวนลิขสิทธิ์
        </div>
    </main>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePw').addEventListener('click', function () {
    const inp = document.getElementById('password');
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    this.querySelector('i').classList.toggle('bi-eye', show);
    this.setAttribute('aria-pressed', String(show));
    this.setAttribute('aria-label', show ? '\u0e0b\u0e48\u0e2d\u0e19\u0e23\u0e2b\u0e31\u0e2a\u0e1c\u0e48\u0e32\u0e19' : '\u0e41\u0e2a\u0e14\u0e07\u0e23\u0e2b\u0e31\u0e2a\u0e1c\u0e48\u0e32\u0e19');
    this.querySelector('i').classList.toggle('bi-eye-slash', !show);
});

document.getElementById('loginForm').addEventListener('submit', function () {
    document.getElementById('btnLogin').classList.add('loading');
});
</script>
</body>
</html>
