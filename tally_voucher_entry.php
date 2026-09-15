<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('sale');
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'sale';

// Ensure table for vouchers exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `tally_vouchers` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `company_id` INT NOT NULL,
      `voucher_type` ENUM('sales','purchase','payment','receipt','journal','contra') NOT NULL,
      `voucher_no` VARCHAR(50) NOT NULL,
      `voucher_date` DATE NOT NULL,
      `debit_ledger` VARCHAR(150) NOT NULL,
      `credit_ledger` VARCHAR(150) NOT NULL,
      `amount` DECIMAL(12,2) NOT NULL,
      `narration` TEXT,
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {}

$successMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_voucher') {
    $vType = $_POST['voucher_type'];
    $vNo = trim($_POST['voucher_no']);
    $vDate = $_POST['voucher_date'];
    $drLedger = trim($_POST['debit_ledger']);
    $crLedger = trim($_POST['credit_ledger']);
    $amt = (float)$_POST['amount'];
    $narr = trim($_POST['narration']);

    if (!empty($vType) && $amt > 0) {
        $stmtV = $pdo->prepare("INSERT INTO tally_vouchers (company_id, voucher_type, voucher_no, voucher_date, debit_ledger, credit_ledger, amount, narration) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtV->execute([$company_id, $vType, $vNo, $vDate, $drLedger, $crLedger, $amt, $narr]);
        $successMsg = "Tally Voucher #" . htmlspecialchars($vNo) . " saved & posted to ledger!";
    }
}

// Fetch recent vouchers
$stmtRecent = $pdo->prepare("SELECT * FROM tally_vouchers WHERE company_id = ? ORDER BY id DESC LIMIT 15");
$stmtRecent->execute([$company_id]);
$vouchers = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);

// Next Voucher No generator
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM tally_vouchers WHERE company_id = ?");
$stmtCount->execute([$company_id]);
$vCount = $stmtCount->fetchColumn();
$nextVoucherNo = 'TV-' . sprintf('%04d', $vCount + 1);

