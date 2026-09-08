<link rel="preload" href="fonts/plus-jakarta-sans/plus-jakarta-sans-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="fonts/plus-jakarta-sans/plus-jakarta-sans-latin-500-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="fonts/plus-jakarta-sans/plus-jakarta-sans-latin-600-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="fonts/plus-jakarta-sans/plus-jakarta-sans-latin-700-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="fonts/plus-jakarta-sans/plus-jakarta-sans-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>

<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#001a40">
<link rel="apple-touch-icon" href="/icons/icon-192.png">

<meta name="description" content="SuccessWorks Business Manager: Premium billing, inventory, and production management software.">

<script>
/* -------------------------------------------------------------------
   PWA + AUTO-UPDATE
   When you bump CACHE_NAME in service-worker.js and redeploy, every
   open client (browser tab AND installed APK) will:
     1. Detect the new service worker within seconds
     2. Show a small "Updating..." toast
     3. Reload themselves once - so users always see the latest UI
   No "clear cache" instructions needed.
   ------------------------------------------------------------------- */

if ('serviceWorker' in navigator) {
    let reloadingForUpdate = false;

    // Extra safety net on top of the service worker's own version-check
    // guard: even if some edge case still causes a stray "update"
    // message, this stops it from reloading more than once per browser
    // session. Without this, a reload-then-detect-again cycle would
    // repeat indefinitely (the exact "button appears, disappears,
    // animates again" symptom).
    function reloadedRecentlyThisSession() {
        try {
            return sessionStorage.getItem('sw_reloaded_for_update') === '1';
        } catch (e) {
            return false; // sessionStorage unavailable — fail open, same as before
        }
    }
    function markReloadedThisSession() {
        try { sessionStorage.setItem('sw_reloaded_for_update', '1'); } catch (e) {}
    }

    function reloadForUpdate() {
        if (reloadingForUpdate || reloadedRecentlyThisSession()) return;
        reloadingForUpdate = true;
        markReloadedThisSession();
        showUpdateToast();
        setTimeout(function() { window.location.reload(); }, 400);
    }

    // Reload the page automatically the moment a new SW takes control.
    navigator.serviceWorker.addEventListener('controllerchange', reloadForUpdate);

    // Also listen for the explicit SW_UPDATED broadcast from the SW.
    // This catches the very first install too (where controllerchange
    // sometimes doesn't fire in standalone/APK mode).
    navigator.serviceWorker.addEventListener('message', function(event) {
        if (event.data && event.data.type === 'SW_UPDATED') {
            reloadForUpdate();
        }
    });

    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/service-worker.js')
            .then(function(registration) {
                // Force an immediate update check on every page load.
                // .catch() here is required — without it, any transient
                // failure (e.g. a race condition right after registration,
                // or a brief network blip) becomes an unhandled promise
                // rejection that Chrome logs to console as "Failed to
                // update a ServiceWorker for scope...". That console error
                // was directly costing points on the Best Practices audit.
                registration.update().catch(function(){});

                // Also poll every 60s while the app is open, so long-lived
                // sessions (users who leave the APK open all day) still
                // pick up new deploys without needing to close & reopen.
                setInterval(function() {
                    registration.update().catch(function(){});
                }, 60 * 1000);

                // If a new worker is already waiting, activate it now.
                if (registration.waiting) {
                    registration.waiting.postMessage({ type: 'SKIP_WAITING' });
                }
                registration.addEventListener('updatefound', function() {
                    var newWorker = registration.installing;
                    if (!newWorker) return;
                    newWorker.addEventListener('statechange', function() {
                        if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                            // A new SW is installed and there's already an old one
                            // controlling the page - that means this is an update.
                            // Our SW calls skipWaiting() itself, so controllerchange
                            // will fire and the listener above will reload.
                        }
                    });
                });
            })
            .catch(function(err){
                console.log('Service worker registration failed:', err);
            });
    });

    // Re-check for updates when the user brings the app back to the foreground.
    // Critical for the installed APK: users close and reopen it constantly.
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible' && navigator.serviceWorker.controller) {
            navigator.serviceWorker.getRegistration().then(function(reg) {
                if (reg) reg.update().catch(function(){});
            });
        }
    });
}

function showUpdateToast() {
    try {
        var t = document.createElement('div');
        t.textContent = 'Updating to latest version…';
        t.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#0f172a;color:#fff;padding:12px 20px;border-radius:10px;font:600 14px/1.2 -apple-system,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,0.25);z-index:2147483647;';
        document.body.appendChild(t);
    } catch (e) {}
}

/* -------- Install prompt (single source of truth — do not duplicate
   this logic elsewhere; having two scripts both toggle #installAppBtn's
   display was exactly what caused the button to flicker/loop earlier).
   Uses the "is-visible" CLASS, not style.display — the button always
   keeps its reserved space in the layout (see CSS), so showing/hiding
   it never shifts or reflows the rest of the top bar. -------- */
(function () {
    var deferredInstallPrompt = null;

    function getBtn() { return document.getElementById('installAppBtn'); }
    function showBtn(btn) { if (btn) btn.classList.add('is-visible'); }
    function hideBtn(btn) { if (btn) btn.classList.remove('is-visible'); }

    // Hide immediately if already running as an installed app — don't wait
    // for DOMContentLoaded, since the button's own CSS default is already
    // hidden (visibility:hidden); this just guards against it ever
    // becoming visible in that case.
    function isStandalone() {
        return window.matchMedia('(display-mode: standalone)').matches
            || window.navigator.standalone === true;
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredInstallPrompt = e;
        if (isStandalone()) return; // already installed — never show it
        showBtn(getBtn());
    });

    // Fires once the user actually completes installation — this is the
    // ONLY place the button should be hidden after being shown, so there's
    // no ambiguity about which script "wins".
    window.addEventListener('appinstalled', function () {
        hideBtn(getBtn());
        deferredInstallPrompt = null;
    });

    window.triggerAppInstall = function () {
        if (deferredInstallPrompt) {
            deferredInstallPrompt.prompt();
            deferredInstallPrompt.userChoice.then(function (choice) {
                if (choice.outcome === 'accepted') {
                    hideBtn(getBtn());
                }
                deferredInstallPrompt = null;
            });
        } else {
            // No native prompt available (already installed, or the
            // browser doesn't support one-click install) — show the
            // manual-install instructions popover instead of alert().
            var helpBackdrop = document.getElementById('installHelpBackdrop');
            if (helpBackdrop) {
                helpBackdrop.classList.add('open');
            } else {
                alert('Your browser doesn\'t support one-click install, or the app is already installed.\n\nYou can also install manually: look for an install icon (⊕) in your browser\'s address bar.');
            }
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        var btn = getBtn();
        if (!btn) return;
        if (isStandalone()) {
            hideBtn(btn); // no-op in practice (already hidden by default CSS), kept as an explicit guard
        }
        // Wire the click handler here (once) instead of requiring an
        // inline onclick on the button markup.
        btn.addEventListener('click', window.triggerAppInstall);
    });
})();
</script>