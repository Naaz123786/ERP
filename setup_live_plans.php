<?php
// setup_live_plans.php
require_once 'razorpay_config.php';
require_once 'pricing_config.php';

echo "<pre style='background:#1e293b; color:#10b981; padding:24px; border-radius:12px; font-size:15px; font-family: monospace;'>";
echo "<h2 style='color:#fff;'>🚀 Generating Real-Price Live Plans on Razorpay...</h2>\n\n";

$pricing = getSubscriptionPricing();
$newPricingConfig = "    return [\n";

foreach ($pricing as $portal => $periods) {
    $newPricingConfig .= "        '$portal' => [\n";
    foreach ($periods as $period => $devices) {
        $newPricingConfig .= "            '$period' => [\n";
        foreach ($devices as $device => $info) {
            $priceData = getPlanPriceWithGST($portal, $period, $device);
            $totalPrice = $priceData ? $priceData['total'] : 0;
            // CONVERT TO PAISE FOR RAZORPAY (e.g. 116.82 -> 11682)
            $amountPaise = (int)round($totalPrice * 100); 
            $pi = getRazorpayPeriodInterval($period);
            
            $deviceLabel = ($device === 'desktop_mobile' ? 'Desktop+Mobile' : 'Mobile Only');
            $planName = ucfirst($portal) . " - " . ucfirst($period) . " (" . $deviceLabel . ")";
            
            $ch = curl_init('https://api.razorpay.com/v1/plans');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_USERPWD, RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'period' => $pi['period'],
                'interval' => $pi['interval'],
                'item' => [
                    'name' => $planName,
                    'amount' => $amountPaise,
                    'currency' => 'INR',
                    'description' => 'Successworks ' . $planName
                ]
            ]));
            
            $response = curl_exec($ch);
            $data = json_decode($response, true);
            curl_close($ch);
            
            if (isset($data['id'])) {
                echo "✅ Created: " . str_pad($planName, 40) . " | Price: ₹" . str_pad($totalPrice, 7) . " (Base: {$info['price']}) | ID: <b style='color:#fff;'>{$data['id']}</b>\n";
                $newPricingConfig .= "                '$device' => ['price' => {$info['price']}, 'plan_id' => '{$data['id']}'],\n";
            } else {
                echo "❌ Failed: $planName | Error: " . ($data['error']['description'] ?? json_encode($data)) . "\n";
                $newPricingConfig .= "                '$device' => ['price' => {$info['price']}, 'plan_id' => 'ERROR'],\n";
            }
        }
        $newPricingConfig .= "            ],\n";
    }
    $newPricingConfig .= "        ],\n";
}
$newPricingConfig .= "    ];\n";

echo "\n\n<h3 style='color:#fff;'>🎯 DONE! Copy the block below and replace the 'getSubscriptionPricing()' function inside your pricing_config.php file:</h3>\n";
echo "<div style='background:#f8fafc; color:#0f172a; padding:20px; border-radius:8px; border:1px solid #cbd5e1;'>";
echo htmlspecialchars("function getSubscriptionPricing(): array\n{\n" . $newPricingConfig . "}");
echo "</div>";
echo "</pre>";
?>
