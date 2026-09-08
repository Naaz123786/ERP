<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_id    = $_SESSION['company_id'];
    $category_name = trim($_POST['category_name'] ?? '');
    $category_type = trim($_POST['category_type'] ?? 'Direct Expense');

    if (!empty($category_name)) {
        $stmt = $pdo->prepare("INSERT INTO expense_categories (company_id, category_name, category_type) VALUES (?, ?, ?)");
        $stmt->execute([$company_id, $category_name, $category_type]);
        echo json_encode([
            'status'   => 'ok',
            'id'       => $pdo->lastInsertId(),
            'name'     => $category_name,
        ]);
        exit();
    }
}
echo json_encode(['status' => 'error', 'message' => 'Category name required']);
?>
