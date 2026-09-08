<?php
// Set execution time limit for long-running batch jobs
set_time_limit(0);
ignore_user_abort(true);

require_once 'db.php'; // Ensures connection to your database

$instanceId = "instance188805";
$token = "tfxbdbhk979h1i6v";

// 1. Fetch pending contacts from the database queue
$stmt = $pdo->prepare("SELECT * FROM wa_outbox WHERE status = 'pending' LIMIT 50");
$stmt->execute();
$queueItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($queueItems)) {
    exit("Queue is empty. No pending messages.\n");
}

foreach ($queueItems as $job) {
    $contactId = $job['id'];
    $phone = preg_replace('/[^0-9]/', '', $job['phone']); // Clean phone number
    
    // Ensure Indian country code (91) is present for 10-digit numbers
    if (strlen($phone) == 10) {
        $phone = '91' . $phone;
    }

    // 2. Mark item as processing to avoid duplicate runs
    $pdo->prepare("UPDATE wa_outbox SET status = 'processing' WHERE id = ?")->execute([$contactId]);

    // 3. Exact marketing text with proper multi-line formatting using double quotes and \n
    $messageCaption = "🚀 Meet Success ERP — Your Complete Business Management Solution\n\n" .
                      "Manage your entire business from one powerful platform — Billing, Inventory, Sales & Purchase, Payroll, Attendance, Production, CRM, Expenses, Reports & more.\n\n" .
                      "✨ 10 Days FREE Trial\n" .
                      "No complicated setup. No accounting expertise required. Just login and start managing your business.\n\n" .
                      "👉 Start Your Free Trial:\n" .
                      "app.successworks.in\n\n" .
                      "Success ERP — Simplify. Manage. Grow. 🚀";

    // 4. Direct public video URL matching your uploaded filename
    $videoPublicUrl = "https://app.successworks.in/videos/VID-20260818-WA0004.mp4";

    // 5. Build payload for UltraMsg Video API
    $params = [
        'token'   => $token,
        'to'      => $phone,
        'video'   => $videoPublicUrl,
        'caption' => $messageCaption
    ];

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => "https://api.ultramsg.com/{$instanceId}/messages/video",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING       => "",
        CURLOPT_MAXREDIRS      => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST  => "POST",
        CURLOPT_POSTFIELDS     => http_build_query($params),
        CURLOPT_HTTPHEADER     => [
            "content-type: application/x-www-form-urlencoded"
        ],
    ]);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    $responseData = json_decode($response, true);

    // 6. Update database status based on API response
    if ($httpCode >= 200 && $httpCode < 300 && isset($responseData['sent']) && $responseData['sent'] == 'true') {
        $pdo->prepare("UPDATE wa_outbox SET status = 'sent', sent_at = NOW() WHERE id = ?")->execute([$contactId]);
        echo "Successfully sent to: {$phone}<br>\n";
    } else {
        $pdo->prepare("UPDATE wa_outbox SET status = 'failed' WHERE id = ?")->execute([$contactId]);
        echo "Failed to send to: {$phone}. Response: {$response}<br>\n";
    }

    // 7. HUMAN SAFETY DELAY: Sleep between 20 to 35 seconds before sending the next message
    $sleepSeconds = rand(20, 35);
    sleep($sleepSeconds);
}
echo "Batch completed successfully.";
?>
