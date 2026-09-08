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

$user_id    = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'];
$activePage = 'purchase';

// ══════════════════════════════════════════════
// FIRMS DROPDOWN (Vyapar: ALL FIRMS / My Company)
// ══════════════════════════════════════════════
$userCompanies = [];
try {
    $stmt = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = ? ORDER BY company_name ASC");
    $stmt->execute([$user_id]);
    $userCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $userCompanies = [['id' => $company_id, 'company_name' => $_SESSION['company_name'] ?? 'My Company']];
}
$companyIds = array_column($userCompanies, 'id');
if (empty($companyIds)) $companyIds = [$company_id];

$firm = $_GET['firm'] ?? (string)$company_id;
if ($firm !== 'all' && in_array((int)$firm, $companyIds)) {
    $filterCompanyIds = [(int)$firm];
} else {
    $firm = 'all';
    $filterCompanyIds = $companyIds;
}

// ══════════════════════════════════════════════
// DATE RANGE FILTER (This Month / Last Month /
// This Quarter / This Year / Custom)
// ══════════════════════════════════════════════
$range = $_GET['range'] ?? 'this_month';
$today = new DateTime('today');

switch ($range) {
    case 'last_month':
        $from = (new DateTime('first day of last month'))->format('Y-m-d');
        $to   = (new DateTime('last day of last month'))->format('Y-m-d');
        break;
    case 'this_quarter':
        $q = intdiv((int)$today->format('n') - 1, 3);          // 0..3
        $qStartMonth = $q * 3 + 1;
        $from = $today->format('Y') . '-' . str_pad($qStartMonth, 2, '0', STR_PAD_LEFT) . '-01';
        $to   = (new DateTime($from))->modify('+2 months')->format('Y-m-t');
        break;
    case 'this_year':
        $from = $today->format('Y') . '-01-01';
        $to   = $today->format('Y') . '-12-31';
        break;
    case 'custom':
        $from = $_GET['from'] ?? $today->format('Y-m-01');
        $to   = $_GET['to']   ?? $today->format('Y-m-t');
        break;
    case 'this_month':
    default:
        $range = 'this_month';
        $from = $today->format('Y-m-01');
        $to   = $today->format('Y-m-t');
        break;
}

// Sanitize dates
$from = date('Y-m-d', strtotime($from));
$to   = date('Y-m-d', strtotime($to));

// ══════════════════════════════════════════════
// FETCH PURCHASE BILLS (filtered)
// ══════════════════════════════════════════════
$inPlaceholders = implode(',', array_fill(0, count($filterCompanyIds), '?'));
$params = array_merge($filterCompanyIds, [$from, $to]);

