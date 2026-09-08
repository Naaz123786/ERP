<?php
// ══════════════════════════════════════════════════════════
// BACKUP IMPORT — restores an uploaded backup JSON as a NEW
// company under the current user. Existing companies/data are
// NEVER modified or deleted by this process — this is a purely
// additive restore, by design, to avoid any risk of destructive
// data loss from a bad or partial import.
// ══════════════════════════════════════════════════════════
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['backup_file'])) {
    echo json_encode(['success' => false, 'error' => 'No backup file received']);
    exit();
}

$user_id = $_SESSION['user_id'];

$raw = file_get_contents($_FILES['backup_file']['tmp_name']);
$backup = json_decode($raw, true);

if (!$backup || !isset($backup['meta']['app']) || $backup['meta']['app'] !== 'Successworks' || empty($backup['company'])) {
    echo json_encode(['success' => false, 'error' => 'This file is not a valid Successworks backup.']);
    exit();
}

// Tables that carry company_id directly and have no further child tables.
// ORDER MATTERS: any table referenced by another (departments, employees,
// parties, expense_categories) must appear BEFORE the tables that reference
// it, so its id-remapping is already known when we get there.
$directTables = [
    'departments', 'employees', 'parties', 'expense_categories',
    'categories', 'cash_adjustments', 'loan_accounts', 'payment_types', 'units', 'whatsapp_settings',
    'items', 'attendance', 'salary_payments', 'cheques'
];

// Cross-references FROM a table TO another company-scoped table, beyond the
// standard company_id/user_id — these need their id rewritten to point at
// the freshly-inserted row, exactly like company_id and user_id do.
$crossRefs = [
    'attendance'       => ['employee_id' => 'employees'],
    'cheques'          => ['party_id' => 'parties'],
    'credit_notes'     => ['party_id' => 'parties'],
    'debit_notes'      => ['party_id' => 'parties'],
    'delivery_challans'=> ['party_id' => 'parties'],
    'estimates'        => ['party_id' => 'parties'],
    'expenses'         => ['category_id' => 'expense_categories', 'party_id' => 'parties'],
    'items'            => ['department_id' => 'departments'],
    'payments_in'      => ['party_id' => 'parties'],
    'payments_out'     => ['party_id' => 'parties'],
    'production_entries' => ['department_id' => 'departments'],
    'proformas'        => ['party_id' => 'parties'],
    'purchases'        => ['party_id' => 'parties'],
    'purchase_orders'  => ['party_id' => 'parties', 'converted_purchase_id' => 'purchases'],
    'salary_payments'  => ['employee_id' => 'employees'],
    'sales'            => ['party_id' => 'parties'],
    'sale_orders'      => ['party_id' => 'parties'],
];

$parentChildMap = [
    'credit_notes'      => ['credit_note_items', 'credit_note_id'],
    'debit_notes'       => ['debit_note_items', 'debit_note_id'],
    'delivery_challans' => ['delivery_challan_items', 'challan_id'],
    'estimates'         => ['estimate_items', 'estimate_id'],
    'expenses'          => ['expense_items', 'expense_id'],
    'payments_in'       => ['payment_in_splits', 'payment_in_id'],
    'production_entries'=> ['production_items', 'production_id'],
    'proformas'         => ['proforma_items', 'proforma_id'],
    'purchases'         => ['purchase_items', 'purchase_id'],
    'purchase_orders'   => ['purchase_order_items', 'order_id'],
    'sales'             => ['sale_items', 'sale_id'],
    'sale_orders'       => ['sale_order_items', 'order_id'],
];

// Generic helper: insert a row (assoc array of column => value) into $table,
// returning the new auto-increment id.
function insertRow(PDO $pdo, string $table, array $row): string {
    unset($row['id']);
    $cols = array_keys($row);
    $colList = '`' . implode('`,`', $cols) . '`';
    $placeholders = implode(',', array_fill(0, count($cols), '?'));
    $stmt = $pdo->prepare("INSERT INTO `$table` ($colList) VALUES ($placeholders)");
    $stmt->execute(array_values($row));
    return $pdo->lastInsertId();
}

try {
    $pdo->beginTransaction();

    // 1. Create the new company, always as a fresh row tied to the CURRENT user.
    $companyRow = $backup['company'];
    $companyRow['company_name'] = ($companyRow['company_name'] ?? 'Restored Company') . ' (Restored)';
    $companyRow['user_id'] = $user_id;
    $newCompanyId = insertRow($pdo, 'companies', $companyRow);

    // idMap['items'][old_item_id] = new_item_id, etc — lets us correctly
    // rewrite every foreign key to point at the freshly-inserted rows.
    $idMap = [];

    foreach ($directTables as $t) {
        $idMap[$t] = [];
        foreach (($backup['tables'][$t] ?? []) as $row) {
            $oldId = $row['id'];
            $row['company_id'] = $newCompanyId;
            if (array_key_exists('user_id', $row)) $row['user_id'] = $user_id;

            foreach (($crossRefs[$t] ?? []) as $col => $refTable) {
                if (array_key_exists($col, $row) && $row[$col] !== null) {
                    $row[$col] = $idMap[$refTable][$row[$col]] ?? null;
                }
            }

            $newId = insertRow($pdo, $t, $row);
            $idMap[$t][$oldId] = $newId;
        }
    }

    foreach ($parentChildMap as $parent => $childInfo) {
        [$child, $fk] = $childInfo;
        $idMap[$parent] = [];
        foreach (($backup['tables'][$parent] ?? []) as $row) {
            $oldId = $row['id'];
            $row['company_id'] = $newCompanyId;
            if (array_key_exists('user_id', $row)) $row['user_id'] = $user_id;

            foreach (($crossRefs[$parent] ?? []) as $col => $refTable) {
                if (array_key_exists($col, $row) && $row[$col] !== null) {
                    $row[$col] = $idMap[$refTable][$row[$col]] ?? null;
                }
            }

            $newId = insertRow($pdo, $parent, $row);
            $idMap[$parent][$oldId] = $newId;
        }

        foreach (($backup['tables'][$child] ?? []) as $row) {
            $oldParentId = $row[$fk] ?? null;
            if ($oldParentId === null || !isset($idMap[$parent][$oldParentId])) {
                continue; // defensively skip any orphaned row rather than fail the whole restore
            }
            $row[$fk] = $idMap[$parent][$oldParentId];

            // Rewrite item_id references to point at the newly-inserted items,
            // if this child row references one (most item-line tables do).
            if (array_key_exists('item_id', $row) && $row['item_id'] !== null) {
                $row['item_id'] = $idMap['items'][$row['item_id']] ?? null;
            }

            insertRow($pdo, $child, $row);
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'new_company_id' => $newCompanyId, 'company_name' => $companyRow['company_name']]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => 'Restore failed: ' . $e->getMessage()]);
}
?>
