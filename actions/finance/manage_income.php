<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/Database.php';
require_once __DIR__.'/../../helpers/AuditLog.php';
Auth::requireRole('finance');
try {
    Database::atomic($conn,function() use($conn) {
        $action=$_POST['action']??''; $year=Database::yearId(); $id=(int)($_POST['id']??0);
        $old=null;
        if(in_array($action,['edit','delete'],true)) {
            $old=Database::row($conn,'SELECT * FROM incomes WHERE id=? AND fiscal_year_id=? FOR UPDATE',[$id,$year]);
            if(!$old) throw new RuntimeException('ไม่พบรายรับในปีงบประมาณที่เลือก');
        }
        if(in_array($action,['add','edit'],true)) {
            $source=(int)($_POST['funding_source_id']??2);
            // หน้านี้จัดการรายได้สถานศึกษาเท่านั้น
            if($source!==2 || ($old && (int)$old['funding_source_id']!==2)) throw new InvalidArgumentException('แหล่งเงินไม่ถูกต้อง');
            $amount=Database::amount($_POST['amount']??'',false);
            $description=trim($_POST['description']??'');
            $date=Database::date($_POST['date_received']??'');
            if(!$date || $description==='' || mb_strlen($description)>255) throw new InvalidArgumentException('กรุณากรอกข้อมูลรายรับให้ครบถ้วน');
            if($action==='add') {
                Database::statement($conn,'INSERT INTO incomes(funding_source_id,description,amount,date_received,fiscal_year_id) VALUES(?,?,?,?,?)',[$source,$description,$amount,$date,$year]);
                $id=$conn->insert_id;
            } else Database::statement($conn,'UPDATE incomes SET description=?,amount=?,date_received=? WHERE id=?',[$description,$amount,$date,$id]);
        } elseif($action==='delete') {
            if((int)$old['funding_source_id']!==2) throw new InvalidArgumentException('แหล่งเงินไม่ถูกต้อง');
            Database::statement($conn,'DELETE FROM incomes WHERE id=?',[$id]);
        } else throw new InvalidArgumentException('คำสั่งไม่ถูกต้อง');
        if(Database::cashBalance($conn,2)<0) throw new RuntimeException('ไม่สามารถลดรายรับต่ำกว่ายอดที่โอนจ่ายแล้ว');
        AuditLog::logAction($conn,null,null,(int)$_SESSION['user_id'],'บันทึกรายรับ #'.$id.' ('.$action.')');
    });
    $_SESSION['success']='บันทึกข้อมูลรายรับเรียบร้อยแล้ว';
} catch(Throwable $e) { $_SESSION['error']=$e->getMessage(); }
header('Location: ../../views/finance/manage_incomes.php'); exit;