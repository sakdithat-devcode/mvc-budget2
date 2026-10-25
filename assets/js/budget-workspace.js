
(() => {
document.addEventListener('DOMContentLoaded',()=>{
 const root=document.querySelector('.budget-workspace');if(!root)return;const scope=root.dataset.budgetScope;
 const search=document.getElementById('budgetSearch'),category=document.getElementById('budgetCategoryFilter');
 function filter(){const term=search.value.trim().toLocaleLowerCase('th');let visible=0;
  root.querySelectorAll('.budget-group').forEach(group=>{const eligible=!category.value||group.dataset.categoryId===category.value;
   const rows=Array.from(group.querySelectorAll('.budget-project-row'));
   const matches=new Set(rows.filter(row=>(row.dataset.search||'').includes(term)).map(row=>row.dataset.family));
   rows.forEach(row=>{row.hidden=!eligible||!matches.has(row.dataset.family);if(!row.hidden)visible++;});
   group.hidden=!eligible||(term!==''&&matches.size===0);
  });
  document.getElementById('budgetNoResults').hidden=visible>0||(!term&&!category.value);
  document.getElementById('budgetFilterStatus').textContent=term||category.value?'ผลการค้นหา '+visible+' แถว':'';
 }
 search.addEventListener('input',filter);category.addEventListener('change',filter);
 const form=document.getElementById('workspaceProjectForm');
 const set=(name,value)=>{const input=form?.elements.namedItem(name);if(input)input.value=value??'';};
 document.querySelectorAll('[data-create-project]').forEach(button=>button.addEventListener('click',()=>{
  form.reset();if(scope==='income')set('funding_source_id','2');set('action','project_create');set('project_id','');set('category_id',button.dataset.category||'');set('budget_amount','0.00');
  document.getElementById('projectModalTitle').textContent='เพิ่มโครงการ'+(scope==='estimated'?'งบประมาณการ':(scope==='income'?'งบรายได้':'งบจริง'));
  form.elements.namedItem('budget_amount').readOnly=false;form.querySelectorAll('option[disabled]').forEach(option=>option.disabled=false);
 }));
 document.querySelectorAll('[data-edit-project]').forEach(button=>button.addEventListener('click',()=>{
  const p=JSON.parse(button.dataset.editProject);form.reset();set('action','project_edit');set('project_id',p.id);
  ['name','category_id','funding_source_id','other_funding_source','parent_id','start_date','end_date','budget_amount'].forEach(name=>set(name,p[name]));
  document.getElementById('projectModalTitle').textContent='แก้ไขโครงการ'+(scope==='estimated'?'งบประมาณการ':(scope==='income'?'งบรายได้':'งบจริง'));
  form.elements.namedItem('budget_amount').readOnly=p.is_parent;
  Array.from(form.elements.namedItem('parent_id').options).forEach(option=>option.disabled=option.value===String(p.id));
 }));
 document.getElementById('workspaceParent')?.addEventListener('change',event=>{const option=event.target.selectedOptions[0];if(option?.value){set('category_id',option.dataset.category);set('funding_source_id',option.dataset.source==='0'?'':option.dataset.source);}});
 document.querySelectorAll('[data-return-project]').forEach(button=>button.addEventListener('click',()=>{
  const p=JSON.parse(button.dataset.returnProject),form=document.getElementById('workspaceReturnForm');form.reset();form.elements.namedItem('project_id').value=p.id;
  document.getElementById('returnProjectName').textContent=p.name;
  document.getElementById('returnProjectMax').textContent=Number(p.return_max).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
 }));
 document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!confirm(form.dataset.confirm))event.preventDefault();}));
 document.getElementById('fundHistoryModal')?.addEventListener('show.bs.modal',async()=>{
  const body=document.getElementById('workspaceHistoryBody'),status=document.getElementById('workspaceHistoryStatus');body.replaceChildren();status.textContent='กำลังโหลดประวัติกองกลาง…';
  try{
   const response=await fetch('../../actions/api/get_central_fund_history.php?amount_type='+encodeURIComponent(scope),{headers:{Accept:'application/json'}});
   const result=await response.json();if(!response.ok||result.status!=='success')throw new Error(result.message||'โหลดประวัติไม่สำเร็จ');
   status.textContent=result.data.length?'':'ยังไม่มีรายการกองกลางของชุดงบนี้';
   result.data.forEach(item=>{
    const row=document.createElement('tr');
    [item.created_at_formatted,item.description,item.funding_source_name,(item.sign||'')+item.amount_formatted].forEach((value,index)=>{const td=document.createElement('td');td.textContent=value||'-';if(index===3)td.className='text-end';row.append(td);});
    const td=document.createElement('td');
    if(item.transaction_type==='add'&&!item.project_id&&scope!=='income'&&document.getElementById('fundModal')){
     const f=document.createElement('form');f.method='POST';f.action='../../actions/plan/budget_workspace.php';
     Object.entries({budget_scope:scope,action:'fund_delete',ledger_id:item.id,csrf_token:document.querySelector('meta[name="csrf-token"]').content}).forEach(([name,value])=>{const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;f.append(input);});
     const button=document.createElement('button');button.className='btn btn-sm btn-outline-danger';button.textContent='ลบรายการ';f.append(button);f.addEventListener('submit',event=>{if(!confirm('ยืนยันลบรายการเพิ่มเงินของชุดงบนี้? ระบบจะตรวจยอดคงเหลืออีกครั้ง'))event.preventDefault();});td.append(f);
    }row.append(td);body.append(row);
   });
  }catch(error){status.textContent=error.message+' — ปิดหน้าต่างแล้วลองเปิดอีกครั้ง';}
 });
});
})();
