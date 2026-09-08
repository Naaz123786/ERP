<!-- 🚀 UNIVERSAL 1-PRESS ESC SHORTCUT (SHARED ACROSS ALL PRINT MODULES) -->
<script>
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape' || event.keyCode === 27) {
        // 1. Prevent browser focus traps from requiring a second press
        event.preventDefault();
        event.stopPropagation();

        // 2. Search for ANY Back button on the page (works across all modules)
        var backBtn = null;
        var allButtons = document.querySelectorAll('button, a.btn, input[type="button"]');
        
        for (var i = 0; i < allButtons.length; i++) {
            var text = allButtons[i].innerText || allButtons[i].value || '';
            if (text.toLowerCase().includes('back') || text.includes('⬅') || 
               (allButtons[i].getAttribute('onclick') && allButtons[i].getAttribute('onclick').includes('.php'))) {
                backBtn = allButtons[i];
                break;
            }
        }

        // 3. Execute immediately on first press
        if (backBtn) {
            backBtn.click();
        } else if (document.referrer && document.referrer !== window.location.href) {
            window.location.href = document.referrer;
        } else {
            window.history.back();
        }
    }
}, true);
</script>