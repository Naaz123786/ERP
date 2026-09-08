<?php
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

$stmt = $pdo->prepare("SELECT trial_razorpay_order_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || $row['trial_razorpay_order_id'] !== $razorpay_order_id) {
    echo json_encode(['success' => false, 'error' => 'Order mismatch']);
    exit();
}

$expectedSignature = hash_hmac('sha256', $razorpay_order_id . '|' . $razorpay_payment_id, RAZORPAY_KEY_SECRET);

if (!hash_equals($expectedSignature, $razorpay_signature)) {
    echo json_encode(['success' => false, 'error' => 'Payment verification failed']);
    exit();
}

$portalType = $_SESSION['portal_type'] ?? 'shop';

$dupCheck = $pdo->prepare("SELECT id FROM subscriptions WHERE razorpay_payment_id = ?");
$dupCheck->execute([$razorpay_payment_id]);

if (!$dupCheck->fetch()) {
    $stmt = $pdo->prepare("
        INSERT INTO subscriptions
            (user_id, portal_type, device_type, billing_period, amount_paid,
             razorpay_order_id, razorpay_payment_id, starts_at, expires_at)
        VALUES
            (?, ?, 'desktop_mobile', 'trial', 1.00, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 10 DAY))
    ");
    $stmt->execute([$user_id, $portalType, $razorpay_order_id, $razorpay_payment_id]);
}

$stmt = $pdo->prepare("UPDATE users SET trial_activated_at = NOW(), trial_razorpay_payment_id = ? WHERE id = ?");
$stmt->execute([$razorpay_payment_id, $user_id]);

echo json_encode(['success' => true]);
?>