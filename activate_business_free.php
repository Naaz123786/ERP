<?php
// Activates the chosen business type instantly, for free, with a 10-day
// trial — no Razorpay charge. This replaces the old ₹1 payment step
// (activate_business_payment.php / verify_business_activation_payment.php)
// in the main signup flow. Those two files are left untouched/unused
// rather than deleted, in case paid activation is ever needed again.
//
// Logic below is copied from verify_business_activation_payment.php's
// post-payment-success section (business_activations insert, trial
// subscription insert, placeholder company insert, subdomain redirect)
// — same proven behavior, just without any Razorpay verification step.
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (!isset($_SESSION['pending_business_type']) || !in_array($_SESSION['pending_business_type'], ['manufacturing', 'garage', 'hotel'], true)) {
    header("Location: select_business_type.php");
    exit();
}
if (!isset($_SESSION['portal_type']) || !in_array($_SESSION['portal_type'], ['shop', 'company'], true)) {
    header("Location: select_business_type.php");
    exit();
}
$businessType = $_SESSION['pending_business_type'];
$portalType = $_SESSION['portal_type'];

// Record the activation (no Razorpay order/payment ids — this was free).
// ON DUPLICATE KEY UPDATE covers a user who somehow lands here twice for
// the same business_type (e.g. back button) — never creates a second row.
$stmt = $pdo->prepare("
    INSERT INTO business_activations
        (user_id, business_type, razorpay_order_id, razorpay_payment_id, activated_at)
    VALUES (?, ?, NULL, NULL, NOW())
    ON DUPLICATE KEY UPDATE activated_at = NOW()
");
$stmt->execute([$user_id, $businessType]);

// Clear the pending state now that it's resolved.
unset($_SESSION['pending_business_type']);

// Start the 10-day free trial for this portal, same as the paid flow did.
$dupCheck2 = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND portal_type = ?");
$dupCheck2->execute([$user_id, $portalType]);
if ((int)$dupCheck2->fetchColumn() === 0) {
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions
            (user_id, portal_type, device_type, billing_period, amount_paid, starts_at, expires_at)
        VALUES
            (?, ?, 'desktop_mobile', 'trial', 0.00, NOW(), DATE_ADD(NOW(), INTERVAL 10 DAY))
    ");
    $stmt->execute([$user_id, $portalType]);
}

// Auto-create a placeholder company for brand-new users who reached here
// with no company yet — same as the paid flow. dashboard.php requires a
// company_id for every query, so one must exist before redirecting there.
// The placeholder name is editable — dashboard.php auto-opens the Add
// Company popup pre-filled to edit this row until the user sets a real name.
if (!isset($_SESSION['company_id'])) {
    $businessLabels = [
        'manufacturing' => 'My Shop',
        'garage'        => 'My Garage',
        'hotel'         => 'My Hotel & Restaurant',
    ];
    $placeholderName = $businessLabels[$businessType];

    $stmt = $pdo->prepare("INSERT INTO companies (user_id, company_name, business_type) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $placeholderName, $businessType]);

    $_SESSION['company_id']   = $pdo->lastInsertId();
    $_SESSION['company_name'] = $placeholderName;
}

// Each business type lives on its own subdomain — same redirect logic as
// verify_business_activation_payment.php.
$redirectDomains = [
    'manufacturing' => 'app.successworks.in',
    'garage'        => 'garage.successworks.in',
    'hotel'         => 'hotel.successworks.in',
];

// Force the session to be written to the DB right now, before redirecting
// — same fix used everywhere else in this app that redirects across
// subdomains, so the next request doesn't arrive before the session save
// has finished.
session_write_close();

$currentHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
$knownLiveHosts = array_map('strtolower', array_values($redirectDomains));
$isKnownLiveHost = in_array($currentHost, $knownLiveHosts, true);

if (!$isKnownLiveHost) {
    // Unrecognized host (localhost, dev subdomain, etc.) — safe to keep
    // the relative-redirect shortcut for local testing convenience.
    header("Location: dashboard.php");
} else {
    header("Location: https://" . $redirectDomains[$businessType] . "/dashboard.php");
}
exit();