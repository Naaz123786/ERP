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
    header("Location: credit_notes_list.php");
    exit();
}

$user_id     = $_SESSION['user_id'];
$company_id  = $_SESSION['company_id'];
$credit_note_id = !empty($_POST['credit_note_id']) ? (int)$_POST['credit_note_id'] : null;

$party_id          = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
$phone_no          = trim($_POST['phone_no'] ?? '');
$return_no         = trim($_POST['return_no'] ?? '');
$ref_invoice_number = trim($_POST['ref_invoice_number'] ?? '');
$ref_invoice_date  = !empty($_POST['ref_invoice_date']) ? $_POST['ref_invoice_date'] : null;
$return_date       = $_POST['return_date'] ?? date('Y-m-d');
$state_of_supply   = trim($_POST['state_of_supply'] ?? '');
$payment_type      = trim($_POST['payment_type'] ?? 'Cash');
$subtotal          = (float)($_POST['subtotal'] ?? 0);
$discount_total    = (float)($_POST['discount_total'] ?? 0);
$tax_total         = (float)($_POST['tax_total'] ?? 0);
$round_off         = (float)($_POST['round_off'] ?? 0);
$final_total       = (float)($_POST['final_total'] ?? 0);
$description       = trim($_POST['description'] ?? '');

if (empty($party_id)) {
    echo "<script>alert('Please select a party.'); window.history.back();</script>";
    exit();
}

// ── Handle Image Upload ──
$image_path = null;
if (isset($_FILES['invoice_image']) && $_FILES['invoice_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/credit_notes/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['invoice_image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
        $safeName = 'cn_img_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['invoice_image']['tmp_name'], $uploadDir . $safeName)) {
            $image_path = $uploadDir . $safeName;
        }
    }
}

// ── Handle Document Upload ──
$document_path = null;
if (isset($_FILES['invoice_document']) && $_FILES['invoice_document']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/credit_notes/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['invoice_document']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf','doc','docx','xls','xlsx'])) {
        $safeName = 'cn_doc_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['invoice_document']['tmp_name'], $uploadDir . $safeName)) {
            $document_path = $uploadDir . $safeName;
        }
    }
}

try {
    $pdo->beginTransaction();

    if ($credit_note_id) {
        // ══════════════════════════════════════════════
        // EDIT MODE
        // ══════════════════════════════════════════════
        $stmt = $pdo->prepare("UPDATE credit_notes SET
            party_id=?, invoice_number=?, invoice_date=?, return_date=?, total_amount=?,
            phone_no=?, state_of_supply=?, payment_type=?, discount_total=?, tax_total=?, round_off=?,
            description=?
            WHERE id=? AND company_id=?");
        $stmt->execute([
            $party_id, $ref_invoice_number, $ref_invoice_date, $return_date, $final_total,
            $phone_no, $state_of_supply, $payment_type, $discount_total, $tax_total, $round_off,
            $description,
            $credit_note_id, $company_id
        ]);

        $pdo->prepare("DELETE FROM credit_note_items WHERE credit_note_id = ?")->execute([$credit_note_id]);

    } else {
        // ══════════════════════════════════════════════
        // ADD MODE
        // ══════════════════════════════════════════════
        $stmt = $pdo->prepare("INSERT INTO credit_notes
            (user_id, company_id, party_id, return_no, invoice_number, invoice_date, return_date, total_amount,
             phone_no, state_of_supply, payment_type, discount_total, tax_total, round_off,
             description, image_path, document_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id, $company_id, $party_id, $return_no, $ref_invoice_number, $ref_invoice_date, $return_date, $final_total,
            $phone_no, $state_of_supply, $payment_type, $discount_total, $tax_total, $round_off,
            $description, $image_path, $document_path
        ]);

        $credit_note_id = $pdo->lastInsertId();
    }

    // Insert line items
    $itemIds   = $_POST['item_id'] ?? [];
    $itemNames = $_POST['item_name'] ?? [];
    $qtys      = $_POST['qty'] ?? [];
    $units     = $_POST['unit'] ?? [];
    $prices    = $_POST['price_per_unit'] ?? [];
    $priceTaxTypes = $_POST['price_tax_type'] ?? [];
    $discPcts  = $_POST['discount_percent'] ?? [];
    $taxRates  = $_POST['tax_rate'] ?? [];

    $itemStmt = $pdo->prepare("INSERT INTO credit_note_items
        (credit_note_id, item_id, item_name, qty, unit, price_per_unit, price_tax_type,
         discount_percent, discount_amount, tax_rate, tax_amount, row_amount)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    for ($i = 0; $i < count($itemNames); $i++) {
        if (empty(trim($itemNames[$i]))) continue;

        $qty = (float)($qtys[$i] ?? 0);
        $price = (float)($prices[$i] ?? 0);
        $priceTaxType = $priceTaxTypes[$i] ?? 'Without Tax';
        $discPct = (float)($discPcts[$i] ?? 0);
        $taxRateStr = $taxRates[$i] ?? 'NONE';

        $gross = $qty * $price;
        $discAmt = $gross * ($discPct / 100);
        $afterDisc = $gross - $discAmt;

        preg_match('/([\d.]+)%/', $taxRateStr, $m);
        $taxPct = isset($m[1]) ? (float)$m[1] : 0;

        if ($priceTaxType === 'With Tax') {
            $baseAmount = $afterDisc / (1 + ($taxPct / 100));
            $taxAmt = $afterDisc - $baseAmount;
            $rowTotal = $afterDisc;
        } else {
            $taxAmt = $afterDisc * ($taxPct / 100);
            $rowTotal = $afterDisc + $taxAmt;
        }

        $itemIdVal = !empty($itemIds[$i]) ? (int)$itemIds[$i] : null;

        $itemStmt->execute([
            $credit_note_id, $itemIdVal, trim($itemNames[$i]), $qty, $units[$i] ?? 'NONE',
            $price, $priceTaxType, $discPct, $discAmt,
            $taxRateStr, $taxAmt, $rowTotal
        ]);
    }

    $pdo->commit();

    $action = $_POST['action'] ?? 'save';
    if ($action === 'save_new') {
        header("Location: credit_note_new.php?saved=1");
    } elseif ($action === 'print') {
        header("Location: credit_note_print.php?id=" . $credit_note_id);
    } else {
        header("Location: credit_notes_list.php?saved=1");
    }
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Error saving credit note: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
?>
