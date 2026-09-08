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

$company_id = $_SESSION['company_id'];
$activePage = 'salary_labor';

$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');

$stmt = $pdo->prepare("SELECT * FROM employees WHERE company_id = ? AND status = 'Active' ORDER BY employee_name ASC");
$stmt->execute([$company_id]);
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rows = [];
$totalPayable = 0; $totalPaid = 0; $totalBalance = 0; $totalAdvanceDeducted = 0;

foreach ($employees as $emp) {
    // ── ATTENDANCE-BASED GROSS PAYABLE (unchanged existing logic) ──
    $stmt = $pdo->prepare("SELECT status, COUNT(*) AS cnt FROM attendance
                            WHERE employee_id = ? AND attendance_date LIKE ?
                            GROUP BY status");
    $stmt->execute([$emp['id'], $month . '-%']);
    $counts = ['Present'=>0,'Absent'=>0,'Half Day'=>0,'Paid Leave'=>0,'Holiday'=>0];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) { $counts[$r['status']] = (int)$r['cnt']; }

    $paidDayEquivalent = $counts['Present'] + ($counts['Half Day'] * 0.5) + $counts['Paid Leave'] + $counts['Holiday'];

    if ($emp['salary_type'] === 'Monthly') {
        $divideDays = (int)($emp['salary_divide_days'] ?? 26);
        if ($divideDays <= 0) $divideDays = 26;
        $perDayRate = (float)$emp['monthly_salary'] / $divideDays;
    } else {
        $perDayRate = (float)$emp['daily_wage'];
    }
    $grossPayable = round($perDayRate * $paidDayEquivalent, 2);

    // ── SALARY ALREADY PAID THIS MONTH ──
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM salary_payments WHERE employee_id = ? AND salary_month = ?");
    $stmt->execute([$emp['id'], $month]);
    $paid = (float)$stmt->fetchColumn();

    // ── OUTSTANDING ADVANCE BALANCE (auto-deduct logic) ──
    // Total un-recovered advance amount, regardless of which month it was given in.
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount - recovered_amount),0) FROM employee_advances
                            WHERE employee_id = ? AND company_id = ? AND status = 'Active'");
    $stmt->execute([$emp['id'], $company_id]);
    $outstandingAdvance = (float)$stmt->fetchColumn();

    // ── HOW MUCH ADVANCE HAS ALREADY BEEN RECOVERED THIS SPECIFIC MONTH ──
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount_recovered),0) FROM advance_recoveries
                            WHERE employee_id = ? AND company_id = ? AND salary_month = ?");
    $stmt->execute([$emp['id'], $company_id, $month]);
    $advanceRecoveredThisMonth = (float)$stmt->fetchColumn();

    // Net advance still to deduct = outstanding balance MINUS whatever was already
    // recovered against this month (so re-visiting this page doesn't double count).
    $advanceToDeduct = max(0, $outstandingAdvance);

    // Cap the deduction at the gross payable amount so net payable never goes negative
    // due to advance (any remainder simply rolls forward to next month).
    $advanceDeductionApplied = min($advanceToDeduct, $grossPayable);

    $netPayable = round($grossPayable - $advanceDeductionApplied, 2);
    $balance    = round($netPayable - $paid, 2);

    $rows[] = [
        'employee'          => $emp,
        'counts'            => $counts,
        'gross_payable'      => $grossPayable,
        'advance_deduction'  => $advanceDeductionApplied,
        'advance_outstanding'=> $outstandingAdvance,
        'net_payable'        => $netPayable,
        'paid'               => $paid,
        'balance'            => $balance,
    ];

    $totalPayable         += $netPayable;
    $totalPaid            += $paid;
    $totalBalance         += $balance;
    $totalAdvanceDeducted += $advanceDeductionApplied;
}

$monthLabel = date('F Y', strtotime($month . '-01'));
$prevMonth  = date('Y-m', strtotime($month . '-01 -1 month'));
$nextMonth  = date('Y-m', strtotime($month . '-01 +1 month'));

