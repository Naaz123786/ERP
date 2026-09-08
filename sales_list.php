<?php
session_start();
require_once 'db.php';

// ── INLINE SVG ICONS ──
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'search'  => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
        'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'sort'    => '<path d="M3 6h18M7 12h10M11 18h2"/>',
        'filter'  => '<path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/>',
        'edit'    => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'copy'    => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
        'share'   => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}

function actionMenu(int $id, string $module, string $editUrl, string $printUrl, string $phoneNo, float $totalAmount, string $invoiceNumber, string $partyId, string $partyName, int $companyId): string
{
    $opts = [];
    $token = md5($id . $companyId . 'SuccessWorks2026');
    $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($editUrl) . "' onclick='event.stopPropagation()'>" . svg('edit',16,'#3b82f6') . "<span>View / Edit</span></a>";
    
    if ($printUrl) {
        $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); window.open(" . json_encode($printUrl) . ", \"_blank\", \"noopener\");'>" . svg('print',16,'#10b981') . "<span>Print</span></a>";
    }

    if ($module === 'sale') {
        $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); shareInvoiceWhatsApp(" . json_encode($phoneNo) . ", " . json_encode($invoiceNumber) . ", " . json_encode($totalAmount) . ", " . json_encode($id) . ", " . json_encode($partyId) . ", " . json_encode($partyName) . ", " . json_encode($token) . ")'>" . svg('share',16,'#16a34a') . "<span>Share</span></a>";
    }

    $opts[] = "<a class='am-item am-safe-item' href='sale_invoice_new.php?duplicate={$id}' onclick='event.stopPropagation()'>" . svg('copy',16,'#64748b') . "<span>Duplicate</span></a>";
    $opts[] = "<div class='am-divider'></div>";
    $opts[] = "<button class='am-item am-safe-item am-delete' onclick=\"event.stopPropagation();confirmDelete({$id},'{$module}')\" style='color:#ef4444;'>" . svg('trash',16,'#ef4444') . "<span>Delete</span></button>";

    $items = implode("\n", $opts);

    return <<<HTML
<div class="am-wrap" onclick="event.stopPropagation()">
    <button class="am-trigger" onclick="event.stopPropagation();toggleMenu(this)" title="More actions">⋮</button>
    <div class="am-dropdown">
        {$items}
    </div>
</div>
HTML;
}

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) { header("Location: select_company.php"); exit(); }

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

