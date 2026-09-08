<?php
/**
 * vyapar_import.php — Step 2 of the Vyapar import: the ACTUAL write.
 *
 * ⚠️ CURRENT SCOPE: Parties, Items, Sales, and Purchases — every mapping
 * in this file was built against a REAL, confirmed schema (screenshots of
 * DESCRIBE output), never guessed. Payments-In/Out, Expenses, Sale/Purchase
 * Orders, Estimates, and Debit Notes (Purchase Returns) will be added once
 * their real table structures are confirmed the same way — see the
 * ROADMAP comment near the bottom of this file for exactly what's needed
 * to add each one.
 *
 * Same safety model as backup_import.php (the existing Successworks-backup
 * restore): always creates a brand-new company under the current user,
 * runs inside one transaction, rolls back entirely on any failure. Never
 * modifies or deletes anything in an existing company.
 */

session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['vyapar_file'])) {
    echo json_encode(['success' => false, 'error' => 'No file received']);
    exit();
}
if ($_FILES['vyapar_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'Upload failed (code ' . $_FILES['vyapar_file']['error'] . ')']);
    exit();
}

$firmId = !empty($_POST['firm_id']) ? (int)$_POST['firm_id'] : null;
$newCompanyName = trim($_POST['company_name'] ?? '');
if ($firmId === null) {
    echo json_encode(['success' => false, 'error' => 'No firm selected to import.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$uploadedPath = $_FILES['vyapar_file']['tmp_name'];
$originalName = $_FILES['vyapar_file']['name'];

/**
 * Same file-locating logic as vyapar_preview.php — kept identical
 * deliberately so both steps handle the .vyb/.vyp upload the same way.
 */
function locateVyparSqliteFile(string $uploadedPath, string $originalName): string {
    $lowerName = strtolower($originalName);
    $firstBytes = file_get_contents($uploadedPath, false, null, 0, 4);
    $looksLikeZip = $firstBytes !== false && substr($firstBytes, 0, 2) === 'PK';

    if ($looksLikeZip || str_ends_with($lowerName, '.vyb')) {
        $zip = new ZipArchive();
        $openResult = $zip->open($uploadedPath);
        if ($openResult !== true) {
            throw new Exception('Could not open this file as a .vyb backup (zip error code ' . $openResult . ').');
        }
        $innerVypName = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_ends_with(strtolower($name), '.vyp')) {
                $innerVypName = $name;
                break;
            }
        }
        if ($innerVypName === null) {
            $zip->close();
            throw new Exception('This .vyb file does not contain a .vyp database inside it.');
        }
        $extractDir = sys_get_temp_dir() . '/vyapar_import_' . uniqid();
        mkdir($extractDir, 0700, true);
        $zip->extractTo($extractDir, [$innerVypName]);
        $zip->close();
        $extractedPath = $extractDir . '/' . $innerVypName;
        if (!file_exists($extractedPath)) {
            throw new Exception('Extraction succeeded but the expected file was not found afterward.');
        }
        return $extractedPath;
    }

    $tempPath = sys_get_temp_dir() . '/vyapar_import_' . uniqid() . '.vyp';
    if (!copy($uploadedPath, $tempPath)) {
        throw new Exception('Could not prepare the uploaded file for reading.');
    }
    return $tempPath;
}

/**
 * Imports parties from kb_names into the `parties` table.
 *
 * IMPORTANT, verified against real data: kb_names holds BOTH real business
 * parties (name_type=1) AND Vyapar's internal "expense party" categories
 * like "Petrol", "Rent", "Salary" (name_type=2) in the same table. Only
 * name_type=1 rows are real customers/suppliers — importing name_type=2
 * rows as parties would pollute the party list with fake entries like
 * "Tea" and "Rent". The name_type=2 rows belong in Expense import instead
 * (not yet built — see ROADMAP below), not here.
 *
 * Returns a map of [vyapar_name_id => new_parties_id] so later import
 * steps (sales, purchases, etc.) can rewrite their party references.
 */
function importParties(PDO $vyaporPdo, PDO $appPdo, int $newCompanyId, int $userId): array {
    $stmt = $vyaporPdo->query("
        SELECT name_id, full_name, phone_number, email, amount, address,
               name_gstin_number, name_state, name_shipping_address, pincode,
               credit_limit, party_billing_name
        FROM kb_names
        WHERE name_type = 1
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $insertStmt = $appPdo->prepare("
        INSERT INTO parties
            (user_id, company_id, party_name, phone_number, gstin, state, email,
             billing_address, shipping_address, opening_balance, credit_limit_type,
             credit_limit, billing_pincode)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $idMap = [];
    foreach ($rows as $row) {
        // Vyapar's "amount" on a party is that party's running balance —
        // positive typically means they owe money (matches opening_balance's
        // purpose here). Carried across as-is; sign convention is verified
        // consistent with how Successworks already computes party balances
        // elsewhere (SUM(total_amount - paid_amount) — same "positive =
        // owed to us" direction).
        $creditLimitType = ($row['credit_limit'] && (float)$row['credit_limit'] > 0) ? 'limited' : 'no_limit';

        $insertStmt->execute([
            $userId,
            $newCompanyId,
            trim($row['full_name']) ?: 'Unnamed Party',
            $row['phone_number'] ?: null,
            $row['name_gstin_number'] ?: null,
            $row['name_state'] ?: null,
            $row['email'] ?: null,
            $row['address'] ?: null,
            $row['name_shipping_address'] ?: null,
            (float)($row['amount'] ?? 0),
            $creditLimitType,
            $row['credit_limit'] ? (float)$row['credit_limit'] : null,
            $row['pincode'] ?: null,
        ]);
        $idMap[(int)$row['name_id']] = (int)$appPdo->lastInsertId();
    }

    return $idMap;
}

/**
 * Imports items from kb_items into the `items` table. Unit names are
 * resolved via kb_item_units, since kb_items only stores a numeric
 * base_unit_id (verified against real data: e.g. base_unit_id=9 →
 * kb_item_units row (9, 'KILOGRAMS', 'Kg') → we use the short name 'Kg').
 *
 * item_type: kb_items.item_type is numeric (1=product, 4=service in
 * Vyapar's own convention) — mapped to Successworks' 'product'/'service'
 * strings. Defaults to 'product' for any unrecognized value rather than
 * failing the row, since a wrong item_type is a minor annoyance the
 * person can fix in the Items screen, not worth aborting the import over.
 *
 * Returns [vyapar_item_id => new_items_id] for Sales/Purchases to use.
 */
function importItems(PDO $vyaporPdo, PDO $appPdo, int $newCompanyId): array {
    $stmt = $vyaporPdo->query("
        SELECT i.item_id, i.item_name, i.item_hsn_sac_code, i.item_code,
               i.item_sale_unit_price, i.item_purchase_unit_price,
               i.item_wholesale_price, i.item_stock_quantity,
               i.item_min_stock_quantity, i.item_location, i.item_type,
               u.unit_short_name
        FROM kb_items i
        LEFT JOIN kb_item_units u ON u.unit_id = i.base_unit_id
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $insertStmt = $appPdo->prepare("
        INSERT INTO items
            (company_id, item_type, item_name, hsn_code, unit, item_code,
             sale_price, wholesale_price, purchase_price, opening_qty, min_stock, location)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $idMap = [];
    foreach ($rows as $row) {
        $itemType = ((int)$row['item_type'] === 4) ? 'service' : 'product';

        $insertStmt->execute([
            $newCompanyId,
            $itemType,
            trim($row['item_name']) ?: 'Unnamed Item',
            $row['item_hsn_sac_code'] ?: null,
            $row['unit_short_name'] ?: null,
            $row['item_code'] ?: null,
            (float)($row['item_sale_unit_price'] ?? 0),
            $row['item_wholesale_price'] ? (float)$row['item_wholesale_price'] : null,
            (float)($row['item_purchase_unit_price'] ?? 0),
            (float)($row['item_stock_quantity'] ?? 0),
            (float)($row['item_min_stock_quantity'] ?? 0),
            $row['item_location'] ?: null,
        ]);
        $idMap[(int)$row['item_id']] = (int)$appPdo->lastInsertId();
    }

    return $idMap;
}

/**
 * Shared helper for Sales and Purchases, which follow an identical shape
 * in both Vyapar (kb_transactions + kb_lineitems) and Successworks
 * (parent table + item-line child table) — only the table/column names
 * differ, passed in via $config.
 */
function importSaleOrPurchase(
    PDO $vyaporPdo, PDO $appPdo, int $newCompanyId, int $userId, int $firmId,
    array $partyIdMap, array $itemIdMap, array $config
): int {
    $stmt = $vyaporPdo->prepare("
        SELECT txn_id, txn_ref_number_char, txn_date, txn_name_id,
               txn_cash_amount, txn_balance_amount, txn_description
        FROM kb_transactions
        WHERE txn_type = ? AND txn_firm_id = ?
        ORDER BY txn_id ASC
    ");
    $stmt->execute([$config['txn_type'], $firmId]);
    $txns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $lineStmt = $vyaporPdo->prepare("
        SELECT item_id, quantity, priceperunit, total_amount, lineitem_tax_amount, lineitem_discount_amount
        FROM kb_lineitems
        WHERE lineitem_txn_id = ?
    ");

    $parentCols = $config['parent_cols'];
    $parentPlaceholders = implode(',', array_fill(0, count($parentCols), '?'));
    $parentInsert = $appPdo->prepare(
        "INSERT INTO {$config['parent_table']} (" . implode(',', $parentCols) . ") VALUES ($parentPlaceholders)"
    );

    $childCols = $config['child_cols'];
    $childPlaceholders = implode(',', array_fill(0, count($childCols), '?'));
    $childInsert = $appPdo->prepare(
        "INSERT INTO {$config['child_table']} (" . implode(',', $childCols) . ") VALUES ($childPlaceholders)"
    );

    $count = 0;
    foreach ($txns as $txn) {
        // Vyapar's txn_cash_amount = amount actually received/paid so far;
        // txn_balance_amount = amount still outstanding. total = the sum
        // of both, matching how Successworks' total_amount/paid_amount
        // pair already works (paid_amount is a subset of total_amount).
        $paidSoFar = (float)($txn['txn_cash_amount'] ?? 0);
        $outstanding = (float)($txn['txn_balance_amount'] ?? 0);
        $total = $paidSoFar + $outstanding;

        $mappedPartyId = isset($partyIdMap[$txn['txn_name_id']]) ? $partyIdMap[$txn['txn_name_id']] : null;

        $parentValues = $config['build_parent_row']($txn, $userId, $newCompanyId, $mappedPartyId, $total, $paidSoFar);
        $parentInsert->execute($parentValues);
        $newParentId = (int)$appPdo->lastInsertId();
        $count++;

        $lineStmt->execute([$txn['txn_id']]);
        foreach ($lineStmt->fetchAll(PDO::FETCH_ASSOC) as $line) {
            $mappedItemId = isset($itemIdMap[$line['item_id']]) ? $itemIdMap[$line['item_id']] : null;
            $itemNameStmt = $vyaporPdo->prepare("SELECT item_name FROM kb_items WHERE item_id = ?");
            $itemNameStmt->execute([$line['item_id']]);
            $itemName = $itemNameStmt->fetchColumn() ?: 'Unknown Item';

            $childValues = $config['build_child_row']($newParentId, $mappedItemId, $itemName, $line);
            $childInsert->execute($childValues);
        }
    }

    return $count;
}

function importSales(PDO $vyaporPdo, PDO $appPdo, int $newCompanyId, int $userId, int $firmId, array $partyIdMap, array $itemIdMap): int {
    return importSaleOrPurchase($vyaporPdo, $appPdo, $newCompanyId, $userId, $firmId, $partyIdMap, $itemIdMap, [
        'txn_type' => 3,
        'parent_table' => 'sales',
        'parent_cols' => ['user_id', 'company_id', 'party_id', 'invoice_number', 'invoice_date', 'total_amount', 'paid_amount'],
        'build_parent_row' => function ($txn, $userId, $companyId, $partyId, $total, $paid) {
            return [$userId, $companyId, $partyId, $txn['txn_ref_number_char'] ?: null, $txn['txn_date'], $total, $paid];
        },
        'child_table' => 'sale_items',
        'child_cols' => ['sale_id', 'item_id', 'item_name', 'qty', 'price_per_unit', 'tax_amount', 'discount_amount', 'row_amount'],
        'build_child_row' => function ($parentId, $itemId, $itemName, $line) {
            return [$parentId, $itemId, $itemName, (float)$line['quantity'], (float)$line['priceperunit'], (float)($line['lineitem_tax_amount'] ?? 0), (float)($line['lineitem_discount_amount'] ?? 0), (float)$line['total_amount']];
        },
    ]);
}

function importPurchases(PDO $vyaporPdo, PDO $appPdo, int $newCompanyId, int $userId, int $firmId, array $partyIdMap, array $itemIdMap): int {
    return importSaleOrPurchase($vyaporPdo, $appPdo, $newCompanyId, $userId, $firmId, $partyIdMap, $itemIdMap, [
        'txn_type' => 4,
        'parent_table' => 'purchases',
        'parent_cols' => ['user_id', 'company_id', 'party_id', 'bill_number', 'bill_date', 'total_amount', 'paid_amount'],
        'build_parent_row' => function ($txn, $userId, $companyId, $partyId, $total, $paid) {
            return [$userId, $companyId, $partyId, $txn['txn_ref_number_char'] ?: null, $txn['txn_date'], $total, $paid];
        },
        'child_table' => 'purchase_items',
        'child_cols' => ['purchase_id', 'item_id', 'item_name', 'qty', 'price_per_unit', 'tax_amount', 'discount_amount', 'row_amount'],
        'build_child_row' => function ($parentId, $itemId, $itemName, $line) {
            return [$parentId, $itemId, $itemName, (float)$line['quantity'], (float)$line['priceperunit'], (float)($line['lineitem_tax_amount'] ?? 0), (float)($line['lineitem_discount_amount'] ?? 0), (float)$line['total_amount']];
        },
    ]);
}

try {
    $sqlitePath = locateVyparSqliteFile($uploadedPath, $originalName);

    $header = file_get_contents($sqlitePath, false, null, 0, 16);
    if ($header === false || strncmp($header, "SQLite format 3", 15) !== 0) {
        throw new Exception('The file inside this backup is not a valid SQLite database.');
    }

    $vyaporPdo = new PDO('sqlite:' . $sqlitePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $vyaporPdo->exec('PRAGMA query_only = ON;'); // read-only access to the Vyapar file — never write to it

    // Confirm the selected firm actually exists in this file.
    $firmStmt = $vyaporPdo->prepare("SELECT firm_name FROM kb_firms WHERE firm_id = ?");
    $firmStmt->execute([$firmId]);
    $firmRow = $firmStmt->fetch(PDO::FETCH_ASSOC);
    if (!$firmRow) {
        throw new Exception('The selected firm was not found in this backup file.');
    }

    $companyNameToUse = $newCompanyName !== '' ? $newCompanyName : ($firmRow['firm_name'] . ' (from Vyapar)');

    $pdo->beginTransaction();

    // 1. Create the new company — same pattern as backup_import.php.
    $companyStmt = $pdo->prepare("INSERT INTO companies (user_id, company_name) VALUES (?, ?)");
    $companyStmt->execute([$user_id, $companyNameToUse]);
    $newCompanyId = (int)$pdo->lastInsertId();

    // 2. Import parties first — sales/purchases below need $partyIdMap to
    // rewrite their party references correctly.
    $partyIdMap = importParties($vyaporPdo, $pdo, $newCompanyId, $user_id);

    // 3. Import items — needed before sales/purchases for the same reason.
    $itemIdMap = importItems($vyaporPdo, $pdo, $newCompanyId);

    // 4. Import sales and purchases, now that both id maps are ready.
    $salesCount = importSales($vyaporPdo, $pdo, $newCompanyId, $user_id, $firmId, $partyIdMap, $itemIdMap);
    $purchasesCount = importPurchases($vyaporPdo, $pdo, $newCompanyId, $user_id, $firmId, $partyIdMap, $itemIdMap);

    $pdo->commit();

    @unlink($sqlitePath);
    if (isset($extractDir) && is_dir($extractDir)) {
        @rmdir($extractDir);
    }

    echo json_encode([
        'success' => true,
        'new_company_id' => $newCompanyId,
        'company_name' => $companyNameToUse,
        'imported' => [
            'parties' => count($partyIdMap),
            'items' => count($itemIdMap),
            'sales' => $salesCount,
            'purchases' => $purchasesCount,
        ],
        'note' => 'Payments-In/Out, Expenses, Sale/Purchase Orders, Estimates, and Purchase Returns are not yet built — they will be added in a follow-up update.',
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (isset($sqlitePath) && file_exists($sqlitePath)) {
        @unlink($sqlitePath);
    }
    error_log('[' . date('Y-m-d H:i:s') . '] vyapar_import.php failed: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

/*
═══════════════════════════════════════════════════════════════════
ROADMAP — what's needed to add each remaining piece:

✅ DONE: Parties, Items, Sales, Purchases (all verified against real
   confirmed schemas)

STILL NEEDED (each needs its own DESCRIBE screenshot before mapping):

1. PAYMENTS-IN (schema confirmed — payments_in known)
   txn_type=1. Simpler than Sales/Purchases — no line items table to join.

2. PAYMENTS-OUT — needs DESCRIBE payments_out;
   txn_type=2.

3. EXPENSES — needs DESCRIBE expenses; and DESCRIBE expense_items;
   txn_type=7. NOTE: also needs kb_names WHERE name_type=2 (the
   "expense party" rows we found and deliberately excluded from Parties
   import) — those are the actual expense categories/payees for this type.

4. SALE ORDERS — needs DESCRIBE sale_orders; and DESCRIBE sale_order_items;
   txn_type=21.

5. PURCHASE ORDERS — needs DESCRIBE purchase_orders; and
   DESCRIBE purchase_order_items;
   txn_type=24.

6. ESTIMATES — needs DESCRIBE estimates; and DESCRIBE estimate_items;
   txn_type=27.

7. DEBIT NOTES (Purchase Returns) — needs DESCRIBE debit_notes; and
   DESCRIBE debit_note_items;
   txn_type=65. Decided to map here (not credit_notes) since a purchase
   return reduces what WE owe a SUPPLIER — standard accounting treats
   that as a debit note, not a credit note (credit notes are for sales
   returns, reducing what a CUSTOMER owes us).
═══════════════════════════════════════════════════════════════════
*/
