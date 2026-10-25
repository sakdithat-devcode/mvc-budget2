<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../helpers/Database.php';
require_once __DIR__.'/../helpers/AuditLog.php';

class BudgetController {
    public function __construct(private mysqli $conn) {}
    private function scope(string $scope): string { return Database::scope($scope); }
    private function field(string $scope): string { return $this->scope($scope)==='estimated'?'estimated_amount':'allocated_amount'; }
    public function getAllProjects(?string $status=null,string $scope='actual'): array {
        $sql='SELECT p.*,c.name category_name,f.name funding_source_name FROM projects p JOIN budget_categories c ON c.id=p.category_id LEFT JOIN funding_sources f ON f.id=p.funding_source_id WHERE p.is_deleted=0 AND p.fiscal_year_id=? AND p.budget_scope=?';
        $params=[Database::yearId(),$this->scope($scope)];
        if($status!==null){$sql.=' AND p.status=?';$params[]=$status;}
        return Database::rows($this->conn,$sql.' ORDER BY p.parent_id,p.name,p.id',$params);
    }
    public function getProjectHierarchy(?string $status=null,string $scope='actual'): array {
        $parents=[];$children=[];
        foreach($this->getAllProjects($status,$scope) as $p) {
            if($p['parent_id'])$children[$p['parent_id']][]=$p;
            else {$p['sub_projects']=[];$parents[$p['id']]=$p;}
        }
        foreach($children as $id=>$subs) if(isset($parents[$id])){
            $parents[$id]['sub_projects']=$subs;
            foreach(['estimated_amount','allocated_amount','actual_amount'] as $field)$parents[$id][$field]=array_sum(array_column($subs,$field));
        }
        return $parents;
    }
    public function getAllCategories(string $scope='actual'): array {
        return Database::rows($this->conn,'SELECT * FROM budget_categories WHERE is_deleted=0 AND budget_scope=? ORDER BY sort_order,id',[$this->scope($scope)]);
    }
    public function getSpendingProjects(): array {return [...$this->getAllProjects('active','actual'),...$this->getAllProjects('active','income')];}
    public function getFundingSources(): array { return Database::rows($this->conn,'SELECT * FROM funding_sources ORDER BY id'); }
    public function addCategory(string $name,string $icon='bi-folder',string $scope='actual'): bool {
        $this->scope($scope);
        if(trim($name)===''||mb_strlen($name)>255||!preg_match('/^bi-[a-z0-9-]+$/D',$icon))throw new InvalidArgumentException('ชื่อหรือไอคอนหมวดหมู่ไม่ถูกต้อง');
        return Database::atomic($this->conn,function()use($name,$icon,$scope){
            Database::statement($this->conn,'INSERT INTO budget_categories(name,icon,sort_order,budget_scope) SELECT ?,?,COALESCE(MAX(sort_order),0)+1,? FROM budget_categories WHERE budget_scope=?',[$name,$icon,$scope,$scope]);return true;
        });
    }
    public function deleteCategory(int $id,string $scope='actual'): bool {
        return Database::atomic($this->conn,function()use($id,$scope){
            if(!Database::row($this->conn,'SELECT id FROM budget_categories WHERE id=? AND budget_scope=? AND is_deleted=0',[$id,$this->scope($scope)]))throw new RuntimeException('ไม่พบหมวดหมู่ในชุดงบที่เลือก');
            if(Database::row($this->conn,'SELECT id FROM projects WHERE category_id=? AND is_deleted=0 LIMIT 1',[$id]))return false;
            return Database::statement($this->conn,'UPDATE budget_categories SET is_deleted=1 WHERE id=?',[$id])->affected_rows===1;
        });
    }
    public function moveCategory(int $id,string $direction,string $scope): bool {
        if(!in_array($direction,['up','down'],true))throw new InvalidArgumentException('ทิศทางไม่ถูกต้อง');
        return Database::atomic($this->conn,function()use($id,$direction,$scope){
            $ids=array_map('intval',array_column(Database::rows($this->conn,'SELECT id FROM budget_categories WHERE budget_scope=? AND is_deleted=0 ORDER BY sort_order,id FOR UPDATE',[$this->scope($scope)]),'id'));
            $index=array_search($id,$ids,true);
            if($index===false)throw new RuntimeException('ไม่พบหมวดหมู่ในชุดงบที่เลือก');
            $other=$index+($direction==='up'?-1:1);
            if(isset($ids[$other])){[$ids[$index],$ids[$other]]=[$ids[$other],$ids[$index]];foreach($ids as $i=>$category)Database::statement($this->conn,'UPDATE budget_categories SET sort_order=? WHERE id=?',[$i+1,$category]);}
            return true;
        });
    }
    public function getProjectsByCategory(int $id,string $scope='actual'): array {
        return array_values(array_filter($this->getAllProjects('active',$scope),fn($p)=>(int)$p['category_id']===$id));
    }
    public function getCentralFundSummary(int $year,?int $source=null): array {
        $sql='SELECT amount_type,transaction_type,SUM(amount) total FROM central_fund_transactions WHERE fiscal_year_id=?';$params=[$year];
        if($source!==null){$sql.=' AND funding_source_id=?';$params[]=$source;}
        $result=['estimated'=>['added'=>0,'allocated'=>0,'remaining'=>0],'actual'=>['added'=>0,'allocated'=>0,'remaining'=>0],'income'=>['added'=>0,'allocated'=>0,'remaining'=>0]];
        foreach(Database::rows($this->conn,$sql.' GROUP BY amount_type,transaction_type',$params) as $row)$result[$row['amount_type']][$row['transaction_type']==='allocate'?'allocated':'added']+=(float)$row['total'];
        foreach($result as &$value)$value['remaining']=round($value['added']-$value['allocated'],2);
        return $result;
    }
    private function ledger(int $source,string $scope,string $type,float $amount,string $description,?int $project,int $user): void {
        if($amount<=0)return;
        Database::statement($this->conn,'INSERT INTO central_fund_transactions(fiscal_year_id,funding_source_id,amount_type,transaction_type,amount,description,project_id,created_by) VALUES(?,?,?,?,?,?,?,?)',[Database::yearId(),$source,$this->scope($scope),$type,$amount,mb_substr($description,0,255),$project,$user]);
    }
    public function addCentralFundTransaction(int $year,?int $source,string $scope,string $type,float $amount,string $description,?int $project,int $user): bool {
        if($year!==Database::yearId()||!$source||$type!=='add'||$project!==null||trim($description)==='')throw new InvalidArgumentException('ข้อมูลกองกลางไม่ถูกต้อง');
        if($scope!=='income'&&$source===2)throw new RuntimeException('เงินรายได้แยกออกจากงบประมาณ');
        if($scope==='income')throw new RuntimeException('กองกลางงบรายได้เพิ่มจากรายรับที่การเงินบันทึกเท่านั้น');
        $this->scope($scope);$amount=Database::amount($amount,false);
        return Database::atomic($this->conn,function()use($source,$scope,$amount,$description,$user){
            $this->ledger($source,$scope,'add',$amount,$description,null,$user);
            AuditLog::logAction($this->conn,null,null,$user,'เพิ่มกองกลาง '.$scope.': '.$description);return true;
        });
    }
    public function deleteCentralFundTransaction(int $id,int $user,string $scope='actual'): bool {
        return Database::atomic($this->conn,function()use($id,$user,$scope){
            $row=Database::row($this->conn,'SELECT * FROM central_fund_transactions WHERE id=? AND fiscal_year_id=? AND amount_type=? FOR UPDATE',[$id,Database::yearId(),$this->scope($scope)]);
            if(!$row||$row['transaction_type']!=='add'||$row['project_id']||$row['income_id']||$scope==='income')return false;
            $summary=$this->getCentralFundSummary(Database::yearId(),(int)$row['funding_source_id']);
            if($summary[$scope]['remaining']<(float)$row['amount'])throw new RuntimeException('เงินรายการนี้ถูกจัดสรรแล้ว ไม่สามารถลบได้');
            Database::statement($this->conn,'DELETE FROM central_fund_transactions WHERE id=?',[$id]);
            AuditLog::logAction($this->conn,null,null,$user,'ลบกองกลาง '.$scope.' #'.$id.' จำนวน '.$row['amount']);return true;
        });
    }
    private function validateProject(int $category,string $name,float $estimated,float $allocated,?int $parent,?int $id,?string $start,?string $end,?int $source,string $scope): void {
        $this->scope($scope);Database::amount($estimated);Database::amount($allocated);
        if(($scope==='income'&&$source!==2)||($scope!=='income'&&$source===2))throw new InvalidArgumentException('งบรายได้ใช้แหล่งเงินรายได้และชุดโครงการแยกต่างหาก');
        if(($scope!=='estimated'&&$estimated!=0)||($scope==='estimated'&&$allocated!=0))throw new InvalidArgumentException('ห้ามบันทึกยอดของชุดงบอีกประเภทในรายการนี้');
        if(trim($name)===''||mb_strlen($name)>255||!Database::row($this->conn,'SELECT id FROM budget_categories WHERE id=? AND budget_scope=? AND is_deleted=0',[$category,$scope]))throw new InvalidArgumentException('ชื่อโครงการหรือหมวดหมู่ไม่ตรงกับชุดงบ');
        Database::date($start);Database::date($end);
        if($start&&$end&&$end<$start)throw new InvalidArgumentException('วันที่สิ้นสุดต้องไม่ก่อนวันที่เริ่มต้น');
        if($parent){
            $p=Database::project($this->conn,$parent,true,$scope);
            if($parent===$id||$p['parent_id']||$p['status']!=='active'||(int)$p['category_id']!==$category||(int)$p['funding_source_id']!==(int)$source)throw new InvalidArgumentException('โครงการแม่ต้องอยู่ในชุดงบ หมวดหมู่ และแหล่งเงินเดียวกัน');
            if((float)$p['estimated_amount']>0||(float)$p['allocated_amount']>0||(float)$p['actual_amount']>0)throw new InvalidArgumentException('โครงการแม่ต้องไม่มีงบของตนเอง');
        }
        if($id&&Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 AND (category_id<>? OR NOT(funding_source_id <=> ?)) LIMIT 1',[$id,$category,$source]))throw new InvalidArgumentException('ข้อมูลโครงการแม่ต้องตรงกับโครงการย่อย');
        if($id&&Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 LIMIT 1',[$id])&&($parent||$estimated>0||$allocated>0))throw new InvalidArgumentException('กำหนดงบที่โครงการย่อยเท่านั้น');
    }
    private function changeLedger(array $old,int $source,float $amount,int $user,string $scope): void {
        $field=$this->field($scope);$previous=(float)($old[$field]??0);$oldSource=(int)($old['funding_source_id']??0);
        $difference=round($amount-($oldSource===$source?$previous:0),2);
        if($source&&$difference>0&&$this->getCentralFundSummary(Database::yearId(),$source)[$scope]['remaining']+0.001<$difference)throw new RuntimeException('ยอดกองกลางของชุดงบและแหล่งเงินนี้ไม่เพียงพอ');
        if($oldSource&&$oldSource!==$source)$this->ledger($oldSource,$scope,'return',$previous,'ย้ายแหล่งเงิน: '.$old['name'],(int)$old['id'],$user);
        if($source&&$difference!=0)$this->ledger($source,$scope,$difference>0?'allocate':'return',abs($difference),'ปรับงบโครงการ: '.$old['name'],(int)$old['id'],$user);
    }
    private function ensureCashSolvent(): void {
        if(Database::cashBalance($this->conn,1)<0||Database::cashBalance($this->conn,2)<0)throw new RuntimeException('การลดงบกระทบเงินที่จ่ายแล้ว กรุณาเคลียร์เงินยืมก่อน');
    }
    public function addProject(int $category_id,string $name,float $estimated_amount,float $allocated_amount,int $created_by,?int $funding_source_id=null,?string $other_funding_source=null,?int $parent_id=null,?string $start_date=null,?string $end_date=null,?string $attachment_file=null,string $scope='actual'): int|false {
        return Database::atomic($this->conn,function()use($category_id,$name,$estimated_amount,$allocated_amount,$created_by,$funding_source_id,$other_funding_source,$parent_id,$start_date,$end_date,$attachment_file,$scope){
            $this->validateProject($category_id,$name,$estimated_amount,$allocated_amount,$parent_id,null,$start_date,$end_date,$funding_source_id,$scope);
            Database::statement($this->conn,'INSERT INTO projects(category_id,name,estimated_amount,allocated_amount,funding_source_id,other_funding_source,fiscal_year_id,parent_id,start_date,end_date,attachment_file,budget_scope) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',[$category_id,$name,$estimated_amount,$allocated_amount,$funding_source_id,$other_funding_source,Database::yearId(),$parent_id,$start_date,$end_date,$attachment_file,$scope]);
            $id=$this->conn->insert_id;
            $this->changeLedger(['id'=>$id,'name'=>$name],(int)$funding_source_id,$scope==='estimated'?$estimated_amount:$allocated_amount,$created_by,$scope);
            if($scope==='estimated')$this->syncInstallmentTotal($id,$estimated_amount);
            AuditLog::logAction($this->conn,null,$id,$created_by,'เพิ่มโครงการ '.$scope.': '.$name);return $id;
        });
    }
    public function editProject(int $project_id,int $category_id,string $name,float $estimated_amount,float $allocated_amount,int $updated_by,?int $funding_source_id=null,?string $other_funding_source=null,?int $parent_id=null,?string $start_date=null,?string $end_date=null,?string $attachment_file=null,string $scope='actual'): bool {
        return Database::atomic($this->conn,function()use($project_id,$category_id,$name,$estimated_amount,$allocated_amount,$updated_by,$funding_source_id,$other_funding_source,$parent_id,$start_date,$end_date,$attachment_file,$scope){
            $p=Database::project($this->conn,$project_id,true,$scope);
            $this->validateProject($category_id,$name,$estimated_amount,$allocated_amount,$parent_id,$project_id,$start_date,$end_date,$funding_source_id,$scope);
            if($allocated_amount<(float)$p['actual_amount'])throw new RuntimeException('งบจริงต้องไม่น้อยกว่ายอดตัดงบแล้ว');
            if($funding_source_id!=$p['funding_source_id']&&(Database::row($this->conn,'SELECT id FROM transactions WHERE project_id=? AND is_deleted=0 LIMIT 1',[$project_id])||Database::row($this->conn,'SELECT id FROM operation_requests WHERE project_id=? LIMIT 1',[$project_id])))throw new RuntimeException('โครงการมีรายการเบิกจ่ายแล้ว ไม่สามารถเปลี่ยนแหล่งเงินได้');
            $this->changeLedger($p,(int)$funding_source_id,$scope==='estimated'?$estimated_amount:$allocated_amount,$updated_by,$scope);
            Database::statement($this->conn,'UPDATE projects SET category_id=?,name=?,estimated_amount=?,allocated_amount=?,funding_source_id=?,other_funding_source=?,parent_id=?,start_date=?,end_date=?,attachment_file=? WHERE id=?',[$category_id,$name,$estimated_amount,$allocated_amount,$funding_source_id,$other_funding_source,$parent_id,$start_date,$end_date,$attachment_file??$p['attachment_file'],$project_id]);
            if($scope!=='estimated')$this->ensureCashSolvent();else $this->syncInstallmentTotal($project_id,$estimated_amount);
            AuditLog::logAction($this->conn,null,$project_id,$updated_by,'แก้ไขโครงการ '.$scope.': '.$name);return true;
        });
    }
    private function setBudgetLocked(array $p,float $amount,int $user,string $scope): bool {
        $amount=Database::amount($amount);$field=$this->field($scope);$id=(int)$p['id'];
        if(Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 LIMIT 1',[$id])&&$amount>0)throw new RuntimeException('กำหนดงบที่โครงการย่อยเท่านั้น');
        if($scope!=='estimated'&&$amount<(float)$p['actual_amount'])throw new RuntimeException('งบจริงต้องไม่น้อยกว่ายอดตัดงบแล้ว');
        $this->changeLedger($p,(int)$p['funding_source_id'],$amount,$user,$scope);
        Database::statement($this->conn,"UPDATE projects SET $field=? WHERE id=?",[$amount,$id]);
        if($scope!=='estimated')$this->ensureCashSolvent();else $this->syncInstallmentTotal($id,$amount);
        AuditLog::logAction($this->conn,null,$id,$user,'ปรับยอดงบ '.$scope);return true;
    }
    public function saveProjectBudget(int $id,float $amount,int $user,string $scope): bool {
        return Database::atomic($this->conn,fn()=>$this->setBudgetLocked(Database::project($this->conn,$id,true,$scope),$amount,$user,$scope));
    }
    public function deleteProject(int $id,int $user,string $scope='actual'): bool {
        return Database::atomic($this->conn,function()use($id,$user,$scope){
            $p=Database::project($this->conn,$id,true,$scope);
            if(Database::row($this->conn,'SELECT id FROM operation_requests WHERE project_id=? LIMIT 1',[$id])||(float)$p['actual_amount']>0||Database::row($this->conn,'SELECT id FROM transactions WHERE project_id=? AND is_deleted=0 LIMIT 1',[$id])||Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 LIMIT 1',[$id]))return false;
            $this->changeLedger($p,(int)$p['funding_source_id'],0,$user,$scope);
            Database::statement($this->conn,'UPDATE projects SET is_deleted=1 WHERE id=?',[$id]);
            if($scope!=='estimated')$this->ensureCashSolvent();
            AuditLog::logAction($this->conn,null,$id,$user,'ลบโครงการ '.$scope.': '.$p['name']);return true;
        });
    }
    public function assignProjectFundingSource(int $id,int $source,int $user,string $scope='actual'): array {
        $p=Database::project($this->conn,$id,false,$scope);
        if($p['funding_source_id'])return ['success'=>false,'message'=>'โครงการมีแหล่งเงินแล้ว'];
        $this->editProject($id,(int)$p['category_id'],$p['name'],(float)$p['estimated_amount'],(float)$p['allocated_amount'],$user,$source,$p['other_funding_source'],$p['parent_id'],$p['start_date'],$p['end_date'],null,$scope);
        return ['success'=>true,'message'=>'ผูกแหล่งเงินเรียบร้อยแล้ว'];
    }
    public function returnBudget(int $id,float $estimated,float $allocated,string $reason,int $user,string $scope='actual'): bool {
        $this->scope($scope);Database::amount($estimated);Database::amount($allocated);
        if(($scope!=='estimated'&&$estimated!=0)||($scope==='estimated'&&$allocated!=0))throw new InvalidArgumentException('ห้ามคืนเงินข้ามชุดงบ');
        $amount=$scope==='estimated'?$estimated:$allocated;
        if($amount<=0)throw new InvalidArgumentException('กรุณาระบุยอดคืนงบ');
        return Database::atomic($this->conn,function()use($id,$amount,$reason,$user,$scope){
            $p=Database::project($this->conn,$id,true,$scope);$field=$this->field($scope);$next=round($p[$field]-$amount,2);
            if($next<0||($scope!=='estimated'&&$next<(float)$p['actual_amount']))throw new RuntimeException('ยอดคืนเกินงบคงเหลือ');
            $this->changeLedger($p,(int)$p['funding_source_id'],$next,$user,$scope);
            Database::statement($this->conn,"UPDATE projects SET $field=? WHERE id=?",[$next,$id]);
            if($scope!=='estimated')$this->ensureCashSolvent();else $this->syncInstallmentTotal($id,$next);
            AuditLog::logAction($this->conn,null,$id,$user,'คืนงบ '.$scope.': '.$reason);return true;
        });
    }
    public function getProjectDetail(int $id,string $scope='actual'): ?array {
        return Database::row($this->conn,'SELECT p.*,c.name category_name,f.name funding_source_name FROM projects p JOIN budget_categories c ON c.id=p.category_id LEFT JOIN funding_sources f ON f.id=p.funding_source_id WHERE p.id=? AND p.fiscal_year_id=? AND p.budget_scope=? AND p.is_deleted=0',[$id,Database::yearId(),$this->scope($scope)]);
    }
    private function syncInstallmentTotal(int $project,float $amount): void {
        $rows=Database::rows($this->conn,'SELECT id,amount FROM project_installments WHERE project_id=? ORDER BY id',[$project]);
        $difference=round($amount-array_sum(array_column($rows,'amount')),2);
        if(abs($difference)<0.001)return;
        if(!$rows){$period=$this->getActivePeriods()[0]??null;if($period)Database::statement($this->conn,'INSERT INTO project_installments(project_id,period_id,amount) VALUES(?,?,?)',[$project,(int)$period['id'],$amount]);return;}
        if($difference>0)Database::statement($this->conn,'UPDATE project_installments SET amount=amount+? WHERE id=?',[$difference,(int)$rows[0]['id']]);
        else foreach(array_reverse($rows) as $row){$cut=min(-$difference,(float)$row['amount']);Database::statement($this->conn,'UPDATE project_installments SET amount=amount-? WHERE id=?',[$cut,(int)$row['id']]);$difference=round($difference+$cut,2);if($difference>=0)break;}
    }
    public function getActivePeriods(): array {return Database::rows($this->conn,"SELECT * FROM budget_periods WHERE status='active' ORDER BY order_num,id");}
    public function addPeriod(string $name): bool {
        if(trim($name)===''||mb_strlen($name)>255)throw new InvalidArgumentException('ชื่องวดไม่ถูกต้อง');
        return Database::atomic($this->conn,function()use($name){Database::statement($this->conn,'INSERT INTO budget_periods(name,order_num) SELECT ?,COALESCE(MAX(order_num),0)+1 FROM budget_periods',[$name]);return true;});
    }
    public function deletePeriod(int $id): bool {
        return Database::atomic($this->conn,function()use($id){
            if(Database::row($this->conn,'SELECT id FROM project_installments WHERE period_id=? AND (amount>0 OR actual_amount>0) LIMIT 1',[$id]))throw new RuntimeException('งวดนี้มีงบประมาณ กรุณาย้ายยอดก่อนปิดงวด');
            return Database::statement($this->conn,"UPDATE budget_periods SET status='inactive' WHERE id=?",[$id])->affected_rows===1;
        });
    }
    public function getInstallmentMatrix(): array {
        $rows=Database::rows($this->conn,"SELECT p.id project_id,p.name project_name,p.category_id,c.name category_name,i.period_id,i.amount,i.actual_amount FROM projects p JOIN budget_categories c ON c.id=p.category_id LEFT JOIN project_installments i ON i.project_id=p.id WHERE p.fiscal_year_id=? AND p.budget_scope='estimated' AND p.is_deleted=0 AND p.status='active' ORDER BY c.sort_order,c.id,p.id",[Database::yearId()]);
        $matrix=[];
        foreach($rows as $r){$c=$r['category_id'];$p=$r['project_id'];$matrix[$c]['category_name']=$r['category_name'];$matrix[$c]['projects'][$p]['project_name']=$r['project_name'];$matrix[$c]['projects'][$p]['installments']??=[];if($r['period_id'])$matrix[$c]['projects'][$p]['installments'][$r['period_id']]=['amount'=>$r['amount'],'actual_amount'=>$r['actual_amount']];}
        return $matrix;
    }
    public function saveInstallmentMatrix(array $data,int $user): bool {
        return Database::atomic($this->conn,function()use($data,$user){
            foreach($data as $id=>$periods){
                $p=Database::project($this->conn,(int)$id,true,'estimated');
                if(!is_array($periods))throw new InvalidArgumentException('ข้อมูลงวดไม่ถูกต้อง');
                foreach($periods as $period=>$amount){
                    if(!Database::row($this->conn,"SELECT id FROM budget_periods WHERE id=? AND status='active'",[(int)$period]))throw new RuntimeException('ไม่พบงวดที่ใช้งาน');
                    $amount=Database::amount($amount===''?0:$amount);
                    if($amount>0&&Database::row($this->conn,'SELECT id FROM projects WHERE parent_id=? AND is_deleted=0 LIMIT 1',[(int)$id]))throw new RuntimeException('กำหนดงบที่โครงการย่อยเท่านั้น');
                    Database::statement($this->conn,'INSERT INTO project_installments(project_id,period_id,amount) VALUES(?,?,?) ON DUPLICATE KEY UPDATE amount=VALUES(amount)',[(int)$id,(int)$period,$amount]);
                }
                $total=(float)Database::row($this->conn,'SELECT COALESCE(SUM(amount),0) total FROM project_installments WHERE project_id=?',[(int)$id])['total'];
                $this->changeLedger($p,(int)$p['funding_source_id'],$total,$user,'estimated');
                Database::statement($this->conn,'UPDATE projects SET estimated_amount=? WHERE id=?',[$total,(int)$id]);
            }
            AuditLog::logAction($this->conn,null,null,$user,'บันทึกงวดประมาณการ');return true;
        });
    }
    public function savePeriodInstallments(int $period_id,array $data,int $user): bool {$matrix=[];foreach($data as $id=>$amount)$matrix[$id]=[$period_id=>$amount];return $this->saveInstallmentMatrix($matrix,$user);}
    public function getDashboardSummary(): array {
        $categories=[];$sources=[];$leaves=[];
        foreach($this->getAllCategories() as $c)$categories[$c['id']]=['id'=>$c['id'],'name'=>$c['name'],'total_estimated'=>0,'total_actual'=>0];
        foreach($this->getFundingSources() as $f)$sources[$f['id']]=['name'=>$f['name'],'total_estimated'=>0,'total_actual'=>0];
        $projects=$this->getAllProjects();$parents=array_column(array_filter($projects,fn($p)=>$p['parent_id']),'parent_id');
        foreach($projects as $p)if(!in_array($p['id'],$parents)){
            $leaves[]=$p;$categories[$p['category_id']]['total_estimated']+=(float)$p['allocated_amount'];$categories[$p['category_id']]['total_actual']+=(float)$p['actual_amount'];
            if(isset($sources[$p['funding_source_id']])){$sources[$p['funding_source_id']]['total_estimated']+=(float)$p['allocated_amount'];$sources[$p['funding_source_id']]['total_actual']+=(float)$p['actual_amount'];}
        }
        usort($leaves,fn($a,$b)=>(float)$b['actual_amount']<=>(float)$a['actual_amount']);
        return ['categories'=>array_values($categories),'funding_sources'=>array_values($sources),'top_projects'=>array_slice($leaves,0,5)];
    }
    public function getPendingFundsSummary(): array {
        $result=['total_pending'=>0,'pending_supply'=>0,'pending_plan'=>0,'pending_plan_clear'=>0,'pending_finance'=>0];
        foreach(Database::rows($this->conn,"SELECT status,SUM(COALESCE(actual_amount,amount)) total FROM transactions WHERE fiscal_year_id=? AND is_deleted=0 AND status NOT IN('completed','rejected') GROUP BY status",[Database::yearId()]) as $r){$result[$r['status']]=(float)$r['total'];$result['total_pending']+=(float)$r['total'];}return $result;
    }
    public function cutBudget(int $id,int $user): bool {
        return Database::atomic($this->conn,function()use($id,$user){Database::spendingProject($this->conn,$id);if(Database::row($this->conn,"SELECT id FROM operation_requests WHERE project_id=? AND stage NOT IN('completed','cancelled') LIMIT 1",[$id]))throw new RuntimeException('โครงการยังมีงานจัดซื้อหรือจ่ายตรงค้าง');if(Database::row($this->conn,"SELECT id FROM transactions WHERE project_id=? AND is_deleted=0 AND status NOT IN('completed','rejected') LIMIT 1",[$id]))throw new RuntimeException('โครงการยังมีรายการค้าง');Database::statement($this->conn,"UPDATE projects SET status='inactive' WHERE id=?",[$id]);AuditLog::logAction($this->conn,null,$id,$user,'ปิดโครงการงบจริง');return true;});
    }
    public function adjustBudget(int $id,float $amount,string $type,int $user,string $scope='actual'): bool {
        Database::amount($amount,false);if(!in_array($type,['increase','decrease'],true))throw new InvalidArgumentException('ประเภทการปรับงบไม่ถูกต้อง');
        return Database::atomic($this->conn,function()use($id,$amount,$type,$user,$scope){$p=Database::project($this->conn,$id,true,$scope);return $this->setBudgetLocked($p,round($p[$this->field($scope)]+($type==='increase'?$amount:-$amount),2),$user,$scope);});
    }
    public function updateActualAmount(int $id,float $amount,int $user): bool {throw new RuntimeException('บันทึกค่าใช้จ่ายผ่านรายการเบิกจ่ายเท่านั้น');}
}
