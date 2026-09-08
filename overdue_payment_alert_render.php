<?php
/*
====================================================================
 OVERDUE PAYMENT ALERT — render only (expects $overdueParties to
 already exist, set by overdue_payment_alert_compute.php earlier
 in dashboard.php's PHP section)
====================================================================
*/
?>
<?php if (!empty($overdueParties)): ?>
<style>
.opa-overlay {
    position: fixed; inset: 0; background: rgba(15,23,42,0.55);
    z-index: 9998; display: flex; align-items: center; justify-content: center;
    animation: opaFadeIn .15s ease;
}
@keyframes opaFadeIn { from{opacity:0} to{opacity:1} }
.opa-modal {
    background: #fff; border-radius: 14px; width: 92%; max-width: 480px;
    max-height: 80vh; overflow: hidden; display: flex; flex-direction: column;
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
}
.opa-header {
    padding: 18px 22px; background: #fef2f2; border-bottom: 1px solid #fee2e2;
    display: flex; align-items: center; gap: 10px;
}
.opa-header .opa-icon { font-size: 22px; }
.opa-header h3 { margin: 0; font-size: 16px; color: #991b1b; font-weight: 700; }
.opa-header .opa-sub { font-size: 12px; color: #b91c1c; margin-top: 2px; }
.opa-body { padding: 6px 0; overflow-y: auto; flex: 1; }
.opa-row {
    padding: 12px 22px; border-bottom: 1px solid #f1f5f9;
    display: flex; justify-content: space-between; align-items: center; gap: 10px;
}
.opa-row:last-child { border-bottom: none; }
.opa-name { font-weight: 700; font-size: 13.5px; color: #1f2937; }
.opa-meta { font-size: 11.5px; color: #6b7280; margin-top: 2px; }
.opa-amt { font-weight: 800; font-size: 14.5px; color: #dc2626; white-space: nowrap; }
.opa-footer {
    padding: 14px 22px; border-top: 1px solid #f1f5f9;
    display: flex; justify-content: flex-end; gap: 10px;
}
.opa-btn {
    padding: 9px 18px; border-radius: 8px; font-size: 13px; font-weight: 700;
    cursor: pointer; border: none;
}
.opa-btn-dismiss { background: #f1f5f9; color: #475569; }
.opa-btn-dismiss:hover { background: #e2e8f0; }
.opa-row-main { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
.opa-wa-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 5px; margin-top: 8px;
    background: #22c55e; color: #fff; border: none; border-radius: 7px;
    padding: 6px 12px; font-size: 11.5px; font-weight: 700; cursor: pointer;
    text-decoration: none; transition: background 0.2s;
}
.opa-wa-btn:hover { background: #16a34a; }
.opa-wa-btn:disabled, .opa-wa-btn.opa-wa-disabled {
    background: #e2e8f0; color: #94a3b8; cursor: not-allowed;
}
.opa-wa-btn.sent { background: #f1f5f9; color: #16a34a; border: 1px solid #bbf7d0; box-shadow: none; pointer-events: none; }
</style>

<div class="opa-overlay" id="opaOverlay">
    <div class="opa-modal">
        <div class="opa-header">
            <span class="opa-icon">⚠️</span>
            <div>
                <h3>Payment Pending 1+ Month</h3>
                <div class="opa-sub"><?php echo count($overdueParties); ?> part<?php echo count($overdueParties) == 1 ? 'y has' : 'ies have'; ?> overdue balances</div>
            </div>
        </div>
        <div class="opa-body">
            <?php foreach ($overdueParties as $row):
                $amountFormatted = number_format($row['due'], 2);
                $message = "Hi " . $row['party_name'] . ", this is a reminder from " . ($companyName ?? 'us') .
                           " that a payment of Rs. " . $amountFormatted . " has been pending for " . $row['days_ago'] .
                           " days across " . $row['invoice_count'] . " invoice(s). Kindly clear the balance at your earliest convenience. Thank you.";
                
                // Get the best available phone number
                $phoneNum = !empty($row['whatsapp_number']) ? $row['whatsapp_number'] : (!empty($row['phone_number']) ? $row['phone_number'] : '');
            ?>
            <div class="opa-row">
                <div class="opa-row-main">
                    <div>
                        <div class="opa-name"><?php echo htmlspecialchars($row['party_name']); ?></div>
                        <div class="opa-meta">
                            Pending <?php echo $row['days_ago']; ?> days ·
                            <?php echo $row['invoice_count']; ?> invoice<?php echo $row['invoice_count'] == 1 ? '' : 's'; ?>
                            <?php if (!empty($row['phone_number'])): ?> · <?php echo htmlspecialchars($row['phone_number']); ?><?php endif; ?>
                        </div>
                    </div>
                    <div class="opa-amt">₹<?php echo $amountFormatted; ?></div>
                </div>
                <?php if ($phoneNum): ?>
                <button type="button" class="opa-wa-btn" onclick="sendReminderSilently(this, '<?php echo urlencode($phoneNum); ?>', '<?php echo rawurlencode($message); ?>', '<?php echo htmlspecialchars(addslashes($row['party_name'])); ?>', <?php echo $row['due']; ?>)">
                    💬 Send Reminder
                </button>
                <?php else: ?>
                <span class="opa-wa-btn opa-wa-disabled">No phone number</span>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="opa-footer">
            <button type="button" class="opa-btn opa-btn-dismiss" onclick="dismissOverdueAlertPermanently()">Dismiss</button>
        </div>
    </div>
</div>

<script>
function isMobileDevice() {
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || window.innerWidth <= 768;
}

// 🚀 Dismiss removes the popup immediately (same as before) AND records
// the dismissal on the server, so it doesn't reappear on the next
// refresh or page navigation today — previously "Dismiss" only removed
// the element from the current page, so it silently came right back.
function dismissOverdueAlertPermanently() {
    const overlay = document.getElementById('opaOverlay');
    if (overlay) overlay.remove();

    fetch('dismiss_overdue_alert.php', { method: 'POST' }).catch(function () {
        // Silent fail is fine here — worst case the popup shows again
        // next page load, which is the pre-fix behavior, not a new break.
    });
}

function sendReminderSilently(btn, phone, msg, partyName, amount) {
    phone = decodeURIComponent(phone).replace(/[^0-9]/g, '');
    if (phone.length === 10) phone = '91' + phone;
    let decodedMsg = decodeURIComponent(msg);

    const originalText = btn.innerHTML;
    btn.innerHTML = '⏳ Sending...';
    btn.disabled = true;

    // 🚀 MOBILE TWA APK CHECK - OPENS NATIVE WHATSAPP
    if (isMobileDevice()) {
        let waLink = 'https://api.whatsapp.com/send?phone=' + phone + '&text=' + encodeURIComponent(decodedMsg);
        window.open(waLink, '_blank');
        
        logWhatsAppReminder(partyName, phone, amount);
        btn.innerHTML = '✅ Sent';
        btn.classList.add('sent');
        return;
    }

    // 🚀 DESKTOP SILENT SEND - BACKGROUND API
    fetch('queue_whatsapp.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `phone=${encodeURIComponent(phone)}&message=${encodeURIComponent(decodedMsg)}`
    })
    .then(response => response.text())
    .then(result => {
        if (result.trim() === 'Success') {
            btn.innerHTML = '✅ Sent';
            btn.classList.add('sent');
            logWhatsAppReminder(partyName, phone, amount);
        } else {
            alert('Failed to send reminder. Error: ' + result);
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    })
    .catch(error => {
        alert('Network error while sending reminder.');
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

// Log the send to history
function logWhatsAppReminder(partyName, phone, amount) {
    const fd = new FormData();
    fd.append('party_name', partyName || '');
    fd.append('phone_number', phone || '');
    fd.append('message_type', 'reminder');
    fd.append('amount', amount || 0);
    if (navigator.sendBeacon) { navigator.sendBeacon('log_whatsapp_send.php', fd); } 
    else { fetch('log_whatsapp_send.php', { method: 'POST', body: fd, keepalive: true }); }
}
</script>
<?php endif; ?>