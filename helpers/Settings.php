<?php
// ไฟล์: helpers/Settings.php
class Settings {
    private static $cache = null;

    public static function loadAll($conn) {
        if (self::$cache === null) {
            self::$cache = [];
            $sql = "SELECT setting_key, setting_value FROM system_settings";
            $result = $conn->query($sql);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    self::$cache[$row['setting_key']] = $row['setting_value'];
                }
            }
        }
    }

    public static function get($conn, $key, $default = null) {
        if (self::$cache === null) {
            self::loadAll($conn);
        }
        return isset(self::$cache[$key]) ? self::$cache[$key] : $default;
    }
    
    public static function set($conn, $key, $value) {
        $stmt = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
        if ($stmt) {
            $stmt->bind_param("ss", $value, $key);
            if ($stmt->execute()) {
                if (self::$cache !== null) {
                    self::$cache[$key] = $value;
                }
                return true;
            }
        }
        return false;
    }
}
?>
