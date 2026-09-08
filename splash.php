<?php
// ══════════════════════════════════════════════════════════
// splash.php — App launch splash screen.
// Black background + logo (bigger) + tagline, shown for 4
// seconds, then redirects DIRECTLY to login.php (not index.php).
// This is set as the PWA manifest's start_url, so it's the very
// first thing shown when the APK opens.
//
// DESKTOP (Windows PWA install) SKIP:
// The manifest is shared between the Android APK and the Windows
// "Download Windows App" install — both currently point start_url
// here. On a phone-sized screen this splash is exactly what we
// want (branded launch animation), but on a desktop-installed PWA
// window it looked like a stray mobile splash screen popping up
// on a computer. Rather than split into two manifests, this page
// itself detects a desktop-sized viewport via JS (screen width),
// and if so skips the animation and delay entirely, redirecting
// immediately — so mobile/APK is completely unaffected, and
// desktop goes straight to login like a normal installed app.
// A ?desktop=1 query param is appended on the desktop path only,
// in case any page downstream wants to know it arrived this way.
// ══════════════════════════════════════════════════════════
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Successworks</title>
<meta name="theme-color" content="#000000">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;900&display=swap" rel="stylesheet">
<style>
    html, body {
        margin: 0;
        padding: 0;
        height: 100%;
        background: #000000;
        overflow: hidden;
    }
    .splash-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100vh;
        height: 100dvh; /* correct viewport height on mobile browsers/WebView */
        width: 100%;
        background: #000000;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .splash-logo {
        width: 260px;
        height: 260px;
        object-fit: contain;
        animation: splashFadeIn 0.5s ease-out;
        margin-bottom: 20px;
    }
    .splash-tagline {
        font-size: 1.05rem;
        color: #ffffff;
        font-weight: 700;
        letter-spacing: 0.3px;
        opacity: 0.9;
        animation: splashFadeIn 0.6s ease-out 0.15s both;
    }
    @keyframes splashFadeIn {
        from { opacity: 0; transform: scale(0.92); }
        to   { opacity: 1; transform: scale(1); }
    }
</style>
<script>
    // Runs before first paint's worth of noticeable delay — checks
    // screen width immediately, before the splash graphic can even
    // be perceived, so a desktop PWA window skips straight through
    // instead of flashing the mobile splash briefly first.
    (function () {
        var isDesktopWidth = window.screen && window.screen.width >= 900;
        if (isDesktopWidth) {
            window.location.replace('/login.php?desktop=1');
        }
    })();
</script>
</head>
<body>
    <div class="splash-wrap">
        <img src="/icons/icon-512.png" alt="Successworks" class="splash-logo">
        <div class="splash-tagline">One tap to scale your business</div>
    </div>

    <script>
        // Mobile/APK path only (desktop already redirected above,
        // before this code has any chance to run). Redirect DIRECTLY
        // to login.php (not index.php) after 4 seconds. Using
        // replace() so the splash screen doesn't stay in the
        // browser/APK back-history — pressing back from login.php
        // won't return here.
        setTimeout(function () {
            window.location.replace('/login.php');
        }, 4000);
    </script>
</body>
</html>