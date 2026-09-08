<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('cash_bank');
require_once 'db.php';

function actionMenu(int $id): string
{
    return <<<HTML
<div class="am-wrap" onclick="event.stopPropagation()">
    <button class="am-trigger" onclick="event.stopPropagation();toggleMenu(this)" title="More actions">⋮</button>
    <div class="am-dropdown">
        <button class="am-item am-delete" onclick="event.stopPropagation();confirmDelete({$id})">🗑 Delete</button>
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

$company_id = $_SESSION['company_id'];
$activePage = 'cash_bank';

$stmt = $pdo->prepare("SELECT * FROM loan_accounts WHERE company_id = ? ORDER BY account_name ASC");
$stmt->execute([$company_id]);
$loans = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT type_name FROM payment_types WHERE company_id = ? ORDER BY type_name ASC");
$stmt->execute([$company_id]);
$bankAccounts = $stmt->fetchAll(PDO::FETCH_COLUMN);

$showAddModal = isset($_GET['add']);
$totalLoanBalance = array_sum(array_column($loans, 'current_balance'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Loan Accounts — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<style>
    .empty-hero{text-align:center;padding:50px 20px;}
    .empty-hero h2{font-size:19px;font-weight:800;color:#001a40;margin-bottom:6px;}
    .empty-hero p{color:var(--muted);font-size:13px;margin-bottom:26px;}
    .feature-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-top:30px;}
    .feature-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px;text-align:left;}
    .feature-card .fi{width:36px;height:36px;border-radius:8px;background:#eef2fa;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:10px;}
    .feature-card b{font-size:13px;display:block;margin-bottom:4px;}
    .feature-card span{font-size:11.5px;color:var(--muted);}
    .stat-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 22px;margin-bottom:16px;max-width:340px;}
    .stat-label{font-size:11.5px;color:var(--muted);}
    .stat-value{font-size:22px;font-weight:800;margin-top:4px;}

    .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;padding:20px;}
    .modal-backdrop.open{display:flex;}
    .modal-box{background:#fff;border-radius:12px;width:100%;max-width:600px;max-height:90vh;overflow-y:auto;}
    .modal-hdr{padding:16px 20px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;}
    .modal-hdr h3{margin:0;font-size:16px;font-weight:700;}
    .modal-hdr button{background:none;border:none;font-size:20px;color:#a0aec0;cursor:pointer;}
    .modal-bdy{padding:20px;}
    .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
    
    /* Input and Validation Styles */
    .form-grid label{font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;}
    .form-grid input, .form-grid select{width:100%;border:1.5px solid var(--border);border-radius:6px;padding:9px 10px;font-size:13px;margin-bottom:14px;box-sizing:border-box; outline:none; transition: border-color 0.2s;}
    .form-grid input:focus, .form-grid select:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
    
    .input-wrap { position: relative; width: 100%; }
    .input-wrap input { margin-bottom: 0; }
    
    .validation-group.valid .input-wrap input { border-color: #16a34a !important; background-color: #f0fdf4 !important; padding-right: 36px !important; color: #16a34a !important; }
    .validation-group.invalid .input-wrap input { border-color: #dc2626 !important; background-color: #fef2f2 !important; padding-right: 36px !important; color: #dc2626 !important; }
    
    .validation-icon { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); font-size: 16px; font-weight: 800; display: none; pointer-events: none; }
    .validation-group.valid .validation-icon.icon-valid { display: block; color: #16a34a; }
    .validation-group.invalid .validation-icon.icon-invalid { display: block; color: #dc2626; }
    
    .validation-msg { font-size: 11.5px; font-weight: 700; color: #dc2626; margin-top: 6px; display: none; margin-bottom: 14px; }
    .validation-group.invalid .validation-msg { display: block; }

    .modal-ftr{padding:14px 20px;background:#f7fafc;border-top:1px solid #edf2f7;display:flex;justify-content:flex-end;gap:12px;}

    .am-wrap { position:relative; display:inline-block; }
    .am-trigger { background:none; border:none; font-size:22px; font-weight:700; cursor:pointer; color:#9ca3af; padding:2px 8px; border-radius:6px; }
    .am-trigger:hover { background:#f3f4f6; color:#111; }
    .am-dropdown { display:none; position:fixed; min-width:150px; background:#fff; border:1px solid #e5e7eb; border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,.18); z-index:99999; overflow:hidden; }
    .am-dropdown.am-open { display:block; }
    .am-item { display:flex; align-items:center; gap:10px; width:100%; padding:10px 16px; font-size:13px; font-weight:500; color:#374151; background:none; border:none; cursor:pointer; text-align:left; font-family:inherit; box-sizing:border-box; }
    .am-item:hover { background:#f9fafb; }
    .am-delete{color:#dc2626 !important;}
    .am-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:999999; align-items:center; justify-content:center; }
    .am-overlay.am-show { display:flex; }
    .am-confirm-box { background:#fff; border-radius:14px; padding:32px 28px 24px; max-width:380px; width:90%; text-align:center; }
    .am-confirm-actions { display:flex; gap:12px; justify-content:center; margin-top:20px; }
    .am-btn-cancel { padding:10px 24px; border:1px solid #d1d5db; background:#fff; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; }
    .am-btn-delete { padding:10px 24px; border:none; background:#dc2626; color:#fff; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; }

    @media (max-width: 640px) {
        .form-grid { grid-template-columns: 1fr; }
    }
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Loan Accounts</div>
            <?php if (!empty($loans)): ?>
            <div class="topbar-actions">
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('loanAccountsTable','Loan_Accounts')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <button type="button" class="btn btn-blue" onclick="openAddModal()">+ Add Loan Account</button>
            </div>
            <?php endif; ?>
        </div>
        <div class="content">
            <?php if (empty($loans)): ?>
                <div class="empty-hero">
                    <h2>Manage Your Loan Accounts</h2>
                    <p>Add your loan accounts and check all loan transactions at one place</p>
                    <button type="button" class="btn btn-blue" onclick="openAddModal()">+ Add Loan Account</button>

                    <div class="feature-row">
                        <div class="feature-card">
                            <div class="fi">📊</div>
                            <b>All Loans</b>
                            <span>Easily track business loans kept separate from the daily transactions</span>
                        </div>
                        <div class="feature-card">
                            <div class="fi">📅</div>
                            <b>EMI Breakdown</b>
                            <span>Add loan details and the system instantly breaks it down into EMIs</span>
                        </div>
                        <div class="feature-card">
                            <div class="fi">📝</div>
                            <b>Manual Flexibility</b>
                            <span>Add notes, interest details etc. Keeps it flexible for varied use cases</span>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="stat-card">
                    <div class="stat-label">Total Loan Balance</div>
                    <div class="stat-value">₹ <?php echo number_format($totalLoanBalance, 2); ?></div>
                </div>
                <div class="card" style="padding:0;overflow:hidden;">
                    <table class="tbl" id="loanAccountsTable">
                        <thead><tr>
                            <th>Account Name</th><th>Lender / Bank</th><th>Balance</th>
                            <th>Interest Rate</th><th>Term</th><th class="no-export" style="width:44px"></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($loans as $l): ?>
                            <tr data-id="<?php echo $l['id']; ?>">
                                <td><b><?php echo htmlspecialchars($l['account_name']); ?></b></td>
                                <td><?php echo htmlspecialchars($l['lender_bank'] ?: '—'); ?></td>
                                <td class="num">₹ <?php echo number_format($l['current_balance'], 2); ?></td>
                                <td><?php echo $l['interest_rate'] !== null ? htmlspecialchars($l['interest_rate']).'% p.a.' : '—'; ?></td>
                                <td><?php echo $l['term_duration_months'] ? htmlspecialchars($l['term_duration_months']).' months' : '—'; ?></td>
                                <td class="no-export"><?php echo actionMenu($l['id']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal-backdrop <?php echo $showAddModal ? 'open' : ''; ?>" id="addModal">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3>Add Loan Account</h3>
            <button type="button" onclick="closeAddModal()">&times;</button>
        </div>
        <div class="modal-bdy">
            <div class="form-grid">
                <div>
                    <label>Account Name *</label>
                    <input type="text" id="accountName" placeholder="e.g. Business Loan - Muthoot">
                </div>
                <div>
                    <label>Lender Bank *</label>
                    <input type="text" id="lenderBank" placeholder="e.g. Muthoot Finance">
                </div>
                
                <!-- ACCOUNT NUMBER WITH CONFIRMATION -->
                <div class="validation-group" id="acctNumGroup">
                    <label>Loan Account Number *</label>
                    <div class="input-wrap">
                        <input type="text" id="accountNumber" placeholder="Loan account number" oninput="validateAccountNumber()">
                    </div>
                </div>
                <div class="validation-group" id="acctConfirmGroup">
                    <label>Confirm Account Number *</label>
                    <div class="input-wrap">
                        <input type="password" id="acctConfirm" placeholder="Re-enter account number" oninput="validateAccountNumber()">
                        <span class="validation-icon icon-valid">✓</span>
                        <span class="validation-icon icon-invalid">✗</span>
                    </div>
                    <div class="validation-msg">Account numbers do not match!</div>
                </div>

                <div>
                    <label>Current Balance *</label>
                    <input type="number" step="0.01" id="currentBalance" placeholder="0.00">
                </div>
                <div>
                    <label>Balance as of</label>
                    <input type="date" id="balanceAsOf">
                </div>
                <div>
                    <label>Description</label>
                    <input type="text" id="description" placeholder="Optional note">
                </div>
                <div>
                    <label>Loan received In</label>
                    <select id="loanReceivedIn" style="margin-bottom:0;">
                        <option value="Cash">Cash</option>
                        <?php foreach ($bankAccounts as $b): ?>
                            <option value="<?php echo htmlspecialchars($b); ?>"><?php echo htmlspecialchars($b); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="grid-column: 1 / -1; border-top: 1px dashed #e2e8f0; margin: 10px 0; padding-top: 14px;">
                    <div style="font-size: 11.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 16px;">Loan Terms (Optional)</div>
                </div>

                <div>
                    <label>Interest Rate (% per annum)</label>
                    <input type="number" step="0.01" id="interestRate" placeholder="0.00">
                </div>
                <div>
                    <label>Term Duration (in Months)</label>
                    <input type="number" id="termDuration" placeholder="0">
                </div>
                <div>
                    <label>Processing Fee</label>
                    <input type="number" step="0.01" id="processingFee" placeholder="0.00">
                </div>
                <div>
                    <label>Processing Fee Paid from</label>
                    <select id="processingFeePaidFrom" style="margin-bottom:0;">
                        <option value="Cash">Cash</option>
                        <?php foreach ($bankAccounts as $b): ?>
                            <option value="<?php echo htmlspecialchars($b); ?>"><?php echo htmlspecialchars($b); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        <div class="modal-ftr">
            <button type="button" class="btn btn-outline" onclick="closeAddModal()">Cancel</button>
            <button type="button" class="btn btn-blue" onclick="saveLoan()">Save Account</button>
        </div>
    </div>
</div>

<div class="am-overlay" id="amOverlay">
    <div class="am-confirm-box">
        <h3>🗑 Delete Loan Account?</h3>
        <p style="color:var(--muted);font-size:13px;">This action cannot be undone.</p>
        <div class="am-confirm-actions">
            <button class="am-btn-cancel" onclick="document.getElementById('amOverlay').classList.remove('am-show')">Cancel</button>
            <button class="am-btn-delete" id="amConfirmBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
function openAddModal(){
    document.getElementById('balanceAsOf').value = new Date().toISOString().split('T')[0];
    
    // Clear old validations
    document.getElementById('accountName').value = '';
    document.getElementById('lenderBank').value = '';
    document.getElementById('accountNumber').value = '';
    document.getElementById('acctConfirm').value = '';
    document.getElementById('currentBalance').value = '';
    document.getElementById('acctConfirmGroup').classList.remove('valid', 'invalid');
    
    document.getElementById('addModal').classList.add('open');
}

function closeAddModal(){
    document.getElementById('addModal').classList.remove('open');
    window.history.replaceState({}, '', 'loan_accounts_list.php');
}

<?php if ($showAddModal): ?>
document.getElementById('balanceAsOf').value = new Date().toISOString().split('T')[0];
<?php endif; ?>

// 🚀 LIVE ACCOUNT NUMBER VALIDATION
function validateAccountNumber() {
    const num = document.getElementById('accountNumber').value.trim();
    const confirmNum = document.getElementById('acctConfirm').value.trim();
    const group = document.getElementById('acctConfirmGroup');

    if (num.length === 0 && confirmNum.length === 0) {
        group.classList.remove('valid', 'invalid');
        return;
    }

    if (num === confirmNum && num.length > 0) {
        group.classList.remove('invalid');
        group.classList.add('valid');
    } else {
        group.classList.remove('valid');
        group.classList.add('invalid');
    }
}

// 🚀 STRICT SAVE VALIDATION
function saveLoan(){
    const name = document.getElementById('accountName').value.trim();
    const lender = document.getElementById('lenderBank').value.trim();
    const acctNum = document.getElementById('accountNumber').value.trim();
    const confirmNum = document.getElementById('acctConfirm').value.trim();
    const balance = document.getElementById('currentBalance').value;
    
    if (!name) { alert('Please enter an Account Name.'); document.getElementById('accountName').focus(); return; }
    if (!lender) { alert('Please enter the Lender Bank name.'); document.getElementById('lenderBank').focus(); return; }
    if (!acctNum) { alert('Please enter the Loan Account Number.'); document.getElementById('accountNumber').focus(); return; }
    
    if (acctNum !== confirmNum) { 
        alert('Account numbers do not match! Please confirm the account number.'); 
        document.getElementById('acctConfirm').focus();
        return; 
    }

    if (balance === '' || isNaN(parseFloat(balance))) { alert('Please enter the Current Balance.'); document.getElementById('currentBalance').focus(); return; }

    const fd = new FormData();
    fd.append('account_name', name);
    fd.append('lender_bank', lender);
    fd.append('account_number', acctNum);
    fd.append('description', document.getElementById('description').value);
    fd.append('current_balance', balance);
    fd.append('balance_as_of', document.getElementById('balanceAsOf').value);
    fd.append('loan_received_in', document.getElementById('loanReceivedIn').value);
    fd.append('interest_rate', document.getElementById('interestRate').value);
    fd.append('term_duration_months', document.getElementById('termDuration').value);
    fd.append('processing_fee', document.getElementById('processingFee').value);
    fd.append('processing_fee_paid_from', document.getElementById('processingFeePaidFrom').value);

    fetch('save_loan_account.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.href = 'loan_accounts_list.php';
            else alert('Could not save: ' + (data.error || 'Unknown error'));
        });
}

let _delId = null;
function confirmDelete(id){
    document.querySelectorAll('.am-dropdown.am-open').forEach(d => d.classList.remove('am-open'));
    _delId = id;
    document.getElementById('amOverlay').classList.add('am-show');
}
document.getElementById('amConfirmBtn').addEventListener('click', function(){
    if (!_delId) return;
    const fd = new FormData();
    fd.append('id', _delId);
    fd.append('module', 'loan_account');
    fetch('delete_record.php', { method:'POST', body: fd })
        .then(r => r.json())
        .then(data => { if (data.success) location.reload(); else alert('Could not delete.'); });
});

function toggleMenu(btn) {
    const dd = btn.nextElementSibling;
    const wasOpen = dd.classList.contains('am-open');
    document.querySelectorAll('.am-dropdown.am-open').forEach(d => d.classList.remove('am-open'));
    if (wasOpen) return;
    const btnRect = btn.getBoundingClientRect();
    dd.style.left = (btnRect.right - 150) + 'px';
    dd.style.top = (btnRect.bottom + 4) + 'px';
    dd.classList.add('am-open');
}
document.addEventListener('click', () => document.querySelectorAll('.am-dropdown.am-open').forEach(d => d.classList.remove('am-open')));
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