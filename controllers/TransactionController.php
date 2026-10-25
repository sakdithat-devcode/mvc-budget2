<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/Database.php';
require_once __DIR__ . '/../helpers/AuditLog.php';
require_once __DIR__ . '/../helpers/Notification.php';

class TransactionController {
    public const STATUS_PENDING_SUPPLY='pending_supply', STATUS_PENDING_PLAN='pending_plan', STATUS_PENDING_FINANCE='pending_finance', STATUS_COMPLETED='completed';
    public const ASSIGNEE_SUPPLY='supply', ASSIGNEE_PLAN='plan', ASSIGNEE_FINANCE='finance';
    public function __construct(private mysqli $conn) {}
    private function list(string $condition='1=1',array $params=[]): array {
        return Database::rows($this->conn,'SELECT t.*,p.name project_name,u.username creator_name,fs.name funding_source_name FROM transactions t LEFT JOIN projects p ON t.project_id=p.id LEFT JOIN `user` u ON t.created_by=u.id LEFT JOIN funding_sources fs ON t.actual_funding_source_id=fs.id WHERE t.fiscal_year_id=? AND t.is_deleted=0 AND '.$condition.' ORDER BY t.id DESC',[Database::yearId(),...$params]);
    }
    public function getAllTransactions(string $assignee): array { return $this->list('t.current_assignee=?',[$assignee]); }
    public function getTransactionsByAssigneeExcludingType(string $assignee,string $excludedType): array { return $this->list('t.current_assignee=? AND t.transaction_type<>?',[$assignee,$excludedType]); }
    public function getAllTransactionsByType(string $type): array { return $this->list('t.transaction_type=?',[$type]); }
    public function getAllTransactionsByTypes(array $types): array {
        return !$types?[]:$this->list('t.transaction_type IN ('.implode(',',array_fill(0,count($types),'?')).')',$types);
    }
    public function getAllTransactionsForTracking(): array { return $this->list(); }
    public function getTransactionsByProject(int $id): array { return $this->list('t.project_id=?',[$id]); }
    private function transaction(int $id,array $statuses,?array $types=null): array {
        $t=Database::row($this->conn,'SELECT * FROM transactions WHERE id=? AND fiscal_year_id=? AND is_deleted=0 FOR UPDATE',[$id,Database::yearId()]);
        if (!$t || !in_array($t['status'],$statuses,true) || ($types!==null && !in_array($t['transaction_type'],$types,true))) throw new RuntimeException('รายการถูกดำเนินการแล้ว หรือไม่อยู่ในขั้นตอนที่อนุญาต');
        return $t;
    }
    private function validateType(string $type,bool $borrowOnly=false): void {
        $types=$borrowOnly?['borrow','borrow_trip','borrow_project']:['purchase','borrow','borrow_trip','borrow_project'];
        if (!in_array($type,$types,true)) throw new InvalidArgumentException('ประเภทรายการไม่ถูกต้อง');
        if ($type!=='purchase' && Settings::get($this->conn,'allow_borrow','1')!=='1') throw new RuntimeException('ระบบปิดการยืมเงินชั่วคราว');
    }
    private function log(int $id,int $user,string $message,string $role,?string $page=null): void {
        AuditLog::logAction($this->conn,$id,null,$user,$message);
        Notification::send($this->conn,$role,$message,'รายการ #'.$id,$page, null,Database::yearId());
    }
    private function reserve(array $t,int $project,float $amount): int {
        $p=Database::spendingProject($this->conn,$project);
        if ($p['status']!=='active' || !$p['funding_source_id'] || Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 LIMIT 1',[$project])) throw new RuntimeException('กรุณาเลือกโครงการที่ใช้งานและมีแหล่งเงิน โดยกำหนดงบที่โครงการย่อย');
        if ($t['is_finance_paid'] && (int)$t['actual_funding_source_id']!==(int)$p['funding_source_id']) throw new RuntimeException('แหล่งเงินโครงการต้องตรงกับแหล่งเงินที่โอนจ่ายแล้ว');
        $old=(float)$t['budget_reserved_amount'];
        if ($old>0 && (int)$t['project_id']!==$project) throw new RuntimeException('รายการนี้ตัดงบแล้ว ไม่สามารถย้ายโครงการ');
        $new=round((float)$p['actual_amount']+$amount-$old,2);
        if ($new<0 || $new>(float)$p['allocated_amount']) throw new RuntimeException('งบจัดสรรคงเหลือไม่เพียงพอ');
        Database::statement($this->conn,'UPDATE projects SET actual_amount=? WHERE id=?',[$new,$project]);
        Database::statement($this->conn,'UPDATE transactions SET project_id=?,budget_reserved_amount=?,actual_funding_source_id=? WHERE id=?',[$project,$amount,(int)$p['funding_source_id'],(int)$t['id']]);
        return (int)$p['funding_source_id'];
    }
    public function createTransaction(?int $project_id,int $created_by,string $type,float $amount,string $remark,?int $funding_source_id=null): int|bool {
        if($type==='purchase'&&($_SESSION['role']??'')==='supply')throw new RuntimeException('แผนเป็นผู้เริ่มงานจัดซื้อ กรุณาใช้รายการที่แผนส่งมา');
        $this->validateType($type); $amount=Database::amount($amount,false);
        if (trim($remark)==='') throw new InvalidArgumentException('กรุณาระบุชื่อรายการ');
        return Database::atomic($this->conn,function() use($project_id,$created_by,$type,$amount,$remark,$funding_source_id) {
            if ($project_id) Database::spendingProject($this->conn,$project_id);
            Database::statement($this->conn,"INSERT INTO transactions(project_id,created_by,transaction_type,amount,status,current_assignee,remark,actual_funding_source_id,fiscal_year_id) VALUES(?,?,?,?,'pending_plan','plan',?,?,?)",[$project_id,$created_by,$type,$amount,$remark,$funding_source_id,Database::yearId()]);
            $id=$this->conn->insert_id;
            $page=$type==='purchase'?'cut_budget.php':($type==='borrow_trip'?'approve_borrow.php':'clear_borrow.php');
            $this->log($id,$created_by,'สร้างคำขอ: '.$remark,'plan','../../views/plan/'.$page); return $id;
        });
    }
    public function financeCreateDirectBorrow(int $created_by,string $type,float $amount,string $remark,int $funding_source_id,?int $project_id=null): int|bool {
        $this->validateType($type,true); $amount=Database::amount($amount,false);
        if (trim($remark)==='') throw new InvalidArgumentException('กรุณาระบุชื่อรายการ');
        return Database::atomic($this->conn,function() use($created_by,$type,$amount,$remark,$funding_source_id,$project_id) {
            if (!Database::row($this->conn,'SELECT id FROM funding_sources WHERE id=?',[$funding_source_id])) throw new RuntimeException('ไม่พบแหล่งเงิน');
            if ($project_id) {
                $p=Database::spendingProject($this->conn,$project_id);
                if ((int)$p['funding_source_id']!==$funding_source_id) throw new RuntimeException('แหล่งเงินโครงการไม่ตรงกับการจ่ายเงิน');
            }
            if (Database::cashBalance($this->conn,$funding_source_id)<$amount) throw new RuntimeException('เงินคงเหลือของแหล่งเงินไม่เพียงพอ');
            $status=$type==='borrow_trip'?'pending_plan':'pending_supply';
            $role=$type==='borrow_trip'?'plan':'supply';
            Database::statement($this->conn,'INSERT INTO transactions(project_id,created_by,transaction_type,amount,status,current_assignee,remark,actual_funding_source_id,is_finance_paid,fiscal_year_id) VALUES(?,?,?,?,?,?,?,?,1,?)',[$project_id,$created_by,$type,$amount,$status,$role,$remark,$funding_source_id,Database::yearId()]);
            $id=$this->conn->insert_id;
            $page=$role==='plan'?'../../views/plan/approve_borrow.php':'../../views/supply/borrows_clear.php';
            $this->log($id,$created_by,'โอนเงินยืม: '.$remark,$role,$page); return $id;
        });
    }
    public function editTransaction(int $id,float $amount,string $remark,int $user): bool {
        $amount=Database::amount($amount,false);
        if(trim($remark)==='') throw new InvalidArgumentException('กรุณาระบุชื่อรายการ');
        return Database::atomic($this->conn,function() use($id,$amount,$remark,$user) {
            $t=$this->transaction($id,['pending_supply']);
            if ($t['is_finance_paid'] || (float)$t['budget_reserved_amount']>0) throw new RuntimeException('รายการจ่ายเงินหรือตัดงบแล้ว ไม่สามารถแก้ยอดคำขอ');
            Database::statement($this->conn,'UPDATE transactions SET amount=?,remark=? WHERE id=?',[$amount,$remark,$id]);
            AuditLog::logAction($this->conn,$id,null,$user,'แก้ไขคำขอ'); return true;
        });
    }
    private function approve(int $id,?int $project,float $amount,int $user,?array $types): bool {
        $amount=Database::amount($amount,false);
        if (!$project) throw new InvalidArgumentException('กรุณาเลือกโครงการ');
        return Database::atomic($this->conn,function() use($id,$project,$amount,$user,$types) {
            $t=$this->transaction($id,['pending_plan'],$types);
            if ($t['is_finance_paid'] && abs((float)$t['amount']-$amount)>0.001) throw new RuntimeException('ไม่สามารถเปลี่ยนยอดเงินที่โอนจ่ายแล้ว');
            $this->reserve($t,$project,$amount);
            $borrow=$t['transaction_type']!=='purchase';
            $status=$t['is_finance_paid']?($borrow?'pending_supply':'completed'):'pending_finance';
            $role=$status==='completed'?null:($status==='pending_supply'?'supply':'finance');
            Database::statement($this->conn,'UPDATE transactions SET amount=?,actual_amount=?,status=?,current_assignee=?,rejection_reason=NULL WHERE id=?',[$amount,$borrow?null:$amount,$status,$role,$id]);
            $this->log($id,$user,'อนุมัติและตัดงบ', $role??'plan', $role==='supply'?'../../views/supply/borrows_clear.php':'../../views/finance/transfer.php'); return true;
        });
    }
    public function planApproveBorrow(int $transaction_id,?int $project_id,float $amount,int $user_id): bool { return $this->approve($transaction_id,$project_id,$amount,$user_id,['borrow','borrow_trip','borrow_project']); }
    public function planAssignProjectAndCutBudget(int $transaction_id,?int $project_id,float $amount,int $user_id): bool { return $this->approve($transaction_id,$project_id,$amount,$user_id,null); }
    public function planCutBudgetAndSendToFinance(int $id,int $user): bool {
        $t=Database::row($this->conn,'SELECT project_id,amount,actual_amount FROM transactions WHERE id=? AND fiscal_year_id=?',[$id,Database::yearId()]);
        if (!$t) throw new RuntimeException('ไม่พบรายการ');
        return $this->approve($id,$t['project_id'],(float)($t['actual_amount']??$t['amount']),$user,null);
    }
    public function financeTransferMoneyAndComplete(int $id,int $user,?int $funding_source_id=null): bool {
        return Database::atomic($this->conn,function() use($id,$user,$funding_source_id) {
            $t=$this->transaction($id,['pending_finance']);
            if ($t['is_finance_paid']) throw new RuntimeException('รายการนี้โอนเงินแล้ว');
            $source=$funding_source_id??(int)$t['actual_funding_source_id'];
            if (!$source || $source!==(int)$t['actual_funding_source_id']) throw new RuntimeException('แหล่งเงินต้องตรงกับที่แผนอนุมัติ');
            $borrow=$t['transaction_type']!=='purchase';
            $amount=(float)($borrow?$t['amount']:($t['actual_amount']??$t['amount']));
            if (Database::cashBalance($this->conn,$source)<$amount) throw new RuntimeException('เงินคงเหลือของแหล่งเงินไม่เพียงพอ');
            Database::statement($this->conn,'UPDATE transactions SET is_finance_paid=1,status=?,current_assignee=? WHERE id=?',[$borrow?'pending_supply':'completed',$borrow?'supply':null,$id]);
            $this->log($id,$user,'โอนเงินเรียบร้อยแล้ว',$borrow?'supply':'plan',$borrow?'../../views/supply/borrows_clear.php':'../../views/shared/tracking.php'); return true;
        });
    }
    public function supplyCompleteAndSendToPlan(int $id,float $actual_amount,int $user,bool $is_clearing=false): bool {
        $actual_amount=Database::amount($actual_amount);
        return Database::atomic($this->conn,function() use($id,$actual_amount,$user,$is_clearing) {
            $t=$this->transaction($id,['pending_supply']);
            $borrow=$t['transaction_type']!=='purchase';
            if ($is_clearing!==$borrow || ($borrow && !$t['is_finance_paid'])) throw new RuntimeException('ประเภทรายการหรือสถานะจ่ายเงินไม่ถูกต้อง');
            if ($borrow && $actual_amount>(float)$t['amount']) throw new RuntimeException('ยอดใช้จริงต้องไม่เกินเงินยืม กรุณาทำรายการเบิกเพิ่มแยกต่างหาก');
            Database::statement($this->conn,"UPDATE transactions SET actual_amount=?,status=?,current_assignee='plan' WHERE id=?",[$actual_amount,$borrow?'pending_plan_clear':'pending_plan',$id]);
            $this->log($id,$user,'พัสดุบันทึกยอดใช้จริง','plan',$borrow?'../../views/plan/clear_borrow.php':'../../views/plan/cut_budget.php'); return true;
        });
    }
    public function planClearBorrow(int $id,int $user,?int $project_id=null): bool {
        return Database::atomic($this->conn,function() use($id,$user,$project_id) {
            // pending_plan เป็นคำขอยืมที่ยังไม่จ่าย ต้องอนุมัติก่อน ไม่ปิดรายการทันที
            $t=$this->transaction($id,['pending_plan','pending_plan_clear'],['borrow','borrow_trip','borrow_project']);
            $project=$project_id??$t['project_id'];
            if (!$project) throw new RuntimeException('กรุณาเลือกโครงการ');
            if ($t['status']==='pending_plan') {
                if ($t['is_finance_paid']) throw new RuntimeException('กรุณาให้พัสดุบันทึกยอดใช้จริงก่อนเคลียร์');
                $this->reserve($t,(int)$project,(float)$t['amount']);
                Database::statement($this->conn,"UPDATE transactions SET status='pending_finance',current_assignee='finance' WHERE id=?",[$id]);
                $this->log($id,$user,'อนุมัติเงินยืม','finance','../../views/finance/transfer.php'); return true;
            }
            if (!$t['is_finance_paid'] || $t['actual_amount']===null) throw new RuntimeException('รายการยังไม่พร้อมเคลียร์เงินยืม');
            $spent=Database::amount($t['actual_amount']);
            if ($spent>(float)$t['amount']) throw new RuntimeException('ยอดใช้จริงเกินเงินยืม');
            $this->reserve($t,(int)$project,$spent);
            Database::statement($this->conn,"UPDATE transactions SET status='completed',current_assignee=NULL WHERE id=?",[$id]);
            $this->log($id,$user,'เคลียร์เงินยืม คืนเงินทอน '.number_format((float)$t['amount']-$spent,2).' บาท','finance','../../views/finance/receipts.php'); return true;
        });
    }
    public function rejectTransaction(int $id,string $reason,int $user,string $role): bool {
        if (!in_array($role,['plan','finance'],true) || trim($reason)==='') throw new InvalidArgumentException('กรุณาระบุเหตุผลและสิทธิ์ที่ถูกต้อง');
        return Database::atomic($this->conn,function() use($id,$reason,$user,$role) {
            $t=$this->transaction($id,$role==='finance'?['pending_finance']:['pending_plan','pending_plan_clear']);
            // คืนการแก้บิลที่จ่ายแล้วไปพัสดุ โดยไม่คืนเงินที่โอนไปแล้ว
            if (!$t['is_finance_paid'] && (float)$t['budget_reserved_amount']>0 && $t['project_id']) {
                $p=Database::spendingProject($this->conn,(int)$t['project_id']);
                if ((float)$p['actual_amount']<(float)$t['budget_reserved_amount']) throw new RuntimeException('ยอดตัดงบไม่สอดคล้อง กรุณาตรวจประวัติ');
                Database::statement($this->conn,'UPDATE projects SET actual_amount=actual_amount-? WHERE id=?',[(float)$t['budget_reserved_amount'],(int)$t['project_id']]);
                Database::statement($this->conn,'UPDATE transactions SET budget_reserved_amount=0 WHERE id=?',[$id]);
            }
            $next=(!$t['is_finance_paid'] && $t['transaction_type']!=='purchase')?'plan':'supply';
            Database::statement($this->conn,'UPDATE transactions SET status=?,current_assignee=?,rejection_reason=? WHERE id=?',[$next==='plan'?'pending_plan':'pending_supply',$next,$reason,$id]);
            $this->log($id,$user,'ส่งรายการกลับ: '.$reason,$next,$next==='supply'?'../../views/supply/borrows_clear.php':'../../views/plan/approve_borrow.php'); return true;
        });
    }
}