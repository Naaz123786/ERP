<?php
session_start();
require_once 'db.php';

// 1. Security Checks
if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: sales_list.php");
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$user_id = (int)$_SESSION['user_id'];
$sale_id = !empty($_POST['sale_id']) ? (int)$_POST['sale_id'] : null;

$formAction = $_POST['action'] ?? 'save';

$sourceEstimateId = 0;
if (!empty($_POST['converted_from_estimate_id'])) {
    $sourceEstimateId = (int)$_POST['converted_from_estimate_id'];
} elseif (!empty($_POST['from_estimate'])) {
    $sourceEstimateId = (int)$_POST['from_estimate'];
} elseif (!empty($_POST['estimate_id'])) {
    $sourceEstimateId = (int)$_POST['estimate_id'];
}

$sourceProductionId = 0;
if (!empty($_POST['converted_from_production_id'])) {
    $sourceProductionId = (int)$_POST['converted_from_production_id'];
} elseif (!empty($_POST['from_production'])) {
    $sourceProductionId = (int)$_POST['from_production'];
} elseif (!empty($_POST['production_id'])) {
    $sourceProductionId = (int)$_POST['production_id'];
}

$sourceOrderId = 0;
if (!empty($_POST['converted_from_order_id'])) {
    $sourceOrderId = (int)$_POST['converted_from_order_id'];
} elseif (!empty($_POST['from_order'])) {
    $sourceOrderId = (int)$_POST['from_order'];
}

$sourceProformaId = 0;
if (!empty($_POST['converted_from_proforma_id'])) {
    $sourceProformaId = (int)$_POST['converted_from_proforma_id'];
} elseif (!empty($_POST['from_proforma'])) {
    $sourceProformaId = (int)$_POST['from_proforma'];
} elseif (!empty($_POST['proforma_id'])) {
    $sourceProformaId = (int)$_POST['proforma_id'];
}

try {
    $pdo->exec("ALTER TABLE sale_items ADD COLUMN tax_rate VARCHAR(50) DEFAULT 'NONE'");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE sale_items ADD COLUMN hsn_code VARCHAR(20) DEFAULT NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE sale_items ADD COLUMN discount_percent DECIMAL(10,2) DEFAULT 0");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE sale_items ADD COLUMN price_tax_type VARCHAR(50) DEFAULT 'Without Tax'");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE sales ADD COLUMN warranty_years DECIMAL(4,2) DEFAULT 0");
} catch (Exception $e) {}
try {
    // ADD COLUMN above only runs successfully the first time a column
    // is created — if warranty_years already existed as a whole-number
    // TINYINT from before decimal (0.5 year / 6 month) support was
    // added, that ADD COLUMN call fails silently (column already
    // exists) and the column is NEVER actually widened. Every save
    // since then has been silently rounding fractional durations —
    // "6 months" (0.5) becoming "1 year" — because MySQL stores
    // whatever value comes in truncated/rounded to fit a TINYINT.
    // MODIFY COLUMN fixes the type regardless of whether ADD COLUMN
    // above ran or was a no-op.
    $pdo->exec("ALTER TABLE sales MODIFY COLUMN warranty_years DECIMAL(4,2) DEFAULT 0");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE sales ADD COLUMN guarantee_years DECIMAL(4,2) DEFAULT 0");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE sales MODIFY COLUMN guarantee_years DECIMAL(4,2) DEFAULT 0");
} catch (Exception $e) {}

// 2. Fetch Parent Invoice Data
$party_id = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;
$party_phone = trim($_POST['phone_no'] ?? ''); 

