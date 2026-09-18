// Function to format number with commas (allows decimals while typing)
window.formatCurrency = function(value) {
    // Remove all characters except numbers and dot
    let numStr = String(value).replace(/[^0-9.]/g, '');
    
    // Ensure only one period
    const parts = numStr.split('.');
    if (parts.length > 2) {
        numStr = parts[0] + '.' + parts.slice(1).join('');
    }
    
    let intPart = parts[0];
    let decPart = parts.length > 1 ? '.' + parts[1].substring(0, 2) : '';
    
    // Remove leading zeros, unless it is just '0'
    if (intPart.length > 1 && intPart.startsWith('0')) {
         intPart = intPart.replace(/^0+/, '');
         if(intPart === '') intPart = '0';
    }

    // Add commas
    intPart = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    
    return intPart + decPart;
};

window.handleCurrencyInput = function(e) {
    // Keep cursor position
    let cursorPostion = this.selectionStart;
    let originalLength = this.value.length;
    
    this.value = window.formatCurrency(this.value);
    
    // Adjust cursor position
    let newLength = this.value.length;
    cursorPostion = cursorPostion + (newLength - originalLength);
    
    // Prevent cursor jumping to the end if typing decimal
    try {
        this.setSelectionRange(cursorPostion, cursorPostion);
    } catch(err) {}
};

window.handleCurrencyBlur = function(e) {
    let val = this.value.replace(/,/g, '');
    if (val !== '' && !isNaN(val)) {
        this.value = parseFloat(val).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
};

window.initCurrencyFormatters = function(container) {
    const parent = container || document;
    const currencyInputs = parent.querySelectorAll('.currency-input');
    currencyInputs.forEach(input => {
        // Format initial value if any (force 2 decimals)
        if (input.value) {
            let val = input.value.replace(/,/g, '');
            if (val !== '' && !isNaN(val)) {
                input.value = parseFloat(val).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            } else {
                input.value = window.formatCurrency(input.value);
            }
        }

        // Remove old listener to prevent duplicates
        input.removeEventListener('input', window.handleCurrencyInput);
        input.removeEventListener('blur', window.handleCurrencyBlur);
        
        input.addEventListener('input', window.handleCurrencyInput);
        input.addEventListener('blur', window.handleCurrencyBlur);
    });
};

document.addEventListener('DOMContentLoaded', function() {
    window.initCurrencyFormatters();

    // Strip commas before normal form submission (event delegation)
    document.body.addEventListener('submit', function(e) {
        if (e.target && e.target.tagName === 'FORM') {
            const inputs = e.target.querySelectorAll('.currency-input');
            inputs.forEach(input => {
                input.value = input.value.replace(/,/g, '');
            });
        }
    });
});
