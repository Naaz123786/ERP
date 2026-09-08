<?php
header('Content-Type: text/html; charset=UTF-8');
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('sale');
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
$activePage = 'sale';

// ── FIRMS DROPDOWN FILTER LOGIC ──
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

// ── DATE RANGE FILTER LOGIC ──
$range = $_GET['range'] ?? 'this_month';
$today = new DateTime('today');

switch ($range) {
    case 'last_month':
        $from = (new DateTime('first day of last month'))->format('Y-m-d');
        $to   = (new DateTime('last day of last month'))->format('Y-m-d');
        break;
    case 'this_quarter':
        $q = intdiv((int)$today->format('n') - 1, 3);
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
$from = date('Y-m-d', strtotime($from));
$to   = date('Y-m-d', strtotime($to));

// ── FETCH FILTERED CREDIT NOTES (Dynamic SQL) ──
$inPlaceholders = implode(',', array_fill(0, count($filterCompanyIds), '?'));
$params = array_merge($filterCompanyIds, [$from, $to]);

$stmt = $pdo->prepare("
    SELECT cn.id, cn.return_no, cn.return_date, cn.total_amount, cn.payment_type, p.party_name
    FROM credit_notes cn
    LEFT JOIN parties p ON p.id = cn.party_id
    WHERE cn.company_id IN ($inPlaceholders)
      AND cn.return_date BETWEEN ? AND ?
    ORDER BY cn.return_date DESC, cn.id DESC
");
$stmt->execute($params);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalAmount = array_sum(array_column($notes, 'total_amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Sale Return/Credit Note — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=20260715" rel="stylesheet">
<!-- &#128640; FLATPICKR (explicit CDN load — sidebar.php's shared auto-loader
     points at flatpickr.min.css/js, which don't exist anywhere on this
     server; every working module loads it explicitly from the CDN
     instead, e.g. sale_orders_list.php / delivery_challans_list.php) -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<style>
    .empty-big{text-align:center;padding:70px 20px;}
    .empty-big .illo{font-size:4rem;margin-bottom:18px;}
    .empty-big h3{font-size:15px;font-weight:700;color:var(--text);margin-bottom:6px;}
    .empty-big p{color:var(--muted);font-size:12.5px;margin-bottom:22px;max-width:420px;margin-left:auto;margin-right:auto;}

    /* Add Sale — solid blue, using the app's existing shared .btn-blue
       style (var(--blue)) rather than a new custom color. */

    /* Add Purchase — own red class (separate from Add Credit Note's
       purple below) so the two don't look identical. */
    .cn-purchase-btn { background: var(--red); color: #fff; }
    .cn-purchase-btn:hover { opacity: 0.9; }

    /* Add Credit Note — the main action on this page: solid purple
       background (previously this only had a purple shadow layered on
       top of the still-red .btn-red fill, which is why the button kept
       looking red) plus the glow/shadow for extra depth. !important is
       needed here specifically to override .btn-red's background,
       since both classes are present on the element. */
    .cn-primary-btn {
        background: #9333ea !important;
        color: #fff !important;
        font-weight: 700 !important;
        box-shadow: 0 4px 14px rgba(147, 51, 234, 0.45), 0 1px 3px rgba(0,0,0,0.1) !important;
        transition: box-shadow 0.2s, transform 0.2s, background 0.2s !important;
    }
    .cn-primary-btn:hover {
        background: #7e22ce !important;
        box-shadow: 0 6px 18px rgba(147, 51, 234, 0.6), 0 2px 4px rgba(0,0,0,0.12) !important;
        transform: translateY(-1px) !important;
    }

    /* This page has 3 topbar groups (title, secondary actions, primary
       actions) instead of the usual 2 (title, actions) — override the
       shared space-between so groups sit close on each side instead of
       spreading evenly across the whole row. */
    .topbar { justify-content: flex-start !important; }
    .cn-secondary-actions { display: flex; gap: 8px; align-items: center; margin-left: 16px; }
    .topbar-actions { margin-left: auto !important; }

    @media screen and (max-width: 768px) {
        .topbar { flex-wrap: wrap !important; }
        .cn-secondary-actions { margin-left: 0 !important; width: 100% !important; order: 3; }
        .cn-secondary-actions .btn { flex: 1; text-align: center; }
    }

    /* &#128640; DATE BOX ALWAYS VISIBLE LOGIC (same as sale_orders_list.php) */
    #customDateWrap { display: flex !important; align-items: center; gap: 10px; flex: 1 1 auto; max-width: 100%; }
    #customDateWrap .flatpickr-wrapper { flex: 1; width: 100%; display: block; }
    #customDateWrap input[type="text"], #customDateWrap input.flatpickr-input {
        width: 100% !important; height: 40px !important; min-height: 40px !important; padding: 0 10px !important; font-size: 13px !important; text-align: center !important;
        background: #fff !important; border: 1px solid var(--border) !important; border-radius: 8px !important;
        color: var(--text) !important; outline: none !important; cursor: pointer !important; box-sizing: border-box !important;
        font-family: inherit !important;
    }
    #customDateWrap input.flatpickr-input:focus { border-color: var(--blue) !important; }
    .to-text { color: var(--muted); font-weight: 600; flex-shrink: 0; }

    /* &#128640; FIX FLATPICKR CALENDAR MONTH & YEAR HEADER OVERLAP (same as sale_orders_list.php) */
    .flatpickr-calendar { width: 305px !important; padding: 6px !important; box-shadow: 0 10px 25px rgba(0,0,0,0.18) !important; }
    .flatpickr-months { display: flex !important; align-items: center !important; justify-content: space-between !important; }
    .flatpickr-current-month {
        position: relative !important; width: 100% !important; left: 0 !important;
        display: flex !important; align-items: center !important; justify-content: center !important;
        gap: 6px !important; padding: 0 !important; height: 36px !important;
    }
    .flatpickr-current-month .flatpickr-monthDropdown-months {
        display: inline-block !important; width: auto !important; min-width: 110px !important; max-width: 130px !important;
        height: 32px !important; min-height: 32px !important; padding: 0 6px !important; margin: 0 !important;
        font-size: 13.5px !important; font-weight: 700 !important; color: #0f172a !important;
        background: #f1f5f9 !important; border: 1px solid #cbd5e1 !important; border-radius: 6px !important;
        appearance: auto !important; -webkit-appearance: auto !important; cursor: pointer !important;
    }
    .flatpickr-current-month .numInputWrapper {
        display: inline-flex !important; width: 70px !important; min-width: 70px !important;
        height: 32px !important; min-height: 32px !important; margin: 0 !important;
        border: 1px solid #cbd5e1 !important; border-radius: 6px !important; background: #f1f5f9 !important;
    }
    .flatpickr-current-month .numInputWrapper input.cur-year {
        display: inline-block !important; width: 100% !important; height: 30px !important; min-height: 30px !important;
        padding: 0 4px !important; margin: 0 !important; font-size: 13.5px !important; font-weight: 700 !important;
        color: #0f172a !important; background: transparent !important; border: none !important;
        text-align: center !important; box-shadow: none !important;
    }

    .search-bar-wrap { position: relative; width: 100%; max-width: 320px; margin-bottom: 14px; }
    .search-bar-wrap span { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: 14px; color: #888; pointer-events: none; }
    .search-bar-wrap input { width: 100%; height: 40px; padding: 8px 16px 8px 36px; border: 1px solid var(--border); border-radius: 8px; font-size: 13px; box-sizing: border-box; outline: none; }

    .cn-table td, .cn-table th { padding: 12px 10px; }
    .cn-table .total-cell { font-weight: 600; }

    .list-footer { display: flex; justify-content: space-between; padding: 15px 20px; border-top: 1px solid var(--border); font-size: 13px; font-weight: 600; }
    .list-footer .total-val { color: #2e7d32; }

    @media screen and (max-width: 768px) {
        .filter-bar { padding: 14px; gap: 10px; }
        .fb-label { width: 100%; margin-bottom: 2px; }
        .filter-pill[name="range"], .filter-pill[name="firm"] { width: calc(50% - 5px) !important; margin: 0; }
        #customDateWrap {
            display: flex !important; width: 100% !important; max-width: 100% !important;
            flex-direction: row !important; align-items: center !important; justify-content: space-between !important;
            padding: 0 !important; margin-top: 6px !important; box-sizing: border-box !important;
        }
        .topbar-actions { flex-wrap: wrap !important; }
    }

    @media print {
        /* Hide everything by default, then explicitly re-show only the
           table — proven more reliable than listing individual elements
           to hide, since that approach lost to competing CSS elsewhere
           on other pages despite matching specificity. */
        html body * {
            visibility: hidden !important;
        }
        html body table.tbl,
        html body table.tbl * {
            visibility: visible !important;
        }
        html body table.tbl .no-export,
        html body table.tbl button,
        html body table.tbl svg,
        html body table.tbl [onclick] {
            visibility: hidden !important;
        }
        html body table.tbl {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            background: #fff !important;
        }
        table.tbl th,
        table.tbl td {
            background: #fff !important;
            box-shadow: none !important;
        }
        table.tbl tr {
            page-break-inside: avoid;
        }
        table.tbl thead {
            display: table-header-group;
        }
        html, body {
            background: #fff !important;
        }
    }
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Sale Return / Credit Note</div>
            <div class="cn-secondary-actions">
                <a href="sale_invoice_new.php" class="btn btn-blue">+ Add Sale</a>
                <a href="purchase_new.php" class="btn cn-purchase-btn">+ Add Purchase</a>
            </div>
            <div class="topbar-actions">
                <a href="credit_note_new.php" class="btn cn-primary-btn">+ Add Credit Note</a>
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('creditNotesTable','Credit_Notes')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
            </div>
        </div>
        <div class="content">

            <form method="GET" id="filterForm" class="filter-bar">
                <span class="fb-label" style="white-space: nowrap;">Filter by :</span>

                <div style="display: flex; gap: 10px; flex: 1; min-width: 250px; flex-wrap: nowrap;">
                    <select name="range" id="rangeSelect" onchange="onRangeChange()" class="filter-pill" style="flex: 1; min-width: 0; width: auto !important; cursor:pointer;">
                        <option value="this_month"   <?php if($range==='this_month')   echo 'selected'; ?>>This Month</option>
                        <option value="last_month"   <?php if($range==='last_month')   echo 'selected'; ?>>Last Month</option>
                        <option value="this_quarter" <?php if($range==='this_quarter') echo 'selected'; ?>>This Quarter</option>
                        <option value="this_year"    <?php if($range==='this_year')    echo 'selected'; ?>>This Year</option>
                        <option value="custom"       <?php if($range==='custom')       echo 'selected'; ?>>Custom</option>
                    </select>

                    <select name="firm" onchange="document.getElementById('filterForm').submit()" class="filter-pill" style="flex: 1; min-width: 0; width: auto !important; cursor:pointer;">
                        <option value="all" <?php if($firm==='all') echo 'selected'; ?>>All Firms</option>
                        <?php foreach ($userCompanies as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php if((string)$firm === (string)$c['id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($c['company_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="date-wrap" id="customDateWrap">
                    <input type="text" name="from" id="fromDate" value="<?php echo $from; ?>" placeholder="From Date">
                    <span class="to-text">To</span>
                    <input type="text" name="to" id="toDate" value="<?php echo $to; ?>" placeholder="To Date">
                </div>
            </form>

            <div class="card" style="padding:0;overflow:hidden;">
                <div style="padding: 15px; border-bottom: 1px solid var(--border);">
                    <div class="search-bar-wrap">
                        <span>&#128269;</span>
                        <input type="text" id="searchInput" placeholder="Search" oninput="filterLocalNotes()">
                    </div>
                </div>

                <?php if (empty($notes)): ?>
                    <div class="empty-big">
                        <div class="illo">&#128196;↩️</div>
                        <h3>No Credit Notes Yet</h3>
                        <p>Record sale returns here — they'll automatically adjust the party's balance.</p>
                        <a href="credit_note_new.php" class="btn cn-primary-btn" style="display:inline-flex;">+ Add Your First Credit Note</a>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="tbl cn-table" id="creditNotesTable">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Ref No.</th>
                                    <th>Party Name</th>
                                    <th>Category</th>
                                    <th>Type</th>
                                    <th>Total</th>
                                    <th class="no-export"></th>
                                </tr>
                            </thead>
                            <tbody id="notesTbody">
                                <?php $counter = 1; foreach ($notes as $n): ?>
                                <tr data-id="<?php echo $n['id']; ?>" onclick="window.location.href='credit_note_new.php?id=<?php echo $n['id']; ?>'" style="cursor:pointer;">
                                    <td><?php echo $counter++; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($n['return_date'])); ?></td>
                                    <td class="num"><?php echo htmlspecialchars($n['return_no']); ?></td>
                                    <td class="party-name-cell"><b><?php echo htmlspecialchars($n['party_name'] ?? '—'); ?></b></td>
                                    <td>—</td>
                                    <td><?php echo htmlspecialchars($n['payment_type']); ?></td>
                                    <td class="num total-cell">₹ <?php echo number_format($n['total_amount'], 2); ?></td>
                                    <td class="no-export"><?php echo actionMenu($n['id'], 'credit_note', 'credit_note_new.php?id='.$n['id'], 'credit_note_print.php?id='.$n['id'], 'credit_note_new.php?duplicate='.$n['id']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="list-footer">
                        <span>Total Amount: <span class="total-val" id="totalAmountSpan">₹ <?php echo number_format($totalAmount, 2); ?></span></span>
                        <span>Balance: ₹ 0.00</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/action_menu_ui.php'; ?>
<script>
function onRangeChange(){
    document.getElementById('filterForm').submit();
}

function onCustomDate(){
    const rangeSel = document.getElementById('rangeSelect');
    if (rangeSel) rangeSel.value = 'custom';
    document.getElementById('filterForm').submit();
}

function filterLocalNotes() {
    const input = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#notesTbody tr');
    let displayTotal = 0;

    rows.forEach(row => {
        const partyName = row.querySelector('.party-name-cell').innerText.toLowerCase();
        if (partyName.includes(input)) {
            row.style.display = '';
            const valStr = row.querySelector('.total-cell').innerText.replace(/[^0-9.-]+/g, "");
            displayTotal += parseFloat(valStr) || 0;
        } else {
            row.style.display = 'none';
        }
    });

    document.getElementById('totalAmountSpan').innerText = '₹ ' + displayTotal.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}
</script>
</body>
</html>