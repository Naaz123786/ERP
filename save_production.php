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

// Production is a Company User feature only — block direct form submission
// bypass from a Shop User session too, not just the UI.
if (($_SESSION['portal_type'] ?? 'company') !== 'company') {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: production_list.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$production_id = !empty($_POST['production_id']) ? (int)$_POST['production_id'] : null;

$raw_dept_val = trim($_POST['department_id'] ?? '');
$department_id = 0;
$deptItemId = null;
$deptName = '';

if (strpos($raw_dept_val, 'dept_') === 0) {
    $department_id = (int)substr($raw_dept_val, 5);
} elseif (strpos($raw_dept_val, 'item_') === 0) {
    $deptItemId = (int)substr($raw_dept_val, 5);
} else {
    $department_id = (int)$raw_dept_val;
}

$production_no = trim($_POST['production_no'] ?? '');
$production_date = !empty($_POST['production_date']) ? $_POST['production_date'] : date('Y-m-d');
$total_qty = (float)($_POST['total_qty'] ?? 0);
$total_amount = (float)($_POST['total_amount'] ?? 0);
$total_damage_qty = (float)($_POST['total_damage_qty'] ?? 0);
$total_damage_amount = (float)($_POST['total_damage_amount'] ?? 0);
$description = trim($_POST['description'] ?? '') ?: (trim($_POST['description_notes'] ?? ''));
if (empty($description) && !empty($_POST['description'])) {
    $description = trim($_POST['description']);
}
$party_id = !empty($_POST['party_id']) ? (int)$_POST['party_id'] : null;

if (empty($department_id) && empty($deptItemId)) {
    echo "<script>alert('Please select a department or product.'); window.history.back();</script>";
    exit();
}

// ── Self-Heal Database Schema ──
try {
    $pdo->exec("ALTER TABLE production_entries ADD COLUMN discount DECIMAL(14,2) NOT NULL DEFAULT 0");
} catch(Exception $e){}
try {
    $pdo->exec("ALTER TABLE production_entries ADD COLUMN tax_amount DECIMAL(14,2) NOT NULL DEFAULT 0");
} catch(Exception $e){}
try {
    $pdo->exec("ALTER TABLE production_entries ADD COLUMN round_off DECIMAL(14,2) NOT NULL DEFAULT 0");
} catch(Exception $e){}
try {
    $pdo->exec("ALTER TABLE production_entries ADD COLUMN received DECIMAL(14,2) NOT NULL DEFAULT 0");
} catch(Exception $e){}
try {
    $pdo->exec("ALTER TABLE production_entries ADD COLUMN balance DECIMAL(14,2) NOT NULL DEFAULT 0");
} catch(Exception $e){}

try {
    $pdo->exec("ALTER TABLE production_items ADD COLUMN discount DECIMAL(14,2) NOT NULL DEFAULT 0");
} catch(Exception $e){}
try {
    $pdo->exec("ALTER TABLE production_items ADD COLUMN tax_rate VARCHAR(50) DEFAULT 'None'");
} catch(Exception $e){}
try {
    $pdo->exec("ALTER TABLE production_items ADD COLUMN tax_amount DECIMAL(14,2) NOT NULL DEFAULT 0");
} catch(Exception $e){}

// Helper to parse tax percent
function parseTaxPercent($taxStr) {
    if (!$taxStr || $taxStr === 'None' || $taxStr === 'Exempt') return 0;
    if (preg_match('/@([\d.]+)/', $taxStr, $matches)) {
        return (float)$matches[1];
    }
    return 0;
}

// ── Handle Image Upload ──
$image_path = null;
if (isset($_FILES['production_image']) && $_FILES['production_image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/production/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['production_image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
        $safeName = 'prod_img_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['production_image']['tmp_name'], $uploadDir . $safeName)) {
            $image_path = $uploadDir . $safeName;
        }
    }
}

