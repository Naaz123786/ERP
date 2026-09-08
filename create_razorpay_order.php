<?php
session_start();
require_once 'db.php';
require_once 'razorpay_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];
$receipt = 'trial_' . $user_id . '_' . time();

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'amount'          => TRIAL_FEE_PAISE,
    'currency'        => 'INR',
    'receipt'         => $receipt,
    'payment_capture' => 1,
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

// Remember this pending order against the user so verify_razorpay_payment.php
// can confirm the payment that comes back actually belongs to them
$stmt = $pdo->prepare("UPDATE users SET trial_razorpay_order_id = ? WHERE id = ?");
$stmt->execute([$data['id'], $user_id]);

echo json_encode([
    'order_id' => $data['id'],
    'amount'   => $data['amount'],
    'currency' => $data['currency'],
    'key_id'   => RAZORPAY_KEY_ID,
]);
?>
