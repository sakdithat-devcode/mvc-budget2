document.addEventListener('DOMContentLoaded', function() {
    
    // Function to format number with commas
    function formatCurrency(value) {
        // Remove all non-numeric characters except for decimal point
        let numStr = value.replace(/[^0-9.]/g, '');
        
        // Handle multiple decimal points (keep only the first one)
        let parts = numStr.split('.');
        if (parts.length > 2) {
            parts = [parts[0], parts.slice(1).join('')];
        }
        
        if (parts[0].length === 0 && parts.length > 1) {
             parts[0] = '0';
        }

        // Add commas to the integer part
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        
        return parts.join('.');
    }

    // Attach event listeners to all currency inputs
    const currencyInputs = document.querySelectorAll('.currency-input');
    currencyInputs.forEach(input => {
        // Format initial value if any
        if (input.value) {
            input.value = formatCurrency(input.value);
        }

        input.addEventListener('input', function(e) {
            // Keep cursor position
            let cursorPostion = this.selectionStart;
            let originalLength = this.value.length;
            
            this.value = formatCurrency(this.value);
            
            // Adjust cursor position
            let newLength = this.value.length;
            cursorPostion = cursorPostion + (newLength - originalLength);
            this.setSelectionRange(cursorPostion, cursorPostion);
        });
    });

    // Strip commas before form submission
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const inputs = this.querySelectorAll('.currency-input');
            inputs.forEach(input => {
                input.value = input.value.replace(/,/g, '');
            });
        });
    });
});
