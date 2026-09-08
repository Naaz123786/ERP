<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$company_id = $_SESSION['company_id'];
$user_id = $_SESSION['user_id'];
$adjustment_type = $_POST['adjustment_type'] ?? '';
$amount = (float)($_POST['amount'] ?? 0);
$adjustment_date = !empty($_POST['adjustment_date']) ? $_POST['adjustment_date'] : date('Y-m-d');
$description = trim($_POST['description'] ?? '');

if (!in_array($adjustment_type, ['add', 'reduce'], true) || $amount <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid adjustment data']);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO cash_adjustments (company_id, user_id, adjustment_type, amount, adjustment_date, description)
                            VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$company_id, $user_id, $adjustment_type, $amount, $adjustment_date, $description]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
