<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: payments_in_list.php");
    exit();
}

$user_id     = $_SESSION['user_id'];
$company_id  = $_SESSION['company_id'];

// 🚀 Fix: Read the hidden ID field so we know if it's an Update or Insert
$payment_in_id = !empty($_POST['payment_in_id']) ? (int)$_POST['payment_in_id'] : null;

$party_id      = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
$receipt_no    = trim($_POST['receipt_no'] ?? '');
$payment_date  = $_POST['payment_date'] ?? date('Y-m-d');
$total_received = (float)($_POST['total_received'] ?? 0);
$reference_no  = trim($_POST['reference_no'] ?? '');
$description   = trim($_POST['description'] ?? '');

if (empty($party_id)) {
    echo "<script>alert('Please select a party.'); window.history.back();</script>";
    exit();
}
if ($total_received <= 0) {
    echo "<script>alert('Please enter at least one payment amount.'); window.history.back();</script>";
    exit();
}

// ── Handle Image Upload ──
$image_path = null;
if (isset($_FILES['payment_image']) && $_FILES['payment_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/payments/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['payment_image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
        $safeName = 'pay_img_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['payment_image']['tmp_name'], $uploadDir . $safeName)) {
            $image_path = $uploadDir . $safeName;
        }
    }
}

try {
    $pdo->beginTransaction();

    if ($payment_in_id) {
        // ── UPDATE EXISTING PAYMENT ──
        if ($image_path) {
            $stmt = $pdo->prepare("UPDATE payments_in SET party_id=?, receipt_no=?, payment_date=?, total_received=?, description=?, image_path=? WHERE id=? AND company_id=?");
            $stmt->execute([$party_id, $receipt_no, $payment_date, $total_received, $description, $image_path, $payment_in_id, $company_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE payments_in SET party_id=?, receipt_no=?, payment_date=?, total_received=?, description=? WHERE id=? AND company_id=?");
            $stmt->execute([$party_id, $receipt_no, $payment_date, $total_received, $description, $payment_in_id, $company_id]);
        }
        
        // Delete old splits to rebuild them fresh
        $pdo->prepare("DELETE FROM payment_in_splits WHERE payment_in_id=?")->execute([$payment_in_id]);
        
    } else {
        // ── INSERT NEW PAYMENT ──
        $stmt = $pdo->prepare("INSERT INTO payments_in (user_id, company_id, party_id, receipt_no, payment_date, total_received, description, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $company_id, $party_id, $receipt_no, $payment_date, $total_received, $description, $image_path]);
        $payment_in_id = $pdo->lastInsertId();
    }

    // ── Save the payment type splits ──
    $paymentTypes = $_POST['payment_type'] ?? [];
    $amounts      = $_POST['pay_amount'] ?? [];

    $splitStmt = $pdo->prepare("INSERT INTO payment_in_splits (payment_in_id, payment_type, amount, reference_no) VALUES (?, ?, ?, ?)");

    for ($i = 0; $i < count($paymentTypes); $i++) {
        $amt = (float)($amounts[$i] ?? 0);
        if ($amt <= 0) continue;
        $splitStmt->execute([$payment_in_id, $paymentTypes[$i], $amt, $reference_no]);
    }

    $pdo->commit();

    $action = $_POST['save_action'] ?? 'save';
    if ($action === 'save_new') {
        header("Location: payments_in_list.php?saved=1&new=1");
    } else {
        header("Location: payments_in_list.php?saved=1");
    }
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Error saving payment: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
?>