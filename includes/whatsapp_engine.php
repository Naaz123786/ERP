<!-- 🚀 DYNAMIC IN-PAGE QR CODE MODAL 🚀 -->
<div id="wa-qr-modal" style="display:none; z-index:9999999; flex-direction:column; align-items:center; justify-content:center; position:fixed; inset:0; background:rgba(17,27,33,0.85); backdrop-filter:blur(4px);">
    <div style="background:#fff; width:400px; max-width:90vw; border-radius:20px; padding:28px; position:relative; text-align:center; box-shadow:0 24px 48px rgba(0,0,0,0.2);">
        <button onclick="closeQrModal()" style="position:absolute; top:16px; right:16px; background:#f0f2f5; border:none; width:34px; height:34px; border-radius:50%; cursor:pointer; font-size:18px; color:#667781;">✕</button>
        <h3 style="margin:0 0 10px; font-size:20px; font-weight:800; color:#111b21;">Link WhatsApp</h3>
        <p style="font-size:14px; color:#667781; margin-bottom:20px;">Scan this QR code with your phone to connect.</p>
        
        <div style="background:#fff; border:1px solid #d1d7db; padding:12px; border-radius:16px; display:inline-block; margin-bottom:20px; min-width:240px; min-height:240px;">
            <div id="qrLoadingState" style="width:240px; height:240px; display:flex; flex-direction:column; align-items:center; justify-content:center; font-weight:bold; color:#667781;"></div>
            <img id="wa-qr-image" src="" style="width:240px; height:240px; display:none;">
        </div>
        
        <ol style="max-width:300px; margin:0 auto; text-align:left; font-size:13.5px; color:#3b4a54; line-height:1.6; padding-left:20px;">
            <li>Open WhatsApp on your phone</li>
            <li>Tap Menu (⋮) or Settings (⚙️)</li>
            <li>Select <strong>Linked Devices</strong></li>
            <li>Tap <strong>Link a Device</strong></li>
        </ol>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
const WA_API_URL = 'https://success-whatsapp-api-b55x.onrender.com';
const WA_COMPANY_ID = '<?php echo isset($company_id) ? $company_id : ($_SESSION['company_id'] ?? 1); ?>';

function isMobileDevice() { 
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent); 
}

function getDocConfig(moduleType) {
    switch(String(moduleType || '').toLowerCase()) {
        case 'estimate': return { label: 'Estimate', printFile: 'estimate_print.php' };
        case 'proforma': return { label: 'Proforma Invoice', printFile: 'proforma_print.php' };
        case 'sale_order': return { label: 'Sale Order', printFile: 'sale_order_print.php' };
        case 'challan': return { label: 'Delivery Challan', printFile: 'delivery_challan_print.php' };
        case 'purchase': return { label: 'Purchase Bill', printFile: 'purchase_print.php' };
        case 'purchase_order': return { label: 'Purchase Order', printFile: 'purchase_order_print.php' };
        case 'payment_in': return { label: 'Payment Receipt', printFile: 'payment_in_print.php' };
        case 'payment_out': return { label: 'Payment Voucher', printFile: 'payment_out_print.php' };
        default: return { label: 'Invoice', printFile: 'invoice_print.php' };
    }
}

// Action menu wrapper (doesn't redirect, just shares)
function shareDocumentWhatsApp(phone, docNo, amount, docId, partyId, partyName, arg7, arg8, arg9, arg10) {
    let btnEl = null; let token = ''; let moduleType = 'sale'; let redirectUrl = null;

    if (arg7 && (arg7 instanceof HTMLElement || arg7.nodeType === 1)) {
        btnEl = arg7; token = arg8 || ''; moduleType = arg9 || 'sale'; redirectUrl = arg10 || null;
    } else {
        token = arg7 || ''; moduleType = arg8 || 'sale'; btnEl = arg9 || null; redirectUrl = arg10 || null;
    }

    if (!phone || phone.trim() === '') {
        phone = prompt("Enter WhatsApp number (10 digits):");
        if (!phone) return;
    }
    phone = phone.replace(/[^0-9]/g, '');
    if (phone.length === 10) { phone = '91' + phone; }

    var conf = getDocConfig(moduleType);
    showLoadingBanner("Generating and sending " + conf.label + "...");
    sendDocumentLinkOnWhatsApp(docId, phone, docNo, amount, partyId, partyName, btnEl, token, moduleType, redirectUrl);
}

function showLoadingBanner(text) {
    let existing = document.getElementById('waShareConfirmBanner');
    if (existing) existing.remove();
    const el = document.createElement('div');
    el.id = 'waShareConfirmBanner';
    el.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#f59e0b;color:#fff;padding:12px 20px;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.2);z-index:999999;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:8px;';
    el.innerHTML = '<span>⏳</span><span>' + text + '</span>';
    document.body.appendChild(el);
}

