<?php
session_start();
require_once 'db.php';
require_once 'includes/run_auto_backup.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id']) || !isset($_SESSION['company_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in.']);
    exit();
}

$company_id = (int)$_SESSION['company_id'];

$stmt = $pdo->prepare("SELECT enabled, frequency, last_run_at FROM auto_backup_settings WHERE company_id = ?");
$stmt->execute([$company_id]);
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

// Defaults for a company that has never configured settings
if (!$settings) {
    $settings = ['enabled' => 1, 'frequency' => 'daily', 'last_run_at' => null];
}

$stmt = $pdo->prepare("SELECT id, file_path, file_size, status, error_message, created_at
                        FROM auto_backup_log
                        WHERE company_id = ?
                        ORDER BY created_at DESC
                        LIMIT 20");
$stmt->execute([$company_id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success' => true,
    'settings' => [
        'enabled' => (bool)$settings['enabled'],
        'frequency' => $settings['frequency'],
        'last_run_at' => $settings['last_run_at'],
    ],
    'history' => $history,
]);
