<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../helpers/Database.php';
$apply=in_array('--apply',$argv,true);
$version='budget_scopes_v1';
function hasColumn(mysqli $conn,string $table,string $column): bool {
    return Database::row($conn,'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?',[$table,$column])!==null;
}
function totals(mysqli $conn): array {
    return [
        'projects'=>Database::row($conn,'SELECT COUNT(*) n,COALESCE(SUM(estimated_amount),0) estimated,COALESCE(SUM(allocated_amount),0) allocated,COALESCE(SUM(actual_amount),0) spent FROM projects'),
        'ledger'=>Database::rows($conn,'SELECT fiscal_year_id,funding_source_id,amount_type,transaction_type,SUM(amount) amount FROM central_fund_transactions GROUP BY fiscal_year_id,funding_source_id,amount_type,transaction_type ORDER BY fiscal_year_id,funding_source_id,amount_type,transaction_type'),
        'transactions'=>Database::row($conn,'SELECT COUNT(*) n,COALESCE(SUM(amount),0) amount,COALESCE(SUM(COALESCE(actual_amount,0)),0) actual FROM transactions')
    ];
}
$before=totals($conn);
if(!$apply) {echo json_encode(['database'=>$config['database'],'mode'=>'dry-run','before'=>$before],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;exit;}
$lock='scope_split_'.$config['database'];
if((int)Database::row($conn,'SELECT GET_LOCK(?,10) acquired',[$lock])['acquired']!==1) throw new RuntimeException('Migration lock unavailable');
try {
    $conn->query("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, details LONGTEXT NOT NULL, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if(Database::row($conn,'SELECT version FROM schema_migrations WHERE version=?',[$version])) {echo "Already migrated. No changes.\n";exit;}
    foreach(['budget_categories','projects'] as $table) if(!hasColumn($conn,$table,'budget_scope')) $conn->query("ALTER TABLE $table ADD COLUMN budget_scope ENUM('estimated','actual') NOT NULL DEFAULT 'actual'");
    $conn->begin_transaction();
    $categoryMap=[];$projectMap=[];
    foreach(Database::rows($conn,'SELECT * FROM budget_categories ORDER BY id FOR UPDATE') as $c) {
        Database::statement($conn,"INSERT INTO budget_categories(name,icon,sort_order,is_deleted,budget_scope) VALUES(?,?,?,?,'estimated')",[$c['name'],$c['icon'],(int)$c['sort_order'],(int)$c['is_deleted']]);
        $categoryMap[(int)$c['id']]=$conn->insert_id;
    }
    $projects=Database::rows($conn,'SELECT * FROM projects ORDER BY id FOR UPDATE');
    foreach($projects as $p) {
        Database::statement($conn,"INSERT INTO projects(category_id,name,estimated_amount,allocated_amount,actual_amount,status,is_deleted,funding_source_id,other_funding_source,fiscal_year_id,parent_id,start_date,end_date,attachment_file,created_at,updated_at,budget_scope) VALUES(?,?,?,0,0,?,?,?,?,?,NULL,?,?,?,?,?, 'estimated')",[
            $categoryMap[(int)$p['category_id']],$p['name'],$p['estimated_amount'],$p['status'],(int)$p['is_deleted'],$p['funding_source_id'],$p['other_funding_source'],(int)$p['fiscal_year_id'],$p['start_date'],$p['end_date'],$p['attachment_file'],$p['created_at'],$p['updated_at']
        ]);
        $projectMap[(int)$p['id']]=$conn->insert_id;
    }
    foreach($projects as $p) {
        $old=(int)$p['id'];$new=$projectMap[$old];
        if($p['parent_id']) Database::statement($conn,'UPDATE projects SET parent_id=?,updated_at=? WHERE id=?',[$projectMap[(int)$p['parent_id']],$p['updated_at'],$new]);
        Database::statement($conn,'UPDATE project_installments SET project_id=? WHERE project_id=?',[$new,$old]);
        Database::statement($conn,"UPDATE central_fund_transactions SET project_id=? WHERE project_id=? AND amount_type='estimated'",[$new,$old]);
        Database::statement($conn,"UPDATE projects SET estimated_amount=0,budget_scope='actual',updated_at=? WHERE id=?",[$p['updated_at'],$old]);
    }
    $after=totals($conn);
    foreach(['estimated','allocated','spent'] as $field) if($before['projects'][$field]!==$after['projects'][$field]) throw new RuntimeException('Project total changed: '.$field);
    if($before['ledger']!==$after['ledger'] || $before['transactions']!==$after['transactions']) throw new RuntimeException('Financial history changed');
    $invalid=Database::row($conn,"SELECT p.id FROM projects p JOIN budget_categories c ON c.id=p.category_id WHERE p.budget_scope<>c.budget_scope LIMIT 1");
    if($invalid) throw new RuntimeException('Scope validation failed');
    Database::statement($conn,'INSERT INTO schema_migrations(version,details) VALUES(?,?)',[$version,json_encode(['before'=>$before,'actual_to_estimated_categories'=>$categoryMap,'actual_to_estimated_projects'=>$projectMap],JSON_UNESCAPED_UNICODE)]);
    $conn->commit();
    $conn->query("ALTER TABLE projects ADD CONSTRAINT chk_project_scope CHECK ((budget_scope='estimated' AND allocated_amount=0 AND actual_amount=0) OR (budget_scope='actual' AND estimated_amount=0))");
    echo json_encode(['database'=>$config['database'],'result'=>'migrated','before'=>$before['projects'],'after'=>$after['projects'],'categories_cloned'=>count($categoryMap),'projects_cloned'=>count($projectMap),'transaction_history'=>'unchanged','ledger_totals'=>'unchanged'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
} catch(Throwable $e) {
    try {$conn->rollback();} catch(Throwable) {}
    fwrite(STDERR,(string)$e.PHP_EOL);exit(1);
} finally {Database::statement($conn,'SELECT RELEASE_LOCK(?)',[$lock]);}