// ── Handle Document Upload ──
$document_path = null;
if (isset($_FILES['production_document']) && $_FILES['production_document']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/production/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $ext = strtolower(pathinfo($_FILES['production_document']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, ['pdf','doc','docx','xls','xlsx'])) {
        $safeName = 'prod_doc_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        if (move_uploaded_file($_FILES['production_document']['tmp_name'], $uploadDir . $safeName)) {
            $document_path = $uploadDir . $safeName;
        }
    }
}

try {
    $pdo->beginTransaction();

    $postDiscount  = (float)($_POST['discount'] ?? 0);
    $postTaxAmount = (float)($_POST['tax_amount'] ?? 0);
    $postRoundOff  = (float)($_POST['round_off'] ?? 0);
    $postReceived  = (float)($_POST['received'] ?? 0);
    $postBalance   = (float)($_POST['balance'] ?? 0);

    if ($production_id) {
        // Preserve existing image/document if no new file uploaded during edit
        if ($image_path === null || $document_path === null) {
            $stmt = $pdo->prepare("SELECT image_path, document_path FROM production_entries WHERE id = ? AND company_id = ?");
            $stmt->execute([$production_id, $company_id]);
            $old = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($old) {
                if ($image_path === null)    $image_path = $old['image_path'];
                if ($document_path === null) $document_path = $old['document_path'];
            }
        }

        $stmt = $pdo->prepare("UPDATE production_entries SET
            department_id=?, party_id=?, production_date=?, total_qty=?, total_amount=?, total_damage_qty=?, total_damage_amount=?,
            description=?, image_path=?, document_path=?, discount=?, tax_amount=?, round_off=?, received=?, balance=?
            WHERE id=? AND company_id=?");
        $stmt->execute([$department_id, $party_id, $production_date, $total_qty, $total_amount, $total_damage_qty, $total_damage_amount,
            $description, $image_path, $document_path, $postDiscount, $postTaxAmount, $postRoundOff, $postReceived, $postBalance, $production_id, $company_id]);

        $pdo->prepare("DELETE FROM production_items WHERE production_id = ?")->execute([$production_id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO production_entries
            (company_id, department_id, party_id, production_no, production_date, total_qty, total_amount, total_damage_qty, total_damage_amount,
             description, image_path, document_path, discount, tax_amount, round_off, received, balance)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$company_id, $department_id, $party_id, $production_no, $production_date, $total_qty, $total_amount, $total_damage_qty, $total_damage_amount,
            $description, $image_path, $document_path, $postDiscount, $postTaxAmount, $postRoundOff, $postReceived, $postBalance]);
        $production_id = $pdo->lastInsertId();
    }

    $itemIds = $_POST['item_id'] ?? [];
    $itemNames = $_POST['item_name'] ?? [];
    $qtys = $_POST['qty'] ?? [];
    $units = $_POST['unit'] ?? [];
    $rates = $_POST['rate'] ?? [];
    $damageQtys = $_POST['damage_qty'] ?? [];
    $rowDiscounts = $_POST['row_discount'] ?? [];
    $rowTaxRates = $_POST['row_tax_rate'] ?? [];

    // ── Detect if this is a Manufacturing Department ──────────────────────────
    $isMfgDept = false;
    if ($department_id > 0) {
        try {
            $deptRow = $pdo->prepare("SELECT department_name, dept_type FROM departments WHERE id = ? AND company_id = ?");
            $deptRow->execute([$department_id, $company_id]);
            $deptRowData = $deptRow->fetch(PDO::FETCH_ASSOC);
            $deptName    = $deptRowData['department_name'] ?? '';
            $isMfgDept   = ($deptRowData['dept_type'] ?? 'regular') === 'manufacturing';
        } catch (Exception $e) {
            // dept_type column may not exist yet on older installs — add it silently
            try { $pdo->exec("ALTER TABLE departments ADD COLUMN dept_type VARCHAR(30) NOT NULL DEFAULT 'regular'"); } catch(Exception $e2) {}
            $deptRow2 = $pdo->prepare("SELECT department_name FROM departments WHERE id = ? AND company_id = ?");
            $deptRow2->execute([$department_id, $company_id]);
            $deptName = (string)$deptRow2->fetchColumn();
        }
    } elseif ($deptItemId > 0) {
        $stmt = $pdo->prepare("SELECT item_name FROM items WHERE id = ? AND company_id = ?");
        $stmt->execute([$deptItemId, $company_id]);
        $deptName = (string)$stmt->fetchColumn();
    }

    // ── For NON-manufacturing depts: resolve/create a matching item (existing behaviour) ──
    if (!$isMfgDept && $department_id > 0 && !empty($deptName)) {
        $stmt = $pdo->prepare("SELECT id FROM items WHERE LOWER(item_name) = LOWER(?) AND company_id = ? LIMIT 1");
        $stmt->execute([$deptName, $company_id]);
        $deptItemId = $stmt->fetchColumn();
        if (!$deptItemId) {
            $stmt = $pdo->prepare("INSERT INTO items (company_id, item_name, item_type, opening_qty) VALUES (?, ?, 'product', 0)");
            $stmt->execute([$company_id, $deptName]);
            $deptItemId = $pdo->lastInsertId();
        }
    }
    // ── For MANUFACTURING depts: NEVER auto-create an item ──
    // (manufacturing departments live only in the departments table with dept_type='manufacturing')

    // Force item list from dept if none posted (only for non-mfg, since mfg deducts from costing)
    if (!$isMfgDept && (empty($itemNames) || empty(array_filter($itemNames))) && !empty($deptName)) {
        $itemIds   = [$deptItemId];
        $itemNames = [$deptName];
    }

    $itemStmt = $pdo->prepare("INSERT INTO production_items
        (production_id, item_id, item_name, qty, unit, rate, amount, damage_qty, damage_amount, discount, tax_rate, tax_amount)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    for ($i = 0; $i < count($itemNames); $i++) {
        if (empty(trim($itemNames[$i]))) continue;

        $qty     = (float)($qtys[$i] ?? 0);
        $rate    = (float)($rates[$i] ?? 0);
        $damageQty = (float)($damageQtys[$i] ?? 0);
        $rowDisc   = (float)($rowDiscounts[$i] ?? 0);
        $rowTaxRateVal = trim($rowTaxRates[$i] ?? 'None');

        $rowValue       = $qty * $rate;
        $rowDiscountAmt = min($rowValue, $rowDisc);
        $taxableValue   = $rowValue - $rowDiscountAmt;
        $rowTaxPct      = parseTaxPercent($rowTaxRateVal);
        $rowTaxVal      = $taxableValue * ($rowTaxPct / 100);
        $amount         = $taxableValue + $rowTaxVal;
        $damageAmount   = $damageQty * $rate;
        $itemIdVal      = !empty($itemIds[$i]) ? (int)$itemIds[$i] : null;

        $itemStmt->execute([
            $production_id, $itemIdVal, trim($itemNames[$i]), $qty, $units[$i] ?? 'PCS',
            $rate, $amount, $damageQty, $damageAmount,
            $rowDiscountAmt, $rowTaxRateVal, $rowTaxVal
        ]);

        // For non-mfg departments: update item stock details if extra fields posted
        if (!$isMfgDept && $itemIdVal) {
            $opening_qty  = isset($_POST['opening_qty'])  && $_POST['opening_qty']  !== '' ? (float)$_POST['opening_qty']  : null;
            $at_price     = isset($_POST['at_price'])     && $_POST['at_price']     !== '' ? (float)$_POST['at_price']     : null;
            $as_of_date   = !empty($_POST['as_of_date'])  ? $_POST['as_of_date']   : null;
            $min_stock    = isset($_POST['min_stock'])    && $_POST['min_stock']    !== '' ? (float)$_POST['min_stock']    : null;
            $location     = isset($_POST['location'])     ? trim($_POST['location']) : null;
            $sale_price   = isset($_POST['sale_price'])   && $_POST['sale_price']   !== '' ? (float)$_POST['sale_price']   : null;
            $sale_price_tax_type = isset($_POST['sale_price_tax_type']) ? trim($_POST['sale_price_tax_type']) : null;
            $discount_on_sale   = isset($_POST['discount_on_sale'])    && $_POST['discount_on_sale'] !== '' ? (float)$_POST['discount_on_sale'] : null;
            $discount_type      = isset($_POST['discount_type'])       ? trim($_POST['discount_type']) : null;
            $wholesale_price    = isset($_POST['wholesale_price'])     && $_POST['wholesale_price'] !== '' ? (float)$_POST['wholesale_price'] : null;

            if ($opening_qty !== null || $at_price !== null || $min_stock !== null || $location !== null || $sale_price !== null) {
                $updateFields = []; $updateParams = [];
                if ($opening_qty  !== null) { $updateFields[] = "opening_qty = ?";          $updateParams[] = $opening_qty; }
                if ($at_price     !== null) { $updateFields[] = "at_price = ?";              $updateParams[] = $at_price; }
                if ($as_of_date   !== null) { $updateFields[] = "as_of_date = ?";            $updateParams[] = $as_of_date; }
                if ($min_stock    !== null) { $updateFields[] = "min_stock = ?";              $updateParams[] = $min_stock; }
                if ($location     !== null) { $updateFields[] = "location = ?";               $updateParams[] = $location; }
                if ($sale_price   !== null) { $updateFields[] = "sale_price = ?";             $updateParams[] = $sale_price; }
                if ($sale_price_tax_type !== null) { $updateFields[] = "sale_price_tax_type = ?"; $updateParams[] = $sale_price_tax_type; }
                if ($discount_on_sale   !== null) { $updateFields[] = "discount_on_sale = ?";     $updateParams[] = $discount_on_sale; }
                if ($discount_type      !== null) { $updateFields[] = "discount_type = ?";         $updateParams[] = $discount_type; }
                if ($wholesale_price    !== null) { $updateFields[] = "wholesale_price = ?";       $updateParams[] = $wholesale_price; }
                if (!empty($updateFields)) {
                    $updateParams[] = $itemIdVal; $updateParams[] = $company_id;
                    $pdo->prepare("UPDATE items SET " . implode(", ", $updateFields) . " WHERE id = ? AND company_id = ?")->execute($updateParams);
                }
            }
        }
    }

    // ── MANUFACTURING DEPT: Deduct raw materials from stock ──────────────────
    // Logic: for each raw material in costing_items for this dept,
    //   deduct_qty = production_qty * costing_row_qty
    //   (where production_qty = total finished goods produced this entry)
    if ($isMfgDept && $department_id > 0 && $total_qty > 0) {
        try {
            // Get the latest costing history for this dept
            // (costing_history.item_id is reused as dept_id for manufacturing depts)
            $chStmt = $pdo->prepare(
                "SELECT ch.id, ch.output_qty FROM costing_history ch
                 WHERE ch.company_id = ? AND ch.item_id = ?
                 ORDER BY ch.id DESC LIMIT 1"
            );
            $chStmt->execute([$company_id, $department_id]);
            $chRow = $chStmt->fetch(PDO::FETCH_ASSOC);

            if ($chRow) {
                $costingHistoryId = $chRow['id'];
                $costingOutputQty = (float)($chRow['output_qty'] ?: 1); // qty this costing was for

                // Get raw materials from costing_items
                $ciStmt = $pdo->prepare(
                    "SELECT item_id, item_name, qty FROM costing_items
                     WHERE costing_history_id = ? AND company_id = ?"
                );
                $ciStmt->execute([$costingHistoryId, $company_id]);
                $rawMaterials = $ciStmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($rawMaterials as $rm) {
                    if (empty($rm['item_id']) || (float)$rm['qty'] <= 0) continue;

                    // deduct_qty = (production_qty / costing_output_qty) * raw_material_qty
                    $deductQty = ($total_qty / $costingOutputQty) * (float)$rm['qty'];
                    if ($deductQty <= 0) continue;

                    // 🚀 BUG FIX: Deduct by reducing opening_qty without the GREATEST(0, ...) block!
                    $pdo->prepare(
                        "UPDATE items SET opening_qty = opening_qty - ?
                         WHERE id = ? AND company_id = ?"
                    )->execute([$deductQty, (int)$rm['item_id'], $company_id]);
                }
            }
        } catch (Exception $e) {
            // Non-fatal: log silently — production entry is already saved
        }
    }

    // ── Handle "Save to Item" ──────────────────────────────────────────────────
    if (!empty($_POST['save_to_item'])) {
        $resolvedItemId = null;

        if ($isMfgDept && $department_id > 0 && !empty($deptName)) {
            // Manufacturing dept: find or create the item in the items table by dept name
            $stmt = $pdo->prepare("SELECT id FROM items WHERE LOWER(item_name) = LOWER(?) AND company_id = ? LIMIT 1");
            $stmt->execute([$deptName, $company_id]);
            $resolvedItemId = $stmt->fetchColumn();
            if (!$resolvedItemId) {
                $stmt = $pdo->prepare("INSERT INTO items (company_id, item_name, item_type, opening_qty) VALUES (?, ?, 'product', 0)");
                $stmt->execute([$company_id, $deptName]);
                $resolvedItemId = (int)$pdo->lastInsertId();
            }
            $resolvedItemId = (int)$resolvedItemId;

            // Link production_items rows (inserted with item_id=NULL) to this item
            $pdo->prepare("UPDATE production_items SET item_id = ? WHERE production_id = ? AND (item_id IS NULL OR item_id = 0)")
                ->execute([$resolvedItemId, $production_id]);

            // Update item pricing / discount / tax details from the posted form
            $sale_price          = isset($_POST['sale_price'])          && $_POST['sale_price']          !== '' ? (float)$_POST['sale_price']          : null;
            $sale_price_tax_type = isset($_POST['sale_price_tax_type'])                                         ? trim($_POST['sale_price_tax_type'])    : null;
            $discount_on_sale    = isset($_POST['discount_on_sale'])    && $_POST['discount_on_sale']    !== '' ? (float)$_POST['discount_on_sale']    : null;
            $discount_type       = isset($_POST['discount_type'])                                               ? trim($_POST['discount_type'])          : null;
            $wholesale_price     = isset($_POST['wholesale_price'])     && $_POST['wholesale_price']     !== '' ? (float)$_POST['wholesale_price']     : null;
            $purchase_price      = $total_amount > 0 ? $total_amount : null;

            $updateFields = []; $updateParams = [];
            if ($sale_price !== null)         { $updateFields[] = 'sale_price = ?';         $updateParams[] = $sale_price; }
            if ($sale_price_tax_type !== null) { $updateFields[] = 'sale_price_tax_type = ?'; $updateParams[] = $sale_price_tax_type; }
            if ($discount_on_sale !== null)    { $updateFields[] = 'discount_on_sale = ?';    $updateParams[] = $discount_on_sale; }
            if ($discount_type !== null)       { $updateFields[] = 'discount_type = ?';       $updateParams[] = $discount_type; }
            if ($wholesale_price !== null)     { $updateFields[] = 'wholesale_price = ?';     $updateParams[] = $wholesale_price; }
            if ($purchase_price !== null)      { $updateFields[] = 'purchase_price = ?';      $updateParams[] = $purchase_price; }
            if (!empty($updateFields)) {
                $updateParams[] = $resolvedItemId;
                $updateParams[] = $company_id;
                $pdo->prepare("UPDATE items SET " . implode(', ', $updateFields) . " WHERE id = ? AND company_id = ?")
                    ->execute($updateParams);
            }
        } else {
            // Non-manufacturing: use the first item_id from the posted rows
            foreach (($itemIds ?? []) as $idVal) {
                if (!empty($idVal)) { $resolvedItemId = (int)$idVal; break; }
            }
        }

        if ($resolvedItemId) {
            $pdo->commit();
            header("Location: items.php?item_id=" . $resolvedItemId);
            exit();
        }
    }


    $pdo->commit();
    header("Location: production_list.php?department_id=" . $department_id . "&saved=1");
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Error saving production entry: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
?>