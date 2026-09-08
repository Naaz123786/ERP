<?php
// File: lookup_gstin.php
// Looks up a GSTIN via sandbox.co.in's public Search GSTIN API and returns
// normalized business name/address fields for auto-filling the Add Party
// (and similar) forms. Uses the same sandbox.co.in credentials already
// configured for e-invoicing in generate_einvoice.php.
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/platinum_feature_gate.php';

// 🚀 PLAN GATE: GST auto-fill is a Platinum-plan feature (per
// plans_pricing.php). Trial users get full access so the trial shows
// what Platinum offers; once the trial ends, only Platinum keeps
// access — Mobile Only / Desktop + Mobile subscribers get a
// plan_locked response here instead of reaching the real sandbox.co.in
// API call below.
requirePlatinumAccessForGstLookup($pdo);

$gstin = strtoupper(trim($_POST['gstin'] ?? $_GET['gstin'] ?? ''));

// Basic format check before spending an API call — a real GSTIN is always
// exactly 15 characters (2-digit state code + 10-char PAN + 3 more chars).
if (!preg_match('/^[0-9]{2}[A-Z0-9]{10}[0-9A-Z]{3}$/', $gstin)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid 15-character GSTIN.']);
    exit;
}

// ==========================================
// Same sandbox.co.in credentials used for e-invoicing.
// ==========================================
$sandboxApiKey = "key_live_542c7188334e4217a69a36a92aa9007b";
$sandboxApiSecret = "secret_live_5cd11c28c4e94cb3addf5f4ab1a62950";
// ==========================================

// STEP 1: Sandbox Master Auth (same pattern as generate_einvoice.php)
$ch1 = curl_init("https://api.sandbox.co.in/authenticate");
curl_setopt_array($ch1, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HTTPHEADER => [
        "accept: application/json",
        "x-api-key: " . $sandboxApiKey,
        "x-api-secret: " . $sandboxApiSecret,
        "x-api-version: 1.0.0"
    ]
]);
$authRaw = curl_exec($ch1);
curl_close($ch1);

$authResp = json_decode($authRaw, true);
$accessToken = $authResp['data']['access_token'] ?? '';

if (!$accessToken) {
    echo json_encode(['success' => false, 'message' => 'Could not connect to GSTIN lookup service. Please enter details manually.']);
    exit;
}

// STEP 2: Search GSTIN
$ch2 = curl_init("https://api.sandbox.co.in/gst/compliance/public/gstin/search");
curl_setopt_array($ch2, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 15,
    CURLOPT_POSTFIELDS => json_encode(['gstin' => $gstin]),
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "accept: application/json",
        "authorization: " . $accessToken,
        "x-api-key: " . $sandboxApiKey,
        "x-api-version: 1.0.0"
    ]
]);
$searchRaw = curl_exec($ch2);
curl_close($ch2);

$searchResp = json_decode($searchRaw, true);
$data = $searchResp['data']['data'] ?? null;
$statusCd = $searchResp['data']['status_cd'] ?? null;

// status_cd '0' (or a present 'error' block) means no record found for this GSTIN.
if ($statusCd !== '1' || !$data || isset($searchResp['data']['error'])) {
    $msg = $searchResp['data']['error']['message'] ?? 'No business found for this GSTIN.';
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// ── Build a single-line address from the principal place of business ──
$addr = $data['pradr']['addr'] ?? [];
$addrParts = array_filter([
    $addr['flno'] ?? '',
    $addr['bno'] ?? '',
    $addr['bnm'] ?? '',
    $addr['st'] ?? '',
    $addr['loc'] ?? '',
]);
$addressLine = implode(', ', $addrParts);

// Prefer trade name for the "common" business name if present, else legal name.
$businessName = !empty($data['tradeNam']) ? $data['tradeNam'] : ($data['lgnm'] ?? '');

echo json_encode([
    'success' => true,
    'gstin' => $data['gstin'] ?? $gstin,
    'status' => $data['sts'] ?? '',            // Active / Cancelled / Provisional / Suspended
    'is_active' => (($data['sts'] ?? '') === 'Active'),
    'legal_name' => $data['lgnm'] ?? '',
    'trade_name' => $data['tradeNam'] ?? '',
    'business_name' => $businessName,           // whichever name to actually fill into "Party Name"
    'address' => $addressLine,
    'city' => $addr['loc'] ?? '',
    'district' => $addr['dst'] ?? '',
    'state' => $addr['stcd'] ?? '',
    'pincode' => $addr['pncd'] ?? '',
]);
?>