<?php
/**
 * delete_user_80_full.php — ONE-TIME cleanup
 * Deletes user #80 (email nazin12@gmail.com, username field shows
 * "tailormanya2@gmail.com" by mistake) AND all their real linked data:
 * company #74 ("ram hotel"), its subscription, business activation,
 * and every table that hangs off that company_id or off this user_id.
 *
 * Delete this file from the server after running it once.
 */

session_start();
require_once __DIR__ . '/db.php';

$ADMIN_EMAILS = [
    'virutailor@gmail.com',
    'ganeeshkarri143@gmail.com',
    'success.works.software@gmail.com',
    'tailormanya2@gmail.com',
];

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmtMe = $pdo->prepare("SELECT email FROM users WHERE id = :uid LIMIT 1");
$stmtMe->execute([':uid' => $_SESSION['user_id']]);
$rowMe = $stmtMe->fetch();
$currentUserEmail = $rowMe['email'] ?? null;

if (!$currentUserEmail || !in_array(strtolower($currentUserEmail), array_map('strtolower', $ADMIN_EMAILS), true)) {
    http_response_code(403);
    die("Access denied.");
}

$targetUserId = 80;
$isConfirmed = isset($_GET['confirm']) && $_GET['confirm'] === 'yes';

function h($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

$stmtUser = $pdo->prepare("SELECT id, username, email FROM users WHERE id = :id");
$stmtUser->execute([':id' => $targetUserId]);
$user = $stmtUser->fetch();

if (!$user) {
    die("User #$targetUserId not found — may already be deleted.");
}

$stmtCompanies = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = :id");
$stmtCompanies->execute([':id' => $targetUserId]);
$companies = $stmtCompanies->fetchAll();
$companyIds = array_column($companies, 'id');

$companyScopedTables = [
    'advance_recoveries','appointments','attendance','auto_backup_log','auto_backup_settings',
    'cash_adjustments','categories','cheques','costing_history','costing_items','credit_notes',
    'debit_notes','delivery_challans','departments','employees','employee_advances','estimates',
    'expenses','expense_categories','hotel_bookings','hotel_folio_charges','hotel_rooms','items',
    'job_cards','job_card_feedback','job_card_images','job_card_payments','job_quotations',
    'loan_accounts','page_locks','parties','parts_issuance','payments_in','payments_out',
    'payment_types','production_entries','proformas','purchases','purchase_orders','raw_materials',
    'restaurant_audit_events','restaurant_bill_splits','restaurant_brands','restaurant_cash_movements',
    'restaurant_combos','restaurant_combo_items','restaurant_coupons','restaurant_customer_notes',
    'restaurant_customer_profiles','restaurant_delivery_platforms','restaurant_display_state',
    'restaurant_feedback','restaurant_inventory_transfers','restaurant_inventory_transfer_items',
    'restaurant_item_modifier_groups','restaurant_kitchen_stations','restaurant_kots',
    'restaurant_kot_items','restaurant_loyalty_accounts','restaurant_loyalty_rules',
    'restaurant_loyalty_transactions','restaurant_menu_categories','restaurant_menu_items',
    'restaurant_menu_schedules','restaurant_modifiers','restaurant_modifier_groups',
    'restaurant_online_channels','restaurant_online_order_details','restaurant_orders',
    'restaurant_order_discounts','restaurant_order_items','restaurant_order_item_modifiers',
    'restaurant_outlets','restaurant_outlet_settings','restaurant_printer_routes',
    'restaurant_qr_order_requests','restaurant_qr_sessions','restaurant_recipes',
    'restaurant_recipe_ingredients','restaurant_reservations','restaurant_sections',
    'restaurant_shifts','restaurant_shift_tenders','restaurant_staff','restaurant_stock_counts',
    'restaurant_stock_count_items','restaurant_stock_movements','restaurant_tables',
    'restaurant_tenders','restaurant_variants','restaurant_waitlist','restaurant_wastage',
    'salary_payments','sales','salesman_locations','salesmen','sale_orders','shop_online_orders',
    'shop_online_order_items','shop_tables','shop_table_orders','shop_table_order_items','units',
    'wa_outbox','whatsapp_send_log','whatsapp_settings',
];

$lineItemTables = [
    'credit_note_items'      => ['credit_notes', 'credit_note_id', 'id'],
    'debit_note_items'       => ['debit_notes', 'debit_note_id', 'id'],
    'delivery_challan_items' => ['delivery_challans', 'challan_id', 'id'],
    'estimate_items'         => ['estimates', 'estimate_id', 'id'],
    'expense_items'          => ['expenses', 'expense_id', 'id'],
    'job_card_items'         => ['job_cards', 'job_card_id', 'id'],
    'job_quotation_items'    => ['job_quotations', 'quotation_id', 'id'],
    'payment_in_splits'      => ['payments_in', 'payment_in_id', 'id'],
    'production_items'       => ['production_entries', 'production_id', 'id'],
    'proforma_items'         => ['proformas', 'proforma_id', 'id'],
    'purchase_items'         => ['purchases', 'purchase_id', 'id'],
    'purchase_order_items'   => ['purchase_orders', 'order_id', 'id'],
    'sale_items'             => ['sales', 'sale_id', 'id'],
    'sale_order_items'       => ['sale_orders', 'order_id', 'id'],
];

$userScopedTables = ['auto_pay_mandates', 'business_activations', 'subscriptions'];

?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Delete user #80</title>
<style>
body{font-family:-apple-system,Arial,sans-serif;background:#f6f7fb;padding:24px;color:#1f2430;}
.warn{background:#fff4e5;border:1px solid #f6c98a;padding:14px 18px;border-radius:8px;margin:16px 0;}
.danger{background:#fde9e6;border:1px solid #f3a89e;padding:14px 18px;border-radius:8px;margin:16px 0;}
.ok{background:#e6f7ef;border:1px solid #9adcbb;padding:14px 18px;border-radius:8px;margin:16px 0;}
table{border-collapse:collapse;width:100%;background:#fff;margin-top:12px;}
th,td{border:1px solid #e5e7eb;padding:8px 12px;font-size:13px;text-align:left;}
th{background:#fafbfc;}
a.btn{display:inline-block;background:#d3402a;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;font-weight:600;margin-top:10px;}
</style></head><body>

<h2>Delete user #<?php echo $targetUserId; ?> — full data cleanup</h2>

<table>
<tr><th>ID</th><td>#<?php echo (int)$user['id']; ?></td></tr>
<tr><th>Username (as stored)</th><td><?php echo h($user['username']); ?></td></tr>
<tr><th>Real email</th><td><?php echo h($user['email']); ?></td></tr>
</table>

<h3>Companies to delete (<?php echo count($companies); ?>)</h3>
<table>
<thead><tr><th>ID</th><th>Name</th></tr></thead>
<tbody>
<?php foreach ($companies as $c): ?>
<tr><td>#<?php echo (int)$c['id']; ?></td><td><?php echo h($c['company_name']); ?></td></tr>
<?php endforeach; ?>
<?php if (empty($companies)): ?><tr><td colspan="2">None found now.</td></tr><?php endif; ?>
</tbody>
</table>

<?php
if (!$isConfirmed) {
    echo "<div class='warn'><strong>Preview only — nothing deleted yet.</strong></div>";

    $grandTotal = 0;
    echo "<h3>Rows that would be deleted</h3><table><thead><tr><th>Table</th><th>Count</th></tr></thead><tbody>";

    if (!empty($companyIds)) {
        $cPlaceholders = implode(',', array_fill(0, count($companyIds), '?'));
        foreach ($companyScopedTables as $table) {
            $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM `$table` WHERE company_id IN ($cPlaceholders)");
            $stmt->execute($companyIds);
            $cnt = (int)$stmt->fetch()['cnt'];
            $grandTotal += $cnt;
            if ($cnt > 0) echo "<tr><td>$table</td><td>$cnt</td></tr>";
        }
        foreach ($lineItemTables as $childTable => $meta) {
            [$parentTable, $fkCol, $parentIdCol] = $meta;
            $stmt = $pdo->prepare("
                SELECT COUNT(*) AS cnt FROM `$childTable` ci
                INNER JOIN `$parentTable` p ON ci.`$fkCol` = p.`$parentIdCol`
                WHERE p.company_id IN ($cPlaceholders)
            ");
            $stmt->execute($companyIds);
            $cnt = (int)$stmt->fetch()['cnt'];
            $grandTotal += $cnt;
            if ($cnt > 0) echo "<tr><td>$childTable</td><td>$cnt</td></tr>";
        }
    }

    foreach ($userScopedTables as $table) {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM `$table` WHERE user_id = :id");
        $stmt->execute([':id' => $targetUserId]);
        $cnt = (int)$stmt->fetch()['cnt'];
        $grandTotal += $cnt;
        if ($cnt > 0) echo "<tr><td>$table</td><td>$cnt</td></tr>";
    }

    echo "<tr><td>companies</td><td>" . count($companies) . "</td></tr>";
    $grandTotal += count($companies);
    echo "<tr><td>users</td><td>1</td></tr>";
    $grandTotal += 1;
    echo "</tbody></table>";

    echo "<div class='warn'><strong>Total rows to delete: $grandTotal</strong></div>";

    $confirmUrl = strtok($_SERVER['REQUEST_URI'], '?') . '?confirm=yes';
    echo "<a class='btn' href='" . h($confirmUrl) . "' onclick=\"return confirm('Permanently delete user #80 and $grandTotal related rows. Continue?');\">⚠️ Confirm — Delete Now</a>";

} else {
    try {
        $pdo->beginTransaction();
        $totalDeleted = 0;

        if (!empty($companyIds)) {
            $cPlaceholders = implode(',', array_fill(0, count($companyIds), '?'));

            foreach ($lineItemTables as $childTable => $meta) {
                [$parentTable, $fkCol, $parentIdCol] = $meta;
                $stmt = $pdo->prepare("
                    DELETE ci FROM `$childTable` ci
                    INNER JOIN `$parentTable` p ON ci.`$fkCol` = p.`$parentIdCol`
                    WHERE p.company_id IN ($cPlaceholders)
                ");
                $stmt->execute($companyIds);
                $totalDeleted += $stmt->rowCount();
            }

            foreach ($companyScopedTables as $table) {
                $stmt = $pdo->prepare("DELETE FROM `$table` WHERE company_id IN ($cPlaceholders)");
                $stmt->execute($companyIds);
                $totalDeleted += $stmt->rowCount();
            }

            $stmt = $pdo->prepare("DELETE FROM companies WHERE id IN ($cPlaceholders)");
            $stmt->execute($companyIds);
            $totalDeleted += $stmt->rowCount();
        }

        foreach ($userScopedTables as $table) {
            $stmt = $pdo->prepare("DELETE FROM `$table` WHERE user_id = :id");
            $stmt->execute([':id' => $targetUserId]);
            $totalDeleted += $stmt->rowCount();
        }

        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $targetUserId]);
        $totalDeleted += $stmt->rowCount();

        $pdo->commit();
        echo "<div class='ok'><strong>✅ Done. $totalDeleted total rows deleted. User #80 and all related data are gone.</strong></div>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<div class='danger'><strong>❌ Failed — nothing deleted (full rollback).</strong><br>" . h($e->getMessage()) . "</div>";
        error_log('[' . date('Y-m-d H:i:s') . '] delete_user_80_full.php failed: ' . $e->getMessage());
    }
}
?>
</body></html>
