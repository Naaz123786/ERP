<!-- 🚀 UNIVERSAL ENTER-TO-SAVE SHORTCUT (SHARED ACROSS ALL FORMS) -->
<script>
document.addEventListener('keydown', function(event) {
    // Check if the Enter key was pressed
    if (event.key === 'Enter' || event.keyCode === 13) {
        
        let activeEl = document.activeElement;
        
        // Only trigger if the user is typing inside an input field
        if (activeEl && activeEl.tagName === 'INPUT') {
            
            // EXCEPTION: Do not trigger if typing inside a searchable dropdown (like Select2)
            if (activeEl.classList.contains('select2-search__field') || activeEl.hasAttribute('data-search')) {
                return; // Let the user search normally
            }

            // 1. Prevent the Enter key from doing random browser actions
            event.preventDefault();
            event.stopPropagation();

            // 2. Search the entire page for the "Save" button
            let saveBtn = null;
            let allButtons = document.querySelectorAll('button, input[type="submit"], input[type="button"], a.btn');
            
            for (let i = 0; i < allButtons.length; i++) {
                let text = (allButtons[i].innerText || allButtons[i].value || '').toLowerCase().trim();
                
                // Look for buttons that say "Save" or are main submit buttons
                if (text === 'save' || text.includes('save') || allButtons[i].getAttribute('type') === 'submit') {
                    saveBtn = allButtons[i];
                    break; // Stop searching once we find it
                }
            }

            // 3. Click the Save button instantly!
            if (saveBtn) {
                // Optional: Add a tiny visual effect so you know it clicked
                saveBtn.style.opacity = '0.7'; 
                saveBtn.click();
            }
        }
    }
});
</script>