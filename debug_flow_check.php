<?php
// TEMPORARY DIAGNOSTIC FILE — upload this to app.successworks.in's root,
// then visit https://app.successworks.in/debug_flow_check.php?business=garage
// in your browser right after logging in. It shows exactly what session
// state exists and what select_business_type.php's logic would do,
// without actually redirecting anywhere — so we can see the real values.
// DELETE THIS FILE once the issue is found — it exposes session internals.

session_start();
require_once 'db.php';

header('Content-Type: text/plain');

echo "=== SESSION STATE ===\n";
echo "logged_in: " . (isset($_SESSION['logged_in']) ? var_export($_SESSION['logged_in'], true) : 'NOT SET') . "\n";
echo "user_id: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'NOT SET') . "\n";
echo "email: " . (isset($_SESSION['email']) ? $_SESSION['email'] : 'NOT SET') . "\n";
echo "pending_business_type: " . (isset($_SESSION['pending_business_type']) ? $_SESSION['pending_business_type'] : 'NOT SET') . "\n";
echo "portal_type: " . (isset($_SESSION['portal_type']) ? $_SESSION['portal_type'] : 'NOT SET') . "\n";
echo "company_id: " . (isset($_SESSION['company_id']) ? $_SESSION['company_id'] : 'NOT SET') . "\n";

if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM business_activations WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $hasActivatedBefore = (int)$stmt->fetchColumn() > 0;
    echo "\n=== DATABASE CHECK ===\n";
    echo "hasActivatedBefore (business_activations rows for this user): " . ($hasActivatedBefore ? 'TRUE — this sends them to select_portal.php!' : 'FALSE') . "\n";

    $freeAccessAdmins = ['tailormanya2@gmail.com'];
    $isFreeAccessAdmin = isset($_SESSION['email']) && in_array($_SESSION['email'], $freeAccessAdmins, true);
    echo "isFreeAccessAdmin: " . ($isFreeAccessAdmin ? 'TRUE' : 'FALSE') . "\n";
}

echo "\n=== SIMULATING select_business_type.php?business=" . ($_GET['business'] ?? '(none)') . " ===\n";
if (isset($_GET['business']) && in_array($_GET['business'], ['manufacturing', 'garage', 'hotel'], true)) {
    echo "business param recognized: " . $_GET['business'] . "\n";
    if ($_GET['business'] === 'manufacturing') {
        echo "WOULD REDIRECT TO: select_portal.php (manufacturing branch)\n";
    } else {
        echo "WOULD REDIRECT TO: activate_business_payment.php (garage/hotel branch)\n";
        echo "WOULD SET portal_type = 'company'\n";
    }
} else {
    echo "business param NOT recognized or missing\n";
}
?>
