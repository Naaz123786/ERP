<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No PDF file uploaded']);
    exit();
}

$tmpName = $_FILES['pdf']['tmp_name'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? finfo_file($finfo, $tmpName) : '';
if ($finfo) {
    finfo_close($finfo);
}

// Accept PDF mime (browsers sometimes send application/octet-stream)
if ($mime !== 'application/pdf' && $mime !== 'application/octet-stream') {
    http_response_code(400);
    echo json_encode(['error' => 'Only PDF files are allowed']);
    exit();
}

$uploadDir = __DIR__ . '/uploads/reports/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Delete report files older than 7 days
if ($handle = opendir($uploadDir)) {
    while (false !== ($file = readdir($handle))) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        $filePath = $uploadDir . $file;
        if (is_file($filePath) && filemtime($filePath) < (time() - 7 * 86400)) {
            @unlink($filePath);
        }
    }
    closedir($handle);
}

$filename = 'Report_' . time() . '_' . uniqid() . '.pdf';
$targetPath = $uploadDir . $filename;

if (!move_uploaded_file($tmpName, $targetPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save uploaded PDF file']);
    exit();
}

/**
 * Build a public base URL for WhatsApp / external share links.
 * Recipients cannot open localhost, so local hosts fall back to the live app domain.
 */
function sw_public_share_base_url() {
    $liveBase = 'https://app.successworks.in';

    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? '');
    if (strpos($host, ',') !== false) {
        $host = trim(explode(',', $host)[0]);
    }

    $isLocal = ($host === '' || preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/i', $host));
    if ($isLocal) {
        return $liveBase;
    }

    $forwardedProto = strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '');
    $https = ($forwardedProto === 'https')
        || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || preg_match('/successworks\.in$/i', $host);

    return ($https ? 'https://' : 'http://') . $host;
}

$baseUrl = rtrim(sw_public_share_base_url(), '/');

// Path prefix only when not using the live fallback on localhost
$hostForPath = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? '');
if (strpos($hostForPath, ',') !== false) {
    $hostForPath = trim(explode(',', $hostForPath)[0]);
}
$isLocalHost = ($hostForPath === '' || preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/i', $hostForPath));
$baseDir = '';
if (!$isLocalHost) {
    $scriptPath = $_SERVER['SCRIPT_NAME'] ?? '';
    $baseDir = rtrim(str_replace('\\', '/', dirname($scriptPath)), '/');
    if ($baseDir === '/' || $baseDir === '\\' || $baseDir === '.') {
        $baseDir = '';
    }
}

$downloadName = isset($_POST['filename']) ? preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $_POST['filename']) : 'report.pdf';
if (!preg_match('/\.pdf$/i', $downloadName)) {
    $downloadName .= '.pdf';
}

$pdfUrl = $baseUrl . $baseDir . '/download_report_pdf.php?f=' . rawurlencode($filename) . '&name=' . rawurlencode($downloadName);

echo json_encode(['success' => true, 'url' => $pdfUrl]);
exit();
