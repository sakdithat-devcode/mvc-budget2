const assert=require('node:assert/strict'),cp=require('child_process');
const base='http://127.0.0.1:8097';let passed=0;
function check(ok,label){assert.ok(ok,label);passed++;console.log('PASS: '+label);}
const token=html=>/name="csrf_token" value="([^"]+)"/.exec(html)?.[1];
async function session(role){
 let cookie='';async function req(route,body){
  const r=await fetch(base+route,{method:body?'POST':'GET',headers:{Cookie:cookie,...(body?{'Content-Type':'application/x-www-form-urlencoded'}:{})},body:body?new URLSearchParams(body):undefined,redirect:'manual'});
  const c=r.headers.get('set-cookie');if(c)cookie=c.split(';')[0];return {status:r.status,location:r.headers.get('location'),html:await r.text()};
 }
 let p=await req('/auth/login.php');const r=await req('/auth/process.php',{username:'test_'+role,password:'Test-only-password-2026!',csrf_token:token(p.html)});
 check(r.status===302,'Login '+role);return req;
}
function db(id){const php="<?php putenv('DB_NAME=mvc_budget_test');require 'config/db.php';echo json_encode(Database::row($conn,'SELECT o.*,COALESCE((SELECT SUM(amount) FROM operation_payments WHERE request_id=o.id),0) paid FROM operation_requests o WHERE id=?',["+(+id)+"]));";const r=cp.spawnSync('C:/xampp/php/php.exe',[],{input:php,encoding:'utf8'});if(r.status)throw Error(r.stderr);return JSON.parse(r.stdout);}
async function post(req,id,action,fields={}){
 const p=await req('/views/shared/operation_detail.php?id='+id);check(p.status===200,'Detail '+action);
 const version=/name="version" value="(\d+)"/.exec(p.html)?.[1];
 const r=await req('/actions/operations/save.php',{id,action,version,csrf_token:token(p.html),...fields});check(r.status===302,'POST '+action);return {version,csrf:token(p.html)};
}
(async()=>{
 const plan=await session('plan'),supply=await session('supply'),finance=await session('finance'),director=await session('director');
 let p=await plan('/views/shared/operations.php');
 check(p.status===200&&p.html.includes('name="route"'),'Plan sees request form');
 const income=/<option value="(\d+)">\[งบรายได้\]/.exec(p.html)?.[1],budget=/<option value="(\d+)">\[งบประมาณ\]/.exec(p.html)?.[1];
 check(!!income&&!!budget,'Income and budget projects are separate options');
 const stamp=Date.now().toString(),due=new Date().toISOString().slice(0,10);
 let r=await plan('/actions/operations/save.php',{action:'create',project_id:income,route:'direct',title:'HTTP direct '+stamp,amount:'20.00',due_date:due,command_token:'a'+stamp.padStart(31,'0'),csrf_token:token(p.html)});
 const direct=+(r.location?.match(/id=(\d+)/)?.[1]||0);check(direct>0&&db(direct).stage==='finance','Plan creates income direct request');
 await post(supply,direct,'pay',{amount:'1',reference_no:'FORBIDDEN',paid_date:due,note:'Wrong role',command_token:'b'+stamp.padStart(31,'0')});check(+db(direct).paid===0,'Supply cannot pay direct expense');
 const first=await post(finance,direct,'pay',{amount:'10',reference_no:'D1-'+stamp,paid_date:due,note:'First half',command_token:'c'+stamp.padStart(31,'0')});
 check(+db(direct).paid===10&&db(direct).stage==='finance','Direct partial payment remains open');
 await finance('/actions/operations/save.php',{id:direct,action:'pay',version:first.version,csrf_token:first.csrf,amount:'10',reference_no:'STALE-'+stamp,paid_date:due,note:'Stale',command_token:'d'+stamp.padStart(31,'0')});
 check(+db(direct).paid===10,'HTTP stale form cannot double pay');
 await post(finance,direct,'pay',{amount:'10',reference_no:'D2-'+stamp,paid_date:due,note:'Second half',command_token:'e'+stamp.padStart(31,'0')});
 check(db(direct).stage==='completed'&&+db(direct).paid===20,'Direct payment completes at full amount');
 p=await plan('/views/shared/operations.php');
 r=await plan('/actions/operations/save.php',{action:'create',project_id:budget,route:'procurement',title:'HTTP procurement '+stamp,amount:'30',due_date:due,command_token:'f'+stamp.padStart(31,'0'),csrf_token:token(p.html)});
 const purchase=+(r.location?.match(/id=(\d+)/)?.[1]||0);check(purchase>0&&db(purchase).owner_role==='supply','Procurement starts with plan and moves to supply');
 const incoming=await supply('/views/shared/operation_detail.php?id='+purchase);
 check(incoming.html.includes('name="delivery_final"')&&!incoming.html.includes('name="attachment_file"'),'Supply confirms actual cost without document steps');
 await post(supply,purchase,'receive',{amount:'25',delivery_final:'1'});
 check(db(purchase).stage==='plan_cut'&&+db(purchase).reserved_amount===0,'Completed purchase awaits budget cut without reserving');
 p=await finance('/views/shared/operations.php?owner=payable');
 check(!p.html.includes('HTTP procurement '+stamp),'Finance queue excludes purchases awaiting plan');
 p=await plan('/views/shared/operations.php?stage=plan_cut');
 check(p.html.includes('HTTP procurement '+stamp),'Purchase appears in plan budget-cut queue');
 await post(plan,purchase,'cut_budget');
 check(db(purchase).stage==='finance'&&+db(purchase).reserved_amount===25,'Plan cuts actual purchased amount and sends to finance');
 await post(finance,purchase,'pay',{amount:'25',reference_no:'P1-'+stamp,paid_date:due,command_token:'1'+stamp.padStart(31,'0')});
 check(db(purchase).stage==='completed'&&+db(purchase).paid===25,'Finance completes purchase after plan cuts budget');
 p=await director('/views/director/index_director.php');check(p.status===200&&p.html.includes('HTTP procurement '+stamp),'Director sees new work on home dashboard');
 check(!p.html.includes('action="../../actions/operations/save.php"'),'Director has no operation mutation forms');
 r=await director('/actions/operations/save.php',{action:'cancel',id:purchase,version:db(purchase).version,csrf_token:token(p.html),note:'Forbidden'});
 check(r.status===403,'Director POST denied server-side');
 r=await plan('/actions/operations/save.php',{action:'create',project_id:budget});check(r.status===403,'Missing CSRF denied');
 for(const [role,req] of [['plan',plan],['finance',finance],['supply',supply],['director',director]]){p=await req('/views/shared/income_projects.php');check(p.status===200,role+' can read independent income projects');}

 p=await finance('/views/finance/manage_incomes.php');
 const receiptToken=/name="receipt_token" value="([^"]+)"/.exec(p.html)?.[1];check(!!receiptToken,'Income receipt form provides idempotency token');
 const receiptBody={action:'add',amount:'10',description:'HTTP receipt '+stamp,date_received:due,receipt_reference:'HTTP-R-'+stamp,receipt_token:receiptToken,csrf_token:token(p.html)};
 await finance('/actions/finance/manage_income.php',receiptBody);
 await finance('/actions/finance/manage_income.php',receiptBody);
 const query=()=>{const php="<?php putenv('DB_NAME=mvc_budget_test');require 'config/db.php';echo json_encode(Database::row($conn,'SELECT COUNT(*) n,COALESCE(MAX(id),0) id FROM incomes WHERE receipt_reference=?',["+JSON.stringify('HTTP-R-'+stamp)+"]));";return JSON.parse(cp.spawnSync('C:/xampp/php/php.exe',[],{input:php,encoding:'utf8'}).stdout);};
 const receipt=query();check(+receipt.n===1,'Repeated HTTP receipt submission creates one receipt');
 p=await plan('/views/plan/manage_income.php');
 const category=/data-category-id="(\d+)"/.exec(p.html)?.[1];check(!!category,'Independent income category available');
 r=await plan('/actions/plan/budget_workspace.php',{action:'project_create',budget_scope:'income',category_id:category,name:'HTTP_income_project_'+stamp,budget_amount:'5',funding_source_id:'2',csrf_token:token(p.html)});
 check(r.status===302&&r.location.endsWith('manage_income.php'),'Income project creation returns to independent income menu');
 p=await plan('/views/plan/manage_income.php');
 const created=[...p.html.matchAll(/data-edit-project="([^"]+)"/g)].map(m=>JSON.parse(m[1].replaceAll('&quot;','"').replaceAll('&#039;',"'").replaceAll('&amp;','&'))).find(x=>x.name==='HTTP_income_project_'+stamp);
 check(!!created&&+created.budget_amount===5,'Income project form allocates only income');
 const actual=await plan('/views/plan/manage_actual.php');check(!actual.html.includes('HTTP_income_project_'+stamp),'Income project never appears in budget menu');
 await plan('/actions/plan/budget_workspace.php',{action:'project_delete',budget_scope:'income',project_id:created.id,csrf_token:token(p.html)});
 p=await finance('/views/finance/manage_incomes.php');await finance('/actions/finance/manage_income.php',{action:'delete',id:receipt.id,csrf_token:token(p.html)});
 check(+query().n===0,'Unused HTTP receipt can be reversed after project refund');

 console.log(passed+' HTTP workflow checks passed.');
})().catch(e=>{console.error(e);process.exit(1);});
