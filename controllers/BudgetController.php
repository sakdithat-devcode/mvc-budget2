<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/Database.php';
require_once __DIR__ . '/../helpers/AuditLog.php';

class BudgetController {
    public function __construct(private mysqli $conn) {}
    public function getAllProjects(?string $status = null): array {
        $sql = 'SELECT p.*, bc.name category_name, fs.name funding_source_name FROM projects p LEFT JOIN budget_categories bc ON bc.id=p.category_id LEFT JOIN funding_sources fs ON fs.id=p.funding_source_id WHERE p.is_deleted=0 AND p.fiscal_year_id=?';
        $params = [Database::yearId()];
        if ($status !== null) { $sql .= ' AND p.status=?'; $params[]=$status; }
        return Database::rows($this->conn, $sql . ' ORDER BY p.parent_id,p.name,p.id', $params);
    }
    public function getProjectHierarchy(?string $status = null): array {
        $parents=[]; $children=[];
        foreach ($this->getAllProjects($status) as $p) {
            if ($p['parent_id']) $children[$p['parent_id']][]=$p;
            else { $p['sub_projects']=[]; $parents[$p['id']]=$p; }
        }
        foreach ($children as $id=>$subs) {
            if (!isset($parents[$id])) continue;
            $parents[$id]['sub_projects']=$subs;
            foreach (['estimated_amount','allocated_amount','actual_amount'] as $field) {
                $parents[$id][$field]=array_sum(array_column($subs,$field));
            }
        }
        return $parents;
    }
    public function getAllCategories(): array {
        return Database::rows($this->conn,'SELECT * FROM budget_categories WHERE is_deleted=0 ORDER BY sort_order,id');
    }
    public function getFundingSources(): array {
        return Database::rows($this->conn,'SELECT * FROM funding_sources ORDER BY id');
    }
    public function addCategory(string $name,string $icon='bi-folder'): bool {
        if (trim($name)==='' || mb_strlen($name)>255 || !preg_match('/^bi-[a-z0-9-]+$/D',$icon)) throw new InvalidArgumentException('ชื่อหรือไอคอนหมวดหมู่ไม่ถูกต้อง');
        return Database::atomic($this->conn,function() use($name,$icon) {
            Database::statement($this->conn,'INSERT INTO budget_categories(name,icon,sort_order) SELECT ?,?,COALESCE(MAX(sort_order),0)+1 FROM budget_categories',[$name,$icon]); return true;
        });
    }
    public function deleteCategory(int $id): bool {
        return Database::atomic($this->conn,function() use($id) {
            if (Database::row($this->conn,'SELECT id FROM projects WHERE category_id=? AND is_deleted=0 LIMIT 1',[$id])) return false;
            return Database::statement($this->conn,'UPDATE budget_categories SET is_deleted=1 WHERE id=? AND is_deleted=0',[$id])->affected_rows===1;
        });
    }
    public function getProjectsByCategory(int $id): array {
        return array_values(array_filter($this->getAllProjects('active'),fn($p)=>(int)$p['category_id']===$id));
    }
    public function getCentralFundSummary(int $year,?int $source=null): array {
        $sql='SELECT amount_type,transaction_type,SUM(amount) total FROM central_fund_transactions WHERE fiscal_year_id=?'; $params=[$year];
        if ($source!==null) { $sql.=' AND funding_source_id=?'; $params[]=$source; }
        $summary=['estimated'=>['added'=>0,'allocated'=>0,'remaining'=>0],'actual'=>['added'=>0,'allocated'=>0,'remaining'=>0]];
        foreach(Database::rows($this->conn,$sql.' GROUP BY amount_type,transaction_type',$params) as $r) {
            $key=$r['transaction_type']==='allocate'?'allocated':'added';
            $summary[$r['amount_type']][$key]+=(float)$r['total'];
        }
        foreach($summary as &$s) $s['remaining']=round($s['added']-$s['allocated'],2);
        return $summary;
    }
    private function ledger(int $source,string $kind,string $type,float $amount,string $description,?int $project,int $user): void {
        if ($amount<=0) return;
        Database::statement($this->conn,'INSERT INTO central_fund_transactions(fiscal_year_id,funding_source_id,amount_type,transaction_type,amount,description,project_id,created_by) VALUES(?,?,?,?,?,?,?,?)',[Database::yearId(),$source,$kind,$type,$amount,mb_substr($description,0,255),$project,$user]);
    }
    public function addCentralFundTransaction(int $year,?int $source,string $kind,string $type,float $amount,string $description,?int $project,int $user): bool {
        if ($year!==Database::yearId() || !$source || !in_array($kind,['estimated','actual'],true) || $type!=='add' || $project!==null || trim($description)==='') throw new InvalidArgumentException('ข้อมูลกองกลางไม่ถูกต้อง');
        $amount=Database::amount($amount,false);
        return Database::atomic($this->conn,function() use($source,$kind,$type,$amount,$description,$user) {
            $this->ledger($source,$kind,$type,$amount,$description,null,$user);
            AuditLog::logAction($this->conn,null,null,$user,'เพิ่มเงินกองกลาง: '.$description); return true;
        });
    }
    public function deleteCentralFundTransaction(int $id,int $user): bool {
        return Database::atomic($this->conn,function() use($id,$user) {
            $r=Database::row($this->conn,'SELECT * FROM central_fund_transactions WHERE id=? AND fiscal_year_id=? FOR UPDATE',[$id,Database::yearId()]);
            // รายการจัดสรรและคืนเป็นบัญชีคู่ของโครงการ ต้องแก้ผ่านโครงการ
            if (!$r || $r['transaction_type']!=='add' || $r['project_id']) return false;
            $s=$this->getCentralFundSummary(Database::yearId(),(int)$r['funding_source_id']);
            if ($s[$r['amount_type']]['remaining']<(float)$r['amount']) throw new RuntimeException('เงินรายการนี้ถูกจัดสรรแล้ว ไม่สามารถลบได้');
            Database::statement($this->conn,'DELETE FROM central_fund_transactions WHERE id=?',[$id]);
            AuditLog::logAction($this->conn,null,null,$user,'ลบเงินกองกลาง #'.$id.' จำนวน '.$r['amount'].' : '.$r['description']); return true;
        });
    }
    private function validateProject(int $category,string $name,float $estimated,float $allocated,?int $parent,?int $id,?string $start,?string $end,?int $source): void {
        Database::amount($estimated); Database::amount($allocated);
        if (trim($name)==='' || mb_strlen($name)>255 || !Database::row($this->conn,'SELECT id FROM budget_categories WHERE id=? AND is_deleted=0',[$category])) throw new InvalidArgumentException('ชื่อโครงการหรือหมวดหมู่ไม่ถูกต้อง');
        Database::date($start); Database::date($end);
        if ($start && $end && $end<$start) throw new InvalidArgumentException('วันที่สิ้นสุดต้องไม่ก่อนวันที่เริ่มต้น');
        if ($parent) {
            $p=Database::project($this->conn,$parent);
            if ((int)$p['category_id']!==$category || (int)$p['funding_source_id']!==(int)$source) throw new InvalidArgumentException('โครงการย่อยต้องอยู่หมวดหมู่และแหล่งเงินเดียวกับโครงการแม่');
            if ($parent===$id || $p['parent_id'] || $p['status']!=='active') throw new InvalidArgumentException('โครงการแม่ไม่ถูกต้อง รองรับโครงการย่อย 1 ระดับ');
            if ((float)$p['estimated_amount']>0 || (float)$p['allocated_amount']>0 || (float)$p['actual_amount']>0) throw new InvalidArgumentException('โครงการแม่ต้องไม่มีงบของตนเอง กรุณาคืนงบของโครงการแม่ก่อนเพิ่มโครงการย่อย');
        }
        if ($id && Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 AND (category_id<>? OR NOT(funding_source_id <=> ?)) LIMIT 1',[$id,$category,$source])) throw new InvalidArgumentException('หมวดหมู่และแหล่งเงินของโครงการแม่ต้องตรงกับโครงการย่อย');
        if ($id && Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 LIMIT 1',[$id]) && ($parent || $estimated>0 || $allocated>0)) throw new InvalidArgumentException('โครงการแม่รวมยอดจากโครงการย่อย ไม่สามารถตั้งงบซ้ำได้');
    }
    private function adjustLedger(array $old,int $source,float $estimated,float $allocated,int $user): void {
        $oldSource=(int)($old['funding_source_id']??0);
        foreach(['estimated'=>$estimated,'actual'=>$allocated] as $kind=>$new) {
            $field=$kind==='estimated'?'estimated_amount':'allocated_amount'; $previous=(float)($old[$field]??0);
            $difference=round($new-($oldSource===$source?$previous:0),2);
            if ($source && $difference>0) {
                $s=$this->getCentralFundSummary(Database::yearId(),$source);
                if ($s[$kind]['remaining']+0.001<$difference) throw new RuntimeException('ยอดเงินกองกลางคงเหลือไม่เพียงพอ');
            }
            if ($oldSource && $oldSource!==$source) $this->ledger($oldSource,$kind,'return',$previous,'ย้ายแหล่งเงิน: '.$old['name'],(int)$old['id'],$user);
            if ($source && $difference!=0) $this->ledger($source,$kind,$difference>0?'allocate':'return',abs($difference),'ปรับงบโครงการ: '.$old['name'],(int)$old['id'],$user);
        }
    }
    public function addProject(int $category_id,string $name,float $estimated_amount,float $allocated_amount,int $created_by,?int $funding_source_id=null,?string $other_funding_source=null,?int $parent_id=null,?string $start_date=null,?string $end_date=null,?string $attachment_file=null): int|false {
        return Database::atomic($this->conn,function() use($category_id,$name,$estimated_amount,$allocated_amount,$created_by,$funding_source_id,$other_funding_source,$parent_id,$start_date,$end_date,$attachment_file) {
            $this->validateProject($category_id,$name,$estimated_amount,$allocated_amount,$parent_id,null,$start_date,$end_date,$funding_source_id);
            Database::statement($this->conn,'INSERT INTO projects(category_id,name,estimated_amount,allocated_amount,funding_source_id,other_funding_source,fiscal_year_id,parent_id,start_date,end_date,attachment_file) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$category_id,$name,$estimated_amount,$allocated_amount,$funding_source_id,$other_funding_source,Database::yearId(),$parent_id,$start_date,$end_date,$attachment_file]);
            $id=$this->conn->insert_id;
            $this->adjustLedger(['id'=>$id,'name'=>$name],(int)$funding_source_id,$estimated_amount,$allocated_amount,$created_by);
            $period=Database::row($this->conn,"SELECT id FROM budget_periods WHERE status='active' ORDER BY order_num,id LIMIT 1");
            if ($period) Database::statement($this->conn,'INSERT INTO project_installments(project_id,period_id,amount) VALUES(?,?,?)',[$id,(int)$period['id'],$estimated_amount]);
            AuditLog::logAction($this->conn,null,$id,$created_by,'เพิ่มโครงการ: '.$name); return $id;
        });
    }
    public function editProject(int $project_id,int $category_id,string $name,float $estimated_amount,float $allocated_amount,int $updated_by,?int $funding_source_id=null,?string $other_funding_source=null,?int $parent_id=null,?string $start_date=null,?string $end_date=null,?string $attachment_file=null): bool {
        return Database::atomic($this->conn,function() use($project_id,$category_id,$name,$estimated_amount,$allocated_amount,$updated_by,$funding_source_id,$other_funding_source,$parent_id,$start_date,$end_date,$attachment_file) {
            $p=Database::project($this->conn,$project_id);
            $this->validateProject($category_id,$name,$estimated_amount,$allocated_amount,$parent_id,$project_id,$start_date,$end_date,$funding_source_id);
            if ($allocated_amount<(float)$p['actual_amount']) throw new RuntimeException('งบจัดสรรต้องไม่น้อยกว่ายอดที่ตัดงบแล้ว');
            if ($funding_source_id!=$p['funding_source_id'] && Database::row($this->conn,'SELECT id FROM transactions WHERE project_id=? AND is_deleted=0 LIMIT 1',[$project_id])) throw new RuntimeException('โครงการมีรายการแล้ว ไม่สามารถเปลี่ยนแหล่งเงินได้');
            $this->adjustLedger($p,(int)$funding_source_id,$estimated_amount,$allocated_amount,$updated_by);
            Database::statement($this->conn,'UPDATE projects SET category_id=?,name=?,estimated_amount=?,allocated_amount=?,funding_source_id=?,other_funding_source=?,parent_id=?,start_date=?,end_date=?,attachment_file=? WHERE id=?',[$category_id,$name,$estimated_amount,$allocated_amount,$funding_source_id,$other_funding_source,$parent_id,$start_date,$end_date,$attachment_file??$p['attachment_file'],$project_id]);
            $this->ensureCashSolvent();
            $this->syncInstallmentTotal($project_id,$estimated_amount);
            AuditLog::logAction($this->conn,null,$project_id,$updated_by,'แก้ไขโครงการ: '.$name); return true;
        });
    }
    private function ensureCashSolvent(): void {
        if (Database::cashBalance($this->conn,1)<0) throw new RuntimeException('ยอดคืนหรือการเปลี่ยนงบกระทบเงินที่โอนจ่ายแล้ว กรุณาเคลียร์เงินยืมก่อน');
    }
    private function syncInstallmentTotal(int $project,float $estimated): void {
        $rows=Database::rows($this->conn,'SELECT id,amount FROM project_installments WHERE project_id=? ORDER BY id',[$project]);
        $sum=array_sum(array_column($rows,'amount')); $diff=round($estimated-$sum,2);
        if (abs($diff)<0.001) return;
        if (!$rows) {
            $period=$this->getActivePeriods()[0]??null;
            if ($period) Database::statement($this->conn,'INSERT INTO project_installments(project_id,period_id,amount) VALUES(?,?,?)',[$project,(int)$period['id'],$estimated]);
            return;
        }
        if ($diff>0) Database::statement($this->conn,'UPDATE project_installments SET amount=amount+? WHERE id=?',[$diff,(int)$rows[0]['id']]);
        else {
            $remaining=-$diff;
            foreach(array_reverse($rows) as $row) {
                $cut=min($remaining,(float)$row['amount']);
                Database::statement($this->conn,'UPDATE project_installments SET amount=amount-? WHERE id=?',[$cut,(int)$row['id']]);
                $remaining=round($remaining-$cut,2); if ($remaining<=0) break;
            }
        }
    }
    public function deleteProject(int $id,int $user): bool {
        return Database::atomic($this->conn,function() use($id,$user) {
            $p=Database::project($this->conn,$id);
            if ((float)$p['actual_amount']>0 || Database::row($this->conn,'SELECT id FROM transactions WHERE project_id=? AND is_deleted=0 LIMIT 1',[$id]) || Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 LIMIT 1',[$id])) return false;
            $this->adjustLedger($p,(int)$p['funding_source_id'],0,0,$user);
            Database::statement($this->conn,'UPDATE projects SET is_deleted=1 WHERE id=?',[$id]);
            $this->ensureCashSolvent();
            AuditLog::logAction($this->conn,null,$id,$user,'ลบโครงการ: '.$p['name']); return true;
        });
    }
    public function assignProjectFundingSource(int $id,int $source,int $user): array {
        try {
            Database::atomic($this->conn,function() use($id,$source,$user) {
                $p=Database::project($this->conn,$id);
                if ($p['funding_source_id']) throw new RuntimeException('โครงการมีแหล่งเงินแล้ว');
                $this->adjustLedger($p,$source,(float)$p['estimated_amount'],(float)$p['allocated_amount'],$user);
                Database::statement($this->conn,'UPDATE projects SET funding_source_id=? WHERE id=?',[$source,$id]);
                AuditLog::logAction($this->conn,null,$id,$user,'ผูกแหล่งเงินโครงการ');
            });
            return ['success'=>true,'message'=>'ผูกแหล่งเงินเรียบร้อยแล้ว'];
        } catch (RuntimeException $e) { return ['success'=>false,'message'=>$e->getMessage()]; }
    }
    public function returnBudget(int $id,float $estimated,float $allocated,string $reason,int $user): bool {
        Database::amount($estimated); Database::amount($allocated);
        if ($estimated<=0 && $allocated<=0) throw new InvalidArgumentException('กรุณาระบุยอดคืนงบ');
        return Database::atomic($this->conn,function() use($id,$estimated,$allocated,$reason,$user) {
            $p=Database::project($this->conn,$id);
            $newEst=round($p['estimated_amount']-$estimated,2); $newAlloc=round($p['allocated_amount']-$allocated,2);
            if ($newEst<0 || $newAlloc<(float)$p['actual_amount']) throw new RuntimeException('ยอดคืนเกินงบคงเหลือ');
            $this->adjustLedger($p,(int)$p['funding_source_id'],$newEst,$newAlloc,$user);
            Database::statement($this->conn,'UPDATE projects SET estimated_amount=?,allocated_amount=? WHERE id=?',[$newEst,$newAlloc,$id]);
            $this->ensureCashSolvent();
            $this->syncInstallmentTotal($id,$newEst);
            AuditLog::logAction($this->conn,null,$id,$user,'คืนงบประมาณ: '.$reason); return true;
        });
    }
    public function getProjectDetail(int $id): ?array {
        return Database::row($this->conn,'SELECT p.*,bc.name category_name,fs.name funding_source_name FROM projects p LEFT JOIN budget_categories bc ON bc.id=p.category_id LEFT JOIN funding_sources fs ON fs.id=p.funding_source_id WHERE p.id=? AND p.fiscal_year_id=? AND p.is_deleted=0',[$id,Database::yearId()]);
    }
    public function getActivePeriods(): array { return Database::rows($this->conn,"SELECT * FROM budget_periods WHERE status='active' ORDER BY order_num,id"); }
    public function addPeriod(string $name): bool {
        if (trim($name)==='' || mb_strlen($name)>255) throw new InvalidArgumentException('ชื่องวดไม่ถูกต้อง');
        return Database::atomic($this->conn,function() use($name) { Database::statement($this->conn,'INSERT INTO budget_periods(name,order_num) SELECT ?,COALESCE(MAX(order_num),0)+1 FROM budget_periods',[$name]); return true; });
    }
    public function deletePeriod(int $id): bool {
        return Database::atomic($this->conn,function() use($id) {
            if (Database::row($this->conn,'SELECT id FROM project_installments WHERE period_id=? AND (amount>0 OR actual_amount>0) LIMIT 1',[$id])) throw new RuntimeException('งวดนี้มีงบประมาณอยู่ กรุณาย้ายยอดก่อนปิดงวด');
            return Database::statement($this->conn,"UPDATE budget_periods SET status='inactive' WHERE id=? AND status='active'",[$id])->affected_rows===1;
        });
    }
    public function getInstallmentMatrix(): array {
        $rows=Database::rows($this->conn,"SELECT p.id project_id,p.name project_name,p.category_id,bc.name category_name,pi.period_id,pi.amount,pi.actual_amount FROM projects p JOIN budget_categories bc ON bc.id=p.category_id LEFT JOIN project_installments pi ON pi.project_id=p.id WHERE p.fiscal_year_id=? AND p.is_deleted=0 AND p.status='active' ORDER BY bc.sort_order,bc.id,p.id",[Database::yearId()]);
        $matrix=[];
        foreach($rows as $r) {
            $c=$r['category_id'];$p=$r['project_id'];
            $matrix[$c]['category_name']=$r['category_name'];
            $matrix[$c]['projects'][$p]['project_name']=$r['project_name'];
            $matrix[$c]['projects'][$p]['installments']??=[];
            if ($r['period_id']) $matrix[$c]['projects'][$p]['installments'][$r['period_id']]=['amount'=>$r['amount'],'actual_amount'=>$r['actual_amount']];
        }
        return $matrix;
    }
    public function saveInstallmentMatrix(array $data,int $user): bool {
        return Database::atomic($this->conn,function() use($data,$user) {
            foreach($data as $project=>$periods) {
                $p=Database::project($this->conn,(int)$project);
                if (!is_array($periods)) throw new InvalidArgumentException('ข้อมูลงวดไม่ถูกต้อง');
                foreach($periods as $period=>$amount) {
                    if (!Database::row($this->conn,"SELECT id FROM budget_periods WHERE id=? AND status='active'",[(int)$period])) throw new RuntimeException('ไม่พบงวดที่ใช้งาน');
                    $amount=Database::amount($amount===''?0:$amount);
                    if ($amount>0 && Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 LIMIT 1',[(int)$project])) throw new RuntimeException('กำหนดงบที่โครงการย่อยเท่านั้น');
                    Database::statement($this->conn,'INSERT INTO project_installments(project_id,period_id,amount) VALUES(?,?,?) ON DUPLICATE KEY UPDATE amount=VALUES(amount)',[(int)$project,(int)$period,$amount]);
                }
                // รวมทุกงวด รวมงวดที่ไม่ได้ส่งมาในการ autosave
                $total=(float)Database::row($this->conn,'SELECT COALESCE(SUM(amount),0) total FROM project_installments WHERE project_id=?',[(int)$project])['total'];
                $this->adjustLedger($p,(int)$p['funding_source_id'],$total,(float)$p['allocated_amount'],$user);
                Database::statement($this->conn,'UPDATE projects SET estimated_amount=? WHERE id=?',[$total,(int)$project]);
            }
            AuditLog::logAction($this->conn,null,null,$user,'บันทึกงบประมาณรายงวด'); return true;
        });
    }
    public function savePeriodInstallments(int $period_id,array $data,int $user): bool {
        $matrix=[];foreach($data as $project=>$amount) $matrix[$project]=[$period_id=>$amount];
        return $this->saveInstallmentMatrix($matrix,$user);
    }
    public function getDashboardSummary(): array {
        $projects=$this->getAllProjects(); $parents=array_column(array_filter($projects,fn($p)=>$p['parent_id']), 'parent_id');
        $leaves=array_filter($projects,fn($p)=>!in_array($p['id'],$parents));
        $categories=[];$funding=[];
        foreach($this->getAllCategories() as $c) $categories[$c['id']]=['id'=>$c['id'],'name'=>$c['name'],'total_estimated'=>0,'total_actual'=>0];
        foreach($this->getFundingSources() as $f) $funding[$f['id']]=['name'=>$f['name'],'total_estimated'=>0,'total_actual'=>0];
        foreach($leaves as $p) {
            if(isset($categories[$p['category_id']])) { $categories[$p['category_id']]['total_estimated']+=(float)$p['estimated_amount']; $categories[$p['category_id']]['total_actual']+=(float)$p['actual_amount']; }
            if(isset($funding[$p['funding_source_id']])) { $funding[$p['funding_source_id']]['total_estimated']+=(float)$p['estimated_amount']; $funding[$p['funding_source_id']]['total_actual']+=(float)$p['actual_amount']; }
        }
        usort($leaves,fn($a,$b)=>(float)$b['actual_amount']<=>(float)$a['actual_amount']);
        return ['categories'=>array_values($categories),'funding_sources'=>array_values($funding),'top_projects'=>array_slice($leaves,0,5)];
    }
    public function getPendingFundsSummary(): array {
        $summary=['total_pending'=>0,'pending_supply'=>0,'pending_plan'=>0,'pending_plan_clear'=>0,'pending_finance'=>0];
        foreach(Database::rows($this->conn,"SELECT status,SUM(COALESCE(actual_amount,amount)) total FROM transactions WHERE fiscal_year_id=? AND is_deleted=0 AND status NOT IN('completed','rejected') GROUP BY status",[Database::yearId()]) as $r) {
            $summary[$r['status']]=(float)$r['total'];$summary['total_pending']+=(float)$r['total'];
        }
        return $summary;
    }
    public function cutBudget(int $id,int $user): bool {
        return Database::atomic($this->conn,function() use($id,$user) {
            Database::project($this->conn,$id);
            if (Database::row($this->conn,"SELECT id FROM transactions WHERE project_id=? AND is_deleted=0 AND status NOT IN('completed','rejected') LIMIT 1",[$id])) throw new RuntimeException('โครงการยังมีรายการค้าง');
            Database::statement($this->conn,"UPDATE projects SET status='inactive' WHERE id=?",[$id]);
            AuditLog::logAction($this->conn,null,$id,$user,'ปิดโครงการ'); return true;
        });
    }
    public function adjustBudget(int $id,float $amount,string $type,int $user): bool {
        Database::amount($amount,false);
        if(!in_array($type,['increase','decrease'],true)) throw new InvalidArgumentException('ประเภทการปรับงบไม่ถูกต้อง');
        $p=Database::project($this->conn,$id,false);
        return $this->editProject($id,(int)$p['category_id'],$p['name'],round($p['estimated_amount']+($type==='increase'?$amount:-$amount),2),(float)$p['allocated_amount'],$user,$p['funding_source_id'],$p['other_funding_source'],$p['parent_id'],$p['start_date'],$p['end_date']);
    }
    public function updateActualAmount(int $id,float $amount,int $user): bool {
        throw new RuntimeException('กรุณาบันทึกค่าใช้จ่ายผ่านรายการเบิกจ่าย เพื่อให้ประวัติและยอดเงินตรงกัน');
    }
}