<?php
session_start();
require_once 'db.php';

// ── INLINE SVG ICONS ──
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'edit'    => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
        'package' => '<line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        'share'   => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}

// 🚀 ACTION MENU INTEGRATED WITH WHATSAPP ENGINE
function actionMenu(int $id, string $module, string $editUrl, string $printUrl = '', string $status = 'open', string $phoneNo = '', string $refNo = '', float $totalAmount = 0.0, string $partyId = '', string $partyName = '', string $token = ''): string
{
    $ddId = 'am-dd-sale-order-' . $id;

    $opts = [];
    $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($editUrl) . "' onclick='event.stopPropagation()'>" . svg('edit',16,'#3b82f6') . "<span>View / Edit</span></a>";
    
    if ($printUrl) {
        $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); window.open(\"" . htmlspecialchars($printUrl) . "\", \"_blank\", \"noopener\")'>" . svg('print',16,'#10b981') . "<span>Print</span></a>";
    }

    $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); shareDocumentWhatsApp(" . json_encode($phoneNo) . ", " . json_encode($refNo) . ", " . json_encode($totalAmount) . ", " . json_encode($id) . ", " . json_encode($partyId) . ", " . json_encode($partyName) . ", this, " . json_encode($token) . ", \"sale_order\")'>" . svg('share',16,'#16a34a') . "<span>Share</span></a>";

    if ($module === 'sale_order') {
        $opts[] = "<a class='am-item am-safe-item' href='delivery_challan_new.php?from_order={$id}' onclick='event.stopPropagation()'>" . svg('package',16,'#f59e0b') . "<span>Make Delivery Challan</span></a>";
    }

    $opts[] = "<div class='am-divider'></div>";
    $opts[] = "<button class='am-item am-safe-item am-delete' onclick=\"event.stopPropagation();confirmDelete({$id},'{$module}')\" style='color:#ef4444;'>" . svg('trash',16,'#ef4444') . "<span>Delete</span></button>";

    $items = implode("\n", $opts);

    $convertBtn = $status === 'converted'
        ? '<span style="background:#f3f4f6; color:#9ca3af; border:1px solid #e5e7eb; padding:6px 12px; border-radius:6px; font-size:12.5px; font-weight:700; display:inline-flex; align-items:center; cursor:not-allowed;">✓ Converted</span>'
        : '<a href="sale_invoice_new.php?from_order=' . $id . '" style="background:#eef4ff; color:#2563eb; border:1px solid #bfdbfe; padding:6px 12px; border-radius:6px; font-size:12.5px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; transition:all 0.2s;" onmouseover="this.style.background=\'#2563eb\'; this.style.color=\'#fff\';" onmouseout="this.style.background=\'#eef4ff\'; this.style.color=\'#2563eb\';">🛍️ Convert to Sale</a>';

    return <<<HTML
<div style="display:flex; align-items:center; justify-content:flex-end; gap:8px; white-space:nowrap;" onclick="event.stopPropagation()">
    {$convertBtn}
    <div class="am-wrap" onclick="event.stopPropagation()">
        <button class="am-trigger" data-target="{$ddId}" onclick="event.stopPropagation();toggleMenu(this)" title="More actions">⋮</button>
        <div class="am-dropdown" id="{$ddId}">
            {$items}
        </div>
    </div>
</div>
HTML;
}

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

try {
    $pdo->exec("ALTER TABLE sale_orders ADD COLUMN status ENUM('open','converted') NOT NULL DEFAULT 'open'");
} catch (Exception $e) {}

$user_id = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'];
$activePage = 'sale';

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

$inPlaceholders = implode(',', array_fill(0, count($filterCompanyIds), '?'));
$params = array_merge($filterCompanyIds, [$from, $to]);

