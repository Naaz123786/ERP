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

// ── EDIT MODE ──
$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editAdvance = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM employee_advances WHERE id = ? AND company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $editAdvance = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ── PRESELECT EMPLOYEE (from ?employee_id=) ──
$preselectEmployeeId = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : ($editAdvance['employee_id'] ?? 0);

// ── FETCH ACTIVE EMPLOYEES for dropdown ──
$stmt = $pdo->prepare("SELECT id, employee_name, designation, salary_type, monthly_salary, daily_wage
                        FROM employees WHERE company_id = ? AND status = 'Active' ORDER BY employee_name ASC");
$stmt->execute([$company_id]);
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── PAYMENT TYPES for dropdown ──
$stmt = $pdo->prepare("SELECT type_name FROM payment_types WHERE company_id = ? ORDER BY type_name ASC");
$stmt->execute([$company_id]);
$customPaymentTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);

// ── OUTSTANDING ADVANCE BALANCE PER EMPLOYEE (for the live preview panel) ──
$stmt = $pdo->prepare("
    SELECT employee_id, COALESCE(SUM(amount - recovered_amount),0) AS outstanding
    FROM employee_advances
    WHERE company_id = ? AND status = 'Active'
    GROUP BY employee_id
");
$stmt->execute([$company_id]);
$outstandingByEmp = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?php echo $editAdvance ? 'Edit Advance' : 'Give Advance'; ?> — Successworks</title>
<link href="theme.css?v=<?php echo filemtime('theme.css'); ?>" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime('app-layout.css'); ?>" rel="stylesheet">
<style>
    .adv-wrap { max-width: 640px; margin: 0 auto; padding: 24px; }
    .adv-card {
        background:#fff; border:1px solid var(--border); border-radius:14px;
        overflow:hidden; box-shadow:0 2px 8px rgba(15,23,42,0.04);
    }
    .adv-card-hd { padding:20px 24px; border-bottom:1px solid #f1f5f9; }
    .adv-card-hd h2 { margin:0; font-size:17px; font-weight:800; color:#0f172a; }
    .adv-card-hd p { margin:4px 0 0; font-size:12.5px; color:#64748b; }
    .adv-card-body { padding:24px; }

    .fgrp { margin-bottom:18px; }
    .fgrp label { display:block; font-size:12px; font-weight:700; color:#475569; margin-bottom:6px; text-transform:uppercase; letter-spacing:0.3px; }
    .fgrp label .req { color:#ef4444; }
    .fgrp input, .fgrp select, .fgrp textarea {
        width:100%; border:1.5px solid #e2e8f0; border-radius:9px;
        padding:10px 12px; font-size:14px; font-family:inherit;
        background:#f8fafc; outline:none; box-sizing:border-box;
        transition:border-color 0.15s;
    }
    .fgrp input:focus, .fgrp select:focus, .fgrp textarea:focus { border-color:#2563eb; background:#fff; }
    .fgrp .hint { font-size:11.5px; color:#94a3b8; margin-top:5px; }

    .frow2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    @media (max-width:560px) { .frow2 { grid-template-columns:1fr; } }

    /* Live employee summary card */
    .emp-preview {
        display:none;
        background:linear-gradient(135deg,#eef4ff,#f8fbff);
        border:1.5px solid #bfdbfe; border-radius:12px;
        padding:16px 18px; margin-bottom:20px;
    }
    .emp-preview.show { display:block; }
    .emp-preview-name { font-size:15px; font-weight:800; color:#0f172a; }
    .emp-preview-role { font-size:12px; color:#64748b; margin-top:1px; }
    .emp-preview-grid { display:flex; gap:24px; margin-top:12px; flex-wrap:wrap; }
    .epg-lbl { font-size:10.5px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:0.3px; }
    .epg-val { font-size:14px; font-weight:800; color:#0f172a; margin-top:2px; }
    .epg-val.red { color:#dc2626; }
    .epg-val.green { color:#16a34a; }

    .adv-actions {
        display:flex; justify-content:flex-end; gap:10px;
        padding:18px 24px; background:#fafbfc; border-top:1px solid #f1f5f9;
    }
    .btn-cancel2 {
        padding:10px 20px; border:1.5px solid #e2e8f0; border-radius:9px;
        background:#fff; font-size:13.5px; font-weight:700; color:#475569;
        cursor:pointer; text-decoration:none; display:inline-flex; align-items:center;
    }
    .btn-cancel2:hover { border-color:#94a3b8; }
    .btn-save3 {
        padding:10px 24px; border:none; border-radius:9px;
        background:#2563eb; color:#fff; font-size:13.5px; font-weight:700;
        cursor:pointer;
    }
    .btn-save3:hover { background:#1d4ed8; }

    .quick-amt-row { display:flex; gap:8px; margin-top:8px; flex-wrap:wrap; }
    .quick-amt-btn {
        padding:5px 12px; border:1.5px solid #e2e8f0; border-radius:100px;
        background:#f8fafc; font-size:12px; font-weight:700; color:#475569;
        cursor:pointer; transition:all 0.15s;
    }
    .quick-amt-btn:hover { border-color:#2563eb; color:#2563eb; background:#eef4ff; }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title"><?php echo $editAdvance ? 'Edit Advance' : 'Give Advance'; ?></div>
            <div class="topbar-actions">
                <a href="advances_list.php" class="btn btn-outline" style="text-decoration:none;">← Back to Advances</a>
            </div>
        </div>

        <div class="content">
            <div class="adv-wrap">
                <div class="adv-card">
                    <div class="adv-card-hd">
                        <h2>💵 <?php echo $editAdvance ? 'Edit Advance Entry' : 'Give Employee Advance'; ?></h2>
                        <p>This amount will be automatically deducted from the employee's next salary payout.</p>
                    </div>

                    <form action="save_advance.php" method="POST">
                        <input type="hidden" name="id" value="<?php echo $editAdvance['id'] ?? ''; ?>">
                        <div class="adv-card-body">

                            <div class="fgrp">
                                <label>Employee <span class="req">*</span></label>
                                <select name="employee_id" id="employeeSelect" required onchange="onEmployeeChange()">
                                    <option value="">— Select Employee —</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?php echo $emp['id']; ?>"
                                            data-designation="<?php echo htmlspecialchars($emp['designation'] ?: ''); ?>"
                                            data-salary-type="<?php echo htmlspecialchars($emp['salary_type']); ?>"
                                            data-monthly="<?php echo $emp['monthly_salary']; ?>"
                                            data-daily="<?php echo $emp['daily_wage']; ?>"
                                            data-outstanding="<?php echo $outstandingByEmp[$emp['id']] ?? 0; ?>"
                                            <?php echo ($preselectEmployeeId == $emp['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($emp['employee_name']); ?><?php echo $emp['designation'] ? ' — ' . htmlspecialchars($emp['designation']) : ''; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Live employee summary -->
                            <div class="emp-preview" id="empPreview">
                                <div class="emp-preview-name" id="epName">—</div>
                                <div class="emp-preview-role" id="epRole">—</div>
                                <div class="emp-preview-grid">
                                    <div>
                                        <div class="epg-lbl">Salary Type</div>
                                        <div class="epg-val" id="epSalaryType">—</div>
                                    </div>
                                    <div>
                                        <div class="epg-lbl">Monthly / Daily Rate</div>
                                        <div class="epg-val" id="epRate">—</div>
                                    </div>
                                    <div>
                                        <div class="epg-lbl">Existing Advance Balance</div>
                                        <div class="epg-val red" id="epOutstanding">₹ 0.00</div>
                                    </div>
                                </div>
                            </div>

                            <div class="frow2">
                                <div class="fgrp">
                                    <label>Advance Amount (₹) <span class="req">*</span></label>
                                    <input type="number" step="0.01" min="0.01" name="amount" id="amountInput"
                                           value="<?php echo $editAdvance['amount'] ?? ''; ?>" required
                                           placeholder="e.g. 5000">
                                    <div class="quick-amt-row">
                                        <button type="button" class="quick-amt-btn" onclick="setAmount(1000)">₹1,000</button>
                                        <button type="button" class="quick-amt-btn" onclick="setAmount(2000)">₹2,000</button>
                                        <button type="button" class="quick-amt-btn" onclick="setAmount(5000)">₹5,000</button>
                                        <button type="button" class="quick-amt-btn" onclick="setHalfSalary()">½ Salary</button>
                                    </div>
                                </div>
                                <div class="fgrp">
                                    <label>Date <span class="req">*</span></label>
                                    <input type="date" name="advance_date"
                                           value="<?php echo $editAdvance['advance_date'] ?? date('Y-m-d'); ?>" required>
                                </div>
                            </div>

                            <div class="fgrp">
                                <label>Payment Type</label>
                                <select name="payment_type">
                                    <?php
                                    $selPT = $editAdvance['payment_type'] ?? 'Cash';
                                    $allTypes = array_unique(array_merge(['Cash','Cheque'], $customPaymentTypes));
                                    foreach ($allTypes as $pt):
                                    ?>
                                        <option value="<?php echo htmlspecialchars($pt); ?>" <?php echo ($selPT === $pt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($pt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="fgrp">
                                <label>Reason / Purpose</label>
                                <input type="text" name="reason" value="<?php echo htmlspecialchars($editAdvance['reason'] ?? ''); ?>"
                                       placeholder="e.g. Medical emergency, Festival advance">
                            </div>

                            <div class="fgrp">
                                <label>Notes (optional)</label>
                                <textarea name="notes" rows="2" placeholder="Any additional note..."><?php echo htmlspecialchars($editAdvance['notes'] ?? ''); ?></textarea>
                                <div class="hint">💡 This advance will auto-deduct from Salary/Payroll until fully recovered. You can also manually mark it as Settled anytime from the Advances list.</div>
                            </div>

                        </div>

                        <div class="adv-actions">
                            <a href="advances_list.php" class="btn-cancel2">Cancel</a>
                            <button type="submit" class="btn-save3"><?php echo $editAdvance ? 'Update Advance' : 'Give Advance'; ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function onEmployeeChange() {
    var sel = document.getElementById('employeeSelect');
    var opt = sel.options[sel.selectedIndex];
    var preview = document.getElementById('empPreview');

    if (!opt.value) { preview.classList.remove('show'); return; }

    var name = opt.textContent.split('—')[0].trim();
    var designation = opt.dataset.designation || '';
    var salaryType = opt.dataset.salaryType || 'Monthly';
    var monthly = parseFloat(opt.dataset.monthly) || 0;
    var daily = parseFloat(opt.dataset.daily) || 0;
    var outstanding = parseFloat(opt.dataset.outstanding) || 0;

    document.getElementById('epName').textContent = name;
    document.getElementById('epRole').textContent = designation || salaryType + ' Employee';
    document.getElementById('epSalaryType').textContent = salaryType;
    document.getElementById('epRate').textContent = '₹ ' + (salaryType === 'Monthly' ? monthly : daily).toLocaleString('en-IN', {minimumFractionDigits:2});
    document.getElementById('epOutstanding').textContent = '₹ ' + outstanding.toLocaleString('en-IN', {minimumFractionDigits:2});

    preview.classList.add('show');
}

function setAmount(val) {
    document.getElementById('amountInput').value = val;
}

function setHalfSalary() {
    var sel = document.getElementById('employeeSelect');
    var opt = sel.options[sel.selectedIndex];
    if (!opt.value) { alert('Please select an employee first.'); return; }
    var salaryType = opt.dataset.salaryType || 'Monthly';
    var monthly = parseFloat(opt.dataset.monthly) || 0;
    var daily = parseFloat(opt.dataset.daily) || 0;
    var base = salaryType === 'Monthly' ? monthly : (daily * 26);
    document.getElementById('amountInput').value = (base / 2).toFixed(2);
}

// Trigger preview on load if an employee is preselected
document.addEventListener('DOMContentLoaded', onEmployeeChange);
</script>
</body>
</html>
