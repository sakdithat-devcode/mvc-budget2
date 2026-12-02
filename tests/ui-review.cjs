const fs=require('fs'),path=require('path'),http=require('http'),cp=require('child_process');
const root=path.resolve(__dirname,'..'), snapshots=new Map(), failures=[];
const views=[];
for(const dir of fs.readdirSync(path.join(root,'views')))for(const file of fs.readdirSync(path.join(root,'views',dir)))if(file.endsWith('.php'))views.push({file:'views/'+dir+'/'+file,role:dir==='shared' && file==='error_log.php'?'admin':(['plan','finance','supply','admin','director'].includes(dir)?dir:'plan')});
views.push({file:'views/plan/budget_project.php',role:'plan',scope:'estimated'});
views.push({file:'auth/login.php',role:'guest'});
for(const {file,role,scope} of views) {
 const out=cp.spawnSync('C:/xampp/php/php.exe',[path.join(__dirname,'render_ui.php'),file,role,scope||'actual'],{cwd:root,encoding:'utf8'});
 if(out.status!==0){failures.push(file+': '+out.stderr+' '+out.stdout);continue;}
 let data;try{data=JSON.parse(out.stdout);}catch{failures.push(file+': invalid preview output '+out.stdout.slice(0,200));continue;}
 const html=Buffer.from(data.html,'base64').toString('utf8');
 snapshots.set('/'+file+(scope?'?budget_scope='+scope:''),html);
 if(file.startsWith('views/') && (!html.includes('id="sidebarMenu"') || !html.includes('id="appSidebarToggle"') || !html.includes('/design/application.css'))) {
  failures.push(file+': shared application shell is missing');
 }
 for(const message of data.errors)failures.push(file+': '+message);
 data.scripts.forEach((source,index)=>{const check=cp.spawnSync(process.execPath,['--check'],{input:source,encoding:'utf8'});if(check.status!==0)failures.push(file+' script '+index+': '+check.stderr);});
 console.log('Rendered '+role+': '+file);
}
for(const stage of ['estimated','actual']) {
 const html=snapshots.get('/views/plan/manage_'+stage+'.php')||'';
 if(!html.includes('data-budget-scope="'+stage+'"')) failures.push(stage+': missing scope');
 if(!html.includes('name="budget_scope" value="'+stage+'"')) failures.push(stage+': missing scope on POST form');
 if(!html.includes('name="budget_amount"')) failures.push(stage+': missing single-stage amount field');
 if(html.includes('name="estimated_amount"') || html.includes('name="allocated_amount"'))failures.push(stage+': mixed amounts in form');
}
if(failures.length){console.error(failures.join('\n'));process.exit(1);}
console.log('PASS: '+snapshots.size+' views, inline JavaScript, CSRF, unique IDs, independent budget forms.');
if(!process.argv.includes('--serve'))process.exit(0);
const server=http.createServer((req,res)=>{
 const url=new URL(req.url,'http://127.0.0.1:8098');
 if(req.method!=='GET'){res.writeHead(405);res.end('Read-only UI preview');return;}
 const key=snapshots.has(url.pathname+'?budget_scope='+url.searchParams.get('budget_scope'))?url.pathname+'?budget_scope='+url.searchParams.get('budget_scope'):url.pathname;
 if(snapshots.has(key)){
  let html=snapshots.get(key);
  if(url.searchParams.get('theme')==='dark')html=html.replace('</body>','<script>document.addEventListener("DOMContentLoaded",()=>document.documentElement.setAttribute("data-theme","dark"));</script></body>');
  res.writeHead(200,{'Content-Type':'text/html; charset=utf-8'});res.end(html);return;
 }
 if(url.pathname.startsWith('/assets/') || url.pathname==='/docs/user-guide.html'){
  const target=path.resolve(root,'.'+decodeURIComponent(url.pathname));
  if(!target.startsWith(root+path.sep) || !fs.existsSync(target) || !fs.statSync(target).isFile()){res.writeHead(404);res.end();return;}
  const mime={'.css':'text/css','.js':'text/javascript','.html':'text/html','.png':'image/png','.jpg':'image/jpeg','.svg':'image/svg+xml'};
  res.writeHead(200,{'Content-Type':(mime[path.extname(target)]||'application/octet-stream')+'; charset=utf-8'});fs.createReadStream(target).pipe(res);return;
 }
 if(url.pathname.startsWith('/actions/')){res.writeHead(200,{'Content-Type':'application/json'});res.end('{"status":"preview","counts":{}}');return;}
 res.writeHead(404);res.end('Preview route not found');
});
server.listen(8098,'127.0.0.1',()=>console.log('Read-only rendered UI preview: http://127.0.0.1:8098'));
process.on('SIGINT',()=>server.close(()=>process.exit(0)));
