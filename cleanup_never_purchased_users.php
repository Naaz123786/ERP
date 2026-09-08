<?php
/**
 * cleanup_never_purchased_users.php
 * -------------------------------------------------------------
 * Deletes every user who has NEVER purchased a plan (no row in
 * `subscriptions` at all), plus everything that belongs to them:
 * their companies, and every table that hangs off those
 * companies or off the user directly.
 *
 * SAFETY:
 *  - Runs in DRY-RUN (report only) mode by default.
 *  - Nothing is deleted unless you open the URL with
 *    ?confirm=yes appended, e.g.:
 *      https://app.successworks.in/cleanup_never_purchased_users.php?confirm=yes
 *  - Admin-only, same email check as admin_dashboard.php.
 *  - Wrapped in a single DB transaction — if anything fails
 *    partway through, everything rolls back, nothing is left
 *    half-deleted.
 * -------------------------------------------------------------
 */

session_start();
require_once __DIR__ . '/db.php'; // provides $pdo (PDO)

// ---------------------------------------------------------------
// ACCESS CONTROL — same admin list as admin_dashboard.php
// ---------------------------------------------------------------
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
    die("Access denied. This page is for admin use only.");
}

$isConfirmed = isset($_GET['confirm']) && $_GET['confirm'] === 'yes';

// ---------------------------------------------------------------
// 1. FIND every user who has NEVER purchased a plan
//    (no row for them at all in `subscriptions`)
// ---------------------------------------------------------------
// Accounts that must NEVER be deleted by this script, even if they
// match the "never purchased" criteria — protected explicitly by
// email, per explicit instruction (test/admin + real client accounts).
$PROTECTED_EMAILS = [
    'tailormanya2@gmail.com',   // ravi — admin/test account used for feature testing
    'snehros1503@gmail.com',   // PAWARBROTHERS
];

