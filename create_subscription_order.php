<?php
// Creates a Razorpay SUBSCRIPTION (with automatic self-healing for plan IDs)
session_start();
require_once 'db.php';
require_once 'razorpay_config.php';
require_once 'pricing_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id       = $_SESSION['user_id'];
$portalType    = $_SESSION['portal_type'] ?? null;
$deviceType    = $_POST['device_type'] ?? '';
$billingPeriod = $_POST['billing_period'] ?? '';

// Server-side validation
if (!in_array($portalType, ['shop', 'company'], true)) {
    echo json_encode(['error' => 'No portal selected']);
    exit();
}
if (!in_array($deviceType, ['desktop_mobile', 'mobile_only', 'platinum'], true)) {
    echo json_encode(['error' => 'Invalid device type']);
    exit();
}
if (!in_array($billingPeriod, ['monthly', 'yearly', '2 year', '3 year'], true)) {
    echo json_encode(['error' => 'Invalid billing period']);
    exit();
}

$planId = getRazorpayPlanId($portalType, $billingPeriod, $deviceType);

// Helper function to create razorpay plan on the fly if invalid or missing
function createRazorpayPlan($portalType, $billingPeriod, $deviceType) {
    $pi = getRazorpayPeriodInterval($billingPeriod);
    $priceData = getPlanPriceWithGST($portalType, $billingPeriod, $deviceType);
    if (!$pi || !$priceData) return null;
    $price = $priceData['total'];

    $planName = ucfirst($portalType) . ' ' . ucfirst($billingPeriod) . ' ' . $deviceType;

    $ch = curl_init('https://api.razorpay.com/v1/plans');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'period'   => $pi['period'],
        'interval' => $pi['interval'],
        'item'     => [
            'name'        => $planName,
            'amount'      => (int)round($price * 100), // paise
            'currency'    => 'INR',
            'description' => 'Successworks ' . $planName . ' subscription',
        ],
        'notes' => [
            'portal_type'    => $portalType,
            'billing_period' => $billingPeriod,
            'device_type'    => $deviceType,
        ],
    ]));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);
    return $data['id'] ?? null;
}

// Helper function to dynamically update pricing_config.php on disk
function updatePricingConfigFile($portalType, $billingPeriod, $deviceType, $newPlanId) {
    $filePath = __DIR__ . '/pricing_config.php';
    if (!is_writable($filePath)) return;

    $content = file_get_contents($filePath);
    if (!$content) return;

    $pricing = getSubscriptionPricing();
    $oldPlanId = $pricing[$portalType][$billingPeriod][$deviceType]['plan_id'] ?? null;

    if ($oldPlanId && strpos($content, $oldPlanId) !== false) {
        $updatedContent = str_replace($oldPlanId, $newPlanId, $content);
        file_put_contents($filePath, $updatedContent);
    }
}

// Verify if the plan ID exists and its price matches the config price.
// If it is missing, or if the price has been changed locally, we auto-create a new plan on Razorpay.
$priceData = getPlanPriceWithGST($portalType, $billingPeriod, $deviceType);
$needNewPlan = false;

if (!$planId) {
    $needNewPlan = true;
} else {
    $ch = curl_init('https://api.razorpay.com/v1/plans/' . $planId);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        $planDetails = json_decode($response, true);
        if ($priceData) {
            $expectedAmount = (int)round($priceData['total'] * 100); // in paise
            if (isset($planDetails['item']['amount']) && (int)$planDetails['item']['amount'] !== $expectedAmount) {
                $needNewPlan = true;
            }
        }
    } elseif ($httpCode === 404) {
        $needNewPlan = true;
    }
}

if ($needNewPlan) {
    $newPlanId = createRazorpayPlan($portalType, $billingPeriod, $deviceType);
    if ($newPlanId) {
        updatePricingConfigFile($portalType, $billingPeriod, $deviceType, $newPlanId);
        $planId = $newPlanId;
    }
}

if (!$planId) {
    echo json_encode(['error' => 'This plan is not available for purchase yet. Please contact support.']);
    exit();
}

// Helper to request subscription creation from Razorpay
function requestRazorpaySubscription($planId, $billingPeriod, $user_id, $portalType, $deviceType) {
    $cyclesPerThreeYears = [
        'monthly' => 36,
        'yearly'  => 3,
        '2 year'  => 2,
        '3 year'  => 1,
    ][$billingPeriod] ?? 1;

    $ch = curl_init('https://api.razorpay.com/v1/subscriptions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'plan_id'         => $planId,
        'total_count'     => $cyclesPerThreeYears,
        'customer_notify' => 1,
        'notes' => [
            'user_id'        => (string)$user_id,
            'portal_type'    => $portalType,
            'billing_period' => $billingPeriod,
            'device_type'    => $deviceType,
        ],
    ]));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'httpCode' => $httpCode,
        'data'     => json_decode($response, true),
    ];
}

// 1. Attempt to create subscription
$res = requestRazorpaySubscription($planId, $billingPeriod, $user_id, $portalType, $deviceType);

// 2. AUTO-HEALING: If Razorpay returns "invalid ID", create a fresh Live Plan on the fly and retry!
if ($res['httpCode'] !== 200 && isset($res['data']['error']['description']) && strpos(strtolower($res['data']['error']['description']), 'invalid') !== false) {
    $newPlanId = createRazorpayPlan($portalType, $billingPeriod, $deviceType);
    if ($newPlanId) {
        updatePricingConfigFile($portalType, $billingPeriod, $deviceType, $newPlanId);
        $planId = $newPlanId;
        // Retry creating subscription with the new Plan ID
        $res = requestRazorpaySubscription($planId, $billingPeriod, $user_id, $portalType, $deviceType);
    }
}

$httpCode = $res['httpCode'];
$data     = $res['data'];

if ($httpCode !== 200 || empty($data['id'])) {
    echo json_encode([
        'error'   => 'Could not create subscription',
        'details' => $data['error']['description'] ?? 'Unknown error',
    ]);
    exit();
}

// Record pending mandate in database
$stmt = $pdo->prepare("
    INSERT INTO auto_pay_mandates
        (user_id, portal_type, billing_period, razorpay_subscription_id, razorpay_plan_id, status)
    VALUES (?, ?, ?, ?, ?, 'created')
    ON DUPLICATE KEY UPDATE
        billing_period = VALUES(billing_period),
        razorpay_subscription_id = VALUES(razorpay_subscription_id),
        razorpay_plan_id = VALUES(razorpay_plan_id),
        status = 'created',
        last_charged_at = NULL,
        updated_at = NOW()
");
$stmt->execute([$user_id, $portalType, $billingPeriod, $data['id'], $planId]);

echo json_encode([
    'subscription_id' => $data['id'],
    'key_id'          => RAZORPAY_KEY_ID,
]);
