document.addEventListener('DOMContentLoaded', () => {
    const byId = id => document.getElementById(id);
    const projects = new Map([
        ['พัฒนาห้องปฏิบัติการ', 32000000],
        ['บริการวิชาการและอบรมวิชาชีพ', 18000000],
        ['กิจกรรมนักศึกษา', 15000000]
    ]);
    const [lab, training, students] = projects.keys();
    const data = [
        [1049,'จัดซื้อวัสดุวิทยาศาสตร์',lab,4685000,'pending_plan','purchase','2026-11-30'],
        [1048,'ค่าตอบแทนวิทยากร',training,1800000,'pending_finance','purchase','2026-11-30'],
        [1047,'อุปกรณ์อบรมวิชาชีพ',training,7250000,'pending_supply','purchase','2026-11-29'],
        [1046,'ค่าอาหารกิจกรรมปฐมนิเทศ',students,2850000,'completed','purchase','2026-11-28'],
        [1045,'ซ่อมเครื่องมือวัดและสอบเทียบอุปกรณ์ห้องปฏิบัติการ',lab,6400000,'completed','purchase','2026-11-27'],
        [1044,'ค่าพิมพ์เอกสารประกอบการอบรม',training,1260000,'pending_finance','purchase','2026-11-27'],
        [1043,'วัสดุฝึกปฏิบัติประจำภาคเรียน',lab,3520000,'completed','purchase','2026-11-26'],
        [1042,'ยืมเงินจัดกิจกรรมนักศึกษา',students,780000,'pending_plan_clear','borrow_project','2026-11-25'],
        [1041,'เดินทางไปราชการเพื่อประชุมวิชาการ',training,940000,'pending_finance','borrow_trip','2026-11-24'],
        [1040,'จัดซื้อหนังสือและอุปกรณ์ห้องเรียน',lab,3950000,'pending_plan','purchase','2026-11-23'],
        [1039,'เงินยืมสำหรับดำเนินกิจกรรม',students,1200000,'pending_supply','borrow','2026-11-22'],
        [1038,'ซ่อมบำรุงอุปกรณ์จัดกิจกรรม',students,560000,'rejected','purchase','2026-11-21']
    ].map(([id,title,project,amount,status,type,date])=>({id,title,project,amount,status,type,date}));
    const statuses = {
        pending_supply:['รอพัสดุ','info','พัสดุ'],
        pending_plan:['รอตัดงบ','warning','งานแผน'],
        pending_finance:['รอโอน','info','การเงิน'],
        pending_plan_clear:['รอเคลียร์เงินยืม','warning','งานแผน'],
        completed:['เสร็จสิ้น','success','—'],
        rejected:['ตีกลับ','danger','—']
    };
    const types = {purchase:'จัดซื้อ',borrow:'เงินยืม',borrow_project:'เงินยืมโครงการ',borrow_trip:'เงินยืมไปราชการ'};
    const tabs = [
        ['', 'ทั้งหมด', () => true],
        ['pending_supply','รอพัสดุ', row => row.status==='pending_supply'],
        ['pending_plan','รอแผน', row => ['pending_plan','pending_plan_clear'].includes(row.status)],
        ['pending_finance','รอโอน', row => row.status==='pending_finance'],
        ['completed','เสร็จสิ้น', row => row.status==='completed'],
        ['rejected','ตีกลับ', row => row.status==='rejected']
    ];
    const baht = new Intl.NumberFormat('th-TH',{style:'currency',currency:'THB',minimumFractionDigits:2});
    const calendar = new Intl.DateTimeFormat('th-TH',{day:'numeric',month:'short',year:'numeric',timeZone:'Asia/Bangkok'});
    const money = cents => baht.format(cents/100);
    const date = value => calendar.format(new Date(value+'T12:00:00+07:00'));
    const reserved = row => ['pending_finance','pending_plan_clear','completed'].includes(row.status);
    const paid = row => ['pending_plan_clear','completed'].includes(row.status);
    const sum = (items, condition) => items.filter(condition).reduce((total,row)=>total+row.amount,0);
    const list = byId('ledgerRows');
    const search = byId('ledgerSearch');
    const type = byId('ledgerType');
    const dialogue = byId('ledgerDetail');
    const shell = document.querySelector('.ledger-shell');
    const collapse = byId('ledgerCollapse');
    const theme = byId('ledgerTheme');
    const pageSize = 8;
    let active = tabs[0];
    let page = 1;
    let origin = null;

    function element(tag,text,className) {
        const node = document.createElement(tag);
        if (text !== null) node.textContent = text;
        if (className) node.className = className;
        return node;
    }
    function setMode(button,activeLabel,inactiveLabel,value) {
        const label=value?activeLabel:inactiveLabel;
        button.setAttribute('aria-label',label);
        button.title=label;
    }
    collapse.addEventListener('click',()=>{
        const collapsed=shell.dataset.collapsed!=='true';
        shell.dataset.collapsed=String(collapsed);
        collapse.setAttribute('aria-expanded',String(!collapsed));
        setMode(collapse,'ขยายเมนู','ย่อเมนู',collapsed);
    });
    theme.addEventListener('click',()=>{
        const dark=theme.getAttribute('aria-pressed')!=='true';
        document.documentElement.dataset.theme=dark?'dark':'light';
        document.documentElement.dataset.bsTheme=dark?'dark':'light';
        theme.setAttribute('aria-pressed',String(dark));
        setMode(theme,'โหมดสว่าง','โหมดมืด',dark);
    });
    function badge(row) {
        const [label,tone]=statuses[row.status];
        const node=element('span',label,'ledger-badge');
        node.dataset.tone=tone;
        return node;
    }
    function totals() {
        const allocated=[...projects.values()].reduce((a,b)=>a+b,0);
        const cut=sum(data,reserved);
        const metrics={allocated,reserved:cut,paid:sum(data,paid),balance:allocated-cut};
        for(const [key,value] of Object.entries(metrics)) document.querySelector('[data-metric="'+key+'"]').textContent=money(value);
        const percent=Math.round(cut/allocated*100);
        const track=byId('ledgerTrack');
        track.setAttribute('aria-valuenow',String(percent));
        track.firstElementChild.style.width=percent+'%';
        byId('ledgerUsage').textContent='ตัดงบแล้ว '+percent+'%';
    }
    function definition(target,entries) {
        const rows=entries.map(([label,value])=>{
            const div=element('div',null);
            div.append(element('dt',label),element('dd',value));
            return div;
        });
        target.replaceChildren(...rows);
    }
    function openDetail(record,trigger) {
        origin=trigger;
        for(const row of list.children)row.dataset.selected=String(row.dataset.id===String(record.id));
        if(trigger.classList.contains('ledger-row-title'))trigger.setAttribute('aria-expanded','true');
        byId('ledgerDetailRef').textContent='รายการ #'+record.id;
        byId('ledger-detail-title').textContent=record.title;
        byId('ledgerDetailAmount').textContent=money(record.amount);
        byId('ledgerDetailStatus').replaceChildren(badge(record));
        definition(byId('ledgerDetailFields'),[
            ['ประเภทรายการ',types[record.type]],
            ['ฝ่ายรับผิดชอบ',statuses[record.status][2]],
            ['อัปเดตล่าสุด',date(record.date)]
        ]);
        const allocation=projects.get(record.project);
        const cut=sum(data,row=>row.project===record.project&&reserved(row));
        definition(byId('ledgerDetailProject'),[
            ['ชื่อโครงการ',record.project],
            ['จัดสรรแล้ว',money(allocation)],
            ['ตัดงบแล้ว',money(cut)],
            ['งบโครงการคงเหลือ',money(allocation-cut)]
        ]);
        dialogue.showModal();
        byId('ledgerClose').focus();
    }
    byId('ledgerClose').addEventListener('click',()=>dialogue.close());
    dialogue.addEventListener('close',()=>{
        for(const row of list.children)delete row.dataset.selected;
        if(origin?.isConnected){
            if(origin.classList.contains('ledger-row-title'))origin.setAttribute('aria-expanded','false');
            origin.focus();
        }else search.focus();
    });
    function buildRow(record) {
        const row=element('tr',null);
        row.dataset.id=String(record.id);
        const name=element('td',null);
        const title=element('button',record.title,'ledger-row-title');
        title.type='button';title.setAttribute('aria-haspopup','dialog');
        title.setAttribute('aria-controls','ledgerDetail');title.setAttribute('aria-expanded','false');
        title.addEventListener('click',()=>openDetail(record,title));
        name.append(title,element('small','#'+record.id+' · '+record.project,'ledger-row-meta'));
        const status=element('td',null);
        status.append(badge(record));
        const actions=element('td',null),dropdown=element('div',null,'dropdown');
        const menuButton=element('button',null,'ledger-icon');
        menuButton.type='button';menuButton.dataset.bsToggle='dropdown';
        menuButton.setAttribute('aria-label','คำสั่งสำหรับ '+record.title);
        menuButton.setAttribute('aria-expanded','false');
        menuButton.append(byId('ledgerDots').content.cloneNode(true));
        const menu=element('ul',null,'dropdown-menu dropdown-menu-end ledger-menu');
        for(const [label,handler] of [
            ['ดูรายละเอียด',()=>openDetail(record,menuButton)],
            ['กรองตามโครงการนี้',()=>{search.value=record.project;page=1;render();search.focus();}]
        ]){
            const item=element('li',null),button=element('button',label,'dropdown-item');
            button.type='button';
            button.addEventListener('click',()=>{
                bootstrap.Dropdown.getInstance(menuButton)?.hide();
                handler();
            });
            item.append(button);menu.append(item);
        }
        dropdown.append(menuButton,menu);actions.append(dropdown);
        row.append(name,status,element('td',date(record.date)),element('td',money(record.amount),'ledger-amount'),actions);
        return row;
    }
    function matching() {
        const term=search.value.trim().replace(/^#/,'').toLocaleLowerCase('th');
        return data.filter(row=>(!type.value||row.type===type.value)
            &&[row.id,row.title,row.project].join(' ').toLocaleLowerCase('th').includes(term));
    }
    function render() {
        const candidates=matching();
        const filtered=candidates.filter(active[2]);
        const pageCount=Math.max(1,Math.ceil(filtered.length/pageSize));
        page=Math.min(page,pageCount);
        const start=(page-1)*pageSize;
        const visible=filtered.slice(start,start+pageSize);
        list.replaceChildren(...visible.map(buildRow));
        byId('ledgerEmpty').hidden=filtered.length>0;
        byId('ledgerTotal').textContent=filtered.length+' รายการ';
        byId('ledgerRange').textContent=filtered.length?'แสดง '+(start+1)+'–'+(start+visible.length)+' จาก '+filtered.length+' รายการ':'0 รายการ';
        byId('ledgerPage').textContent=page+' / '+pageCount;
        byId('ledgerPrev').disabled=page===1;
        byId('ledgerNext').disabled=page===pageCount;
        for(const button of byId('ledgerTabs').children){
            const tab=tabs.find(item=>item[0]===button.dataset.status);
            button.setAttribute('aria-pressed',String(tab===active));
            button.querySelector('.ledger-count').textContent=candidates.filter(tab[2]).length;
        }
    }
    for(const tab of tabs){
        const button=element('button',null);
        button.type='button';button.dataset.status=tab[0];
        button.append(element('span',tab[1]),element('span','','ledger-count'));
        button.addEventListener('click',()=>{active=tab;page=1;render();});
        byId('ledgerTabs').append(button);
    }
    search.addEventListener('input',()=>{page=1;render();});
    type.addEventListener('change',()=>{page=1;render();});
    byId('ledgerClear').addEventListener('click',()=>{active=tabs[0];search.value='';type.value='';page=1;render();search.focus();});
    byId('ledgerPrev').addEventListener('click',()=>{page--;render();});
    byId('ledgerNext').addEventListener('click',()=>{page++;render();});
    totals();
    render();
});
