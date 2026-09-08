<?php
/**
 * delete_record.php — Central AJAX delete handler
 * Called by includes/action_menu.php via fetch()
 * Returns JSON: {"success": true} or {"success": false, "error": "..."}
 */
session_start();
require_once 'db.php';

header('Content-Type: application/json');

/* ── Auth check ── */
if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id']) || !isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$id         = (int)($_POST['id'] ?? 0);
$module     = trim($_POST['module'] ?? $_POST['type'] ?? '');
$company_id = (int)$_SESSION['company_id'];
$user_id    = (int)$_SESSION['user_id'];

if ($id <= 0 || empty($module)) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit();
}

/**
 * Map module key → [table, primary-key column, company-ownership column]
 * The ownership check ensures users can only delete their own records.
 */
$moduleMap = [
    'sale'             => ['sales',            'id', 'company_id'],
    'purchase'         => ['purchases',        'id', 'company_id'],
    'estimate'         => ['estimates',        'id', 'company_id'],
    'proforma'         => ['proformas',        'id', 'company_id'],
    'sale_order'       => ['sale_orders',      'id', 'company_id'],
    'purchase_order'   => ['purchase_orders',  'id', 'company_id'],
    'delivery_challan' => ['delivery_challans','id', 'company_id'],
    'credit_note'      => ['credit_notes',     'id', 'company_id'],
    'debit_note'       => ['debit_notes',      'id', 'company_id'],
    'payment_in'       => ['payments_in',      'id', 'company_id'],
    'payment_out'      => ['payments_out',     'id', 'company_id'],
    'expense'          => ['expenses',         'id', 'company_id'],
    'employee'         => ['employees',        'id', 'company_id'],
    'cheque'           => ['cheques',          'id', 'company_id'],
    'loan_account'     => ['loan_accounts',    'id', 'company_id'],
    'department'       => ['departments',      'id', 'company_id'],
    'production'       => ['production_entries','id','company_id'],
    'party'            => ['parties',          'id', 'company_id'],
    'item'             => ['items',            'id', 'company_id'],
    'company'          => ['companies',        'id', 'user_id'], // 🚀 Added Company/Firm deletion support
];

if (!array_key_exists($module, $moduleMap)) {
    echo json_encode(['success' => false, 'error' => 'Unknown module']);
    exit();
}

[$table, $pkCol, $ownerCol] = $moduleMap[$module];

// 🚀 SOFT DELETE — currently scoped to 'estimate' only. Instead of
// removing the row, this marks it deleted_at = NOW() so it disappears
// from the list/dashboard but stays recoverable in the database.
// Self-healing: adds the deleted_at column on first use, same pattern
// used elsewhere in this app rather than a manual migration.
$softDeleteModules = ['estimate'];
$isSoftDelete = in_array($module, $softDeleteModules, true);

if ($isSoftDelete) {
    try {
        $hasCol = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE 'deleted_at'")->fetch();
        if (!$hasCol) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL");
        }
    } catch (Exception $e) {
        // If this fails, fall back to a hard delete below rather than
        // silently doing nothing.
        $isSoftDelete = false;
    }
}

try {
    $pdo->beginTransaction();

    // 🚀 Special ownership validation for companies (owned by user_id, not company_id)
    if ($module === 'company') {
        $check = $pdo->prepare("SELECT id FROM `{$table}` WHERE `{$pkCol}` = ? AND `{$ownerCol}` = ?");
        $check->execute([$id, $user_id]);
        if (!$check->fetch()) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Company not found or access denied']);
            exit();
        }

        $pdo->prepare("DELETE FROM `{$table}` WHERE `{$pkCol}` = ? AND `{$ownerCol}` = ?")->execute([$id, $user_id]);

        // Clear session company if the deleted company was active
        if ($company_id === $id) {
            unset($_SESSION['company_id']);
            unset($_SESSION['company_name']);
        }

    } else {
        /* ── Verify the record belongs to this company before deleting ── */
        $check = $pdo->prepare("SELECT id FROM `{$table}` WHERE `{$pkCol}` = ? AND `{$ownerCol}` = ?");
        $check->execute([$id, $company_id]);
        if (!$check->fetch()) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => 'Record not found or access denied']);
            exit();
        }

        /* ── Delete child rows first (FK cascade would handle it, but be explicit) ── */
        $childMap = [
            'sale'             => ['sale_items',            'sale_id'],
            'purchase'         => ['purchase_items',        'purchase_id'],
            'estimate'         => ['estimate_items',        'estimate_id'],
            'proforma'         => ['proforma_items',        'proforma_id'],
            'sale_order'       => ['sale_order_items',      'order_id'],
            'purchase_order'   => ['purchase_order_items',  'order_id'],
            'delivery_challan' => ['delivery_challan_items','challan_id'],
            'credit_note'      => ['credit_note_items',     'credit_note_id'],
            'debit_note'       => ['debit_note_items',      'debit_note_id'],
            'payment_in'       => ['payment_in_splits',     'payment_in_id'],
            'expense'          => ['expense_items',         'expense_id'],
            'production'       => ['production_items',      'production_id'],
        ];

        if (isset($childMap[$module]) && !$isSoftDelete) {
            [$childTable, $childFk] = $childMap[$module];
            $pdo->prepare("DELETE FROM `{$childTable}` WHERE `{$childFk}` = ?")->execute([$id]);
        }

        /* ── Delete (or soft-delete) the parent record ── */
        if ($isSoftDelete) {
            $pdo->prepare("UPDATE `{$table}` SET deleted_at = NOW() WHERE `{$pkCol}` = ? AND `{$ownerCol}` = ?")->execute([$id, $company_id]);
        } else {
            $pdo->prepare("DELETE FROM `{$table}` WHERE `{$pkCol}` = ? AND `{$ownerCol}` = ?")->execute([$id, $company_id]);
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>