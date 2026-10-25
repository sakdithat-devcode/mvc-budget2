<?php
require_once __DIR__.'/../helpers/Database.php';
require_once __DIR__.'/../helpers/AuditLog.php';
final class UserController {
    public function __construct(private mysqli $conn) {}
    public function save(array $data,int $actor): bool {
        $action=$data['action']??''; $id=(int)($data['id']??0);
        $this->conn->begin_transaction();
        try {
            // ล็อกผู้ดูแลก่อนแก้ผู้ใช้ ป้องกันปิด admin คนสุดท้ายพร้อมกัน
            Database::rows($this->conn,"SELECT id FROM `user` WHERE role='admin' AND status='active' AND is_deleted=0 ORDER BY id FOR UPDATE");
            $old=$id?Database::row($this->conn,'SELECT * FROM `user` WHERE id=? AND is_deleted=0 FOR UPDATE',[$id]):null;
            if($action!=='add' && !$old) throw new RuntimeException('ไม่พบผู้ใช้');
            if($action==='delete') {
                if($id===$actor) throw new RuntimeException('ไม่สามารถลบบัญชีของตนเอง');
                $role=$old['role']; $status='inactive';
            } else {
                if(!in_array($action,['add','edit'],true)) throw new InvalidArgumentException('คำสั่งไม่ถูกต้อง');
                $role=$data['role']??''; $status=$data['status']??'';
                if(!in_array($role,['admin','director','plan','supply','finance'],true) || !in_array($status,['active','inactive'],true)) throw new InvalidArgumentException('บทบาทหรือสถานะไม่ถูกต้อง');
                if($id===$actor && ($role!=='admin' || $status!=='active')) throw new RuntimeException('ไม่สามารถลดสิทธิ์หรือปิดบัญชีของตนเอง');
            }
            if($old && $old['role']==='admin' && $old['status']==='active' && ($role!=='admin' || $status!=='active')) {
                $count=(int)Database::row($this->conn,"SELECT COUNT(*) total FROM `user` WHERE role='admin' AND status='active' AND is_deleted=0")['total'];
                if($count<=1) throw new RuntimeException('ต้องเหลือผู้ดูแลระบบอย่างน้อย 1 คน');
            }
            if($action==='delete') Database::statement($this->conn,"UPDATE `user` SET is_deleted=1,status='inactive' WHERE id=?",[$id]);
            else {
                $password=$data['password']??'';
                if(!is_string($password) || ($password!=='' && mb_strlen($password)<12) || ($action==='add' && $password==='')) throw new InvalidArgumentException('รหัสผ่านต้องยาวอย่างน้อย 12 ตัวอักษร');
                if($action==='add') {
                    $username=trim($data['username']??'');
                    if(!preg_match('/^[a-zA-Z0-9_.-]{3,100}$/D',$username)) throw new InvalidArgumentException('ชื่อผู้ใช้ต้องเป็นอักษรอังกฤษ ตัวเลข . _ - ความยาว 3–100 ตัว');
                    if(Database::row($this->conn,'SELECT id FROM `user` WHERE username=?',[$username])) throw new RuntimeException('ชื่อผู้ใช้นี้มีอยู่แล้ว');
                    Database::statement($this->conn,'INSERT INTO `user`(username,password,role,status) VALUES(?,?,?,?)',[$username,password_hash($password,PASSWORD_DEFAULT),$role,$status]); $id=$this->conn->insert_id;
                } else {
                    Database::statement($this->conn,'UPDATE `user` SET role=?,status=? WHERE id=?',[$role,$status,$id]);
                    if($password!=='') Database::statement($this->conn,'UPDATE `user` SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
                }
            }
            AuditLog::logAction($this->conn,null,null,$actor,'จัดการผู้ใช้ #'.$id.' ('.$action.')');
            $this->conn->commit(); return true;
        } catch(Throwable $e) { $this->conn->rollback(); throw $e; }
    }
}