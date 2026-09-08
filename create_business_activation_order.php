<?php
// Creates a ₹1 Razorpay order for activating a new business type.
// Mirrors create_trial_order.php's exact pattern, kept as a fully
// separate file/column so it never interferes with the existing
// ₹1 trial-activation flow.
session_start();
require_once 'db.php';
require_once 'razorpay_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

if (!isset($_SESSION['pending_business_type']) || !in_array($_SESSION['pending_business_type'], ['manufacturing', 'garage', 'hotel'], true)) {
    echo json_encode(['error' => 'No business type selected']);
    exit();
}

$businessType = $_SESSION['pending_business_type'];
$receipt = 'bizact_' . $user_id . '_' . $businessType . '_' . time();

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'amount'          => TRIAL_FEE_PAISE, // same ₹1 fee constant already used for trial activation
    'currency'        => 'INR',
    'receipt'         => $receipt,
    'payment_capture' => 1,
    'notes'           => [
        'user_id'       => (string)$user_id,
        'business_type' => $businessType,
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
    echo json_encode(['error' => 'Could not create payment order', 'details' => $data['error']['description'] ?? 'Unknown error']);
    exit();
}

// Remember this pending order against the user so
// verify_business_activation_payment.php can confirm the payment
// that comes back actually belongs to them. Uses its OWN column
// (pending_business_razorpay_order_id), never trial_razorpay_order_id,
// so an in-progress trial payment and an in-progress business
// activation payment can never collide.
$stmt = $pdo->prepare("UPDATE users SET pending_business_razorpay_order_id = ? WHERE id = ?");
$stmt->execute([$data['id'], $user_id]);

echo json_encode([
    'order_id' => $data['id'],
    'amount'   => $data['amount'],
    'currency' => $data['currency'],
    'key_id'   => RAZORPAY_KEY_ID,
]);
?>
