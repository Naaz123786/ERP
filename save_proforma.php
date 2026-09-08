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
    header("Location: proformas_list.php");
    exit();
}

$user_id    = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'];
$proforma_id = !empty($_POST['proforma_id']) ? (int)$_POST['proforma_id'] : null;

$party_id        = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
$ref_no          = trim($_POST['ref_no'] ?? '');
$invoice_date   = $_POST['invoice_date'] ?? date('Y-m-d');
$state_of_supply = trim($_POST['state_of_supply'] ?? '');
$subtotal        = (float)($_POST['subtotal'] ?? 0);
$discount_total  = (float)($_POST['discount_total'] ?? 0);
$tax_total       = (float)($_POST['tax_total'] ?? 0);
$round_off       = (float)($_POST['round_off'] ?? 0);
$final_total     = (float)($_POST['final_total'] ?? 0);
$terms           = trim($_POST['terms_conditions'] ?? '');
$description     = trim($_POST['description'] ?? '');

if (empty($party_id)) {
    echo "<script>alert('Please select a party.'); window.history.back();</script>";
    exit();
}

$image_path = null;
if (isset($_FILES['proforma_image']) && $_FILES['proforma_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/proformas/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['proforma_image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
        $safeName = 'est_img_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['proforma_image']['tmp_name'], $uploadDir . $safeName)) {
            $image_path = $uploadDir . $safeName;
        }
    }
}

$document_path = null;
if (isset($_FILES['proforma_document']) && $_FILES['proforma_document']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/proformas/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['proforma_document']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf','doc','docx','xls','xlsx'])) {
        $safeName = 'est_doc_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['proforma_document']['tmp_name'], $uploadDir . $safeName)) {
            $document_path = $uploadDir . $safeName;
        }
    }
}

try {
    $pdo->beginTransaction();

    if ($proforma_id) {
        $stmt = $pdo->prepare("UPDATE proformas SET
            party_id=?, invoice_date=?, state_of_supply=?, subtotal=?, discount_total=?, tax_total=?,
            round_off=?, total_amount=?, terms_conditions=?, description=?
            WHERE id=? AND company_id=?");
        $stmt->execute([
            $party_id, $invoice_date, $state_of_supply, $subtotal, $discount_total, $tax_total,
            $round_off, $final_total, $terms, $description,
            $proforma_id, $company_id
        ]);
        $pdo->prepare("DELETE FROM proforma_items WHERE proforma_id = ?")->execute([$proforma_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO proformas
            (user_id, company_id, party_id, ref_no, invoice_date, state_of_supply,
             subtotal, discount_total, tax_total, round_off, total_amount,
             terms_conditions, description, image_path, document_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id, $company_id, $party_id, $ref_no, $invoice_date, $state_of_supply,
            $subtotal, $discount_total, $tax_total, $round_off, $final_total,
            $terms, $description, $image_path, $document_path
        ]);
        $proforma_id = $pdo->lastInsertId();
    }

    $itemIds   = $_POST['item_id'] ?? [];
    $itemNames = $_POST['item_name'] ?? [];
    $qtys      = $_POST['qty'] ?? [];
    $units     = $_POST['unit'] ?? [];
    $prices    = $_POST['price_per_unit'] ?? [];
    $priceTaxTypes = $_POST['price_tax_type'] ?? [];
    $discPcts  = $_POST['discount_percent'] ?? [];
    $taxRates  = $_POST['tax_rate'] ?? [];

    $itemStmt = $pdo->prepare("INSERT INTO proforma_items
        (proforma_id, item_id, item_name, qty, unit, price_per_unit, price_tax_type,
         discount_percent, discount_amount, tax_rate, tax_amount, row_amount)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    for ($i = 0; $i < count($itemNames); $i++) {
        if (empty(trim($itemNames[$i]))) continue;
        $qty = (float)($qtys[$i] ?? 0);
        $price = (float)($prices[$i] ?? 0);
        $discPct = (float)($discPcts[$i] ?? 0);
        $taxRateStr = $taxRates[$i] ?? 'NONE';

        $gross = $qty * $price;
        $discAmt = $gross * ($discPct / 100);
        $afterDisc = $gross - $discAmt;
        preg_match('/([\d.]+)%/', $taxRateStr, $m);
        $taxPct = isset($m[1]) ? (float)$m[1] : 0;
        $taxAmt = $afterDisc * ($taxPct / 100);
        $rowTotal = $afterDisc + $taxAmt;

        $itemIdVal = !empty($itemIds[$i]) ? (int)$itemIds[$i] : null;

        $itemStmt->execute([
            $proforma_id, $itemIdVal, trim($itemNames[$i]), $qty, $units[$i] ?? 'NONE',
            $price, $priceTaxTypes[$i] ?? 'Without Tax', $discPct, $discAmt,
            $taxRateStr, $taxAmt, $rowTotal
        ]);
    }

    $pdo->commit();

    $action = $_POST['action'] ?? 'save';
    if ($action === 'print') {
        header("Location: proforma_print.php?id=" . $proforma_id);
    } else {
        header("Location: proformas_list.php?saved=1");
    }
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Error saving proforma invoice: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
?>