document.addEventListener('DOMContentLoaded', () => {
    const theme = document.getElementById('previewTheme');
    theme.addEventListener('click', () => {
        const dark = theme.getAttribute('aria-pressed') !== 'true';
        document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        theme.setAttribute('aria-pressed', String(dark));
        theme.textContent = dark ? 'โหมดสว่าง' : 'โหมดมืด';
    });
    const message = document.getElementById('previewMessage');
    const toast = bootstrap.Toast.getOrCreateInstance(message.closest('.toast'));
    function showMessage(text) {
        message.textContent = text;
        toast.show();
    }
    document.querySelectorAll('[data-preview-message]').forEach(button => {
        button.addEventListener('click', () => showMessage(button.dataset.previewMessage));
    });
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(button => new bootstrap.Tooltip(button));

    const form = document.getElementById('previewForm');
    form.addEventListener('invalid', () => form.classList.add('was-validated'), true);
    form.addEventListener('submit', event => {
        event.preventDefault();
        form.classList.remove('was-validated');
        showMessage('ฟอร์มทดสอบผ่าน');
    });

    const rows = [...document.querySelectorAll('#previewRows tr')];
    const search = document.getElementById('previewSearch');
    const status = document.getElementById('previewStatus');
    const pages = [...document.querySelectorAll('[data-preview-page]')];
    let page = 1;
    function renderRows() {
        const term = search.value.trim().toLowerCase();
        const matching = rows.filter(row => row.textContent.toLowerCase().includes(term) && (!status.value || row.dataset.tone === status.value));
        const visible = matching.slice((page - 1) * 2, page * 2);
        rows.forEach(row => { row.hidden = !visible.includes(row); });
        document.getElementById('previewNoRows').hidden = matching.length > 0;
        pages.forEach(button => {
            const number = Number(button.dataset.previewPage);
            button.disabled = (number - 1) * 2 >= matching.length;
            button.parentElement.classList.toggle('active', number === page && !button.disabled);
            if (number === page && !button.disabled) button.setAttribute('aria-current', 'page');
            else button.removeAttribute('aria-current');
        });
    }
    for (const field of [search, status]) field.addEventListener('input', () => { page = 1; renderRows(); });
    pages.forEach(button => button.addEventListener('click', () => { page = Number(button.dataset.previewPage); renderRows(); }));
    renderRows();
});