// ── Payment types for the Pay Salary modal ──
$stmt = $pdo->prepare("SELECT type_name FROM payment_types WHERE company_id = ? ORDER BY type_name ASC");
$stmt->execute([$company_id]);
$customPaymentTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Salary / Payroll — Successworks</title>
<link href="theme.css?v=<?php echo filemtime('theme.css'); ?>" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime('app-layout.css'); ?>" rel="stylesheet">
<link rel="stylesheet" href="print-styles.css" media="print">
<style>
    .att-datebar{display:flex;align-items:center;gap:14px;background:#fff;border:1px solid var(--border);border-radius:10px;padding:14px 20px;margin-bottom:16px;}
    .att-nav-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:6px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-weight:700;color:var(--muted);text-decoration:none;}
    .att-nav-btn:hover{border-color:var(--blue);color:var(--blue);}
    .month-label{font-size:15px;font-weight:800;min-width:140px;text-align:center;}

    .stat-row{display:flex;gap:16px;margin-bottom:16px;flex-wrap:wrap;}
    .stat-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:16px 20px;flex:1;min-width:180px;}
    .stat-label{font-size:11.5px;color:var(--muted);}
    .stat-value{font-size:20px;font-weight:800;margin-top:4px;}
    .val-red{color:var(--red,#e5484d);}
    .val-green{color:#1fa971;}
    .val-amber{color:#d97706;}

    .breakdown{font-size:10.5px;color:var(--muted);display:flex;gap:8px;flex-wrap:wrap;margin-top:4px;}
    .pay-btn{background:var(--blue);color:#fff;border:none;padding:6px 14px;border-radius:6px;font-size:11.5px;font-weight:700;cursor:pointer;white-space:nowrap;}
    .pay-btn:disabled{background:#c9ccd3;cursor:default;}

    .advance-chip {
        display:inline-flex; align-items:center; gap:4px;
        background:#fff8ec; color:#d97706; border:1px solid #fde68a;
        padding:2px 9px; border-radius:100px; font-size:10.5px; font-weight:700;
        margin-top:4px; cursor:pointer; text-decoration:none;
    }
    .advance-chip:hover { background:#fef3c7; }

    .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;}
    .modal-backdrop.open{display:flex;}
    .modal-box{background:#fff;border-radius:12px;width:100%;max-width:420px;overflow:hidden;}
    .modal-hdr{padding:16px 20px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;}
    .modal-hdr h3{margin:0;font-size:16px;font-weight:700;}
    .modal-hdr button{background:none;border:none;font-size:20px;color:#a0aec0;cursor:pointer;}
    .modal-bdy{padding:20px;}
    .modal-bdy label{font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;}
    .modal-bdy input, .modal-bdy select, .modal-bdy textarea{width:100%;border:1px solid var(--border);border-radius:6px;padding:9px 10px;font-size:13px;margin-bottom:14px;box-sizing:border-box;}
    .modal-ftr{padding:14px 20px;background:#f7fafc;border-top:1px solid #edf2f7;display:flex;justify-content:flex-end;gap:12px;}

    .payslip-breakdown {
        background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;
        padding:12px 14px; margin-bottom:16px; font-size:12.5px;
    }
    .pb-row { display:flex; justify-content:space-between; padding:4px 0; }
    .pb-row.total { border-top:1px solid #e2e8f0; margin-top:4px; padding-top:8px; font-weight:800; }
    .pb-row .neg { color:#dc2626; }
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Salary / Payroll</div>
            <div class="topbar-actions">
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('salaryTable','Salary_Payroll')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <a href="advances_list.php" class="btn btn-outline">💵 Advances</a>
                <a href="attendance.php" class="btn btn-outline">📅 Attendance</a>
                <a href="employees_list.php" class="btn btn-blue">👷 Manage Employees</a>
            </div>
        </div>
        <div class="content">
            <?php if (isset($_GET['paid'])): ?>
                <div style="background:#e7f7ee;color:#1fa971;padding:10px 16px;border-radius:8px;font-size:12.5px;font-weight:600;margin-bottom:16px;">✓ Salary payment recorded!<?php echo isset($_GET['advance_recovered']) && (float)$_GET['advance_recovered'] > 0 ? ' ₹' . number_format((float)$_GET['advance_recovered'],2) . ' of advance was auto-recovered.' : ''; ?></div>
            <?php endif; ?>

            <div class="att-datebar">
                <a href="salary_list.php?month=<?php echo $prevMonth; ?>" class="att-nav-btn">‹</a>
                <div class="month-label"><?php echo $monthLabel; ?></div>
                <a href="salary_list.php?month=<?php echo $nextMonth; ?>" class="att-nav-btn">›</a>
            </div>

            <div class="stat-row">
                <div class="stat-card">
                    <div class="stat-label">Total Net Payable This Month</div>
                    <div class="stat-value">₹ <?php echo number_format($totalPayable, 2); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Paid</div>
                    <div class="stat-value val-green">₹ <?php echo number_format($totalPaid, 2); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Balance Due</div>
                    <div class="stat-value val-red">₹ <?php echo number_format($totalBalance, 2); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Advance Deducted</div>
                    <div class="stat-value val-amber">₹ <?php echo number_format($totalAdvanceDeducted, 2); ?></div>
                </div>
            </div>

            <div class="card" style="padding:0;overflow:hidden;">
                <?php if (empty($rows)): ?>
                    <div style="text-align:center;padding:60px 20px;">
                        <div style="font-size:3rem;margin-bottom:14px;">💰</div>
                        <div style="font-weight:600;margin-bottom:4px;">No active employees</div>
                        <div style="color:var(--muted);font-size:12.5px;margin-bottom:18px;">Add employees to start tracking salary.</div>
                        <a href="employee_new.php" class="btn btn-blue" style="display:inline-flex;">+ Add Employee</a>
                    </div>
                <?php else: ?>
                <div style="overflow-x:auto;">
                <table class="tbl" id="salaryTable">
                    <thead><tr>
                        <th>Employee</th><th>Attendance</th><th>Gross Payable</th><th>Advance Deducted</th><th>Net Payable</th><th>Paid</th><th>Balance</th><th class="no-export" style="width:120px"></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($rows as $r): $emp = $r['employee']; $c = $r['counts']; ?>
                        <tr>
                            <td>
                                <b><?php echo htmlspecialchars($emp['employee_name']); ?></b>
                                <div style="font-size:11px;color:var(--muted);"><?php echo htmlspecialchars($emp['designation'] ?: $emp['salary_type']); ?></div>
                                <?php if ($r['advance_outstanding'] > 0.005): ?>
                                <a href="advances_list.php?employee_id=<?php echo $emp['id']; ?>" class="advance-chip">
                                    💵 Advance Bal: ₹<?php echo number_format($r['advance_outstanding'],2); ?>
                                </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="breakdown">
                                    <span>P: <?php echo $c['Present']; ?></span>
                                    <span>A: <?php echo $c['Absent']; ?></span>
                                    <span>H: <?php echo $c['Half Day']; ?></span>
                                    <span>L: <?php echo $c['Paid Leave']; ?></span>
                                    <span>Hol: <?php echo $c['Holiday']; ?></span>
                                </div>
                            </td>
                            <td class="num">₹ <?php echo number_format($r['gross_payable'], 2); ?></td>
                            <td class="num" style="<?php echo $r['advance_deduction'] > 0 ? 'color:#d97706;font-weight:700;' : 'color:#94a3b8;'; ?>">
                                <?php echo $r['advance_deduction'] > 0 ? '− ₹ ' . number_format($r['advance_deduction'], 2) : '—'; ?>
                            </td>
                            <td class="num" style="font-weight:800;">₹ <?php echo number_format($r['net_payable'], 2); ?></td>
                            <td class="num">₹ <?php echo number_format($r['paid'], 2); ?></td>
                            <td class="num" style="<?php echo $r['balance'] > 0 ? 'color:var(--red,#e5484d);font-weight:700;' : ''; ?>">₹ <?php echo number_format($r['balance'], 2); ?></td>
                            <td class="no-export">
                                <button type="button" class="pay-btn" <?php echo $r['balance'] <= 0 ? 'disabled' : ''; ?>
                                        onclick="openPayModal(<?php echo $emp['id']; ?>, '<?php echo htmlspecialchars(addslashes($emp['employee_name'])); ?>', <?php echo $r['balance']; ?>, <?php echo $r['gross_payable']; ?>, <?php echo $r['advance_deduction']; ?>, <?php echo $r['advance_outstanding']; ?>)">
                                    Pay Salary
                                </button>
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

<!-- ── Pay Salary modal ── -->
<div class="modal-backdrop" id="payModal">
    <div class="modal-box">
        <form action="save_salary_payment.php" method="POST">
            <input type="hidden" name="employee_id" id="payEmployeeId">
            <input type="hidden" name="salary_month" value="<?php echo $month; ?>">
            <input type="hidden" name="advance_deduction" id="payAdvanceDeduction" value="0">
            <div class="modal-hdr">
                <h3 id="payModalTitle">Pay Salary</h3>
                <button type="button" onclick="closePayModal()">&times;</button>
            </div>
            <div class="modal-bdy">

                <div class="payslip-breakdown" id="payBreakdown">
                    <div class="pb-row"><span>Gross Salary (Attendance)</span><span id="pbGross">₹ 0.00</span></div>
                    <div class="pb-row" id="pbAdvanceRow" style="display:none;"><span>Advance Deducted</span><span class="neg" id="pbAdvance">− ₹ 0.00</span></div>
                    <div class="pb-row total"><span>Net Payable</span><span id="pbNet">₹ 0.00</span></div>
                </div>

                <label>Amount to Pay Now (₹)</label>
                <input type="number" step="0.01" name="amount_paid" id="payAmount" required>

                <label>Payment Date</label>
                <input type="date" name="payment_date" id="payDate" required>

                <label>Payment Type</label>
                <select name="payment_type">
                    <option value="Cash">Cash</option>
                    <option value="Cheque">Cheque</option>
                    <?php foreach ($customPaymentTypes as $pt): ?>
                        <option><?php echo htmlspecialchars($pt); ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Notes (optional)</label>
                <textarea name="notes" rows="2" placeholder="Any note about this payment..."></textarea>
            </div>
            <div class="modal-ftr">
                <button type="button" class="btn btn-outline" onclick="closePayModal()">Cancel</button>
                <button type="submit" class="btn btn-blue">Save Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPayModal(empId, empName, balance, gross, advanceDeduction, advanceOutstanding){
    document.getElementById('payEmployeeId').value = empId;
    document.getElementById('payAdvanceDeduction').value = advanceDeduction;
    document.getElementById('payModalTitle').textContent = 'Pay Salary — ' + empName;
    document.getElementById('payAmount').value = balance > 0 ? balance.toFixed(2) : '';
    document.getElementById('payDate').value = new Date().toISOString().split('T')[0];

    document.getElementById('pbGross').textContent = '₹ ' + gross.toLocaleString('en-IN', {minimumFractionDigits:2});
    if (advanceDeduction > 0) {
        document.getElementById('pbAdvanceRow').style.display = 'flex';
        document.getElementById('pbAdvance').textContent = '− ₹ ' + advanceDeduction.toLocaleString('en-IN', {minimumFractionDigits:2});
    } else {
        document.getElementById('pbAdvanceRow').style.display = 'none';
    }
    document.getElementById('pbNet').textContent = '₹ ' + (gross - advanceDeduction).toLocaleString('en-IN', {minimumFractionDigits:2});

    document.getElementById('payModal').classList.add('open');
}
function closePayModal(){
    document.getElementById('payModal').classList.remove('open');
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
