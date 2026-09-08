<?php
// ══════════════════════════════════════════════════════════
// Verifies the FIRST charge of a new Razorpay Subscription and activates
// paid access for that portal. All RENEWAL charges after this one happen
// automatically on Razorpay's servers — this script does not run again for
// those; razorpay_webhook.php handles them instead.
// ══════════════════════════════════════════════════════════
session_start();
require_once 'db.php';
require_once 'razorpay_config.php';
require_once 'pricing_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$portalType = $_SESSION['portal_type'] ?? null;

$razorpay_subscription_id = $_POST['razorpay_subscription_id'] ?? '';
$razorpay_payment_id      = $_POST['razorpay_payment_id'] ?? '';
$razorpay_signature       = $_POST['razorpay_signature'] ?? '';

if (empty($razorpay_subscription_id) || empty($razorpay_payment_id) || empty($razorpay_signature)) {
    echo json_encode(['success' => false, 'error' => 'Missing payment details']);
    exit();
}

// Confirm this subscription_id was actually issued to THIS logged-in user
// for THIS portal (stops replaying someone else's subscription/payment id)
$stmt = $pdo->prepare("SELECT * FROM auto_pay_mandates WHERE user_id = ? AND portal_type = ? AND razorpay_subscription_id = ?");
$stmt->execute([$user_id, $portalType, $razorpay_subscription_id]);
$mandate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$mandate) {
    echo json_encode(['success' => false, 'error' => 'Subscription mismatch']);
    exit();
}

// ══════════════════════════════════════════════
// SIGNATURE VERIFICATION — Razorpay SUBSCRIPTION payments are signed as
// payment_id|subscription_id (note: this order is different from the
// order_id|payment_id format used for one-time Orders in
// verify_razorpay_payment.php — mixing the two up makes every signature
// check fail). We recompute it ourselves and compare; never skip this.
// ══════════════════════════════════════════════
$expectedSignature = hash_hmac('sha256', $razorpay_payment_id . '|' . $razorpay_subscription_id, RAZORPAY_KEY_SECRET);

if (!hash_equals($expectedSignature, $razorpay_signature)) {
    echo json_encode(['success' => false, 'error' => 'Payment verification failed']);
    exit();
}

$billingPeriod = $mandate['billing_period'];
$deviceType = null;
// Recover device_type from the plan_id this mandate was created against
// (pricing_config.php is the source of truth; walk it to find the match)
$pricing = getSubscriptionPricing();
foreach ($pricing[$portalType][$billingPeriod] as $dt => $info) {
    if ($info['plan_id'] === $mandate['razorpay_plan_id']) {
        $deviceType = $dt;
        break;
    }
}
$deviceType = $deviceType ?? 'desktop_mobile'; // safe fallback, should not normally happen

$priceData = getPlanPriceWithGST($portalType, $billingPeriod, $deviceType);
$amountPaid = $priceData ? $priceData['total'] : 0;

$intervalSql = [
    'monthly' => 'INTERVAL 1 MONTH',
    'yearly'  => 'INTERVAL 1 YEAR',
    '2 year'  => 'INTERVAL 2 YEAR',
    '3 year'  => 'INTERVAL 3 YEAR',
][$billingPeriod] ?? 'INTERVAL 1 MONTH';

// Guard against inserting a duplicate row if this endpoint is somehow
// called twice for the same payment (double-click, network retry, etc.)
$dupCheck = $pdo->prepare("SELECT id FROM subscriptions WHERE razorpay_payment_id = ?");
$dupCheck->execute([$razorpay_payment_id]);

