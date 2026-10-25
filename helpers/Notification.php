<?php
require_once __DIR__.'/Database.php';
final class Notification {
    public static function send(mysqli $conn,?string $role,string $title,string $message,?string $link=null,?int $user_id=null,?int $fiscal_year_id=null): bool {
        Database::statement($conn,'INSERT INTO notifications(user_id,fiscal_year_id,role,title,message,link) VALUES(?,?,?,?,?,?)',[$user_id,$fiscal_year_id??($_SESSION['fiscal_year_id']??null),$role,mb_substr($title,0,255),$message,$link]); return true;
    }
    private static function scope(?string $role,?int $user,?int $year): array {
        if (!$user) return ['0=1',[]];
        $sql="(n.user_id=? OR (n.user_id IS NULL AND (n.role=? OR n.role IS NULL OR n.role='all')))";
        $params=[$user,$role];
        if ($year) { $sql.=' AND (n.fiscal_year_id=? OR n.fiscal_year_id IS NULL)'; $params[]=$year; }
        return [$sql,$params];
    }
    public static function getRecent(mysqli $conn,?string $role,?int $user_id=null,int $limit=10,?int $fiscal_year_id=null): array {
        [$scope,$params]=self::scope($role,$user_id,$fiscal_year_id);
        return Database::rows($conn,'SELECT n.id,n.user_id,n.fiscal_year_id,n.role,n.title,n.message,n.link,n.created_at,(nr.user_id IS NOT NULL) is_read FROM notifications n LEFT JOIN notification_reads nr ON nr.notification_id=n.id AND nr.user_id=? WHERE '.$scope.' ORDER BY n.created_at DESC,n.id DESC LIMIT '.max(1,min(100,$limit)),[$user_id,...$params]);
    }
    public static function getUnreadCount(mysqli $conn,?string $role,?int $user_id=null,?int $fiscal_year_id=null): int {
        [$scope,$params]=self::scope($role,$user_id,$fiscal_year_id);
        return (int)Database::row($conn,'SELECT COUNT(*) total FROM notifications n LEFT JOIN notification_reads nr ON nr.notification_id=n.id AND nr.user_id=? WHERE nr.user_id IS NULL AND '.$scope,[$user_id,...$params])['total'];
    }
    public static function markAsRead(mysqli $conn,int $id): bool {
        $user=(int)($_SESSION['user_id']??0);
        [$scope,$params]=self::scope($_SESSION['role']??null,$user,(int)($_SESSION['fiscal_year_id']??0));
        Database::statement($conn,'INSERT IGNORE INTO notification_reads(notification_id,user_id) SELECT n.id,? FROM notifications n WHERE n.id=? AND '.$scope,[$user,$id,...$params]); return true;
    }
    public static function markAllAsRead(mysqli $conn,?string $role,?int $user_id=null,?int $fiscal_year_id=null): bool {
        [$scope,$params]=self::scope($role,$user_id,$fiscal_year_id);
        Database::statement($conn,'INSERT IGNORE INTO notification_reads(notification_id,user_id) SELECT n.id,? FROM notifications n WHERE '.$scope,[$user_id,...$params]); return true;
    }
}