$neverPurchasedUsersRaw = $pdo->query("
    SELECT u.id, u.username, u.email, u.mobile_number, u.created_at
    FROM users u
    LEFT JOIN subscriptions s ON s.user_id = u.id
    WHERE s.id IS NULL
    ORDER BY u.created_at DESC
")->fetchAll();

// Filter out protected accounts before anything else touches them
$neverPurchasedUsers = array_values(array_filter($neverPurchasedUsersRaw, function ($u) use ($PROTECTED_EMAILS) {
    return !in_array(strtolower($u['email'] ?? ''), array_map('strtolower', $PROTECTED_EMAILS), true);
}));

$protectedSkipped = array_values(array_filter($neverPurchasedUsersRaw, function ($u) use ($PROTECTED_EMAILS) {
    return in_array(strtolower($u['email'] ?? ''), array_map('strtolower', $PROTECTED_EMAILS), true);
}));

// ---------------------------------------------------------------
// 1b. EXPLICIT extra user IDs to delete — per explicit instruction,
//     these specific test accounts (trial-active, but confirmed
//     test/dummy signups) get removed too, on top of the
//     never-purchased group above. Still passes through the same
//     protected-email guard, so ravi/PAWARBROTHERS could never be
//     added here by mistake either.
// ---------------------------------------------------------------
$EXPLICIT_DELETE_IDS = [63, 67, 71, 72, 74, 75, 76, 77, 78, 79];

$explicitUsers = [];
if (!empty($EXPLICIT_DELETE_IDS)) {
    $ePlaceholders = implode(',', array_fill(0, count($EXPLICIT_DELETE_IDS), '?'));
    $stmtExplicit = $pdo->prepare("SELECT id, username, email, mobile_number, created_at FROM users WHERE id IN ($ePlaceholders)");
    $stmtExplicit->execute($EXPLICIT_DELETE_IDS);
    $explicitUsersRaw = $stmtExplicit->fetchAll();

    // guard: never let an explicitly-listed ID bypass the protected-email list
    $explicitUsers = array_values(array_filter($explicitUsersRaw, function ($u) use ($PROTECTED_EMAILS) {
        return !in_array(strtolower($u['email'] ?? ''), array_map('strtolower', $PROTECTED_EMAILS), true);
    }));
}

// Merge the two groups (never-purchased + explicit list), de-duplicated by id
$mergedUsers = [];
foreach (array_merge($neverPurchasedUsers, $explicitUsers) as $u) {
    $mergedUsers[$u['id']] = $u; // keyed by id de-dupes automatically
}
$neverPurchasedUsers = array_values($mergedUsers);

$userIds = array_column($neverPurchasedUsers, 'id');

if (empty($userIds)) {
    echo "<h2 style='font-family:sans-serif;'>Nothing to do — no matching (non-protected) users found.</h2>";
    exit;
}

// ---------------------------------------------------------------
// 2. FIND every company_id owned by these users
// ---------------------------------------------------------------
$placeholders = implode(',', array_fill(0, count($userIds), '?'));
$stmtCompanies = $pdo->prepare("SELECT id, company_name, user_id FROM companies WHERE user_id IN ($placeholders)");
$stmtCompanies->execute($userIds);
$companies = $stmtCompanies->fetchAll();
$companyIds = array_column($companies, 'id');

// ---------------------------------------------------------------
// 3. Tables that hang directly off company_id (delete by company_id)
// ---------------------------------------------------------------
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

// ---------------------------------------------------------------
// 4. Line-item child tables — each has its OWN parent-id column
//    (confirmed against the real schema, not guessed)
// ---------------------------------------------------------------
$lineItemTables = [
    // child_table => [parent_table, parent_fk_column_in_child, parent_id_column]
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

// ---------------------------------------------------------------
// 5. Tables keyed by user_id directly (not company_id)
// ---------------------------------------------------------------
$userScopedTables = ['auto_pay_mandates', 'business_activations', 'subscriptions'];
// (subscriptions will always be empty for these users by definition, but included for completeness)

function h($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?php echo $isConfirmed ? 'Deleting' : 'Preview'; ?> — Never-Purchased User Cleanup</title>
<style>
    body { font-family: -apple-system, Arial, sans-serif; background: #f6f7fb; margin: 0; padding: 24px; color: #1f2430; }
    h1 { font-size: 20px; }
    .warn { background: #fff4e5; border: 1px solid #f6c98a; padding: 14px 18px; border-radius: 8px; margin: 16px 0; }
    .danger { background: #fde9e6; border: 1px solid #f3a89e; padding: 14px 18px; border-radius: 8px; margin: 16px 0; }
    .ok { background: #e6f7ef; border: 1px solid #9adcbb; padding: 14px 18px; border-radius: 8px; margin: 16px 0; }
    table { border-collapse: collapse; width: 100%; background: #fff; margin-top: 12px; }
    th, td { border: 1px solid #e5e7eb; padding: 8px 12px; font-size: 13px; text-align: left; }
    th { background: #fafbfc; }
    a.btn { display: inline-block; background: #d3402a; color: #fff; padding: 10px 18px; border-radius: 6px; text-decoration: none; font-weight: 600; margin-top: 10px; }
    a.btn.safe { background: #2d6cdf; }
    code { background: #eef1f5; padding: 2px 6px; border-radius: 4px; }
</style>
</head>
<body>

<h1>🧹 User Cleanup — Never-Purchased + Explicit Test Accounts</h1>

<?php if (!$isConfirmed): ?>
    <div class="warn">
        <strong>This is a PREVIEW only — nothing has been deleted yet.</strong><br>
        Found <strong><?php echo count($userIds); ?> user(s)</strong> to delete (never-purchased users + the explicit test-account list), owning <strong><?php echo count($companyIds); ?> compan(y/ies)</strong>.
        Review the list below, then scroll down for the confirm button.
    </div>
<?php else: ?>
    <div class="danger">
        <strong>⚠️ DELETE MODE — this will permanently remove the data below. This cannot be undone.</strong>
    </div>
<?php endif; ?>

<h3>Users to be deleted (<?php echo count($neverPurchasedUsers); ?>)</h3>
<table>
    <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Mobile</th><th>Registered</th></tr></thead>
    <tbody>
    <?php foreach ($neverPurchasedUsers as $u): ?>
        <tr>
            <td>#<?php echo (int)$u['id']; ?></td>
            <td><?php echo h($u['username']); ?></td>
            <td><?php echo h($u['email']); ?></td>
            <td><?php echo h($u['mobile_number']); ?></td>
            <td><?php echo h($u['created_at']); ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php if (!empty($protectedSkipped)): ?>
<div class="ok">
    <strong>🛡️ Protected — NOT deleted (<?php echo count($protectedSkipped); ?>):</strong>
    <table>
        <thead><tr><th>ID</th><th>Username</th><th>Email</th></tr></thead>
        <tbody>
        <?php foreach ($protectedSkipped as $u): ?>
            <tr>
                <td>#<?php echo (int)$u['id']; ?></td>
                <td><?php echo h($u['username']); ?></td>
                <td><?php echo h($u['email']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<h3>Companies to be deleted (<?php echo count($companies); ?>)</h3>
<table>
    <thead><tr><th>Company ID</th><th>Company Name</th><th>Owner User ID</th></tr></thead>
    <tbody>
    <?php foreach ($companies as $c): ?>
        <tr>
            <td>#<?php echo (int)$c['id']; ?></td>
            <td><?php echo h($c['company_name']); ?></td>
            <td>#<?php echo (int)$c['user_id']; ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (empty($companies)): ?>
        <tr><td colspan="3">None of these users had created a company yet.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php
if (!$isConfirmed) {
    // ------------------------------------------------------------
    // DRY RUN: just count what WOULD be deleted in every table
    // ------------------------------------------------------------
    echo "<h3>Rows that would be deleted per table</h3><table><thead><tr><th>Table</th><th>Row Count</th></tr></thead><tbody>";

    $grandTotal = 0;

    if (!empty($companyIds)) {
        $cPlaceholders = implode(',', array_fill(0, count($companyIds), '?'));
        foreach ($companyScopedTables as $table) {
            $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM `$table` WHERE company_id IN ($cPlaceholders)");
            $stmt->execute($companyIds);
            $cnt = (int)$stmt->fetch()['cnt'];
            $grandTotal += $cnt;
            if ($cnt > 0) echo "<tr><td>$table</td><td>$cnt</td></tr>";
        }

        foreach ($lineItemTables as $childTable => [$parentTable, $fkCol, $parentIdCol]) {
            // only count line items whose parent row belongs to one of our companies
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
        $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM `$table` WHERE user_id IN ($placeholders)");
        $stmt->execute($userIds);
        $cnt = (int)$stmt->fetch()['cnt'];
        $grandTotal += $cnt;
        if ($cnt > 0) echo "<tr><td>$table</td><td>$cnt</td></tr>";
    }

    echo "<tr><td>companies</td><td>" . count($companies) . "</td></tr>";
    $grandTotal += count($companies);
    echo "<tr><td>users</td><td>" . count($userIds) . "</td></tr>";
    $grandTotal += count($userIds);

    echo "</tbody></table>";

    echo "<div class='warn'><strong>Total rows that would be deleted across all tables: $grandTotal</strong></div>";

    $confirmUrl = strtok($_SERVER['REQUEST_URI'], '?') . '?confirm=yes';
    echo "<a class='btn' href='" . h($confirmUrl) . "' onclick=\"return confirm('This will PERMANENTLY delete $grandTotal rows across " . count($userIds) . " users and their data. This cannot be undone. Continue?');\">⚠️ Confirm — Delete Now</a>";

} else {
    // ------------------------------------------------------------
    // CONFIRMED: actually delete, wrapped in one transaction
    // ------------------------------------------------------------
    try {
        $pdo->beginTransaction();

        $totalDeleted = 0;

        if (!empty($companyIds)) {
            $cPlaceholders = implode(',', array_fill(0, count($companyIds), '?'));

            // delete line-item children first (they reference parent rows we're about to delete)
            foreach ($lineItemTables as $childTable => [$parentTable, $fkCol, $parentIdCol]) {
                $stmt = $pdo->prepare("
                    DELETE ci FROM `$childTable` ci
                    INNER JOIN `$parentTable` p ON ci.`$fkCol` = p.`$parentIdCol`
                    WHERE p.company_id IN ($cPlaceholders)
                ");
                $stmt->execute($companyIds);
                $totalDeleted += $stmt->rowCount();
            }

            // delete company-scoped tables
            foreach ($companyScopedTables as $table) {
                $stmt = $pdo->prepare("DELETE FROM `$table` WHERE company_id IN ($cPlaceholders)");
                $stmt->execute($companyIds);
                $totalDeleted += $stmt->rowCount();
            }

            // delete the companies themselves
            $stmt = $pdo->prepare("DELETE FROM companies WHERE id IN ($cPlaceholders)");
            $stmt->execute($companyIds);
            $totalDeleted += $stmt->rowCount();
        }

        // delete user-scoped tables
        foreach ($userScopedTables as $table) {
            $stmt = $pdo->prepare("DELETE FROM `$table` WHERE user_id IN ($placeholders)");
            $stmt->execute($userIds);
            $totalDeleted += $stmt->rowCount();
        }

        // finally, delete the user accounts themselves
        $stmt = $pdo->prepare("DELETE FROM users WHERE id IN ($placeholders)");
        $stmt->execute($userIds);
        $totalDeleted += $stmt->rowCount();

        $pdo->commit();

        echo "<div class='ok'><strong>✅ Done. $totalDeleted total rows deleted across all tables. " . count($userIds) . " user(s) and their data are gone.</strong></div>";

    } catch (Exception $e) {
        $pdo->rollBack();
        echo "<div class='danger'><strong>❌ Something went wrong — nothing was deleted (full rollback).</strong><br>";
        echo "Error: " . h($e->getMessage()) . "</div>";
        error_log('[' . date('Y-m-d H:i:s') . '] cleanup_never_purchased_users.php failed: ' . $e->getMessage());
    }
}
?>

</body>
</html>