// 🚀 UPDATED QUERY TO FETCH PHONE NUMBER AND PARTY DETAILS
$stmt = $pdo->prepare("
    SELECT e.id, e.order_no, e.order_date, e.total_amount, e.status, e.party_id, p.party_name, p.phone_number,
           COALESCE((SELECT SUM(soi.qty) FROM sale_order_items soi WHERE soi.order_id = e.id), 0) AS total_qty
    FROM sale_orders e
    LEFT JOIN parties p ON p.id = e.party_id
    WHERE e.company_id IN ($inPlaceholders)
      AND e.order_date BETWEEN ? AND ?
    ORDER BY e.order_date DESC, e.id DESC
");
$stmt->execute($params);
$sale_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch computed stock for all products across selected companies
$itemStocks = [];
$stockStmt = $pdo->prepare("
    SELECT i.id, i.item_name, i.item_type,
        (i.opening_qty
            + COALESCE((SELECT SUM(qty) FROM purchase_items WHERE item_id = i.id), 0)
            - COALESCE((SELECT SUM(qty) FROM sale_items WHERE item_id = i.id), 0)
            + COALESCE((SELECT SUM(qty) FROM credit_note_items WHERE item_id = i.id), 0)
            - COALESCE((SELECT SUM(qty) FROM debit_note_items WHERE item_id = i.id), 0)
            - COALESCE((SELECT SUM(qty) FROM delivery_challan_items WHERE item_id = i.id), 0)
        ) AS current_stock
    FROM items i
    WHERE i.company_id IN ($inPlaceholders)
");
$stockStmt->execute($filterCompanyIds);
foreach ($stockStmt->fetchAll(PDO::FETCH_ASSOC) as $it) {
    $itemStocks[$it['id']] = [
        'name' => $it['item_name'],
        'type' => $it['item_type'],
        'stock' => (float)$it['current_stock']
    ];
}

// Fetch items for each sale order and check for stock issues
$soItemsStmt = $pdo->prepare("SELECT item_id, item_name, qty FROM sale_order_items WHERE order_id = ?");
foreach ($sale_orders as &$so) {
    if ($so['status'] === 'converted') {
        $so['has_stock_issue'] = false;
        $so['stock_issues'] = [];
        continue;
    }

    $soItemsStmt->execute([$so['id']]);
    $soItems = $soItemsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasStockIssue = false;
    $issues = [];
    
    foreach ($soItems as $item) {
        $itemId = $item['item_id'];
        $orderQty = (float)$item['qty'];
        
        $stockInfo = $itemStocks[$itemId] ?? null;
        if ($stockInfo && $stockInfo['type'] === 'product') {
            $currentStock = $stockInfo['stock'];
            if ($currentStock < $orderQty) {
                $hasStockIssue = true;
                $shortfall = $orderQty - $currentStock;
                $issues[] = [
                    'name' => $item['item_name'],
                    'ordered' => $orderQty,
                    'available' => $currentStock,
                    'shortfall' => $shortfall
                ];
            }
        }
    }
    $so['has_stock_issue'] = $hasStockIssue;
    $so['stock_issues'] = $issues;
}
unset($so);

$totalOrdersAmount = array_sum(array_column($sale_orders, 'total_amount'));

// 🚀 Fetch Shared Invoices Logs
$sharedInvoices = [];
if (!empty($sale_orders)) {
    try {
        $docIds = array_column($sale_orders, 'id');
        $idsPH = implode(',', array_fill(0, count($docIds), '?'));
        $shStmt = $pdo->prepare("SELECT sale_id, MAX(sent_at) AS last_sent FROM whatsapp_send_log WHERE message_type = 'sale_order' AND sale_id IN ($idsPH) GROUP BY sale_id");
        $shStmt->execute($docIds);
        foreach ($shStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $sharedInvoices[(int) $row['sale_id']] = $row['last_sent'];
        }
    } catch (Exception $e) { }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Sale Order — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">

<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#0f172a">

<script src="https://unpkg.com/@phosphor-icons/web"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<style>
    .filter-bar{display:flex;gap:10px;align-items:center;padding:14px 20px;background:#fff;border:1px solid var(--border);border-radius:10px;margin-bottom:16px;font-size:12.5px; flex-wrap:wrap;}
    .filter-pill{background:#f7f9fc;border:1px solid var(--border);border-radius:8px;padding:8px 14px;color:var(--text);font-family:inherit;font-size:12.5px; outline:none;}
    .stat-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 22px;margin-bottom:16px;max-width:340px;}
    .stat-label{font-size:11.5px;color:var(--muted);display:flex;justify-content:space-between;align-items:center;}
    .stat-value{font-size:22px;font-weight:800;color:var(--text);margin:6px 0 10px;}
    .stat-sub{font-size:11.5px;color:var(--muted);display:flex;gap:16px;}
    .stat-sub b{color:var(--text);}
    .empty-big{text-align:center;padding:60px 20px;}
    .empty-big .icon{font-size:3rem;margin-bottom:14px;}
    .btn-red{background:#e5484d;color:#fff;}
    .btn-red:hover{background:#c93d42;}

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

    .flatpickr-calendar { width: 305px !important; padding: 6px !important; box-shadow: 0 10px 25px rgba(0,0,0,0.18) !important; z-index:999999!important;}
    
    .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 8px; display: block; border: 1px solid var(--border); background: #fff; margin-bottom: 24px; }
    
    table.tbl { display: table !important; width: 100% !important; min-width: 900px !important; border-collapse: collapse !important; table-layout: auto !important; margin: 0 !important; }
    table.tbl thead { display: table-header-group !important; }
    table.tbl tbody { display: table-row-group !important; }
    table.tbl tr { display: table-row !important; }
    table.tbl th, table.tbl td { display: table-cell !important; white-space: nowrap !important; padding: 14px 16px !important; vertical-align: middle !important; border-bottom: 1px solid #f1f5f9 !important; font-size: 13.5px !important; color: var(--text) !important; }
    
    table.tbl th { background: #f8fafc !important; color: var(--muted) !important; font-size: 11px !important; font-weight: 700 !important; text-transform: uppercase !important; text-align: left; }

    /* ========================================================= */
    /* 🚀 ALIGNMENTS FOR QTY (CENTER) & TOTAL (RIGHT)            */
    /* ========================================================= */
    
    table.tbl th.strict-right, 
    table.tbl td.strict-right { text-align: right !important; padding-right: 36px !important; }
    table.tbl th.strict-right > div { display: flex !important; justify-content: flex-end !important; align-items: center !important; width: 100% !important; }
    table.tbl th.strict-right .tf-filter-icon,
    table.tbl th.strict-right [class*="filter"],
    table.tbl th.strict-right .th-filter-btn { order: -1 !important; margin-right: 8px !important; margin-left: 0 !important; position: static !important; transform: none !important; }

    table.tbl th.strict-center, 
    table.tbl td.strict-center { text-align: center !important; padding-left: 10px !important; padding-right: 10px !important; }
    table.tbl th.strict-center > div { display: flex !important; justify-content: center !important; align-items: center !important; width: 100% !important; }
    table.tbl th.strict-center .tf-filter-icon,
    table.tbl th.strict-center [class*="filter"],
    table.tbl th.strict-center .th-filter-btn { order: -1 !important; margin-right: 6px !important; margin-left: 0 !important; position: static !important; transform: none !important; }

    table.tbl th.action-header { text-align: right !important; }
    table.tbl th.action-header > div { display: flex !important; justify-content: flex-end !important; align-items: center !important; width: 100% !important; }
    table.tbl th.no-filter .tf-filter-icon, 
    table.tbl th.no-filter [class*="filter"],
    table.tbl th.no-filter .th-filter-btn { display: none !important; pointer-events: none !important; }

    /* 🚀 ACTION MENU CSS FOR DROPDOWN */
    .am-wrap { position:relative; display:flex; align-items:center; justify-content:center; }
    .am-trigger { background:none; border:none; color:#64748b; cursor:pointer; width:34px; height:34px; display:flex; align-items:center; justify-content:center; border-radius:6px; transition:background 0.15s; padding:0; margin:0 auto; font-size:22px; font-weight:700;}
    .am-trigger:hover { background:#f1f5f9; color:#0f172a; }
    .am-dropdown {
        display:none; position:fixed; z-index:99999;
        background:#fff; border:1px solid #e8edf3; border-radius:10px;
        box-shadow:0 8px 24px rgba(0,0,0,0.13);
        min-width:210px; width:max-content; padding:4px 0;
    }
    .am-dropdown.am-open { display:block; animation:amFadeIn .12s ease; }
    @keyframes amFadeIn { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:translateY(0); } }

    a.am-safe-item, button.am-safe-item {
        display: flex !important; flex-direction: row !important; align-items: center !important; justify-content: flex-start !important;
        gap: 12px !important; padding: 10px 16px !important; font-size: 13.5px !important; font-weight: 600 !important;
        text-decoration: none !important; background: none !important; border: none !important; width: 100% !important;
        text-align: left !important; cursor: pointer !important; box-sizing: border-box !important; height: auto !important; color:#374151;
    }
    a.am-safe-item:hover, button.am-safe-item:hover { background: #f8fafc !important; color: #1d4ed8 !important; }
    a.am-safe-item::before, a.am-safe-item::after { display: none !important; content: none !important; }
    a.am-safe-item span, button.am-safe-item span { display: inline-block !important; font-size: 13.5px !important; line-height: 1 !important; margin: 0 !important; padding: 0 !important; color: inherit !important; font-weight: 600 !important; }
    .am-delete:hover { background:#fef2f2 !important; color:#ef4444 !important; }
    .am-divider { height:1px; background:#f1f5f9; margin:4px 0; }

    .am-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:999999; align-items:center; justify-content:center; }
    .am-overlay.am-show { display:flex; }
    .am-confirm-box { background:#fff; border-radius:14px; padding:32px 28px 24px; max-width:380px; width:90%; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,.2); }
    .am-confirm-box h3 { margin:0 0 10px; font-size:17px; color:#111; }
    .am-confirm-box p  { margin:0 0 24px; font-size:13px; color:#6b7280; line-height:1.6; }
    .am-confirm-actions { display:flex; gap:12px; justify-content:center; }
    .am-btn-cancel { padding:10px 24px; border:1px solid #d1d5db; background:#fff; color:#374151; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; }
    .am-btn-delete { padding:10px 24px; border:none; background:#dc2626; color:#fff; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; }
    .am-btn-delete:hover { background:#b91c1c; }
    .am-btn-delete:disabled { background:#f87171; cursor:not-allowed; }
    tr.am-deleting { transition:opacity .25s, transform .25s; opacity:0; }

    @media screen and (max-width: 768px) {
        .filter-bar { padding: 14px; gap: 10px; }
        .fb-label { width: 100%; margin-bottom: 2px; }
        .filter-pill[name="range"], .filter-pill[name="firm"] { width: calc(50% - 5px) !important; margin: 0; }
        #customDateWrap {
            display: flex !important; width: 100% !important; max-width: 100% !important; 
            flex-direction: row !important; align-items: center !important; justify-content: space-between !important;
            padding: 0 !important; margin-top: 6px !important; box-sizing: border-box !important;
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
            <div class="topbar-title">Sale Order</div>
            <div class="topbar-actions">
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('saleOrdersTable','Sale_Orders')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <a href="sale_order_new.php" class="btn btn-red">+ Add Sale Order</a>
            </div>
        </div>
        <div class="content">
            <!-- DYNAMIC FILTER BAR -->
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

                <!-- DATE BOX ALWAYS VISIBLE -->
                <div class="date-wrap" id="customDateWrap">
                    <input type="text" name="from" id="fromDate" value="<?php echo $from; ?>" placeholder="From Date">
                    <span class="to-text">To</span>
                    <input type="text" name="to" id="toDate" value="<?php echo $to; ?>" placeholder="To Date">
                </div>
            </form>

            <div class="stat-card">
                <div class="stat-label">Total Sale Orders</div>
                <div class="stat-value">₹ <?php echo number_format($totalOrdersAmount, 2); ?></div>
                <div class="stat-sub">
                    <span><b><?php echo count($sale_orders); ?></b> sale order<?php echo count($sale_orders) == 1 ? '' : 's'; ?> this period</span>
                </div>
            </div>
            
            <div class="card" style="padding:0;overflow:hidden; border:none; box-shadow:none;">
                <?php if (empty($sale_orders)): ?>
                    <div class="empty-big">
                        <div class="icon">📋</div>
                        <div style="font-weight:600;margin-bottom:4px;">No Transactions to show</div>
                        <div style="color:var(--muted);font-size:12.5px;margin-bottom:18px;">You haven't added any transactions yet.</div>
                        <a href="sale_order_new.php" class="btn btn-red" style="display:inline-flex;">+ Add Sale Order</a>
                    </div>
                <?php else: ?>
                
                <div class="table-responsive" style="padding:0;">
                    <!-- 🚀 Reverted to strict 6 columns so table_filter.js can naturally insert the checkboxes -->
                    <table class="tbl" id="saleOrdersTable">
                        <thead><tr>
                            <th style="min-width: 100px;">Order No.</th>
                            <th style="min-width: 120px;">Date</th>
                            <th style="min-width: 160px;">Party</th>
                            <th class="strict-center" style="min-width: 90px;">Qty</th>
                            <th class="strict-right" style="min-width: 140px;">Total</th>
                            <th class="action-header no-export no-filter" data-no-filter="true" style="min-width: 200px; padding-right: 24px;">Action</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($sale_orders as $so): ?>
                            <tr data-id="<?php echo $so['id']; ?>" onclick="window.location.href='sale_order_new.php?id=<?php echo $so['id']; ?>'" style="cursor:pointer;">
                                <td class="num" style="font-weight:700;">
                                    <?php echo htmlspecialchars($so['order_no']); ?>
                                    <?php if ($so['status'] === 'open'): ?>
                                        <?php if ($so['has_stock_issue']): ?>
                                            <span class="so-stock-badge-status" data-order-id="<?php echo $so['id']; ?>">⏳ Pending</span>
                                        <?php else: ?>
                                            <span class="so-stock-badge-status badge-ready">✅ Ready</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="so-stock-badge-status" style="background:#f3f4f6; color:#9ca3af; border:1px solid #e5e7eb;">Converted</span>
                                    <?php endif; ?>
                                    
                                    <!-- 🚀 WhatsApp Shared Status Chip -->
                                    <?php if (isset($sharedInvoices[(int) $so['id']])): ?>
                                        <span class="chip chip-shared" style="display:inline-block;margin-left:6px;font-size:10.5px;font-weight:800;padding:3px 9px;border-radius:20px;background:#E4F1EC;color:#0E6E59;vertical-align:middle;" title="Last shared <?php echo htmlspecialchars(date('d M, g:i A', strtotime($sharedInvoices[(int) $so['id']]))); ?>">✓ Shared</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($so['order_date'])); ?></td>
                                <td>
                                    <b><?php echo htmlspecialchars($so['party_name'] ?? '—'); ?></b>
                                    <?php if ($so['status'] === 'open' && $so['has_stock_issue']): ?>
                                        <div class="so-stock-warning-container" data-order-id="<?php echo $so['id']; ?>" onclick="event.stopPropagation();">
                                            <div class="so-stock-warning-msg">
                                                <?php foreach ($so['stock_issues'] as $issue): ?>
                                                    <span style="color:#c5221f; background:#fce8e6; border: 1px solid #f9c3bf; padding:2px 6px; border-radius:4px; font-weight:700; display:inline-block; font-size:11.5px; margin-top:2px;">
                                                        ⚠️ <?php echo htmlspecialchars($issue['name']); ?> (Short: <?php echo $issue['shortfall']; ?>)
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                            <div class="so-stock-actions" style="margin-top:4px;">
                                                <!-- Action buttons rendered via client JS -->
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="num strict-center"><?php echo number_format($so['total_qty'], ($so['total_qty'] == (int)$so['total_qty']) ? 0 : 2); ?></td>
                                <td class="num strict-right">₹ <?php echo number_format($so['total_amount'], 2); ?></td>
                                <td class="align-right no-export" style="padding-right: 24px;" onclick="event.stopPropagation();">
                                    <?php 
                                    $token = md5($so['id'] . $company_id . 'SuccessWorks2026');
                                    echo actionMenu($so['id'], 'sale_order', 'sale_order_new.php?id='.$so['id'], 'sale_order_print.php?id='.$so['id'], $so['status'] ?? 'open', $so['phone_number'] ?? '', $so['order_no'], (float)$so['total_amount'], (string)($so['party_id'] ?? ''), $so['party_name'] ?? '', $token); 
                                    ?>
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
</div>

<div class="am-overlay" id="amOverlay">
    <div class="am-confirm-box">
        <h3>🗑️ Delete Record?</h3>
        <p>This action cannot be undone.<br>The entry will be permanently removed.</p>
        <div class="am-confirm-actions">
            <button class="am-btn-cancel" onclick="amCloseConfirm()">Cancel</button>
            <button class="am-btn-delete" id="amConfirmBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
// 🚀 JAVASCRIPT FIX TO REMOVE THE SOLID RED BOX AND RESTORE "DELETE SELECTED" TEXT
document.addEventListener("DOMContentLoaded", function() {
    const observer = new MutationObserver(() => {
        // Find all Cancel buttons inside the injected bulk toolbar
        const cancelBtns = Array.from(document.querySelectorAll('button')).filter(b => b.innerText.toLowerCase().includes('cancel'));
        
        cancelBtns.forEach(cb => {
            // The delete button is always placed right before the cancel button in the toolbar
            const deleteBtn = cb.previousElementSibling;
            if (deleteBtn && deleteBtn.tagName === 'BUTTON') {
                // Strip the solid red background and make it a clean outlined button
                deleteBtn.style.setProperty('background-color', 'transparent', 'important');
                deleteBtn.style.setProperty('border', '1px solid #ef4444', 'important');
                deleteBtn.style.setProperty('color', '#ef4444', 'important');
                deleteBtn.style.setProperty('box-shadow', 'none', 'important');
                
                // If the text has disappeared, force inject it
                if (deleteBtn.innerText.trim() === '') {
                    deleteBtn.innerHTML = '🗑️ Delete Selected';
                }
            }
        });
    });
    // Watch the page for the moment the table_filter.js plugin injects the toolbar
    observer.observe(document.body, { childList: true, subtree: true });
});

document.addEventListener("DOMContentLoaded", function() {
    if (typeof flatpickr !== 'undefined') {
        flatpickr("#fromDate, #toDate", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            disableMobile: true,
            onChange: function() { onCustomDate(); }
        });
    }
});

function onRangeChange(){
    document.getElementById('filterForm').submit();
}

function onCustomDate(){
    const f = document.getElementById('fromDate').value;
    const t = document.getElementById('toDate').value;
    if(f && t) { 
        document.getElementById('rangeSelect').value = 'custom';
        document.getElementById('filterForm').submit(); 
    }
}

function toggleAction(e, id) {
    e.stopPropagation();
    document.querySelectorAll('.action-menu-box').forEach(b => { if(b.id !== id) b.classList.remove('open'); });
    const menu = document.getElementById(id);
    const rect = e.target.getBoundingClientRect();
    menu.style.top = (rect.bottom + 4) + 'px';
    menu.style.right = (window.innerWidth - rect.right) + 'px';
    menu.style.left = 'auto';
    menu.classList.toggle('open');
}
document.addEventListener('click', () => {
    document.querySelectorAll('.action-menu-box').forEach(b => b.classList.remove('open'));
});
document.querySelector('.table-responsive')?.addEventListener('scroll', () => {
    if (!document.querySelector('.action-menu-box.open')) return;
    document.querySelectorAll('.action-menu-box').forEach(b => b.classList.remove('open'));
}, {passive: true});
</script>

<script>
(function () {
    function getRows() {
        var rows = document.querySelectorAll(
            'table.tbl tbody tr[data-id], table.vy-table tbody tr[data-id], ' +
            'table.tbl tbody tr.trans-row, table.tbl tbody tr.clickable, ' +
            '.acct-card'
        );
        return Array.prototype.filter.call(rows, function (r) {
            return r.offsetParent !== null; 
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

<script>
// Action Menu Engine
function toggleMenu(btn) {
    const dd = btn.nextElementSibling;
    const wasOpen = dd.classList.contains('am-open');
    amCloseAll();
    if (wasOpen) return;

    dd.style.visibility = 'hidden';
    dd.classList.add('am-open');
    _amAnyOpen = true;
    const ddRect  = dd.getBoundingClientRect();
    const btnRect = btn.getBoundingClientRect();

    const ddWidth  = ddRect.width  || 210;
    const ddHeight = ddRect.height || 200;

    let left = btnRect.right - ddWidth;
    if (left < 8) left = 8;
    if (left + ddWidth > window.innerWidth - 8) left = window.innerWidth - ddWidth - 8;

    let top = btnRect.bottom + 4;
    if (top + ddHeight > window.innerHeight - 8) {
        top = btnRect.top - ddHeight - 4;
        if (top < 8) top = 8;
    }

    dd.style.left = left + 'px';
    dd.style.top  = top + 'px';
    dd.style.visibility = 'visible';
}

var _amAnyOpen = false;
function amCloseAll() {
    if (!_amAnyOpen) return;
    document.querySelectorAll('.am-dropdown.am-open').forEach(d => {
        d.classList.remove('am-open');
        d.style.visibility = '';
    });
    _amAnyOpen = false;
}
document.addEventListener('click', function(e) {
    if (!e.target.closest('.am-wrap')) {
        document.querySelectorAll('.am-dropdown.am-open').forEach(d => {
            d.classList.remove('am-open');
            d.style.visibility = '';
        });
    }
});

window.addEventListener('scroll', amCloseAll, {capture: true, passive: true});
window.addEventListener('resize', amCloseAll);

let _amId = null, _amModule = null;
function confirmDelete(id, module) {
    amCloseAll();
    _amId = id; _amModule = module;
    document.getElementById('amOverlay').classList.add('am-show');
}
function amCloseConfirm() {
    document.getElementById('amOverlay').classList.remove('am-show');
    const btn = document.getElementById('amConfirmBtn');
    btn.textContent = 'Yes, Delete'; btn.disabled = false;
    _amId = _amModule = null;
}
document.getElementById('amConfirmBtn').addEventListener('click', function () {
    if (!_amId || !_amModule) return;
    const btn = this; btn.textContent = 'Deleting…'; btn.disabled = true;

    const fd = new FormData();
    fd.append('id', _amId);
    fd.append('module', _amModule);

    fetch('delete_record.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = document.querySelector('tr[data-id="' + _amId + '"]');
                if (row) {
                    row.classList.add('am-deleting');
                    setTimeout(() => { row.remove(); }, 280);
                } else { location.reload(); }
                amCloseConfirm();
            } else {
                alert('Could not delete: ' + (data.error || 'Unknown error'));
                btn.textContent = 'Yes, Delete'; btn.disabled = false;
            }
        }).catch(() => {
            alert('Network error — please try again.');
            btn.textContent = 'Yes, Delete'; btn.disabled = false;
        });
});

window.setStockDecision = function(event, id, value) {
    if (event) event.stopPropagation();
    let localStockDecisions = {};
    try {
        localStockDecisions = JSON.parse(localStorage.getItem('local_stock_decisions') || '{}');
    } catch(e) {}

    if (value === 'reset') {
        delete localStockDecisions[id];
    } else {
        localStockDecisions[id] = value;
    }

    try {
        localStorage.setItem('local_stock_decisions', JSON.stringify(localStockDecisions));
    } catch(e) {}

    updateOrderRowUI(id);
};

window.updateOrderRowUI = function(id) {
    let localStockDecisions = {};
    try {
        localStockDecisions = JSON.parse(localStorage.getItem('local_stock_decisions') || '{}');
    } catch(e) {}

    const containers = document.querySelectorAll(`.so-stock-warning-container[data-order-id="${id}"]`);
    const badges = document.querySelectorAll(`.so-stock-badge-status[data-order-id="${id}"]`);
    const decision = localStockDecisions[id];
    
    containers.forEach(container => {
        const actionsDiv = container.querySelector('.so-stock-actions');
        if (!actionsDiv) return;
        
        if (decision === 'dispatch') {
            actionsDiv.innerHTML = `<span class="so-stock-badge-status badge-ready">✅ Ready <span class="so-stock-reset" onclick="setStockDecision(event, ${id}, 'reset')">Change</span></span>`;
        } else if (decision === 'wait') {
            actionsDiv.innerHTML = `<span class="so-stock-badge-status badge-pending">⏳ Pending <span class="so-stock-reset" onclick="setStockDecision(event, ${id}, 'reset')">Change</span></span>`;
        } else {
            actionsDiv.innerHTML = `
                <span style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Stock available?</span>
                <button type="button" class="so-stock-btn so-stock-btn-yes" onclick="setStockDecision(event, ${id}, 'dispatch')">Yes</button>
                <button type="button" class="so-stock-btn so-stock-btn-no" onclick="setStockDecision(event, ${id}, 'wait')">No</button>
            `;
        }
    });
    
    badges.forEach(badge => {
        if (!badge.dataset.orderId) return;
        badge.className = 'so-stock-badge-status';
        if (decision === 'dispatch') {
            badge.classList.add('badge-ready');
            badge.textContent = '✅ Ready';
        } else {
            badge.classList.add('badge-pending');
            badge.textContent = '⏳ Pending';
        }
    });
};

window.updateAllOrderUIs = function() {
    document.querySelectorAll('.so-stock-warning-container').forEach(container => {
        const id = container.dataset.orderId;
        updateOrderRowUI(id);
    });
    document.querySelectorAll('.so-stock-badge-status').forEach(badge => {
        const id = badge.dataset.orderId;
        if (id) {
            updateOrderRowUI(id);
        }
    });
};

document.addEventListener('DOMContentLoaded', window.updateAllOrderUIs);
if (document.readyState === 'interactive' || document.readyState === 'complete') {
    window.updateAllOrderUIs();
}
</script>

<style>
.kb-row-active { outline: 2px solid #001a40; outline-offset: -2px; background-color: #eef2ff !important; }

.so-stock-warning-container {
    margin-top: 6px;
    font-family: inherit;
}
.so-stock-warning-msg {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-bottom: 6px;
}
.so-stock-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.so-stock-btn {
    border: 1px solid transparent;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
}
.so-stock-btn-yes {
    background: #e8f6ee;
    color: #1a7f4e;
    border-color: #b4e3c9;
}
.so-stock-btn-yes:hover {
    background: #d1f0db;
}
.so-stock-btn-no {
    background: #fce8e6;
    color: #c5221f;
    border-color: #f9c3bf;
}
.so-stock-btn-no:hover {
    background: #fad2cf;
}

.so-stock-badge-status {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 100px;
    font-size: 11px;
    font-weight: 700;
    text-transform: capitalize;
    margin-left: 6px;
}
.so-stock-badge-status.badge-pending {
    background: #fff3d6;
    color: #b45309;
}
.so-stock-badge-status.badge-ready {
    background: #e8f6ee;
    color: #1a7f4e;
}

.so-stock-reset {
    font-size: 10px;
    cursor: pointer;
    text-decoration: underline;
    margin-left: 6px;
    font-weight: normal;
    color: inherit;
}
.so-stock-reset:hover {
    color: #000;
}

    @media print {
        html body * { visibility: hidden !important; }
        html body table.tbl, html body table.tbl * { visibility: visible !important; }
        html body table.tbl .no-export, html body table.tbl button, html body table.tbl svg, html body table.tbl [onclick] { visibility: hidden !important; }
        html body table.tbl { position: absolute !important; left: 0 !important; top: 0 !important; width: 100% !important; background: #fff !important; }
        table.tbl th, table.tbl td { background: #fff !important; box-shadow: none !important; }
        table.tbl tr { page-break-inside: avoid; }
        table.tbl thead { display: table-header-group; }
        html, body { background: #fff !important; }
    }
</style>

<!-- 🚀 UNIVERSAL WHATSAPP ENGINE INCLUDED HERE 🚀 -->
<?php include 'includes/whatsapp_engine.php'; ?>

</body>
</html>