<?php
// ══════════════════════════════════════════════════════════
// WHATSAPP REDIRECT — persistent same-origin helper tab.
//
// Problem this solves: Chrome clears a tab's window.name the moment
// that tab navigates cross-origin (a privacy measure), so a tab that
// jumps straight to web.whatsapp.com can no longer be found by name
// on the next share — the browser opens a brand new tab every time
// instead of reusing it. Ten invoices shared in a row meant ten
// WhatsApp tabs piling up.
//
// The fix: this helper page NEVER navigates itself away from our own
// origin, so its name (wa_tab_unique) is always find-able and always
// reusable. It listens for postMessage requests from whichever page
// shared an invoice (sales_list.php or sale_invoice_new.php, even
// across a full page reload) and, each time, opens/reuses ONE single
// separate WhatsApp tab of its own — tracked in a plain JS variable
// that survives here because this page itself never reloads.
// ══════════════════════════════════════════════════════════

$target = $_GET['url'] ?? '';
$isValidWhatsAppUrl = $target === '' || preg_match('#^https://(web\.whatsapp\.com|api\.whatsapp\.com|wa\.me)/#', $target);

if (!$isValidWhatsAppUrl) {
    http_response_code(400);
    echo "Invalid redirect target.";
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>WhatsApp Helper</title>
<style>
    body { background:#F4F7FE; font-family:sans-serif; display:flex; align-items:center; justify-content:center; height:100vh; margin:0; }
    p { color:#64748b; font-size:14px; }
</style>
</head>
<body>
<p>Opening WhatsApp…</p>
<script>
    // A single tracked reference to the actual WhatsApp tab this
    // helper has opened. Persists for as long as this helper tab
    // stays open, regardless of how many times the opener page
    // (sales_list.php, sale_invoice_new.php) reloads.
    var waAppTab = null;

    function openWhatsApp(url) {
        if (waAppTab && !waAppTab.closed) {
            waAppTab.location.href = url;
            try { waAppTab.focus(); } catch (e) {}
        } else {
            waAppTab = window.open(url, '_blank');
        }
        try { window.focus(); } catch (e) {}
    }

    // Handle the initial load (first share of the session opens this
    // helper tab fresh, with ?url=... already set).
    var initialUrl = <?php echo json_encode($target); ?>;
    if (initialUrl) {
        openWhatsApp(initialUrl);
    }

    // Handle every subsequent share: the opener page calls
    // window.open('whatsapp_redirect.php', 'wa_tab_unique') again
    // (reliably reusing THIS tab, since it never left our origin),
    // then posts the new WhatsApp URL to it instead of relying on a
    // query-string reload.
    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin) return;
        if (!event.data || event.data.type !== 'OPEN_WHATSAPP' || !event.data.url) return;
        var isValid = /^https:\/\/(web\.whatsapp\.com|api\.whatsapp\.com|wa\.me)\//.test(event.data.url);
        if (!isValid) return;
        openWhatsApp(event.data.url);
    });

    // Let the opener know this helper is ready to receive postMessage
    // calls (relevant when it's a freshly-opened tab and the opener
    // wants to send immediately rather than relying on the query string).
    if (window.opener) {
        try { window.opener.postMessage({ type: 'WHATSAPP_HELPER_READY' }, window.location.origin); } catch (e) {}
    }
</script>
</body>
</html>