<?php
session_start();
require_once 'db.php';

// Returns JSON with:
//  - download_url: a token-secured link to invoice_print.php that triggers
//    the PDF download (reuses the SAME token formula invoice_print.php
//    already validates, so no change was needed there)
//  - snapshot_url: the most recent saved snapshot PNG for this sale, if any
//
// Used by the WhatsApp share flow in sales_list.php and sale_invoice_new.php
// to build the message shown to the customer.

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not logged in']);
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$sale_id = (int)($_GET['id'] ?? 0);

if ($sale_id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing id']);
    exit();
}

$stmt = $pdo->prepare("SELECT id, invoice_number FROM sales WHERE id = ? AND company_id = ?");
$stmt->execute([$sale_id, $company_id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Sale not found']);
    exit();
}

// Same token formula invoice_print.php already checks — do not change either
// side independently or the two will fall out of sync.
$token = md5($sale_id . $company_id . 'SuccessWorks2026');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? '';
$baseDir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
$base = $scheme . $host . $baseDir;

$downloadUrl = $base . '/invoice_print.php?id=' . $sale_id . '&download=1&token=' . $token;

// Look for the most recent existing snapshot for this sale so we don't
// regenerate one on every share if it was already made.
$snapshotUrl = null;
$snapshotDir = 'uploads/invoice_snapshots/';
if (is_dir($snapshotDir)) {
    $matches = glob($snapshotDir . 'invoice_' . $sale_id . '_*.png');
    if (!empty($matches)) {
        // Most recent file (highest timestamp in filename)
        usort($matches, function ($a, $b) { return filemtime($b) <=> filemtime($a); });
        // Point at the viewer page (shows the image + a manual Download
        // button) rather than the raw PNG file directly — opening a bare
        // image URL doesn't reliably prompt a save on every browser/OS.
        $snapshotFilename = basename($matches[0]);
        $snapshotUrl = $base . '/view_snapshot.php?file=' . rawurlencode($snapshotFilename);
    }
}

echo json_encode([
    'ok' => true,
    'download_url' => $downloadUrl,
    'snapshot_url' => $snapshotUrl,
    'invoice_number' => $sale['invoice_number'] ?? '',
]);