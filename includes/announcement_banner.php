<?php
/**
 * ERP SOFTWARE v4.0 PRO - Announcement Banner Component
 * File: includes/announcement_banner.php
 */
?>
<div id="erpAnnouncementBanner" style="display: none; background: linear-gradient(90deg, #4f46e5, #7c3aed, #9333ea); color: #ffffff; padding: 10px 20px; font-size: 13.5px; font-weight: 600; text-align: center; position: relative; z-index: 9999; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
    <div style="display: flex; align-items: center; justify-content: center; gap: 12px; flex-wrap: wrap;">
        <span>🚀 <strong>NEW IN ERP v4.0 PRO:</strong> 🎙️ AI Voice POS Assistant, 🛡️ Fraud Guard Scanner & 🔐 SHA-256 Cryptographic Audit Ledger are live!</span>
        <a href="ai_voice_billing.php" style="background: rgba(255,255,255,0.2); color: #fff; text-decoration: none; padding: 3px 12px; border-radius: 12px; font-size: 12px; border: 1px solid rgba(255,255,255,0.4); transition: all 0.2s;" onmouseover="this.style.background='white'; this.style.color='#4f46e5';" onmouseout="this.style.background='rgba(255,255,255,0.2)'; this.style.color='white';">Try Voice POS →</a>
    </div>
    <button onclick="dismissAnnouncementBanner()" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); background: none; border: none; color: #ffffff; font-size: 18px; cursor: pointer; opacity: 0.8;" title="Dismiss">&times;</button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (!localStorage.getItem('erp_banner_dismissed_v4')) {
        document.getElementById('erpAnnouncementBanner').style.display = 'block';
    }
});

function dismissAnnouncementBanner() {
    document.getElementById('erpAnnouncementBanner').style.display = 'none';
    localStorage.setItem('erp_banner_dismissed_v4', '1');
}
</script>
