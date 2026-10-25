<?php
// helpers/CSRF.php

class CSRF {
    /**
     * Generate and return a CSRF token
     */
    public static function generateToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Generate an HTML hidden input field containing the CSRF token
     */
    public static function generateTokenField() {
        $token = self::generateToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Check if the given token matches the session token without halting script execution
     */
    public static function checkToken($token = null) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }
        
        if (empty($_SESSION['csrf_token']) || empty($token)) {
            return false;
        }
        
        return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Validate the given token against the session token.
     * If invalid and $dieOnFailure is true, terminates script execution immediately.
     */
    public static function validateToken($token = null, $dieOnFailure = true) {
        if (!self::checkToken($token)) {
            if ($dieOnFailure) {
                http_response_code(403);
                $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
                    || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
                if ($isAjax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => false, 'message' => 'คำขอไม่ถูกต้องหรือหมดเวลาการทำงาน (Invalid CSRF Token)']);
                } else {
                    echo 'คำขอไม่ถูกต้องหรือหมดเวลาการทำงาน (Invalid or expired CSRF Token)';
                }
                exit();
            }
            return false;
        }
        return true;
    }
}
?>
