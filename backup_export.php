<?php
// ══════════════════════════════════════════════════════════
// BACKUP EXPORT — downloads a JSON snapshot of the CURRENT
// company's data only. Never touches other companies' rows.
// Purely additive feature — does not modify any existing page,
// CSS, or layout file.
// ══════════════════════════════════════════════════════════
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id']) || !isset($_SESSION['company_id'])) {
    header("Location: login.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$user_id = $_SESSION['user_id'];

// Tables that carry company_id directly and have no further child tables.
$directTables = [
    'attendance', 'cash_adjustments', 'categories', 'cheques', 'departments',
    'employees', 'expense_categories', 'items', 'loan_accounts', 'parties',
    'payments_out', 'payment_types', 'salary_payments', 'units', 'whatsapp_settings'
];

// Parent tables (carry company_id) each with one child/item table keyed by a foreign id.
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

try {
    $backup = [
        'meta' => [
            'app' => 'Successworks',
            'backup_version' => 1,
            'exported_at' => date('c'),
            'source_company_id' => $company_id,
        ],
        'company' => null,
        'tables' => [],
    ];

    // The company's own row (name, settings) — id is NOT restored verbatim on
    // import, a fresh row is always created to avoid ever colliding with an
    // existing company.
    $stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ? AND user_id = ?");
    $stmt->execute([$company_id, $user_id]);
    $backup['company'] = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$backup['company']) {
        http_response_code(403);
        die("Could not verify company ownership.");
    }

    foreach ($directTables as $t) {
        $stmt = $pdo->prepare("SELECT * FROM `$t` WHERE company_id = ?");
        $stmt->execute([$company_id]);
        $backup['tables'][$t] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    foreach ($parentChildMap as $parent => $childInfo) {
        [$child, $fk] = $childInfo;
        $stmt = $pdo->prepare("SELECT * FROM `$parent` WHERE company_id = ?");
        $stmt->execute([$company_id]);
        $parentRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $backup['tables'][$parent] = $parentRows;

        $ids = array_column($parentRows, 'id');
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt2 = $pdo->prepare("SELECT * FROM `$child` WHERE `$fk` IN ($placeholders)");
            $stmt2->execute($ids);
            $backup['tables'][$child] = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $backup['tables'][$child] = [];
        }
    }

    $companyNameSafe = preg_replace('/[^a-zA-Z0-9_-]/', '_', $backup['company']['company_name']);
    $filename = 'successworks_backup_' . $companyNameSafe . '_' . date('Y-m-d_His') . '.json';

    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo json_encode($backup, JSON_UNESCAPED_UNICODE);
    exit();

} catch (Exception $e) {
    http_response_code(500);
    echo "Backup failed: " . htmlspecialchars($e->getMessage());
    exit();
}
?>