// 🚀 Core silent send function that supports REDIRECT URL
function sendDocumentLinkOnWhatsApp(docId, waPhone, docNo, amount, partyId, partyName, arg7, arg8, arg9, arg10) {
    let btnEl = null; let token = ''; let moduleType = 'sale'; let redirectUrl = null;

    if (arg7 && (arg7 instanceof HTMLElement || arg7.nodeType === 1)) {
        btnEl = arg7; token = arg8 || ''; moduleType = arg9 || 'sale'; redirectUrl = arg10 || null;
    } else {
        token = arg7 || ''; moduleType = arg8 || 'sale'; btnEl = arg9 || null; redirectUrl = arg10 || null;
    }

    var conf = getDocConfig(moduleType);
    var amountStr = 'Rs ' + parseFloat(amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var fallbackPdfUrl = "https://app.successworks.in/" + conf.printFile + "?id=" + encodeURIComponent(docId) + (token ? "&token=" + encodeURIComponent(token) : "");

    function buildMessage(downloadUrl, snapshotUrl) {
        var msg = "Hello,\n\nYour " + conf.label + " #" + docNo + " for " + amountStr + " has been generated.\n\n";
        if (snapshotUrl && snapshotUrl.trim() !== '') { 
            msg += "📷 Quick View Image:\n" + snapshotUrl + "\n\n"; 
        } 
        var finalLink = downloadUrl ? downloadUrl : fallbackPdfUrl;
        msg += "📄 Download PDF:\n" + finalLink + "\n\n"; 
        msg += "Thank you for your business!\n\n---\n🚀 *Make your business easy with SuccessWorks!*\nSoftware developed by SuccessWorks.\n🌐 https://app.successworks.in";
        return msg;
    }

    function logShare() {
        try {
            const fd = new FormData();
            fd.append('party_id', partyId || '');
            fd.append('party_name', partyName || '');
            fd.append('phone_number', waPhone || '');
            fd.append('message_type', moduleType);
            fd.append('sale_id', docId || '');
            fd.append('invoice_number', docNo || '');
            fd.append('amount', amount || 0);
            if (navigator.sendBeacon) { 
                navigator.sendBeacon('log_whatsapp_send.php', fd); 
            } else { 
                fetch('log_whatsapp_send.php', { method: 'POST', body: fd, keepalive: true }); 
            }
        } catch (e) { }
    }

    var settled = false;
    var safetyTimer = setTimeout(function () {
        if (settled) return;
        settled = true;
        finish(buildMessage(fallbackPdfUrl, '')); 
    }, 12000);

    function finish(msg) {
        let existing = document.getElementById('saveSuccessBanner') || document.getElementById('waShareConfirmBanner');
        
        if (isMobileDevice()) {
            if (existing) {
                existing.innerHTML = '<span>✅ Opened in WhatsApp!' + (redirectUrl ? ' Redirecting...' : '') + '</span>';
            }
            window.location.href = 'whatsapp://send?phone=' + waPhone + '&text=' + encodeURIComponent(msg);
            logShare();
            if (redirectUrl) setTimeout(() => window.location.href = redirectUrl, 1500);
            return;
        }

        fetch('queue_whatsapp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `phone=${encodeURIComponent(waPhone)}&message=${encodeURIComponent(msg)}`
        })
        .then(r => r.text())
        .then(result => {
            if (result.trim() === 'Success') {
                logShare();
                
                // 🚀 REDIRECT LOGIC FOR BANNERS
                if (redirectUrl) {
                    if (existing) {
                        existing.style.background = '#10b981'; // Success Green
                        existing.innerHTML = '<span>✅ Sent successfully! Redirecting...</span>';
                    } else {
                        const el = document.createElement('div');
                        el.id = 'waShareConfirmBanner';
                        el.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:#10b981;color:#fff;padding:12px 20px;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.2);z-index:999999;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:8px;';
                        el.innerHTML = '<span>✅ Sent successfully! Redirecting...</span>';
                        document.body.appendChild(el);
                    }
                    setTimeout(() => window.location.href = redirectUrl, 1500);
                } else {
                    // Normal List-page behavior (No redirect)
                    if (existing) existing.remove();
                    const el = document.createElement('div');
                    el.id = 'waShareConfirmBanner';
                    el.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#1fa971;color:#fff;padding:12px 20px;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.2);z-index:999999;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:8px;';
                    el.innerHTML = '<span>✅</span><span>' + conf.label + ' sent successfully via WhatsApp!</span>';
                    document.body.appendChild(el);
                    setTimeout(() => el.remove(), 4000);
                    
                    const row = document.querySelector('tr[data-id="' + docId + '"]');
                    if (row) {
                        const statusCell = row.querySelector('td:nth-child(5)') || row.querySelector('td:nth-child(7)');
                        if (statusCell && !statusCell.querySelector('.chip-shared')) {
                            statusCell.innerHTML += '<span class="chip chip-shared" style="display:inline-block;margin-left:6px;font-size:10.5px;font-weight:800;padding:3px 9px;border-radius:20px;background:#E4F1EC;color:#0E6E59;">✓ Shared</span>';
                        }
                    }
                }
            } else {
                if (btnEl) { btnEl.disabled = false; btnEl.innerHTML = '📤 Send on WhatsApp'; }
                if (result.includes("WhatsApp is not connected")) { 
                    triggerWhatsAppConnectQR(); 
                } else { 
                    alert("Failed to send. Error: " + result); 
                }
            }
        })
        .catch(err => {
            if (btnEl) { btnEl.disabled = false; btnEl.innerHTML = '📤 Send on WhatsApp'; }
            alert("Network error while sending WhatsApp message.");
        });
    }

    // Direct fetch for print preview snapshot
    if (typeof html2canvas !== 'undefined') {
        fetch(conf.printFile + '?id=' + encodeURIComponent(docId) + (token ? '&token=' + encodeURIComponent(token) : ''))
        .then(r => r.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const invBox = doc.querySelector('.inv-box') || doc.querySelector('.invoice-box') || doc.querySelector('.print-container') || doc.body;
            if (!invBox) { 
                if (!settled) { settled = true; clearTimeout(safetyTimer); finish(buildMessage(fallbackPdfUrl, '')); }
                return; 
            }

            const holder = document.createElement('div');
            holder.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:900px;background:#fff;';
            holder.appendChild(invBox);
            document.body.appendChild(holder);

            html2canvas(invBox, { scale: 1.5, useCORS: true, logging: false, width: 900 }).then(canvas => {
                document.body.removeChild(holder);
                const formData = new FormData();
                formData.append('sale_id', docId);
                formData.append('image_data', canvas.toDataURL('image/png'));
                fetch('save_invoice_snapshot.php', { method: 'POST', body: formData })
                    .then(r => r.json())
                    .then(res => {
                        if (settled) return; 
                        settled = true; 
                        clearTimeout(safetyTimer);
                        finish(buildMessage(fallbackPdfUrl, res.ok ? res.url : ''));
                    }).catch(() => { 
                        if (settled) return; 
                        settled = true; 
                        clearTimeout(safetyTimer); 
                        finish(buildMessage(fallbackPdfUrl, '')); 
                    });
            }).catch(() => {
                if (document.body.contains(holder)) document.body.removeChild(holder);
                if (!settled) { settled = true; clearTimeout(safetyTimer); finish(buildMessage(fallbackPdfUrl, '')); }
            });
        }).catch(() => {
            if (!settled) { settled = true; clearTimeout(safetyTimer); finish(buildMessage(fallbackPdfUrl, '')); }
        });
    } else {
        if (!settled) { settled = true; clearTimeout(safetyTimer); finish(buildMessage(fallbackPdfUrl, '')); }
    }
}

function closeQrModal() { document.getElementById('wa-qr-modal').style.display = 'none'; }

function triggerWhatsAppConnectQR() {
    const modal = document.getElementById('wa-qr-modal');
    const img = document.getElementById('wa-qr-image');
    const loader = document.getElementById('qrLoadingState');
    
    modal.style.display = 'flex'; 
    img.style.display = 'none'; 
    loader.style.display = 'flex';
    loader.innerHTML = 'Generating QR Code...';

    fetch(`${WA_API_URL}/session/status/${WA_COMPANY_ID}`)
    .then(res => res.json())
    .then(data => {
        if (data.status === 'SCAN_QR' && data.qr) {
            img.src = data.qr; 
            img.style.display = 'block'; 
            loader.style.display = 'none';
        } else if (data.status === 'CONNECTED') {
            loader.innerHTML = '<span style="color:#1fa971;">✅ WhatsApp is already connected! Try sending again.</span>';
            setTimeout(closeQrModal, 2500);
        } else { 
            loader.innerHTML = '<span style="color:#ef4444;">Failed to generate QR. Please try again.</span>'; 
        }
    })
    .catch(() => { 
        loader.innerHTML = '<span style="color:#ef4444;">Server error. Please check API status.</span>'; 
    });
}
</script>