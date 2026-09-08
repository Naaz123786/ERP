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
$department_name = trim($_POST['department_name'] ?? '');

if (empty($department_name)) {
    echo json_encode(['success' => false, 'error' => 'Department name is required']);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO departments (company_id, department_name) VALUES (?, ?)");
    $stmt->execute([$company_id, $department_name]);
    echo json_encode(['success' => true, 'id' => $pdo->lastInsertId(), 'name' => $department_name]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
