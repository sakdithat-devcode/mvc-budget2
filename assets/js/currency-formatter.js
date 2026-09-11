document.addEventListener('DOMContentLoaded', function() {
    
    // Function to format number with commas
    function formatCurrency(value) {
        // Remove all non-numeric characters
        let numStr = value.replace(/[^0-9]/g, '');
        
        // Remove leading zeros, unless it is just '0'
        if (numStr.length > 1 && numStr.startsWith('0')) {
             numStr = numStr.replace(/^0+/, '');
             if(numStr === '') numStr = '0';
        }

        // Add commas
        return numStr.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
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
