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
$cheque_type = $_POST['cheque_type'] ?? '';
$party_id = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
$cheque_number = trim($_POST['cheque_number'] ?? '');
$bank_name = trim($_POST['bank_name'] ?? '');
$amount = (float)($_POST['amount'] ?? 0);
$cheque_date = !empty($_POST['cheque_date']) ? $_POST['cheque_date'] : date('Y-m-d');
$description = trim($_POST['description'] ?? '');

if (!in_array($cheque_type, ['received', 'issued'], true) || $amount <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid cheque data']);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO cheques (company_id, party_id, cheque_type, cheque_number, bank_name, amount, cheque_date, status, description)
                            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending', ?)");
    $stmt->execute([$company_id, $party_id, $cheque_type, $cheque_number, $bank_name, $amount, $cheque_date, $description]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
