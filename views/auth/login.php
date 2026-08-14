<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | MVC Budget</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --navy: #0f172a;
            --navy-soft: #1e293b;
            --panel: #ffffff;
            --border: #e2e8f0;
            --text: #1f2937;
            --muted: #64748b;
            --primary: #1d4ed8;
            --danger: #dc2626;
            --bg: #f3f4f6;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'Kanit', sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 18px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
            padding: 32px 28px;
        }

        .brand {
            text-align: center;
            margin-bottom: 24px;
        }

        .brand-badge {
            display: inline-flex;
            width: 56px;
            height: 56px;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: var(--navy);
            color: white;
            font-size: 1.6rem;
            margin-bottom: 12px;
        }

        .brand h2 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--navy);
        }

        .brand p {
            margin: 6px 0 0;
            color: var(--muted);
        }

        .form-label {
            font-weight: 500;
            color: var(--text);
        }

        .form-control {
            height: 48px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 1rem;
            padding: 0.75rem 0.9rem;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.15rem rgba(29, 78, 216, 0.15);
        }

        .btn-primary {
            background-color: var(--navy);
            border-color: var(--navy);
            height: 48px;
            font-weight: 600;
            border-radius: 10px;
        }

        .btn-primary:hover {
            background-color: var(--navy-soft);
            border-color: var(--navy-soft);
        }

        .alert {
            border-radius: 10px;
            font-size: 0.95rem;
        }

        .helper-text {
            text-align: center;
            margin-top: 18px;
            font-size: 0.9rem;
            color: var(--muted);
        }
    </style>
</head>
<body>
    <div class="login-page">
        <div class="login-card">
            <div class="brand">
                <div class="brand-badge">🏫</div>
                <h2>เข้าสู่ระบบ</h2>
                <p>MVC Budget Management</p>
            </div>

            <?php if (isset($_SESSION['login_error'])): ?>
                <div class="alert alert-danger">
                    <?php
                    echo htmlspecialchars($_SESSION['login_error'], ENT_QUOTES, 'UTF-8');
                    unset($_SESSION['login_error']);
                    ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="../../index.php" novalidate>
                <input type="hidden" name="action" value="login">

                <div class="mb-3">
                    <label for="username" class="form-label">ชื่อผู้ใช้</label>
                    <input type="text" class="form-control" id="username" name="username" placeholder="กรอกชื่อผู้ใช้" required autocomplete="username">
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">รหัสผ่าน</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="กรอกรหัสผ่าน" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary w-100">เข้าสู่ระบบ</button>
            </form>

            <div class="helper-text">ฝ่ายแผนงาน</div>
        </div>
    </div>
</body>
</html>
