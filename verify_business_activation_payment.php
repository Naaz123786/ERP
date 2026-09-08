<?php
// Verifies the ₹1 business-activation payment and, only on success,
// writes the activation row to business_activations. Mirrors
// verify_razorpay_payment.php's exact signature-verification pattern.
session_start();
require_once 'db.php';
require_once 'razorpay_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

if (!isset($_SESSION['pending_business_type']) || !in_array($_SESSION['pending_business_type'], ['manufacturing', 'garage', 'hotel'], true)) {
    echo json_encode(['success' => false, 'error' => 'No business type selected']);
    exit();
}
if (!isset($_SESSION['portal_type']) || !in_array($_SESSION['portal_type'], ['shop', 'company'], true)) {
    echo json_encode(['success' => false, 'error' => 'No portal selected']);
    exit();
}
$businessType = $_SESSION['pending_business_type'];
$portalType = $_SESSION['portal_type'];

$razorpay_order_id   = $_POST['razorpay_order_id'] ?? '';
$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_signature  = $_POST['razorpay_signature'] ?? '';

if (empty($razorpay_order_id) || empty($razorpay_payment_id) || empty($razorpay_signature)) {
    echo json_encode(['success' => false, 'error' => 'Missing payment details']);
    exit();
}

$stmt = $pdo->prepare("SELECT pending_business_razorpay_order_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || $row['pending_business_razorpay_order_id'] !== $razorpay_order_id) {
    echo json_encode(['success' => false, 'error' => 'Order mismatch']);
    exit();
}

$expectedSignature = hash_hmac('sha256', $razorpay_order_id . '|' . $razorpay_payment_id, RAZORPAY_KEY_SECRET);

if (!hash_equals($expectedSignature, $razorpay_signature)) {
    echo json_encode(['success' => false, 'error' => 'Payment verification failed']);
    exit();
}

// Duplicate-payment guard, same pattern as verify_razorpay_payment.php
$dupCheck = $pdo->prepare("SELECT id FROM business_activations WHERE razorpay_payment_id = ?");
$dupCheck->execute([$razorpay_payment_id]);

if (!$dupCheck->fetch()) {
    // INSERT ... ON DUPLICATE KEY UPDATE covers the case where a user
    // retries after an earlier failed/abandoned attempt for the same
    // business_type — uniq_user_business (user_id, business_type)
    // means this can never create two active rows for the same pair.
    $stmt = $pdo->prepare("
        INSERT INTO business_activations
            (user_id, business_type, razorpay_order_id, razorpay_payment_id, activated_at)
        VALUES (?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            razorpay_order_id = VALUES(razorpay_order_id),
            razorpay_payment_id = VALUES(razorpay_payment_id),
            activated_at = NOW()
    ");
    $stmt->execute([$user_id, $businessType, $razorpay_order_id, $razorpay_payment_id]);
}

// Clear the pending state now that it's resolved
$stmt = $pdo->prepare("UPDATE users SET pending_business_razorpay_order_id = NULL WHERE id = ?");
$stmt->execute([$user_id]);
unset($_SESSION['pending_business_type']);

// This single ₹1 payment covers both the business type AND the portal
// (Shop/Company) chosen just before this payment screen — start the
// 10-day trial for that portal right here, so the dashboard opens with
// no second payment prompt.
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

// ══════════════════════════════════════════════════════════
// Auto-create a placeholder company for brand-new users who
// reached here with no company yet (the new register → pick
// business type → pay flow, before any "Add Company" step).
// dashboard.php requires a company_id for every query, so one
// must exist before redirecting there. The placeholder name is
// editable — dashboard.php auto-opens the Add Company popup
// pre-filled to edit this row until the user sets a real name.
// Existing users who already have a company are untouched.
// ══════════════════════════════════════════════════════════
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

// Each business type lives on its own subdomain — Garage and Hotel
// send the user to their dedicated subdomain, Manufacturing stays on
// the main app domain. All three subdomains point at this same
// codebase/database, so this is purely a redirect, not a different app.
$redirectDomains = [
    'manufacturing' => 'app.successworks.in',
    'garage'        => 'garage.successworks.in',
    'hotel'         => 'hotel.successworks.in',
];
// Force the session to actually be written to the database RIGHT NOW,
// before sending the redirect — mirrors the same fix already used in
// select_business_type.php's free-access-admin branch, since this
// redirect can also cross to a different subdomain.
session_write_close();

// Only treat this as a local/dev environment if the CURRENT request's
// host is actually the same as the TARGET subdomain we'd redirect to —
// e.g. testing hotel locally at hotel.localhost while HTTP_HOST really
// is "hotel.localhost". Just checking "does HTTP_HOST NOT contain
// successworks.in" was wrong: on live, HTTP_HOST is always
// app.successworks.in for this file (users only pay on the app
// subdomain), so a raw "is this NOT successworks.in" check has no way
// to tell local-testing apart from a misconfigured/odd live request —
// it can silently produce a relative redirect_url ('dashboard.php')
// that resolves against whatever host served the page, sending real
// users to a broken/localhost URL instead of the correct subdomain.
$currentHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
$knownLiveHosts = array_map('strtolower', array_values($redirectDomains));
$isKnownLiveHost = in_array($currentHost, $knownLiveHosts, true);

if (!$isKnownLiveHost) {
    // Genuinely unrecognized host (localhost, 127.0.0.1, a dev
    // subdomain, etc.) — safe to keep the old relative-redirect
    // shortcut for local testing convenience.
    $redirectUrl = 'dashboard.php';
} else {
    $redirectUrl = 'https://' . $redirectDomains[$businessType] . '/dashboard.php';
}

echo json_encode(['success' => true, 'redirect_url' => $redirectUrl]);
?>