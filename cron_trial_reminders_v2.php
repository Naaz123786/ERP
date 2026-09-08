<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
date_default_timezone_set('Asia/Kolkata');

$cron_secret = 'SUCCESS_CRON_KEY_2026';
if (php_sapi_name() !== 'cli' && ($_GET['key'] ?? '') !== $cron_secret) {
    http_response_code(403);
    exit('Access Denied');
}

require_once __DIR__ . '/db.php';

// 🚀 FIX: this app's db.php provides a PDO connection as $pdo, not a
// mysqli connection as $conn. The original script was written assuming
// mysqli ($conn->query(), ->bind_param(), ->get_result()), which caused
// "Undefined variable $conn" and a fatal error on every real run. All
// database calls below are now PDO-based to match db.php, with the
// exact same query logic, messages, and behavior as before.

$apiUrl = 'https://success-whatsapp-api-b55x.onrender.com/api/send-message';
$apiSecret = 'SUCCESS_ERP_SECRET_KEY_2026';
$companyId = '1';

$query = "SELECT id, username, mobile_number, plan_expires FROM users WHERE plan_expires IS NOT NULL AND mobile_number IS NOT NULL AND mobile_number != ''";
$stmt = $pdo->query($query);

$today = new DateTime('today');
$sentCount = 0;

echo "<h2 style='font-family:sans-serif;'>System Diagnostic Log:</h2>";
echo "<div style='font-family:sans-serif; background:#f4f4f4; padding:20px; border-radius:10px;'>";

while ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $userId = (int)$user['id'];
    $phone = preg_replace('/[^0-9]/', '', (string)$user['mobile_number']);

    if (strlen($phone) > 10) {
        if (substr($phone, 0, 2) === '91') $phone = substr($phone, 2);
        elseif (substr($phone, 0, 1) === '0') $phone = substr($phone, 1);
    }

    if (strlen($phone) !== 10) continue;

    $expireDate = new DateTime(date('Y-m-d', strtotime($user['plan_expires'])));
    $diffDays = (int)$today->diff($expireDate)->format('%r%a');
    $name = htmlspecialchars($user['username'] ?? 'User');

    echo "<p><b>Checking User:</b> {$name} (Phone: {$phone}) | <b>Days Left:</b> {$diffDays} <br>";

    $reminderDay = 0;
    $message = '';

    if ($diffDays === 2) {
        $reminderDay = 8;
        $message = "Hello *{$name}*,\n\nYour 10-day free trial on *Success Works ERP* will expire in *2 days*.\n\nUpgrade your subscription now to maintain uninterrupted access.\n\n👉 *Upgrade Link:* https://app.successworks.in/subscription.php";
    } elseif ($diffDays === 1) {
        $reminderDay = 9;
        $message = "⚠️ *Urgent Reminder*\n\nHello *{$name}*,\n\nYour *Success Works ERP* trial expires *tomorrow*.\n\nPlease renew your plan today to avoid service interruption.\n\n👉 *Renew Now:* https://app.successworks.in/subscription.php";
    } elseif ($diffDays === 0) {
        $reminderDay = 10;
        $message = "🚨 *Trial Expired Today*\n\nHello *{$name}*,\n\nYour 10-day free trial on *Success Works ERP* has ended today.\n\nTo reactivate full access and protect your records, choose a plan now:\n\n👉 *Activate Plan:* https://app.successworks.in/subscription.php";
    }

    if ($reminderDay === 0) {
        echo "↳ <i>Status: No message needed today.</i></p><hr>";
        continue;
    }

    // Check logs — PDO prepared statement, positional placeholders
    $chkStmt = $pdo->prepare("SELECT id FROM trial_reminder_logs WHERE user_id = ? AND reminder_day = ? LIMIT 1");
    $chkStmt->execute([$userId, $reminderDay]);
    if ($chkStmt->fetch(PDO::FETCH_ASSOC)) {
        echo "↳ <span style='color:orange; font-weight:bold;'>Status: Skipped. This exact reminder was already sent previously!</span></p><hr>";
        continue;
    }

    echo "↳ <i>Status: Need to send message. Contacting WhatsApp API...</i><br>";

    $payload = json_encode(['companyId' => (string)$companyId, 'phone' => $phone, 'message' => $message]);
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Bearer ' . $apiSecret]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) {
        echo "↳ <span style='color:green; font-weight:bold;'>✅ Success! WhatsApp API says: {$response}</span></p><hr>";
        $logStmt = $pdo->prepare("INSERT IGNORE INTO trial_reminder_logs (user_id, reminder_day, phone_number) VALUES (?, ?, ?)");
        $logStmt->execute([$userId, $reminderDay, $phone]);
        $sentCount++;
    } else {
        echo "↳ <span style='color:red; font-weight:bold;'>❌ Error! API Failed. HTTP Code: {$httpCode} | Response: {$response}</span></p><hr>";
    }
}

echo "<h3>Final Result: Messages sent successfully during this run: {$sentCount}</h3></div>";
?>
