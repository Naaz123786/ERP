<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('salary_labor');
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

// ── DATE RANGE FILTER (defaults to current month) ──
$fromDate = $_GET['from'] ?? date('Y-m-01');
$toDate   = $_GET['to']   ?? date('Y-m-t');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) $fromDate = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate))   $toDate   = date('Y-m-t');

// ── STATUS FILTER ──
$statusFilter = $_GET['status'] ?? 'all'; // all | Active | Settled | Cancelled

// ── FETCH ALL ADVANCE ENTRIES IN RANGE ──
$sql = "
    SELECT ea.*, e.employee_name, e.designation,
           (ea.amount - ea.recovered_amount) AS balance
    FROM employee_advances ea
    JOIN employees e ON e.id = ea.employee_id
    WHERE ea.company_id = ? AND ea.advance_date BETWEEN ? AND ?
";
$params = [$company_id, $fromDate, $toDate];
if ($statusFilter !== 'all') {
    $sql .= " AND ea.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY ea.advance_date DESC, e.employee_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$advances = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── RECOVERY HISTORY IN RANGE (from advance_recoveries, shows which salary month recovered what) ──
$stmt = $pdo->prepare("
    SELECT ar.*, e.employee_name
    FROM advance_recoveries ar
    JOIN employees e ON e.id = ar.employee_id
    WHERE ar.company_id = ? AND ar.recovery_date BETWEEN ? AND ?
    ORDER BY ar.recovery_date DESC
");
$stmt->execute([$company_id, $fromDate, $toDate]);
$recoveries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── COMPANY-WIDE ALL-TIME OUTSTANDING (regardless of date filter — this is "right now" money owed) ──
$stmt = $pdo->prepare("
    SELECT e.id, e.employee_name, e.designation,
        COALESCE(SUM(ea.amount),0) AS total_given,
        COALESCE(SUM(ea.recovered_amount),0) AS total_recovered,
        COALESCE(SUM(CASE WHEN ea.status='Active' THEN ea.amount - ea.recovered_amount ELSE 0 END),0) AS outstanding
    FROM employees e
    JOIN employee_advances ea ON ea.employee_id = e.id AND ea.company_id = e.company_id
    WHERE e.company_id = ?
    GROUP BY e.id, e.employee_name, e.designation
    HAVING outstanding > 0.005
    ORDER BY outstanding DESC
");
$stmt->execute([$company_id]);
$outstandingByEmp = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── SUMMARY TOTALS FOR THE SELECTED RANGE ──
$totalGivenInRange     = 0;
$totalRecoveredInRange = 0; // recovered via advance_recoveries within range
$totalOutstandingNow   = 0;
foreach ($advances as $a) { $totalGivenInRange += (float)$a['amount']; }
foreach ($recoveries as $r) { $totalRecoveredInRange += (float)$r['amount_recovered']; }
foreach ($outstandingByEmp as $o) { $totalOutstandingNow += (float)$o['outstanding']; }

function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'print'    => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'coins'    => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Advance Report — Successworks</title>
<link href="theme.css?v=<?php echo filemtime('theme.css'); ?>" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime('app-layout.css'); ?>" rel="stylesheet">
<style>
    .rp-filterbar {
        display:flex; align-items:flex-end; gap:14px; flex-wrap:wrap;
        background:#fff; border:1px solid var(--border); border-radius:10px;
        padding:16px 20px; margin-bottom:18px;
    }
    .rp-fgrp label { display:block; font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.3px; margin-bottom:5px; }
    .rp-fgrp input, .rp-fgrp select {
        border:1.5px solid #e2e8f0; border-radius:8px; padding:8px 12px;
        font-size:13px; font-family:inherit; background:#f8fafc; outline:none;
    }
    .rp-fgrp input:focus, .rp-fgrp select:focus { border-color:#2563eb; background:#fff; }
    .rp-apply-btn {
        background:#2563eb; color:#fff; border:none; padding:9px 20px;
        border-radius:8px; font-size:13px; font-weight:700; cursor:pointer;
    }
    .rp-apply-btn:hover { background:#1d4ed8; }

    .stat-row { display:flex; gap:16px; margin-bottom:20px; flex-wrap:wrap; }
    .stat-card {
        background:#fff; border:1px solid var(--border); border-radius:12px;
        padding:18px 20px; flex:1; min-width:200px; position:relative; overflow:hidden;
    }
    .stat-card::before {
        content:""; position:absolute; top:0; left:0; width:100%; height:3px;
        background:linear-gradient(90deg, var(--ac), var(--ac2));
    }
    .stat-card.amber { --ac:#d97706; --ac2:#fbbf24; }
    .stat-card.green { --ac:#16a34a; --ac2:#4ade80; }
    .stat-card.red   { --ac:#dc2626; --ac2:#f87171; }
    .stat-card.blue  { --ac:#2563eb; --ac2:#60a5fa; }
    .stat-label { font-size:11.5px; color:#64748b; font-weight:700; text-transform:uppercase; letter-spacing:0.3px; }
    .stat-value { font-size:22px; font-weight:900; margin-top:6px; color:#0f172a; }
    .stat-sub { font-size:11px; color:#94a3b8; margin-top:4px; }

    .rp-section-hd {
        display:flex; justify-content:space-between; align-items:center;
        margin:26px 0 12px;
    }
    .rp-section-hd h3 { margin:0; font-size:15px; font-weight:800; color:#0f172a; }
    .rp-section-hd .cnt-badge {
        background:#eef4ff; color:#2563eb; font-size:11px; font-weight:800;
        padding:2px 10px; border-radius:100px; margin-left:8px;
    }

    .rp-toolbar-btns { display:flex; gap:8px; }
    .rp-tb-btn {
        display:inline-flex; align-items:center; gap:6px;
        border:1.5px solid #e2e8f0; background:#fff; color:#475569;
        padding:7px 14px; border-radius:8px; font-size:12.5px; font-weight:700;
        cursor:pointer; text-decoration:none;
    }
    .rp-tb-btn:hover { border-color:#2563eb; color:#2563eb; background:#eef4ff; }

    .card { background:#fff; border:1px solid var(--border); border-radius:12px; overflow:hidden; }

    .status-badge { display:inline-block; padding:2px 10px; border-radius:100px; font-size:11px; font-weight:700; }
    .status-active    { background:#fff8ec; color:#d97706; }
    .status-settled    { background:#f0fdf4; color:#16a34a; }
    .status-cancelled  { background:#f1f5f9; color:#64748b; }

    .empty-row td { text-align:center; padding:40px; color:#94a3b8; font-size:13px; }

    @media print {
        .sidebar, .topbar-actions, .rp-filterbar, .rp-toolbar-btns { display:none !important; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Advance Report</div>
            <div class="topbar-actions">
                <a href="advances_list.php" class="btn btn-outline" style="text-decoration:none;">💵 Advances</a>
                <a href="salary_list.php" class="btn btn-outline" style="text-decoration:none;">📋 Salary / Payroll</a>
            </div>
        </div>

        <div class="content">

            <!-- ── DATE RANGE + STATUS FILTER ── -->
            <form method="GET" class="rp-filterbar">
                <div class="rp-fgrp">
                    <label>From Date</label>
                    <input type="date" name="from" value="<?php echo htmlspecialchars($fromDate); ?>">
                </div>
                <div class="rp-fgrp">
                    <label>To Date</label>
                    <input type="date" name="to" value="<?php echo htmlspecialchars($toDate); ?>">
                </div>
                <div class="rp-fgrp">
                    <label>Status</label>
                    <select name="status">
                        <option value="all"       <?php echo $statusFilter==='all'?'selected':''; ?>>All</option>
                        <option value="Active"    <?php echo $statusFilter==='Active'?'selected':''; ?>>Active</option>
                        <option value="Settled"   <?php echo $statusFilter==='Settled'?'selected':''; ?>>Settled</option>
                        <option value="Cancelled" <?php echo $statusFilter==='Cancelled'?'selected':''; ?>>Cancelled</option>
                    </select>
                </div>
                <button type="submit" class="rp-apply-btn">Apply Filter</button>
            </form>

            <!-- ── SUMMARY CARDS ── -->
            <div class="stat-row">
                <div class="stat-card amber">
                    <div class="stat-label">Advance Given (in range)</div>
                    <div class="stat-value">₹ <?php echo number_format($totalGivenInRange,2); ?></div>
                    <div class="stat-sub"><?php echo date('d M Y',strtotime($fromDate)); ?> – <?php echo date('d M Y',strtotime($toDate)); ?></div>
                </div>
                <div class="stat-card green">
                    <div class="stat-label">Recovered via Salary (in range)</div>
                    <div class="stat-value">₹ <?php echo number_format($totalRecoveredInRange,2); ?></div>
                    <div class="stat-sub">Auto-deducted from payroll</div>
                </div>
                <div class="stat-card red">
                    <div class="stat-label">Total Outstanding (right now)</div>
                    <div class="stat-value">₹ <?php echo number_format($totalOutstandingNow,2); ?></div>
                    <div class="stat-sub">Across all employees, all time</div>
                </div>
                <div class="stat-card blue">
                    <div class="stat-label">Employees with Pending Advance</div>
                    <div class="stat-value"><?php echo count($outstandingByEmp); ?></div>
                    <div class="stat-sub">Currently owe the company</div>
                </div>
            </div>

            <!-- ══ SECTION 1: OUTSTANDING BY EMPLOYEE (right now, all-time) ══ -->
            <div class="rp-section-hd">
                <h3>Outstanding Advance by Employee <span class="cnt-badge"><?php echo count($outstandingByEmp); ?></span></h3>
                <div class="rp-toolbar-btns">
                    <button type="button" class="rp-tb-btn" onclick="exportTable('outstandingTable','outstanding_advance')"><?php echo svg('download',14); ?> Export</button>
                    <button type="button" class="rp-tb-btn" onclick="window.print()"><?php echo svg('print',14); ?> Print</button>
                </div>
            </div>
            <div class="card">
                <div style="overflow-x:auto;">
                <table class="tbl" id="outstandingTable">
                    <thead>
                        <tr><th>Employee</th><th>Designation</th><th>Total Given</th><th>Total Recovered</th><th>Outstanding</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($outstandingByEmp)): ?>
                            <tr class="empty-row"><td colspan="6">🎉 No employees currently have a pending advance balance.</td></tr>
                        <?php else: foreach ($outstandingByEmp as $o): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($o['employee_name']); ?></b></td>
                            <td><?php echo htmlspecialchars($o['designation'] ?: '—'); ?></td>
                            <td>₹ <?php echo number_format($o['total_given'],2); ?></td>
                            <td style="color:#16a34a;">₹ <?php echo number_format($o['total_recovered'],2); ?></td>
                            <td style="color:#dc2626;font-weight:800;">₹ <?php echo number_format($o['outstanding'],2); ?></td>
                            <td><a href="advances_list.php?employee_id=<?php echo $o['id']; ?>" class="rp-tb-btn" style="padding:4px 10px;">View</a></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- ══ SECTION 2: ADVANCE ENTRIES GIVEN IN SELECTED RANGE ══ -->
            <div class="rp-section-hd">
                <h3>Advances Given <span class="cnt-badge"><?php echo count($advances); ?></span></h3>
                <div class="rp-toolbar-btns">
                    <button type="button" class="rp-tb-btn" onclick="exportTable('advancesTable','advances_given')"><?php echo svg('download',14); ?> Export</button>
                </div>
            </div>
            <div class="card">
                <div style="overflow-x:auto;">
                <table class="tbl" id="advancesTable">
                    <thead>
                        <tr><th>Date</th><th>Employee</th><th>Amount</th><th>Payment Type</th><th>Reason</th><th>Recovered</th><th>Balance</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($advances)): ?>
                            <tr class="empty-row"><td colspan="8">No advances given in this date range.</td></tr>
                        <?php else: foreach ($advances as $a): ?>
                        <tr>
                            <td><?php echo date('d/m/Y',strtotime($a['advance_date'])); ?></td>
                            <td><b><?php echo htmlspecialchars($a['employee_name']); ?></b></td>
                            <td>₹ <?php echo number_format($a['amount'],2); ?></td>
                            <td><?php echo htmlspecialchars($a['payment_type']); ?></td>
                            <td><?php echo htmlspecialchars($a['reason'] ?: '—'); ?></td>
                            <td style="color:#16a34a;">₹ <?php echo number_format($a['recovered_amount'],2); ?></td>
                            <td style="<?php echo $a['balance']>0.005?'color:#dc2626;font-weight:700;':''; ?>">₹ <?php echo number_format($a['balance'],2); ?></td>
                            <td><span class="status-badge status-<?php echo strtolower($a['status']); ?>"><?php echo $a['status']; ?></span></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- ══ SECTION 3: RECOVERY HISTORY (which salary payment recovered what) ══ -->
            <div class="rp-section-hd">
                <h3>Advance Recovery History <span class="cnt-badge"><?php echo count($recoveries); ?></span></h3>
                <div class="rp-toolbar-btns">
                    <button type="button" class="rp-tb-btn" onclick="exportTable('recoveryTable','advance_recoveries')"><?php echo svg('download',14); ?> Export</button>
                </div>
            </div>
            <div class="card">
                <div style="overflow-x:auto;">
                <table class="tbl" id="recoveryTable">
                    <thead>
                        <tr><th>Recovery Date</th><th>Employee</th><th>Salary Month</th><th>Amount Recovered</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recoveries)): ?>
                            <tr class="empty-row"><td colspan="4">No advance recoveries recorded in this date range.</td></tr>
                        <?php else: foreach ($recoveries as $r): ?>
                        <tr>
                            <td><?php echo date('d/m/Y',strtotime($r['recovery_date'])); ?></td>
                            <td><b><?php echo htmlspecialchars($r['employee_name']); ?></b></td>
                            <td><?php echo date('F Y', strtotime($r['salary_month'].'-01')); ?></td>
                            <td style="color:#16a34a;font-weight:700;">₹ <?php echo number_format($r['amount_recovered'],2); ?></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function exportTable(tableId, filename) {
    var table = document.getElementById(tableId);
    if (!table) return;
    var rows = table.querySelectorAll('tr');
    var lines = [];
    rows.forEach(function(row){
        var cells = row.querySelectorAll('th, td');
        var vals = [];
        cells.forEach(function(cell){
            var text = cell.textContent.trim().replace(/[₹,]/g,'').replace(/"/g,'""');
            vals.push('"'+text+'"');
        });
        if (vals.length) lines.push(vals.join(','));
    });
    var csv = '\uFEFF' + lines.join('\r\n');
    var blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = filename + '.csv';
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
}
</script>
</body>
</html>
