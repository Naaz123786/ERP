<?php
// File: generate_einvoice.php (STRICT ERROR REPORTING VERSION)
header('Content-Type: application/json');

session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/platinum_feature_gate.php';

// 🚀 PLAN GATE: e-Invoice generation is a Platinum-plan feature (per
// plans_pricing.php). Trial users get full access so the trial shows
// what Platinum offers; once the trial ends, only Platinum keeps
// access — Mobile Only / Desktop + Mobile subscribers get a
// plan_locked response here instead of reaching the real government
// NIC API below.
requirePlatinumAccessForEinvoice($pdo);

$rawInput = file_get_contents('php://input');
$inputData = json_decode($rawInput, true);

if (!$inputData) {
    http_response_code(400);
    echo json_encode([["govt_response" => ["Success" => "N", "ErrorDetails" => [["ErrorMessage" => "No data received from frontend."]]]]]);
    exit;
}

$nicPayload = isset($inputData['transaction']) ? $inputData['transaction'] : $inputData;

// ==========================================
// 🚀 YOUR LIVE CREDENTIALS
// ==========================================
$sandboxApiKey = "key_live_542c7188334e4217a69a36a92aa9007b"; 
$sandboxApiSecret = "secret_live_5cd11c28c4e94cb3addf5f4ab1a62950"; 

$nicUsername = "API_success143"; 
$nicPassword = "Viral@143";
$gstin = "24CELPG1481E1ZR"; 
// ==========================================

// 🧹 STEP 1: CLEAN THE JSON PAYLOAD
function cleanNICPayload($array) {
    foreach ($array as $key => $value) {
        if (is_array($value)) {
            $array[$key] = cleanNICPayload($value);
            if (empty($array[$key]) && $key !== 'ItemList') {
                unset($array[$key]);
            }
        } elseif ($value === "" || $value === null) {
            unset($array[$key]); 
        }
    }
    return $array;
}

$nicPayload = cleanNICPayload($nicPayload);

// Force strict Integer data types
if (isset($nicPayload['EwbDtls']['Distance'])) $nicPayload['EwbDtls']['Distance'] = (int)$nicPayload['EwbDtls']['Distance'];
if (isset($nicPayload['BuyerDtls']['Pin'])) $nicPayload['BuyerDtls']['Pin'] = (int)$nicPayload['BuyerDtls']['Pin'];
if (isset($nicPayload['SellerDtls']['Pin'])) $nicPayload['SellerDtls']['Pin'] = (int)$nicPayload['SellerDtls']['Pin'];
if (isset($nicPayload['DispDtls']['Pin'])) $nicPayload['DispDtls']['Pin'] = (int)$nicPayload['DispDtls']['Pin'];
if (isset($nicPayload['ShipDtls']['Pin'])) $nicPayload['ShipDtls']['Pin'] = (int)$nicPayload['ShipDtls']['Pin'];

if (!isset($nicPayload['SellerDtls'])) $nicPayload['SellerDtls'] = [];
$nicPayload['SellerDtls']['Gstin'] = $gstin;

// STEP 2: Sandbox Master Auth
$ch1 = curl_init("https://api.sandbox.co.in/authenticate");
curl_setopt_array($ch1, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "accept: application/json",
        "x-api-key: " . $sandboxApiKey,
        "x-api-secret: " . $sandboxApiSecret,
        "x-api-version: 1.0.0"
    ]
]);
$sandboxAuthResp = json_decode(curl_exec($ch1), true);
curl_close($ch1);
$sandboxToken = $sandboxAuthResp['data']['access_token'] ?? '';

// STEP 3: Government NIC Auth
$ch2 = curl_init("https://api.sandbox.co.in/gst/compliance/e-invoice/tax-payer/authenticate?force=true");
curl_setopt_array($ch2, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode([
        "username" => $nicUsername,
        "password" => $nicPassword,
        "gstin" => $gstin
    ]),
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "accept: application/json",
        "authorization: " . $sandboxToken,
        "x-api-key: " . $sandboxApiKey,
        "x-api-version: 1.0.0",
        "x-source: primary"
    ]
]);
$nicAuthResp = json_decode(curl_exec($ch2), true);
curl_close($ch2);
$nicAuthToken = $nicAuthResp['data']['access_token'] ?? null;

if (!$nicAuthToken) {
    echo json_encode([["govt_response" => ["Success" => "N", "ErrorDetails" => [["ErrorMessage" => "Government Login Failed."]]]]]);
    exit;
}

// STEP 4: Generate Live E-Invoice
$payloadJson = json_encode($nicPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); 

$ch3 = curl_init("https://api.sandbox.co.in/gst/compliance/e-invoice/tax-payer/invoice");
curl_setopt_array($ch3, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payloadJson, 
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "accept: application/json",
        "authorization: " . $nicAuthToken,
        "x-api-key: " . $sandboxApiKey,
        "x-api-version: 1.0.0"
    ]
]);
$finalRaw = curl_exec($ch3);
$httpCode3 = curl_getinfo($ch3, CURLINFO_HTTP_CODE);
$curlErr3 = curl_error($ch3);
curl_close($ch3);

if ($finalRaw === false) {
    echo json_encode([["govt_response" => ["Success" => "N", "ErrorDetails" => [["ErrorMessage" => "Connection Error: " . $curlErr3]]]]]);
    exit;
}

$responseData = json_decode($finalRaw, true);
$respDataLevel1 = (is_array($responseData) && isset($responseData['data']) && is_array($responseData['data'])) ? $responseData['data'] : [];
$irnData = (isset($respDataLevel1['Data']) && is_array($respDataLevel1['Data'])) ? $respDataLevel1['Data'] : $respDataLevel1;

if ($httpCode3 == 200 && isset($irnData['Irn'])) {
    // 🟢 FINAL SUCCESS OUTPUT!
    echo json_encode([[
        "govt_response" => [
            "Success" => "Y",
            "Irn" => $irnData['Irn'],
            "EwbNo" => $irnData['EwbNo'] ?? null,
            "SignedQRCode" => $irnData['SignedQRCode'] ?? null,
            "AckNo" => $irnData['AckNo'] ?? null,
            "AckDt" => $irnData['AckDt'] ?? null
        ]
    ]]);
} else {
    // 🔴 GOVERNMENT REJECTED IT - Pass error directly back to screen!
    $errorMsg = "API Validation Failed: " . $finalRaw;
    
    if (isset($responseData['data']['ErrorDetails'][0]['ErrorMessage'])) {
        $errorMsg = $responseData['data']['ErrorDetails'][0]['ErrorMessage'];
    } elseif (isset($responseData['data'][0]['ErrorMessage'])) {
         $errorMsg = $responseData['data'][0]['ErrorMessage'];
    } elseif (isset($irnData['ErrorDetails'][0]['ErrorMessage'])) {
         $errorMsg = $irnData['ErrorDetails'][0]['ErrorMessage'];
    } elseif (isset($responseData['message'])) {
         $errorMsg = $responseData['message'];
    }

    echo json_encode([[
        "govt_response" => [
            "Success" => "N",
            "ErrorDetails" => [[
                "ErrorMessage" => $errorMsg
            ]]
        ]
    ]]);
}
?>