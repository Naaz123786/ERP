<?php
header('Content-Type: text/html; charset=UTF-8');
session_start();
require_once 'db.php';
// actionMenu() is in action_menu_fn.php
require_once __DIR__ . '/action_menu_fn_.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'];
$activePage = 'purchase';

// --- Firm filter (matches the pattern used across Sale/Purchase modules) ---
$stmt = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = ? ORDER BY company_name ASC");
$stmt->execute([$user_id]);
$userCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);
$companyIds = array_column($userCompanies, 'id');
if (empty($companyIds)) $companyIds = [$company_id];

$firm = $_GET['firm'] ?? (string)$company_id;
if ($firm !== 'all' && in_array((int)$firm, $companyIds)) {
    $filterCompanyIds = [(int)$firm];
} else {
    $firm = 'all';
    $filterCompanyIds = $companyIds;
}
$inPlaceholders = implode(',', array_fill(0, count($filterCompanyIds), '?'));

$stmt = $pdo->prepare("
    SELECT po.id, po.order_no, po.order_date, po.due_date, po.total_amount, po.advance_amount,
           po.converted_purchase_id, p.party_name
    FROM purchase_orders po
    LEFT JOIN parties p ON p.id = po.party_id
    WHERE po.company_id IN ($inPlaceholders)
    ORDER BY po.order_date DESC, po.id DESC
");
$stmt->execute($filterCompanyIds);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$today = date('Y-m-d');
$totalOrdersAmount = array_sum(array_column($orders, 'total_amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Purchase Order — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<link rel="stylesheet" href="print-styles.css" media="print">
<style>
    .stat-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 22px;margin-bottom:16px;max-width:340px;}
    .stat-label{font-size:11.5px;color:var(--muted);}
    .stat-value{font-size:22px;font-weight:800;color:var(--text);margin:6px 0 10px;}
    .stat-sub{font-size:11.5px;color:var(--muted);}
    .empty-big{text-align:center;padding:60px 20px;}
    .empty-big .icon{font-size:3rem;margin-bottom:14px;}
    .chip-overdue{background:rgba(234,145,10,.12);color:#c9770a;}
    .chip-open{background:rgba(23,92,230,.1);color:#175ce6;}
    .chip-converted{background:rgba(31,169,113,.12);color:#1fa971;}
    .btn-convert{background:#fff;border:1px solid var(--blue);color:var(--blue);border-radius:6px;padding:6px 12px;font-size:11.5px;font-weight:700;cursor:pointer;white-space:nowrap;}
    .btn-convert:hover{background:var(--blue);color:#fff;}
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Purchase Order</div>
            <div class="topbar-actions">
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('purchaseOrdersTable','Purchase_Orders')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <a href="purchase_order_new.php" class="btn btn-blue">+ Add Purchase Order</a>
            </div>
        </div>
        <div class="content">
            <?php if (isset($_GET['saved'])): ?>
                <div style="background:#e7f7ee;color:#1fa971;padding:10px 16px;border-radius:8px;font-size:12.5px;font-weight:600;margin-bottom:16px;">&#10003; Purchase order saved successfully!</div>
            <?php endif; ?>

            <form method="GET" id="firmFilterForm" class="filter-bar">
                <span class="fb-label" style="white-space: nowrap;">Filter by :</span>
                <select name="firm" onchange="document.getElementById('firmFilterForm').submit()" class="filter-pill fb-select" style="flex: 1; min-width: 0; width: auto !important; max-width:280px;">
                    <option value="all" <?php if ($firm === 'all') echo 'selected'; ?>>All Firms</option>
                    <?php foreach ($userCompanies as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php if ((string)$firm === (string)$c['id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($c['company_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <div class="stat-card">
                <div class="stat-label">Total Purchase Orders</div>
                <div class="stat-value">₹ <?php echo number_format($totalOrdersAmount, 2); ?></div>
                <div class="stat-sub"><b><?php echo count($orders); ?></b> order<?php echo count($orders) == 1 ? '' : 's'; ?></div>
            </div>

            <div class="card" style="padding:0;overflow:hidden;">
                <?php if (empty($orders)): ?>
                    <div class="empty-big">
                        <div class="icon">&#128230;</div>
                        <div style="font-weight:600;margin-bottom:4px;">No Transactions to show</div>
                        <div style="color:var(--muted);font-size:12.5px;margin-bottom:18px;">You haven't added any purchase orders yet.</div>
                        <a href="purchase_order_new.php" class="btn btn-blue" style="display:inline-flex;">+ Add Purchase Order</a>
                    </div>
                <?php else: ?>
                <div style="overflow-x:auto;">
                <table class="tbl" id="purchaseOrdersTable">
                    <thead><tr>
                        <th>Party</th><th>No.</th><th>Date</th><th>Due Date</th>
                        <th>Total Amount</th><th>Balance</th><th>Status</th><th class="no-export"></th><th class="no-export" style="width:44px"></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($orders as $po):
                            $balance = (float)$po['total_amount'] - (float)$po['advance_amount'];
                            $isConverted = !empty($po['converted_purchase_id']);
                            $isOverdue = !$isConverted && !empty($po['due_date']) && $po['due_date'] < $today;

                            if ($isConverted) { $statusLabel = 'Converted'; $statusClass = 'chip-converted'; }
                            elseif ($isOverdue) { $statusLabel = 'Order Overdue'; $statusClass = 'chip-overdue'; }
                            else { $statusLabel = 'Open'; $statusClass = 'chip-open'; }
                        ?>
                        <tr data-id="<?php echo $po['id']; ?>" onclick="window.location.href='purchase_order_new.php?id=<?php echo $po['id']; ?>'" style="cursor:pointer;">
                            <td><b><?php echo htmlspecialchars($po['party_name'] ?? '—'); ?></b></td>
                            <td class="num"><?php echo htmlspecialchars($po['order_no']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($po['order_date'])); ?></td>
                            <td><?php echo !empty($po['due_date']) ? date('d/m/Y', strtotime($po['due_date'])) : '—'; ?></td>
                            <td class="num">₹ <?php echo number_format($po['total_amount'], 2); ?></td>
                            <td class="num">₹ <?php echo number_format($balance, 2); ?></td>
                            <td><span class="chip <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span></td>
                            <td class="no-export">
                                <?php if (!$isConverted): ?>
                                <button type="button" class="btn-convert" onclick="event.stopPropagation();window.location.href='purchase_new.php?from_order=<?php echo $po['id']; ?>'">Convert to Purchase</button>
                                <?php endif; ?>
                            </td>
                            <td class="no-export"><?php echo actionMenu($po['id'], 'purchase_order', 'purchase_order_new.php?id='.$po['id'], 'purchase_order_print.php?id='.$po['id'], 'purchase_order_new.php?duplicate='.$po['id']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ═══ ACTION MENU — styles, confirm dialog, JS ═══ -->



<?php include __DIR__ . '/action_menu_ui.php'; ?>
<script>
// ══════════════════════════════════════════════════════════
// Keyboard row navigation (Up/Down to move, Enter to open).
// Works across every list module regardless of which table class
// is used (.tbl or .vy-table) or the bank-accounts card grid —
// it looks for the first matching pattern it finds on the page.
// Ignored while focus is inside a text input/search box so typing
// still works normally.
// ══════════════════════════════════════════════════════════
(function () {
    function getRows() {
        var rows = document.querySelectorAll(
            'table.tbl tbody tr[data-id], table.vy-table tbody tr[data-id], ' +
            'table.tbl tbody tr.trans-row, table.tbl tbody tr.clickable, ' +
            '.acct-card'
        );
        return Array.prototype.filter.call(rows, function (r) {
            return r.offsetParent !== null; // only visible rows (respects search/filter hiding)
        });
    }

    var activeIndex = -1;

    function clearHighlight(rows) {
        rows.forEach(function (r) { r.classList.remove('kb-row-active'); });
    }

    function highlight(rows, index) {
        clearHighlight(rows);
        var row = rows[index];
        if (!row) return;
        row.classList.add('kb-row-active');
        row.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    document.addEventListener('keydown', function (e) {
        var tag = (document.activeElement && document.activeElement.tagName) || '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp' && e.key !== 'Enter') return;

        var rows = getRows();
        if (!rows.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = Math.min(activeIndex + 1, rows.length - 1);
            highlight(rows, activeIndex);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = Math.max(activeIndex - 1, 0);
            highlight(rows, activeIndex);
        } else if (e.key === 'Enter') {
            if (activeIndex < 0 || !rows[activeIndex]) return;
            e.preventDefault();
            rows[activeIndex].click();
        }
    });
})();
</script>
<style>
.kb-row-active { outline: 2px solid #001a40; outline-offset: -2px; background-color: #eef2ff !important; }
</style>

</body>
</html>