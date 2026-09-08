<?php
session_start();
require_once 'db.php';

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) { header("Location: select_company.php"); exit(); }

$company_id = $_SESSION['company_id'];
$activePage = 'salary_labor';

// ── FETCH ALL EMPLOYEES WHO HAVE AT LEAST ONE ADVANCE (grouped, for left list) ──
$stmt = $pdo->prepare("
    SELECT e.id AS employee_id, e.employee_name, e.designation,
        COALESCE(SUM(ea.amount),0) AS total_given,
        COALESCE(SUM(ea.recovered_amount),0) AS total_recovered,
        COALESCE(SUM(CASE WHEN ea.status='Active' THEN ea.amount - ea.recovered_amount ELSE 0 END),0) AS outstanding,
        COUNT(ea.id) AS advance_count
    FROM employees e
    JOIN employee_advances ea ON ea.employee_id = e.id AND ea.company_id = e.company_id
    WHERE e.company_id = ?
    GROUP BY e.id, e.employee_name, e.designation
    ORDER BY e.employee_name ASC
");
$stmt->execute([$company_id]);
$empGroups = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── SELECTED EMPLOYEE ──
$selectedEmpId = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : (count($empGroups) ? $empGroups[0]['employee_id'] : 0);
$selectedEmp   = null;
$advances      = [];

if ($selectedEmpId) {
    foreach ($empGroups as $g) { if ($g['employee_id'] == $selectedEmpId) { $selectedEmp = $g; break; } }

    if ($selectedEmp) {
        $stmt = $pdo->prepare("
            SELECT ea.*, (ea.amount - ea.recovered_amount) AS balance
            FROM employee_advances ea
            WHERE ea.employee_id = ? AND ea.company_id = ?
            ORDER BY ea.advance_date DESC, ea.id DESC
        ");
        $stmt->execute([$selectedEmpId, $company_id]);
        $advances = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ── COMPANY-WIDE TOTALS for summary bar ──
$totalOutstanding = 0; $totalGivenAll = 0;
foreach ($empGroups as $g) {
    $totalOutstanding += (float)$g['outstanding'];
    $totalGivenAll    += (float)$g['total_given'];
}

// ── INLINE SVG ICONS (same set used across the app) ──
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'search'  => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
        'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'sort'    => '<path d="M3 6h18M7 12h10M11 18h2"/>',
        'filter'  => '<path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/>',
        'dots'    => '<circle cx="12" cy="5" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.5" fill="currentColor" stroke="none"/>',
        'edit'    => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
        'check'   => '<path d="M20 6 9 17l-5-5"/>',
        'plus'    => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'coins'   => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}

function mi($href, $icon, $color, $label, $confirmJs='', $target='', $red=false) {
    $textColor = $red ? '#ef4444' : '#334155';
    $onclick = $confirmJs !== ''
        ? 'event.stopPropagation(); return confirm(\''.addslashes($confirmJs).'\');'
        : 'event.stopPropagation();';
    $targetAttr = $target !== '' ? ' target="'.htmlspecialchars($target).'"' : '';
    return '<a class="am-item" href="'.htmlspecialchars($href).'"'.$targetAttr.' onclick="'.$onclick.'" style="display:flex;flex-direction:row;align-items:center;gap:10px;padding:9px 16px;font-size:13px;font-weight:600;color:'.$textColor.';text-decoration:none;white-space:nowrap;background:none;border:none;width:100%;cursor:pointer;box-sizing:border-box;">'.svg($icon,16,$color).'<span style="line-height:1;">'.$label.'</span></a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Employee Advances — Successworks</title>
<link href="theme.css?v=<?php echo filemtime('theme.css'); ?>" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime('app-layout.css'); ?>" rel="stylesheet">
<style>
    @media screen and (min-width: 993px) {
        .party-layout { display:flex !important; flex-direction:row !important; height:calc(100vh - 120px) !important; }
        .party-list { width:320px !important; max-width:320px !important; border-right:1px solid var(--border) !important; border-bottom:none !important; display:flex !important; flex-direction:column !important; }
        .party-detail { flex:1 !important; display:flex !important; flex-direction:column !important; }
    }

    .tb-btn {
        flex-shrink:0; width:36px; height:36px;
        border:1.5px solid #e2e8f0; border-radius:10px;
        background:#fff; display:flex; align-items:center; justify-content:center;
        cursor:pointer; color:#475569; transition:all 0.15s; position:relative; padding:0; outline:none;
    }
    .tb-btn:hover { border-color:#2563eb; color:#2563eb; background:#eef4ff; }
    .tb-btn.active { border-color:#2563eb; color:#2563eb; background:#eef4ff; }
    .tb-btn svg { display:block; }
    .tb-btn.xls-btn { background:#16a34a; border-color:#16a34a; color:#fff; width:auto; padding:0 12px; font-size:12px; font-weight:800; }
    .tb-btn.xls-btn:hover { background:#15803d; border-color:#15803d; color:#fff; }
    .filter-dot { position:absolute; top:4px; right:4px; width:7px; height:7px; background:#ef4444; border-radius:50%; display:none; border:1.5px solid #fff; }
    .tb-btn.has-filter .filter-dot { display:block; }

    .pl-toolbar { display:flex; align-items:center; gap:7px; padding:8px 10px; border-bottom:1px solid var(--border); background:#fff; position:relative; }
    .pl-search-wrap { flex:1; }
    .pl-search-wrap input { width:100%; border:1.5px solid #e2e8f0; border-radius:8px; padding:7px 12px; font-size:13px; background:#f8fafc; outline:none; box-sizing:border-box; font-family:inherit; }
    .pl-search-wrap input:focus { border-color:#2563eb; background:#fff; }

    .item-summary-bar { display:flex; border-bottom:1px solid #f1f5f9; background:#fafbfc; flex-shrink:0; }
    .isb-item { flex:1; text-align:center; padding:7px 4px; border-right:1px solid #f1f5f9; }
    .isb-item:last-child { border-right:none; }
    .isb-lbl { font-size:9.5px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.3px; }
    .isb-val { font-size:12px; font-weight:800; margin-top:1px; }
    .isb-val.green { color:#16a34a; } .isb-val.red { color:#dc2626; } .isb-val.blue { color:#2563eb; }

    .filter-panel { position:absolute; top:calc(100% + 4px); left:8px; right:8px; background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 16px 40px rgba(0,0,0,0.16); z-index:500; padding:16px; display:none; }
    .filter-panel.open { display:block; }
    @media screen and (min-width:993px) {
        .fp-item  { width:290px; left:8px; right:auto; }
        .fp-trans { width:270px; right:0; left:auto; }
    }
    .fp-hd { font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase; letter-spacing:0.6px; margin-bottom:12px; }
    .fp-section { margin-bottom:14px; }
    .fp-lbl { font-size:12.5px; font-weight:700; color:#334155; margin-bottom:7px; }
    .fp-chips { display:flex; flex-wrap:wrap; gap:6px; }
    .fp-chip { padding:5px 13px; border-radius:100px; border:1.5px solid #e2e8f0; background:#f8fafc; font-size:12px; font-weight:600; color:#475569; cursor:pointer; transition:all 0.15s; user-select:none; }
    .fp-chip:hover { border-color:#2563eb; color:#2563eb; }
    .fp-chip.selected { background:#2563eb; border-color:#2563eb; color:#fff; }
    .fp-chip.chip-green.selected { background:#16a34a; border-color:#16a34a; }
    .fp-chip.chip-red.selected { background:#dc2626; border-color:#dc2626; }
    .fp-row { display:flex; gap:8px; }
    .fp-select,.fp-input { padding:7px 10px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; color:#334155; font-family:inherit; background:#f8fafc; outline:none; }
    .fp-select { flex:1; cursor:pointer; } .fp-input { flex:1.2; }
    .fp-select:focus,.fp-input:focus { border-color:#2563eb; background:#fff; }
    .fp-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:12px; border-top:1px solid #f1f5f9; }
    .fp-clear { padding:8px 18px; border:1.5px solid #e2e8f0; border-radius:8px; background:#fff; font-size:13px; font-weight:700; color:#475569; cursor:pointer; font-family:inherit; }
    .fp-apply { padding:8px 22px; border:none; border-radius:8px; background:#dc2626; color:#fff; font-size:13px; font-weight:700; cursor:pointer; font-family:inherit; }
    .fp-apply:hover { background:#b91c1c; }

    .item-hero { display:flex; justify-content:space-between; align-items:flex-start; padding:20px 24px; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:16px; }
    .item-hero-left .pd-name { font-size:20px; font-weight:800; color:#0f172a; margin-bottom:4px; }
    .item-hero-left .role-sub { font-size:12.5px; color:#64748b; }
    .item-hero-prices { display:flex; gap:28px; flex-wrap:wrap; margin-top:14px; }
    .ihp-lbl { font-size:11px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.4px; }
    .ihp-val { font-size:16px; font-weight:800; color:#0f172a; margin-top:2px; }
    .ihp-val.red { color:#dc2626; }
    .ihp-val.green { color:#16a34a; }
    .btn-give-advance {
        display:inline-flex; align-items:center; gap:7px;
        background:#2563eb; color:#fff; border:none;
        padding:9px 18px; border-radius:9px; font-size:13px; font-weight:800;
        cursor:pointer; text-decoration:none;
    }
    .btn-give-advance:hover { background:#1d4ed8; }

    .trans-toolbar { display:flex; align-items:center; gap:7px; padding:10px 14px; border-bottom:1px solid #f1f5f9; background:#fff; position:relative; }
    .trans-title-lbl { font-size:13px; font-weight:800; color:#0f172a; flex:1; }
    .trans-search-bar { display:none; padding:8px 14px; border-bottom:1px solid #f1f5f9; background:#fafbfc; }
    .trans-search-bar input { width:100%; padding:7px 12px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; box-sizing:border-box; font-family:inherit; }
    .trans-search-bar input:focus { border-color:#2563eb; }

    .am-wrap { position:relative; display:inline-flex; align-items:center; justify-content:flex-end; }
    .am-trigger { background:none; border:none; color:#64748b; cursor:pointer; padding:5px; display:flex; align-items:center; border-radius:6px; transition:background 0.15s; }
    .am-trigger:hover { background:#f1f5f9; color:#0f172a; }
    .am-menu {
        display:none; position:fixed; z-index:9999;
        background:#fff; border:1px solid #e8edf3; border-radius:10px;
        box-shadow:0 8px 24px rgba(0,0,0,0.13);
        min-width:200px; width:max-content; max-width:250px; padding:4px 0;
    }
    .am-menu.open { display:block; animation:amFade 0.14s ease; }
    @keyframes amFade { from{opacity:0;transform:scale(0.95) translateY(-4px);} to{opacity:1;transform:scale(1) translateY(0);} }
    .am-item > svg { flex-shrink:0 !important; display:block !important; min-width:16px !important; }
    .am-item.red { color:#ef4444 !important; }
    .am-item.red:hover { background:#fef2f2; }
    .am-divider { height:1px; background:#f1f5f9; margin:3px 0; }

    .trans-table-wrap { padding:0 14px 24px; overflow-x:auto; overflow-y:auto; flex:1; min-height:200px; }
    tr.trans-row:hover { background:#f7f9fc; }
    .status-badge { display:inline-block; padding:2px 10px; border-radius:100px; font-size:11px; font-weight:700; }
    .status-active   { background:#fff8ec; color:#d97706; }
    .status-settled   { background:#f0fdf4; color:#16a34a; }
    .status-cancelled { background:#f1f5f9; color:#64748b; text-decoration:line-through; }
    .sort-th { cursor:pointer; user-select:none; white-space:nowrap; }
    .sort-th:hover { color:#2563eb; }

    .flash-msg { margin:16px 24px 0; padding:10px 16px; border-radius:8px; font-size:12.5px; font-weight:700; background:#f0fdf4; color:#16a34a; }

    @media (max-width:640px) {
        .trans-toolbar { padding:8px 10px; gap:5px; }
        .trans-table-wrap { padding:0 8px 16px; }
        .item-hero { flex-direction:column; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Employee Advances</div>
            <div class="topbar-actions">
                <a href="advance_new.php" class="btn btn-blue" style="text-decoration:none;gap:8px;display:inline-flex;align-items:center;">
                    <?php echo svg('plus',16); ?> Give Advance
                </a>
            </div>
        </div>

        <?php if (isset($_GET['added'])): ?>
            <div class="flash-msg">✓ Advance recorded successfully. It will auto-deduct from the employee's next salary.</div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="flash-msg">✓ Advance updated successfully.</div>
        <?php elseif (isset($_GET['settled'])): ?>
            <div class="flash-msg">✓ Advance marked as settled.</div>
        <?php elseif (isset($_GET['deleted'])): ?>
            <div class="flash-msg" style="background:#fef2f2;color:#dc2626;">✓ Advance entry deleted.</div>
        <?php endif; ?>

        <div class="content" style="padding:0;">
            <div class="party-layout">

                <!-- ══ LEFT: EMPLOYEE LIST (with advances) ══ -->
                <div class="party-list" style="position:relative; display:flex; flex-direction:column;">

                    <div class="pl-toolbar">
                        <div class="pl-search-wrap">
                            <input type="text" id="empSearchInput" placeholder="Search Employee" oninput="applyEmpFilter()" autocomplete="off">
                        </div>
                        <button class="tb-btn" id="empSortBtn" title="Sort" onclick="cycleSortEmp()">
                            <?php echo svg('sort',16); ?>
                        </button>
                        <button class="tb-btn" id="empFilterBtn" title="Filter" onclick="togglePanel('empFilterPanel','empFilterBtn',event)">
                            <?php echo svg('filter',16); ?>
                            <span class="filter-dot" id="empFilterDot"></span>
                        </button>

                        <div class="filter-panel fp-item" id="empFilterPanel">
                            <div class="fp-hd">Filter Employees</div>
                            <div class="fp-section">
                                <div class="fp-lbl">Advance Status</div>
                                <div class="fp-chips">
                                    <div class="fp-chip selected" data-ef="all"       onclick="pickChip(this,'ef')">All</div>
                                    <div class="fp-chip chip-red" data-ef="pending"  onclick="pickChip(this,'ef')">Has Pending</div>
                                    <div class="fp-chip chip-green" data-ef="settled" onclick="pickChip(this,'ef')">Fully Settled</div>
                                </div>
                            </div>
                            <div class="fp-section">
                                <div class="fp-lbl">Outstanding Amount</div>
                                <div class="fp-row">
                                    <select class="fp-select" id="efAmtOp">
                                        <option value="">Equal to</option>
                                        <option value="lt">Less Than</option>
                                        <option value="gt">Greater Than</option>
                                    </select>
                                    <input type="number" class="fp-input" id="efAmtVal" placeholder="Amount">
                                </div>
                            </div>
                            <div class="fp-actions">
                                <button class="fp-clear" onclick="clearEmpFilter()">Clear</button>
                                <button class="fp-apply" onclick="applyEmpFilter(true)">Apply</button>
                            </div>
                        </div>
                    </div>

                    <div class="item-summary-bar">
                        <div class="isb-item"><div class="isb-lbl">Total Given</div><div class="isb-val blue" id="summGiven">₹ <?php echo number_format($totalGivenAll,0); ?></div></div>
                        <div class="isb-item"><div class="isb-lbl">Outstanding</div><div class="isb-val red" id="summOutstanding">₹ <?php echo number_format($totalOutstanding,0); ?></div></div>
                        <div class="isb-item"><div class="isb-lbl">Employees</div><div class="isb-val green" id="summCount"><?php echo count($empGroups); ?></div></div>
                    </div>

                    <div class="party-thead"><span>Employee</span><span>Outstanding</span></div>

                    <div class="party-rows" id="empRows">
                        <?php if (empty($empGroups)): ?>
                            <div class="empty-state">No advances given yet. Click "Give Advance" to record one.</div>
                        <?php endif; ?>
                        <?php foreach ($empGroups as $g):
                            $isActive = ($g['employee_id'] == $selectedEmpId);
                            $out = (float)$g['outstanding'];
                        ?>
                        <a href="advances_list.php?employee_id=<?php echo $g['employee_id']; ?>"
                           class="party-row <?php echo $isActive ? 'active' : ''; ?>"
                           data-name="<?php echo strtolower(htmlspecialchars($g['employee_name'])); ?>"
                           data-outstanding="<?php echo $out; ?>"
                           data-pending="<?php echo $out > 0.005 ? '1' : '0'; ?>">
                            <span><?php echo htmlspecialchars($g['employee_name']); ?></span>
                            <span class="<?php echo $out > 0.005 ? 'amt-red' : ''; ?>">
                                <?php echo $out > 0.005 ? '₹ '.number_format($out,2) : '<span style="color:#16a34a;font-weight:700;">Settled</span>'; ?>
                            </span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ══ RIGHT: ADVANCE DETAIL ══ -->
                <div class="party-detail">
                    <?php if ($selectedEmp):
                        $outstanding = (float)$selectedEmp['outstanding'];
                    ?>

                    <div class="item-hero">
                        <div class="item-hero-left">
                            <div class="pd-name"><?php echo htmlspecialchars($selectedEmp['employee_name']); ?></div>
                            <div class="role-sub"><?php echo htmlspecialchars($selectedEmp['designation'] ?: 'Employee'); ?></div>
                            <div class="item-hero-prices">
                                <div>
                                    <div class="ihp-lbl">Total Advance Given</div>
                                    <div class="ihp-val">₹ <?php echo number_format($selectedEmp['total_given'],2); ?></div>
                                </div>
                                <div>
                                    <div class="ihp-lbl">Total Recovered</div>
                                    <div class="ihp-val green">₹ <?php echo number_format($selectedEmp['total_recovered'],2); ?></div>
                                </div>
                                <div>
                                    <div class="ihp-lbl">Outstanding Balance</div>
                                    <div class="ihp-val <?php echo $outstanding > 0.005 ? 'red' : 'green'; ?>">₹ <?php echo number_format($outstanding,2); ?></div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <a href="advance_new.php?employee_id=<?php echo $selectedEmpId; ?>" class="btn-give-advance">
                                <?php echo svg('plus',15,'#fff'); ?> Give New Advance
                            </a>
                        </div>
                    </div>

                    <div style="position:relative;">
                        <div class="trans-toolbar">
                            <span class="trans-title-lbl">Advance History</span>
                            <button class="tb-btn" title="Search" onclick="toggleTransSearch()"><?php echo svg('search',16); ?></button>
                            <button class="tb-btn xls-btn" onclick="exportAdvanceCSV()">xls</button>
                            <button class="tb-btn" id="transSortBtn" title="Sort by Date" onclick="sortTransBy('date')"><?php echo svg('sort',16); ?></button>
                            <button class="tb-btn" id="transFilterBtn" title="Filter" onclick="togglePanel('transFilterPanel','transFilterBtn',event)">
                                <?php echo svg('filter',16); ?>
                                <span class="filter-dot" id="transFilterDot"></span>
                            </button>
                        </div>

                        <div class="filter-panel fp-trans" id="transFilterPanel">
                            <div class="fp-hd">Filter Advance History</div>
                            <div class="fp-section">
                                <div class="fp-lbl">Status</div>
                                <div class="fp-chips">
                                    <div class="fp-chip selected" data-tf="all"       onclick="pickChip(this,'tf')">All</div>
                                    <div class="fp-chip chip-red" data-tf="Active"    onclick="pickChip(this,'tf')">Active</div>
                                    <div class="fp-chip chip-green" data-tf="Settled" onclick="pickChip(this,'tf')">Settled</div>
                                    <div class="fp-chip" data-tf="Cancelled" onclick="pickChip(this,'tf')">Cancelled</div>
                                </div>
                            </div>
                            <div class="fp-actions">
                                <button class="fp-clear" onclick="clearTransFilter()">Clear</button>
                                <button class="fp-apply" onclick="applyTransFilter(true)">Apply</button>
                            </div>
                        </div>
                    </div>

                    <div class="trans-search-bar" id="transSearchBar">
                        <input type="text" id="transSearchInput" placeholder="Search advance history..." oninput="applyTransFilter()">
                    </div>

                    <div class="trans-table-wrap">
                        <table class="tbl" id="transTable">
                            <thead>
                                <tr>
                                    <th class="sort-th" onclick="sortTransBy('date')">Date ↕</th>
                                    <th class="sort-th" onclick="sortTransBy('amount')">Amount ↕</th>
                                    <th>Payment Type</th>
                                    <th>Reason</th>
                                    <th class="sort-th" onclick="sortTransBy('recovered')">Recovered ↕</th>
                                    <th class="sort-th" onclick="sortTransBy('balance')">Balance ↕</th>
                                    <th>Status</th>
                                    <th style="text-align:right; min-width:50px;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="transBody">
                            <?php if (empty($advances)): ?>
                                <tr><td colspan="8" class="empty-state">No advance entries yet for this employee.</td></tr>
                            <?php else: foreach ($advances as $a):
                                $id = $a['id'];
                                $statusClass = 'status-' . strtolower($a['status']);
                                $menuId = 'am-adv-' . $id;
                            ?>
                            <tr class="trans-row"
                                data-date="<?php echo $a['advance_date']; ?>"
                                data-amount="<?php echo $a['amount']; ?>"
                                data-recovered="<?php echo $a['recovered_amount']; ?>"
                                data-balance="<?php echo $a['balance']; ?>"
                                data-status="<?php echo $a['status']; ?>"
                                data-search="<?php echo strtolower(htmlspecialchars($a['payment_type'].' '.$a['reason'].' '.$a['advance_date'])); ?>">
                                <td><?php echo date('d/m/Y', strtotime($a['advance_date'])); ?></td>
                                <td>₹ <?php echo number_format($a['amount'],2); ?></td>
                                <td><?php echo htmlspecialchars($a['payment_type']); ?></td>
                                <td><?php echo htmlspecialchars($a['reason'] ?: '—'); ?></td>
                                <td style="color:#16a34a;font-weight:700;">₹ <?php echo number_format($a['recovered_amount'],2); ?></td>
                                <td style="<?php echo $a['balance']>0.005 ? 'color:#dc2626;font-weight:700;' : ''; ?>">₹ <?php echo number_format($a['balance'],2); ?></td>
                                <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $a['status']; ?></span></td>
                                <td style="text-align:right;" onclick="event.stopPropagation();">
                                    <div class="am-wrap">
                                        <button class="am-trigger" onclick="toggleAmMenu('<?php echo $menuId;?>',event)" title="Actions"><?php echo svg('dots',18); ?></button>
                                        <?php
                                        echo '<div class="am-menu" id="'.$menuId.'">';
                                        echo mi("advance_new.php?id=$id",'edit','#3b82f6','Edit');
                                        if ($a['status'] === 'Active') {
                                            echo mi("settle_advance.php?id=$id",'check','#16a34a','Mark Settled','Mark this advance as fully settled?');
                                        }
                                        echo '<div class="am-divider"></div>';
                                        echo mi("delete_advance.php?id=$id",'trash','#ef4444','Delete','Delete this advance entry permanently? This cannot be undone.','',true);
                                        echo '</div>';
                                        ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                        <div id="noTransMsg" style="display:none;text-align:center;padding:28px;color:#94a3b8;font-size:13px;">No advance entries match your filter.</div>
                    </div>

                    <?php else: ?>
                        <div class="empty-state">No employee selected. <a href="advance_new.php">Give an advance</a> to get started.</div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
var empFilterMode='all', transStatusFilter='all', empSortIdx=0, transSortCol='date', transSortDir='desc';

function pickChip(el,group){
    el.closest('.fp-chips').querySelectorAll('.fp-chip').forEach(c=>c.classList.remove('selected'));
    el.classList.add('selected');
    if(group==='ef') empFilterMode=el.dataset.ef;
    if(group==='tf') transStatusFilter=el.dataset.tf;
}

function togglePanel(panelId,btnId,e){
    if(e) e.stopPropagation();
    ['empFilterPanel','transFilterPanel'].forEach(function(id){
        if(id!==panelId) document.getElementById(id).classList.remove('open');
    });
    document.getElementById(panelId).classList.toggle('open');
}

document.addEventListener('click',function(e){
    if(!e.target.closest('.filter-panel')&&!e.target.closest('#empFilterBtn')&&!e.target.closest('#transFilterBtn')){
        document.getElementById('empFilterPanel').classList.remove('open');
        document.getElementById('transFilterPanel').classList.remove('open');
    }
    if(!e.target.closest('.am-wrap')){
        document.querySelectorAll('.am-menu.open').forEach(m=>m.classList.remove('open'));
    }
});

// ── EMPLOYEE FILTER ──
function applyEmpFilter(closePanel){
    var q=document.getElementById('empSearchInput').value.toLowerCase().trim();
    var amtOp=document.getElementById('efAmtOp').value;
    var amtVal=parseFloat(document.getElementById('efAmtVal').value);
    var hasFilter=(empFilterMode!=='all')||(amtOp&&!isNaN(amtVal));
    document.getElementById('empFilterBtn').classList.toggle('has-filter',hasFilter);
    document.getElementById('empFilterDot').style.display=hasFilter?'block':'none';

    var rows=document.querySelectorAll('#empRows .party-row');
    var cnt=0, given=0, outstanding=0;
    rows.forEach(function(row){
        var name=row.dataset.name||'', out=parseFloat(row.dataset.outstanding)||0, pending=row.dataset.pending==='1', show=true;
        if(q&&!name.includes(q)) show=false;
        if(show&&empFilterMode==='pending'&&!pending) show=false;
        if(show&&empFilterMode==='settled'&&pending) show=false;
        if(show&&amtOp&&!isNaN(amtVal)){
            if(amtOp==='lt'&&!(out<amtVal)) show=false;
            if(amtOp==='gt'&&!(out>amtVal)) show=false;
            if(amtOp===''&&Math.abs(out-amtVal)>0.01) show=false;
        }
        row.style.display=show?'flex':'none';
        if(show){ cnt++; outstanding+=out; }
    });
    document.getElementById('summCount').textContent=cnt;
    document.getElementById('summOutstanding').textContent='₹ '+Math.round(outstanding).toLocaleString('en-IN');
    if(closePanel) document.getElementById('empFilterPanel').classList.remove('open');
}
function clearEmpFilter(){
    empFilterMode='all';
    document.getElementById('efAmtOp').value='';
    document.getElementById('efAmtVal').value='';
    document.querySelectorAll('#empFilterPanel .fp-chip').forEach(c=>c.classList.remove('selected'));
    document.querySelector('#empFilterPanel .fp-chip[data-ef="all"]').classList.add('selected');
    applyEmpFilter(true);
}

// ── EMPLOYEE SORT ──
var sortModes=['name','out-desc','out-asc'];
function cycleSortEmp(){
    empSortIdx=(empSortIdx+1)%sortModes.length;
    var mode=sortModes[empSortIdx];
    var c=document.getElementById('empRows');
    var rows=Array.from(c.querySelectorAll('.party-row'));
    rows.sort(function(a,b){
        if(mode==='name') return a.dataset.name.localeCompare(b.dataset.name);
        var oa=parseFloat(a.dataset.outstanding), ob=parseFloat(b.dataset.outstanding);
        return mode==='out-desc'?ob-oa:oa-ob;
    });
    rows.forEach(r=>c.appendChild(r));
}

// ── TRANS SEARCH / FILTER / SORT ──
function toggleTransSearch(){
    var bar=document.getElementById('transSearchBar');
    var vis=bar.style.display==='block';
    bar.style.display=vis?'none':'block';
    if(!vis) document.getElementById('transSearchInput').focus();
}
function applyTransFilter(closePanel){
    var searchQ=document.getElementById('transSearchInput')?document.getElementById('transSearchInput').value.toLowerCase():'';
    var hasFilter=(transStatusFilter!=='all');
    document.getElementById('transFilterBtn').classList.toggle('has-filter',hasFilter);
    document.getElementById('transFilterDot').style.display=hasFilter?'block':'none';
    var rows=document.querySelectorAll('#transBody .trans-row'), anyVis=false;
    rows.forEach(function(row){
        var status=row.dataset.status||'', search=row.dataset.search||'', show=true;
        if(transStatusFilter!=='all'&&status!==transStatusFilter) show=false;
        if(show&&searchQ&&!search.includes(searchQ)) show=false;
        row.style.display=show?'':'none';
        if(show) anyVis=true;
    });
    document.getElementById('noTransMsg').style.display=anyVis?'none':'block';
    if(closePanel) document.getElementById('transFilterPanel').classList.remove('open');
}
function clearTransFilter(){
    transStatusFilter='all';
    document.querySelectorAll('#transFilterPanel .fp-chip').forEach(c=>c.classList.remove('selected'));
    document.querySelector('#transFilterPanel .fp-chip[data-tf="all"]').classList.add('selected');
    applyTransFilter(true);
}
function sortTransBy(col){
    if(transSortCol===col){ transSortDir=transSortDir==='asc'?'desc':'asc'; }
    else { transSortCol=col; transSortDir=col==='date'?'desc':'asc'; }
    var tbody=document.getElementById('transBody'); if(!tbody) return;
    var rows=Array.from(tbody.querySelectorAll('.trans-row'));
    rows.sort(function(a,b){
        var va,vb;
        if(col==='date'){va=a.dataset.date;vb=b.dataset.date;}
        if(col==='amount'){va=parseFloat(a.dataset.amount);vb=parseFloat(b.dataset.amount);}
        if(col==='recovered'){va=parseFloat(a.dataset.recovered);vb=parseFloat(b.dataset.recovered);}
        if(col==='balance'){va=parseFloat(a.dataset.balance);vb=parseFloat(b.dataset.balance);}
        if(typeof va==='string') return transSortDir==='asc'?va.localeCompare(vb):vb.localeCompare(va);
        return transSortDir==='asc'?va-vb:vb-va;
    });
    rows.forEach(r=>tbody.appendChild(r));
}

// ── 3-DOT MENU (fixed positioning) ──
function toggleAmMenu(menuId,e){
    e.stopPropagation();
    var trigger = e.currentTarget || e.target.closest('.am-trigger');
    document.querySelectorAll('.am-menu.open').forEach(function(m){ if(m.id!==menuId) m.classList.remove('open'); });
    var menu = document.getElementById(menuId);
    if(!menu) return;
    var willOpen = !menu.classList.contains('open');
    menu.classList.toggle('open');
    if (willOpen && trigger) {
        menu.style.visibility = 'hidden';
        menu.style.left = '0px'; menu.style.top = '0px';
        var btnRect = trigger.getBoundingClientRect();
        var menuRect = menu.getBoundingClientRect();
        var vw = window.innerWidth, vh = window.innerHeight, margin = 8;
        var top = btnRect.bottom + 4;
        var left = btnRect.right - menuRect.width;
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
// passive:true lets the browser start scrolling immediately instead
// of waiting to see if this handler blocks it; the cheap querySelector
// check below skips the heavier querySelectorAll+forEach entirely when
// no menu is open, which is true for the vast majority of scroll events.
window.addEventListener('scroll', function(){
    if (!document.querySelector('.am-menu.open')) return;
    document.querySelectorAll('.am-menu.open').forEach(function(m){ m.classList.remove('open'); });
}, {capture: true, passive: true});
window.addEventListener('resize', function(){
    document.querySelectorAll('.am-menu.open').forEach(function(m){ m.classList.remove('open'); });
});

// ── EXCEL EXPORT ──
function exportAdvanceCSV(){
    var emp=<?php echo json_encode($selectedEmp?$selectedEmp['employee_name']:'Employee'); ?>;
    var rows=document.querySelectorAll('#transBody .trans-row');
    if(!rows.length){alert('No advance entries to export.');return;}
    var lines=['"Date","Amount","Payment Type","Reason","Recovered","Balance","Status"'];
    rows.forEach(function(row){
        if(row.style.display==='none') return;
        var cells=row.querySelectorAll('td');
        var vals=[];
        for(var i=0;i<7;i++){
            var text=cells[i]?cells[i].textContent.trim():'';
            if(i===1||i===4||i===5) text=text.replace(/[₹,\s]/g,'');
            vals.push((i===1||i===4||i===5)?text:'"'+text+'"');
        }
        lines.push(vals.join(','));
    });
    var csv='\uFEFF'+lines.join('\r\n');
    var blob=new Blob([csv],{type:'text/csv;charset=utf-8;'});
    var a=document.createElement('a');
    a.href=URL.createObjectURL(blob);
    a.download='advances_'+emp.replace(/\s+/g,'_')+'.csv';
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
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
