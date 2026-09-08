<?php
// TEMPORARY DIAGNOSTIC — upload to app.successworks.in root, then visit
// https://app.successworks.in/debug_login_check.php?login_id=YOUR_EMAIL
// (no password needed — read-only check). DELETE after use.
session_start();
require_once 'db.php';

header('Content-Type: text/plain');

$login_id = trim($_GET['login_id'] ?? '');
if ($login_id === '') {
    echo "Usage: ?login_id=youremail@example.com\n";
    exit();
}

$stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE email = ? OR mobile_number = ?");
$stmt->execute([$login_id, $login_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "No user found for: $login_id\n";
    exit();
}

echo "=== USER ===\n";
echo "id: {$user['id']}\n";
echo "email: {$user['email']}\n";

$stmt = $pdo->prepare("SELECT business_type, activated_at FROM business_activations WHERE user_id = ?");
$stmt->execute([$user['id']]);
$activations = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "\n=== business_activations rows ===\n";
echo "count: " . count($activations) . "\n";
foreach ($activations as $a) {
    echo "  - {$a['business_type']} (activated {$a['activated_at']})\n";
}

if (count($activations) === 1) {
    $businessType = $activations[0]['business_type'];
    $companyStmt = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = ? AND business_type = ? ORDER BY created_at DESC LIMIT 1");
    $companyStmt->execute([$user['id'], $businessType]);
    $company = $companyStmt->fetch(PDO::FETCH_ASSOC);
    echo "\n=== SIMULATION (count===1 branch) ===\n";
    echo "businessType: $businessType\n";
    if ($company) {
        echo "matching company found: id={$company['id']}, name={$company['company_name']}\n";
        $redirectDomains = ['manufacturing' => 'app.successworks.in', 'garage' => 'garage.successworks.in', 'hotel' => 'hotel.successworks.in'];
        $targetPath = ($businessType === 'manufacturing') ? 'select_portal.php' : 'dashboard.php';
        echo "WOULD REDIRECT TO: https://{$redirectDomains[$businessType]}/$targetPath\n";
    } else {
        echo "NO MATCHING COMPANY FOUND for user_id={$user['id']} business_type=$businessType\n";
        echo "THIS IS WHY IT FALLS THROUGH TO select_company.php!\n";
    }
} else {
    echo "\ncount !== 1, so it falls through to select_company.php (expected for 0 or 2+ activations)\n";
}
?>
