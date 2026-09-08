<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    http_response_code(403);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_id = $_SESSION['company_id'];
    $type_name  = trim($_POST['type_name'] ?? '');
    $opening_balance = (float)($_POST['opening_balance'] ?? 0);
    $as_of_date = !empty($_POST['as_of_date']) ? $_POST['as_of_date'] : date('Y-m-d');
    $print_qr   = !empty($_POST['print_qr_on_invoice']) ? 1 : 0;
    $print_bank = !empty($_POST['print_bank_details']) ? 1 : 0;

    if (!empty($type_name)) {
        $stmt = $pdo->prepare("INSERT INTO payment_types
            (company_id, type_name, opening_balance, opening_balance_date, print_qr_on_invoice, print_bank_details)
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$company_id, $type_name, $opening_balance, $as_of_date, $print_qr, $print_bank]);
    }
}
echo json_encode(['status' => 'ok']);
?>