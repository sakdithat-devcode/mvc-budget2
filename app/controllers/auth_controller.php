<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/db.php';

function loginUser(string $username, string $password): bool
{
    $username = trim($username);
    $password = trim($password);

    if ($username === '' || $password === '') {
        return false;
    }

    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return false;
        }

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['department'] = $user['department'] ?? 'ฝ่ายแผนงาน';
            return true;
        }

        if ($user['password'] === $password) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $update = $pdo->prepare('UPDATE users SET password = :password WHERE id = :id');
            $update->execute(['password' => $newHash, 'id' => $user['id']]);

            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['department'] = $user['department'] ?? 'ฝ่ายแผนงาน';
            return true;
        }

        return false;
    } catch (Throwable $e) {
        $_SESSION['login_error'] = 'เกิดข้อผิดพลาดในการเข้าสู่ระบบ กรุณาลองใหม่';
        return false;
    }
}

function logoutUser(): void
{
    session_unset();
    session_destroy();
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}
