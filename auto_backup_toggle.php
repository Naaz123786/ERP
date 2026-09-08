<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id']) || !isset($_SESSION['company_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in.']);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$enabled = !empty($_POST['enabled']) ? 1 : 0;
$frequency = ($_POST['frequency'] ?? 'daily') === 'weekly' ? 'weekly' : 'daily';

try {
    $stmt = $pdo->prepare("INSERT INTO auto_backup_settings (company_id, enabled, frequency)
                            VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), frequency = VALUES(frequency)");
    $stmt->execute([$company_id, $enabled, $frequency]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
