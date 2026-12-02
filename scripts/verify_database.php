<?php
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../helpers/Database.php';
$issues=[];
foreach([
 'Project reservation mismatch'=>"SELECT p.id FROM projects p LEFT JOIN (SELECT project_id,SUM(amount) total FROM (SELECT project_id,budget_reserved_amount amount FROM transactions WHERE is_deleted=0 UNION ALL SELECT project_id,reserved_amount FROM operation_requests WHERE stage<>'cancelled') reservations GROUP BY project_id) t ON t.project_id=p.id WHERE p.is_deleted=0 AND ABS(p.actual_amount-COALESCE(t.total,0))>0.005",
 'Cross-year transaction'=>"SELECT t.id FROM transactions t JOIN projects p ON p.id=t.project_id WHERE t.fiscal_year_id<>p.fiscal_year_id",
 'Negative central fund'=>"SELECT fiscal_year_id,funding_source_id,amount_type FROM central_fund_transactions GROUP BY fiscal_year_id,funding_source_id,amount_type HAVING SUM(CASE WHEN transaction_type='allocate' THEN -amount ELSE amount END)<0",
 'Installment mismatch'=>"SELECT p.id FROM projects p LEFT JOIN project_installments pi ON pi.project_id=p.id WHERE p.is_deleted=0 GROUP BY p.id,p.estimated_amount HAVING ABS(p.estimated_amount-COALESCE(SUM(pi.amount),0))>0.005",
 'Cross-scope category'=>"SELECT p.id FROM projects p JOIN budget_categories c ON c.id=p.category_id WHERE p.budget_scope<>c.budget_scope",
 'Cross-scope hierarchy'=>"SELECT c.id FROM projects c JOIN projects p ON p.id=c.parent_id WHERE c.budget_scope<>p.budget_scope",
 'Estimated transaction'=>"SELECT t.id FROM transactions t JOIN projects p ON p.id=t.project_id WHERE p.budget_scope NOT IN('actual','income')",
 'Actual installment'=>"SELECT i.id FROM project_installments i JOIN projects p ON p.id=i.project_id WHERE p.budget_scope<>'estimated'",
 'Cross-scope ledger'=>"SELECT c.id FROM central_fund_transactions c JOIN projects p ON p.id=c.project_id WHERE c.amount_type<>p.budget_scope",
 'Operation scope/year'=>"SELECT o.id FROM operation_requests o JOIN projects p ON p.id=o.project_id WHERE p.budget_scope='estimated' OR p.fiscal_year_id<>o.fiscal_year_id",
 'Operation overpayment'=>"SELECT o.id FROM operation_requests o LEFT JOIN (SELECT request_id,SUM(amount) paid FROM operation_payments GROUP BY request_id) x ON x.request_id=o.id WHERE COALESCE(x.paid,0)>o.accepted_amount OR COALESCE(x.paid,0)>o.reserved_amount",
 'Invalid procurement pending budget cut'=>"SELECT id FROM operation_requests WHERE stage='plan_cut' AND (route<>'procurement' OR COALESCE(owner_role,'')<>'plan' OR delivery_final<>1 OR accepted_amount<=0)",
 'Payable operation without matching budget'=>"SELECT id FROM operation_requests WHERE stage='finance' AND (COALESCE(owner_role,'')<>'finance' OR accepted_amount<>reserved_amount OR accepted_amount<=0 OR delivery_final<>1)",
 'Income credit mismatch'=>"SELECT i.id FROM incomes i LEFT JOIN central_fund_transactions c ON c.income_id=i.id WHERE i.funding_source_id=2 AND (c.id IS NULL OR c.amount<>i.amount OR c.amount_type<>'income' OR c.fiscal_year_id<>i.fiscal_year_id)",
 'Cross-year hierarchy'=>"SELECT c.id FROM projects c JOIN projects p ON p.id=c.parent_id WHERE c.fiscal_year_id<>p.fiscal_year_id",
] as $label=>$sql) {
 $rows=Database::rows($conn,$sql);
 if($rows) $issues[$label]=$rows;
}
if($issues) {echo json_encode($issues,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;exit(1);}
echo "Database consistency checks passed.\n";
