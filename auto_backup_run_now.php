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
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$result = ab_run_for_company($pdo, $company_id);

echo json_encode($result);
