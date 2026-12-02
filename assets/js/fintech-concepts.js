document.addEventListener('DOMContentLoaded', () => {
    const byId = id => document.getElementById(id);
    const projects = new Map([
        ['พัฒนาห้องปฏิบัติการ', 32000000],
        ['บริการวิชาการ', 18000000],
        ['กิจกรรมนักศึกษา', 15000000]
    ]);
    const records = [
        [1049,'วัสดุวิทยาศาสตร์','พัฒนาห้องปฏิบัติการ',4685000,'plan','procurement'],
        [1048,'ค่าตอบแทนวิทยากร','บริการวิชาการ',1800000,'finance','direct'],
        [1047,'อุปกรณ์อบรมวิชาชีพ','บริการวิชาการ',7250000,'supply','procurement'],
        [1046,'ค่าอาหารกิจกรรมปฐมนิเทศ','กิจกรรมนักศึกษา',2850000,'done','direct'],
        [1045,'ซ่อมเครื่องมือวัด','พัฒนาห้องปฏิบัติการ',6400000,'done','procurement'],
        [1044,'ค่าพิมพ์เอกสารกิจกรรม','กิจกรรมนักศึกษา',1260000,'finance','direct'],
        [1043,'วัสดุฝึกปฏิบัติ','พัฒนาห้องปฏิบัติการ',3520000,'done','procurement'],
        [1042,'ยืมเงินจัดกิจกรรม','กิจกรรมนักศึกษา',780000,'finance','loan'],
        [1041,'จัดซื้ออุปกรณ์ห้องเรียน','บริการวิชาการ',3950000,'plan','procurement']
    ].map(([id,name,project,amount,status,route])=>({id,name,project,amount,status,route}));
    const statuses = {
        supply:['รอพัสดุ','info'],
        plan:['รอตัดงบ','warning'],
        finance:['รอโอน','info'],
        done:['เสร็จสิ้น','success']
    };
    const types = {procurement:'จัดซื้อ', direct:'จ่ายตรง', loan:'เงินยืม'};
    const workspaces = {
        tracking:['ติดตามรายการ','ตรวจยอดและสถานะก่อนเปิดรายละเอียด','รายการเบิกจ่าย','สร้างรายการ'],
        operations:['งานโครงการ','ดูงานจัดซื้อและจ่ายตรงตามคิวของแต่ละฝ่าย','คิวงานโครงการ','สร้างรายการ'],
        budget:['งบจริง','ตรวจวงเงินจัดสรรและยอดตัดงบของโครงการ','รายการที่ใช้งบจริง','จัดสรรงบ']
    };
    const formatter = new Intl.NumberFormat('th-TH',{style:'currency',currency:'THB',minimumFractionDigits:2});
    const money = cents => formatter.format(cents/100);
    const rows = byId('previewRecords');
    const search = byId('previewSearch');
    const filter = byId('previewStatus');
    const editor = byId('previewModal');
    const details = byId('previewDetails');
    const form = byId('previewForm');
    const editModal = bootstrap.Modal.getOrCreateInstance(editor);
    const detailModal = bootstrap.Modal.getOrCreateInstance(details);
    const inspectorVisible = () => document.body.classList.contains('concept-c') && matchMedia('(min-width: 992px)').matches;
    const pageSize = 6;
    let active = 'tracking';
    let page = 1;
    let nextId = 1050;
    let selected = records[0];
    let editing = null;
    let allocation = false;
    let modalTrigger = null;

    function node(tag,text,className) {
        const el = document.createElement(tag);
        if (text !== null) el.textContent = text;
        if (className) el.className = className;
        return el;
    }
    function drawTotals() {
        const allocated = [...projects.values()].reduce((sum,value)=>sum+value,0);
        const reserved = records.filter(row=>['finance','done'].includes(row.status)).reduce((sum,row)=>sum+row.amount,0);
        const paid = records.filter(row=>row.status==='done').reduce((sum,row)=>sum+row.amount,0);
        byId('previewAllocated').textContent=money(allocated);
        byId('previewReserved').textContent=money(reserved);
        byId('previewPaid').textContent=money(paid);
        byId('previewBalance').textContent=money(allocated-reserved);
        const usage=allocated?Math.round(reserved/allocated*100):0;
        byId('previewMeter').style.width=Math.min(usage,100)+'%';
        byId('previewUtilization').textContent='ตัดงบแล้ว '+usage+'% ของยอดจัดสรร';
    }
    function renderDetails(target, record) {
        if (!record) {
            target.replaceChildren(node('p','เลือกรายการเพื่อดูยอดและสถานะ','ds-caption'));
            return;
        }
        const title=node('strong',record.name);
        const subtitle=node('p','#'+record.id+' · '+record.project,'ds-caption mb-0');
        const summary=node('dl',null,'concept-record-details');
        const allocated=projects.get(record.project);
        const projectReserved=records.filter(item=>item.project===record.project&&['finance','done'].includes(item.status)).reduce((sum,item)=>sum+item.amount,0);
        for (const [label,value] of [
            ['สถานะ',statuses[record.status][0]],['ประเภท',types[record.route]],['ยอดรายการ',money(record.amount)],
            ['งบโครงการ',money(allocated)],['คงเหลือโครงการ',money(allocated-projectReserved)]
        ]) summary.append(node('dt',label),node('dd',value));
        target.replaceChildren(title,subtitle,summary);
    }
    function openDetails(record,trigger) {
        selected=record;
        renderDetails(byId('previewInspector'),record);
        for (const row of rows.children) row.dataset.selected=String(row.dataset.id===String(record.id)&&inspectorVisible());
        if (inspectorVisible()) return;
        modalTrigger=trigger;
        renderDetails(byId('previewDetailsBody'),record);
        detailModal.show();
    }
    function openEditor(record,trigger,useAllocation=false) {
        editing=record;modalTrigger=trigger;allocation=useAllocation;form.reset();
        byId('previewModalTitle').textContent=allocation?'จัดสรรงบโครงการ':record?'แก้ไขรายการ':'สร้างรายการ';
        const name=byId('previewName'),route=byId('previewRoute');
        for (const control of [name,route]) {
            control.disabled=allocation;
            control.parentElement.hidden=allocation;
        }
        name.value=record?.name??'';
        byId('previewProject').value=record?.project??'';
        byId('previewAmount').value=record?String(record.amount/100):'';
        route.value=record?.route??'procurement';
        editModal.show();
    }
    function recordRow(record) {
        const row=node('tr',null);
        row.dataset.id=String(record.id);
        row.dataset.selected=String(inspectorVisible()&&selected?.id===record.id);
        const label=node('td',null),status=node('td',null),amount=node('td',money(record.amount),'ds-numeric'),actions=node('td',null);
        const title=node('button',record.name,'record-title');
        title.type='button';title.addEventListener('click',()=>openDetails(record,title));
        label.append(title,node('small','#'+record.id+' · '+types[record.route]+' · '+record.project,'record-meta'));
        const badge=node('span',statuses[record.status][0],'ds-status');
        badge.dataset.tone=statuses[record.status][1];status.append(badge);
        const dropdown=node('div',null,'dropdown');
        const trigger=node('button','⋯','btn btn-outline-secondary btn-row');
        trigger.type='button';trigger.dataset.bsToggle='dropdown';trigger.setAttribute('aria-label','คำสั่งสำหรับ '+record.name);trigger.setAttribute('aria-expanded','false');
        const menu=node('ul',null,'dropdown-menu dropdown-menu-end');
        const addAction=(text,handler)=>{
            const item=node('li',null),button=node('button',text,'dropdown-item');
            button.type='button';button.addEventListener('click',()=>handler(record,trigger));item.append(button);menu.append(item);
        };
        addAction('ดูรายละเอียด',openDetails);
        if (['supply','plan'].includes(record.status)) addAction('แก้ไขตัวอย่าง',openEditor);
        dropdown.append(trigger,menu);actions.append(dropdown);
        row.append(label,status,amount,actions);
        return row;
    }
    function renderTable() {
        const query=search.value.trim().toLocaleLowerCase();
        const visible=records.filter(row=>(active==='tracking'||row.route!=='loan')
            &&(!filter.value||row.status===filter.value)
            &&[row.id,row.name,row.project,types[row.route]].join(' ').toLocaleLowerCase().includes(query));
        const pages=Math.max(1,Math.ceil(visible.length/pageSize));
        page=Math.min(page,pages);
        const slice=visible.slice((page-1)*pageSize,page*pageSize);
        rows.replaceChildren(...slice.map(recordRow));
        byId('previewEmpty').hidden=visible.length>0;
        byId('previewCount').textContent=visible.length+' รายการ';
        byId('previewPageLabel').textContent='หน้า '+page+' จาก '+pages;
        byId('previewPrev').disabled=page===1;
        byId('previewNext').disabled=page===pages;
        renderDetails(byId('previewInspector'),slice.find(r=>r.id===selected?.id)??null);
    }
    for (const trigger of document.querySelectorAll('[data-workspace]')) {
        trigger.addEventListener('click',()=>{
            active=trigger.dataset.workspace;page=1;search.value='';filter.value='';
            for (const item of document.querySelectorAll('[data-workspace]')) {
                if(item===trigger)item.setAttribute('aria-current','page');else item.removeAttribute('aria-current');
            }
            const [title,subtitle,list,action]=workspaces[active];
            byId('previewTitle').textContent=title;byId('previewCrumb').textContent=title;
            byId('previewSubtitle').textContent=subtitle;byId('previewListTitle').textContent=list;byId('previewCreate').textContent=action;
            bootstrap.Offcanvas.getInstance(byId('conceptSidebar'))?.hide();
            renderTable();
        });
    }
    byId('previewFilters').addEventListener('submit',event=>{event.preventDefault();page=1;renderTable();});
    byId('previewFilters').addEventListener('reset',()=>requestAnimationFrame(()=>{page=1;renderTable();}));
    for(const field of [search,filter])field.addEventListener('input',()=>{page=1;renderTable();});
    byId('previewPrev').addEventListener('click',()=>{page--;renderTable();});
    byId('previewNext').addEventListener('click',()=>{page++;renderTable();});
    byId('previewCreate').addEventListener('click',event=>openEditor(null,event.currentTarget,active==='budget'));
    editor.addEventListener('shown.bs.modal',()=>byId(allocation?'previewProject':'previewName').focus());
    details.addEventListener('shown.bs.modal',()=>details.querySelector('.btn-close').focus());
    for (const modal of [editor,details]) modal.addEventListener('hidden.bs.modal',()=>{
        if(modalTrigger?.isConnected)modalTrigger.focus();
        else byId('previewCreate').focus();
    });
    form.addEventListener('submit',event=>{
        event.preventDefault();
        const project=byId('previewProject').value;
        const cents=Math.round(Number(byId('previewAmount').value)*100);
        if (!projects.has(project)||!Number.isSafeInteger(cents)||cents<1)return;
        if (allocation) {
            projects.set(project,projects.get(project)+cents);
        } else {
            const name=byId('previewName').value.trim(),route=byId('previewRoute').value;
            if(!name){byId('previewName').focus();return;}
            const entry={name,project,amount:cents,route,status:route==='direct'?'finance':'supply'};
            if(editing)Object.assign(editing,entry);
            else {selected={id:nextId++,...entry};records.unshift(selected);}
            page=1;search.value='';filter.value='';
        }
        editModal.hide();
        byId('previewFeedback').textContent=allocation?'เพิ่มวงเงินในต้นแบบแล้ว':'บันทึกรายการในต้นแบบแล้ว';
        drawTotals();renderTable();
    });
    drawTotals();
    renderTable();
});
