<?php
/*
====================================================================
 log_whatsapp_send.php
====================================================================
 Records a row in whatsapp_send_log AFTER a real WhatsApp send has
 already been initiated by the person clicking a Send button — this
 endpoint only logs, it never sends anything itself and is not
 called on any timer or automatically.

 Called from two places:
   - sale_invoice_new.php's existing finish() function, right where
     it opens web.whatsapp.com/send (the click-to-chat flow that
     already exists and is untouched here)
   - whatsapp.php's sendSelectedMessage() / sendBulkMessages(), right
     after queue_whatsapp.php reports "Success"
====================================================================
*/

session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    echo json_encode(['ok' => false, 'error' => 'Not authenticated']);
    exit();
}

$company_id = (int) $_SESSION['company_id'];
$party_id = isset($_POST['party_id']) && $_POST['party_id'] !== '' ? (int) $_POST['party_id'] : null;
$party_name = trim($_POST['party_name'] ?? '');
$phone_number = trim($_POST['phone_number'] ?? '');
$message_type = ($_POST['message_type'] ?? 'reminder') === 'invoice' ? 'invoice' : 'reminder';
$sale_id = isset($_POST['sale_id']) && $_POST['sale_id'] !== '' ? (int) $_POST['sale_id'] : null;
$invoice_number = trim($_POST['invoice_number'] ?? '') ?: null;
$amount = isset($_POST['amount']) && $_POST['amount'] !== '' ? (float) $_POST['amount'] : null;

if ($party_name === '') {
    echo json_encode(['ok' => false, 'error' => 'Missing party name']);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO whatsapp_send_log
        (company_id, party_id, party_name, phone_number, message_type, sale_id, invoice_number, amount)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$company_id, $party_id, $party_name, $phone_number, $message_type, $sale_id, $invoice_number, $amount]);
    echo json_encode(['ok' => true]);
} catch (Exception $e) {
    // Logging failure should never block or alarm the person — the
    // actual WhatsApp send already happened successfully by the time
    // this runs, so fail silently from the caller's perspective.
    echo json_encode(['ok' => false, 'error' => 'Could not log send']);
}
