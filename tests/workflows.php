<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$config=require __DIR__.'/../config/database.php';if(!str_ends_with($config['database'],'_test'))throw new RuntimeException('Dedicated _test database required');
session_start();
require __DIR__.'/../config/db.php';
require_once __DIR__.'/../controllers/BudgetController.php';
require_once __DIR__.'/../controllers/OperationsController.php';
require_once __DIR__.'/../controllers/IncomeController.php';
require_once __DIR__.'/../controllers/FiscalYearController.php';
$passed=0;
function ok($v,$m){global $passed;if(!$v)throw new RuntimeException('FAIL: '.$m);$passed++;echo "PASS: $m\n";}
function no($f,$m){try{$f();}catch(RuntimeException|InvalidArgumentException $e){ok(true,$m);return;}throw new RuntimeException('FAIL accepted: '.$m);}
function val($q,$a=[]){global $conn;return array_values(Database::row($conn,$q,$a))[0];}
function actor($role){global $conn;$u=Database::row($conn,'SELECT id,username,role FROM user WHERE username=?',['test_'.$role]);if(!$u)throw new RuntimeException('Existing test accounts required');$_SESSION['user_id']=(int)$u['id'];$_SESSION['role']=$u['role'];$_SESSION['username']=$u['username'];return (int)$u['id'];}
function request($id){global $o;return $o->get($id);}
function ver($id){return (int)request($id)['version'];}
function token(){return bin2hex(random_bytes(16));}
try{
 $admin=actor('admin');$fy=new FiscalYearController($conn);$year=(int)val('SELECT MAX(year_name)+1 FROM fiscal_years');$fy->change('add',$year,$admin);$yearId=Database::yearId();
 $b=new BudgetController($conn);$o=new OperationsController($conn);$i=new IncomeController($conn);
 $finance=actor('finance');$i->save('add',0,'Operations test receipt',1000,date('Y-m-d'),$finance,'TEST-'.bin2hex(random_bytes(8)),bin2hex(random_bytes(16)));
 $receipt=(int)val('SELECT MAX(id) FROM incomes');
 $originalReceipt=Database::row($conn,'SELECT * FROM incomes WHERE id=?',[$receipt]);
 no(fn()=>$i->save('add',0,'Duplicate reference',1000,date('Y-m-d'),$finance,$originalReceipt['receipt_reference'],token()),'Duplicate receipt reference cannot credit fund twice');
 no(fn()=>$i->save('add',0,'Duplicate token',1000,date('Y-m-d'),$finance,'OTHER-'.token(),$originalReceipt['receipt_token']),'Duplicate receipt submission cannot credit fund twice');
 ok($b->getCentralFundSummary($yearId,2)['income']['remaining']===1000.0,'Receipt credits income fund once');
 ok($b->getCentralFundSummary($yearId,2)['actual']['remaining']===0.0,'Receipt never credits budget fund');
 $plan=actor('plan');$b->addCentralFundTransaction($yearId,1,'actual','add',1000,'Budget test',null,$plan);$b->addCentralFundTransaction($yearId,1,'estimated','add',200,'Estimate test',null,$plan);
 $ac=(int)$b->getAllCategories('actual')[0]['id'];$ic=(int)$b->getAllCategories('income')[0]['id'];$ec=(int)$b->getAllCategories('estimated')[0]['id'];
 $p=$b->addProject($ac,'Budget workflow project',0,600,$plan,1);
 $ip=$b->addProject($ic,'Income workflow project',0,600,$plan,2,null,null,null,null,null,'income');
 $ep=$b->addProject($ec,'Estimate only',100,0,$plan,1,null,null,null,null,null,'estimated');
 ok($b->getCentralFundSummary($yearId,2)['income']['remaining']===400.0,'Income allocation only consumes income pool');
 no(fn()=>$b->addProject($ac,'Wrong source',0,1,$plan,2),'Budget project rejects income source');
 no(fn()=>$b->addProject($ic,'Wrong source',0,1,$plan,1,null,null,null,null,null,'income'),'Income project rejects budget source');
 no(fn()=>$b->addCentralFundTransaction($yearId,2,'income','add',100,'Duplicate manual credit',null,$plan),'Manual income credit blocked');
 $snapshot=json_encode([$b->getProjectDetail($p),$b->getCentralFundSummary($yearId,1)]);
 $due=date('Y-m-d',strtotime('+7 days'));$createToken=token();$direct=$o->create($ip,'direct','Lecturer fee',100,$due,$plan,$createToken);
 ok(request($direct)['stage']==='finance','Direct request bypasses supply');
 ok((float)$b->getProjectDetail($ip,'income')['actual_amount']===100.0,'Plan reserves direct expense once');
 no(fn()=>$o->create($ip,'direct','Duplicate',100,$due,$plan,$createToken),'Duplicate submission rolls back reservation');
 no(fn()=>$o->create($ep,'direct','Estimate spend',1,$due,$plan,token()),'Estimate projects cannot be spent');
 $director=actor('director');no(fn()=>$o->pay($direct,ver($direct),1,'BAD',date('Y-m-d'),'x',$director,token()),'Director cannot pay');no(fn()=>$o->create($p,'direct','x',1,$due,$director,token()),'Director cannot originate expense');
 $finance=actor('finance');$v=ver($direct);$payToken=token();$o->pay($direct,$v,40,'D-PAY-1',date('Y-m-d'),'Partial payment',$finance,$payToken);
 ok(request($direct)['stage']==='finance'&&$o->paid($direct)===40.0,'Partial direct payment leaves request open');
 no(fn()=>$o->pay($direct,$v,40,'D-PAY-2',date('Y-m-d'),'Stale',$finance,token()),'Stale version prevents double payment');
 no(fn()=>$o->pay($direct,ver($direct),1,'D-PAY-1',date('Y-m-d'),'Duplicate reference',$finance,token()),'Duplicate payment reference rejected atomically');
 no(fn()=>$o->pay($direct,ver($direct),61,'D-OVER',date('Y-m-d'),'Overpay',$finance,token()),'Cannot pay above ready amount');
 $plan=actor('plan');$other=$o->create($ip,'direct','Duplicate bank reference test',10,$due,$plan,token());$finance=actor('finance');
 no(fn()=>$o->pay($other,ver($other),1,'D-PAY-1',date('Y-m-d'),'Duplicate across requests',$finance,token()),'Payment reference is unique across requests in same year/source');
 $plan=actor('plan');$o->cancel($other,ver($other),'End duplicate test',$plan);$finance=actor('finance');
 ok(Database::cashBalance($conn,2)===960.0,'Partial payment reduces income cash only');
 $o->pay($direct,ver($direct),60,'D-PAY-2',date('Y-m-d'),'Final payment',$finance,token());
 ok(request($direct)['stage']==='completed'&&$o->paid($direct)===100.0,'Direct request completes only when paid in full');
 no(fn()=>$o->pay($direct,ver($direct),1,'D-AGAIN',date('Y-m-d'),'Duplicate complete',$finance,token()),'Completed direct request cannot pay again');
 ok(json_encode([$b->getProjectDetail($p),$b->getCentralFundSummary($yearId,1)])===$snapshot,'Income workflow never alters budget project or funds');
 $plan=actor('plan');$purchase=$o->create($p,'procurement','Materials',200,$due,$plan,token());
 ok(request($purchase)['stage']==='received'&&request($purchase)['owner_role']==='supply','Plan starts procurement and assigns supply');
 no(fn()=>$fy->change('close',$yearId,$plan),'Cannot close fiscal year with active operation');
 $supply=actor('supply');$o->receive($purchase,ver($purchase),80,false,'','',$supply);
 ok((float)request($purchase)['reserved_amount']===0.0,'Procurement remains unreserved during purchase');
 $finance=actor('finance');no(fn()=>$o->pay($purchase,ver($purchase),1,'EARLY',date('Y-m-d'),'',$finance,token()),'Finance cannot pay before plan cuts budget');
 $supply=actor('supply');$o->receive($purchase,ver($purchase),0,true,'','',$supply);
 ok(request($purchase)['stage']==='plan_cut'&&request($purchase)['owner_role']==='plan','Supply sends final purchased amount to plan');
 no(fn()=>$o->cutBudget($purchase,ver($purchase),$supply),'Supply cannot cut budget');
 $plan=actor('plan');$blocker=$o->create($p,'direct','Remaining budget consumed',550,$due,$plan,token());
 no(fn()=>$o->cutBudget($purchase,ver($purchase),$plan),'Plan rechecks available budget before cutting');
 ok(request($purchase)['stage']==='plan_cut'&&(float)request($purchase)['reserved_amount']===0.0,'Failed cut leaves the request pending');
 $o->cancel($blocker,ver($blocker),'Release fixture budget',$plan);
 $o->cutBudget($purchase,ver($purchase),$plan);
 ok(request($purchase)['stage']==='finance'&&(float)request($purchase)['reserved_amount']===80.0,'Plan cuts only the final purchased amount');
 no(fn()=>$o->cutBudget($purchase,ver($purchase),$plan),'Cannot cut the same purchase twice');
 $finance=actor('finance');
 no(fn()=>$o->pay($purchase,ver($purchase),81,'P-OVER',date('Y-m-d'),'',$finance,token()),'Procurement payment limited to final cost');
 $o->pay($purchase,ver($purchase),80,'P-PAY-1',date('Y-m-d'),'',$finance,token());
 ok(request($purchase)['stage']==='completed','Procurement closes after approved payment');
 $plan=actor('plan');$second=$o->create($p,'procurement','More materials',100,$due,$plan,token());
 Database::statement($conn,"UPDATE operation_requests SET stage='documents' WHERE id=?",[$second]);
 $supply=actor('supply');$o->receive($second,ver($second),90,true,'','',$supply);
 $plan=actor('plan');$o->cutBudget($second,ver($second),$plan);
 $finance=actor('finance');$o->sendBack($second,ver($second),'Document missing',$finance);
 ok(request($second)['owner_role']==='supply','Procurement document return goes to supply');
 no(fn()=>$o->pay($second,ver($second),1,'RETURNED',date('Y-m-d'),'Premature',$finance,token()),'Returned documents cannot be paid');
 $supply=actor('supply');$o->resubmit($second,ver($second),'Corrected',$supply);
 $finance=actor('finance');$o->pay($second,ver($second),90,'P2-PAY',date('Y-m-d'),'Complete',$finance,token());
 $plan=actor('plan');$cancel=$o->create($p,'direct','Will cancel',50,$due,$plan,token());
 no(fn()=>$o->projectProgress($p,'completed',100,'Premature',$plan),'Project cannot complete while expenses are open');
 $o->revise($cancel,ver($cancel),60,'Reapproved amount',$plan);
 ok((float)request($cancel)['reserved_amount']===60.0,'Plan revision rechecks reservation');
 $o->cancel($cancel,ver($cancel),'No longer needed',$plan);
 ok((float)$b->getProjectDetail($p)['actual_amount']===170.0,'Cancellation releases only unpaid reservation');
 no(fn()=>$o->cancel($cancel,ver($cancel),'Again',$plan),'Cannot cancel twice');
 ok(!$b->deleteProject($p,$plan),'Budget with work history cannot be erased');
 $o->projectProgress($p,'completed',100,'Work completed',$plan);
 no(fn()=>$o->create($p,'direct','After closure',1,$due,$plan,token()),'Cannot create expenses for completed work');
 $o->projectProgress($p,'in_progress',80,'Reopened for followup',$plan);
 $b->returnBudget($ip,0,100,'Unused income allocation',$plan,'income');
 $finance=actor('finance');$i->save('edit',$receipt,'Adjusted actual receipt',500,date('Y-m-d'),$finance,'TEST-'.bin2hex(random_bytes(8)),bin2hex(random_bytes(16)));
 ok($b->getCentralFundSummary($yearId,2)['income']['remaining']===0.0,'Receipt correction respects allocated income');
 no(fn()=>$i->save('edit',$receipt,'Too low',499,date('Y-m-d'),$finance,'TEST-'.bin2hex(random_bytes(8)),bin2hex(random_bytes(16))),'Cannot lower receipt below allocation');
 no(fn()=>$i->save('delete',$receipt,'',0,null,$finance),'Cannot delete allocated receipt');
 ok((int)val('SELECT COUNT(*) FROM central_fund_transactions WHERE income_id=?',[$receipt])===1,'Receipt edits never duplicate central credit');
 $s=$o->summary();ok($s['income']['paid']===100.0&&$s['income']['cash']===400.0,'Income dashboard paid and cash reconcile');
 ok($s['actual']['paid']===170.0&&$s['actual']['cash']===430.0,'Budget dashboard paid and cash reconcile');
 ok($s['income']['unpaid']===0.0&&$s['actual']['unpaid']===0.0,'Paid and cancelled requests leave no unpaid commitment');
 $plan=actor('plan');$fy->change('close',$yearId,$plan);
 no(fn()=>$o->create($ip,'direct','Closed year',1,$due,$plan,token()),'Closed year rejects new operations');
 no(fn()=>$i->save('add',0,'Wrong actor',1,date('Y-m-d'),$plan),'Plan cannot record finance receipts');
 $admin=actor('admin');$fy->change('add',$year+1,$admin);$openYear=Database::yearId();$finance=actor('finance');$i->save('add',0,'UI fixture receipt',1000,date('Y-m-d'),$finance,'TEST-'.bin2hex(random_bytes(8)),bin2hex(random_bytes(16)));
 $plan=actor('plan');$b->addCentralFundTransaction($openYear,1,'actual','add',1000,'UI fixture budget',null,$plan);
 $b->addCentralFundTransaction($openYear,1,'estimated','add',1000,'UI estimated fixture',null,$plan);$b->addProject($ec,'UI estimated fixture',100,0,$plan,1,null,null,null,null,null,'estimated');
 $fixture=$b->addProject($ac,'UI procurement fixture',0,500,$plan,1);$fixtureIncome=$b->addProject($ic,'UI income fixture',0,500,$plan,2,null,null,null,null,null,'income');
 $o->create($fixture,'procurement','UI procurement request',100,$due,$plan,token());$o->create($fixtureIncome,'direct','UI direct request',50,$due,$plan,token());
 echo "
$passed workflow checks passed.
";
}catch(Throwable $e){fwrite(STDERR,(string)$e."\n");exit(1);}