try {
    $pdo->beginTransaction();

    if (empty($party_id) && !empty($_POST['party_name'])) {
        $typedName = trim($_POST['party_name']);
        
        $stmtCheck = $pdo->prepare("SELECT id FROM parties WHERE LOWER(party_name) = LOWER(?) AND company_id = ?");
        $stmtCheck->execute([$typedName, $company_id]);
        $existingId = $stmtCheck->fetchColumn();
        
        if ($existingId) {
            $party_id = $existingId;
        } else {
            $stmtNew = $pdo->prepare("INSERT INTO parties (company_id, party_name, phone_number, opening_balance) VALUES (?, ?, ?, 0)");
            $stmtNew->execute([$company_id, $typedName, $party_phone]);
            $party_id = $pdo->lastInsertId();
        }
    }

    if (empty($party_phone) && $party_id) {
        $phoneStmt = $pdo->prepare("SELECT phone_number FROM parties WHERE id = ? AND company_id = ?");
        $phoneStmt->execute([$party_id, $company_id]);
        $party_phone = $phoneStmt->fetchColumn() ?: '';
    }

    $invoice_number = trim($_POST['invoice_number'] ?? '');
    $invoice_date = !empty($_POST['invoice_date']) ? $_POST['invoice_date'] : date('Y-m-d');
    $payment_type = trim($_POST['invoice_mode'] ?? ($_POST['payment_type'] ?? 'credit')); 

    // 3. Financials & Backend Math Safety Net
    $total_amount = (float)($_POST['total_amount'] ?? ($_POST['final_total'] ?? 0));
    $tax_total = (float)($_POST['tax_total'] ?? 0);
    $discount_total = (float)($_POST['discount_total'] ?? 0);
    $round_off = (float)($_POST['round_off'] ?? 0);

    // Line items
    $itemIds = $_POST['item_id'] ?? [];
    $rawItemNames = $_POST['item_name'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $units = $_POST['unit'] ?? [];
    $rates = !empty($_POST['price_per_unit']) ? $_POST['price_per_unit'] : ($_POST['rate'] ?? []);
    $priceTaxTypes = $_POST['price_tax_type'] ?? [];
    $itemDiscounts = $_POST['discount_percent'] ?? [];
    $itemTaxRates = $_POST['tax_rate'] ?? [];
    $invoiceWarrantyYears = round((float)($_POST['warranty_years'] ?? 0), 2);
    $invoiceGuaranteeYears = round((float)($_POST['guarantee_years'] ?? 0), 2);

    $calculated_subtotal = 0;
    for ($i = 0; $i < count($qtys); $i++) {
        $nameIndex = (count($rawItemNames) === count($qtys) * 2) ? ($i * 2) : $i;
        $itemName = trim($rawItemNames[$nameIndex] ?? '');
        
        if (empty($itemName)) continue;
        $q = (float)($qtys[$i] ?? 0);
        $r = (float)($rates[$i] ?? 0);
        $calculated_subtotal += ($q * $r);
    }

    if ($total_amount <= 0 && $calculated_subtotal > 0) {
        $total_amount = $calculated_subtotal + $tax_total - $discount_total + $round_off;
    }

    $paid_amount = isset($_POST['paid_amount']) ? (float)$_POST['paid_amount'] : 0;
    if (strtolower($payment_type) === 'credit') {
        $paid_amount = 0; 
    }
    if ($paid_amount > $total_amount) {
        $paid_amount = $total_amount; 
    }

    $billing_name = trim($_POST['billing_name'] ?? '');
    $billing_address = trim($_POST['billing_address'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $terms_conditions = trim($_POST['terms_conditions'] ?? '');
    $state_of_supply = trim($_POST['state_of_supply'] ?? '');

    // 🚀 NEW: Capture E-Invoice & E-Way Bill Data from the frontend
    $irn = $_POST['irn'] ?? null;
    $eway_bill_no = $_POST['eway_bill_no'] ?? null;
    $signed_qr_code = $_POST['signed_qr_code'] ?? null;
    $ack_no = $_POST['ack_no'] ?? null;
    $ack_date = $_POST['ack_date'] ?? null;
    $e_invoice_status = !empty($irn) ? 'Generated' : 'Pending';

    // 4. Handle Image & Document Uploads
    $image_path = null;
    if (isset($_FILES['invoice_image']) && $_FILES['invoice_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/sales/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['invoice_image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
            $safeName = 'sale_img_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['invoice_image']['tmp_name'], $uploadDir . $safeName)) {
                $image_path = $uploadDir . $safeName;
            }
        }
    }

    $document_path = null;
    if (isset($_FILES['invoice_document']) && $_FILES['invoice_document']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/sales/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $ext = strtolower(pathinfo($_FILES['invoice_document']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['pdf','doc','docx','xls','xlsx','jpg','png'])) {
            $safeName = 'sale_doc_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
            if (move_uploaded_file($_FILES['invoice_document']['tmp_name'], $uploadDir . $safeName)) {
                $document_path = $uploadDir . $safeName;
            }
        }
    }

    // 5. Save or Update Parent Record
    if ($sale_id) {
        if ($image_path === null) {
            $stmt = $pdo->prepare("SELECT image_path FROM sales WHERE id = ?");
            $stmt->execute([$sale_id]);
            $image_path = $stmt->fetchColumn();
        }
        if ($document_path === null) {
            $stmt = $pdo->prepare("SELECT document_path FROM sales WHERE id = ?");
            $stmt->execute([$sale_id]);
            $document_path = $stmt->fetchColumn();
        }

        try {
            // 🚀 UPDATED: Saving E-Invoice data correctly using your columns
            $stmt = $pdo->prepare("UPDATE sales SET
                party_id=?, invoice_number=?, invoice_date=?, payment_type=?, total_amount=?, paid_amount=?, discount_total=?, tax_total=?, round_off=?, phone_no=?, image_path=?, document_path=?, billing_name=?, billing_address=?, description=?, terms_conditions=?, state_of_supply=?,
                irn=?, eway_bill_no=?, signed_qr_code=?, ack_no=?, ack_date=?, e_invoice_status=?, warranty_years=?, guarantee_years=?
                WHERE id=? AND company_id=?");
            $stmt->execute([
                $party_id, $invoice_number, $invoice_date, $payment_type, $total_amount, $paid_amount, $discount_total, $tax_total, $round_off, $party_phone, $image_path, $document_path, $billing_name, $billing_address, $description, $terms_conditions, $state_of_supply,
                $irn, $eway_bill_no, $signed_qr_code, $ack_no, $ack_date, $e_invoice_status, $invoiceWarrantyYears, $invoiceGuaranteeYears,
                $sale_id, $company_id
            ]);
        } catch (PDOException $ex) {
            $stmt = $pdo->prepare("UPDATE sales SET
                party_id=?, invoice_number=?, invoice_date=?, payment_type=?, total_amount=?, paid_amount=?, discount_total=?, tax_total=?, round_off=?, phone_no=?, image_path=?
                WHERE id=? AND company_id=?");
            $stmt->execute([
                $party_id, $invoice_number, $invoice_date, $payment_type, $total_amount, $paid_amount, $discount_total, $tax_total, $round_off, $party_phone, $image_path,
                $sale_id, $company_id
            ]);
        }
        
        $pdo->prepare("DELETE FROM sale_items WHERE sale_id = ?")->execute([$sale_id]);
    } else {
        try {
            // 🚀 UPDATED: Inserting E-Invoice data correctly using your columns
            $stmt = $pdo->prepare("INSERT INTO sales
                (user_id, company_id, party_id, invoice_number, invoice_date, payment_type, total_amount, paid_amount, discount_total, tax_total, round_off, phone_no, image_path, document_path, billing_name, billing_address, description, terms_conditions, state_of_supply, irn, eway_bill_no, signed_qr_code, ack_no, ack_date, e_invoice_status, warranty_years, guarantee_years)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id, $company_id, $party_id, $invoice_number, $invoice_date, $payment_type, $total_amount, $paid_amount, $discount_total, $tax_total, $round_off, $party_phone, $image_path, $document_path, $billing_name, $billing_address, $description, $terms_conditions, $state_of_supply, $irn, $eway_bill_no, $signed_qr_code, $ack_no, $ack_date, $e_invoice_status, $invoiceWarrantyYears, $invoiceGuaranteeYears
            ]);
        } catch (PDOException $ex) {
            $stmt = $pdo->prepare("INSERT INTO sales
                (user_id, company_id, party_id, invoice_number, invoice_date, payment_type, total_amount, paid_amount, discount_total, tax_total, round_off, phone_no, image_path)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $user_id, $company_id, $party_id, $invoice_number, $invoice_date, $payment_type, $total_amount, $paid_amount, $discount_total, $tax_total, $round_off, $party_phone, $image_path
            ]);
        }
        $sale_id = $pdo->lastInsertId();
    }

    // 6. Insert Sale Items with ALL Tax & Discount Meta
    for ($i = 0; $i < count($qtys); $i++) {
        $nameIndex = (count($rawItemNames) === count($qtys) * 2) ? ($i * 2) : $i;
        $itemName = trim($rawItemNames[$nameIndex] ?? '');
        
        if (empty($itemName)) continue;
        
        $qty = (float)($qtys[$i] ?? 0);
        $rate = (float)($rates[$i] ?? 0);
        $unit = trim($units[$i] ?? 'NONE');
        $priceTaxType = trim($priceTaxTypes[$i] ?? 'Without Tax');
        $iDiscPct = (float)($itemDiscounts[$i] ?? 0);
        
        $taxRateStr = trim($itemTaxRates[$i] ?? 'NONE');
        $iTaxPct = 0;
        if (preg_match('/([\d.]+)%/', $taxRateStr, $matches)) {
            $iTaxPct = (float)$matches[1];
        }

        $gross = $qty * $rate;
        $discAmt = $gross * ($iDiscPct / 100);
        $afterDisc = $gross - $discAmt;
        
        if ($priceTaxType === 'With Tax') {
            $baseAmount = $afterDisc / (1 + ($iTaxPct / 100));
            $taxAmt = $afterDisc - $baseAmount;
            $row_amount = $afterDisc;
        } else {
            $taxAmt = $afterDisc * ($iTaxPct / 100);
            $row_amount = $afterDisc + $taxAmt;
        }

        $itemIdVal = !empty($itemIds[$i]) ? (int)$itemIds[$i] : null;
        $itemHsn = '';

        if (empty($itemIdVal)) {
            $chk = $pdo->prepare("SELECT id, hsn_code FROM items WHERE company_id = ? AND LOWER(item_name) = LOWER(?)");
            $chk->execute([$company_id, $itemName]);
            $existingItemRow = $chk->fetch(PDO::FETCH_ASSOC);

            if ($existingItemRow) {
                $itemIdVal = $existingItemRow['id'];
                $itemHsn = $existingItemRow['hsn_code'] ?? '';
            } else {
                $cStmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE company_id = ?");
                $cStmt->execute([$company_id]);
                $nextCode = 'ITM' . str_pad($cStmt->fetchColumn() + 1, 4, '0', STR_PAD_LEFT);

                $insItem = $pdo->prepare("INSERT INTO items (company_id, item_name, item_code, item_type, unit, sale_price, tax_rate) VALUES (?, ?, ?, 'product', ?, ?, ?)");
                $insItem->execute([$company_id, $itemName, $nextCode, $unit, $rate, $taxRateStr]);
                $itemIdVal = $pdo->lastInsertId();
            }
        } else {
            $hsnLookup = $pdo->prepare("SELECT hsn_code FROM items WHERE id = ? AND company_id = ?");
            $hsnLookup->execute([$itemIdVal, $company_id]);
            $itemHsn = $hsnLookup->fetchColumn() ?: '';
        }

        try {
            $itemStmt = $pdo->prepare("INSERT INTO sale_items
                (sale_id, item_id, item_name, qty, unit, price_per_unit, discount_percent, discount_amount, tax_rate, tax_amount, price_tax_type, row_amount, hsn_code)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $itemStmt->execute([
                $sale_id, $itemIdVal, $itemName, $qty, $unit, $rate, $iDiscPct, $discAmt, $taxRateStr, $taxAmt, $priceTaxType, $row_amount, $itemHsn
            ]);
        } catch (PDOException $e) {
            $fallbackStmt = $pdo->prepare("INSERT INTO sale_items
                (sale_id, item_id, item_name, qty, unit, price_per_unit, discount_amount, tax_amount, row_amount)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $fallbackStmt->execute([
                $sale_id, $itemIdVal, $itemName, $qty, $unit, $rate, $discAmt, $taxAmt, $row_amount
            ]);
        }
    }

    if ($sourceEstimateId > 0) {
        try {
            $estUpdateStmt = $pdo->prepare("UPDATE estimates SET status = 'converted' WHERE id = ? AND company_id = ?");
            $estUpdateStmt->execute([$sourceEstimateId, $company_id]);
        } catch (PDOException $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] Failed to mark estimate ' . $sourceEstimateId . ' as converted: ' . $e->getMessage());
        }
    }

    if ($sourceProductionId > 0) {
        try {
            $prodUpdateStmt = $pdo->prepare("UPDATE production_entries SET status = 'converted' WHERE id = ? AND company_id = ?");
            $prodUpdateStmt->execute([$sourceProductionId, $company_id]);
        } catch (PDOException $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] Failed to mark production entry ' . $sourceProductionId . ' as converted: ' . $e->getMessage());
        }
    }

    if ($sourceOrderId > 0) {
        try {
            $orderUpdateStmt = $pdo->prepare("UPDATE sale_orders SET status = 'converted' WHERE id = ? AND company_id = ?");
            $orderUpdateStmt->execute([$sourceOrderId, $company_id]);
        } catch (PDOException $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] Failed to mark sale order ' . $sourceOrderId . ' as converted: ' . $e->getMessage());
        }
    }

    if ($sourceProformaId > 0) {
        try {
            $proUpdateStmt = $pdo->prepare("UPDATE proformas SET status = 'converted' WHERE id = ? AND company_id = ?");
            $proUpdateStmt->execute([$sourceProformaId, $company_id]);
        } catch (PDOException $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] Failed to mark proforma ' . $sourceProformaId . ' as converted: ' . $e->getMessage());
        }
    }

    $pdo->commit();

    // 6. Record SHA-256 Cryptographic Block into Audit Chain
    try {
        require_once __DIR__ . '/crypto_audit_ledger.php';
        $ledger = new CryptoAuditLedger($pdo, $company_id);
        $ledger->recordTransaction('SALE_INVOICE', $sale_id, $invoice_number, $invoice_date, $total_amount);
    } catch (Exception $e) {
        error_log("Crypto Audit Error: " . $e->getMessage());
    }

    // 7. Redirect
    if ($formAction === 'print') {
        header("Location: invoice_print.php?id=" . $sale_id);
        exit();
    }

    if ($formAction === 'save_new') {
        // Explicit "save & start a new blank invoice" action
        header("Location: sale_invoice_new.php?saved=1");
        exit();
    }

    // Default save: go back to this invoice (not a blank form) so the page
    // has the sale id it needs to offer "Send Invoice on WhatsApp".
    header("Location: sale_invoice_new.php?id=" . $sale_id . "&saved=1");
    exit();

} catch (PDOException $e) {
    $pdo->rollBack();
    die("<div style='padding:24px; background:#fee2e2; color:#dc2626; border:2px solid #f8f7f1;'>Error: " . $e->getMessage() . "</div>");
}
?>