<?php
require_once __DIR__.'/../helpers/Database.php';
require_once __DIR__.'/../helpers/AuditLog.php';
final class FiscalYearController {
    public function __construct(private mysqli $conn) {}
    public function change(string $action,int $value,int $user): void {
        $this->conn->begin_transaction();
        try {
            // ล็อกแถวควบคุมเดียวกันสำหรับการเปลี่ยนปีทั้งระบบ
            Database::row($this->conn,"SELECT setting_key FROM system_settings WHERE setting_key='current_fiscal_year' FOR UPDATE");
            if($action==='add') {
                if($value<2500 || $value>2700) throw new InvalidArgumentException('ปีงบประมาณต้องเป็น พ.ศ. 2500–2700');
                if(Database::row($this->conn,'SELECT id FROM fiscal_years WHERE year_name=?',[$value])) throw new RuntimeException('ปีงบประมาณนี้มีอยู่แล้ว');
                Database::statement($this->conn,'UPDATE fiscal_years SET is_active=0 WHERE is_active=1');
                Database::statement($this->conn,'INSERT INTO fiscal_years(year_name,is_active) VALUES(?,1)',[$value]);
                $id=$this->conn->insert_id; $name=$value;
            } else {
                $year=Database::row($this->conn,'SELECT * FROM fiscal_years WHERE id=? FOR UPDATE',[$value]);
                if(!$year) throw new RuntimeException('ไม่พบปีงบประมาณ');
                $id=(int)$year['id']; $name=(int)$year['year_name'];
                if($action==='close') {
                    if(Database::row($this->conn,"SELECT id FROM operation_requests WHERE fiscal_year_id=? AND stage NOT IN('completed','cancelled') LIMIT 1",[$id]))throw new RuntimeException('ยังมีงานจัดซื้อหรือจ่ายตรงค้าง ไม่สามารถปิดปีได้');
                    if(Database::row($this->conn,"SELECT id FROM transactions WHERE fiscal_year_id=? AND is_deleted=0 AND status NOT IN('completed','rejected') LIMIT 1",[$id])) throw new RuntimeException('ปีงบประมาณยังมีรายการค้าง กรุณาดำเนินการให้ครบก่อนปิดปี');
                    Database::statement($this->conn,'UPDATE fiscal_years SET is_closed=1 WHERE id=?',[$id]);
                } elseif($action==='activate') {
                    if($year['is_closed']) throw new RuntimeException('ไม่สามารถตั้งปีที่ปิดแล้วเป็นปีปัจจุบัน');
                    Database::statement($this->conn,'UPDATE fiscal_years SET is_active=0 WHERE is_active=1');
                    Database::statement($this->conn,'UPDATE fiscal_years SET is_active=1 WHERE id=?',[$id]);
                } else throw new InvalidArgumentException('คำสั่งไม่ถูกต้อง');
            }
            if($action!=='close') Database::statement($this->conn,"INSERT INTO system_settings(setting_key,setting_value) VALUES('current_fiscal_year',?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)",[(string)$name]);
            AuditLog::logAction($this->conn,null,null,$user,'จัดการปีงบประมาณ '.$name.' ('.$action.')');
            $this->conn->commit();
            if($action!=='close') { $_SESSION['fiscal_year_id']=$id; $_SESSION['fiscal_year_name']=$name; unset($_SESSION['fiscal_year_override']); }
        } catch(Throwable $e) {$this->conn->rollback();throw $e;}
    }
}