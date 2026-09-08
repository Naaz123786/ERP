<?php
/**
 * Streams a shared report PDF for direct view/download (no third-party sites / extensions).
 */
$filename = isset($_GET['f']) ? basename($_GET['f']) : '';

if ($filename === '' || !preg_match('/^Report_\d+_[a-zA-Z0-9]+\.pdf$/', $filename)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid file.';
    exit;
}

$filePath = __DIR__ . '/uploads/reports/' . $filename;

if (!is_file($filePath)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'File not found or expired.';
    exit;
}

$fileSize = filesize($filePath);
$downloadName = isset($_GET['name']) ? basename($_GET['name']) : $filename;
if (!preg_match('/\.pdf$/i', $downloadName)) {
    $downloadName .= '.pdf';
}

header('Content-Type: application/pdf');
header('Content-Length: ' . $fileSize);
header('Content-Disposition: inline; filename="' . str_replace('"', '', $downloadName) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');

readfile($filePath);
exit;
