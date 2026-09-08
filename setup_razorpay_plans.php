<?php
// ══════════════════════════════════════════════════════════
// ONE-TIME SETUP SCRIPT — creates all 16 Razorpay Plans (Shop/Company ×
// monthly/yearly/2 year/3 year × desktop_mobile/mobile_only) via the
// Razorpay Plans API, then prints the plan_id for each so you can paste
// them into pricing_config.php's 'plan_id' slots.
//
// Run this ONCE (open it in your browser while logged in as admin).
// Running it again is harmless — Razorpay Plans are immutable, so it will
// just create a second, duplicate set of Plans. If you ever change a price,
// you must create a NEW Plan for that price (Razorpay does not allow
// editing a Plan's amount) and update pricing_config.php with the new id;
// existing customers already on the old Plan keep paying the old price
// until they cancel/resubscribe — that is standard Razorpay behaviour,
// not a bug in this script.
//
// DELETE THIS FILE after you've copied the plan_id values out — it is not
// needed for normal day-to-day operation.
// ══════════════════════════════════════════════════════════
session_start();
require_once 'db.php';
require_once 'razorpay_config.php';
require_once 'pricing_config.php';

if (!isset($_SESSION['logged_in']) || ($_SESSION['email'] ?? '') !== 'tailormanya2@gmail.com') {
    http_response_code(403);
    echo "Forbidden — admin only.";
    exit();
}

function razorpayPost(string $path, array $body): array
{
    $ch = curl_init('https://api.razorpay.com/v1/' . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['error' => 'Connection error: ' . $curlError];
    }
    $data = json_decode($response, true);
    if ($httpCode !== 200 || empty($data['id'])) {
        return ['error' => $data['error']['description'] ?? 'Unknown error (HTTP ' . $httpCode . ')'];
    }
    return $data;
}

$pricing = getSubscriptionPricing();
$results = [];

foreach ($pricing as $portalType => $periods) {
    foreach ($periods as $billingPeriod => $devices) {
        foreach ($devices as $deviceType => $info) {
            $pi = getRazorpayPeriodInterval($billingPeriod);
            $planName = ucfirst($portalType) . ' — ' . ucfirst($billingPeriod) . ' — ' . $deviceType;

            $priceData = getPlanPriceWithGST($portalType, $billingPeriod, $deviceType);
            $totalPrice = $priceData ? $priceData['total'] : 0;

            $result = razorpayPost('plans', [
                'period'   => $pi['period'],
                'interval' => $pi['interval'],
                'item'     => [
                    'name'        => $planName,
                    'amount'      => (int)round($totalPrice * 100), // paise
                    'currency'    => 'INR',
                    'description' => 'Successworks ' . $planName . ' subscription',
                ],
                'notes' => [
                    'portal_type'    => $portalType,
                    'billing_period' => $billingPeriod,
                    'device_type'    => $deviceType,
                ],
            ]);

            $results[] = [
                'portal_type'    => $portalType,
                'billing_period' => $billingPeriod,
                'device_type'    => $deviceType,
                'price'          => $info['price'],
                'plan_id'        => $result['id'] ?? null,
                'error'          => $result['error'] ?? null,
            ];

            // Razorpay recommends not hammering the API back-to-back
            usleep(300000); // 0.3s
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Razorpay Plan Setup — Successworks</title>
<style>
    body{font-family:-apple-system,sans-serif;padding:30px;background:#f4f6fb;color:#0f172a;}
    table{border-collapse:collapse;width:100%;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.05);}
    th,td{padding:10px 14px;text-align:left;border-bottom:1px solid #e2e8f0;font-size:13px;}
    th{background:#001a40;color:#fff;}
    .ok{color:#16a34a;font-weight:700;}
    .err{color:#dc2626;font-weight:700;}
    code{background:#eef2fa;padding:2px 6px;border-radius:4px;font-size:12px;}
    pre{background:#0f172a;color:#e2e8f0;padding:16px;border-radius:8px;overflow-x:auto;font-size:12px;}
</style>
</head>
<body>
<h2>Razorpay Plan Setup Results</h2>
<p>Copy each <code>plan_id</code> below into the matching slot in <code>pricing_config.php</code>, then delete this file.</p>
<table>
<tr><th>Portal</th><th>Period</th><th>Device</th><th>Price</th><th>Plan ID</th></tr>
<?php foreach ($results as $r): ?>
<tr>
    <td><?php echo htmlspecialchars($r['portal_type']); ?></td>
    <td><?php echo htmlspecialchars($r['billing_period']); ?></td>
    <td><?php echo htmlspecialchars($r['device_type']); ?></td>
    <td>₹<?php echo $r['price']; ?></td>
    <td>
        <?php if ($r['plan_id']): ?>
            <span class="ok"><?php echo htmlspecialchars($r['plan_id']); ?></span>
        <?php else: ?>
            <span class="err">FAILED: <?php echo htmlspecialchars($r['error']); ?></span>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</table>

<h3>Ready-to-paste PHP snippet</h3>
<p>This mirrors pricing_config.php's structure with the plan_id values filled in — you can copy/paste this whole array to replace the return value of <code>getSubscriptionPricing()</code>:</p>
<pre><?php
echo "return [\n";
$grouped = [];
foreach ($results as $r) {
    $grouped[$r['portal_type']][$r['billing_period']][$r['device_type']] = $r;
}
foreach ($grouped as $portalType => $periods) {
    echo "    '$portalType' => [\n";
    foreach ($periods as $billingPeriod => $devices) {
        echo "        '$billingPeriod' => [\n";
        foreach ($devices as $deviceType => $r) {
            $planIdStr = $r['plan_id'] ? "'" . $r['plan_id'] . "'" : 'null /* FAILED — rerun */';
            echo "            '$deviceType' => ['price' => {$r['price']}, 'plan_id' => $planIdStr],\n";
        }
        echo "        ],\n";
    }
    echo "    ],\n";
}
echo "];\n";
?></pre>
</body>
</html>
