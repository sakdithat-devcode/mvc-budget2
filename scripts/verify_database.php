<?php
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../helpers/Database.php';
$issues=[];
foreach([
 'Project reservation mismatch'=>"SELECT p.id FROM projects p LEFT JOIN (SELECT project_id,SUM(budget_reserved_amount) total FROM transactions WHERE is_deleted=0 GROUP BY project_id) t ON t.project_id=p.id WHERE p.is_deleted=0 AND ABS(p.actual_amount-COALESCE(t.total,0))>0.005",
 'Cross-year transaction'=>"SELECT t.id FROM transactions t JOIN projects p ON p.id=t.project_id WHERE t.fiscal_year_id<>p.fiscal_year_id",
 'Negative central fund'=>"SELECT fiscal_year_id,funding_source_id,amount_type FROM central_fund_transactions GROUP BY fiscal_year_id,funding_source_id,amount_type HAVING SUM(CASE WHEN transaction_type='allocate' THEN -amount ELSE amount END)<0",
 'Installment mismatch'=>"SELECT p.id FROM projects p LEFT JOIN project_installments pi ON pi.project_id=p.id WHERE p.is_deleted=0 GROUP BY p.id,p.estimated_amount HAVING ABS(p.estimated_amount-COALESCE(SUM(pi.amount),0))>0.005",
 'Cross-year hierarchy'=>"SELECT c.id FROM projects c JOIN projects p ON p.id=c.parent_id WHERE c.fiscal_year_id<>p.fiscal_year_id",
] as $label=>$sql) {
 $rows=Database::rows($conn,$sql);
 if($rows) $issues[$label]=$rows;
}
if($issues) {echo json_encode($issues,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;exit(1);}
echo "Database consistency checks passed.\n";