(() => {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!token) return;
    const nativeFetch = window.fetch.bind(window);
    window.fetch = (input, init = {}) => {
        const url = new URL(input instanceof Request ? input.url : input, location.href);
        const method = (init.method || (input instanceof Request ? input.method : 'GET')).toUpperCase();
        if (url.origin === location.origin && !['GET', 'HEAD', 'OPTIONS'].includes(method)) {
            const headers = new Headers(init.headers || (input instanceof Request ? input.headers : undefined));
            headers.set('X-CSRF-Token', token);
            headers.set('X-Requested-With', 'XMLHttpRequest');
            init = {...init, headers};
        }
        return nativeFetch(input, init);
    };
    // ลิงก์ลบแบบเดิมส่งฟอร์ม POST หลังการยืนยัน
    document.addEventListener('click', event => {
        const link = event.target.closest('a[data-post-action]');
        if (!link || event.defaultPrevented) return;
        event.preventDefault();
        if (!confirm('ยืนยันดำเนินการรายการนี้?')) return;
        const url = new URL(link.href, location.href);
        const form = document.createElement('form'); form.method = 'POST'; form.action = url.pathname;
        url.searchParams.set('csrf_token', token);
        for (const [name, value] of url.searchParams) {
            const input = document.createElement('input'); input.type = 'hidden'; input.name = name; input.value = value; form.append(input);
        }
        document.body.append(form); form.submit();
    });
})();