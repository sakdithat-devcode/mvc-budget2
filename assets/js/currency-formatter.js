// Function to format number with commas
window.formatCurrency = function(value) {
    // Remove all non-numeric characters
    let numStr = value.replace(/[^0-9]/g, '');
    
    // Remove leading zeros, unless it is just '0'
    if (numStr.length > 1 && numStr.startsWith('0')) {
         numStr = numStr.replace(/^0+/, '');
         if(numStr === '') numStr = '0';
    }

    // Add commas
    return numStr.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
};

window.handleCurrencyInput = function(e) {
    // Keep cursor position
    let cursorPostion = this.selectionStart;
    let originalLength = this.value.length;
    
    this.value = window.formatCurrency(this.value);
    
    // Adjust cursor position
    let newLength = this.value.length;
    cursorPostion = cursorPostion + (newLength - originalLength);
    this.setSelectionRange(cursorPostion, cursorPostion);
};

window.initCurrencyFormatters = function(container) {
    const parent = container || document;
    const currencyInputs = parent.querySelectorAll('.currency-input');
    currencyInputs.forEach(input => {
        // Format initial value if any
        if (input.value) {
            input.value = window.formatCurrency(input.value);
        }

        // Remove old listener to prevent duplicates
        input.removeEventListener('input', window.handleCurrencyInput);
        input.addEventListener('input', window.handleCurrencyInput);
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