$stmt = $pdo->prepare("
    SELECT s.id, s.invoice_number, s.invoice_date, s.total_amount, s.paid_amount, s.payment_type, s.phone_no, s.party_id, p.phone_number, p.party_name
    FROM sales s 
    LEFT JOIN parties p ON p.id = s.party_id
    WHERE s.company_id IN ($inPlaceholders)
      AND s.invoice_date BETWEEN ? AND ?
    ORDER BY s.invoice_date DESC, s.id DESC
");
$stmt->execute($params);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalOrdersAmount = array_sum(array_column($invoices, 'total_amount'));

$sharedInvoices = [];
if (!empty($invoices)) {
    try {
        $saleIds = array_column($invoices, 'id');
        $idsPH = implode(',', array_fill(0, count($saleIds), '?'));
        $shStmt = $pdo->prepare("SELECT sale_id, MAX(sent_at) AS last_sent
                                  FROM whatsapp_send_log
                                  WHERE message_type = 'invoice' AND sale_id IN ($idsPH)
                                  GROUP BY sale_id");
        $shStmt->execute($saleIds);
        foreach ($shStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $sharedInvoices[(int) $row['sale_id']] = $row['last_sent'];
        }
    } catch (Exception $e) { }
}
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Sale Invoices — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet"><link href="app-layout.css" rel="stylesheet">
<style>
    .chip-shared { display:inline-block; margin-left:6px; font-size:10.5px; font-weight:800; padding:3px 9px; border-radius:20px; background:#E4F1EC; color:#0E6E59; white-space:nowrap; }
    .trans-toolbar { display:flex; align-items:center; gap:7px; padding:12px 20px; border-bottom:1px solid #f1f5f9; background:#fff; position:relative; border-radius:10px 10px 0 0; }
    .trans-title-lbl { font-size:14px; font-weight:800; color:#0f172a; flex:1; }
    .tb-btn {
        flex-shrink:0; width:36px; height:36px;
        border:1.5px solid #e2e8f0; border-radius:10px;
        background:#fff; display:flex; align-items:center; justify-content:center;
        cursor:pointer; color:#475569; transition:all 0.15s; position:relative; padding:0; outline:none;
    }
    .tb-btn:hover { border-color:#2563eb; color:#2563eb; background:#eef4ff; }
    .tb-btn.xls-btn { background:#16a34a; border-color:#16a34a; color:#fff; width:auto; padding:0 12px; font-size:12px; font-weight:800; }
    .tb-btn.xls-btn:hover { background:#15803d; border-color:#15803d; color:#fff; }
    .filter-dot { position:absolute; top:4px; right:4px; width:7px; height:7px; background:#ef4444; border-radius:50%; display:none; border:1.5px solid #fff; }
    .tb-btn.has-filter .filter-dot { display:block; }

    .filter-panel { position:absolute; top:calc(100% + 4px); right:20px; background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 16px 40px rgba(0,0,0,0.16); z-index:500; padding:16px; display:none; width: 280px; }
    .filter-panel.open { display:block; }
    .fp-hd { font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase; letter-spacing:0.6px; margin-bottom:12px; }
    .fp-section { margin-bottom:14px; }
    .fp-lbl { font-size:12.5px; font-weight:700; color:#334155; margin-bottom:7px; }
    .fp-select, .fp-input { padding:8px 10px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; color:#334155; font-family:inherit; background:#f8fafc; outline:none; width: 100%; cursor:pointer; }
    .fp-select:focus, .fp-input:focus { border-color:#2563eb; background:#fff; }
    .fp-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:12px; border-top:1px solid #f1f5f9; }
    .fp-apply { padding:8px 22px; border:none; border-radius:8px; background:#2563eb; color:#fff; font-size:13px; font-weight:700; cursor:pointer; font-family:inherit; width:100%; }

    .trans-search-bar { display:none; padding:12px 20px; border-bottom:1px solid #f1f5f9; background:#fafbfc; }
    .trans-search-bar input { width:100%; padding:9px 14px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; box-sizing:border-box; font-family:inherit; }
    .trans-search-bar input:focus { border-color:#2563eb; }

    .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .tbl { width: 100%; min-width: 800px; border-collapse: collapse; }
    .tbl th, .tbl td { vertical-align: middle !important; }
    .col-action { text-align: center !important; width: 64px; }

    .stat-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 22px;margin-bottom:16px;max-width:340px;}
    .stat-label{font-size:11.5px;color:var(--muted);display:flex;justify-content:space-between;align-items:center;}
    .stat-value{font-size:22px;font-weight:800;color:var(--text);margin:6px 0 10px;}
    .stat-sub{font-size:11.5px;color:var(--muted);display:flex;gap:16px;}
    .empty-big{text-align:center;padding:60px 20px;}
    .empty-big .icon{font-size:3rem;margin-bottom:14px;}

    .am-wrap { position:relative; display:flex; align-items:center; justify-content:center; width:100%; }
    .am-trigger { background:none; border:none; color:#64748b; cursor:pointer; width:34px; height:34px; display:flex; align-items:center; justify-content:center; border-radius:6px; transition:background 0.15s; padding:0; margin:0 auto; font-size:22px; font-weight:700;}
    .am-trigger:hover { background:#f1f5f9; color:#0f172a; }
    .am-dropdown { display:none; position:fixed; z-index:99999; background:#fff; border:1px solid #e8edf3; border-radius:10px; box-shadow:0 8px 24px rgba(0,0,0,0.13); min-width:210px; width:max-content; padding:4px 0; }
    .am-dropdown.am-open { display:block; animation:amFadeIn .12s ease; }
    @keyframes amFadeIn { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:translateY(0); } }

    a.am-safe-item, button.am-safe-item { display: flex !important; flex-direction: row !important; align-items: center !important; justify-content: flex-start !important; gap: 12px !important; padding: 10px 16px !important; font-size: 13.5px !important; font-weight: 600 !important; text-decoration: none !important; background: none !important; border: none !important; width: 100% !important; text-align: left !important; cursor: pointer !important; box-sizing: border-box !important; height: auto !important; color:#374151; }
    a.am-safe-item:hover, button.am-safe-item:hover { background: #f8fafc !important; color: #1d4ed8 !important; }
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

    @media print {
        html body * { visibility: hidden !important; }
        html body .table-responsive, html body .table-responsive * { visibility: visible !important; }
        html body .table-responsive .col-action, html body .table-responsive .no-export, html body .table-responsive .am-wrap, html body .table-responsive th:last-child, html body .table-responsive td:last-child, html body .table-responsive button, html body .table-responsive svg, html body .table-responsive [onclick] { visibility: hidden !important; }
        html body .table-responsive { position: absolute !important; left: 0 !important; top: 0 !important; width: 100% !important; overflow: visible !important; background: #fff !important; }
        html, body { background: #fff !important; }
        table.tbl { width: 100% !important; min-width: 0 !important; border-collapse: collapse !important; }
        table.tbl tr { page-break-inside: avoid; }
        table.tbl thead { display: table-header-group; }
        table.tbl th, table.tbl td { background: #fff !important; box-shadow: none !important; }
    }
</style>
<script src="export-toolbar.js"></script>
</head><body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Sale Invoices</div>
            <div class="topbar-actions">
                <a href="sale_invoice_new.php" class="btn btn-blue">+ Add Sale</a>
            </div>
        </div>
        
        <div class="content">
            <div class="stat-card">
                <div class="stat-label">Total Invoiced Amount</div>
                <div class="stat-value">₹ <?php echo number_format($totalOrdersAmount, 2); ?></div>
                <div class="stat-sub">
                    <span><b><?php echo count($invoices); ?></b> invoice<?php echo count($invoices) == 1 ? '' : 's'; ?> this period</span>
                </div>
            </div>

            <div class="card" style="padding:0;overflow:visible;">
                <div class="trans-toolbar" style="position:relative;">
                    <span class="trans-title-lbl">Transactions</span>
                    <button class="tb-btn" title="Search" onclick="toggleSearch()"><?php echo svg('search',16); ?></button>
                    <button class="tb-btn xls-btn" onclick="exportTableToExcel('salesTable','Sale_Invoices')">xls</button>
                    <button class="tb-btn" title="Print" onclick="window.print()"><?php echo svg('print',16); ?></button>
                    <button class="tb-btn" id="transFilterBtn" title="Filter" onclick="togglePanel('filterPanel','transFilterBtn',event)">
                        <?php echo svg('filter',16); ?>
                        <span class="filter-dot" id="transFilterDot" style="<?php echo ($range !== 'this_month' || $firm !== 'all') ? 'display:block;' : 'display:none;'; ?>"></span>
                    </button>

                    <div class="filter-panel" id="filterPanel">
                        <form method="GET" id="filterForm">
                            <div class="fp-hd">Filter Invoices</div>
                            <div class="fp-section">
                                <div class="fp-lbl">Date Range</div>
                                <select name="range" id="rangeSelect" class="fp-select" onchange="checkCustomDate()">
                                    <option value="this_month"   <?php if($range==='this_month')   echo 'selected'; ?>>This Month</option>
                                    <option value="last_month"   <?php if($range==='last_month')   echo 'selected'; ?>>Last Month</option>
                                    <option value="this_quarter" <?php if($range==='this_quarter') echo 'selected'; ?>>This Quarter</option>
                                    <option value="this_year"    <?php if($range==='this_year')    echo 'selected'; ?>>This Year</option>
                                    <option value="custom"       <?php if($range==='custom')       echo 'selected'; ?>>Custom Range</option>
                                </select>
                            </div>
                            <div class="fp-section" id="customDateRow" style="<?php echo $range==='custom' ? 'display:block;' : 'display:none;'; ?>">
                                <div class="fp-lbl">Custom Dates</div>
                                <div style="display:flex; gap:8px;">
                                    <input type="date" name="from" value="<?php echo $from; ?>" class="fp-input">
                                    <input type="date" name="to" value="<?php echo $to; ?>" class="fp-input">
                                </div>
                            </div>
                            <div class="fp-section">
                                <div class="fp-lbl">Firm</div>
                                <select name="firm" class="fp-select">
                                    <option value="all" <?php if($firm==='all') echo 'selected'; ?>>All Firms</option>
                                    <?php foreach ($userCompanies as $c): ?>
                                        <option value="<?php echo $c['id']; ?>" <?php if((string)$firm === (string)$c['id']) echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($c['company_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="fp-actions">
                                <button type="submit" class="fp-apply">Apply Filters</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="trans-search-bar" id="searchBar">
                    <input type="text" id="searchInput" placeholder="Search invoices by number or party name..." oninput="filterTable()">
                </div>

                <div class="table-responsive">
                    <table class="tbl" id="salesTable">
                        <thead><tr>
                            <th>Invoice#</th><th>Date</th><th>Party</th><th>Payment</th>
                            <th>Total</th><th>Balance</th><th>Status</th><th class="col-action no-export">Action</th>
                        </tr></thead>
                        <tbody>
                        <?php if (empty($invoices)): ?>
                            <tr><td colspan="8" class="empty-state" style="text-align:center;padding:40px;">No sale invoices found for this filter.</td></tr>
                        <?php else: foreach ($invoices as $inv):
                            $balance = $inv['total_amount'] - $inv['paid_amount'];
                            $isPaid  = $balance <= 0;
                        ?>
                        <tr class="searchable-row" data-id="<?php echo $inv['id']; ?>" onclick="window.location.href='sale_invoice_new.php?id=<?php echo $inv['id']; ?>'" style="cursor:pointer;">
                            <td class="num search-target"><?php echo htmlspecialchars($inv['invoice_number']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($inv['invoice_date'])); ?></td>
                            <td class="search-target"><b><?php echo htmlspecialchars($inv['party_name'] ?? '—'); ?></b></td>
                            <td><?php echo ucfirst($inv['payment_type']); ?></td>
                            <td class="num">₹ <?php echo number_format($inv['total_amount'], 2); ?></td>
                            <td class="num">₹ <?php echo number_format($balance, 2); ?></td>
                            <td><span class="chip <?php echo $isPaid ? 'chip-green' : 'chip-gold'; ?>"><?php echo $isPaid ? 'Paid' : 'Pending'; ?></span>
                                <?php if (isset($sharedInvoices[(int) $inv['id']])): ?>
                                    <span class="chip chip-shared" title="Last shared <?php echo htmlspecialchars(date('d M, g:i A', strtotime($sharedInvoices[(int) $inv['id']]))); ?>">✓ Shared</span>
                                <?php endif; ?>
                            </td>
                            <td class="col-action no-export" onclick="event.stopPropagation();">
                                <?php 
                                $invPhone = !empty($inv['phone_no']) ? $inv['phone_no'] : ($inv['phone_number'] ?? '');
                                echo actionMenu(
                                    $inv['id'], 
                                    'sale', 
                                    'sale_invoice_new.php?id='.$inv['id'], 
                                    'invoice_print.php?id='.$inv['id'],
                                    $invPhone,
                                    (float)$inv['total_amount'],
                                    $inv['invoice_number'] ?? '',
                                    (string)($inv['party_id'] ?? ''),
                                    $inv['party_name'] ?? '',
                                    $company_id
                                ); 
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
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

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
function isMobileDevice() {
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
}

function shareInvoiceWhatsApp(phone, invoiceNo, amount, saleId, partyId, partyName, token) {
    if (!phone || phone.trim() === '') {
        phone = prompt("Enter WhatsApp number (10 digits):");
        if (!phone) return;
    }
    phone = phone.replace(/[^0-9]/g, '');
    if (phone.length === 10) { phone = '91' + phone; }

    showLoadingBanner("Generating and sending invoice...");
    sendInvoiceLinkOnWhatsApp(saleId, phone, invoiceNo, amount, partyId, partyName, token);
}

function showLoadingBanner(text) {
    let existing = document.getElementById('waShareConfirmBanner');
    if (existing) existing.remove();
    const el = document.createElement('div');
    el.id = 'waShareConfirmBanner';
    el.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#f59e0b;color:#fff;padding:12px 20px;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.2);z-index:9999;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:8px;';
    el.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>' + text + '</span>';
    document.body.appendChild(el);
}

function sendInvoiceLinkOnWhatsApp(saleId, waPhone, invoiceNo, amount, partyId, partyName, token) {
    var amountStr = 'Rs ' + parseFloat(amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var fallbackPdfUrl = "https://app.successworks.in/invoice_print.php?id=" + saleId + (token ? "&token=" + token : "");

    function buildMessage(downloadUrl, snapshotUrl) {
        var msg = "Hello,\n\nYour invoice #" + invoiceNo + " for " + amountStr + " has been generated.\n\n";
        
        if (snapshotUrl && snapshotUrl.trim() !== '') { 
            msg += "📷 Quick View Image:\n" + snapshotUrl + "\n\n"; 
        } 
        
        var finalLink = downloadUrl ? downloadUrl : fallbackPdfUrl;
        msg += "📄 Download PDF Invoice:\n" + finalLink + "\n\n"; 
        
        msg += "Thank you for your business!\n\n---\n🚀 *Make your business easy with SuccessWorks!*\nSoftware developed by SuccessWorks.\n🌐 https://app.successworks.in";
        return msg;
    }

    function logInvoiceShare() {
        try {
            const fd = new FormData();
            fd.append('party_id', partyId || '');
            fd.append('party_name', partyName || '');
            fd.append('phone_number', waPhone || '');
            fd.append('message_type', 'invoice');
            fd.append('sale_id', saleId || '');
            fd.append('invoice_number', invoiceNo || '');
            fd.append('amount', amount || 0);
            if (navigator.sendBeacon) { navigator.sendBeacon('log_whatsapp_send.php', fd); } 
            else { fetch('log_whatsapp_send.php', { method: 'POST', body: fd, keepalive: true }); }
        } catch (e) { }
    }

    function showShareConfirmation() {
        const existing = document.getElementById('waShareConfirmBanner');
        if (existing) existing.remove();
        const el = document.createElement('div');
        el.id = 'waShareConfirmBanner';
        el.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#1fa971;color:#fff;padding:12px 20px;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.2);z-index:9999;font-size:13.5px;font-weight:600;display:flex;align-items:center;gap:8px;';
        el.innerHTML = '<span>✅</span><span>Invoice sent successfully via WhatsApp!</span>';
        document.body.appendChild(el);
        setTimeout(function () { el.remove(); }, 4000);
    }

    function markRowAsShared(id) {
        const row = document.querySelector('tr[data-id="' + id + '"]');
        if (!row) return;
        const statusCell = row.querySelector('td:nth-child(7)');
        if (statusCell && !statusCell.querySelector('.chip-shared')) {
            const chip = document.createElement('span');
            chip.className = 'chip chip-shared';
            chip.textContent = '✓ Shared';
            statusCell.appendChild(chip);
        }
    }

    var settled = false;

    function finish(msg) {
        if (settled) return;
        settled = true;
        clearTimeout(safetyTimer);

        if (isMobileDevice()) {
            let existing = document.getElementById('waShareConfirmBanner');
            if (existing) existing.remove();
            
            window.location.href = 'whatsapp://send?phone=' + waPhone + '&text=' + encodeURIComponent(msg);
            
            logInvoiceShare();
            markRowAsShared(saleId);
            return;
        }

        // 🚀 DESKTOP SILENT SEND - BACKGROUND API WITH QR INTERCEPTION
        fetch('queue_whatsapp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `phone=${encodeURIComponent(waPhone)}&message=${encodeURIComponent(msg)}`
        })
        .then(r => r.text())
        .then(result => {
            let existing = document.getElementById('waShareConfirmBanner');
            if (existing) existing.remove();

            if (result.trim() === 'Success') {
                logInvoiceShare();
                showShareConfirmation();
                markRowAsShared(saleId);
            } else {
                // 🚀 INTERCEPT NOT CONNECTED ERROR
                if (result.includes("WhatsApp is not connected")) {
                    triggerWhatsAppConnectQR();
                } else {
                    alert("Failed to send. Error: " + result);
                }
            }
        })
        .catch(err => {
            let existing = document.getElementById('waShareConfirmBanner');
            if (existing) existing.remove();
            alert("Network error while sending WhatsApp message.");
        });
    }

    var safetyTimer = setTimeout(function () {
        finish(buildMessage(fallbackPdfUrl, '')); 
    }, 15000);

    if (!saleId) { finish(buildMessage(fallbackPdfUrl, '')); return; }

    fetch('build_invoice_share_link.php?id=' + encodeURIComponent(saleId))
        .then(r => r.json())
        .then(data => {
            var downloadUrl = (data && data.ok && data.download_url) ? data.download_url : fallbackPdfUrl;
            
            generateAndUploadSnapshot(saleId, function(snapshotUrl, reason) {
                finish(buildMessage(downloadUrl, snapshotUrl || ''));
            });
        })
        .catch(function (err) {
            finish(buildMessage(fallbackPdfUrl, ''));
        });
}

function generateAndUploadSnapshot(saleId, callback, retriesLeft) {
    if (retriesLeft === undefined) retriesLeft = 6;

    if (typeof html2canvas === 'undefined') {
        if (retriesLeft === 6) {
            var backupScript = document.createElement('script');
            backupScript.src = 'https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js';
            document.head.appendChild(backupScript);
        }

        if (retriesLeft > 0) {
            setTimeout(function () { generateAndUploadSnapshot(saleId, callback, retriesLeft - 1); }, 600);
            return;
        }
        callback(null, 'html2canvas load failed');
        return;
    }

    fetch('invoice_print.php?id=' + encodeURIComponent(saleId))
        .then(r => {
            if (!r.ok) throw new Error("HTTP " + r.status);
            return r.text();
        })
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const invBox = doc.querySelector('.inv-box');
            const invStyle = doc.querySelector('style');
            
            if (!invBox) { callback(null, 'No template'); return; }

            const holder = document.createElement('div');
            holder.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:900px;';
            if (invStyle) {
                var strippedCss = invStyle.textContent.replace(/@media\s*\(max-width:\s*640px\)\s*\{[\s\S]*?\n    \}/g, '');
                strippedCss += '\n.table-wrapper { overflow-x: visible !important; }\ntable.inv-table { min-width: 0 !important; width: 100% !important; }';
                const styleTag = document.createElement('style');
                styleTag.textContent = strippedCss;
                holder.appendChild(styleTag);
            }
            holder.appendChild(invBox);
            document.body.appendChild(holder);

            holder.querySelectorAll('img[src*="quickchart.io"]').forEach(function(img) { img.remove(); });

            html2canvas(invBox, { scale: 1.5, useCORS: true, logging: false, width: 900, windowWidth: 900 }).then(function (canvas) {
                document.body.removeChild(holder);
                var imageData;
                try { imageData = canvas.toDataURL('image/png'); } catch (e) { callback(null, 'error'); return; }

                const formData = new FormData();
                formData.append('sale_id', saleId);
                formData.append('image_data', imageData);

                fetch('save_invoice_snapshot.php', { method: 'POST', body: formData })
                    .then(r => r.json().catch(function(){ return null; }).then(json => ({ status: r.status, json: json })))
                    .then(result => {
                        if (!result.json || !result.json.ok) { callback(null, 'fail'); return; }
                        callback(result.json.url);
                    }).catch(function (err) { callback(null, 'fail'); });
            }).catch(function (err) {
                document.body.removeChild(holder);
                callback(null, 'fail');
            });
        }).catch(function (err) { callback(null, 'fail'); });
}

function togglePanel(panelId, btnId, e) {
    if(e) e.stopPropagation();
    const panel = document.getElementById(panelId);
    panel.classList.toggle('open');
}

function checkCustomDate() {
    const sel = document.getElementById('rangeSelect').value;
    document.getElementById('customDateRow').style.display = (sel === 'custom') ? 'block' : 'none';
}

function toggleSearch() {
    const bar = document.getElementById('searchBar');
    bar.style.display = (bar.style.display === 'block') ? 'none' : 'block';
    if (bar.style.display === 'block') { document.getElementById('searchInput').focus(); }
}

function filterTable() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    document.querySelectorAll('.searchable-row').forEach(row => {
        const text = Array.from(row.querySelectorAll('.search-target')).map(td => td.textContent.toLowerCase()).join(' ');
        row.style.display = text.includes(q) ? '' : 'none';
    });
}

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
    document.querySelectorAll('.am-dropdown.am-open').forEach(d => { d.classList.remove('am-open'); d.style.visibility = ''; });
    document.querySelectorAll('.filter-panel.open').forEach(p => p.classList.remove('open'));
    _amAnyOpen = false;
}
document.addEventListener('click', function(e) {
    if (!e.target.closest('.am-wrap')) {
        document.querySelectorAll('.am-dropdown.am-open').forEach(d => { d.classList.remove('am-open'); d.style.visibility = ''; });
    }
    if (!e.target.closest('.filter-panel') && !e.target.closest('#transFilterBtn')) {
        document.querySelectorAll('.filter-panel').forEach(p => p.classList.remove('open'));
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
</script>

<!-- 🚀 DYNAMIC IN-PAGE QR CODE MODAL 🚀 -->
<div id="wa-qr-modal" style="display:none; z-index:9999999; flex-direction:column; align-items:center; justify-content:center; position:fixed; inset:0; background:rgba(17,27,33,0.85); backdrop-filter:blur(4px);">
    <div style="background:#fff; width:400px; max-width:90vw; border-radius:20px; padding:28px; position:relative; text-align:center; box-shadow:0 24px 48px rgba(0,0,0,0.2);">
        <button onclick="closeQrModal()" style="position:absolute; top:16px; right:16px; background:#f0f2f5; border:none; width:34px; height:34px; border-radius:50%; cursor:pointer; font-size:18px; color:#667781;">✕</button>
        <h3 style="margin:0 0 10px; font-size:20px; font-weight:800; color:#111b21;">Link WhatsApp</h3>
        <p style="font-size:14px; color:#667781; margin-bottom:20px;">Scan this QR code with your phone to connect.</p>
        
        <div style="background:#fff; border:1px solid #d1d7db; padding:12px; border-radius:16px; display:inline-block; margin-bottom:20px; min-width:240px; min-height:240px;">
            <div id="qrLoadingState" style="width:240px; height:240px; display:flex; flex-direction:column; align-items:center; justify-content:center; font-weight:bold; color:#667781;"></div>
            <img id="wa-qr-image" src="" style="width:240px; height:240px; display:none;">
        </div>
        
        <ol style="max-width:300px; margin:0 auto; text-align:left; font-size:13.5px; color:#3b4a54; line-height:1.6; padding-left:20px;">
            <li>Open WhatsApp on your phone</li>
            <li>Tap Menu (⋮) or Settings (⚙️)</li>
            <li>Select <strong>Linked Devices</strong></li>
            <li>Tap <strong>Link a Device</strong></li>
        </ol>
    </div>
</div>

<script>
// 🚀 FETCH LIVE QR FROM RENDER
const WA_API_URL = 'https://success-whatsapp-api-b55x.onrender.com';
const WA_COMPANY_ID = '<?php echo $company_id; ?>';

function closeQrModal() {
    document.getElementById('wa-qr-modal').style.display = 'none';
}

function triggerWhatsAppConnectQR() {
    const modal = document.getElementById('wa-qr-modal');
    const img = document.getElementById('wa-qr-image');
    const loader = document.getElementById('qrLoadingState');
    
    modal.style.display = 'flex';
    img.style.display = 'none';
    loader.style.display = 'flex';
    loader.innerHTML = 'Generating QR Code...';

    fetch(`${WA_API_URL}/session/status/${WA_COMPANY_ID}`)
    .then(res => res.json())
    .then(data => {
        if (data.status === 'SCAN_QR' && data.qr) {
            img.src = data.qr;
            img.style.display = 'block';
            loader.style.display = 'none';
        } else if (data.status === 'CONNECTED') {
            loader.innerHTML = '<span style="color:#1fa971;">✅ WhatsApp is already connected! Try sending again.</span>';
            setTimeout(closeQrModal, 2500);
        } else {
            loader.innerHTML = '<span style="color:#ef4444;">Failed to generate QR. Please try again.</span>';
        }
    })
    .catch(err => {
        loader.innerHTML = '<span style="color:#ef4444;">Server error. Please check API status.</span>';
    });
}
</script>
</body>
</html>