// Fetch parties & accounts for ledger selection
$stmtParties = $pdo->prepare("SELECT party_name FROM parties WHERE company_id = ? ORDER BY party_name ASC");
$stmtParties->execute([$company_id]);
$partyNames = $stmtParties->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Tally-Style Keyboard Voucher Entry — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .tally-wrapper { padding: 24px; max-width: 1200px; margin: 0 auto; }
        .tally-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 24px; margin-bottom: 24px; }
        .tally-hotkeys { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
        .hotkey-btn { background: #1e293b; color: white; border: none; padding: 10px 16px; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer; display: flex; align-items: center; gap: 8px; }
        .hotkey-btn.active { background: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.3); }
        .hotkey-badge { background: #334155; color: #f8fafc; padding: 2px 6px; border-radius: 4px; font-size: 11px; }
        .table-custom { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .table-custom th { background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; text-transform: uppercase; padding: 12px 16px; border-bottom: 2px solid #cbd5e1; text-align: left; }
        .table-custom td { padding: 14px 16px; font-size: 13.5px; border-bottom: 1px solid #e2e8f0; }
        .v-badge { font-weight: 800; font-size: 11px; padding: 4px 8px; border-radius: 6px; text-transform: uppercase; }
        .v-sales { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }
        .v-purchase { background: #fdf2f8; color: #db2777; border: 1px solid #fbcfe8; }
        .v-payment { background: #fffbeb; color: #d97706; border: 1px solid #fef3c7; }
        .v-receipt { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
        .v-journal { background: #f3e8ff; color: #9333ea; border: 1px solid #e9d5ff; }
        .v-contra { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Tally Studio &gt; Keyboard Voucher Entry & Accounting Ledger</div>
            <div class="topbar-actions">
                <a href="trial_balance_pl.php" class="btn btn-outline">📊 Trial Balance & P&L</a>
            </div>
        </div>

        <div class="content">
            <div class="tally-wrapper">
                
                <?php if ($successMsg): ?>
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; padding: 14px 20px; border-radius: 10px; font-weight: 700; margin-bottom: 20px;">
                        <i class="fas fa-check-circle me-1"></i> <?php echo $successMsg; ?>
                    </div>
                <?php endif; ?>

                <!-- TALLY KEYBOARD SHORTCUT BAR -->
                <div class="tally-card" style="background: linear-gradient(135deg, #0f172a, #1e293b); color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                        <div>
                            <h2 style="margin: 0 0 4px 0; font-size: 20px; font-weight: 800;"><i class="fas fa-keyboard me-2" style="color: #38bdf8;"></i> Tally Prime Power Voucher Entry Studio</h2>
                            <p style="margin: 0; color: #94a3b8; font-size: 13.5px;">Press function hotkeys (F4-F9) to switch voucher types instantly with automatic Debit/Credit posting.</p>
                        </div>
                        <div style="background: #334155; padding: 6px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #38bdf8;">
                            ⚡ Double Entry Accounting Mode
                        </div>
                    </div>

                    <div class="tally-hotkeys">
                        <button type="button" class="hotkey-btn active" id="btn-sales" onclick="setVoucherType('sales', 'btn-sales')"><span class="hotkey-badge">F8</span> Sales Voucher</button>
                        <button type="button" class="hotkey-btn" id="btn-purchase" onclick="setVoucherType('purchase', 'btn-purchase')"><span class="hotkey-badge">F9</span> Purchase Voucher</button>
                        <button type="button" class="hotkey-btn" id="btn-payment" onclick="setVoucherType('payment', 'btn-payment')"><span class="hotkey-badge">F5</span> Payment Voucher</button>
                        <button type="button" class="hotkey-btn" id="btn-receipt" onclick="setVoucherType('receipt', 'btn-receipt')"><span class="hotkey-badge">F6</span> Receipt Voucher</button>
                        <button type="button" class="hotkey-btn" id="btn-journal" onclick="setVoucherType('journal', 'btn-journal')"><span class="hotkey-badge">F7</span> Journal Voucher</button>
                        <button type="button" class="hotkey-btn" id="btn-contra" onclick="setVoucherType('contra', 'btn-contra')"><span class="hotkey-badge">F4</span> Contra Voucher</button>
                    </div>
                </div>

                <!-- ENTRY FORM -->
                <div class="tally-card">
                    <form method="POST" action="tally_voucher_entry.php" id="voucherForm">
                        <input type="hidden" name="action" value="save_voucher">
                        <input type="hidden" name="voucher_type" id="inputVoucherType" value="sales">

                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Voucher Number</label>
                                <input type="text" name="voucher_no" value="<?php echo htmlspecialchars($nextVoucherNo); ?>" required class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px; font-weight:700; color:#2563eb;">
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Voucher Date</label>
                                <input type="date" name="voucher_date" value="<?php echo date('Y-m-d'); ?>" required class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;">
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Voucher Amount (₹)</label>
                                <input type="number" step="0.01" name="amount" id="voucherAmount" placeholder="0.00" required class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px; font-weight:800; font-size:16px;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 16px; background: #f8fafc; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
                            <div>
                                <label style="font-size: 12px; font-weight: 800; color: #2563eb; display: block; margin-bottom: 6px;">DEBIT (Dr) LEDGER</label>
                                <input type="text" name="debit_ledger" id="drLedger" list="partyList" placeholder="e.g. Cash / Bank Account / Party Name" required class="vyapar-input" style="width:100%; border:1.5px solid #93c5fd; padding:10px; border-radius:8px; font-weight:700;">
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 800; color: #dc2626; display: block; margin-bottom: 6px;">CREDIT (Cr) LEDGER</label>
                                <input type="text" name="credit_ledger" id="crLedger" list="partyList" placeholder="e.g. Sales Account / Supplier Name" required class="vyapar-input" style="width:100%; border:1.5px solid #fca5a5; padding:10px; border-radius:8px; font-weight:700;">
                            </div>
                        </div>

                        <datalist id="partyList">
                            <option value="Cash Account">
                            <option value="Bank Account / HDFC">
                            <option value="Sales Account">
                            <option value="Purchase Account">
                            <option value="Discount Given">
                            <option value="GST Tax Payable">
                            <?php foreach ($partyNames as $p): ?>
                                <option value="<?php echo htmlspecialchars($p); ?>">
                            <?php endforeach; ?>
                        </datalist>

                        <div style="margin-bottom: 16px;">
                            <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Narration / Description</label>
                            <input type="text" name="narration" placeholder="Being amount received/paid against invoice..." class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;">
                        </div>

                        <div style="text-align: right;">
                            <button type="submit" class="btn" style="background: #2563eb; color: white; font-weight: 800; border: none; padding: 12px 28px; border-radius: 8px; cursor: pointer; font-size: 14px;">
                                <i class="fas fa-check-double me-1"></i> Post Voucher (Ctrl+Enter)
                            </button>
                        </div>
                    </form>
                </div>

                <!-- RECENT VOUCHERS -->
                <div class="tally-card">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-clock-rotate-left me-2" style="color: #2563eb;"></i> Recent Tally Ledger Postings</h3>
                    <div style="overflow-x: auto;">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Voucher No</th>
                                    <th>Date</th>
                                    <th>Debit (Dr) Ledger</th>
                                    <th>Credit (Cr) Ledger</th>
                                    <th>Amount</th>
                                    <th>Narration</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($vouchers)): ?>
                                    <tr><td colspan="7" style="text-align: center; color: #94a3b8; padding: 24px;">No vouchers recorded yet. Use the form above to enter Tally vouchers.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($vouchers as $v): ?>
                                    <tr>
                                        <td><span class="v-badge v-<?php echo $v['voucher_type']; ?>"><?php echo $v['voucher_type']; ?></span></td>
                                        <td style="font-weight: 700; color: #2563eb;"><?php echo htmlspecialchars($v['voucher_no']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($v['voucher_date'])); ?></td>
                                        <td style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($v['debit_ledger']); ?></td>
                                        <td style="font-weight: 700; color: #64748b;"><?php echo htmlspecialchars($v['credit_ledger']); ?></td>
                                        <td style="font-weight: 800; color: #16a34a;">₹<?php echo number_format($v['amount'], 2); ?></td>
                                        <td style="font-size: 12px; color: #64748b;"><?php echo htmlspecialchars($v['narration'] ?: '-'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
function setVoucherType(type, btnId) {
    document.getElementById('inputVoucherType').value = type;
    document.querySelectorAll('.hotkey-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(btnId).classList.add('active');

    const dr = document.getElementById('drLedger');
    const cr = document.getElementById('crLedger');

    if (type === 'sales') {
        dr.value = 'Cash Account';
        cr.value = 'Sales Account';
    } else if (type === 'purchase') {
        dr.value = 'Purchase Account';
        cr.value = 'Bank Account / HDFC';
    } else if (type === 'payment') {
        dr.value = 'Supplier Account';
        cr.value = 'Bank Account / HDFC';
    } else if (type === 'receipt') {
        dr.value = 'Bank Account / HDFC';
        cr.value = 'Customer Account';
    } else if (type === 'contra') {
        dr.value = 'Bank Account / HDFC';
        cr.value = 'Cash Account';
    } else {
        dr.value = '';
        cr.value = '';
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'F8') { e.preventDefault(); setVoucherType('sales', 'btn-sales'); }
    if (e.key === 'F9') { e.preventDefault(); setVoucherType('purchase', 'btn-purchase'); }
    if (e.key === 'F5') { e.preventDefault(); setVoucherType('payment', 'btn-payment'); }
    if (e.key === 'F6') { e.preventDefault(); setVoucherType('receipt', 'btn-receipt'); }
    if (e.key === 'F7') { e.preventDefault(); setVoucherType('journal', 'btn-journal'); }
    if (e.key === 'F4') { e.preventDefault(); setVoucherType('contra', 'btn-contra'); }
    if (e.ctrlKey && e.key === 'Enter') {
        e.preventDefault();
        document.getElementById('voucherForm').submit();
    }
});
</script>
</body>
</html>