try {
    $stmt = $pdo->prepare("
        SELECT pu.id, pu.bill_number, pu.bill_date, pu.total_amount, pu.paid_amount, pu.payment_type,
               p.party_name
        FROM purchases pu
        LEFT JOIN parties p ON p.id = pu.party_id
        WHERE pu.company_id IN ($inPlaceholders)
          AND pu.bill_date BETWEEN ? AND ?
        ORDER BY pu.bill_date DESC, pu.id DESC
    ");
    $stmt->execute($params);
    $bills = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Most likely: purchases table is missing columns (payment_type etc.)
    // Run setup_purchase_tables.php once to add them, then reload.
    die("Purchase Bills setup incomplete: " . htmlspecialchars($e->getMessage()) .
        "<br><br>&#128073; Open <a href='setup_purchase_tables.php'>setup_purchase_tables.php</a> once to fix the database, then come back.");
}

$totalAmount = 0; $paidAmount = 0;
foreach ($bills as $b) {
    $totalAmount += (float)$b['total_amount'];
    $paidAmount  += (float)$b['paid_amount'];
}
$unpaidAmount = $totalAmount - $paidAmount;

// ══════════════════════════════════════════════
// EXCEL EXPORT (same filters) — ?export=excel
// Outputs an .xls Excel opens natively; works on
// shared hosting, no libraries needed.
// ══════════════════════════════════════════════
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $filename = 'Purchase_Bills_' . date('d-m-Y', strtotime($from)) . '_to_' . date('d-m-Y', strtotime($to)) . '.xls';
    header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo "\xEF\xBB\xBF"; // UTF-8 BOM so ₹ and party names render correctly
    echo "<table border='1'>";
    echo "<tr><th colspan='8' style='font-size:14px;'>Purchase Bills — " . date('d/m/Y', strtotime($from)) . " to " . date('d/m/Y', strtotime($to)) . "</th></tr>";
    echo "<tr><th>#</th><th>Date</th><th>Invoice No.</th><th>Party Name</th><th>Payment Type</th><th>Amount</th><th>Paid</th><th>Balance Due</th></tr>";
    $i = 0;
    foreach ($bills as $b) {
        $i++;
        $balance = (float)$b['total_amount'] - (float)$b['paid_amount'];
        echo "<tr>";
        echo "<td>$i</td>";
        echo "<td>" . date('d/m/Y', strtotime($b['bill_date'])) . "</td>";
        echo "<td>" . htmlspecialchars($b['bill_number'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($b['party_name'] ?? '—') . "</td>";
        echo "<td>" . htmlspecialchars($b['payment_type'] ?? '') . "</td>";
        echo "<td>" . number_format((float)$b['total_amount'], 2, '.', '') . "</td>";
        echo "<td>" . number_format((float)$b['paid_amount'], 2, '.', '') . "</td>";
        echo "<td>" . number_format($balance, 2, '.', '') . "</td>";
        echo "</tr>";
    }
    echo "<tr><th colspan='5' style='text-align:right;'>TOTAL</th><th>" . number_format($totalAmount, 2, '.', '') . "</th><th>" . number_format($paidAmount, 2, '.', '') . "</th><th>" . number_format($unpaidAmount, 2, '.', '') . "</th></tr>";
    echo "</table>";
    exit();
}

// Build the query string that carries current filters (for Excel link)
$exportQuery = http_build_query([
    'range' => $range, 'from' => $from, 'to' => $to, 'firm' => $firm, 'export' => 'excel'
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Purchase Bills — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<link rel="stylesheet" href="print-styles.css" media="print">
<style>
    .page-head{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;margin-bottom:14px;gap:10px;}
    .page-head h1{font-size:18px;font-weight:800;margin:0;}
    .page-head .head-actions{display:flex;gap:10px;grid-column:2;justify-self:center;}
    .btn-red{background:var(--red,#e5484d);color:#fff;border:none;border-radius:100px;padding:9px 18px;
        font-size:12.5px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px;
        box-shadow:0 2px 8px rgba(229,72,77,0.35);transition:box-shadow 0.2s, transform 0.2s, filter 0.2s;}
    .btn-red:hover{filter:brightness(.95);box-shadow:0 4px 14px rgba(229,72,77,0.5);transform:translateY(-1px);}

    .filter-bar{display:flex;align-items:center;gap:10px;padding:14px 20px;background:#fff;
        border:1px solid var(--border);border-radius:10px 10px 0 0;flex-wrap:wrap;}
    .filter-bar select, .filter-bar input[type=date]{
        border:1px solid var(--border);border-radius:6px;padding:8px 10px;font-size:12.5px;background:#fff;color:var(--text);}
    .between-lbl{color:var(--muted);font-size:12.5px;font-weight:600;}
    .filter-right{margin-left:auto;display:flex;align-items:center;gap:16px;flex-shrink:0;}
    .filter-right .export-btn{flex-shrink:0;}
    .icon-export{display:flex;flex-direction:column;align-items:center;gap:2px;font-size:10.5px;color:var(--muted);
        text-decoration:none;background:none;border:none;cursor:pointer;}
    .icon-export .ic{font-size:18px;}
    .icon-export:hover{color:var(--blue);}

    .summary-row{display:flex;align-items:center;gap:14px;padding:16px 20px;background:#fff;
        border-left:1px solid var(--border);border-right:1px solid var(--border);flex-wrap:wrap;}
    .sum-card{border-radius:8px;padding:12px 22px;font-size:12px;min-width:130px;}
    .sum-card .lbl{color:#3c4b64;margin-bottom:4px;}
    .sum-card .val{font-size:15px;font-weight:800;}
    .sum-paid{background:#d9f4ec;}
    .sum-unpaid{background:#dbeafe;}
    .sum-total{background:#fde9c8;}
    .sum-op{font-size:16px;font-weight:700;color:#8792a2;}

    .txn-head{display:flex;justify-content:space-between;align-items:center;padding:12px 20px 6px;background:#fff;
        border-left:1px solid var(--border);border-right:1px solid var(--border);}
    .txn-head .txn-title{font-size:11px;font-weight:700;color:var(--muted);letter-spacing:.06em;}
    .search-wrap input{width:260px;border:1px solid var(--border);border-radius:6px;padding:8px 12px;font-size:12.5px;}

    .tbl-wrap{background:#fff;border-left:1px solid var(--border);border-right:1px solid var(--border);overflow-x:auto;}
    .tbl{width:100%;border-collapse:collapse;font-size:12.5px;}
    .tbl th{background:#f7f9fc;color:var(--muted);text-transform:uppercase;font-size:10.5px;font-weight:700;
        text-align:left;padding:10px 14px;border-bottom:1px solid var(--border);white-space:nowrap;}
    .tbl td{padding:10px 14px;border-bottom:1px solid #f0f2f6;}
    .tbl tbody tr{cursor:pointer;}
    .tbl tbody tr:hover{background:#f7f9fc;}
    .num{text-align:right;font-variant-numeric:tabular-nums;}
    /* Keep Amount/Paid/Balance Due values aligned to the exact same right
       edge as their header text — table_filter.js adds extra right padding
       to filterable <th> cells for its filter icon, so without matching
       padding here the numbers drift left of their own column header. */
    #purchaseBillsTable thead th.num,
    #purchaseBillsTable tbody td.num {
        padding-top: 10px !important;
        padding-bottom: 10px !important;
        padding-left: 14px !important;
        padding-right: 14px !important;
    }
    .row-actions{display:flex;gap:10px;align-items:center;}
    .row-actions a{color:var(--muted);text-decoration:none;font-size:15px;}
    .row-actions a:hover{color:var(--blue);}

    .empty-big{text-align:center;padding:70px 20px;background:#fff;border-left:1px solid var(--border);border-right:1px solid var(--border);}
    .empty-big .illo{font-size:3.5rem;margin-bottom:16px;opacity:.5;}
    .empty-big p{color:var(--muted);font-size:12.5px;}

    .footer-totals{display:flex;justify-content:space-between;padding:14px 20px;background:#fff;
        border:1px solid var(--border);border-top:1px solid var(--border);border-radius:0 0 10px 10px;font-size:12.5px;font-weight:600;}

    @media screen and (max-width: 768px) {
        .page-head { grid-template-columns: 1fr; row-gap: 10px; text-align: center; }
        .page-head h1 { grid-column: 1; }
        .page-head .head-actions { grid-column: 1; width: 100%; }
        .page-head .head-actions .btn-red { width: 100%; justify-content: center; }

        .filter-bar { flex-direction: column; align-items: stretch; padding: 12px; }
        .filter-bar > div[style] { flex-wrap: wrap !important; }
        .filter-right { margin-left: 0 !important; width: 100%; justify-content: center; }
        #customDateWrap {
            max-width: 100% !important;
            width: 100% !important;
            height: auto !important;
            flex-direction: column !important;
            align-items: stretch !important;
            padding: 12px 14px !important;
            gap: 6px !important;
        }
        #customDateWrap .between-lbl, #customDateWrap .to-lbl { margin-bottom: 2px; margin-top: 4px; }
        #customDateWrap input[type="date"] {
            width: 100% !important;
            height: 40px !important;
            padding: 0 10px !important;
            background: #fff !important;
            border: 1px solid var(--border) !important;
            border-radius: 6px !important;
            box-sizing: border-box !important;
        }

        .summary-row { flex-direction: column; align-items: stretch; }
        .sum-card { width: 100%; box-sizing: border-box; }
        .sum-op { text-align: center; }

        .txn-head { flex-direction: column; align-items: stretch; gap: 8px; }
        .search-wrap input { width: 100%; box-sizing: border-box; }

        .footer-totals { flex-direction: column; gap: 6px; }
    }

    /* Print rules now live in the shared print-styles.css (linked in <head>)
       so every list page gets the same fix in one place — this page's own
       @media print block was removed since it only hid a few buttons and
       never fixed the table's scroll/min-width, which is what caused the
       small, cut-off "mobile widget" look when printing/exporting to PDF. */
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Purchase &amp; Expense</div>
        </div>
        <div class="content">

            <div class="page-head">
                <h1>Purchase Bills</h1>
                <div class="head-actions">
                    <a href="purchase_new.php" class="btn-red">＋ Add Purchase</a>
                </div>
            </div>

            <form method="GET" id="filterForm" class="filter-bar">
                <div style="display: flex; gap: 10px; flex: 1; min-width: 250px; flex-wrap: nowrap;">
                    <select name="range" id="rangeSelect" onchange="onRangeChange()" class="filter-pill fb-select" style="flex: 1; min-width: 0; width: auto !important; outline: none; cursor: pointer; padding: 0 14px; background: #f7f9fc; border: 1px solid var(--border); border-radius: 8px; height: 40px; font-family: inherit; font-size: 12.5px; box-sizing: border-box;">
                        <option value="this_month"   <?php if($range==='this_month')   echo 'selected'; ?>>This Month</option>
                        <option value="last_month"   <?php if($range==='last_month')   echo 'selected'; ?>>Last Month</option>
                        <option value="this_quarter" <?php if($range==='this_quarter') echo 'selected'; ?>>This Quarter</option>
                        <option value="this_year"    <?php if($range==='this_year')    echo 'selected'; ?>>This Year</option>
                        <option value="custom"       <?php if($range==='custom')       echo 'selected'; ?>>Custom</option>
                    </select>

                    <select name="firm" onchange="document.getElementById('filterForm').submit()" class="filter-pill fb-select" style="flex: 1; min-width: 0; width: auto !important; outline: none; cursor: pointer; padding: 0 14px; background: #f7f9fc; border: 1px solid var(--border); border-radius: 8px; height: 40px; font-family: inherit; font-size: 12.5px; box-sizing: border-box;">
                        <option value="all" <?php if($firm==='all') echo 'selected'; ?>>ALL FIRMS</option>
                        <?php foreach ($userCompanies as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php if((string)$firm === (string)$c['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($c['company_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="customDateWrap" style="display: <?php echo ($range === 'custom') ? 'flex' : 'none'; ?>; align-items: center; gap: 8px; padding: 0 14px; flex: 1 1 320px; max-width: 380px; background: #f7f9fc; border: 1px solid var(--border); border-radius: 8px; height: 40px; box-sizing: border-box;">
                    <span class="between-lbl" style="font-size: 12.5px; color: var(--muted); font-weight: 600;">Between</span>
                    <input type="date" name="from" id="fromDate" value="<?php echo $from; ?>" onchange="onCustomDate()" style="border: none; background: transparent; font-family: inherit; font-size: 12.5px; color: var(--text); outline: none; cursor: pointer;">
                    <span class="to-lbl" style="font-size:12px;color:var(--muted);">To</span>
                    <input type="date" name="to" id="toDate" value="<?php echo $to; ?>" onchange="onCustomDate()" style="border: none; background: transparent; font-family: inherit; font-size: 12.5px; color: var(--text); outline: none; cursor: pointer;">
                </div>

                <div class="filter-right export-toolbar" style="display: flex !important; flex-direction: row !important; align-items: center !important; gap: 10px !important; width: auto !important; flex-wrap: wrap !important; margin: 0 !important;">
                    <a class="export-btn export-btn-excel" href="purchase_bills_list.php?<?php echo $exportQuery; ?>" style="margin: 0 !important; width: auto !important; height: 40px !important; display: inline-flex !important; align-items: center !important; gap: 6px !important; border: 1px solid var(--border) !important; background: #fff !important; border-radius: 6px !important; font-size: 13px !important; font-weight: 600 !important; cursor: pointer !important; text-decoration: none !important;"><i class="ph ph-file-csv ic" style="color: #16a34a !important; font-size: 18px !important;"></i><span style="color: var(--text) !important;">Excel</span></a>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()" style="margin: 0 !important; width: auto !important; height: 40px !important; display: inline-flex !important; align-items: center !important; gap: 6px !important; border: 1px solid var(--border) !important; background: #fff !important; border-radius: 6px !important; font-size: 13px !important; font-weight: 600 !important; cursor: pointer !important;"><i class="ph ph-printer ic" style="color: #10B981 !important; font-size: 18px !important;"></i><span style="color: var(--text) !important;">Print</span></button>
                </div>
            </form>

            <!-- SUMMARY CARDS: Paid + Unpaid = Total -->
            <div class="summary-row">
                <div class="sum-card sum-paid">
                    <div class="lbl">Paid</div>
                    <div class="val">₹ <?php echo number_format($paidAmount, 2); ?></div>
                </div>
                <span class="sum-op">+</span>
                <div class="sum-card sum-unpaid">
                    <div class="lbl">Unpaid</div>
                    <div class="val">₹ <?php echo number_format($unpaidAmount, 2); ?></div>
                </div>
                <span class="sum-op">=</span>
                <div class="sum-card sum-total">
                    <div class="lbl">Total</div>
                    <div class="val">₹ <?php echo number_format($totalAmount, 2); ?></div>
                </div>
            </div>

            <div class="txn-head">
                <span class="txn-title">TRANSACTIONS</span>
                <div class="search-wrap">
                    <input type="text" id="searchInput" placeholder="&#128269; Search" oninput="filterBills()">
                </div>
            </div>

            <?php if (empty($bills)): ?>
                <div class="empty-big">
                    <div class="illo">&#128196;&#128196;</div>
                    <p>No data is available for Purchase Bills.<br>Please try again after making relevant changes.</p>
                </div>
            <?php else: ?>
                <div class="tbl-wrap">
                    <table class="tbl" id="purchaseBillsTable">
                        <thead><tr>
                            <th>Date</th>
                            <th>Invoice No.</th>
                            <th>Party Name</th>
                            <th>Payment Type</th>
                            <th class="num">Amount</th>
                            <th class="num">Paid</th>
                            <th class="num">Balance Due</th>
                            <th class="no-export"></th>
                        </tr></thead>
                        <tbody id="billsTbody">
                            <?php foreach ($bills as $b):
                                $balance = (float)$b['total_amount'] - (float)$b['paid_amount']; ?>
                            <tr data-id="<?php echo $b['id']; ?>" onclick="window.location.href='purchase_new.php?id=<?php echo $b['id']; ?>'" style="cursor:pointer;">
                                <td><?php echo date('d/m/Y', strtotime($b['bill_date'])); ?></td>
                                <td><?php echo htmlspecialchars($b['bill_number'] ?? ''); ?></td>
                                <td class="party-name-cell"><b><?php echo htmlspecialchars($b['party_name'] ?? '—'); ?></b></td>
                                <td><?php echo htmlspecialchars($b['payment_type'] ?? ''); ?></td>
                                <td class="num">₹ <?php echo number_format($b['total_amount'], 2); ?></td>
                                <td class="num">₹ <?php echo number_format($b['paid_amount'], 2); ?></td>
                                <td class="num" style="<?php echo $balance > 0 ? 'color:var(--red,#e5484d);font-weight:700;' : ''; ?>">
                                    ₹ <?php echo number_format($balance, 2); ?>
                                </td>
                                <td class="no-export"><?php echo actionMenu($b['id'], 'purchase', 'purchase_new.php?id='.$b['id'], 'purchase_print.php?id='.$b['id'], 'purchase_new.php?duplicate='.$b['id']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <div class="footer-totals">
                <span>Total Amount: <span style="color:var(--green,#1fa971);">₹ <?php echo number_format($totalAmount, 2); ?></span></span>
                <span>Balance Due: <span style="color:var(--red,#e5484d);">₹ <?php echo number_format($unpaidAmount, 2); ?></span></span>
            </div>

        </div>
    </div>
</div>


<?php include __DIR__ . '/action_menu_ui.php'; ?>
<script>
function onRangeChange(){
    const range = document.getElementById('rangeSelect').value;
    const wrap = document.getElementById('customDateWrap');
    if (range === 'custom') {
        wrap.style.display = 'flex';
    } else {
        wrap.style.display = 'none';
        document.getElementById('filterForm').submit();
    }
}

function onCustomDate(){
    document.getElementById('filterForm').submit();
}
</script>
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