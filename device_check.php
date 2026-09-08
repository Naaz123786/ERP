<?php
session_start();
require_once 'db.php';

// ══════════════════════════════════════════════════════════
// SWITCH THIS ON once your Play Store listing is live and
// assetlinks.json is verified — until then, leave it false, or
// every Mobile Only user (including you, testing) gets locked out
// since nobody has the installed app yet.
//
// When true: Mobile Only plan users must open Successworks from the
// installed Android app (Play Store), not just any mobile browser tab.
// ══════════════════════════════════════════════════════════
define('REQUIRE_INSTALLED_APK_FOR_MOBILE_ONLY', false);

// Fill this in once the app is published, so the block screen can
// link straight to it.
define('PLAYSTORE_URL', 'https://play.google.com/store/apps/details?id=REPLACE_WITH_YOUR_PACKAGE_NAME');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$returnTo = $_GET['return'] ?? 'dashboard.php';
// Only allow a same-site relative path — never let this become an open redirect
if (!preg_match('#^/?[a-zA-Z0-9_\-\.]+\.php(\?.*)?$#', ltrim($returnTo, '/'))) {
    $returnTo = 'dashboard.php';
}
$returnTo = ltrim($returnTo, '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Checking device — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<style>
    body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .dc-box { background: #fff; border-radius: 16px; max-width: 420px; width: 100%; padding: 36px 32px; box-shadow: 0 10px 40px rgba(20,40,80,.1); text-align: center; }
    .dc-icon { width: 56px; height: 56px; border-radius: 50%; background: rgba(220,38,38,.1); display: flex; align-items: center; justify-content: center; font-size: 26px; margin: 0 auto 18px; }
    .dc-box h1 { font-size: 18px; font-weight: 800; color: #001a40; margin: 0 0 10px; }
    .dc-box p { font-size: 13px; color: #6b7280; line-height: 1.6; margin-bottom: 20px; }
    .dc-btn { display: inline-block; background: #1976d2; color: #fff; border: none; padding: 12px 22px; border-radius: 10px; font-size: 13.5px; font-weight: 700; cursor: pointer; text-decoration: none; }
    .dc-loading { font-size: 13px; color: #6b7280; }
    #dcBlocked { display: none; }
</style>
</head>
<body>
<div id="dcLoading" class="dc-loading">Checking…</div>

<div class="dc-box" id="dcBlocked">
    <div class="dc-icon">📱</div>
    <h1>This plan is for mobile use</h1>
    <p>Your current plan is priced for mobile-only access and is meant to be used on a phone or the Successworks Android app, not a desktop or laptop browser.</p>
    <p>To use Successworks on a desktop or laptop, please upgrade to the Desktop + Mobile plan.</p>
    <a href="plans_pricing.php" class="dc-btn">View Plans</a>
</div>

<div class="dc-box" id="dcNeedApp" style="display:none;">
    <div class="dc-icon">📲</div>
    <h1>Please use the Successworks app</h1>
    <p>Your current plan is for the Successworks Android app, not a regular mobile browser. Install (or reopen) the app to continue.</p>
    <a href="<?php echo htmlspecialchars(PLAYSTORE_URL); ?>" class="dc-btn">Get the App</a>
</div>

<script>
// A real desktop/laptop browser window is reliably wider than any phone's
// viewport, even accounting for large phones and split-screen — 900px is a
// safe cutoff that lets every real phone through while catching desktop
// and laptop screens. This is a best-effort check (see server-side note
// in trial_check.php) — it screens normal usage, not a deliberate bypass.
const isLikelyDesktop = window.innerWidth > 900;

// An installed PWA/TWA (opened from the Play Store app icon) runs in
// standalone display mode — a normal browser tab, even on a phone,
// never does. That's what tells "the real app" apart from "just
// visiting the site in Chrome".
const isInstalledApp = window.matchMedia('(display-mode: standalone)').matches
    || window.matchMedia('(display-mode: fullscreen)').matches
    || document.referrer.startsWith('android-app://');

const requireApk = <?php echo REQUIRE_INSTALLED_APK_FOR_MOBILE_ONLY ? 'true' : 'false'; ?>;

if (isLikelyDesktop) {
    document.getElementById('dcLoading').style.display = 'none';
    document.getElementById('dcBlocked').style.display = 'block';
} else if (requireApk && !isInstalledApp) {
    document.getElementById('dcLoading').style.display = 'none';
    document.getElementById('dcNeedApp').style.display = 'block';
} else {
    // Genuinely looks like a phone — mark this session as checked so we
    // don't re-run this on every single page load, and send them on to
    // where they were actually trying to go.
    fetch('device_check_pass.php', { method: 'POST' })
        .then(() => {
            window.location.href = <?php echo json_encode($returnTo); ?>;
        })
        .catch(() => {
            window.location.href = <?php echo json_encode($returnTo); ?>;
        });
}
</script>
</body>
</html>
