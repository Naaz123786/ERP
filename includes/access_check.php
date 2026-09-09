<?php
// ══════════════════════════════════════════════════════════
// UNIVERSAL STRICT PORTAL ACCESS CHECK
// Save this file as: include/access_check.php
// ══════════════════════════════════════════════════════════

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. If not logged in, stop (login script handles this)
if (!isset($_SESSION['user_id'])) {
    return; 
}

$userId = $_SESSION['user_id'];

// 2. Pages exempted from locking (so unpaid users don't get stuck in redirect loops)
$exemptPages = [
    'dashboard.php',
    'start_trial.php', 
    'plans_pricing.php',
    'create_subscription_order.php', 
    'verify_subscription_payment.php',
    'logout.php',
    'select_company.php', 
    'select_portal.php',
    'add_company.php',
    'invoice_print.php', 
    'device_check.php' 
];

$currentPage = basename($_SERVER['PHP_SELF']);
if (($pos = strpos($currentPage, '?')) !== false) {
    $currentPage = substr($currentPage, 0, $pos);
}

$isExempt = in_array($currentPage, $exemptPages, true);

// 3. VIP / Premium Admin check (User #10 in your database)
$stmt = $pdo->prepare("SELECT is_premium FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userRow = $stmt->fetch(PDO::FETCH_ASSOC);

if ($userRow && (int)$userRow['is_premium'] === 1) {
    // Premium Admin: Unlimited bypass
    $_SESSION['trial_days_left'] = null;
    return;
}

// 4. Fetch the latest subscription record for the logged-in user
$stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ? ORDER BY expires_at DESC LIMIT 1");
$stmt->execute([$userId]);
$sub = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sub) {
    // --- CASE 1: NO SUBSCRIPTION ROW (User #29 in your database) ---
    $_SESSION['trial_days_left'] = null;
    if (!$isExempt) {
        header("Location: start_trial.php");
        exit();
    }
} else {
    // --- CASE 2: SUBSCRIPTION RECORD EXISTS ---
    $expiresAtTimestamp = strtotime($sub['expires_at']);
    $nowTimestamp = time();
    
    // Calculate exact remaining days
    $secondsLeft = $expiresAtTimestamp - $nowTimestamp;
    $daysLeft = (int)ceil($secondsLeft / 86400);

    // Save calculation to Session for sidebar.php to display in real-time
    $_SESSION['trial_days_left'] = $daysLeft;
    $_SESSION['trial_expires_at'] = $sub['expires_at'];
    $_SESSION['trial_is_paid_plan'] = ($sub['billing_period'] !== 'trial');

    if ($secondsLeft > 0) {
        // --- ACTIVE TRIAL (15 to 1 days left) ---
        if (!$isExempt && ($sub['device_type'] ?? '') === 'mobile_only' && !isset($_SESSION['device_check_passed']) && $currentPage !== 'device_check.php') {
            header("Location: device_check.php?return=" . urlencode($_SERVER['REQUEST_URI'] ?? 'dashboard.php'));
            exit();
        }
    } else {
        // --- EXPIRED TRIAL (0, -1, -3 days left) ---
        // Lock out user from dashboard / sales / items, force them to plans_pricing.php
        if (!$isExempt) {
            header("Location: plans_pricing.php");
            exit();
        }
    }
}