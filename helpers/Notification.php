<?php
// ไฟล์: helpers/Notification.php
class Notification {
    /**
     * ส่งการแจ้งเตือนใหม่
     */
    public static function send($conn, ?string $role, string $title, string $message, ?string $link = null, ?int $user_id = null, ?int $fiscal_year_id = null): bool {
        if ($fiscal_year_id === null && isset($_SESSION['fiscal_year_id'])) {
            $fiscal_year_id = $_SESSION['fiscal_year_id'];
        }
        $sql = "INSERT INTO notifications (user_id, fiscal_year_id, role, title, message, link, is_read, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("iissss", $user_id, $fiscal_year_id, $role, $title, $message, $link);
        return $stmt->execute();
    }

    /**
     * ดึงรายการแจ้งเตือนล่าสุดของผู้ใช้/บทบาท
     */
    public static function getRecent($conn, ?string $role, ?int $user_id = null, int $limit = 10, ?int $fiscal_year_id = null): array {
        if (!$conn) return [];
        
        $sql = "SELECT * FROM notifications WHERE 1=1 ";
        if ($fiscal_year_id) {
            $sql .= " AND (fiscal_year_id = " . intval($fiscal_year_id) . " OR fiscal_year_id IS NULL) ";
        }
        if ($user_id && $role) {
            $sql .= " AND (user_id = " . intval($user_id) . " OR role = '" . $conn->real_escape_string($role) . "') ";
        } elseif ($role) {
            $sql .= " AND (role = '" . $conn->real_escape_string($role) . "' OR role IS NULL OR role = 'all') ";
        } elseif ($user_id) {
            $sql .= " AND user_id = " . intval($user_id);
        }
        $sql .= " ORDER BY created_at DESC LIMIT " . intval($limit);

        $result = $conn->query($sql);
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * ดึงจำนวนการแจ้งเตือนที่ยังไม่ได้อ่าน
     */
    public static function getUnreadCount($conn, ?string $role, ?int $user_id = null, ?int $fiscal_year_id = null): int {
        if (!$conn) return 0;
        
        $sql = "SELECT COUNT(*) as unread_count FROM notifications WHERE is_read = 0 ";
        if ($fiscal_year_id) {
            $sql .= " AND (fiscal_year_id = " . intval($fiscal_year_id) . " OR fiscal_year_id IS NULL) ";
        }
        if ($user_id && $role) {
            $sql .= " AND (user_id = " . intval($user_id) . " OR role = '" . $conn->real_escape_string($role) . "') ";
        } elseif ($role) {
            $sql .= " AND (role = '" . $conn->real_escape_string($role) . "' OR role IS NULL OR role = 'all') ";
        } elseif ($user_id) {
            $sql .= " AND user_id = " . intval($user_id);
        }

        $result = $conn->query($sql);
        if ($result && $row = $result->fetch_assoc()) {
            return (int)$row['unread_count'];
        }
        return 0;
    }

    /**
     * ทำเครื่องหมายว่าอ่านแล้ว (รายการเดี่ยว)
     */
    public static function markAsRead($conn, int $notification_id): bool {
        $sql = "UPDATE notifications SET is_read = 1 WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $notification_id);
        return $stmt->execute();
    }

    /**
     * ทำเครื่องหมายว่าอ่านแล้วทั้งหมด
     */
    public static function markAllAsRead($conn, ?string $role, ?int $user_id = null, ?int $fiscal_year_id = null): bool {
        $sql = "UPDATE notifications SET is_read = 1 WHERE is_read = 0 ";
        if ($fiscal_year_id) {
            $sql .= " AND (fiscal_year_id = " . intval($fiscal_year_id) . " OR fiscal_year_id IS NULL) ";
        }
        if ($user_id && $role) {
            $sql .= " AND (user_id = " . intval($user_id) . " OR role = '" . $conn->real_escape_string($role) . "') ";
        } elseif ($role) {
            $sql .= " AND (role = '" . $conn->real_escape_string($role) . "' OR role IS NULL OR role = 'all') ";
        } elseif ($user_id) {
            $sql .= " AND user_id = " . intval($user_id);
        }
        return $conn->query($sql) !== false;
    }
}
?>
