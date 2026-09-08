<?php
session_start();
require_once 'db.php';

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

$user_id    = $_SESSION['user_id'];
$company_id = (int)$_SESSION['company_id'];
$activePage = 'bulk_actions';

// ── ALL FIRMS OWNED BY THIS USER (for the new "All Firms" filter) ──
$stmt = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = ? ORDER BY company_name ASC");
$stmt->execute([$user_id]);
$allCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// firm_id = 0 means "All Firms" (every company this user owns)
$firmFilter = isset($_GET['firm_id']) ? (int)$_GET['firm_id'] : $company_id;
$firmIds = [];
if ($firmFilter === 0) {
    $firmIds = array_column($allCompanies, 'id');
    if (empty($firmIds)) $firmIds = [$company_id];
} else {
    $firmIds = [$firmFilter];
}
$firmPlaceholders = implode(',', array_fill(0, count($firmIds), '?'));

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

// ── Party list for the filter dropdown (across selected firm(s)) ──
$stmt = $pdo->prepare("SELECT id, party_name FROM parties WHERE company_id IN ($firmPlaceholders) ORDER BY party_name ASC");
$stmt->execute($firmIds);
$allParties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Build the combined transaction list ──
$transactions = [];

function fetchTransactionRows(PDO $pdo, string $sql, array $params, string $typeLabel, string $editBase, string $printBase, string $rowPrefix, string $module): array {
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
            'print_url' => $printBase ? $printBase . $r['id'] : '',
            'module' => $module,
        ];
    }
    return $rows;
}

$dateParams = array_merge($firmIds, [$from, $to]);

if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'sale') {
    $sql = "SELECT s.id, s.invoice_number AS ref_no, s.invoice_date AS txn_date, s.total_amount AS total, s.paid_amount AS received_paid, p.party_name
            FROM sales s LEFT JOIN parties p ON p.id = s.party_id
            WHERE s.company_id IN ($firmPlaceholders) AND s.invoice_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Sale', 'sale_invoice_new.php?id=', 'invoice_print.php?id=', 'sale', 'sale'));
}
if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'purchase') {
    $sql = "SELECT pu.id, pu.bill_number AS ref_no, pu.bill_date AS txn_date, pu.total_amount AS total, pu.paid_amount AS received_paid, p.party_name
            FROM purchases pu LEFT JOIN parties p ON p.id = pu.party_id
            WHERE pu.company_id IN ($firmPlaceholders) AND pu.bill_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Purchase', 'purchase_new.php?id=', 'purchase_print.php?id=', 'purchase', 'purchase'));
}
if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'payment_in') {
    $sql = "SELECT pi.id, pi.receipt_no AS ref_no, pi.payment_date AS txn_date, pi.total_received AS total, pi.total_received AS received_paid, p.party_name
            FROM payments_in pi LEFT JOIN parties p ON p.id = pi.party_id
            WHERE pi.company_id IN ($firmPlaceholders) AND pi.payment_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Payment-In', 'payments_in_list.php?edit=', '', 'pin', 'payment_in'));
}
if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'payment_out') {
    $sql = "SELECT po.id, po.receipt_no AS ref_no, po.payment_date AS txn_date, po.total_amount AS total, po.total_amount AS received_paid, p.party_name
            FROM payments_out po LEFT JOIN parties p ON p.id = po.party_id
            WHERE po.company_id IN ($firmPlaceholders) AND po.payment_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Payment-Out', 'payment_out_new.php?id=', '', 'pout', 'payment_out'));
}
if ($transactionTypeFilter === 'all' || $transactionTypeFilter === 'estimate') {
    $sql = "SELECT e.id, e.ref_no AS ref_no, e.estimate_date AS txn_date, e.total_amount AS total, 0 AS received_paid, p.party_name
            FROM estimates e LEFT JOIN parties p ON p.id = e.party_id
            WHERE e.company_id IN ($firmPlaceholders) AND e.estimate_date BETWEEN ? AND ?";
    $transactions = array_merge($transactions, fetchTransactionRows($pdo, $sql, $dateParams, 'Estimate', 'estimate_new.php?id=', 'estimate_print.php?id=', 'est', 'estimate'));
}

