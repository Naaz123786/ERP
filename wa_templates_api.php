<?php
session_start();
require_once 'db.php'; // Make sure this points to your database connection file

$company_id = isset($_SESSION['company_id']) ? $_SESSION['company_id'] : 1;
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'get') {
    $stmt = $pdo->prepare("SELECT id, name, text FROM whatsapp_templates WHERE company_id = ? ORDER BY id DESC");
    $stmt->execute([$company_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($action === 'save') {
    $name = trim($_POST['name'] ?? '');
    $text = trim($_POST['text'] ?? '');
    
    if ($name && $text) {
        $stmt = $pdo->prepare("INSERT INTO whatsapp_templates (company_id, name, text) VALUES (?, ?, ?)");
        $stmt->execute([$company_id, $name, $text]);
        echo json_encode(['status' => 'success', 'id' => $pdo->lastInsertId()]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Missing data']);
    }
    exit;
}

if ($action === 'delete') {
    $id = $_POST['id'] ?? 0;
    if ($id) {
        $stmt = $pdo->prepare("DELETE FROM whatsapp_templates WHERE id = ? AND company_id = ?");
        $stmt->execute([$id, $company_id]);
        echo json_encode(['status' => 'success']);
    }
    exit;
}
?>
