<?php
header('Content-Type: text/html; charset=UTF-8');
session_start();
require_once 'db.php';

// ── INLINE SVG ICONS (Replaces emojis for perfect alignment) ──
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'edit'    => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'copy'    => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
        'share'   => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}

// 🚀 REWRITTEN ACTION MENU INTEGRATED WITH WHATSAPP ENGINE
function actionMenu(int $id, string $module, string $editUrl, string $printUrl = '', string $duplicateUrl = '', string $phoneNo = '', string $refNo = '', float $totalAmount = 0.0, string $partyId = '', string $partyName = '', string $token = ''): string
{
    $opts = [];
    $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($editUrl) . "' onclick='event.stopPropagation()'>" . svg('edit',16,'#3b82f6') . "<span>View / Edit</span></a>";
    
    if ($printUrl) {
        $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); window.open(" . json_encode($printUrl) . ", \"_blank\", \"noopener\");'>" . svg('print',16,'#10b981') . "<span>Print</span></a>";
    }

    // Connects perfectly to whatsapp_engine.php with "proforma" module flag
    $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); shareDocumentWhatsApp(" . json_encode($phoneNo) . ", " . json_encode($refNo) . ", " . json_encode($totalAmount) . ", " . json_encode($id) . ", " . json_encode($partyId) . ", " . json_encode($partyName) . ", this, " . json_encode($token) . ", \"proforma\")'>" . svg('share',16,'#16a34a') . "<span>Share</span></a>";

    if ($duplicateUrl) {
        $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($duplicateUrl) . "' onclick='event.stopPropagation()'>" . svg('copy',16,'#64748b') . "<span>Duplicate</span></a>";
    }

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

// ── FETCH FILTERED PROFORMAS ──
$phoneColExists = false;
try {
    $phoneColExists = (bool)$pdo->query("SHOW COLUMNS FROM proformas LIKE 'phone_no'")->fetch();
} catch (Exception $e) {
    $phoneColExists = false;
}
$phoneSelect = $phoneColExists ? "COALESCE(NULLIF(e.phone_no, ''), p.phone_number, '') AS phone_no" : "COALESCE(p.phone_number, '') AS phone_no";

$statusColExists = false;
try {
    $statusColExists = (bool)$pdo->query("SHOW COLUMNS FROM proformas LIKE 'status'")->fetch();
} catch (Exception $e) {
    $statusColExists = false;
}
if (!$statusColExists) {
    try {
        $pdo->exec("ALTER TABLE proformas ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'open'");
        $statusColExists = true;
    } catch (Exception $e) {
        $statusColExists = false;
    }
}
$statusSelect = $statusColExists ? "COALESCE(e.status, 'open') AS status" : "'open' AS status";

$inPlaceholders = implode(',', array_fill(0, count($filterCompanyIds), '?'));
$params = array_merge($filterCompanyIds, [$from, $to]);

// 🚀 ADDED e.party_id FOR WHATSAPP ENGINE LOGGING
$stmt = $pdo->prepare("
    SELECT e.id, e.ref_no, e.invoice_date, e.total_amount, e.party_id, $phoneSelect, $statusSelect, p.party_name
    FROM proformas e
    LEFT JOIN parties p ON p.id = e.party_id
    WHERE e.company_id IN ($inPlaceholders)
      AND e.invoice_date BETWEEN ? AND ?
    ORDER BY e.invoice_date DESC, e.id DESC
");
$stmt->execute($params);
$proformas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalProformas = array_sum(array_column($proformas, 'total_amount'));
$convertedProformas = array_sum(array_map(fn($e) => $e['status'] === 'converted' ? $e['total_amount'] : 0, $proformas));
$openProformas = $totalProformas - $convertedProformas;

// Check for already shared documents
$sharedInvoices = [];
if (!empty($proformas)) {
    try {
        $docIds = array_column($proformas, 'id');
        $idsPH = implode(',', array_fill(0, count($docIds), '?'));
        $shStmt = $pdo->prepare("SELECT sale_id, MAX(sent_at) AS last_sent FROM whatsapp_send_log WHERE message_type = 'proforma' AND sale_id IN ($idsPH) GROUP BY sale_id");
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
<title>Proforma Invoice — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<script src="https://unpkg.com/@phosphor-icons/web"></script>

<!-- FLATPICKR FOR DD/MM/YYYY FORMAT -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<style>
/* DESKTOP FILTER BAR LOGIC */
.filter-bar {
    display: flex; flex-wrap: wrap; gap: 10px; align-items: center; 
    padding: 14px 20px; background: #fff; border: 1px solid var(--border); 
    border-radius: 10px; margin-bottom: 16px; font-size: 12.5px;
}
.fb-label { color: var(--muted); font-weight: 600; }

.filter-pill {
    background: #f7f9fc; border: 1px solid var(--border); border-radius: 8px;
    height: 40px; color: var(--text); font-family: inherit; font-size: 12.5px;
    outline: none; box-sizing: border-box;
}
.fb-select { padding: 0 14px; cursor: pointer; }

/* DATE BOX ALWAYS VISIBLE LOGIC */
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

/* FIX FLATPICKR CALENDAR MONTH & YEAR HEADER OVERLAP */
.flatpickr-calendar { width: 305px !important; padding: 6px !important; box-shadow: 0 10px 25px rgba(0,0,0,0.18) !important; z-index:999999!important;}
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

.stat-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 22px;margin-bottom:16px;max-width:340px;}
.stat-label{font-size:11.5px;color:var(--muted);display:flex;justify-content:space-between;align-items:center;}
.stat-value{font-size:22px;font-weight:800;color:var(--text);margin:6px 0 10px;}
.stat-sub{font-size:11.5px;color:var(--muted);display:flex;gap:16px;}
.stat-sub b{color:var(--text);}
.empty-big{text-align:center;padding:60px 20px;}
.empty-big .icon{font-size:3rem;margin-bottom:14px;}
.btn-red{background:#e5484d;color:#fff;}
.btn-red:hover{background:#c93d42;}
.chip-purple{background:rgba(139,92,246,.12);color:#7c3aed;}
.chip-gold{background:rgba(245,158,11,.12);color:#d97706;}
.chip { display:inline-block; padding:4px 10px; border-radius:100px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; }

/* CLEAN NATIVE TABLE HTML CSS */
.table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 8px; display: block; border: 1px solid var(--border); background: #fff; margin-bottom: 24px; }
.tbl { width: 100%; min-width: 950px; border-collapse: collapse; table-layout: auto; }
.tbl th { white-space: nowrap; padding: 14px 16px; background:#f8fafc; color:var(--muted); font-size:11px; font-weight:700; text-transform:uppercase; border-bottom:1px solid var(--border); text-align: left; }
.tbl td { white-space: nowrap; padding: 14px 16px; vertical-align: middle; border-bottom:1px solid #f1f5f9; color: var(--text); font-weight: 500; font-size: 13.5px; }

.align-right { text-align: right !important; }
.align-center { text-align: center !important; }
.tbl th.align-right * { justify-content: flex-end !important; text-align: right !important; }
.tbl th.align-center * { justify-content: center !important; text-align: center !important; }

/* NUCLEAR OVERRIDE TO STOP MOBILE STACKING FROM THEME.CSS */
table.tbl { display: table !important; }
table.tbl thead { display: table-header-group !important; }
table.tbl tbody { display: table-row-group !important; }
table.tbl tr { display: table-row !important; }
table.tbl th, table.tbl td { display: table-cell !important; }

/* MOBILE GRID */
@media screen and (max-width: 768px) {
    .filter-bar { padding: 14px; gap: 10px; }
    .fb-label { width: 100%; margin-bottom: 2px; }
    
    .fb-select { width: calc(50% - 5px) !important; margin: 0; }
    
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
            <div class="topbar-title">Proforma Invoice</div>
            <div class="topbar-actions">
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('proformasTable','Proforma_Invoices')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <a href="proforma_new.php" class="btn btn-red">+ Add Proforma</a>
            </div>
        </div>
        <div class="content">
            <!-- DYNAMIC FILTER BAR -->
            <form method="GET" id="filterForm" class="filter-bar">
                <span class="fb-label" style="white-space: nowrap;">Filter by :</span>
                
                <div style="display: flex; gap: 10px; flex: 1; min-width: 250px; flex-wrap: nowrap;">
                    <select name="range" id="rangeSelect" onchange="onRangeChange()" class="filter-pill fb-select" style="flex: 1; min-width: 0; width: auto !important;">
                        <option value="this_month"   <?php if($range==='this_month')   echo 'selected'; ?>>This Month</option>
                        <option value="last_month"   <?php if($range==='last_month')   echo 'selected'; ?>>Last Month</option>
                        <option value="this_quarter" <?php if($range==='this_quarter') echo 'selected'; ?>>This Quarter</option>
                        <option value="this_year"    <?php if($range==='this_year')    echo 'selected'; ?>>This Year</option>
                        <option value="custom"       <?php if($range==='custom')       echo 'selected'; ?>>Custom Dates</option>
                    </select>

                    <select name="firm" onchange="document.getElementById('filterForm').submit()" class="filter-pill fb-select" style="flex: 1; min-width: 0; width: auto !important;">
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
                <div class="stat-label">Total Proformas</div>
                <div class="stat-value">₹ <?php echo number_format($totalProformas, 2); ?></div>
                <div class="stat-sub"><span>Converted: <b>₹ <?php echo number_format($convertedProformas, 2); ?></b></span><span>Open: <b>₹ <?php echo number_format($openProformas, 2); ?></b></span></div>
            </div>
            
            <div class="card" style="padding:0;overflow:hidden; border:none; box-shadow:none;">
                <?php if (empty($proformas)): ?>
                    <div style="text-align:center;padding:60px 20px;"><div style="font-size:3rem;margin-bottom:14px;">&#128203;</div><div style="font-weight:600;margin-bottom:4px;">No Transactions to show</div><div style="color:var(--muted);font-size:12.5px;margin-bottom:18px;">You haven't added any transactions yet.</div><a href="proforma_new.php" class="btn btn-red" style="display:inline-flex;">+ Add Proforma</a></div>
                <?php else: ?>
                <div class="table-responsive" style="padding:0;">
                    <table class="tbl" id="proformasTable">
                        <thead><tr>
                            <th style="min-width: 100px;">Ref No.</th>
                            <th style="min-width: 120px;">Date</th>
                            <th style="min-width: 180px;">Party</th>
                            <th class="align-right" style="min-width: 140px;">Total</th>
                            <th class="align-center" style="min-width: 100px;">Status</th>
                            <th class="align-right no-export" style="min-width: 160px;">Action</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($proformas as $est): ?>
                            <tr data-id="<?php echo $est['id']; ?>" onclick="window.location.href='proforma_new.php?id=<?php echo $est['id']; ?>'" style="cursor:pointer;">
                                <td class="num" style="font-weight:700;"><?php echo htmlspecialchars($est['ref_no']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($est['invoice_date'])); ?></td>
                                <td><b><?php echo htmlspecialchars($est['party_name'] ?? '—'); ?></b></td>
                                <td class="num align-right">₹ <?php echo number_format($est['total_amount'], 2); ?></td>
                                <td class="align-center">
                                    <span class="chip <?php echo $est['status']==='converted'?'chip-purple':'chip-gold';?>"><?php echo ucfirst($est['status']); ?></span>
                                    <?php if (isset($sharedInvoices[(int) $est['id']])): ?>
                                        <span class="chip chip-shared" style="background:#E4F1EC;color:#0E6E59;margin-left:4px;" title="Last shared <?php echo htmlspecialchars(date('d M, g:i A', strtotime($sharedInvoices[(int) $est['id']]))); ?>">✓ Shared</span>
                                    <?php endif; ?>
                                </td>
                                <td class="align-right no-export" onclick="event.stopPropagation();">
                                    <div style="display:flex; align-items:center; justify-content:flex-end; gap:8px; white-space:nowrap;">
                                        <?php if ($est['status'] !== 'converted'): ?>
                                        <a href="sale_invoice_new.php?from_proforma=<?php echo $est['id']; ?>" style="background:#eef4ff; color:#2563eb; border:1px solid #bfdbfe; padding:6px 12px; border-radius:6px; font-size:12.5px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; transition:all 0.2s;" onmouseover="this.style.background='#2563eb'; this.style.color='#fff';" onmouseout="this.style.background='#eef4ff'; this.style.color='#2563eb';">
                                            &#128717;️ Convert to Sale
                                        </a>
                                        <?php else: ?>
                                        <span style="background:#f3f4f6; color:#9ca3af; border:1px solid #e5e7eb; padding:6px 12px; border-radius:6px; font-size:12.5px; font-weight:700; display:inline-flex; align-items:center; cursor:not-allowed;">
                                            &#10003; Converted
                                        </span>
                                        <?php endif; ?>
                                        
                                        <?php 
                                        $token = md5($est['id'] . $company_id . 'SuccessWorks2026');
                                        echo actionMenu($est['id'], 'proforma', 'proforma_new.php?id='.$est['id'], 'proforma_print.php?id='.$est['id'], 'proforma_new.php?duplicate='.$est['id'], $est['phone_no'] ?? '', $est['ref_no'], (float)$est['total_amount'], (string)($est['party_id'] ?? ''), $est['party_name'] ?? '', $token); 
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
</div>

<style>
/* THE IMPENETRABLE ACTION MENU SHIELD */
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
</style>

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

// Action Menu Toggler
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
<style>
.kb-row-active { outline: 2px solid #001a40; outline-offset: -2px; background-color: #eef2ff !important; }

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