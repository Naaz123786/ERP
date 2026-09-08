<?php
session_start();
require_once 'db.php';
require_once 'pricing_config.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$portalType = $_SESSION['portal_type'] ?? null;

if ($portalType !== 'company') {
    header("Location: plans_pricing.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT billing_period, device_type, expires_at
    FROM subscriptions
    WHERE user_id = ? AND portal_type = ? AND expires_at > NOW()
    ORDER BY expires_at DESC
    LIMIT 1
");
$stmt->execute([$user_id, $portalType]);
$currentSub = $stmt->fetch(PDO::FETCH_ASSOC);

// No active plan, on trial, or already Platinum — nothing to upgrade
// here, send back to the normal pricing page.
if (!$currentSub || $currentSub['billing_period'] === 'trial' || $currentSub['device_type'] === 'platinum') {
    header("Location: plans_pricing.php");
    exit();
}

$billingPeriod = $currentSub['billing_period'];
$currentDeviceType = $currentSub['device_type'];

$currentPriceData = getPlanPriceWithGST($portalType, $billingPeriod, $currentDeviceType);
$platinumPriceData = getPlanPriceWithGST($portalType, $billingPeriod, 'platinum');

if (!$currentPriceData || !$platinumPriceData) {
    header("Location: plans_pricing.php");
    exit();
}

$upgradeDifference = round($platinumPriceData['total'] - $currentPriceData['total'], 2);
$cannotUpgrade = $upgradeDifference <= 0;

$durationLabels = [
    'monthly' => '1 Month',
    'yearly'  => '1 Year',
    '2 year'  => '2 Years',
    '3 year'  => '3 Years',
];
$durationLabel = $durationLabels[$billingPeriod] ?? $billingPeriod;
$deviceLabels = ['desktop_mobile' => 'Desktop + Mobile', 'mobile_only' => 'Mobile Only'];
$currentDeviceLabel = $deviceLabels[$currentDeviceType] ?? $currentDeviceType;
$expiresAtFormatted = date('d M Y', strtotime($currentSub['expires_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upgrade to Platinum — Successworks</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
<link href="theme.css?v=2" rel="stylesheet">
<style>
    body { font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; background:#f4f6fb; }
    .pay-card { max-width: 460px; width: 100%; background: #fff; border-radius: 16px; padding: 40px 32px; box-shadow: 0 10px 30px rgba(0,26,64,.08); text-align: center; }
    .pay-icon { width: 64px; height: 64px; background: #fff7e6; color: #d97706; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 20px; }
    .pay-title { font-weight: 800; color: #001a40; font-size: 1.3rem; margin-bottom: 6px; }
    .pay-sub { color: #5a6478; font-size: 13.5px; margin-bottom: 20px; }
    .plan-compare { background:#f8f9fb; border-radius:12px; padding:16px 18px; margin-bottom:20px; text-align:left; font-size:13px; }
    .plan-compare .row { display:flex; justify-content:space-between; padding:5px 0; }
    .plan-compare .row.total { border-top:1px solid #e2e6ee; margin-top:8px; padding-top:10px; font-weight:800; color:#001a40; }
    .pay-amount { font-size: 2.2rem; font-weight: 900; color: #001a40; margin-bottom: 4px; }
    .pay-amount-note { color: #8792a2; font-size: 12px; margin-bottom: 24px; }
    .btn-pay { background: linear-gradient(90deg,#d97706,#f59e0b); color: #fff; border: none; padding: 14px; border-radius: 10px; font-weight: 700; font-size: 15px; width: 100%; cursor: pointer; }
    .btn-pay:disabled { opacity: 0.6; cursor: wait; }
    .pay-error { color: #dc2626; font-size: 12.5px; margin-top: 14px; background: #fef2f2; padding: 10px; border-radius: 8px; display: none; }
    .back-link { display: inline-block; margin-top: 20px; color: #8792a2; font-size: 12.5px; text-decoration: none; }
</style>
</head>
<body class="d-flex align-items-center justify-content-center vh-100">

<div class="pay-card">
    <div class="pay-icon">👑</div>
    <div class="pay-title">Upgrade to Platinum</div>
    <div class="pay-sub">Keep your current expiry date (<?php echo htmlspecialchars($expiresAtFormatted); ?>) — just pay the difference to unlock Platinum for your remaining time.</div>

    <div class="plan-compare">
        <div class="row"><span>Current plan (<?php echo htmlspecialchars($currentDeviceLabel); ?>, <?php echo htmlspecialchars($durationLabel); ?>)</span><span>₹<?php echo number_format($currentPriceData['total'], 2); ?></span></div>
        <div class="row"><span>Platinum (<?php echo htmlspecialchars($durationLabel); ?>)</span><span>₹<?php echo number_format($platinumPriceData['total'], 2); ?></span></div>
        <div class="row total"><span>You pay now</span><span>₹<?php echo number_format(max($upgradeDifference, 0), 2); ?></span></div>
    </div>

    <?php if ($cannotUpgrade): ?>
        <div class="pay-error" style="display:block;">Your current plan is already priced at or above Platinum for this duration. Please contact support to switch plans.</div>
        <a href="plans_pricing.php" class="back-link">← Back to Plans &amp; Pricing</a>
    <?php else: ?>
        <div class="pay-amount">₹<?php echo number_format($upgradeDifference, 2); ?></div>
        <div class="pay-amount-note">One-time upgrade charge · rest of this billing period only</div>

        <button id="payBtn" class="btn-pay" onclick="startUpgradePayment()">Pay ₹<?php echo number_format($upgradeDifference, 2); ?> &amp; Upgrade</button>
        <div id="payError" class="pay-error"></div>

        <a href="plans_pricing.php" class="back-link">← Back to Plans &amp; Pricing</a>
    <?php endif; ?>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
function startUpgradePayment() {
    const btn = document.getElementById('payBtn');
    const errorBox = document.getElementById('payError');
    errorBox.style.display = 'none';
    btn.disabled = true;
    btn.textContent = 'Please wait…';

    fetch('create_upgrade_order.php', { method: 'POST' })
        .then(res => res.json())
        .then(data => {
            if (data.error) {
                showError(data.error);
                return;
            }

            const options = {
                key: data.key_id,
                amount: data.amount,
                currency: data.currency,
                name: 'Successworks',
                description: 'Upgrade to Platinum',
                order_id: data.order_id,
                handler: function (response) {
                    const fd = new FormData();
                    fd.append('razorpay_order_id', response.razorpay_order_id);
                    fd.append('razorpay_payment_id', response.razorpay_payment_id);
                    fd.append('razorpay_signature', response.razorpay_signature);

                    fetch('verify_upgrade_payment.php', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(verifyData => {
                            if (verifyData.success) {
                                window.location.href = 'dashboard.php';
                            } else {
                                showError(verifyData.error || 'Payment could not be verified.');
                            }
                        })
                        .catch(() => showError('Payment could not be verified. Please contact support if amount was deducted.'));
                },
                modal: {
                    ondismiss: function () {
                        btn.disabled = false;
                        btn.textContent = 'Pay ₹<?php echo number_format($upgradeDifference, 2); ?> & Upgrade';
                    }
                },
                theme: { color: '#d97706' }
            };

            const rzp = new Razorpay(options);
            rzp.on('payment.failed', function (response) {
                showError(response.error.description || 'Payment failed. Please try again.');
                btn.disabled = false;
                btn.textContent = 'Pay ₹<?php echo number_format($upgradeDifference, 2); ?> & Upgrade';
            });
            rzp.open();
        })
        .catch(() => showError('Could not start payment. Please check your connection and try again.'));

    function showError(msg) {
        errorBox.textContent = msg;
        errorBox.style.display = 'block';
        btn.disabled = false;
        btn.textContent = 'Pay ₹<?php echo number_format($upgradeDifference, 2); ?> & Upgrade';
    }
}
</script>

</body>
</html>