if ($partyFilter > 0) {
    $stmt = $pdo->prepare("SELECT party_name FROM parties WHERE id = ?");
    $stmt->execute([$partyFilter]);
    $filterPartyName = $stmt->fetchColumn();
    if ($filterPartyName) {
        $transactions = array_values(array_filter($transactions, fn($t) => $t['party_name'] === $filterPartyName));
    }
}

usort($transactions, fn($a, $b) => strcmp($b['date'], $a['date']) ?: strcmp($b['row_key'], $a['row_key']));

// ── SUMMARY TOTALS ──
$totalAmount = 0; $totalReceived = 0; $totalBalance = 0;
foreach ($transactions as $t) {
    $totalAmount   += $t['total'];
    $totalReceived += $t['received_paid'];
    $totalBalance  += $t['balance'];
}

// ── INLINE SVG ICONS (same set used across the app) ──
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'dots'    => '<circle cx="12" cy="5" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.5" fill="currentColor" stroke="none"/>',
        'edit'    => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'eye'     => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'download'=> '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}
// mi() — build one action-menu <a> item. Pass $href='#' with a real $onclickJs for
// JS-driven actions (like AJAX delete) instead of a navigable link.
function mi($href, $icon, $color, $label, $target='', $onclickJs='', $red=false) {
    $targetAttr = $target !== '' ? ' target="'.htmlspecialchars($target).'"' : '';
    $textColor  = $red ? '#ef4444' : '#334155';
    $click = 'event.stopPropagation();' . ($onclickJs !== '' ? ' ' . $onclickJs : '');
    return '<a class="am-item'.($red?' red':'').'" href="'.htmlspecialchars($href).'"'.$targetAttr.' onclick="'.htmlspecialchars($click).'" style="display:flex;flex-direction:row;align-items:center;gap:10px;padding:9px 16px;font-size:13px;font-weight:600;color:'.$textColor.';text-decoration:none;white-space:nowrap;background:none;border:none;width:100%;cursor:pointer;box-sizing:border-box;">'.svg($icon,16,$color).'<span style="line-height:1;">'.$label.'</span></a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Bulk Actions — Successworks</title>
<link href="theme.css?v=<?php echo filemtime('theme.css'); ?>" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime('app-layout.css'); ?>" rel="stylesheet">
<style>
    /* ── FILTER BAR: aligned grid, consistent widths across all fields ── */
    .ba-filter-bar {
        display: grid;
        grid-template-columns: 1fr 140px 200px 1fr 1fr;
        align-items: end;
        gap: 10px;
        padding: 12px 16px;
        background: #fff;
        border-bottom: 1px solid var(--border);
    }
    .ba-filter-bar select, .ba-filter-bar input[type=date] {
        width: 100%;
        height: 38px;
        padding: 0 10px;
        border: 1.5px solid #e2e8f0;
        border-radius: 7px;
        font-size: 12.5px;
        background: #f8fafc;
        font-family: inherit;
        outline: none;
        box-sizing: border-box;
        color: #334155;
    }
    .ba-filter-bar select:focus, .ba-filter-bar input:focus { border-color: #2563eb; background: #fff; }
    .ba-date-range { display: flex; align-items: center; gap: 6px; }
    .ba-date-range span { font-size: 12px; color: #94a3b8; flex-shrink: 0; }
    .ba-date-range input[type=date] { flex: 1; min-width: 0; }
    .ba-apply-btn {
        height: 38px; padding: 0 14px; border: none; border-radius: 7px;
        background: #2563eb; color: #fff; font-size: 12.5px; font-weight: 700;
        cursor: pointer; white-space: nowrap; flex-shrink: 0;
    }
    .ba-apply-btn:hover { background: #1d4ed8; }

    /* ── SUMMARY BAR ── */
    .ba-summary-bar { display: flex; border-bottom: 1px solid #f1f5f9; background: #fafbfc; flex-wrap: wrap; }
    .bsb-item { flex: 1; min-width: 140px; text-align: center; padding: 10px 8px; border-right: 1px solid #f1f5f9; }
    .bsb-item:last-child { border-right: none; }
    .bsb-lbl { font-size: 10px; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.3px; }
    .bsb-val { font-size: 14px; font-weight: 800; margin-top: 2px; color: #0f172a; }
    .bsb-val.green { color: #16a34a; }
    .bsb-val.red   { color: #dc2626; }

    /* ── TOOLBAR: selection count + bulk actions ── */
    .ba-toolbar { display: flex; align-items: center; justify-content: space-between; padding: 10px 16px; background: #fff; border-bottom: 1px solid var(--border); flex-wrap: wrap; gap: 10px; }
    .ba-selected-count { font-size: 12.5px; color: var(--muted); font-weight: 600; }
    .ba-bulk-btn {
        display: inline-flex; align-items: center; gap: 6px; height: 34px;
        background: #f7f9fc; border: 1.5px solid #e2e8f0; padding: 0 14px;
        border-radius: 7px; font-size: 12.5px; font-weight: 700; color: #334155;
        cursor: pointer; transition: all 0.15s;
    }
    .ba-bulk-btn:hover:not(:disabled) { border-color: #2563eb; color: #2563eb; background: #eef4ff; }
    .ba-bulk-btn:disabled { opacity: .5; cursor: not-allowed; }
    .ba-bulk-btn.excel { background: #16a34a; border-color: #16a34a; color: #fff; }
    .ba-bulk-btn.excel:hover { background: #15803d; color: #fff; }

    /* ── TABLE ── */
    .ba-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 12.5px; }
    .ba-table th { background: #f8fafc; color: var(--muted); padding: 12px 14px; text-align: left; border-bottom: 1px solid var(--border); font-weight: 700; text-transform: uppercase; font-size: 10.5px; letter-spacing: .4px; white-space: nowrap; }
    .ba-table td { padding: 12px 14px; border-bottom: 1px solid #f1f5f9; }
    .ba-type-chip { display: inline-block; font-size: 10.5px; font-weight: 700; padding: 3px 9px; border-radius: 100px; white-space: nowrap; }
    .ba-type-Sale { background: #fdecec; color: #dc2626; }
    .ba-type-Purchase { background: #eaf1ff; color: #3f7fe0; }
    .ba-type-Payment-In { background: #e7f9ef; color: #16a34a; }
    .ba-type-Payment-Out { background: #fef3e2; color: #d97706; }
    .ba-type-Estimate { background: #f2ecfe; color: #7c3aed; }
    .ba-row:hover { background: #f8fafc; cursor: pointer; }
    .ba-empty { padding: 60px 20px; text-align: center; color: var(--muted); font-size: 13px; }

    /* ── ACTION MENU (3-dot, fixed positioning, same pattern as Parties/Items) ── */
    .am-wrap { position: relative; display: inline-flex; align-items: center; justify-content: flex-end; }
    .am-trigger { background: none; border: none; color: #64748b; cursor: pointer; padding: 5px; display: flex; align-items: center; border-radius: 6px; transition: background 0.15s; }
    .am-trigger:hover { background: #f1f5f9; color: #0f172a; }
    .am-menu {
        display: none; position: fixed; z-index: 9999;
        background: #fff; border: 1px solid #e8edf3; border-radius: 10px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.13);
        min-width: 170px; width: max-content; max-width: 220px; padding: 4px 0;
    }
    .am-menu.open { display: block; animation: amFade 0.14s ease; }
    @keyframes amFade { from{opacity:0;transform:scale(0.95) translateY(-4px);} to{opacity:1;transform:scale(1) translateY(0);} }
    .am-item > svg { flex-shrink: 0 !important; display: block !important; min-width: 16px !important; }
    .am-item:hover { background: #f4f7fe; }
    .am-item.red:hover { background: #fef2f2; }

    /* ═══ MOBILE: compact stacked rows — NOT full-width blank boxes ═══ */
    @media screen and (max-width: 768px) {
        .ba-table { display: block !important; overflow-x: auto !important; -webkit-overflow-scrolling: touch; min-width: 0 !important; border: 1px solid var(--border); border-radius: 8px; }
        .ba-table thead, .ba-table tbody { display: table; width: 100%; min-width: 640px; }
        .ba-table::-webkit-scrollbar { height: 6px; }
        .ba-table::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }

        .ba-filter-bar {
            display: grid !important;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            padding: 10px 12px;
        }
        .ba-filter-bar select { width: 100% !important; max-width: none !important; }
        .ba-date-range { grid-column: 1 / -1; width: 100%; }
        .ba-date-range input[type=date] { flex: 1; min-width: 0; max-width: none; }

        .ba-toolbar { flex-direction: column !important; align-items: stretch !important; }
        .ba-toolbar > div { display: flex !important; gap: 8px; }
        .ba-toolbar > div button { flex: 1; justify-content: center; }

        .bsb-item { min-width: 33%; }
    }

    /* ── TABLET: 3 columns, date range spans full width ── */
    @media screen and (min-width: 769px) and (max-width: 1100px) {
        .ba-filter-bar { grid-template-columns: 1fr 1fr 1fr; }
        .ba-date-range { grid-column: 1 / -1; }
    }
</style>

</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Bulk Actions</div>
        </div>

        <form method="GET" action="transactions_all.php" class="ba-filter-bar" id="filterForm">
            <select name="firm_id" onchange="this.form.submit()">
                <option value="0" <?php echo $firmFilter===0?'selected':''; ?>>All Firms</option>
                <?php foreach ($allCompanies as $c): ?>
                    <option value="<?php echo $c['id']; ?>" <?php echo $firmFilter===$c['id']?'selected':''; ?>><?php echo htmlspecialchars($c['company_name']); ?></option>
                <?php endforeach; ?>
            </select>

            <select name="preset" id="presetSelect" onchange="onPresetChange(this)">
                <option value="today" <?php echo $preset==='today'?'selected':''; ?>>Today</option>
                <option value="this_week" <?php echo $preset==='this_week'?'selected':''; ?>>This Week</option>
                <option value="this_month" <?php echo $preset==='this_month'?'selected':''; ?>>This Month</option>
                <option value="last_month" <?php echo $preset==='last_month'?'selected':''; ?>>Last Month</option>
                <option value="this_year" <?php echo $preset==='this_year'?'selected':''; ?>>This Year</option>
                <option value="custom" <?php echo $preset==='custom'?'selected':''; ?>>Custom Range</option>
            </select>

            <div class="ba-date-range" id="customDates">
                <input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>">
                <span>to</span>
                <input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>">
                <input type="hidden" name="preset_custom_flag" value="custom">
                <button type="button" class="ba-apply-btn" onclick="applyCustomRange()">Apply</button>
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

        <!-- Summary Bar -->
        <div class="ba-summary-bar">
            <div class="bsb-item"><div class="bsb-lbl">Total Amount</div><div class="bsb-val" id="summTotal">₹ <?php echo number_format($totalAmount,0); ?></div></div>
            <div class="bsb-item"><div class="bsb-lbl">Received/Paid</div><div class="bsb-val green" id="summReceived">₹ <?php echo number_format($totalReceived,0); ?></div></div>
            <div class="bsb-item"><div class="bsb-lbl">Balance</div><div class="bsb-val red" id="summBalance">₹ <?php echo number_format($totalBalance,0); ?></div></div>
            <div class="bsb-item"><div class="bsb-lbl">Transactions</div><div class="bsb-val" id="summCount"><?php echo count($transactions); ?></div></div>
        </div>

        <div class="ba-toolbar">
            <span class="ba-selected-count" id="selectedCount">0 selected</span>
            <div style="display:flex;gap:10px;">
                <button type="button" class="ba-bulk-btn" id="bulkPrintBtn" disabled onclick="bulkPrint()"><?php echo svg('print',15); ?><span>Bulk Print</span></button>
                <button type="button" class="ba-bulk-btn excel" onclick="exportSelected()"><?php echo svg('download',15,'#fff'); ?><span>Export Excel</span></button>
            </div>
        </div>

        <div class="content" style="padding:0;">
            <?php if (empty($transactions)): ?>
                <div class="ba-empty">No transactions found for this date range and filter.</div>
            <?php else: ?>
            <div style="overflow-x:auto;">
            <table class="ba-table" id="bulkTable">
                <thead><tr>
                    <th style="width:36px;"><input type="checkbox" id="selectAll" onchange="toggleAll(this)"></th>
                    <th>Date</th><th>Ref No.</th><th>Name</th><th>Type</th>
                    <th>Total</th><th>Received/Paid</th><th>Balance</th>
                    <th style="text-align:right;">Action</th>
                </tr></thead>
                <tbody>
                    <?php foreach ($transactions as $t):
                        $menuId = 'am-' . $t['row_key'];
                        $printUrl = $t['print_url'];
                    ?>
                    <tr class="ba-row" data-print-url="<?php echo htmlspecialchars($printUrl); ?>" onclick="if(event.target.type!=='checkbox' && !event.target.closest('.am-wrap')) window.location.href='<?php echo htmlspecialchars($t['edit_url']); ?>'">
                        <td onclick="event.stopPropagation();"><input type="checkbox" class="row-check" value="<?php echo htmlspecialchars($t['row_key']); ?>" data-print-url="<?php echo htmlspecialchars($printUrl); ?>" onchange="updateSelectedCount()"></td>
                        <td><?php echo date('d/m/Y', strtotime($t['date'])); ?></td>
                        <td><?php echo htmlspecialchars($t['ref_no']); ?></td>
                        <td><b><?php echo htmlspecialchars($t['party_name']); ?></b></td>
                        <td><span class="ba-type-chip ba-type-<?php echo str_replace(' ', '-', $t['type']); ?>"><?php echo htmlspecialchars($t['type']); ?></span></td>
                        <td>₹ <?php echo number_format($t['total'], 2); ?></td>
                        <td>₹ <?php echo number_format($t['received_paid'], 2); ?></td>
                        <td>₹ <?php echo number_format($t['balance'], 2); ?></td>
                        <td style="text-align:right;" onclick="event.stopPropagation();">
                            <div class="am-wrap">
                                <button class="am-trigger" onclick="toggleAmMenu('<?php echo $menuId; ?>',event)" title="Actions"><?php echo svg('dots',18); ?></button>
                                <?php
                                echo '<div class="am-menu" id="'.$menuId.'">';
                                echo mi($t['edit_url'],'edit','#3b82f6','View / Edit');
                                if ($printUrl !== '') echo mi($printUrl,'eye','#8b5cf6','Preview','_blank');
                                echo '<div style="height:1px;background:#f1f5f9;margin:3px 0;"></div>';
                                echo mi('#','trash','#ef4444','Delete','','confirmDeleteTxn('.(int)$t['id'].',\''.$t['module'].'\',this);', true);
                                echo '</div>';
                                ?>
                            </div>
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
// ── PRESET DROPDOWN: single source of truth, no duplicate 'preset' fields ──
function onPresetChange(sel) {
    if (sel.value !== 'custom') {
        sel.form.submit();
    }
}
function applyCustomRange() {
    // Explicitly force the select's value to 'custom' right before submit,
    // so the form only ever sends ONE preset value — no hidden-field collision.
    document.getElementById('presetSelect').value = 'custom';
    document.getElementById('filterForm').submit();
}

function toggleAll(source) {
    document.querySelectorAll('.row-check').forEach(cb => cb.checked = source.checked);
    updateSelectedCount();
}
function updateSelectedCount() {
    const count = document.querySelectorAll('.row-check:checked').length;
    document.getElementById('selectedCount').textContent = count + ' selected';
    document.getElementById('bulkPrintBtn').disabled = count === 0;
}

// ── BULK PRINT (fixed — filters out empty print URLs, warns if nothing printable) ──
function bulkPrint() {
    const checked = Array.from(document.querySelectorAll('.row-check:checked'));
    if (checked.length === 0) return;

    const urls = checked.map(cb => cb.dataset.printUrl).filter(u => u && u.trim() !== '');
    if (urls.length === 0) {
        alert('None of the selected transactions have a printable document (e.g. Payment-In/Payment-Out entries don\'t have a print view yet).');
        return;
    }
    if (urls.length < checked.length) {
        alert((checked.length - urls.length) + ' of the selected transaction(s) has no print view and will be skipped. Opening the remaining ' + urls.length + '.');
    }
    urls.forEach(function(url, i) {
        // Slight stagger so the browser's popup blocker doesn't swallow later tabs
        setTimeout(function(){ window.open(url, '_blank'); }, i * 150);
    });
}

// ── EXCEL EXPORT (UTF-8 BOM so ₹ renders correctly) ──
function exportSelected() {
    const table = document.getElementById('bulkTable');
    if (!table) { alert('No data to export.'); return; }
    const checked = document.querySelectorAll('.row-check:checked');
    const exportAll = checked.length === 0;

    let csvLines = [];
    const headerCells = table.querySelectorAll('thead th');
    const headerVals = [];
    headerCells.forEach((cell, i) => { if (i > 0 && i < headerCells.length - 1) headerVals.push('"' + cell.innerText.trim() + '"'); });
    csvLines.push(headerVals.join(','));

    table.querySelectorAll('tbody tr').forEach(row => {
        const checkbox = row.querySelector('.row-check');
        if (!exportAll && !checkbox.checked) return;
        const cells = row.querySelectorAll('td');
        const vals = [];
        cells.forEach((cell, i) => {
            if (i === 0 || i === cells.length - 1) return; // skip checkbox + action columns
            let text = cell.innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/₹/g,'').replace(/"/g, '""').trim();
            vals.push('"' + text + '"');
        });
        csvLines.push(vals.join(','));
    });

    const csv = '\uFEFF' + csvLines.join('\r\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.download = 'Bulk_Actions_' + new Date().toISOString().slice(0,10) + '.csv';
    link.href = URL.createObjectURL(blob);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// ── 3-DOT MENU (fixed positioning — same proven fix as Parties/Items) ──
// ── DELETE (via existing delete_record.php AJAX endpoint) ──
function confirmDeleteTxn(id, module, triggerEl) {
    if (!confirm('Delete this transaction permanently? This cannot be undone.')) return;

    const row = triggerEl.closest('tr.ba-row');
    const fd = new FormData();
    fd.append('id', id);
    fd.append('module', module);

    fetch('delete_record.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (row) {
                    row.style.transition = 'opacity 0.2s';
                    row.style.opacity = '0';
                    setTimeout(() => { row.remove(); updateSelectedCount(); }, 200);
                } else {
                    location.reload();
                }
            } else {
                alert('Could not delete: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(() => alert('Network error while deleting. Please try again.'));
}

function toggleAmMenu(menuId, e) {
    e.stopPropagation();
    const trigger = e.currentTarget || e.target.closest('.am-trigger');
    document.querySelectorAll('.am-menu.open').forEach(m => { if (m.id !== menuId) m.classList.remove('open'); });
    const menu = document.getElementById(menuId);
    if (!menu) return;

    const willOpen = !menu.classList.contains('open');
    menu.classList.toggle('open');

    if (willOpen && trigger) {
        menu.style.visibility = 'hidden';
        menu.style.left = '0px'; menu.style.top = '0px';
        const btnRect = trigger.getBoundingClientRect();
        const menuRect = menu.getBoundingClientRect();
        const vw = window.innerWidth, vh = window.innerHeight, margin = 8;
        let top = btnRect.bottom + 4;
        let left = btnRect.right - menuRect.width;
        if (left + menuRect.width > vw - margin) left = vw - menuRect.width - margin;
        if (left < margin) left = margin;
        if (top + menuRect.height > vh - margin) {
            top = btnRect.top - menuRect.height - 4;
            if (top < margin) top = margin;
        }
        menu.style.top = top + 'px'; menu.style.left = left + 'px';
        menu.style.visibility = 'visible';
    }
}
document.addEventListener('click', function(e) {
    if (!e.target.closest('.am-wrap')) {
        document.querySelectorAll('.am-menu.open').forEach(m => m.classList.remove('open'));
    }
});
// passive:true lets the browser start scrolling immediately instead
// of waiting to see if this handler blocks it; the cheap querySelector
// check below skips the heavier querySelectorAll+forEach entirely when
// no menu is open, which is true for the vast majority of scroll events.
window.addEventListener('scroll', function(){
    if (!document.querySelector('.am-menu.open')) return;
    document.querySelectorAll('.am-menu.open').forEach(function(m){ m.classList.remove('open'); });
}, {capture: true, passive: true});
window.addEventListener('resize', function(){ document.querySelectorAll('.am-menu.open').forEach(m => m.classList.remove('open')); });
</script>
</body>
</html>