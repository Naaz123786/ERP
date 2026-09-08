<?php
header('Content-Type: text/html; charset=UTF-8');
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('sale');
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) { header("Location: select_company.php"); exit(); }

$user_id = $_SESSION['user_id']; $company_id = $_SESSION['company_id']; $activePage = 'sale';
$userCompanies = [];
try { 
    $s=$pdo->prepare("SELECT id,company_name FROM companies WHERE user_id=? ORDER BY company_name"); 
    $s->execute([$user_id]); 
    $userCompanies=$s->fetchAll(PDO::FETCH_ASSOC); 
}
catch(Exception $e){ 
    $userCompanies=[['id'=>$company_id,'company_name'=>$_SESSION['company_name']??'My Company']]; 
}
$companyIds = array_column($userCompanies,'id'); 
if(empty($companyIds)) $companyIds=[$company_id];

$firm=$_GET['firm']??(string)$company_id;
if($firm!=='all'&&in_array((int)$firm,$companyIds)){$filterCompanyIds=[(int)$firm];}else{$firm='all';$filterCompanyIds=$companyIds;}

$range=$_GET['range']??'this_month'; 
$today=new DateTime('today');
switch($range){
    case 'last_month':   $from=(new DateTime('first day of last month'))->format('Y-m-d');$to=(new DateTime('last day of last month'))->format('Y-m-d');break;
    case 'this_quarter': $q=intdiv((int)$today->format('n')-1,3);$qM=$q*3+1;$from=$today->format('Y').'-'.str_pad($qM,2,'0',STR_PAD_LEFT).'-01';$to=(new DateTime($from))->modify('+2 months')->format('Y-m-t');break;
    case 'this_year':    $from=$today->format('Y').'-01-01';$to=$today->format('Y').'-12-31';break;
    case 'custom':       $from=$_GET['from']??$today->format('Y-m-01');$to=$_GET['to']??$today->format('Y-m-t');break;
    default:             $range='this_month';$from=$today->format('Y-m-01');$to=$today->format('Y-m-t');
}
$from=date('Y-m-d',strtotime($from));$to=date('Y-m-d',strtotime($to));

$phoneColExists = false;
try {
    $phoneColExists = (bool)$pdo->query("SHOW COLUMNS FROM estimates LIKE 'phone_no'")->fetch();
} catch (Exception $e) {
    $phoneColExists = false;
}
$phoneSelect = $phoneColExists ? "COALESCE(NULLIF(e.phone_no, ''), p.phone_number, '') AS phone_no" : "COALESCE(p.phone_number, '') AS phone_no";

$inPH=implode(',',array_fill(0,count($filterCompanyIds),'?'));
// &#128640; Self-healing: ensure deleted_at exists before querying it
try {
    $hasDeletedAt = $pdo->query("SHOW COLUMNS FROM estimates LIKE 'deleted_at'")->fetch();
    if (!$hasDeletedAt) {
        $pdo->exec("ALTER TABLE estimates ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL");
    }
} catch (Exception $e) {}

// ADDED e.party_id to SELECT for WhatsApp Engine
$stmt=$pdo->prepare("SELECT e.id,e.ref_no,e.estimate_date,e.total_amount,e.status,$phoneSelect,p.party_name,e.party_id FROM estimates e LEFT JOIN parties p ON p.id=e.party_id WHERE e.company_id IN ($inPH) AND e.estimate_date BETWEEN ? AND ? AND e.deleted_at IS NULL ORDER BY e.estimate_date DESC,e.id DESC");
$stmt->execute(array_merge($filterCompanyIds,[$from,$to]));
$estimates=$stmt->fetchAll(PDO::FETCH_ASSOC);

$totalQ=array_sum(array_column($estimates,'total_amount'));
$convT=array_sum(array_map(fn($e)=>$e['status']==='converted'?$e['total_amount']:0,$estimates));
$openT=$totalQ-$convT;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Estimate/Quotation — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">

