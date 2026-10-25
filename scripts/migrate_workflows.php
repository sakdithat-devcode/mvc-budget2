<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../config/db.php';
$version='workflows_v2';
if(!in_array('--apply',$argv,true)){echo "Use --apply after SQL/source backup. Migrates actual source 2 projects into independent income scope.\n";exit;}
if(Database::row($conn,'SELECT version FROM schema_migrations WHERE version=?',[$version])){echo "Already migrated. No changes.\n";exit;}
if((int)Database::row($conn,"SELECT GET_LOCK('budget_workflows',20) acquired")['acquired']!==1)throw new RuntimeException('Migration lock unavailable');
function columnExists($c,$t,$n){return Database::row($c,'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',[$t,$n])!==null;}
try{
 foreach(['budget_categories','projects'] as $table)$conn->query("ALTER TABLE $table MODIFY budget_scope ENUM('estimated','actual','income') NOT NULL DEFAULT 'actual'");
 $conn->query("ALTER TABLE central_fund_transactions MODIFY amount_type ENUM('estimated','actual','income') NOT NULL");
 $conn->query('ALTER TABLE projects DROP CONSTRAINT IF EXISTS chk_project_scope');
 $conn->query("ALTER TABLE projects ADD CONSTRAINT chk_project_scope CHECK((budget_scope='estimated' AND allocated_amount=0 AND actual_amount=0) OR (budget_scope IN('actual','income') AND estimated_amount=0))");
 foreach([
 ['central_fund_transactions','income_id','INT NULL UNIQUE'],
 ['incomes','receipt_token','VARCHAR(64) NULL UNIQUE'],
 ['incomes','receipt_reference','VARCHAR(100) NULL'],
 ['projects','execution_status',"ENUM('not_started','in_progress','completed','cancelled') NOT NULL DEFAULT 'not_started'"],
 ['projects','execution_percent','INT NOT NULL DEFAULT 0'],
 ['projects','execution_note','TEXT NULL'],
 ['projects','execution_updated_at','DATETIME NULL']
 ] as [$t,$n,$type])if(!columnExists($conn,$t,$n))$conn->query("ALTER TABLE $t ADD COLUMN $n $type");
 $conn->multi_query(file_get_contents(__DIR__.'/../database/workflows.sql'));
 do{if($r=$conn->store_result())$r->free();}while($conn->more_results()&&$conn->next_result());
 $conn->query('CREATE UNIQUE INDEX IF NOT EXISTS uq_income_reference ON incomes(fiscal_year_id,funding_source_id,receipt_reference)');
 foreach(['fiscal_year_id','funding_source_id'] as $n)if(!columnExists($conn,'operation_payments',$n))$conn->query("ALTER TABLE operation_payments ADD COLUMN $n INT NULL");
 $conn->query('UPDATE operation_payments a JOIN operation_requests o ON o.id=a.request_id JOIN projects p ON p.id=o.project_id SET a.fiscal_year_id=o.fiscal_year_id,a.funding_source_id=p.funding_source_id');
 $conn->query('CREATE UNIQUE INDEX IF NOT EXISTS uq_payment_global ON operation_payments(fiscal_year_id,funding_source_id,reference_no)');
 $conn->begin_transaction();
 $map=[];
 foreach(Database::rows($conn,"SELECT * FROM budget_categories WHERE budget_scope='actual' ORDER BY id") as $cat){
  $copy=Database::row($conn,"SELECT id FROM budget_categories WHERE budget_scope='income' AND name=? LIMIT 1",[$cat['name']]);
  if(!$copy){Database::statement($conn,"INSERT INTO budget_categories(name,icon,sort_order,is_deleted,budget_scope) VALUES(?,?,?,?,'income')",[$cat['name'],$cat['icon'],(int)$cat['sort_order'],(int)$cat['is_deleted']]);$copy=['id'=>$conn->insert_id];}
  $map[$cat['id']]=$copy['id'];
 }
 foreach($map as $old=>$new)Database::statement($conn,"UPDATE projects SET category_id=?,budget_scope='income' WHERE budget_scope='actual' AND funding_source_id=2 AND category_id=?",[(int)$new,(int)$old]);
 $conn->query("UPDATE central_fund_transactions SET amount_type='income' WHERE amount_type='actual' AND funding_source_id=2");
 foreach(Database::rows($conn,'SELECT * FROM incomes WHERE funding_source_id=2 ORDER BY id') as $income){
  $linked=Database::row($conn,'SELECT id FROM central_fund_transactions WHERE income_id=?',[(int)$income['id']]);if($linked)continue;
  $matching=Database::row($conn,"SELECT id FROM central_fund_transactions WHERE fiscal_year_id=? AND amount_type='income' AND funding_source_id=2 AND transaction_type IN('add','initial') AND project_id IS NULL AND income_id IS NULL AND amount=? ORDER BY id LIMIT 1",[(int)$income['fiscal_year_id'],$income['amount']]);
  if(!$matching)throw new RuntimeException('Reconcile legacy income and central fund before migration: income #'.$income['id']);
  Database::statement($conn,'UPDATE central_fund_transactions SET income_id=? WHERE id=?',[(int)$income['id'],(int)$matching['id']]);
 }
 if(Database::row($conn,"SELECT id FROM central_fund_transactions WHERE amount_type='income' AND transaction_type IN('add','initial') AND income_id IS NULL LIMIT 1"))throw new RuntimeException('Unmatched legacy income credits require reconciliation');
 Database::statement($conn,'INSERT INTO schema_migrations(version,details) VALUES(?,?)',[$version,json_encode(['income_category_map'=>$map,'source2_projects'=>'moved with original IDs; transactions preserved'])]);
 $conn->commit();echo "Workflows and independent income scope migrated successfully.\n";
}catch(Throwable $e){$conn->rollback();throw $e;}finally{$conn->query("SELECT RELEASE_LOCK('budget_workflows')");}
