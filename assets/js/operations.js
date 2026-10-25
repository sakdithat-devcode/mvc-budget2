document.addEventListener('DOMContentLoaded',()=>{
 const status=document.querySelector('[data-live-operations]');if(!status)return;
 let busy=false;
 setInterval(async()=>{
  if(busy||document.hidden||document.activeElement?.closest('form'))return;busy=true;
  try{const response=await fetch(location.href,{headers:{'X-Requested-With':'XMLHttpRequest','Cache-Control':'no-cache'}});
   if(!response.ok)throw Error();const doc=new DOMParser().parseFromString(await response.text(),'text/html');
   for(const id of ['operationsFinance','operationsTable','operationsProjects']){const next=doc.getElementById(id),old=document.getElementById(id);if(!next||!old)throw Error();old.replaceWith(next);}
   status.textContent='ตรวจข้อมูลล่าสุด '+new Date().toLocaleString('th-TH')+' · ตรวจซ้ำทุก 15 วินาที';
  }catch{status.textContent='ติดต่อระบบไม่ได้ ข้อมูลที่แสดงอาจยังไม่อัปเดต กรุณาโหลดหน้าใหม่';}
  finally{busy=false;}
 },15000);
});
