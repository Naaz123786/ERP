<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('cash_bank');
require_once 'db.php';

function actionMenu(int $id, string $module, string $editUrl): string
{
    $opts = [];
    if ($editUrl) {
        $opts[] = "<a class='am-item' href='" . htmlspecialchars($editUrl) . "' onclick='event.stopPropagation()'>✏ View / Edit</a>";
    }
    $items = implode("\n", $opts);
    if (empty($opts)) return '';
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

$company_id = $_SESSION['company_id'];
$activePage = 'cash_bank';

// ── Live Cash balance (opening 0 + every Cash-tagged movement + manual adjustments) ──
function computeCashBalance(PDO $pdo, int $company_id): float
{
    $balance = 0;

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM sales WHERE company_id=? AND LOWER(payment_type)='cash'");
    $stmt->execute([$company_id]); $balance += (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(pis.amount),0) FROM payment_in_splits pis JOIN payments_in pi ON pi.id = pis.payment_in_id WHERE pi.company_id=? AND pis.payment_type='Cash'");
    $stmt->execute([$company_id]); $balance += (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM purchases WHERE company_id=? AND payment_type='Cash'");
    $stmt->execute([$company_id]); $balance -= (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM payments_out WHERE company_id=? AND payment_type='Cash'");
    $stmt->execute([$company_id]); $balance -= (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM expenses WHERE company_id=? AND payment_type='Cash'");
    $stmt->execute([$company_id]); $balance -= (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM salary_payments WHERE company_id=? AND payment_type='Cash'");
    $stmt->execute([$company_id]); $balance -= (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN adjustment_type='add' THEN amount ELSE -amount END),0) FROM cash_adjustments WHERE company_id=?");
    $stmt->execute([$company_id]); $balance += (float)$stmt->fetchColumn();

    return $balance;
}
$cashBalance = computeCashBalance($pdo, $company_id);

// ── Unified list of every Cash-tagged transaction, across every module ──
$rows = [];

$stmt = $pdo->prepare("SELECT s.id, s.invoice_date AS dt, p.party_name, s.paid_amount AS amt
                        FROM sales s LEFT JOIN parties p ON p.id = s.party_id
                        WHERE s.company_id=? AND LOWER(s.payment_type)='cash' AND s.paid_amount > 0");
$stmt->execute([$company_id]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $rows[] = ['type'=>'Sale','name'=>$r['party_name']??'—','date'=>$r['dt'],'amt'=>(float)$r['amt'],'dir'=>'in','url'=>'sale_invoice_new.php?id='.$r['id'],'module'=>'sale'];
}

$stmt = $pdo->prepare("SELECT pi.id, pi.payment_date AS dt, p.party_name, pis.amount AS amt
                        FROM payment_in_splits pis
                        JOIN payments_in pi ON pi.id = pis.payment_in_id
                        LEFT JOIN parties p ON p.id = pi.party_id
                        WHERE pi.company_id=? AND pis.payment_type='Cash'");
$stmt->execute([$company_id]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $rows[] = ['type'=>'Payment-In','name'=>$r['party_name']??'—','date'=>$r['dt'],'amt'=>(float)$r['amt'],'dir'=>'in','url'=>'payments_in_list.php','module'=>'payment_in'];
}

$stmt = $pdo->prepare("SELECT pu.id, pu.bill_date AS dt, p.party_name, pu.paid_amount AS amt
                        FROM purchases pu LEFT JOIN parties p ON p.id = pu.party_id
                        WHERE pu.company_id=? AND pu.payment_type='Cash' AND pu.paid_amount > 0");
$stmt->execute([$company_id]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $rows[] = ['type'=>'Purchase','name'=>$r['party_name']??'—','date'=>$r['dt'],'amt'=>(float)$r['amt'],'dir'=>'out','url'=>'purchase_new.php?id='.$r['id'],'module'=>'purchase'];
}

$stmt = $pdo->prepare("SELECT po.id, po.payment_date AS dt, p.party_name, po.total_amount AS amt
                        FROM payments_out po LEFT JOIN parties p ON p.id = po.party_id
                        WHERE po.company_id=? AND po.payment_type='Cash'");
$stmt->execute([$company_id]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $rows[] = ['type'=>'Payment-Out','name'=>$r['party_name']??'—','date'=>$r['dt'],'amt'=>(float)$r['amt'],'dir'=>'out','url'=>'payment_out_new.php?id='.$r['id'],'module'=>'payment_out'];
}

$stmt = $pdo->prepare("SELECT ex.id, ex.expense_date AS dt, p.party_name, ec.category_name, ex.total_amount AS amt
                        FROM expenses ex LEFT JOIN parties p ON p.id = ex.party_id
                        LEFT JOIN expense_categories ec ON ec.id = ex.category_id
                        WHERE ex.company_id=? AND ex.payment_type='Cash'");
$stmt->execute([$company_id]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $name = $r['party_name'] ?: 'Cash (' . ($r['category_name'] ?: 'Expense') . ')';
    $rows[] = ['type'=>'Expense','name'=>$name,'date'=>$r['dt'],'amt'=>(float)$r['amt'],'dir'=>'out','url'=>'expense_new.php?id='.$r['id'],'module'=>'expense'];
}

$stmt = $pdo->prepare("SELECT sp.id, sp.payment_date AS dt, e.employee_name, sp.amount_paid AS amt
                        FROM salary_payments sp JOIN employees e ON e.id = sp.employee_id
                        WHERE sp.company_id=? AND sp.payment_type='Cash'");
$stmt->execute([$company_id]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $rows[] = ['type'=>'Salary','name'=>$r['employee_name'],'date'=>$r['dt'],'amt'=>(float)$r['amt'],'dir'=>'out','url'=>'','module'=>''];
}

$stmt = $pdo->prepare("SELECT id, adjustment_type, adjustment_date AS dt, amount AS amt, description FROM cash_adjustments WHERE company_id=?");
$stmt->execute([$company_id]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $rows[] = ['type'=>'Cash Adjustment','name'=>$r['description'] ?: ($r['adjustment_type']==='add'?'Cash Added':'Cash Reduced'),'date'=>$r['dt'],'amt'=>(float)$r['amt'],'dir'=>$r['adjustment_type']==='add'?'in':'out','url'=>'','module'=>''];
}

usort($rows, fn($a,$b) => strcmp($b['date'], $a['date']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Cash In Hand — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<style>
    .cash-hdr{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;}
    .cash-hdr h2{font-size:16px;font-weight:800;}
    .cash-bal{color:<?php echo $cashBalance < 0 ? 'var(--red,#e5484d)' : '#001a40'; ?>;font-weight:800;font-size:16px;margin-left:10px;}
    .adjust-btn{background:#e5484d;color:#fff;border:none;padding:10px 18px;border-radius:8px;font-size:12.5px;font-weight:700;cursor:pointer;}
    .adjust-btn:hover{background:#c93d42;}
    .dir-in{color:#1fa971;font-weight:700;}
    .dir-out{color:var(--red,#e5484d);font-weight:700;}
    .empty-note{text-align:center;padding:50px 20px;color:var(--muted);}

    .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;}
    .modal-backdrop.open{display:flex;}
    .modal-box{background:#fff;border-radius:12px;width:100%;max-width:420px;overflow:hidden;}
    .modal-hdr{padding:16px 20px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;}
    .modal-hdr h3{margin:0;font-size:16px;font-weight:700;}
    .modal-hdr button{background:none;border:none;font-size:20px;color:#a0aec0;cursor:pointer;}
    .modal-bdy{padding:20px;}
    .radio-row{display:flex;gap:20px;margin-bottom:16px;}
    .radio-row label{display:flex;align-items:center;gap:6px;font-size:13px;cursor:pointer;}
    .modal-bdy label.fl{font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;}
    .modal-bdy input{width:100%;border:1px solid var(--border);border-radius:6px;padding:9px 10px;font-size:13px;margin-bottom:14px;box-sizing:border-box;}
    .updated-preview{font-size:12px;color:var(--muted);margin:-8px 0 14px;}
    .modal-ftr{padding:14px 20px;background:#f7fafc;border-top:1px solid #edf2f7;display:flex;justify-content:flex-end;gap:12px;}

    .am-wrap { position:relative; display:inline-block; }
    .am-trigger { background:none; border:none; font-size:22px; font-weight:700; cursor:pointer; color:#9ca3af; padding:2px 8px; border-radius:6px; line-height:1; }
    .am-trigger:hover { background:#f3f4f6; color:#111; }
    .am-dropdown { display:none; position:fixed; min-width:160px; background:#fff; border:1px solid #e5e7eb; border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,.18); z-index:99999; overflow:hidden; }
    .am-dropdown.am-open { display:block; }
    .am-item { display:flex; align-items:center; gap:10px; width:100%; padding:10px 16px; font-size:13px; font-weight:500; color:#374151; background:none; border:none; text-decoration:none; cursor:pointer; text-align:left; font-family:inherit; box-sizing:border-box; }
    .am-item:hover { background:#f9fafb; }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="cash-hdr" style="flex:1;">
                <div><span class="topbar-title" style="display:inline;">Cash In Hand</span><span class="cash-bal">₹ <?php echo number_format($cashBalance, 2); ?></span></div>
            </div>
            <div class="topbar-actions">
                <button type="button" class="adjust-btn" onclick="openAdjustModal()">⇄ Adjust Cash</button>
            </div>
        </div>
        <div class="content">
            <div class="card" style="padding:0;overflow:hidden;">
                <div style="padding:16px 20px;border-bottom:1px solid var(--border);font-weight:700;font-size:13.5px;">Transactions</div>
                <?php if (empty($rows)): ?>
                    <div class="empty-note">No cash transactions recorded yet.</div>
                <?php else: ?>
                <table class="tbl">
                    <thead><tr><th>Type</th><th>Name</th><th>Date</th><th>Amount</th><th style="width:44px"></th></tr></thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                        <tr <?php echo $r['url'] ? "onclick=\"window.location.href='".htmlspecialchars($r['url'])."'\" style=\"cursor:pointer;\"" : ''; ?>>
                            <td><b><?php echo htmlspecialchars($r['type']); ?></b></td>
                            <td><?php echo htmlspecialchars($r['name']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($r['date'])); ?></td>
                            <td class="num <?php echo $r['dir']==='in' ? 'dir-in' : 'dir-out'; ?>">₹ <?php echo number_format($r['amt'], 2); ?></td>
                            <td><?php echo $r['url'] ? actionMenu(0, $r['module'], $r['url']) : ''; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="adjustModal">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3>Adjust Cash</h3>
            <button type="button" onclick="closeAdjustModal()">&times;</button>
        </div>
        <div class="modal-bdy">
            <div class="radio-row">
                <label><input type="radio" name="adjType" value="add" checked onchange="updatePreview()"> Add Cash</label>
                <label><input type="radio" name="adjType" value="reduce" onchange="updatePreview()"> Reduce Cash</label>
            </div>
            <label class="fl">Enter Amount *</label>
            <input type="number" step="0.01" id="adjAmount" value="0" oninput="updatePreview()">
            <div class="updated-preview">Updated Cash: <b id="updatedPreview">₹ <?php echo number_format($cashBalance, 2); ?></b></div>

            <label class="fl">Adjustment Date</label>
            <input type="date" id="adjDate">

            <label class="fl">Description</label>
            <input type="text" id="adjDesc" placeholder="Enter description">
        </div>
        <div class="modal-ftr">
            <button type="button" class="btn btn-outline" onclick="closeAdjustModal()">Cancel</button>
            <button type="button" class="adjust-btn" onclick="saveAdjustment()">Save</button>
        </div>
    </div>
</div>

<script>
const CURRENT_CASH = <?php echo $cashBalance; ?>;

function openAdjustModal(){
    document.getElementById('adjDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('adjAmount').value = 0;
    updatePreview();
    document.getElementById('adjustModal').classList.add('open');
}
function closeAdjustModal(){ document.getElementById('adjustModal').classList.remove('open'); }

function updatePreview(){
    const type = document.querySelector('input[name="adjType"]:checked').value;
    const amt = parseFloat(document.getElementById('adjAmount').value) || 0;
    const updated = type === 'add' ? CURRENT_CASH + amt : CURRENT_CASH - amt;
    document.getElementById('updatedPreview').textContent = '₹ ' + updated.toFixed(2);
}

function saveAdjustment(){
    const type = document.querySelector('input[name="adjType"]:checked').value;
    const amount = parseFloat(document.getElementById('adjAmount').value) || 0;
    if (amount <= 0) { alert('Please enter an amount greater than 0.'); return; }

    const fd = new FormData();
    fd.append('adjustment_type', type);
    fd.append('amount', amount);
    fd.append('adjustment_date', document.getElementById('adjDate').value);
    fd.append('description', document.getElementById('adjDesc').value);

    fetch('save_cash_adjustment.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
            else alert('Could not save: ' + (data.error || 'Unknown error'));
        });
}

function toggleMenu(btn) {
    const dd = btn.nextElementSibling;
    const wasOpen = dd.classList.contains('am-open');
    document.querySelectorAll('.am-dropdown.am-open').forEach(d => d.classList.remove('am-open'));
    if (wasOpen) return;
    const btnRect = btn.getBoundingClientRect();
    dd.style.left = (btnRect.right - 160) + 'px';
    dd.style.top = (btnRect.bottom + 4) + 'px';
    dd.classList.add('am-open');
}
document.addEventListener('click', () => document.querySelectorAll('.am-dropdown.am-open').forEach(d => d.classList.remove('am-open')));
</script>
</body>
</html>
