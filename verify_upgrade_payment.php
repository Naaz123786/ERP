<?php
/**
 * verify_upgrade_payment.php
 *
 * Verifies the one-time upgrade-to-Platinum payment (a Razorpay Order,
 * not a Subscription — signature format matches
 * verify_razorpay_payment.php's order_id|payment_id pattern).
 *
 * On success: UPDATES the user's existing subscription row in place —
 * device_type becomes 'platinum', but expires_at is left UNCHANGED.
 * This is deliberate: the user already paid for a certain end date:
 * paying the upgrade difference gives them Platinum FEATURES for their
 * REMAINING time, not a brand new full-duration term starting today.
 *
 * ── KNOWN LIMITATION — please read before relying on this for
 * customers with autopay/recurring billing enabled ──
 * This does NOT touch auto_pay_mandates. If the user has an active
 * Razorpay Subscription (recurring autopay) for their current plan,
 * their NEXT automatic renewal will still charge at their OLD plan's
 * price/tier, not Platinum — because changing what a live Razorpay
 * Subscription charges going forward requires calling Razorpay's
 * "update subscription" API with its own separate risks (proration
 * timing, mid-cycle behavior differs by plan), which was deliberately
 * NOT attempted here without your explicit sign-off. In practice this
 * mainly affects monthly-autopay customers; yearly/2yr/3yr customers
 * without autopay enabled are unaffected until their manual renewal.
 */
session_start();
require_once 'db.php';
require_once 'razorpay_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

$razorpay_order_id   = $_POST['razorpay_order_id'] ?? '';
$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_signature  = $_POST['razorpay_signature'] ?? '';

if (empty($razorpay_order_id) || empty($razorpay_payment_id) || empty($razorpay_signature)) {
    echo json_encode(['success' => false, 'error' => 'Missing payment details']);
    exit();
}

// Confirm this order_id was actually issued to THIS logged-in user for
// THIS upgrade attempt — mirrors verify_razorpay_payment.php's check
// against users.trial_razorpay_order_id, using the session-based
// equivalent set by create_upgrade_order.php.
if (
    !isset($_SESSION['pending_upgrade_order_id'], $_SESSION['pending_upgrade_subscription_id'])
    || $_SESSION['pending_upgrade_order_id'] !== $razorpay_order_id
) {
    echo json_encode(['success' => false, 'error' => 'Order mismatch']);
    exit();
}

$subscriptionId = (int)$_SESSION['pending_upgrade_subscription_id'];

// ══════════════════════════════════════════════
// SIGNATURE VERIFICATION — Order-style (order_id|payment_id), matching
// verify_razorpay_payment.php's trial payment. This is a Razorpay Order,
// NOT a Subscription, so this is the CORRECT signature format here —
// do not use the subscription-style (payment_id|subscription_id) format
// verify_subscription_payment.php uses; that's for a different Razorpay
// product and would make every signature check fail.
// ══════════════════════════════════════════════
$expectedSignature = hash_hmac('sha256', $razorpay_order_id . '|' . $razorpay_payment_id, RAZORPAY_KEY_SECRET);

if (!hash_equals($expectedSignature, $razorpay_signature)) {
    echo json_encode(['success' => false, 'error' => 'Payment verification failed']);
    exit();
}

// Guard against a duplicate call for the same payment (double-click,
// network retry, etc.) actually double-crediting anything — the
// UPDATE below is naturally idempotent (setting device_type=platinum
// twice has the same effect as once), but we still avoid re-adding the
// paid amount twice.
$dupCheck = $pdo->prepare("SELECT id FROM subscriptions WHERE upgrade_razorpay_payment_id = ?");
$dupCheck->execute([$razorpay_payment_id]);

if ($dupCheck->fetch()) {
    // Already processed this exact payment before — report success
    // without re-applying anything, so a retried request is harmless.
    echo json_encode(['success' => true]);
    exit();
}

// Re-fetch the subscription fresh (not trusting session state alone for
// the actual amounts) to compute the real amount actually paid.
$subStmt = $pdo->prepare("SELECT * FROM subscriptions WHERE id = ? AND user_id = ?");
$subStmt->execute([$subscriptionId, $user_id]);
$sub = $subStmt->fetch(PDO::FETCH_ASSOC);

if (!$sub) {
    echo json_encode(['success' => false, 'error' => 'Original subscription not found']);
    exit();
}

if ($sub['device_type'] === 'platinum') {
    // Already Platinum somehow (e.g. upgraded via another tab) — nothing
    // further to do, report success.
    echo json_encode(['success' => true]);
    exit();
}

require_once 'pricing_config.php';
$currentPriceData = getPlanPriceWithGST($sub['portal_type'], $sub['billing_period'], $sub['device_type']);
$platinumPriceData = getPlanPriceWithGST($sub['portal_type'], $sub['billing_period'], 'platinum');
$upgradeDifference = ($currentPriceData && $platinumPriceData)
    ? round($platinumPriceData['total'] - $currentPriceData['total'], 2)
    : 0;

// Update the EXISTING row in place: device_type -> platinum, expires_at
// UNCHANGED (see file header comment for why), amount_paid increased by
// the upgrade amount actually paid so total lifetime payment stays
// accurate for admin reporting.
$updateStmt = $pdo->prepare("
    UPDATE subscriptions
    SET device_type = 'platinum',
        amount_paid = amount_paid + ?,
        upgrade_razorpay_payment_id = ?
    WHERE id = ? AND user_id = ?
");
$updateStmt->execute([$upgradeDifference, $razorpay_payment_id, $subscriptionId, $user_id]);

// Clear the pending-upgrade session markers now that this is resolved.
unset($_SESSION['pending_upgrade_order_id'], $_SESSION['pending_upgrade_subscription_id']);

echo json_encode(['success' => true]);
?>
