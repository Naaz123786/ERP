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
    header("Location: expenses_list.php");
    exit();
}

$user_id     = $_SESSION['user_id'];
$company_id  = $_SESSION['company_id'];
$expense_id  = !empty($_POST['expense_id']) ? (int)$_POST['expense_id'] : null;

$category_id     = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
$party_id        = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
$is_gst          = !empty($_POST['is_gst']) ? 1 : 0;
$expense_no      = trim($_POST['expense_no'] ?? '');
$expense_date    = $_POST['expense_date'] ?? date('Y-m-d');
$state_of_supply = trim($_POST['state_of_supply'] ?? '');
$payment_type    = trim($_POST['payment_type'] ?? 'Cash');
$subtotal        = (float)($_POST['subtotal'] ?? 0);
$discount_total  = (float)($_POST['discount_total'] ?? 0);
$tax_total       = (float)($_POST['tax_total'] ?? 0);
$round_off       = (float)($_POST['round_off'] ?? 0);
$final_total     = (float)($_POST['final_total'] ?? 0);
$description     = trim($_POST['description'] ?? '');

if (empty($category_id)) {
    echo "<script>alert('Please select an expense category.'); window.history.back();</script>";
    exit();
}

// ── Handle Image Upload ──
$image_path = null;
if (isset($_FILES['expense_image']) && $_FILES['expense_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/expenses/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['expense_image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
        $safeName = 'exp_img_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['expense_image']['tmp_name'], $uploadDir . $safeName)) {
            $image_path = $uploadDir . $safeName;
        }
    }
}

// ── Handle Document Upload ──
$document_path = null;
if (isset($_FILES['expense_document']) && $_FILES['expense_document']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/expenses/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['expense_document']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf','doc','docx','xls','xlsx'])) {
        $safeName = 'exp_doc_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['expense_document']['tmp_name'], $uploadDir . $safeName)) {
            $document_path = $uploadDir . $safeName;
        }
    }
}

try {
    $pdo->beginTransaction();

    if ($expense_id) {
        // ══════════════════════════════════════════════
        // EDIT MODE — preserve existing image/document if no new file uploaded
        // ══════════════════════════════════════════════
        if ($image_path === null || $document_path === null) {
            $stmt = $pdo->prepare("SELECT image_path, document_path FROM expenses WHERE id = ? AND company_id = ?");
            $stmt->execute([$expense_id, $company_id]);
            $old = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($old) {
                if ($image_path === null)    $image_path = $old['image_path'];
                if ($document_path === null) $document_path = $old['document_path'];
            }
        }

        $stmt = $pdo->prepare("UPDATE expenses SET
            category_id=?, party_id=?, is_gst=?, expense_no=?, expense_date=?, state_of_supply=?, payment_type=?,
            subtotal=?, discount_total=?, tax_total=?, round_off=?, total_amount=?,
            description=?, image_path=?, document_path=?
            WHERE id=? AND company_id=?");
        $stmt->execute([
            $category_id, $party_id, $is_gst, $expense_no, $expense_date, $state_of_supply, $payment_type,
            $subtotal, $discount_total, $tax_total, $round_off, $final_total,
            $description, $image_path, $document_path,
            $expense_id, $company_id
        ]);

        $pdo->prepare("DELETE FROM expense_items WHERE expense_id = ?")->execute([$expense_id]);

    } else {
        // ══════════════════════════════════════════════
        // ADD MODE
        // ══════════════════════════════════════════════
        $stmt = $pdo->prepare("INSERT INTO expenses
            (user_id, company_id, category_id, party_id, expense_no, expense_date, state_of_supply, payment_type, is_gst,
             subtotal, discount_total, tax_total, round_off, total_amount,
             description, image_path, document_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id, $company_id, $category_id, $party_id, $expense_no, $expense_date, $state_of_supply, $payment_type, $is_gst,
            $subtotal, $discount_total, $tax_total, $round_off, $final_total,
            $description, $image_path, $document_path
        ]);

        $expense_id = $pdo->lastInsertId();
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

    $itemStmt = $pdo->prepare("INSERT INTO expense_items
        (expense_id, item_id, item_name, qty, unit, price_per_unit, price_tax_type,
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
            $expense_id, $itemIdVal, trim($itemNames[$i]), $qty, $units[$i] ?? 'NONE',
            $price, $priceTaxType, $discPct, $discAmt,
            $taxRateStr, $taxAmt, $rowTotal
        ]);
    }

    $pdo->commit();

    $action = $_POST['action'] ?? 'save';
    if ($action === 'print') {
        header("Location: expense_print.php?id=" . $expense_id);
    } else {
        header("Location: expenses_list.php?saved=1&category=" . $category_id);
    }
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Error saving expense: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
?>
