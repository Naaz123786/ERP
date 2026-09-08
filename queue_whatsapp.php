<?php
session_start();
require_once 'db.php';

// Verify request parameters
if (!isset($_SESSION['company_id']) || !isset($_POST['phone']) || !isset($_POST['message'])) {
    http_response_code(400);
    exit('Invalid request parameters');
}

$company_id = $_SESSION['company_id'];
$phone = $_POST['phone'];
$message = $_POST['message'];

// UPDATED TO NEW RENDER URL
$apiUrl = 'https://success-whatsapp-api-b55x.onrender.com/api/send-message';
$apiSecret = 'SUCCESS_ERP_SECRET_KEY_2026';

$payload = json_encode([
    'companyId' => (string)$company_id,
    'phone' => $phone,
    'message' => $message
]);

$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiSecret
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    echo "Success";
} else {
    http_response_code(500);
    echo "Error sending message: " . $response;
}
?>