if (!$dupCheck->fetch()) {
    // trial_check.php (the gatekeeper on every protected page) reads from
    // the `subscriptions` table, so a real access-granting row must be
    // inserted here exactly as the one-time trial flow already does.
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions
            (user_id, portal_type, device_type, billing_period, amount_paid,
             razorpay_payment_id, starts_at, expires_at)
        VALUES
            (?, ?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), $intervalSql))
    ");
    $stmt->execute([$user_id, $portalType, $deviceType, $billingPeriod, $amountPaid, $razorpay_payment_id]);

    // 🚀 CLIENT REFERRAL COMMISSION NOTIFICATION
    // Fires only on a genuinely NEW paid subscription row (inside this
    // !$dupCheck->fetch() block), so a retried/duplicate call for the
    // same payment never sends the notification twice. Only applies
    // when this user was referred by an EXISTING CLIENT (via their own
    // email as the referral code on Refer & Earn) — telecaller-referred
    // signups already have their own separate tracking in
    // "My Converted Customers" and are not emailed here.
    $referredByStmt = $pdo->prepare("SELECT referred_by_user_id FROM users WHERE id = ?");
    $referredByStmt->execute([$user_id]);
    $referredByUserId = $referredByStmt->fetchColumn();

    if (!empty($referredByUserId) && $billingPeriod !== 'trial') {
        $referrerStmt = $pdo->prepare("SELECT username, email, referral_upi_id FROM users WHERE id = ?");
        $referrerStmt->execute([$referredByUserId]);
        $referrer = $referrerStmt->fetch(PDO::FETCH_ASSOC);

        $friendStmt = $pdo->prepare("SELECT username, email, mobile_number FROM users WHERE id = ?");
        $friendStmt->execute([$user_id]);
        $friend = $friendStmt->fetch(PDO::FETCH_ASSOC);

        if ($referrer && $friend) {
            sendReferralCommissionEmail($referrer, $friend, $billingPeriod, $amountPaid);
        }
    }
}

