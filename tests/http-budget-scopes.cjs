// Only the dedicated test server is allowed; this script creates and soft-deletes test records.
const assert=require('node:assert/strict');
const base='http://127.0.0.1:8097';let cookie='',passed=0;
async function req(route,body){
 const r=await fetch(base+route,{method:body?'POST':'GET',headers:{Cookie:cookie,...(body?{'Content-Type':'application/x-www-form-urlencoded'}:{})},body:body?new URLSearchParams(body):undefined,redirect:'manual'});
 const set=r.headers.get('set-cookie');if(set)cookie=set.split(';')[0];
 const html=await r.text();return {status:r.status,html,location:r.headers.get('location')};
}
function check(ok,label){assert.ok(ok,label);passed++;console.log('PASS: '+label);}
function token(html){return /name="csrf_token" value="([^"]+)"/.exec(html)?.[1];}
async function page(stage){const p=await req('/views/plan/manage_'+stage+'.php');check(p.status===200,'Read '+stage);return p.html;}
async function post(stage,action,fields={}){
 const html=await page(stage),r=await req('/actions/plan/budget_workspace.php',{budget_scope:stage,action,csrf_token:token(html),...fields});
 check(r.status===302&&r.location.endsWith('manage_'+stage+'.php'),'Action returns to own scope: '+stage+' '+action);
 return await page(stage);
}
(async()=>{
 let r=await req('/auth/login.php');r=await req('/auth/process.php',{username:'test_plan',password:'Test-only-password-2026!',csrf_token:token(r.html)});
 check(r.status===302,'Test plan login');
 const marker='HTTP_scope_'+Date.now();let actual=await page('actual'),estimated=await page('estimated');
 check(actual.includes('data-budget-scope="actual"')&&estimated.includes('data-budget-scope="estimated"'),'Independent menu context');
 const actualPayload=/data-edit-project="([^"]+)"/.exec(actual);
 check(!!actualPayload,'Actual test fixture available');
 const project=JSON.parse(actualPayload[1].replaceAll('&quot;','"').replaceAll('&#039;',"'").replaceAll('&amp;','&'));
 const before=actual;
 let html=await post('estimated','project_delete',{project_id:project.id});
 check(html.includes('alert-danger'),'Cross-scope delete reports error');
 actual=await page('actual');check(actual.includes('id='+project.id+'"'),'Actual project remains after rejected cross-scope delete');
 html=await post('estimated','category_add',{name:marker});
 check(html.includes(marker),'Estimated category created');
 const category=new RegExp('<option value="(\\d+)">'+marker+'</option>').exec(html)?.[1];check(!!category,'New category selectable');
 check(!(await page('actual')).includes(marker),'Estimated category absent from actual menu');
 html=await post('estimated','project_create',{category_id:category,name:marker+'_project',budget_amount:'12.34',funding_source_id:1});
 check(html.includes(marker+'_project'),'Scoped project form creates estimate');
 const payload=[...html.matchAll(/data-edit-project="([^"]+)"/g)].map(m=>JSON.parse(m[1].replaceAll('&quot;','"').replaceAll('&#039;',"'").replaceAll('&amp;','&'))).find(p=>p.name===marker+'_project');check(!!payload,'Created estimate has own identity');
 html=await post('estimated','budget_return',{project_id:payload.id,return_amount:'2.34',reason:'HTTP scope test'});
 check(html.includes('value="estimated"'),'Return stays in estimated workspace');
 check(!(await page('actual')).includes(marker+'_project'),'Estimated project absent from actual menu');
 for(const stage of ['estimated','actual']){
   const history=await req('/actions/api/get_central_fund_history.php?amount_type='+stage);
   const json=JSON.parse(history.html);check(json.status==='success'&&json.data.every(x=>x.amount_type===stage),'History API filters '+stage);
 }
 await post('estimated','project_delete',{project_id:payload.id});
 await post('estimated','category_delete',{category_id:category});
 const bad=await req('/actions/plan/budget_workspace.php',{budget_scope:'actual',action:'category_add',name:'NoCSRF'});
 check(bad.status===403,'Unified action rejects missing CSRF');
 console.log(passed+' scoped HTTP checks passed.');
})().catch(e=>{console.error(e);process.exit(1);});
