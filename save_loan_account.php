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

$account_name = trim($_POST['account_name'] ?? '');
$lender_bank = trim($_POST['lender_bank'] ?? '');
$account_number = trim($_POST['account_number'] ?? '');
$description = trim($_POST['description'] ?? '');
$current_balance = (float)($_POST['current_balance'] ?? 0);
$balance_as_of = !empty($_POST['balance_as_of']) ? $_POST['balance_as_of'] : date('Y-m-d');
$loan_received_in = trim($_POST['loan_received_in'] ?? 'Cash');
$interest_rate = $_POST['interest_rate'] !== '' ? (float)$_POST['interest_rate'] : null;
$term_duration_months = $_POST['term_duration_months'] !== '' ? (int)$_POST['term_duration_months'] : null;
$processing_fee = (float)($_POST['processing_fee'] ?? 0);
$processing_fee_paid_from = trim($_POST['processing_fee_paid_from'] ?? 'Cash');

if (empty($account_name)) {
    echo json_encode(['success' => false, 'error' => 'Account name is required']);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO loan_accounts
        (company_id, account_name, lender_bank, account_number, description, current_balance, balance_as_of,
         loan_received_in, interest_rate, term_duration_months, processing_fee, processing_fee_paid_from)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $company_id, $account_name, $lender_bank, $account_number, $description, $current_balance, $balance_as_of,
        $loan_received_in, $interest_rate, $term_duration_months, $processing_fee, $processing_fee_paid_from
    ]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
