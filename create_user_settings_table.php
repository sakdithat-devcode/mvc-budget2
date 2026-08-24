<?php
require_once __DIR__ . '/config/db.php';

echo "<h2>Database Updates for User Settings</h2>";

try {
    // Create user_settings table
    $sql = "CREATE TABLE IF NOT EXISTS user_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        font VARCHAR(50) DEFAULT 'sarabun',
        theme VARCHAR(20) DEFAULT 'light',
        language VARCHAR(10) DEFAULT 'th',
        notif_email TINYINT(1) DEFAULT 0,
        notif_system TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY idx_user (user_id),
        FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
    )";
    
    if ($conn->query($sql)) {
        echo "<p>Table 'user_settings' created successfully.</p>";
    } else {
        echo "<p>Error creating table: " . $conn->error . "</p>";
    }

    // Migrate existing JSON preferences
    $result = $conn->query("SELECT id, preferences FROM user WHERE preferences IS NOT NULL AND preferences != ''");
    $migrated = 0;
    while ($row = $result->fetch_assoc()) {
        $prefs = json_decode($row['preferences'], true);
        if ($prefs) {
            $font = $conn->real_escape_string($prefs['font'] ?? 'sarabun');
            $theme = $conn->real_escape_string($prefs['theme'] ?? 'light');
            $lang = $conn->real_escape_string($prefs['language'] ?? 'th');
            $ne = isset($prefs['notif_email']) && $prefs['notif_email'] ? 1 : 0;
            $ns = isset($prefs['notif_system']) && $prefs['notif_system'] ? 1 : 0;
            
            $uid = $row['id'];
            $upsert = "INSERT INTO user_settings (user_id, font, theme, language, notif_email, notif_system) 
                       VALUES ($uid, '$font', '$theme', '$lang', $ne, $ns)
                       ON DUPLICATE KEY UPDATE 
                       font='$font', theme='$theme', language='$lang', notif_email=$ne, notif_system=$ns";
            if($conn->query($upsert)) {
                $migrated++;
            }
        }
    }
    echo "<p>Migrated preferences for $migrated users.</p>";

} catch (Exception $e) {
    echo "<p>Exception: " . $e->getMessage() . "</p>";
}
