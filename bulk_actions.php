<?php
session_start();
require_once 'db.php';
// Use the Master Menu Function[span_0](start_span)[span_0](end_span)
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

$company_id = (int)$_SESSION['company_id'];
$activePage = 'bulk_actions';

// ── Date range handling ──
$preset = $_GET['preset'] ?? 'this_month';
$today = date('Y-m-d');

switch ($preset) {
    case 'today':
        $from = $today; $to = $today;
        break;
    case 'this_week':
        $from = date('Y-m-d', strtotime('monday this week'));
        $to = $today;
        break;
    case 'last_month':
        $from = date('Y-m-01', strtotime('first day of last month'));
        $to = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'this_year':
        $from = date('Y-01-01');
        $to = $today;
        break;
    case 'custom':
        $from = $_GET['from'] ?? date('Y-m-01');
        $to = $_GET['to'] ?? $today;
        break;
    case 'this_month':
    default:
        $preset = 'this_month';
        $from = date('Y-m-01');
        $to = $today;
        break;
}

if (!strtotime($from)) $from = date('Y-m-01');
if (!strtotime($to)) $to = $today;
if (strtotime($from) > strtotime($to)) { $tmp = $from; $from = $to; $to = $tmp; }

$transactionTypeFilter = $_GET['type'] ?? 'all';
$partyFilter = (int)($_GET['party_id'] ?? 0);

// ── Party list for the filter dropdown ──
$stmt = $pdo->prepare("SELECT id, party_name FROM parties WHERE company_id = ? ORDER BY party_name ASC");
$stmt->execute([$company_id]);
$allParties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Build the combined transaction list ──
$transactions = [];

function fetchTransactionRows(PDO $pdo, string $sql, array $params, string $typeLabel, string $editBase, string $printBase, string $deleteBase, string $moduleName, string $rowPrefix): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $rows[] = [
            'row_key' => $rowPrefix . '_' . $r['id'],
            'id' => $r['id'],
            'date' => $r['txn_date'],
            'ref_no' => $r['ref_no'] ?? '',
            'party_name' => $r['party_name'] ?? '—',
            'type' => $typeLabel,
            'total' => (float)$r['total'],
            'received_paid' => (float)($r['received_paid'] ?? 0),
            'balance' => (float)$r['total'] - (float)($r['received_paid'] ?? 0),
            'edit_url' => $editBase . $r['id'],
            'print_url' => $printBase . $r['id'],
            'delete_url' => $deleteBase . $r['id'],
            'module' => $moduleName,
        ];
    }
    return $rows;
}

$dateParams = [$company_id, $from, $to];

if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'sale') {
    $sql = "SELECT s.id, s.invoice_number AS ref_no, s.invoice_date AS txn_date, s.total_amount AS total, s.paid_amount AS received_paid, p.party_name
            FROM sales s LEFT JOIN parties p ON p.id = s.party_id
            WHERE s.company_id = ? AND s.invoice_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Sale', 'sale_invoice_new.php?id=', 'invoice_print.php?id=', 'delete_sale.php?id=', 'sale', 'sale'));
}
if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'purchase') {
    $sql = "SELECT pu.id, pu.bill_number AS ref_no, pu.bill_date AS txn_date, pu.total_amount AS total, pu.paid_amount AS received_paid, p.party_name
            FROM purchases pu LEFT JOIN parties p ON p.id = pu.party_id
            WHERE pu.company_id = ? AND pu.bill_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Purchase', 'purchase_new.php?id=', 'purchase_print.php?id=', 'delete_purchase.php?id=', 'purchase', 'purchase'));
}
if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'payment_in') {
    $sql = "SELECT pi.id, pi.receipt_no AS ref_no, pi.payment_date AS txn_date, pi.total_received AS total, pi.total_received AS received_paid, p.party_name
            FROM payments_in pi LEFT JOIN parties p ON p.id = pi.party_id
            WHERE pi.company_id = ? AND pi.payment_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Payment-In', 'payments_in_list.php?edit=', 'payment_in_print.php?id=', 'delete_payment_in.php?id=', 'payment_in', 'pin'));
}
if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'payment_out') {
    $sql = "SELECT po.id, po.receipt_no AS ref_no, po.payment_date AS txn_date, po.total_amount AS total, po.total_amount AS received_paid, p.party_name
            FROM payments_out po LEFT JOIN parties p ON p.id = po.party_id
            WHERE po.company_id = ? AND po.payment_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Payment-Out', 'payment_out_new.php?id=', 'payment_out_print.php?id=', 'delete_payment_out.php?id=', 'payment_out', 'pout'));
}
if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'estimate') {
    $sql = "SELECT e.id, e.ref_no AS ref_no, e.estimate_date AS txn_date, e.total_amount AS total, 0 AS received_paid, p.party_name
            FROM estimates e LEFT JOIN parties p ON p.id = e.party_id
            WHERE e.company_id = ? AND e.estimate_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Estimate', 'estimate_new.php?id=', 'estimate_print.php?id=', 'delete_estimate.php?id=', 'estimate', 'est'));
}

