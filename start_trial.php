<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$portalType = $_SESSION['portal_type'] ?? 'shop';
$planLabel = $portalType === 'company' ? 'Company' : 'Shop';
$planIcon = $portalType === 'company' ? '🏢' : '🏪';

// Already has active access for this portal — nothing to do here
$stmt = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND portal_type = ? AND expires_at > NOW()");
$stmt->execute([$user_id, $portalType]);
if ($stmt->fetchColumn() > 0) {
    header("Location: dashboard.php");
    exit();
}

// Trial already used for this portal before (now expired) — send to
// real pricing instead, since the ₹1 trial is a one-time-per-portal offer
$stmt = $pdo->prepare("SELECT COUNT(*) FROM subscriptions WHERE user_id = ? AND portal_type = ? AND billing_period = 'trial'");
$stmt->execute([$user_id, $portalType]);
if ($stmt->fetchColumn() > 0) {
    header("Location: plans_pricing.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Start Your Trial — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<style>
    body{background:#f4f6fb;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
    .gate-box{background:#fff;border-radius:16px;max-width:420px;width:100%;padding:36px 32px;box-shadow:0 10px 40px rgba(20,40,80,.1);text-align:center;}
    .gate-icon{width:64px;height:64px;border-radius:50%;background:rgba(63,127,224,.1);display:flex;align-items:center;justify-content:center;font-size:28px;margin:0 auto 20px;}
    .gate-box h1{font-size:19px;font-weight:800;margin:0 0 8px;color:#001a40;}
    .gate-sub{font-size:13px;color:#6b7280;margin-bottom:24px;line-height:1.6;}
    .gate-price{font-size:38px;font-weight:800;color:#001a40;margin-bottom:2px;}
    .gate-price-sub{font-size:12px;color:#6b7280;margin-bottom:26px;}
    .gate-feature-list{text-align:left;margin-bottom:26px;}
    .gate-feature{display:flex;align-items:center;gap:10px;font-size:13px;color:#374151;padding:6px 0;}
    .gate-feature .check{color:#1fa971;font-weight:700;}
    .pay-btn{width:100%;background:#1976d2;color:#fff;border:none;padding:14px;border-radius:10px;font-size:14.5px;font-weight:700;cursor:pointer;transition:background .15s;}
    .pay-btn:hover{background:#1558a8;}
    .pay-btn:disabled{background:#94a3b8;cursor:not-allowed;}
    .gate-err{background:#fef2f2;color:#dc2626;padding:10px 14px;border-radius:8px;font-size:12.5px;margin-top:14px;display:none;}
    .gate-note{font-size:11px;color:#9ca3af;margin-top:18px;line-height:1.6;}
</style>
</head>
<body>
<div class="gate-box">
    <div class="gate-icon"><?php echo $planIcon; ?></div>
    <h1>Start Your 10-Day <?php echo $planLabel; ?> Trial</h1>
    <div class="gate-sub">One quick step to unlock the <?php echo $planLabel; ?> portal — this trial is specific to <?php echo $planLabel; ?>, separate from any other portal.</div>

    <div class="gate-price">₹1</div>
    <div class="gate-price-sub">one-time, to verify your account &amp; start the trial</div>

    <div class="gate-feature-list">
        <div class="gate-feature"><span class="check">✓</span> Full <?php echo $planLabel; ?> portal access for 10 days</div>
        <div class="gate-feature"><span class="check">✓</span> After 10 days, this module locks until you subscribe</div>
        <div class="gate-feature"><span class="check">✓</span> Secure payment via Razorpay</div>
    </div>

    <button type="button" class="pay-btn" id="payBtn" onclick="startPayment()">Pay ₹1 &amp; Start Trial</button>
    <div class="gate-err" id="gateErr"></div>

    <div class="gate-note">Your card/UPI details are handled entirely by Razorpay and never touch our servers.</div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
const PORTAL_LABEL = <?php echo json_encode($planLabel); ?>;

function showError(msg){
    const el = document.getElementById('gateErr');
    el.textContent = msg;
    el.style.display = 'block';
}

function startPayment(){
    const btn = document.getElementById('payBtn');
    btn.disabled = true;
    btn.textContent = 'Preparing payment…';
    document.getElementById('gateErr').style.display = 'none';

    const fd = new FormData();
    fd.append('device_type', 'desktop_mobile');
    fd.append('billing_period', 'trial');

    fetch('create_razorpay_order.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                showError(data.details || data.error);
                btn.disabled = false;
                btn.textContent = 'Pay ₹1 & Start Trial';
                return;
            }

            const options = {
                key: data.key_id,
                amount: data.amount,
                currency: data.currency,
                order_id: data.order_id,
                name: 'Successworks',
                description: PORTAL_LABEL + ' — 10-Day Trial Activation',
                handler: function(response){
                    btn.textContent = 'Verifying payment…';
                    const vfd = new FormData();
                    vfd.append('razorpay_order_id', response.razorpay_order_id);
                    vfd.append('razorpay_payment_id', response.razorpay_payment_id);
                    vfd.append('razorpay_signature', response.razorpay_signature);

                    fetch('verify_razorpay_payment.php', { method: 'POST', body: vfd })
                        .then(r => r.json())
                        .then(result => {
                            if (result.success) {
                                window.location.href = 'dashboard.php';
                            } else {
                                showError(result.error || 'Payment could not be verified. If money was deducted, please contact support.');
                                btn.disabled = false;
                                btn.textContent = 'Pay ₹1 & Start Trial';
                            }
                        })
                        .catch(() => {
                            showError('Network error while verifying payment. Please contact support before retrying.');
                            btn.disabled = false;
                            btn.textContent = 'Pay ₹1 & Start Trial';
                        });
                },
                modal: {
                    ondismiss: function(){
                        btn.disabled = false;
                        btn.textContent = 'Pay ₹1 & Start Trial';
                    }
                },
                theme: { color: '#1976d2' }
            };

            const rzp = new Razorpay(options);
            rzp.on('payment.failed', function(resp){
                showError('Payment failed: ' + (resp.error.description || 'Please try again.'));
                btn.disabled = false;
                btn.textContent = 'Pay ₹1 & Start Trial';
            });
            rzp.open();
            btn.textContent = 'Pay ₹1 & Start Trial';
            btn.disabled = false;
        })
        .catch(() => {
            showError('Could not start payment. Please check your connection and try again.');
            btn.disabled = false;
            btn.textContent = 'Pay ₹1 & Start Trial';
        });
}
</script>
</body>
</html>