<!-- &#128640; PWA MANIFEST LINK -->
<link rel="manifest" href="/manifest.json">
<meta name="theme-color" content="#0f172a">

<script src="https://unpkg.com/@phosphor-icons/web"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

<style>
/* DESKTOP FILTER BAR */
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

/* FLATPICKR OVERLAP FIX */
.flatpickr-calendar { width: 305px !important; padding: 6px !important; box-shadow: 0 10px 25px rgba(0,0,0,0.18) !important; z-index:999999!important;}

.stat-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 22px;margin-bottom:16px;max-width:340px;}
.stat-value{font-size:22px;font-weight:800;color:var(--text);margin:6px 0 10px;}
.stat-sub{font-size:11.5px;color:var(--muted);display:flex;gap:16px;}.stat-sub b{color:var(--text);}
.btn-red{background:#e5484d;color:#fff;}.btn-red:hover{background:#c93d42;}
.chip-purple{background:rgba(139,92,246,.12);color:#7c3aed;}
.chip-gold{background:rgba(245,158,11,.12);color:#d97706;}
.chip { display:inline-block; padding:4px 10px; border-radius:100px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px; }

/* 3-DOT MENU STYLES */
.action-dd { position: relative; display: inline-block; }
.action-btn { background: none; border: none; font-size: 20px; font-weight: bold; color: var(--muted); cursor: pointer; padding: 4px 10px; }
.action-menu-box {
    display: none; position: fixed; background: #fff; border: 1px solid var(--border);
    border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.12); z-index: 99999;
    min-width: 160px; overflow: hidden; padding: 8px 0;
}
.action-menu-box.open { display: block; }
.action-menu-box a, .action-menu-box button {
    display: flex !important; flex-direction: row !important; align-items: center !important; 
    justify-content: flex-start !important; gap: 12px !important; width: 100% !important; 
    text-align: left !important; padding: 10px 18px !important; border: none !important; 
    background: none !important; font-size: 13px !important; color: #333 !important;
    text-decoration: none !important; cursor: pointer !important; font-family: inherit !important; 
    font-weight: 500 !important; box-sizing: border-box !important; line-height: 1 !important;
}
.action-menu-box a i, .action-menu-box button i { 
    font-size: 18px !important; display: block !important; margin: 0 !important; 
}
.action-menu-box a:hover, .action-menu-box button:hover { background: #f7f9fc !important; }
.action-menu-box button.text-red { color: #ef4444 !important; }
.action-menu-box button.text-red i { color: #ef4444 !important; }
.menu-divider { border-top: 1px solid #f0f2f6; margin: 4px 0; }

/* &#128640; CLEAN NATIVE TABLE HTML CSS */
.table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 8px; display: block; border: 1px solid var(--border); background: #fff; margin-bottom: 24px; }
.tbl { width: 100%; min-width: 950px; border-collapse: collapse; table-layout: auto; }
.tbl th { white-space: nowrap; padding: 14px 16px; background:#f8fafc; color:var(--muted); font-size:11px; font-weight:700; text-transform:uppercase; border-bottom:1px solid var(--border); text-align: left; }
.tbl td { white-space: nowrap; padding: 14px 16px; vertical-align: middle; border-bottom:1px solid #f1f5f9; color: var(--text); font-weight: 500; font-size: 13.5px; }

/* &#128640; Fix alignments robustly against Theme/DataTables Funnel Plugins */
.align-right { text-align: right !important; }
.align-center { text-align: center !important; }

/* Forces any injected funnel wrappers to align correctly */
.tbl th.align-right * { justify-content: flex-end !important; text-align: right !important; }
.tbl th.align-center * { justify-content: center !important; text-align: center !important; }

/* NUCLEAR OVERRIDE TO STOP MOBILE STACKING FROM THEME.CSS */
table.tbl { display: table !important; }
table.tbl thead { display: table-header-group !important; }
table.tbl tbody { display: table-row-group !important; }
table.tbl tr { display: table-row !important; }
table.tbl th, table.tbl td { display: table-cell !important; }

/* MOBILE GRID */
@media (max-width: 768px) {
    .filter-bar { padding: 14px; gap: 10px; }
    .fb-label { width: 100%; margin-bottom: 2px; }
    
    .fb-select { 
        width: calc(50% - 5px) !important; 
        margin: 0; 
    }
    
    #customDateWrap {
        display: flex !important;
        width: 100% !important; 
        max-width: 100% !important; 
        flex-direction: row !important; 
        align-items: center !important;
        justify-content: space-between !important;
        padding: 0 !important;
        margin-top: 6px !important;
        box-sizing: border-box !important;
    }
}

    @media print {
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
            <div class="topbar-title">Estimate/Quotation</div>
            <div class="topbar-actions">
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('estimatesTable','Estimates')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <a href="estimate_new.php" class="btn btn-red">+ Add Estimate</a>
            </div>
        </div>
        <div class="content">
            <form method="GET" id="filterForm" class="filter-bar">
                <span class="fb-label" style="white-space: nowrap;">Filter by :</span>
                
                <div style="display: flex; gap: 10px; flex: 1; min-width: 250px; flex-wrap: nowrap;">
                    <select name="range" id="rangeSelect" onchange="onRangeChange()" class="filter-pill fb-select" style="flex: 1; min-width: 0; width: auto !important;">
                        <option value="this_month" <?php if($range==='this_month') echo 'selected';?>>This Month</option>
                        <option value="last_month" <?php if($range==='last_month') echo 'selected';?>>Last Month</option>
                        <option value="this_quarter" <?php if($range==='this_quarter') echo 'selected';?>>This Quarter</option>
                        <option value="this_year" <?php if($range==='this_year') echo 'selected';?>>This Year</option>
                        <option value="custom" <?php if($range==='custom') echo 'selected';?>>Custom Dates</option>
                    </select>
                    
                    <select name="firm" onchange="document.getElementById('filterForm').submit()" class="filter-pill fb-select" style="flex: 1; min-width: 0; width: auto !important;">
                        <option value="all" <?php if($firm==='all') echo 'selected';?>>All Firms</option>
                        <?php foreach($userCompanies as $c):?><option value="<?php echo $c['id'];?>" <?php if((string)$firm===(string)$c['id']) echo 'selected';?>><?php echo htmlspecialchars($c['company_name']);?></option><?php endforeach;?>
                    </select>
                </div>

                <div class="date-wrap" id="customDateWrap">
                    <input type="text" name="from" id="fromDate" value="<?php echo $from;?>" placeholder="From Date">
                    <span class="to-text">To</span>
                    <input type="text" name="to" id="toDate" value="<?php echo $to;?>" placeholder="To Date">
                </div>
            </form>
            
            <div class="stat-card">
                <div style="font-size:11.5px;color:var(--muted);">Total Quotations</div>
                <div class="stat-value">₹ <?php echo number_format($totalQ,2);?></div>
                <div class="stat-sub"><span>Converted: <b>₹ <?php echo number_format($convT,2);?></b></span><span>Open: <b>₹ <?php echo number_format($openT,2);?></b></span></div>
            </div>

            <div class="card" style="padding:0;overflow:hidden; border:none; box-shadow:none;">
            <?php if(empty($estimates)):?>
                <div style="text-align:center;padding:60px 20px;"><div style="font-size:3rem;margin-bottom:14px;">&#128203;</div><div style="font-weight:600;margin-bottom:4px;">No Transactions to show</div><div style="color:var(--muted);font-size:12.5px;margin-bottom:18px;">You haven't added any transactions yet.</div><a href="estimate_new.php" class="btn btn-red">+ Add Estimate</a></div>
            <?php else:?>
                
                <div class="table-responsive" style="padding:0;">
                    <table class="tbl" id="estimatesTable">
                        <thead><tr>
                            <th style="min-width: 100px;">Ref No.</th>
                            <th style="min-width: 120px;">Date</th>
                            <th style="min-width: 180px;">Party</th>
                            <th class="align-right" style="min-width: 140px;">Total</th>
                            <th class="align-center" style="min-width: 100px;">Status</th>
                            <th class="align-right no-export" style="min-width: 160px;">Action</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach($estimates as $est):?>
                        <tr data-id="<?php echo $est['id'];?>" onclick="window.location.href='estimate_new.php?id=<?php echo $est['id'];?>'" style="cursor:pointer;">
                            <td class="num" style="font-weight:700;"><?php echo htmlspecialchars($est['ref_no']);?></td>
                            <td><?php echo date('d/m/Y',strtotime($est['estimate_date']));?></td>
                            <td><b><?php echo htmlspecialchars($est['party_name']??'—');?></b></td>
                            <td class="num align-right">₹ <?php echo number_format($est['total_amount'],2);?></td>
                            <td class="align-center">
                                <span class="chip <?php echo $est['status']==='converted'?'chip-purple':'chip-gold';?>"><?php echo ucfirst($est['status']);?></span>
                                <!-- WhatsApp Shared Status Chip -->
                                <?php if (isset($sharedInvoices[(int) $est['id']])): ?>
                                    <span class="chip chip-shared" style="background:#E4F1EC;color:#0E6E59;margin-left:4px;" title="Last shared <?php echo htmlspecialchars(date('d M, g:i A', strtotime($sharedInvoices[(int) $est['id']]))); ?>">✓ Shared</span>
                                <?php endif; ?>
                            </td>
                            
                            <td class="align-right no-export" onclick="event.stopPropagation();">
                                <div style="display:flex; align-items:center; justify-content:flex-end; gap:8px; white-space:nowrap;">
                                    
                                    <?php if ($est['status'] !== 'converted'): ?>
                                    <a href="sale_invoice_new.php?from_estimate=<?php echo $est['id']; ?>" style="background:#eef4ff; color:#2563eb; border:1px solid #bfdbfe; padding:6px 12px; border-radius:6px; font-size:12.5px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; transition:all 0.2s;" onmouseover="this.style.background='#2563eb'; this.style.color='#fff';" onmouseout="this.style.background='#eef4ff'; this.style.color='#2563eb';">
                                        &#128717;️ Convert to Sale
                                    </a>
                                    <?php else: ?>
                                    <span style="background:#f3f4f6; color:#9ca3af; border:1px solid #e5e7eb; padding:6px 12px; border-radius:6px; font-size:12.5px; font-weight:700; display:inline-flex; align-items:center; cursor:not-allowed;">
                                        &#10003; Converted
                                    </span>
                                    <?php endif; ?>
                                    
                                    <div class="action-dd">
                                        <button type="button" class="action-btn" onclick="toggleAction(event, 'dd-<?php echo $est['id']; ?>')">⋮</button>
                                        <div class="action-menu-box" id="dd-<?php echo $est['id']; ?>">
                                            <a href="estimate_new.php?id=<?php echo $est['id']; ?>"><i class="ph ph-note-pencil" style="color: #3b82f6;"></i> View / Edit</a>
                                            
                                            <!-- 🚀 CONNECTED TO NEW WHATSAPP ENGINE -->
                                            <a href="javascript:void(0)" onclick="event.stopPropagation(); shareDocumentWhatsApp(<?php echo htmlspecialchars(json_encode($est['phone_no'] ?? '')); ?>, <?php echo htmlspecialchars(json_encode($est['ref_no'])); ?>, <?php echo htmlspecialchars(json_encode($est['total_amount'])); ?>, <?php echo $est['id']; ?>, <?php echo htmlspecialchars(json_encode($est['party_id'] ?? '')); ?>, <?php echo htmlspecialchars(json_encode($est['party_name'] ?? '')); ?>, this, <?php echo htmlspecialchars(json_encode(md5($est['id'] . $company_id . 'SuccessWorks2026'))); ?>, 'estimate')"><i class="ph ph-share-network" style="color: #16a34a;"></i> Share</a>
                                            
                                            <a href="estimate_new.php?duplicate=<?php echo $est['id']; ?>"><i class="ph ph-copy" style="color: #f59e0b;"></i> Duplicate</a>
                                            <a href="estimate_print.php?id=<?php echo $est['id']; ?>"><i class="ph ph-eye" style="color: #8b5cf6;"></i> Preview</a>
                                            <div class="menu-divider"></div>
                                            <button type="button" class="text-red" onclick="event.stopPropagation();confirmDelete(<?php echo $est['id']; ?>, 'estimate')"><i class="ph ph-trash"></i> Delete</button>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach;?>
                        </tbody>
                    </table>
                </div>
            <?php endif;?>
            </div>
        </div>
    </div>
</div>

<div class="am-overlay" id="amOverlay" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,.5); z-index:99999; align-items:center; justify-content:center; padding:20px;">
    <div style="background:#fff; border-radius:16px; padding:28px; max-width:400px; width:100%; box-shadow:0 24px 60px rgba(0,0,0,.2); text-align:center;">
        <h3 style="margin:0 0 12px; font-size:17px; color:#0f172a;">Delete this record?</h3>
        <p style="margin:0 0 22px; color:#64748b; font-size:13.5px;">This will remove it from your list. This action can be undone by contacting support if needed.</p>
        <div style="display:flex; gap:12px; justify-content:center;">
            <button type="button" onclick="amCloseConfirm()" style="padding:11px 22px; border:1px solid #d1d5db; background:#fff; color:#374151; border-radius:10px; cursor:pointer; font-weight:700; font-size:13px;">Cancel</button>
            <button type="button" id="amConfirmBtn" style="padding:11px 22px; border:none; background:#ef4444; color:#fff; border-radius:10px; cursor:pointer; font-weight:700; font-size:13px;">Yes, Delete</button>
        </div>
    </div>
</div>
<style>.am-overlay.am-show { display:flex !important; } .am-deleting { opacity:0; transform:scale(0.97); transition:all 0.28s ease; }</style>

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

function onRangeChange(){ document.getElementById('filterForm').submit(); }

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

document.addEventListener('click', () => { document.querySelectorAll('.action-menu-box').forEach(b => b.classList.remove('open')); });

document.querySelector('.table-responsive')?.addEventListener('scroll', () => {
    if (!document.querySelector('.action-menu-box.open')) return;
    document.querySelectorAll('.action-menu-box').forEach(b => b.classList.remove('open'));
}, {passive: true});

let _amId = null, _amModule = null;
function confirmDelete(id, module) {
    document.querySelectorAll('.action-menu-box').forEach(b => b.classList.remove('open'));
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
<script>
(function () {
    function getRows() {
        var rows = document.querySelectorAll('table.tbl tbody tr[data-id], table.tbl tbody tr.clickable');
        return Array.prototype.filter.call(rows, function (r) { return r.offsetParent !== null; });
    }
    var activeIndex = -1;
    function clearHighlight(rows) { rows.forEach(function (r) { r.classList.remove('kb-row-active'); }); }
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

        if (e.key === 'ArrowDown') { e.preventDefault(); activeIndex = Math.min(activeIndex + 1, rows.length - 1); highlight(rows, activeIndex);
        } else if (e.key === 'ArrowUp') { e.preventDefault(); activeIndex = Math.max(activeIndex - 1, 0); highlight(rows, activeIndex);
        } else if (e.key === 'Enter') { if (activeIndex < 0 || !rows[activeIndex]) return; e.preventDefault(); rows[activeIndex].click(); }
    });
})();
</script>
<style>.kb-row-active { outline: 2px solid #001a40; outline-offset: -2px; background-color: #eef2ff !important; }</style>

<!-- 🚀 UNIVERSAL WHATSAPP ENGINE INCLUDED HERE 🚀 -->
<?php include 'includes/whatsapp_engine.php'; ?>

</body>
</html>