// Mark the mandate active and record when it was first charged —
// razorpay_webhook.php updates last_charged_at again on every future
// automatic renewal charge.
$stmt = $pdo->prepare("
    UPDATE auto_pay_mandates
    SET status = 'active', last_charged_at = NOW(), updated_at = NOW()
    WHERE id = ?
");
$stmt->execute([$mandate['id']]);

echo json_encode(['success' => true]);

/**
 * Emails the referral notification via Mailgun's HTTP API — same
 * credentials, domain, and recipient list already used in
 * process_register.php's sendReferralNotificationEmail(), so this
 * reaches the same inboxes that are already confirmed working.
 *
 * Deliberately does NOT include any commission ₹ amount or percentage
 * — the referrer (e.g. tailormanya2@gmail.com) is paid manually via
 * UPI/QR code, at whatever amount is decided separately, not
 * calculated or shown here.
 *
 * If the referrer has saved a payout UPI ID on refer_and_earn.php, this
 * fetches a real QR code image (same upi://pay deep-link format
 * bank_accounts_list.php's JS builds) and attaches it INLINE in the
 * email, so your boss can scan and pay directly from the email — no
 * separate lookup needed. If the referrer hasn't set a UPI ID yet, or
 * the QR image can't be fetched for any reason, the email still sends
 * as plain text with the referrer's email as a manual fallback — a
 * missing/failed QR never blocks the notification itself.
 */
function sendReferralCommissionEmail(array $referrer, array $friend, string $billingPeriod, float $amountPaid): void {
    $mailgunApiKey = 'ed2183d04c1beeba0bc35d1a1cdc195a-d3a6f780-38a976b4';
    $mailgunDomain = 'sandbox7f26bd2837de4570a8de8a2f9c6646fd.mailgun.org';
    $toAddresses = ['viral@successworks.in', 'virutailor@gmail.com', 'successworks1997@gmail.com'];

    $subject = 'Referral: ' . $referrer['username'] . ' referred ' . $friend['username'] . ' — plan taken';

    $textBody  = "A referred client just took a paid plan on Successworks.\n\n";
    $textBody .= "Referrer (pay manually via UPI/QR): " . $referrer['username'] . " (" . $referrer['email'] . ")\n";
    $referrerUpiId = trim($referrer['referral_upi_id'] ?? '');
    if ($referrerUpiId !== '') {
        $textBody .= "Referrer's UPI ID: " . $referrerUpiId . "\n\n";
    } else {
        $textBody .= "(Referrer hasn't added a payout UPI ID yet — ask them to add one on their Refer & Earn page.)\n\n";
    }
    $textBody .= "Referred Friend:\n";
    $textBody .= "  Name: " . $friend['username'] . "\n";
    $textBody .= "  Email: " . $friend['email'] . "\n";
    $textBody .= "  Mobile: " . ($friend['mobile_number'] ?? '—') . "\n\n";
    $textBody .= "Plan Taken: " . ucfirst($billingPeriod) . "\n";
    $textBody .= "Friend Paid: ₹" . number_format($amountPaid, 2) . "\n";
    $textBody .= "Date: " . date('d-m-Y H:i:s') . "\n";

    // Try to fetch a real QR image for the referrer's UPI ID — this is
    // a best-effort step; any failure here just means the email sends
    // without the inline QR, never a fatal error.
    $qrImageBytes = null;
    if ($referrerUpiId !== '') {
        $upiDeepLink = 'upi://pay?pa=' . rawurlencode($referrerUpiId) . '&pn=' . rawurlencode($referrer['username']) . '&cu=INR';
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . rawurlencode($upiDeepLink);
        $qrCh = curl_init($qrUrl);
        curl_setopt($qrCh, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($qrCh, CURLOPT_TIMEOUT, 8);
        curl_setopt($qrCh, CURLOPT_SSL_VERIFYPEER, true);
        $result = curl_exec($qrCh);
        $qrHttpCode = curl_getinfo($qrCh, CURLINFO_HTTP_CODE);
        curl_close($qrCh);
        if ($qrHttpCode === 200 && !empty($result)) {
            $qrImageBytes = $result;
        }
    }

    $postFields = [
        'from'    => 'Successworks <postmaster@' . $mailgunDomain . '>',
        'to'      => $toAddresses,
        'subject' => $subject,
        'text'    => $textBody,
    ];

    // Only build the HTML + inline attachment version if we actually
    // got a real QR image — otherwise this stays a plain-text email
    // (Mailgun's 'text' field above), which is a complete, working
    // notification on its own.
    $tmpQrFile = null;
    if ($qrImageBytes !== null) {
        $tmpQrFile = tempnam(sys_get_temp_dir(), 'refer_qr_');
        file_put_contents($tmpQrFile, $qrImageBytes);

        $htmlBody = '<html><body style="font-family:sans-serif; color:#1a1a1a;">'
            . '<p>A referred client just took a paid plan on Successworks.</p>'
            . '<p><strong>Referrer (pay manually via UPI/QR):</strong> ' . htmlspecialchars($referrer['username']) . ' (' . htmlspecialchars($referrer['email']) . ')<br>'
            . '<strong>UPI ID:</strong> ' . htmlspecialchars($referrerUpiId) . '</p>'
            . '<p><img src="cid:referral_qr.png" alt="Scan to pay ' . htmlspecialchars($referrerUpiId) . '" width="220" height="220"></p>'
            . '<p><strong>Referred Friend:</strong><br>'
            . 'Name: ' . htmlspecialchars($friend['username']) . '<br>'
            . 'Email: ' . htmlspecialchars($friend['email']) . '<br>'
            . 'Mobile: ' . htmlspecialchars($friend['mobile_number'] ?? '—') . '</p>'
            . '<p><strong>Plan Taken:</strong> ' . htmlspecialchars(ucfirst($billingPeriod)) . '<br>'
            . '<strong>Friend Paid:</strong> ₹' . number_format($amountPaid, 2) . '<br>'
            . '<strong>Date:</strong> ' . date('d-m-Y H:i:s') . '</p>'
            . '</body></html>';

        $postFields['html'] = $htmlBody;
        $postFields['inline'] = new CURLFile($tmpQrFile, 'image/png', 'referral_qr.png');
    }

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => "https://api.mailgun.net/v3/{$mailgunDomain}/messages",
        CURLOPT_USERPWD => "api:{$mailgunApiKey}",
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postFields,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    curl_exec($ch);
    // Response intentionally not checked — a failed notification email
    // must never block or fail the subscription activation itself.
    curl_close($ch);

    if ($tmpQrFile !== null && file_exists($tmpQrFile)) {
        unlink($tmpQrFile);
    }
}
?>
