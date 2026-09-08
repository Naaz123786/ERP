<?php
// ══════════════════════════════════════════════════════════
// AUTO-BACKUP ENGINE
// Writes a JSON snapshot to disk for one company (reusing the
// exact same table list as backup_export.php) and logs the
// result. Called from:
//   - cron_auto_backup.php   (real server cron, if available)
//   - dashboard.php          (piggyback check — see below)
//   - backup_restore.php     ("Run Now" manual button)
//
// This file assumes $pdo is already available (db.php included
// by the caller) and does NOT start a session or check login —
// callers are responsible for their own access control, since
// the cron entry point runs with no session at all.
// ══════════════════════════════════════════════════════════

define('AUTO_BACKUP_DIR', __DIR__ . '/../uploads/auto_backups/');
define('AUTO_BACKUP_KEEP', 14); // keep the most recent N backups per company, delete older ones

// Tables that carry company_id directly and have no further child tables.
$GLOBALS['ab_directTables'] = [
    'attendance', 'cash_adjustments', 'categories', 'cheques', 'departments',
    'employees', 'expense_categories', 'items', 'loan_accounts', 'parties',
    'payments_out', 'payment_types', 'salary_payments', 'units', 'whatsapp_settings'
];

// Parent tables (carry company_id) each with one child/item table keyed by a foreign id.
$GLOBALS['ab_parentChildMap'] = [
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

/**
 * Build the same backup array shape as backup_export.php, for one company.
 */
function ab_build_backup_payload(PDO $pdo, int $company_id): ?array {
    $stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ?");
    $stmt->execute([$company_id]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$company) return null;

    $backup = [
        'meta' => [
            'app' => 'Successworks',
            'backup_version' => 1,
            'exported_at' => date('c'),
            'source_company_id' => $company_id,
            'auto' => true,
        ],
        'company' => $company,
        'tables' => [],
    ];

    foreach ($GLOBALS['ab_directTables'] as $t) {
        $stmt = $pdo->prepare("SELECT * FROM `$t` WHERE company_id = ?");
        $stmt->execute([$company_id]);
        $backup['tables'][$t] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    foreach ($GLOBALS['ab_parentChildMap'] as $parent => $childInfo) {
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

    return $backup;
}

/**
 * Run an auto-backup for one company: builds the payload, writes it to disk,
 * logs the result, prunes old backups, and updates last_run_at.
 * Returns ['success' => bool, 'file' => string|null, 'error' => string|null].
 */
function ab_run_for_company(PDO $pdo, int $company_id): array {
    try {
        $backup = ab_build_backup_payload($pdo, $company_id);
        if (!$backup) {
            throw new Exception("Company #$company_id not found.");
        }

        if (!is_dir(AUTO_BACKUP_DIR)) {
            mkdir(AUTO_BACKUP_DIR, 0755, true);
        }
        $companyDir = AUTO_BACKUP_DIR . $company_id . '/';
        if (!is_dir($companyDir)) {
            mkdir($companyDir, 0755, true);
        }

        $filename = 'auto_backup_' . date('Y-m-d_His') . '.json';
        $fullPath = $companyDir . $filename;
        $json = json_encode($backup, JSON_UNESCAPED_UNICODE);

        if (file_put_contents($fullPath, $json) === false) {
            throw new Exception('Could not write backup file to disk.');
        }
        $fileSize = filesize($fullPath);
        $relativePath = 'uploads/auto_backups/' . $company_id . '/' . $filename;

        $stmt = $pdo->prepare("INSERT INTO auto_backup_log (company_id, file_path, file_size, status) VALUES (?, ?, ?, 'success')");
        $stmt->execute([$company_id, $relativePath, $fileSize]);

        // Keep only the most recent AUTO_BACKUP_KEEP backups for this company
        $stmt = $pdo->prepare("SELECT id, file_path FROM auto_backup_log WHERE company_id = ? AND status = 'success' ORDER BY created_at DESC");
        $stmt->execute([$company_id]);
        $allBackups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($allBackups) > AUTO_BACKUP_KEEP) {
            $toDelete = array_slice($allBackups, AUTO_BACKUP_KEEP);
            foreach ($toDelete as $old) {
                $oldFullPath = __DIR__ . '/../' . $old['file_path'];
                if (file_exists($oldFullPath)) {
                    @unlink($oldFullPath);
                }
                $del = $pdo->prepare("DELETE FROM auto_backup_log WHERE id = ?");
                $del->execute([$old['id']]);
            }
        }

        // Update (or create) the settings row's last_run_at
        $stmt = $pdo->prepare("INSERT INTO auto_backup_settings (company_id, last_run_at) VALUES (?, NOW())
                                ON DUPLICATE KEY UPDATE last_run_at = NOW()");
        $stmt->execute([$company_id]);

        return ['success' => true, 'file' => $relativePath, 'error' => null];

    } catch (Exception $e) {
        try {
            $stmt = $pdo->prepare("INSERT INTO auto_backup_log (company_id, file_path, file_size, status, error_message) VALUES (?, '', 0, 'failed', ?)");
            $stmt->execute([$company_id, $e->getMessage()]);
        } catch (Exception $inner) {
            // If even logging the failure fails, there's nothing more we can do here.
        }
        return ['success' => false, 'file' => null, 'error' => $e->getMessage()];
    }
}

/**
 * Check whether company $company_id is due for an auto-backup right now,
 * based on its frequency setting and last_run_at. Defaults to daily/enabled
 * for companies that have never configured a setting row.
 */
function ab_is_due(PDO $pdo, int $company_id): bool {
    $stmt = $pdo->prepare("SELECT enabled, frequency, last_run_at FROM auto_backup_settings WHERE company_id = ?");
    $stmt->execute([$company_id]);
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    // No settings row yet → treat as enabled + daily by default
    if (!$settings) return true;
    if (!$settings['enabled']) return false;
    if (!$settings['last_run_at']) return true;

    $intervalSeconds = ($settings['frequency'] === 'weekly') ? 7 * 86400 : 86400;
    $secondsSinceLast = time() - strtotime($settings['last_run_at']);
    return $secondsSinceLast >= $intervalSeconds;
}

/**
 * Piggyback trigger — safe to call from any logged-in page. Runs the backup
 * for the given company only if it's due, and never throws (a failure here
 * should never break the page that called it).
 */
function ab_maybe_run_for_logged_in_company(PDO $pdo, int $company_id): void {
    try {
        if (ab_is_due($pdo, $company_id)) {
            ab_run_for_company($pdo, $company_id);
        }
    } catch (Exception $e) {
        // Silently ignore — this is a background convenience trigger,
        // never something that should surface an error to the user.
    }
}
