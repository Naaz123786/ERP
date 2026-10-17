<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging Out</title>
    <script>
        localStorage.clear();
        sessionStorage.clear();
        if ('caches' in window) { caches.keys().then(function (names) { for (let n of names) caches.delete(n); }); }
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then(function (regs) { for (let r of regs) r.unregister(); });
        }
        // Collapse history so the Android back gesture cannot return to a cached private page.
        if (/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) {
            let steps = window.history.length - 1;
            if (steps > 0) window.history.go(-steps);
        }
        setTimeout(function () { window.location.replace("{{ route('login') }}"); }, 300);
    </script>
</head>
<body style="background:#F4F7FE;display:flex;justify-content:center;align-items:center;height:100vh;margin:0;">
    <h3 style="color:#001a40;font-family:sans-serif;">Signing out securely...</h3>
</body>
</html>
