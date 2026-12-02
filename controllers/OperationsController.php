<?php
require_once __DIR__.'/../helpers/Database.php';
require_once __DIR__.'/BudgetController.php';
require_once __DIR__.'/../helpers/AuditLog.php';
require_once __DIR__.'/../helpers/Notification.php';
final class OperationsController {
 public const STAGES=['received'=>'รอพัสดุจัดซื้อ','documents'=>'เตรียมเอกสาร','sourcing'=>'ดำเนินการจัดซื้อ','ordered'=>'สั่งซื้อ/ทำสัญญา','delivery'=>'รับมอบบางส่วน','plan_cut'=>'รอแผนตัดงบ','finance'=>'รอการเงินโอน','returned'=>'ส่งกลับแก้ไข','completed'=>'เสร็จสิ้น','cancelled'=>'ยกเลิก'];
 public const RECEIVABLE_STAGES=['received','documents','sourcing','ordered','delivery'];
 public const HISTORICAL_PROCUREMENT_STAGES=['documents','sourcing','ordered'];
 public function __construct(private mysqli $conn){}
 private function actor(int $id,array $roles): void {
  $u=Database::row($this->conn,'SELECT role,status,is_deleted FROM user WHERE id=?',[$id]);
  if((int)($_SESSION['user_id']??0)!==$id||!$u||$u['status']!=='active'||$u['is_deleted']||!in_array($u['role'],$roles,true))throw new RuntimeException('ไม่มีสิทธิ์ดำเนินการขั้นตอนนี้');
 }
 private function text(string $v,int $max=255): string {
  $v=trim($v);if($v===''||mb_strlen($v)>$max)throw new InvalidArgumentException('กรุณากรอกรายละเอียดให้ครบและไม่เกินความยาวที่กำหนด');return $v;
 }
 private function token(string $v): string {if(!preg_match('/^[a-f0-9]{32,64}$/D',$v))throw new InvalidArgumentException('รหัสคำขอไม่ถูกต้อง กรุณาเปิดหน้าใหม่');return $v;}
 private function row(int $id,int $version): array {
  $r=Database::row($this->conn,'SELECT * FROM operation_requests WHERE id=? AND fiscal_year_id=? FOR UPDATE',[$id,Database::yearId()]);
  if(!$r||(int)$r['version']!==$version||in_array($r['stage'],['completed','cancelled'],true))throw new RuntimeException('ข้อมูลเปลี่ยนแล้วหรือรายการปิดแล้ว กรุณาโหลดหน้าใหม่');
  return $r;
 }
 private function reserve(array $r,float $next,bool $checkOnly=false): void {
  $p=Database::spendingProject($this->conn,(int)$r['project_id']);
  if($p['status']!=='active'||in_array($p['execution_status'],['completed','cancelled'],true)||!$p['funding_source_id']||Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 LIMIT 1',[(int)$p['id']]))throw new RuntimeException('เลือกโครงการย่อยที่ใช้งานและมีแหล่งเงินเท่านั้น');
  if($next>(float)$r['reserved_amount']&&$p['parent_id']&&Database::row($this->conn,"SELECT id FROM projects WHERE id=? AND execution_status IN('completed','cancelled')",[(int)$p['parent_id']]))throw new RuntimeException('โครงการแม่ปิดการดำเนินงานแล้ว');
  $new=round((float)$p['actual_amount']+$next-(float)$r['reserved_amount'],2);
  if($new<0||$new>(float)$p['allocated_amount'])throw new RuntimeException('วงเงินโครงการคงเหลือไม่เพียงพอ');
  if(!$checkOnly)Database::statement($this->conn,'UPDATE projects SET actual_amount=? WHERE id=?',[$new,(int)$p['id']]);
 }
 private function event(int $id,string $stage,string $note,int $actor,?string $reference=null,?string $file=null): void {
  Database::statement($this->conn,'INSERT INTO operation_events(request_id,stage,message,reference_no,attachment_file,actor_id) VALUES(?,?,?,?,?,?)',[$id,$stage,$note,$reference,$file,$actor]);
  Database::statement($this->conn,'UPDATE operation_requests SET version=version+1,updated_at=NOW() WHERE id=?',[$id]);
  AuditLog::logAction($this->conn,null,null,$actor,'งาน #'.$id.' '.$stage.': '.$note);
 }
 private function notify(int $id,string $role,string $message): void {Notification::send($this->conn,$role,$message,'งาน #'.$id,'../../views/shared/operation_detail.php?id='.$id,null,Database::yearId());}
 public function create(int $project,string $route,string $title,float $amount,string $due,int $actor,string $token): int {
  $this->actor($actor,['plan']);$title=$this->text($title);$amount=Database::amount($amount,false);$due=Database::date($due)??throw new InvalidArgumentException('ระบุกำหนดดำเนินการ');$this->token($token);
  if(!in_array($route,['direct','procurement'],true))throw new InvalidArgumentException('เส้นทางงานไม่ถูกต้อง');
  return Database::atomic($this->conn,function()use($project,$route,$title,$amount,$due,$actor,$token){
   $direct=$route==='direct';$stage=$direct?'finance':'received';$owner=$direct?'finance':'supply';$reserved=$direct?$amount:0;
   $this->reserve(['project_id'=>$project,'reserved_amount'=>0],$amount,!$direct);
   Database::statement($this->conn,'INSERT INTO operation_requests(project_id,fiscal_year_id,route,title,amount,reserved_amount,accepted_amount,delivery_final,stage,owner_role,due_date,command_token,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',[$project,Database::yearId(),$route,$title,$amount,$reserved,$reserved,$direct?1:0,$stage,$owner,$due,$token,$actor]);
   $id=$this->conn->insert_id;$this->event($id,$stage,$direct?'แผนตัดงบและส่งให้การเงิน':'แผนส่งให้พัสดุจัดซื้อ',$actor);$this->notify($id,$owner,'มีงานใหม่จากแผน');return $id;
  });
 }
 public function receive(int $id,int $version,float $amount,bool $final,string $reference,string $note,int $actor,?string $file=null): void {
  $this->actor($actor,['supply']);$amount=Database::amount($amount);if($amount==0&&!$final)throw new InvalidArgumentException('ระบุยอดจัดซื้อ');
  $reference=$reference===''?null:$this->text($reference,100);$note=$note===''?'':$this->text($note,2000);
  Database::atomic($this->conn,function()use($id,$version,$amount,$final,$reference,$note,$actor,$file){
   $r=$this->row($id,$version);
   if($r['route']!=='procurement'||$r['owner_role']!=='supply'||!in_array($r['stage'],self::RECEIVABLE_STAGES,true)||$r['delivery_final'])throw new RuntimeException('รายการไม่อยู่ในคิวจัดซื้อ');
   $accepted=round((float)$r['accepted_amount']+$amount,2);if($accepted<=0||$accepted>(float)$r['amount'])throw new RuntimeException('ยอดจัดซื้อรวมต้องมากกว่าศูนย์และไม่เกินวงเงินที่ส่งให้พัสดุ');
   if($amount>0)Database::statement($this->conn,'INSERT INTO operation_deliveries(request_id,amount,reference_no,actor_id) VALUES(?,?,?,?)',[$id,$amount,$reference??bin2hex(random_bytes(16)),$actor]);
   $stage=$final?'plan_cut':'delivery';
   Database::statement($this->conn,'UPDATE operation_requests SET accepted_amount=?,delivery_final=?,stage=?,owner_role=?,responsible_user_id=? WHERE id=?',[$accepted,$final?1:0,$stage,$final?'plan':'supply',$actor,$id]);
   $message=$final?'พัสดุส่งยอดจัดซื้อให้งานแผนตัดงบ':'บันทึกยอดจัดซื้อบางส่วน';
   $this->event($id,$stage,$message.($note===''?'':': '.$note),$actor,$reference,$file);
   if($final)$this->notify($id,'plan','มีรายการจัดซื้อรอตัดงบ');
  });
 }
 public function cutBudget(int $id,int $version,int $actor): void {
  $this->actor($actor,['plan']);
  Database::atomic($this->conn,function()use($id,$version,$actor){
   $r=$this->row($id,$version);
   if($r['route']!=='procurement'||$r['stage']!=='plan_cut'||$r['owner_role']!=='plan'||!$r['delivery_final']||(float)$r['accepted_amount']<=0)throw new RuntimeException('รายการไม่อยู่ในคิวตัดงบ');
   $amount=(float)$r['accepted_amount'];
   $this->reserve($r,$amount);
   $complete=$this->paid($id)>=$amount;$stage=$complete?'completed':'finance';
   Database::statement($this->conn,'UPDATE operation_requests SET reserved_amount=?,stage=?,owner_role=?,responsible_user_id=? WHERE id=?',[$amount,$stage,$complete?null:'finance',$actor,$id]);
   $this->event($id,$stage,$complete?'แผนตัดงบและปิดรายการที่จ่ายครบแล้ว':'แผนตัดงบและส่งให้การเงิน',$actor);
   if(!$complete)$this->notify($id,'finance','มีรายการจัดซื้อรอโอนเงิน');
  });
 }
 public function pay(int $id,int $version,float $amount,string $reference,string $date,string $note,int $actor,string $token,?string $file=null): void {
  $this->actor($actor,['finance']);$amount=Database::amount($amount,false);$reference=$this->text($reference,100);$note=$note===''?'':$this->text($note,2000);$this->token($token);
  $date=Database::date($date)??throw new InvalidArgumentException('ระบุวันที่จ่าย');
  if($date>date('Y-m-d'))throw new InvalidArgumentException('วันที่จ่ายต้องไม่เป็นอนาคต');
  Database::atomic($this->conn,function()use($id,$version,$amount,$reference,$date,$note,$actor,$token,$file){
   $r=$this->row($id,$version);
   if($r['stage']!=='finance'||$r['owner_role']!=='finance')throw new RuntimeException('รายการยังไม่อยู่ในคิวโอนเงิน');
   $paid=$this->paid($id);if(round($paid+$amount,2)>(float)$r['accepted_amount'])throw new RuntimeException('ยอดจ่ายเกินยอดที่พร้อมเบิกหรือตรวจรับแล้ว');
   $p=Database::spendingProject($this->conn,(int)$r['project_id']);
   if(Database::cashBalance($this->conn,(int)$p['funding_source_id'])<$amount)throw new RuntimeException('เงินสดของแหล่งเงินไม่เพียงพอ');
   Database::statement($this->conn,'INSERT INTO operation_payments(request_id,amount,reference_no,paid_date,command_token,actor_id,fiscal_year_id,funding_source_id) VALUES(?,?,?,?,?,?,?,?)',[$id,$amount,$reference,$date,$token,$actor,Database::yearId(),(int)$p['funding_source_id']]);
   if($r['owner_role']==='finance')Database::statement($this->conn,'UPDATE operation_requests SET responsible_user_id=? WHERE id=?',[$actor,$id]);
   $complete=$r['delivery_final']&&abs($paid+$amount-(float)$r['accepted_amount'])<0.005;
   if($complete)Database::statement($this->conn,"UPDATE operation_requests SET stage='completed',owner_role=NULL WHERE id=?",[$id]);
   $this->event($id,$complete?'completed':$r['stage'],'การเงินบันทึกจ่าย '.number_format($amount,2).' บาท'.($note===''?'':': '.$note),$actor,$reference,$file);$this->notify($id,'plan',$complete?'งานจ่ายเงินครบแล้ว':'มีการจ่ายเงินบางส่วน');
  });
 }
 public function sendBack(int $id,int $version,string $note,int $actor): void {
  $this->actor($actor,['finance']);$note=$this->text($note,2000);
  Database::atomic($this->conn,function()use($id,$version,$note,$actor){
   $r=$this->row($id,$version);if($r['stage']!=='finance')throw new RuntimeException('ส่งกลับได้เฉพาะรายการที่รอการเงิน');
   Database::statement($this->conn,"UPDATE operation_requests SET stage='returned',owner_role=? WHERE id=?",[$r['route']==='procurement'?'supply':'plan',$id]);
   $this->event($id,'returned',$note,$actor);$this->notify($id,$r['route']==='procurement'?'supply':'plan','การเงินส่งรายการกลับให้แก้ไข');
  });
 }
 public function resubmit(int $id,int $version,string $note,int $actor,?string $file=null): void {
  $this->actor($actor,['plan','supply']);$note=$this->text($note,2000);
  Database::atomic($this->conn,function()use($id,$version,$note,$actor,$file){
   $r=$this->row($id,$version);if($r['owner_role']!==(Database::row($this->conn,'SELECT role FROM user WHERE id=?',[$actor])['role'])||$r['stage']!=='returned')throw new RuntimeException('รายการไม่ได้อยู่ระหว่างแก้ไข');
   Database::statement($this->conn,"UPDATE operation_requests SET stage='finance',owner_role='finance' WHERE id=?",[$id]);
   $this->event($id,'finance','แก้ไขและส่งใหม่: '.$note,$actor,null,$file);$this->notify($id,'finance','มีรายการแก้ไขส่งกลับมารอโอนเงิน');
  });
 }
 public function revise(int $id,int $version,float $amount,string $note,int $actor): void {
  $this->actor($actor,['plan']);$amount=Database::amount($amount,false);$note=$this->text($note,2000);
  Database::atomic($this->conn,function()use($id,$version,$amount,$note,$actor){
   $r=$this->row($id,$version);if($this->paid($id)>0||(float)$r['accepted_amount']>0&&$r['route']==='procurement')throw new RuntimeException('ตรวจรับหรือจ่ายแล้ว ให้สร้างคำขอเพิ่มเติมแยกแทน');
   $pendingProcurement=$r['route']==='procurement'&&(float)$r['reserved_amount']===0.0;
   $this->reserve($r,$amount,$pendingProcurement);
   Database::statement($this->conn,'UPDATE operation_requests SET amount=?,reserved_amount=?,accepted_amount=? WHERE id=?',[$amount,$pendingProcurement?0:$amount,$r['route']==='direct'?$amount:0,$id]);
   $this->event($id,$r['stage'],'แผนอนุมัติปรับวงเงิน: '.$note,$actor);
  });
 }
 public function cancel(int $id,int $version,string $note,int $actor): void {
  $this->actor($actor,['plan']);$note=$this->text($note,2000);
  Database::atomic($this->conn,function()use($id,$version,$note,$actor){
   $r=$this->row($id,$version);
   if($this->paid($id)>0||(float)$r['accepted_amount']>0&&$r['route']==='procurement')throw new RuntimeException('มีการรับมอบหรือจ่ายแล้ว ไม่สามารถยกเลิกและคืนเงินอัตโนมัติ');
   $this->reserve($r,0);Database::statement($this->conn,"UPDATE operation_requests SET reserved_amount=0,stage='cancelled',owner_role=NULL WHERE id=?",[$id]);$this->event($id,'cancelled',$note,$actor);
  });
 }
 public function projectProgress(int $id,string $status,int $percent,string $note,int $actor): void {
  $this->actor($actor,['plan']);$note=$this->text($note,2000);
  if(!in_array($status,['not_started','in_progress','completed','cancelled'],true)||$percent<0||$percent>100||($status==='completed'&&$percent!==100)||($status==='not_started'&&$percent!==0))throw new InvalidArgumentException('สถานะและเปอร์เซ็นต์ไม่สัมพันธ์กัน');
  Database::atomic($this->conn,function()use($id,$status,$percent,$note,$actor){
   $p=Database::spendingProject($this->conn,$id);
   if(in_array($status,['completed','cancelled'],true)&&Database::row($this->conn,"SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 AND execution_status NOT IN('completed','cancelled') LIMIT 1",[$id]))throw new RuntimeException('โครงการย่อยยังดำเนินการไม่ครบ');
   if(in_array($status,['completed','cancelled'],true)&&(Database::row($this->conn,"SELECT id FROM operation_requests WHERE project_id=? AND stage NOT IN('completed','cancelled') LIMIT 1",[$id])||Database::row($this->conn,"SELECT id FROM transactions WHERE project_id=? AND is_deleted=0 AND status NOT IN('completed','rejected') LIMIT 1",[$id])))throw new RuntimeException('โครงการยังมีงานหรือเงินยืมค้าง');
   Database::statement($this->conn,'UPDATE projects SET execution_status=?,execution_percent=?,execution_note=?,execution_updated_at=NOW() WHERE id=?',[$status,$percent,$note,$id]);
   AuditLog::logAction($this->conn,null,$id,$actor,'ความก้าวหน้าโครงการ '.$status.' '.$percent.'%: '.$note);
  });
 }
 public function note(int $id,int $version,string $note,int $actor,?string $file=null): void {
  $this->actor($actor,['plan','supply','finance']);$note=$this->text($note,2000);
  Database::atomic($this->conn,function()use($id,$version,$note,$actor,$file){
   $r=$this->row($id,$version);$role=Database::row($this->conn,'SELECT role FROM user WHERE id=?',[$actor])['role'];
   if($r['owner_role']!==$role&&$role!=='plan')throw new RuntimeException('รายการอยู่กับฝ่ายอื่น');
   if($r['owner_role']===$role)Database::statement($this->conn,'UPDATE operation_requests SET responsible_user_id=? WHERE id=?',[$actor,$id]);
   $this->event($id,$r['stage'],'ความคืบหน้า/ปัญหา: '.$note,$actor,null,$file);
  });
 }
 public function summary(): array {
  $data=[];$b=new BudgetController($this->conn);
  foreach(['actual','income'] as $scope){
   $p=Database::row($this->conn,"SELECT COALESCE(SUM(allocated_amount),0) allocated,COALESCE(SUM(actual_amount),0) reserved FROM projects WHERE fiscal_year_id=? AND budget_scope=? AND is_deleted=0",[Database::yearId(),$scope]);
   $new=Database::row($this->conn,"SELECT COALESCE(SUM(o.reserved_amount-COALESCE(x.paid,0)),0) outstanding,COALESCE(SUM(COALESCE(x.paid,0)),0) paid FROM operation_requests o JOIN projects p ON p.id=o.project_id LEFT JOIN (SELECT request_id,SUM(amount) paid FROM operation_payments GROUP BY request_id) x ON x.request_id=o.id WHERE o.fiscal_year_id=? AND p.budget_scope=? AND o.stage<>'cancelled'",[Database::yearId(),$scope]);
   $legacy=Database::row($this->conn,"SELECT COALESCE(SUM(CASE WHEN t.is_finance_paid=0 THEN t.budget_reserved_amount ELSE 0 END),0) unpaid,COALESCE(SUM(CASE WHEN t.is_finance_paid=1 THEN CASE WHEN t.transaction_type<>'purchase' AND t.status<>'completed' THEN t.amount ELSE COALESCE(t.actual_amount,t.amount) END ELSE 0 END),0) paid,COALESCE(SUM(CASE WHEN t.is_finance_paid=1 AND t.transaction_type<>'purchase' AND t.status<>'completed' THEN t.amount ELSE 0 END),0) advances FROM transactions t LEFT JOIN projects p ON p.id=t.project_id WHERE t.fiscal_year_id=? AND t.is_deleted=0 AND t.status<>'rejected' AND (p.budget_scope=? OR (p.id IS NULL AND ((?='income' AND t.actual_funding_source_id=2) OR (?='actual' AND t.actual_funding_source_id<>2))))",[Database::yearId(),$scope,$scope,$scope]);
   $data[$scope]=['allocated'=>(float)$p['allocated'],'reserved'=>(float)$p['reserved'],'free'=>round($p['allocated']-$p['reserved'],2),'central'=>$b->getCentralFundSummary(Database::yearId())[$scope]['remaining'],'unpaid'=>round($new['outstanding']+$legacy['unpaid'],2),'paid'=>round($new['paid']+$legacy['paid'],2),'advances'=>(float)$legacy['advances'],'cash'=>$scope==='income'?Database::cashBalance($this->conn,2):round(Database::cashBalance($this->conn,1)+Database::cashBalance($this->conn,3),2)];
  }return $data;
 }
 public function paid(int $id): float{return (float)Database::row($this->conn,'SELECT COALESCE(SUM(amount),0) total FROM operation_payments WHERE request_id=?',[$id])['total'];}
 public function get(int $id): ?array{return $this->listing('', '', '',0,$id)[0]??null;}
 public function listing(string $scope='',string $owner='',string $search='',int $page=0,?int $id=null,string $stage=''): array {
  $sql="SELECT o.*,p.name project_name,p.budget_scope,p.funding_source_id,u.username responsible_name,COALESCE(pay.paid,0) paid_amount,DATEDIFF(CURDATE(),DATE(o.updated_at)) stale_days FROM operation_requests o JOIN projects p ON p.id=o.project_id LEFT JOIN user u ON u.id=o.responsible_user_id LEFT JOIN (SELECT request_id,SUM(amount) paid FROM operation_payments GROUP BY request_id) pay ON pay.request_id=o.id WHERE o.fiscal_year_id=?";$args=[Database::yearId()];
  if($id!==null){$sql.=' AND o.id=?';$args[]=$id;}
  if($stage==='received'){$sql.=" AND o.stage IN('received','documents','sourcing','ordered')";}
  elseif($stage!==''&&isset(self::STAGES[$stage])){$sql.=' AND o.stage=?';$args[]=$stage;}
  if($scope!==''){$sql.=' AND p.budget_scope=?';$args[]=Database::scope($scope);}
  if($owner==='payable'){$sql.=" AND o.stage='finance' AND o.owner_role='finance' AND o.accepted_amount>COALESCE(pay.paid,0)";}elseif($owner!==''){$sql.=' AND o.owner_role=?';$args[]=$owner;}
  if($search!==''){$sql.=' AND (o.title LIKE ? OR p.name LIKE ?)';$args[]='%'.$search.'%';$args[]='%'.$search.'%';}
  return Database::rows($this->conn,$sql.' ORDER BY o.updated_at DESC,o.id DESC LIMIT 100 OFFSET '.max(0,$page)*100,$args);
 }
 public function events(int $id): array{return Database::rows($this->conn,'SELECT e.*,u.username FROM operation_events e JOIN operation_requests o ON o.id=e.request_id JOIN user u ON u.id=e.actor_id WHERE e.request_id=? AND o.fiscal_year_id=? ORDER BY e.id DESC',[$id,Database::yearId()]);}
 public function payments(int $id): array{return Database::rows($this->conn,'SELECT a.*,u.username FROM operation_payments a JOIN operation_requests o ON o.id=a.request_id JOIN user u ON u.id=a.actor_id WHERE a.request_id=? AND o.fiscal_year_id=? ORDER BY a.id',[$id,Database::yearId()]);}
}
