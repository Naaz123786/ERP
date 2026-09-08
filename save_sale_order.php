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
    header("Location: sale_orders_list.php");
    exit();
}

$user_id     = $_SESSION['user_id'];
$company_id  = $_SESSION['company_id'];
$order_id    = !empty($_POST['order_id']) ? (int)$_POST['order_id'] : null;

$party_id        = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
$phone_no        = trim($_POST['phone_no'] ?? '');
$order_no        = trim($_POST['order_no'] ?? '');
$order_date      = $_POST['order_date'] ?? date('Y-m-d');
$due_date        = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
$state_of_supply = trim($_POST['state_of_supply'] ?? '');
$payment_type    = trim($_POST['payment_type'] ?? 'Cash');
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

// ── Handle Image Upload ──
$image_path = null;
if (isset($_FILES['invoice_image']) && $_FILES['invoice_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/sale_orders/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['invoice_image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
        $safeName = 'so_img_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['invoice_image']['tmp_name'], $uploadDir . $safeName)) {
            $image_path = $uploadDir . $safeName;
        }
    }
}

// ── Handle Document Upload ──
$document_path = null;
if (isset($_FILES['invoice_document']) && $_FILES['invoice_document']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/sale_orders/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['invoice_document']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf','doc','docx','xls','xlsx'])) {
        $safeName = 'so_doc_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['invoice_document']['tmp_name'], $uploadDir . $safeName)) {
            $document_path = $uploadDir . $safeName;
        }
    }
}

try {
    $pdo->beginTransaction();

    if ($order_id) {
        // ══════════════════════════════════════════════
        // EDIT MODE — update existing sale order
        // ══════════════════════════════════════════════
        $stmt = $pdo->prepare("UPDATE sale_orders SET
            party_id=?, order_date=?, due_date=?, total_amount=?,
            phone_no=?, state_of_supply=?, payment_type=?, discount_total=?, tax_total=?, round_off=?,
            terms_conditions=?, description=?
            WHERE id=? AND company_id=?");
        $stmt->execute([
            $party_id, $order_date, $due_date, $final_total,
            $phone_no, $state_of_supply, $payment_type, $discount_total, $tax_total, $round_off,
            $terms, $description,
            $order_id, $company_id
        ]);

        $pdo->prepare("DELETE FROM sale_order_items WHERE order_id = ?")->execute([$order_id]);

    } else {
        // ══════════════════════════════════════════════
        // ADD MODE — insert new sale order
        // ══════════════════════════════════════════════
        $stmt = $pdo->prepare("INSERT INTO sale_orders
            (user_id, company_id, party_id, order_no, order_date, due_date, total_amount,
             phone_no, state_of_supply, payment_type, discount_total, tax_total, round_off,
             terms_conditions, description, image_path, document_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id, $company_id, $party_id, $order_no, $order_date, $due_date, $final_total,
            $phone_no, $state_of_supply, $payment_type, $discount_total, $tax_total, $round_off,
            $terms, $description, $image_path, $document_path
        ]);

        $order_id = $pdo->lastInsertId();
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

    $itemStmt = $pdo->prepare("INSERT INTO sale_order_items
        (order_id, item_id, item_name, qty, unit, price_per_unit, price_tax_type,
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
            $order_id, $itemIdVal, trim($itemNames[$i]), $qty, $units[$i] ?? 'NONE',
            $price, $priceTaxType, $discPct, $discAmt,
            $taxRateStr, $taxAmt, $rowTotal
        ]);
    }

    $pdo->commit();

    $action = $_POST['action'] ?? 'save';
    if ($action === 'save_new') {
        header("Location: sale_order_new.php?saved=1");
    } elseif ($action === 'print') {
        header("Location: sale_order_print.php?id=" . $order_id);
    } else {
        header("Location: sale_orders_list.php?saved=1");
    }
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Error saving sale order: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
?>