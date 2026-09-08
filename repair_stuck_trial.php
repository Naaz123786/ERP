<?php
// ══════════════════════════════════════════════════════════
// ONE-TIME REPAIR — manually activates the trial for an account
// that already paid ₹1 via Razorpay but got stuck in a loop
// because the old verify_razorpay_payment.php never inserted a
// row into the `subscriptions` table.
//
// DELETE THIS FILE FROM YOUR SERVER after running it once.
// ══════════════════════════════════════════════════════════

session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    die("You must be logged in as the stuck account first, then open this page.");
}

$user_id = $_SESSION['user_id'];
$portalType = $_SESSION['portal_type'] ?? 'shop';

echo "<h2>Repair tool — user_id: {$user_id}, portal_type: " . htmlspecialchars($portalType) . "</h2>";

// Check if they already have an active subscription (maybe this already worked)
$stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND portal_type = ? AND expires_at > NOW()");
$stmt->execute([$user_id, $portalType]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existing) {
    echo "<p style='color:green;'>✅ You already have an active subscription — no repair needed:</p>";
    echo "<pre>" . htmlspecialchars(print_r($existing, true)) . "</pre>";
    echo "<p><a href='dashboard.php'>Go to Dashboard</a></p>";
    exit();
}

// Check users.trial_razorpay_payment_id to grab the real payment_id if we have it
$stmt = $pdo->prepare("SELECT trial_razorpay_order_id, trial_razorpay_payment_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$userRow = $stmt->fetch(PDO::FETCH_ASSOC);

$orderId   = $userRow['trial_razorpay_order_id']   ?? ('manual_repair_order_' . time());
$paymentId = $userRow['trial_razorpay_payment_id']  ?? ('manual_repair_payment_' . time());

echo "<p>Found on users table — order_id: " . htmlspecialchars($orderId) . ", payment_id: " . htmlspecialchars($paymentId) . "</p>";

if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions
            (user_id, portal_type, device_type, billing_period, amount_paid,
             razorpay_order_id, razorpay_payment_id, starts_at, expires_at)
        VALUES
            (?, ?, 'desktop_mobile', 'trial', 1.00, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 15 DAY))
    ");
    $stmt->execute([$user_id, $portalType, $orderId, $paymentId]);

    echo "<h2 style='color:green;'>✅ Trial activated! 15 days from now.</h2>";
    echo "<p><a href='dashboard.php'>Go to Dashboard now</a></p>";
} else {
    echo "<p><a href='?confirm=yes' style='background:#2563eb;color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none;'>Click here to activate my paid trial</a></p>";
}
