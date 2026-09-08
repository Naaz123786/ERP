<?php
/**
 * create_upgrade_order.php
 *
 * Creates a one-time Razorpay Order (NOT a recurring Subscription) for
 * exactly the ₹ difference between a user's current active plan and
 * Platinum, at the SAME billing duration they're already on. Mirrors
 * create_razorpay_order.php's working pattern for the ₹1 trial payment.
 *
 * The amount is always recomputed HERE, server-side, from
 * pricing_config.php and the user's REAL current subscription row —
 * never trusted from the browser.
 */
session_start();
require_once 'db.php';
require_once 'razorpay_config.php';
require_once 'pricing_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$portalType = $_SESSION['portal_type'] ?? null;

// Platinum only exists on the 'company' portal (confirmed in
// pricing_config.php — 'shop' has no platinum tier at all).
if ($portalType !== 'company') {
    echo json_encode(['error' => 'Platinum upgrade is only available on the Company portal.']);
    exit();
}

// Find the user's real, currently active subscription for this portal —
// this is the SAME query pattern trial_check.php and plans_pricing.php
// already use, so "active" means exactly the same thing everywhere.
$stmt = $pdo->prepare("
    SELECT id, billing_period, device_type, expires_at
    FROM subscriptions
    WHERE user_id = ? AND portal_type = ? AND expires_at > NOW()
    ORDER BY expires_at DESC
    LIMIT 1
");
$stmt->execute([$user_id, $portalType]);
$currentSub = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$currentSub) {
    echo json_encode(['error' => 'No active plan found to upgrade. Please choose a plan from Plans & Pricing first.']);
    exit();
}

$billingPeriod = $currentSub['billing_period'];
$currentDeviceType = $currentSub['device_type'];

if ($billingPeriod === 'trial') {
    echo json_encode(['error' => 'You are on the free trial — please choose a plan from Plans & Pricing instead of upgrading.']);
    exit();
}

if ($currentDeviceType === 'platinum') {
    echo json_encode(['error' => 'You are already on the Platinum plan.']);
    exit();
}

$currentPriceData = getPlanPriceWithGST($portalType, $billingPeriod, $currentDeviceType);
$platinumPriceData = getPlanPriceWithGST($portalType, $billingPeriod, 'platinum');

if (!$currentPriceData || !$platinumPriceData) {
    echo json_encode(['error' => 'Pricing not available for this upgrade. Please contact support.']);
    exit();
}

// The difference is calculated on the GST-inclusive TOTAL, so what the
// user actually paid vs. Platinum's real total price are compared like-for-like.
$upgradeDifference = round($platinumPriceData['total'] - $currentPriceData['total'], 2);

if ($upgradeDifference <= 0) {
    // Your current plan already costs the same or more than Platinum at
    // this duration — nothing to charge, and "upgrading" would mean a
    // refund, which this flow does not handle. Surfaced clearly rather
    // than silently charging ₹0 or a negative amount.
    echo json_encode(['error' => 'Your current plan is already priced at or above Platinum for this duration — please contact support to switch plans.']);
    exit();
}

$amountPaise = (int)round($upgradeDifference * 100);
$receipt = 'upgrade_' . $user_id . '_' . time();

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'amount'          => $amountPaise,
    'currency'        => 'INR',
    'receipt'         => $receipt,
    'payment_capture' => 1,
    'notes' => [
        'user_id'             => (string)$user_id,
        'portal_type'         => $portalType,
        'billing_period'      => $billingPeriod,
        'upgrade_from_device' => $currentDeviceType,
        'upgrade_to_device'   => 'platinum',
        'subscription_id'     => (string)$currentSub['id'],
    ],
]));
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    echo json_encode(['error' => 'Connection error: ' . $curlError]);
    exit();
}

$data = json_decode($response, true);

if ($httpCode !== 200 || empty($data['id'])) {
    echo json_encode(['error' => 'Could not create upgrade payment order', 'details' => $data['error']['description'] ?? 'Unknown error']);
    exit();
}

// Remember this pending upgrade order in session so
// verify_upgrade_payment.php can confirm the payment that comes back
// actually belongs to this user's upgrade attempt, and knows which
// subscription row to update — same pattern as
// users.trial_razorpay_order_id, scoped to session since this is a
// one-off action rather than a durable account field.
$_SESSION['pending_upgrade_order_id'] = $data['id'];
$_SESSION['pending_upgrade_subscription_id'] = $currentSub['id'];

echo json_encode([
    'order_id' => $data['id'],
    'amount'   => $data['amount'],
    'currency' => $data['currency'],
    'key_id'   => RAZORPAY_KEY_ID,
    'upgrade_difference' => $upgradeDifference,
]);
?>
