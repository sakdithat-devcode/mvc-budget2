(() => {
    let nextId = 0;
    const fieldId = () => 'ui-field-' + (++nextId);
    const controlSelector = 'input:not([type="hidden"]),select,textarea';
    const modalTriggers = new WeakMap();
    function enhance(root = document) {
        root.querySelectorAll('label:not([for])').forEach(label => {
            if (label.querySelector(controlSelector)) return;
            const controls = label.parentElement.querySelectorAll(':scope > input:not([type="hidden"]),:scope > select,:scope > textarea,:scope > .input-group input');
            if (controls.length !== 1) return;
            const field = controls[0];
            if (!field.id) field.id = fieldId();
            label.htmlFor = field.id;
        });
        root.querySelectorAll('textarea:not([placeholder]),input:not([placeholder])').forEach(field => {
            if (field.disabled || field.readOnly || (field.tagName === 'INPUT' && !['text','search','number','email','tel','url','password'].includes(field.type))) return;
            const label = field.labels?.[0]?.textContent.replace(/\s*\*\s*$/, '').trim() || field.getAttribute('aria-label');
            const examples = {number:'เช่น 1000', email:'name@example.com', tel:'เช่น 0812345678', url:'https://example.com', password:'กรอกรหัสผ่าน'};
            field.placeholder = examples[field.type] || (label ? 'ระบุ' + label : 'กรอกข้อมูล');
        });
        root.querySelectorAll('button[title],a[title]').forEach(el => {
            if (!el.textContent.trim() && !el.hasAttribute('aria-label')) el.setAttribute('aria-label', el.title);
        });
        root.querySelectorAll('.btn-close:not([aria-label])').forEach(el => el.setAttribute('aria-label', 'ปิดหน้าต่าง'));
        root.querySelectorAll('.bi').forEach(el => el.setAttribute('aria-hidden', 'true'));
        root.querySelectorAll('.modal').forEach(modal => {
            const heading = modal.querySelector('.modal-title');
            if (heading) {
                if (!heading.id) heading.id = fieldId();
                modal.setAttribute('aria-labelledby', heading.id);
            }
        });
        root.querySelectorAll('table th:not([scope])').forEach(th => th.scope = th.closest('thead') ? 'col' : 'row');
        root.querySelectorAll('.currency-input').forEach(input => input.inputMode = 'decimal');
        updateTables(root);
    }
    function updateTables(root = document) {
        root.querySelectorAll('.table-responsive').forEach(region => {
            if (!region.clientWidth) return;
            const overflows = region.scrollWidth > region.clientWidth + 2;
            region.setAttribute('role', 'region');
            if (!region.hasAttribute('aria-labelledby')) {
                region.setAttribute('aria-label', region.dataset.uiTableName ||= region.getAttribute('aria-label') ||
                    region.querySelector('caption')?.textContent.trim() || 'ตารางข้อมูล');
            }
            if (overflows && !region.hasAttribute('tabindex')) {
                region.tabIndex = 0;
                region.dataset.uiTabstop = '';
            } else if (!overflows && 'uiTabstop' in region.dataset) {
                region.removeAttribute('tabindex');
                delete region.dataset.uiTabstop;
            }
            let hint = region.previousElementSibling;
            if (!hint?.classList.contains('table-scroll-hint')) {
                hint = document.createElement('p'); hint.className = 'table-scroll-hint';
                hint.textContent = 'เลื่อนตารางซ้าย–ขวาเพื่อดูข้อมูลทั้งหมด';
                hint.id = fieldId();
                region.before(hint);
            }
            hint.hidden = !overflows;
            const descriptions = new Set(region.getAttribute('aria-describedby')?.split(/\s+/).filter(Boolean));
            if (overflows) descriptions.add(hint.id); else descriptions.delete(hint.id);
            if (descriptions.size) region.setAttribute('aria-describedby', [...descriptions].join(' '));
            else region.removeAttribute('aria-describedby');
        });
    }
    document.addEventListener('DOMContentLoaded', () => {
        const main = document.querySelector('.content-wrapper') || document.querySelector('main');
        if (main) {
            main.id ||= 'mainContent';
            if (main.tagName !== 'MAIN') main.setAttribute('role', 'main');
            main.tabIndex = -1;
            const title = main.querySelector('h1') || main.querySelector('.page-title');
            if (title) title.classList.add('page-title');
        }
        enhance();
        const current = new URL(location.href);
        if (current.pathname.endsWith('/plan/cut_budget.php')) {
            current.pathname = current.pathname.replace('/plan/cut_budget.php', '/shared/operations.php');
            current.searchParams.set('stage', 'plan_cut');
        }
        const path = current.pathname.replace('/operation_detail.php','/operations.php');
        const sidebarToggle = document.getElementById('appSidebarToggle');
        sidebarToggle?.addEventListener('click', () => {
            const collapsed = document.body.classList.toggle('sidebar-collapsed');
            sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
            window.dispatchEvent(new Event('resize'));
        });
        const links = [...document.querySelectorAll('.sidebar-menu a')];
        let selected = null;
        let specificity = -1;
        for (const link of links) {
            const target = new URL(link.href, current);
            const params = [...target.searchParams];
            if (target.pathname === path && params.length > specificity && params.every(([key,value]) => current.searchParams.get(key) === value)) {
                selected = link;
                specificity = params.length;
            }
        }
        links.forEach(link => {
            link.title ||= link.textContent.trim();
            const active = link === selected;
            link.closest('.menu-item')?.classList.toggle('active', active);
            if (active) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
        });
        const tablist = document.querySelector('.settings-sidebar [role="tablist"]');
        if (tablist) {
            const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
            const sync = () => tabs.forEach(tab => {
                const active = tab.classList.contains('active');
                tab.setAttribute('aria-selected', String(active)); tab.tabIndex = active ? 0 : -1;
                const panel = document.getElementById(tab.getAttribute('aria-controls'));
                if (panel) { panel.setAttribute('role', 'tabpanel'); panel.setAttribute('aria-labelledby', tab.id); }
            });
            tablist.addEventListener('click', () => queueMicrotask(sync));
            tablist.addEventListener('keydown', event => {
                const current = tabs.indexOf(document.activeElement);
                if (current < 0 || !['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End'].includes(event.key)) return;
                event.preventDefault();
                let target = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 :
                    (current + (['ArrowLeft','ArrowUp'].includes(event.key) ? -1 : 1) + tabs.length) % tabs.length;
                tabs[target].click(); tabs[target].focus();
            });
            sync();
        }
        const observer = new MutationObserver(() => {
            if (observer.pending) return;
            observer.pending = true;
            requestAnimationFrame(() => { observer.pending = false; enhance(); });
        });
        if (main) observer.observe(main, {childList: true, subtree: true});
        window.addEventListener('resize', () => updateTables(), {passive: true});
        document.fonts?.ready.then(() => updateTables());
        document.addEventListener('toggle', () => requestAnimationFrame(() => updateTables()), true);
        document.addEventListener('shown.bs.tab', () => updateTables());
        document.addEventListener('shown.bs.collapse', () => updateTables());
        document.addEventListener('show.bs.modal', event => {
            const trigger = event.relatedTarget || document.activeElement;
            if (trigger instanceof HTMLElement && trigger.matches('button,a,[role="button"]')) {
                modalTriggers.set(event.target, trigger);
            }
        });
        document.addEventListener('shown.bs.modal', event => updateTables(event.target));
        document.addEventListener('hidden.bs.modal', event => {
            const trigger = modalTriggers.get(event.target);
            modalTriggers.delete(event.target);
            if (document.activeElement === document.body && trigger?.getClientRects().length) trigger.focus();
        });
    });
    document.addEventListener('invalid', event => {
        const field = event.target;
        if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement)) return;
        if (!field.id) field.id = fieldId();
        field.setAttribute('aria-invalid', 'true');
        const id = field.id + '-error';
        let error = document.getElementById(id);
        if (!error) { error = document.createElement('div'); error.id = id; error.className = 'field-error'; (field.closest('.field-input,.input-group') || field).after(error); }
        error.textContent = field.validationMessage; error.setAttribute('role', 'alert');
        const descriptions = new Set((field.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
        descriptions.add(id); field.setAttribute('aria-describedby', Array.from(descriptions).join(' '));
    }, true);
    document.addEventListener('input', event => {
        const field = event.target;
        if (!field.validity?.valid || !field.id) return;
        const error = document.getElementById(field.id + '-error');
        if (!error) return;
        error.remove(); field.removeAttribute('aria-invalid');
        const descriptions = (field.getAttribute('aria-describedby') || '').split(' ').filter(id => id && id !== field.id + '-error');
        if (descriptions.length) field.setAttribute('aria-describedby', descriptions.join(' ')); else field.removeAttribute('aria-describedby');
    });
})();
