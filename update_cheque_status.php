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
$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

if ($id <= 0 || !in_array($status, ['Cleared', 'Bounced', 'Pending'], true)) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit();
}

try {
    $stmt = $pdo->prepare("UPDATE cheques SET status = ? WHERE id = ? AND company_id = ?");
    $stmt->execute([$status, $id, $company_id]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
