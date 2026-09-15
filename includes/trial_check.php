<?php
// ══════════════════════════════════════════════════════════
// STRICT PORTAL ACCESS CHECK
// Include this file on every protected page to lock out unpaid users.
// ══════════════════════════════════════════════════════════

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If they aren't logged in, let the standard login redirect handle it
if (!isset($_SESSION['user_id'])) {
    return; 
}

// 🚀 PERFORMANCE FIX: release the session file lock as early as possible.
// PHP's default session handler holds an exclusive file lock on the
// session for the ENTIRE time it's open — every other request from the
// same logged-in user (a second browser tab, or any of the app's many
// fetch()/AJAX calls firing alongside a normal page load) has to queue
// and wait for that lock to be released before it can even start.
//
// This used to be called at the very end of this file, AFTER several DB
// queries and redirect checks below — meaning the lock stayed held for
// the whole subscription-check process on every single protected page.
// With 79+ files in this app making fetch() calls, that's a very plausible
// source of "everything feels slow/hanging" across the whole app, not any
// one module.
//
// It's safe to close it here: every $_SESSION write below (trial_days_left,
// device_check_passed being READ, etc.) is only ever read again later in
// THIS SAME request (by sidebar.php / sale_order_new.php further down the
// include chain) — PHP keeps $_SESSION fully readable/writable in memory
// for the rest of the request even after the lock is released, it just
// won't be re-saved to the session store for a FUTURE request. Nothing
// downstream here needs that.
$userIdForQueries = $_SESSION['user_id'];
$portalTypeForQueries = $_SESSION['portal_type'] ?? null;
session_write_close();

$stmt = $pdo->prepare("SELECT is_premium FROM users WHERE id = ?");
$stmt->execute([$userIdForQueries]);
$trialUser = $stmt->fetch(PDO::FETCH_ASSOC);

// These pages are whitelisted so the user can actually pay without getting stuck in a loop
$exemptPages = [
    'dashboard.php',
    'ceo_dashboard.php',
    'business_health_score.php',
    'start_trial.php', 
    'plans_pricing.php',
    'create_subscription_order.php', 
    'verify_subscription_payment.php',
    'logout.php',
    'select_company.php', 
    'select_portal.php',
    'add_company.php',
    'invoice_print.php', // Whitelisted so customers can view invoices without logging in
    'device_check.php' // The device-type screening page itself must never redirect to itself
];

// Clean the URL to check the base filename
$currentPage = basename($_SERVER['PHP_SELF']);
if (($pos = strpos($currentPage, '?')) !== false) {
    $currentPage = substr($currentPage, 0, $pos);
}

$isExempt = in_array($currentPage, $exemptPages, true);

// Clear old sessions just to be safe
$_SESSION['trial_days_left'] = null;
$_SESSION['trial_expires_at'] = null;
$_SESSION['trial_is_paid_plan'] = null;

if ($trialUser && $trialUser['is_premium']) {
    // Premium/VIP accounts bypass every gate entirely

} elseif (!$isExempt) {
    $portalType = $portalTypeForQueries;

    if ($portalType) {
        // Step 1: Does an active subscription (trial OR paid) exist for this portal that HAS NOT EXPIRED?
        $stmt = $pdo->prepare("SELECT billing_period, expires_at FROM subscriptions WHERE user_id = ? AND portal_type = ? AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
        $stmt->execute([$userIdForQueries, $portalType]);
        $activeSub = $stmt->fetch(PDO::FETCH_ASSOC);
        $hasActiveAccess = (bool)$activeSub;

        if ($hasActiveAccess) {
            // Show the renewal reminder banner whenever this access will
            // genuinely run out with nothing automatically renewing it:
            //   - the ₹1 trial (never auto-renews, by design)
            //   - a manually-paid plan with NO active auto-pay mandate
            //     (e.g. they paid once via the old one-time flow, or their
            //      auto-pay was cancelled/halted)
            // A paid plan WITH an active auto-pay mandate renews itself via
            // razorpay_webhook.php, so warning them to "renew now" would be
            // misleading — skip the banner in that case.
            $mandateStmt = $pdo->prepare("SELECT status FROM auto_pay_mandates WHERE user_id = ? AND portal_type = ? AND status = 'active'");
            $mandateStmt->execute([$userIdForQueries, $portalType]);
            $hasActiveMandate = (bool)$mandateStmt->fetchColumn();

            if ($activeSub['billing_period'] === 'trial' || !$hasActiveMandate) {
                // floor() (not ceil()) so this shows the true number of
                // COMPLETE days left — ceil() was rounding up to the next
                // whole day for almost the entire trial (e.g. showing "16
                // days left" on a 15-day trial the moment any time at all
                // had passed since it started).
                $daysLeft = (int)floor((strtotime($activeSub['expires_at']) - time()) / 86400);
                $_SESSION['trial_days_left'] = max(0, $daysLeft);
                $_SESSION['trial_expires_at'] = $activeSub['expires_at'];
                $_SESSION['trial_is_paid_plan'] = ($activeSub['billing_period'] !== 'trial');
            }

            // ══════════════════════════════════════════════
            // DEVICE-TYPE PLAN ENFORCEMENT (best-effort, not airtight)
            //
            // "Mobile Only" plans should only be usable on a phone/the
            // Android app — not a desktop/laptop browser. There is no
            // fully unbreakable way to enforce this (the Play Store app
            // is a Trusted Web Activity, which runs real Chrome — it is
            // not a locked-down native shell), so this is honest
            // best-effort screening: it checks the browser's actual
            // viewport width via a tiny client-side redirect the very
            // first time each session, and blocks anything desktop-sized.
            // A technically determined person COULD resize a window or
            // spoof this — this stops normal accidental/casual use, not
            // a deliberate bypass attempt.
            $stmt2 = $pdo->prepare("SELECT device_type FROM subscriptions WHERE user_id = ? AND portal_type = ? AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
            $stmt2->execute([$userIdForQueries, $portalType]);
            $activeDeviceType = $stmt2->fetchColumn();

            $deviceCheckedThisSession = isset($_SESSION['device_check_passed']) && $_SESSION['device_check_passed'] === $portalType;

            if ($activeDeviceType === 'mobile_only' && !$deviceCheckedThisSession && !$isExempt && $currentPage !== 'device_check.php') {
                $returnTo = $_SERVER['REQUEST_URI'] ?? 'dashboard.php';
                header("Location: device_check.php?return=" . urlencode($returnTo));
                exit();
            }
        } else {
            // THEY ARE BLOCKED. 
            // Step 2: Have they ever used the ₹1 trial before?
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND portal_type = ? AND billing_period = 'trial'");
            $stmt->execute([$userIdForQueries, $portalType]);
            $trialAlreadyUsed = $stmt->fetchColumn() > 0;

            if ($trialAlreadyUsed) {
                // The 15 days expired. Force them to buy a real plan.
                header("Location: plans_pricing.php");
                exit();
            } else {
                // They never paid the 1 Rs. Force them to the 1 Rs payment page.
                header("Location: start_trial.php");
                exit();
            }
        }
    } else {
        // No portal chosen yet, force them to pick one
        header("Location: select_portal.php");
        exit();
    }
}