if ($partyFilter > 0) {
    $stmt = $pdo->prepare("SELECT party_name FROM parties WHERE id = ? AND company_id = ?");
    $stmt->execute([$partyFilter, $company_id]);
    $filterPartyName = $stmt->fetchColumn();
    if ($filterPartyName) {
        $transactions = array_values(array_filter($transactions, fn($t) => $t['party_name'] === $filterPartyName));
    }
}

usort($transactions, fn($a, $b) => strcmp($b['date'], $a['date']) ?: strcmp($b['row_key'], $a['row_key']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Bulk Actions — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<script src="https://unpkg.com/@phosphor-icons/web"></script>
<style>
    .ba-filter-bar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:16px 20px;background:#fff;border-bottom:1px solid var(--border);}
    .ba-filter-bar select, .ba-filter-bar input[type=date]{padding:8px 12px;border:1px solid var(--border);border-radius:6px;font-size:12.5px;background:#f7f9fc;}
    .ba-date-range{display:flex;align-items:center;gap:6px;}
    .ba-toolbar{display:flex;align-items:center;justify-content:space-between;padding:14px 20px;background:#fff;border-bottom:1px solid var(--border);}
    .ba-selected-count{font-size:12.5px;color:var(--muted);font-weight:600;}
    .ba-bulk-btn{display:inline-flex;align-items:center;gap:6px;background:#f7f9fc;border:1px solid var(--border);padding:8px 16px;border-radius:6px;font-size:12.5px;font-weight:600;color:var(--text);cursor:pointer;}
    .ba-bulk-btn:disabled{opacity:.5;cursor:not-allowed;}
    .ba-bulk-btn.primary{background:var(--blue);color:#fff;border-color:var(--blue);}
    .ba-table{width:100%;border-collapse:separate;border-spacing:0;font-size:12.5px;}
    .ba-table th{background:#f8fafc;color:var(--muted);padding:12px 14px;text-align:left;border-bottom:1px solid var(--border);font-weight:700;text-transform:uppercase;font-size:10.5px;letter-spacing:.4px;}
    .ba-table td{padding:12px 14px;border-bottom:1px solid #f1f5f9; white-space: nowrap;}
    .ba-type-chip{display:inline-block;font-size:10.5px;font-weight:700;padding:3px 9px;border-radius:100px;}
    .ba-type-Sale{background:#fdecec;color:#dc2626;}
    .ba-type-Purchase{background:#eaf1ff;color:#3f7fe0;}
    .ba-type-Payment-In{background:#e7f9ef;color:#16a34a;}
    .ba-type-Payment-Out{background:#fef3e2;color:#d97706;}
    .ba-type-Estimate{background:#f2ecfe;color:#7c3aed;}
    .ba-row:hover{background:#f8fafc;cursor:pointer;}
    .ba-empty{padding:60px 20px;text-align:center;color:var(--muted);font-size:13px;}
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Bulk Actions</div>
        </div>

        <form method="GET" action="bulk_actions.php" class="ba-filter-bar" id="filterForm">
            <select name="preset" onchange="document.getElementById('customDates').style.display = this.value==='custom' ? 'flex' : 'none'; if(this.value!=='custom') this.form.submit();">
                <option value="today" <?php echo $preset==='today'?'selected':''; ?>>Today</option>
                <option value="this_week" <?php echo $preset==='this_week'?'selected':''; ?>>This Week</option>
                <option value="this_month" <?php echo $preset==='this_month'?'selected':''; ?>>This Month</option>
                <option value="last_month" <?php echo $preset==='last_month'?'selected':''; ?>>Last Month</option>
                <option value="this_year" <?php echo $preset==='this_year'?'selected':''; ?>>This Year</option>
                <option value="custom" <?php echo $preset==='custom'?'selected':''; ?>>Custom Range</option>
            </select>

            <div class="ba-date-range" id="customDates" style="<?php echo $preset==='custom' ? 'display:flex;' : 'display:none;'; ?>">
                <input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>">
                <span>to</span>
                <input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>">
                <input type="hidden" name="preset" value="custom">
                <button type="submit" class="ba-bulk-btn">Apply</button>
            </div>

            <select name="type" onchange="this.form.submit()">
                <option value="all" <?php echo $transactionTypeFilter==='all'?'selected':''; ?>>All Transactions</option>
                <option value="sale" <?php echo $transactionTypeFilter==='sale'?'selected':''; ?>>Sale</option>
                <option value="purchase" <?php echo $transactionTypeFilter==='purchase'?'selected':''; ?>>Purchase</option>
                <option value="payment_in" <?php echo $transactionTypeFilter==='payment_in'?'selected':''; ?>>Payment-In</option>
                <option value="payment_out" <?php echo $transactionTypeFilter==='payment_out'?'selected':''; ?>>Payment-Out</option>
                <option value="estimate" <?php echo $transactionTypeFilter==='estimate'?'selected':''; ?>>Estimate</option>
            </select>

            <select name="party_id" onchange="this.form.submit()">
                <option value="0">All Parties</option>
                <?php foreach ($allParties as $p): ?>
                    <option value="<?php echo $p['id']; ?>" <?php echo $partyFilter==$p['id']?'selected':''; ?>><?php echo htmlspecialchars($p['party_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </form>

        <div class="ba-toolbar">
            <span class="ba-selected-count" id="selectedCount">0 selected</span>
            <div style="display:flex;gap:10px;">
                <button type="button" class="ba-bulk-btn" id="bulkPrintBtn" disabled onclick="bulkPrint()">🖨️ Bulk Print</button>
                <button type="button" class="ba-bulk-btn primary" onclick="exportSelected()">📊 Export Excel</button>
            </div>
        </div>

        <div class="content" style="padding:0;">
            <?php if (empty($transactions)): ?>
                <div class="ba-empty">No transactions found for this date range and filter.</div>
            <?php else: ?>
            <div class="ba-table-scroll" style="overflow-x:auto;">
            <table class="ba-table" id="bulkTable">
                <thead><tr>
                    <th style="width:36px;"><input type="checkbox" id="selectAll" onchange="toggleAll(this)"></th>
                    <th>Date</th><th>Ref No.</th><th>Name</th><th>Type</th>
                    <th>Total</th><th>Received/Paid</th><th>Balance</th>
                    <th class="no-export" style="text-align:right; width:44px;"></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($transactions as $t): ?>
                    <tr class="ba-row" data-print-url="<?php echo htmlspecialchars($t['print_url']); ?>" onclick="if(event.target.type!=='checkbox') window.location.href='<?php echo htmlspecialchars($t['edit_url']); ?>'">
                        <td onclick="event.stopPropagation();"><input type="checkbox" class="row-check" value="<?php echo htmlspecialchars($t['row_key']); ?>" data-print-url="<?php echo htmlspecialchars($t['print_url']); ?>" onchange="updateSelectedCount()"></td>
                        <td><?php echo date('d/m/Y', strtotime($t['date'])); ?></td>
                        <td><?php echo htmlspecialchars($t['ref_no']); ?></td>
                        <td><b><?php echo htmlspecialchars($t['party_name']); ?></b></td>
                        <td><span class="ba-type-chip ba-type-<?php echo str_replace(' ', '-', $t['type']); ?>"><?php echo htmlspecialchars($t['type']); ?></span></td>
                        <td>₹ <?php echo number_format($t['total'], 2); ?></td>
                        <td>₹ <?php echo number_format($t['received_paid'], 2); ?></td>
                        <td>₹ <?php echo number_format($t['balance'], 2); ?></td>
                        
                        <!-- UNIVERSAL MASTER MENU APPLIED HERE (Using CSS Grid logic) -->
                        <td class="no-export" style="text-align:right;" onclick="event.stopPropagation();">
                            <?php echo actionMenu($t['id'], $t['module'], $t['edit_url'], $t['print_url'], '', $t['delete_url']); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleAll(source) {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = source.checked);
    updateSelectedCount();
}
function updateSelectedCount() {
    const count = document.querySelectorAll('.row-check:checked').length;
    document.getElementById('selectedCount').textContent = count + ' selected';
    document.getElementById('bulkPrintBtn').disabled = count === 0;
}
function bulkPrint() {
    const urls = Array.from(document.querySelectorAll('.row-check:checked')).map(cb => cb.dataset.printUrl);
    if (urls.length === 0) return;
    urls.forEach(url => window.open(url, '_blank'));
}
function exportSelected() {
    const table = document.getElementById('bulkTable');
    if (!table) { alert('No data to export.'); return; }
    const checked = document.querySelectorAll('.row-check:checked');
    const exportAll = checked.length === 0;

    let csvLines = ['\ufeff'];
    const headerCells = table.querySelectorAll('thead th');
    const headerVals = [];
    headerCells.forEach((cell, i) => { 
        if (i > 0 && !cell.classList.contains('no-export')) headerVals.push('"' + cell.innerText.trim() + '"'); 
    });
    csvLines.push(headerVals.join(','));

    table.querySelectorAll('tbody tr').forEach(row => {
        const checkbox = row.querySelector('.row-check');
        if (!exportAll && !checkbox.checked) return;
        const cells = row.querySelectorAll('td');
        const vals = [];
        cells.forEach((cell, i) => {
            if (i === 0 || cell.classList.contains('no-export')) return;
            vals.push('"' + cell.innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/"/g, '""').trim() + '"');
        });
        csvLines.push(vals.join(','));
    });

    const blob = new Blob([csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.download = 'Bulk_Actions_' + new Date().toISOString().slice(0,10) + '.csv';
    link.href = URL.createObjectURL(blob);
    link.click();
}
</script>
</body>
</html>
