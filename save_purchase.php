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
    header("Location: purchase_bills_list.php");
    exit();
}

$user_id     = $_SESSION['user_id'];
$company_id  = $_SESSION['company_id'];
$purchase_id = !empty($_POST['purchase_id']) ? (int)$_POST['purchase_id'] : null;

$party_id        = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
$phone_no        = trim($_POST['phone_no'] ?? '');
$bill_number         = trim($_POST['bill_number'] ?? '');
$bill_date       = $_POST['bill_date'] ?? date('Y-m-d');
$state_of_supply = trim($_POST['state_of_supply'] ?? '');
$payment_type    = trim($_POST['payment_type'] ?? 'Cash');
$subtotal        = (float)($_POST['subtotal'] ?? 0);
$discount_total  = (float)($_POST['discount_total'] ?? 0);
$tax_total       = (float)($_POST['tax_total'] ?? 0);
$round_off       = (float)($_POST['round_off'] ?? 0);
$final_total     = (float)($_POST['final_total'] ?? 0);
$paid_amount     = (float)($_POST['paid_amount'] ?? 0);
$description     = trim($_POST['description'] ?? '');

if (empty($party_id)) {
    echo "<script>alert('Please select a party.'); window.history.back();</script>";
    exit();
}

// Paid can never exceed the bill total
if ($paid_amount > $final_total) $paid_amount = $final_total;

// ── Handle Image Upload ──
$image_path = null;
if (isset($_FILES['bill_image']) && $_FILES['bill_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/purchases/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['bill_image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
        $safeName = 'pu_img_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['bill_image']['tmp_name'], $uploadDir . $safeName)) {
            $image_path = $uploadDir . $safeName;
        }
    }
}

// ── Handle Document Upload ──
$document_path = null;
if (isset($_FILES['bill_document']) && $_FILES['bill_document']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/purchases/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['bill_document']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf','doc','docx','xls','xlsx'])) {
        $safeName = 'pu_doc_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['bill_document']['tmp_name'], $uploadDir . $safeName)) {
            $document_path = $uploadDir . $safeName;
        }
    }
}

try {
    $pdo->beginTransaction();

    if ($purchase_id) {
        // ══════════════════════════════════════════════
        // EDIT MODE
        // ══════════════════════════════════════════════
        $stmt = $pdo->prepare("UPDATE purchases SET
            party_id=?, bill_number=?, bill_date=?, total_amount=?, paid_amount=?,
            phone_no=?, state_of_supply=?, payment_type=?,
            subtotal=?, discount_total=?, tax_total=?, round_off=?,
            description=?
            WHERE id=? AND company_id=?");
        $stmt->execute([
            $party_id, $bill_number, $bill_date, $final_total, $paid_amount,
            $phone_no, $state_of_supply, $payment_type,
            $subtotal, $discount_total, $tax_total, $round_off,
            $description,
            $purchase_id, $company_id
        ]);

        $pdo->prepare("DELETE FROM purchase_items WHERE purchase_id = ?")->execute([$purchase_id]);

    } else {
        // ══════════════════════════════════════════════
        // ADD MODE
        // ══════════════════════════════════════════════
        $stmt = $pdo->prepare("INSERT INTO purchases
            (user_id, company_id, party_id, bill_number, bill_date, total_amount, paid_amount,
             phone_no, state_of_supply, payment_type,
             subtotal, discount_total, tax_total, round_off,
             description, image_path, document_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id, $company_id, $party_id, $bill_number, $bill_date, $final_total, $paid_amount,
            $phone_no, $state_of_supply, $payment_type,
            $subtotal, $discount_total, $tax_total, $round_off,
            $description, $image_path, $document_path
        ]);

        $purchase_id = $pdo->lastInsertId();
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

    $itemStmt = $pdo->prepare("INSERT INTO purchase_items
        (purchase_id, item_id, item_name, qty, unit, price_per_unit, price_tax_type,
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
            $purchase_id, $itemIdVal, trim($itemNames[$i]), $qty, $units[$i] ?? 'NONE',
            $price, $priceTaxType, $discPct, $discAmt,
            $taxRateStr, $taxAmt, $rowTotal
        ]);
    }

    // ── If this purchase was created via "Convert to Purchase" from a
    //    Purchase Order, mark that order as converted so it no longer
    //    shows the Convert button and its status flips to Converted ──
    $sourceOrderId = !empty($_POST['source_order_id']) ? (int)$_POST['source_order_id'] : null;
    if ($sourceOrderId) {
        $pdo->prepare("UPDATE purchase_orders SET converted_purchase_id = ? WHERE id = ? AND company_id = ? AND converted_purchase_id IS NULL")
            ->execute([$purchase_id, $sourceOrderId, $company_id]);
    }

    $pdo->commit();

    $action = $_POST['action'] ?? 'save';
    if ($action === 'save_new') {
        header("Location: purchase_new.php?saved=1");
    } elseif ($action === 'print') {
        header("Location: purchase_print.php?id=" . $purchase_id);
    } else {
        header("Location: purchase_bills_list.php?saved=1");
    }
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Error saving purchase: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
?>
