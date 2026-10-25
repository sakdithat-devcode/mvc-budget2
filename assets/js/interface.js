(() => {
    let nextId = 0;
    const fieldId = () => 'ui-field-' + (++nextId);
    const controlSelector = 'input:not([type="hidden"]),select,textarea';
    function enhance(root = document) {
        root.querySelectorAll('label:not([for])').forEach(label => {
            if (label.querySelector(controlSelector)) return;
            const controls = label.parentElement.querySelectorAll(':scope > input:not([type="hidden"]),:scope > select,:scope > textarea,:scope > .input-group input');
            if (controls.length !== 1) return;
            const field = controls[0];
            if (!field.id) field.id = fieldId();
            label.htmlFor = field.id;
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
            const overflows = region.scrollWidth > region.clientWidth + 2;
            region.setAttribute('role', 'region');
            region.setAttribute('aria-label', 'ตารางข้อมูล' + (overflows ? ' เลื่อนซ้ายหรือขวาเพื่อดูข้อมูลทั้งหมด' : ''));
            if (overflows) region.tabIndex = 0; else region.removeAttribute('tabindex');
            let hint = region.previousElementSibling;
            if (!hint?.classList.contains('table-scroll-hint')) {
                hint = document.createElement('p'); hint.className = 'table-scroll-hint';
                hint.textContent = 'เลื่อนตารางซ้าย–ขวาเพื่อดูข้อมูลทั้งหมด';
                hint.setAttribute('aria-hidden', 'true'); region.before(hint);
            }
            hint.hidden = !overflows;
        });
    }
    document.addEventListener('DOMContentLoaded', () => {
        const main = document.querySelector('.content-wrapper') || document.querySelector('main');
        if (main) {
            main.id ||= 'mainContent';
            if (main.tagName !== 'MAIN') main.setAttribute('role', 'main');
            main.tabIndex = -1;
            const title = main.querySelector('h1,h2,h3,h4');
            if (title) { title.classList.add('page-title'); title.setAttribute('role', 'heading'); title.setAttribute('aria-level', '1'); }
        }
        enhance();
        document.querySelectorAll('.sidebar-menu a').forEach(link => {
            const active = new URL(link.href, location.href).pathname === location.pathname;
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
        window.addEventListener('pageshow', () => document.querySelectorAll('[aria-busy="true"]').forEach(el => el.removeAttribute('aria-busy')));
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
