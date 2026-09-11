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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Prompt', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #1b2a4a;
            position: relative;
        }

        /* Background pattern — subtle diagonal lines */
        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background-image: repeating-linear-gradient(
                45deg,
                rgba(255,255,255,0.015) 0px,
                rgba(255,255,255,0.015) 1px,
                transparent 1px,
                transparent 40px
            );
            z-index: 0;
        }

        /* Top accent bar */
        .top-bar {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 5px;
            background: linear-gradient(90deg, #1d4ed8, #2563eb, #3b82f6, #2563eb, #1d4ed8);
            z-index: 100;
        }

        /* ===== Card ===== */
        .login-card {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 420px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.25);
            overflow: hidden;
            margin: 20px;
        }

        /* Card header band */
        .card-header-band {
            background: linear-gradient(135deg, #1e3a5f 0%, #1d4ed8 100%);
            padding: 36px 40px 32px;
            text-align: center;
            color: #fff;
        }

        .seal {
            width: 68px;
            height: 68px;
            border-radius: 50%;
            background: rgba(255,255,255,0.15);
            border: 2px solid rgba(255,255,255,0.3);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: #fff;
            margin-bottom: 16px;
        }

        .card-header-band h1 {
            font-size: 1.15rem;
            font-weight: 600;
            margin-bottom: 4px;
            letter-spacing: 0.3px;
        }

        .card-header-band p {
            font-size: 0.8rem;
            color: rgba(255,255,255,0.65);
            font-weight: 300;
        }

        /* Card body */
        .card-body-area {
            padding: 36px 40px 32px;
        }

        .section-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .section-title i {
            color: #2563eb;
            font-size: 1rem;
        }

        /* Alerts */
        .alert-box {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }
        .alert-box.err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .alert-box.err i { color: #dc2626; }
        .alert-box.suc { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .alert-box.suc i { color: #16a34a; }
        .alert-box .close-btn {
            margin-left: auto; background: none; border: none;
            color: inherit; opacity: 0.4; cursor: pointer;
            font-size: 1.1rem; line-height: 1;
        }
        .alert-box .close-btn:hover { opacity: 1; }

        /* Form */
        .field {
            margin-bottom: 20px;
        }
        .field label {
            display: block;
            font-size: 0.82rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }
        .field label .req { color: #dc2626; margin-left: 2px; }

        .field-input {
            position: relative;
        }
        .field-input input {
            width: 100%;
            padding: 13px 44px 13px 16px;
            border: 1.5px solid #d1d5db;
            border-radius: 10px;
            font-size: 0.9rem;
            color: #111827;
            background: #fff;
            font-family: 'Prompt', sans-serif;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .field-input input::placeholder { color: #9ca3af; }
        .field-input input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
        }
        .field-input .ico {
            position: absolute;
            right: 14px; top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 1.05rem;
            transition: color 0.2s;
        }
        .field-input .ico.click { cursor: pointer; }
        .field-input input:focus ~ .ico { color: #2563eb; }

        /* Button */
        .btn-login {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #1e3a5f, #2563eb);
            color: #fff;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: 'Prompt', sans-serif;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(37,99,235,0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 4px;
        }
        .btn-login:hover {
            box-shadow: 0 4px 16px rgba(37,99,235,0.35);
            filter: brightness(1.05);
        }
        .btn-login:active {
            transform: scale(0.99);
        }

        /* Loading */
        .btn-login.loading { pointer-events: none; opacity: 0.7; }
        .btn-login.loading span, .btn-login.loading > i { visibility: hidden; }
        .btn-login.loading::after {
            content: '';
            position: absolute;
            width: 20px; height: 20px;
            border: 2.5px solid rgba(255,255,255,0.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Footer */
        .card-footer-area {
            padding: 16px 40px;
            background: #f8fafc;
            border-top: 1px solid #f1f5f9;
            text-align: center;
            color: #94a3b8;
            font-size: 0.72rem;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-card { margin: 12px; }
            .card-header-band { padding: 28px 24px 24px; }
            .card-body-area { padding: 28px 24px 24px; }
            .card-footer-area { padding: 14px 24px; }
        }
    </style>
</head>
<body>
    <div class="top-bar"></div>

    <div class="login-card">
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
                echo '<div class="alert-box err">';
                echo '<i class="bi bi-exclamation-triangle-fill"></i>';
                echo '<span>' . htmlspecialchars($_SESSION['error_message']) . '</span>';
                echo '<button class="close-btn" onclick="this.parentElement.remove()">&times;</button>';
                echo '</div>';
                unset($_SESSION['error_message']);
            }
            if (isset($_GET['logout'])) {
                echo '<div class="alert-box suc">';
                echo '<i class="bi bi-check-circle-fill"></i>';
                echo '<span>ออกจากระบบเรียบร้อยแล้ว</span>';
                echo '<button class="close-btn" onclick="this.parentElement.remove()">&times;</button>';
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
                        <i class="bi bi-eye-slash ico click" id="togglePw"></i>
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
    </div>

<script src="../assets/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePw').addEventListener('click', function () {
    const inp = document.getElementById('password');
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    this.classList.toggle('bi-eye', show);
    this.classList.toggle('bi-eye-slash', !show);
});

document.getElementById('loginForm').addEventListener('submit', function () {
    document.getElementById('btnLogin').classList.add('loading');
});
</script>
</body>
</html>
