<?php
class UserSettings {
    private static $settings = null;
    private static $defaults = [
        'font' => 'sarabun',
        'theme' => 'light',
        'language' => 'th',
        'notif_email' => false,
        'notif_system' => true
    ];

    public static function load($conn, $user_id) {
        if (self::$settings !== null) return self::$settings;
        if (!$user_id) return self::$defaults;

        $stmt = $conn->prepare("SELECT font, theme, language, notif_email, notif_system FROM user_settings WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            self::$settings = [
                'font' => $row['font'],
                'theme' => $row['theme'],
                'language' => $row['language'],
                'notif_email' => (bool)$row['notif_email'],
                'notif_system' => (bool)$row['notif_system']
            ];
        } else {
            // Insert defaults for new user
            self::save($conn, $user_id, self::$defaults);
            self::$settings = self::$defaults;
        }

        return self::$settings;
    }

    public static function get($conn, $user_id, $key) {
        $settings = self::load($conn, $user_id);
        return $settings[$key] ?? self::$defaults[$key] ?? null;
    }

    public static function save($conn, $user_id, $data) {
        $font = in_array($data['font'] ?? '', ['sarabun','prompt','kanit'], true) ? $data['font'] : 'sarabun';
        $theme = in_array($data['theme'] ?? '', ['light','dark'], true) ? $data['theme'] : 'light';
        $lang = in_array($data['language'] ?? '', ['th','en'], true) ? $data['language'] : 'th';
        $ne = isset($data['notif_email']) ? (int)$data['notif_email'] : 0;
        $ns = isset($data['notif_system']) ? (int)$data['notif_system'] : 1;

        $sql = "INSERT INTO user_settings (user_id, font, theme, language, notif_email, notif_system) 
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                font=VALUES(font), theme=VALUES(theme), language=VALUES(language), 
                notif_email=VALUES(notif_email), notif_system=VALUES(notif_system)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isssii", $user_id, $font, $theme, $lang, $ne, $ns);
        
        if ($stmt->execute()) {
            self::$settings = [
                'font' => $font,
                'theme' => $theme,
                'language' => $lang,
                'notif_email' => (bool)$ne,
                'notif_system' => (bool)$ns
            ];
            return true;
        }
        return false;
    }
}
