<?php
require_once 'db.php';
require_once 'razorpay_config.php';
require_once 'pricing_config.php';

if (file_exists(__DIR__ . '/razorpay_webhook_secret.php')) {
    require_once 'razorpay_webhook_secret.php';
}
if (!defined('RAZORPAY_WEBHOOK_SECRET')) {
    define('RAZORPAY_WEBHOOK_SECRET', 'PASTE_YOUR_WEBHOOK_SECRET_HERE');
}

$rawBody = file_get_contents('php://input');
$receivedSignature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';

$eventTypeForLog = json_decode($rawBody, true)['event'] ?? 'unknown';
$logStmt = $pdo->prepare("INSERT INTO auto_pay_webhook_log (event_type, payload) VALUES (?, ?)");
$logStmt->execute([$eventTypeForLog, $rawBody]);

$expectedSignature = hash_hmac('sha256', $rawBody, RAZORPAY_WEBHOOK_SECRET);
if (!hash_equals($expectedSignature, $receivedSignature)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid signature']);
    exit();
}

$payload = json_decode($rawBody, true);
if (!$payload || empty($payload['event'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Malformed payload']);
    exit();
}

$event = $payload['event'];
$subEntity = $payload['payload']['subscription']['entity'] ?? null;

if (!$subEntity || empty($subEntity['id'])) {
    http_response_code(200);
    echo json_encode(['status' => 'ignored']);
    exit();
}

$razorpaySubId = $subEntity['id'];

$mandateStmt = $pdo->prepare("SELECT * FROM auto_pay_mandates WHERE razorpay_subscription_id = ?");
$mandateStmt->execute([$razorpaySubId]);
$mandate = $mandateStmt->fetch(PDO::FETCH_ASSOC);

if (!$mandate) {
    http_response_code(200);
    echo json_encode(['status' => 'unknown_subscription']);
    exit();
}

switch ($event) {
    case 'subscription.charged':
        $billingPeriod = $mandate['billing_period'];

        $deviceType = 'desktop_mobile';
        $pricing = getSubscriptionPricing();
        foreach ($pricing[$mandate['portal_type']][$billingPeriod] as $dt => $info) {
            if ($info['plan_id'] === $mandate['razorpay_plan_id']) {
                $deviceType = $dt;
                break;
            }
        }
        $priceData = getPlanPriceWithGST($mandate['portal_type'], $billingPeriod, $deviceType);
        $amountPaid = $priceData ? $priceData['total'] : 0;

        $intervalSql = [
            'monthly' => 'INTERVAL 1 MONTH',
            'yearly'  => 'INTERVAL 1 YEAR',
            '2 year'  => 'INTERVAL 2 YEAR',
            '3 year'  => 'INTERVAL 3 YEAR',
        ][$billingPeriod] ?? 'INTERVAL 1 MONTH';

        $paymentEntity = $payload['payload']['payment']['entity'] ?? null;
        $razorpayPaymentId = $paymentEntity['id'] ?? ('webhook_' . $razorpaySubId . '_' . time());

        $dupCheck = $pdo->prepare("SELECT id FROM subscriptions WHERE razorpay_payment_id = ?");
        $dupCheck->execute([$razorpayPaymentId]);

        if (!$dupCheck->fetch()) {
            $currentExpiry = $pdo->prepare("
                SELECT expires_at FROM subscriptions
                WHERE user_id = ? AND portal_type = ?
                ORDER BY expires_at DESC LIMIT 1
            ");
            $currentExpiry->execute([$mandate['user_id'], $mandate['portal_type']]);
            $existingExpiry = $currentExpiry->fetchColumn();
            $baseTime = ($existingExpiry && strtotime($existingExpiry) > time()) ? $existingExpiry : date('Y-m-d H:i:s');

            $stmt = $pdo->prepare("
                INSERT INTO subscriptions
                    (user_id, portal_type, device_type, billing_period, amount_paid,
                     razorpay_payment_id, starts_at, expires_at)
                VALUES
                    (?, ?, ?, ?, ?, ?, NOW(), DATE_ADD(?, $intervalSql))
            ");
            $stmt->execute([
                $mandate['user_id'], $mandate['portal_type'], $deviceType,
                $billingPeriod, $amountPaid, $razorpayPaymentId, $baseTime,
            ]);
        }

        $pdo->prepare("UPDATE auto_pay_mandates SET status = 'active', last_charged_at = NOW(), updated_at = NOW() WHERE id = ?")
            ->execute([$mandate['id']]);
        break;

    case 'subscription.cancelled':
        $pdo->prepare("UPDATE auto_pay_mandates SET status = 'cancelled', updated_at = NOW() WHERE id = ?")
            ->execute([$mandate['id']]);
        break;

    case 'subscription.halted':
        $pdo->prepare("UPDATE auto_pay_mandates SET status = 'halted', updated_at = NOW() WHERE id = ?")
            ->execute([$mandate['id']]);
        break;

    case 'subscription.completed':
        $pdo->prepare("UPDATE auto_pay_mandates SET status = 'completed', updated_at = NOW() WHERE id = ?")
            ->execute([$mandate['id']]);
        break;
}

http_response_code(200);
echo json_encode(['status' => 'ok']);
?>
