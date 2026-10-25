<?php
require_once __DIR__.'/../helpers/Database.php';
require_once __DIR__.'/../helpers/AuditLog.php';
final class IncomeController {
 public function __construct(private mysqli $conn){}
 public function save(string $action,int $id,string $description,float $amount,?string $date,int $actor,?string $reference=null,?string $token=null): void {
  $user=Database::row($this->conn,"SELECT id FROM user WHERE id=? AND role='finance' AND status='active' AND is_deleted=0",[$actor]);
  if(!$user||(int)($_SESSION['user_id']??0)!==$actor)throw new RuntimeException('เฉพาะการเงินบันทึกรายรับได้');
  if(!in_array($action,['add','edit','delete'],true))throw new InvalidArgumentException('คำสั่งไม่ถูกต้อง');
  if($action!=='delete'){
   $amount=Database::amount($amount,false);$date=Database::date($date);
   if(!$date||$date>date('Y-m-d')||trim($description)===''||mb_strlen($description)>255)throw new InvalidArgumentException('กรอกวันที่รับเงินจริงและรายละเอียดให้ถูกต้อง');
  }
  if($reference!==null)$reference=trim($reference);
  if($action==='add'&&(!$reference||mb_strlen(trim($reference))>100||!preg_match('/^[a-f0-9]{32,64}$/D',$token??'')))throw new InvalidArgumentException('ระบุเลขอ้างอิงรับเงินและเปิดแบบฟอร์มใหม่ก่อนบันทึก');
  Database::atomic($this->conn,function()use($action,$id,$description,$amount,$date,$actor,$reference,$token){
   $year=Database::yearId();$old=null;
   if($action!=='add'){
    $old=Database::row($this->conn,'SELECT * FROM incomes WHERE id=? AND fiscal_year_id=? AND funding_source_id=2 FOR UPDATE',[$id,$year]);
    if(!$old)throw new RuntimeException('ไม่พบรายรับในปีนี้');
   }
   if($action==='add'){
    Database::statement($this->conn,'INSERT INTO incomes(funding_source_id,description,amount,date_received,fiscal_year_id,receipt_reference,receipt_token) VALUES(2,?,?,?,?,?,?)',[$description,$amount,$date,$year,trim($reference),$token]);$id=$this->conn->insert_id;
    Database::statement($this->conn,"INSERT INTO central_fund_transactions(fiscal_year_id,funding_source_id,amount_type,transaction_type,amount,description,income_id,created_by) VALUES(?,2,'income','add',?,?,?,?)",[$year,$amount,'รายรับ #'.$id.': '.$description,$id,$actor]);
   }elseif($action==='edit'){
    Database::statement($this->conn,'UPDATE incomes SET description=?,amount=?,date_received=? WHERE id=?',[$description,$amount,$date,$id]);
    $ledger=Database::statement($this->conn,"UPDATE central_fund_transactions SET amount=?,description=? WHERE income_id=? AND amount_type='income'",[$amount,'รายรับ #'.$id.': '.$description,$id]);
    if(!Database::row($this->conn,"SELECT id FROM central_fund_transactions WHERE income_id=? AND amount_type='income'",[$id]))throw new RuntimeException('รายรับยังไม่เชื่อมกองกลาง กรุณาตรวจการย้ายข้อมูล');
   }else{
    Database::statement($this->conn,"DELETE FROM central_fund_transactions WHERE income_id=? AND amount_type='income'",[$id]);
    Database::statement($this->conn,'DELETE FROM incomes WHERE id=?',[$id]);
   }
   $balance=Database::row($this->conn,"SELECT COALESCE(SUM(CASE WHEN transaction_type='allocate' THEN -amount ELSE amount END),0) total FROM central_fund_transactions WHERE fiscal_year_id=? AND amount_type='income' AND funding_source_id=2",[$year]);
   if((float)$balance['total']<0||Database::cashBalance($this->conn,2)<0)throw new RuntimeException('รายรับถูกจัดสรรหรือจ่ายแล้ว ลดหรือลบยอดนี้ไม่ได้');
   AuditLog::logAction($this->conn,null,null,$actor,'รายรับงบรายได้ #'.$id.' '.$action.': '.($old?json_encode($old,JSON_UNESCAPED_UNICODE):$description));
  });
 }
}
