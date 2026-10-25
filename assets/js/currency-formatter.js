window.formatCurrency = function(value) {
    const clean = String(value).replace(/,/g, '').replace(/[^0-9.]/g, '');
    if (!clean) return '';
    const [integer, ...fractions] = clean.split('.');
    const whole = (integer || '0').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return whole + (fractions.length ? '.' + fractions.join('').slice(0, 2) : '');
};
window.handleCurrencyInput = function() {
    const old = this.value; const position = this.selectionStart;
    this.value = window.formatCurrency(old);
    if (position !== null) { const next = Math.max(0, position + this.value.length - old.length); try { this.setSelectionRange(next, next); } catch {} }
};
window.handleCurrencyBlur = function() {
    const value = this.value.replace(/,/g, '');
    if (value !== '' && Number.isFinite(Number(value))) this.value = Number(value).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
};
window.initCurrencyFormatters = function(container = document) {
    container.querySelectorAll('.currency-input').forEach(input => {
        if (input.type === 'number') input.type = 'text';
        input.inputMode = 'decimal';
        if (input.value) input.value = window.formatCurrency(input.value);
        input.removeEventListener('input', window.handleCurrencyInput); input.removeEventListener('blur', window.handleCurrencyBlur);
        input.addEventListener('input', window.handleCurrencyInput); input.addEventListener('blur', window.handleCurrencyBlur);
    });
};
document.addEventListener('DOMContentLoaded', () => {
    window.initCurrencyFormatters();
    document.addEventListener('submit', event => {
        event.target.querySelectorAll('.currency-input').forEach(input => { input.value = input.value.replace(/,/g, ''); });
    }, true);
});