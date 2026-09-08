<?php
session_start();
require_once 'db.php';

// Save a PNG snapshot of an invoice (generated client-side via html2canvas)
// so it can be linked in the WhatsApp share message as a "Quick View Image".
//
// Auth: normal logged-in session only — this is called from inside the app
// (sales list / save invoice screen), never from a public/guest context.

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$sale_id = (int)($_POST['sale_id'] ?? 0);
$imageData = $_POST['image_data'] ?? '';

if ($sale_id <= 0 || empty($imageData)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing sale_id or image_data']);
    exit();
}

// Confirm this sale belongs to the logged-in company before writing anything.
$chk = $pdo->prepare("SELECT id FROM sales WHERE id = ? AND company_id = ?");
$chk->execute([$sale_id, $company_id]);
if (!$chk->fetchColumn()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Sale not found for this company']);
    exit();
}

// Strip the data URL prefix (e.g. "data:image/png;base64,")
if (strpos($imageData, ',') !== false) {
    $imageData = explode(',', $imageData, 2)[1];
}

$decoded = base64_decode($imageData, true);
if ($decoded === false) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid image data']);
    exit();
}

$uploadDir = 'uploads/invoice_snapshots/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$filename = 'invoice_' . $sale_id . '_' . time() . '.png';
$fullPath = $uploadDir . $filename;

if (file_put_contents($fullPath, $decoded) === false) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to save snapshot']);
    exit();
}

// Build a public URL from the current request's own host, pointing at
// the viewer page (image + manual Download button) rather than the raw
// PNG file directly.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? '';
$baseDir = rtrim(str_replace('\\', '/', dirname($_SERVER['PHP_SELF'])), '/');
$publicUrl = $scheme . $host . $baseDir . '/view_snapshot.php?file=' . rawurlencode($filename);

echo json_encode(['ok' => true, 'url' => $publicUrl, 'path' => $fullPath]);
