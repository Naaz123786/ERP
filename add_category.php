<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    http_response_code(403);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_id = $_SESSION['company_id'];
    $category_name = trim($_POST['category_name'] ?? '');

    if (!empty($category_name)) {
        $stmt = $pdo->prepare("INSERT INTO categories (company_id, category_name) VALUES (?, ?)");
        $stmt->execute([$company_id, $category_name]);
    }
}
echo json_encode(['status' => 'ok']);
?>