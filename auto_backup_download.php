<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id']) || !isset($_SESSION['company_id'])) {
    header("Location: login.php");
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$logId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT file_path FROM auto_backup_log WHERE id = ? AND company_id = ? AND status = 'success'");
$stmt->execute([$logId, $company_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    http_response_code(404);
    die("Backup not found or does not belong to this company.");
}

$fullPath = __DIR__ . '/' . $row['file_path'];
if (!file_exists($fullPath)) {
    http_response_code(404);
    die("Backup file is missing on disk.");
}

$filename = basename($fullPath);
header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
exit();
