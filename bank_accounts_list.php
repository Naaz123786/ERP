<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('cash_bank');
require_once 'db.php';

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

// 🚀 INLINE AJAX HANDLER FOR SAVING/UPDATING/DELETING BANK ACCOUNTS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    $action = $_POST['ajax_action'];
    
    if ($action === 'save_account') {
        $id = !empty($_POST['account_id']) ? (int)$_POST['account_id'] : 0;
        $name = trim($_POST['type_name']);
        $holder = trim($_POST['account_holder_name'] ?? '');
        $accNum = trim($_POST['account_number'] ?? '');
        $ifsc = trim($_POST['ifsc_code'] ?? '');
        $upiId = trim($_POST['upi_id'] ?? '');
        $isPrimary = !empty($_POST['is_primary']) ? 1 : 0;
        $opBal = (float)($_POST['opening_balance'] ?? 0);
        $asOf = $_POST['as_of_date'] ?? date('Y-m-d');

        // 🚀 Only ONE account can ever be primary. If this one is being
        // set as primary, unset the flag on every other account first.
        if ($isPrimary === 1) {
            $pdo->prepare("UPDATE payment_types SET is_primary = 0 WHERE company_id = ?")->execute([$company_id]);
        }

        if ($id > 0) {
            // UPDATE EXISTING
            $stmt = $pdo->prepare("UPDATE payment_types SET type_name=?, account_holder_name=?, account_number=?, ifsc_code=?, upi_id=?, is_primary=?, opening_balance=?, opening_balance_date=? WHERE id=? AND company_id=?");
            $stmt->execute([$name, $holder, $accNum, $ifsc, $upiId, $isPrimary, $opBal, $asOf, $id, $company_id]);
        } else {
            // INSERT NEW
            $stmt = $pdo->prepare("INSERT INTO payment_types (company_id, type_name, account_holder_name, account_number, ifsc_code, upi_id, is_primary, opening_balance, opening_balance_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$company_id, $name, $holder, $accNum, $ifsc, $upiId, $isPrimary, $opBal, $asOf]);
        }
        echo json_encode(['success' => true]);
        exit;
    }
    
    if ($action === 'delete_account') {
        $id = (int)$_POST['account_id'];
        // Ensure they aren't deleting the default 'Cash' account if you have protections for it
        $stmt = $pdo->prepare("DELETE FROM payment_types WHERE id=? AND company_id=? AND LOWER(type_name) != 'cash'");
        $stmt->execute([$id, $company_id]);
        echo json_encode(['success' => true]);
        exit;
    }
}

/**
 * Computes the live balance of one payment account.
 */
function computeAccountBalance(PDO $pdo, int $company_id, string $accountName, float $openingBalance): float
{
    $balance = $openingBalance;

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM sales WHERE company_id=? AND LOWER(payment_type)=LOWER(?)");
    $stmt->execute([$company_id, $accountName]);
    $balance += (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(pis.amount),0) FROM payment_in_splits pis
                            JOIN payments_in pi ON pi.id = pis.payment_in_id
                            WHERE pi.company_id=? AND pis.payment_type=?");
    $stmt->execute([$company_id, $accountName]);
    $balance += (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM purchases WHERE company_id=? AND payment_type=?");
    $stmt->execute([$company_id, $accountName]);
    $balance -= (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM payments_out WHERE company_id=? AND payment_type=?");
    $stmt->execute([$company_id, $accountName]);
    $balance -= (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM expenses WHERE company_id=? AND payment_type=?");
    $stmt->execute([$company_id, $accountName]);
    $balance -= (float)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM salary_payments WHERE company_id=? AND payment_type=?");
    $stmt->execute([$company_id, $accountName]);
    $balance -= (float)$stmt->fetchColumn();

    if (strtolower($accountName) === 'cash') {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN adjustment_type='add' THEN amount ELSE -amount END),0) FROM cash_adjustments WHERE company_id=?");
        $stmt->execute([$company_id]);
        $balance += (float)$stmt->fetchColumn();
    }

    return $balance;
}

// 🚀 UPDATED QUERY: Now fetches the bank details too
$stmt = $pdo->prepare("SELECT id, type_name, opening_balance, opening_balance_date, account_holder_name, account_number, ifsc_code, upi_id, is_primary FROM payment_types WHERE company_id = ? ORDER BY type_name ASC");
$stmt->execute([$company_id]);
$bankAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($bankAccounts as &$b) {
    $b['balance'] = computeAccountBalance($pdo, $company_id, $b['type_name'], (float)$b['opening_balance']);
}
unset($b);

$showAddModal = isset($_GET['add']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Bank Accounts — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<style>
    .empty-hero{text-align:center;padding:60px 20px;}
    .empty-hero .icon{font-size:4rem;margin-bottom:16px;}
    .empty-hero h2{font-size:19px;font-weight:800;color:#001a40;margin-bottom:6px;}
    .empty-hero p{color:var(--muted);font-size:13px;margin-bottom:26px;}
    .feature-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:30px;}
    .feature-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px;text-align:left;}
    .feature-card .fi{width:36px;height:36px;border-radius:8px;background:#eef2fa;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:10px;}
    .feature-card b{font-size:13px;display:block;margin-bottom:4px;}
    .feature-card span{font-size:11.5px;color:var(--muted);}

    .acct-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px;margin-bottom:20px;}
    .acct-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 20px;cursor:pointer; transition: all 0.2s ease;}
    .acct-card:hover{border-color:var(--blue); transform: translateY(-2px); box-shadow: 0 8px 16px rgba(37,99,235,0.08);}
    .acct-hd{display:flex;align-items:center;gap:10px;margin-bottom:10px;}
    .acct-icon{width:34px;height:34px;border-radius:8px;background:#eef2fa;display:flex;align-items:center;justify-content:center;font-size:16px;}
    .acct-name{font-weight:700;font-size:13.5px;}
    .acct-bal{font-size:20px;font-weight:800;}
    .acct-bal.neg{color:var(--red,#e5484d);}

    .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;}
    .modal-backdrop.open{display:flex;}
    
    /* 🚀 MODAL STYLES */
    .modal-box { background:#fff; border-radius:14px; width:100%; max-width:600px; overflow:hidden; margin:16px; display:flex; flex-direction:column; max-height:90vh; box-shadow:0 20px 40px rgba(0,0,0,0.2); }
    .modal-hdr { padding:18px 24px; border-bottom:1px solid #edf2f7; display:flex; justify-content:space-between; align-items:center; flex-shrink:0; }
    .modal-hdr h3 { margin:0; font-size:17px; font-weight:800; color:#0f172a; }
    .modal-hdr button { background:none; border:none; font-size:22px; color:#a0aec0; cursor:pointer; padding:0; line-height:1; }
    .modal-hdr button:hover { color:#ef4444; }
    .modal-bdy { padding:24px; overflow-y:auto; -webkit-overflow-scrolling:touch; }
    
    .input-group { display: flex !important; flex-direction: column !important; align-items: stretch !important; margin-bottom: 16px; width: 100%; }
    .input-group label { font-size: 12px; color: var(--muted); font-weight: 700; margin-bottom: 8px !important; text-align: left !important; display: block; }
    
    .input-wrap { position: relative; width: 100%; }
    .input-wrap input { width: 100% !important; border: 1.5px solid var(--border) !important; border-radius: 8px !important; padding: 10px 12px !important; font-size: 14px !important; color: #0f172a !important; font-family: inherit; font-weight: 600; outline: none; transition: border-color 0.2s; box-sizing: border-box !important; background: #fff !important; }
    .input-wrap input:focus { border-color: var(--blue) !important; box-shadow: 0 0 0 3px rgba(37,99,235,0.1) !important; }
    
    /* Validation Styles */
    .input-group.valid .input-wrap input { border-color: #16a34a !important; background-color: #f0fdf4 !important; padding-right: 36px !important; color: #16a34a !important; }
    .input-group.invalid .input-wrap input { border-color: #dc2626 !important; background-color: #fef2f2 !important; padding-right: 36px !important; color: #dc2626 !important; }
    
    .validation-icon { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); font-size: 16px; font-weight: 800; display: none; pointer-events: none; }
    .input-group.valid .validation-icon.icon-valid { display: block; color: #16a34a; }
    .input-group.invalid .validation-icon.icon-invalid { display: block; color: #dc2626; }
    
    .validation-msg { font-size: 11.5px; font-weight: 700; color: #dc2626; margin-top: 6px; display: none; }
    .input-group.invalid .validation-msg { display: block; }
    
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

    /* 🚀 UPI QR live preview section */
    .qr-section { background:#f8fafc; border:1px dashed #cbd5e0; border-radius:10px; padding:16px; margin-bottom:18px; display:flex; align-items:center; gap:16px; }
    .qr-section .qr-left { flex: 1; min-width: 0; }
    .qr-section .qr-hint { font-size:11px; color:var(--muted); line-height:1.5; margin-bottom:10px; }
    .qr-preview-box { width:96px; height:96px; flex-shrink:0; background:#fff; border:1px solid var(--border); border-radius:8px; display:flex; align-items:center; justify-content:center; overflow:hidden; }
    .qr-preview-box.empty { color:#cbd5e0; font-size:10px; text-align:center; padding:6px; }
    .qr-status { font-size:11px; font-weight:700; margin-top:8px; }
    .qr-status.ready { color:#16a34a; }
    .qr-status.waiting { color:#94a3b8; }

    /* 🚀 Primary account toggle */
    .primary-toggle { display:flex; align-items:flex-start; gap:10px; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:12px 14px; margin-bottom:18px; cursor:pointer; }
    .primary-toggle input { width:auto !important; margin-top:2px; flex-shrink:0; accent-color:#d97706; }
    .primary-toggle span { font-size:12.5px; font-weight:700; color:#92400e; line-height:1.5; }
    .primary-toggle small { font-weight:500; color:#b45309; display:block; margin-top:2px; }
    .primary-toggle.already-primary { background:#f0fdf4; border-color:#bbf7d0; }
    .primary-toggle.already-primary span { color:#166534; }
    .primary-toggle.already-primary small { color:#16a34a; }

    .modal-ftr { padding:16px 24px; background:#f8fafc; border-top:1px solid #edf2f7; display:flex; justify-content:space-between; align-items:center; flex-shrink:0; }

    @media (max-width: 640px) {
        .grid-2 { grid-template-columns: 1fr; gap: 0; }
        .modal-box { margin: 12px; max-height: 95vh; }
        .modal-bdy { padding: 18px; }

        /* QR section: stack vertically and center on mobile so the QR
           box doesn't get squeezed next to the text on a narrow screen */
        .qr-section { flex-direction: column; align-items: stretch; text-align: center; }
        .qr-section .qr-left { order: 1; }
        .qr-preview-box { order: 2; margin: 4px auto 0; width: 120px; height: 120px; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Bank Accounts</div>
            <?php if (!empty($bankAccounts)): ?>
            <div class="topbar-actions">
                <button type="button" class="btn btn-blue" onclick="openAddModal()">+ Add Bank Account</button>
            </div>
            <?php endif; ?>
        </div>
        <div class="content">
            <?php if (empty($bankAccounts)): ?>
                <div class="empty-hero">
                    <div class="icon">🏛️</div>
                    <h2>Manage Multiple Bank Accounts</h2>
                    <p>Add your bank accounts to track UPI, Net Banking, and Card payments separately from Cash.</p>
                    <button type="button" class="btn btn-blue" onclick="openAddModal()">+ Add Bank Account</button>

                    <div class="feature-row">
                        <div class="feature-card">
                            <div class="fi">🖨️</div>
                            <b>Print Bank Details on Invoices</b>
                            <span>Print account details on invoices and get payments via NEFT/RTGS/IMPS.</span>
                        </div>
                        <div class="feature-card">
                            <div class="fi">💳</div>
                            <b>Unlimited Payment Types</b>
                            <span>Record transactions by methods like Banks, UPI, Net Banking and Cards.</span>
                        </div>
                        <div class="feature-card">
                            <div class="fi">📱</div>
                            <b>Print UPI QR Code on Invoices</b>
                            <span>Print QR code on your invoices or send payment links to your customers.</span>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="acct-grid">
                    <?php foreach ($bankAccounts as $b): ?>
                    <!-- 🚀 CLICKABLE CARDS: Opens the edit modal with this account's specific data -->
                    <div class="acct-card" onclick='openEditModal(<?php echo json_encode($b); ?>)'>
                        <div class="acct-hd">
                            <div class="acct-icon">🏦</div>
                            <div class="acct-name"><?php echo htmlspecialchars($b['type_name']); ?></div>
                        </div>
                        <div class="acct-bal <?php echo $b['balance'] < 0 ? 'neg' : ''; ?>">₹ <?php echo number_format($b['balance'], 2); ?></div>
                        
                        <?php if (!empty($b['account_number'])): ?>
                            <div style="font-size: 11px; color: var(--muted); margin-top: 8px; font-weight: 600;">
                                A/c: •••• <?php echo htmlspecialchars(substr($b['account_number'], -4)); ?>
                            </div>
                        <?php endif; ?>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:6px;">
                            <?php if (!empty($b['is_primary'])): ?>
                                <div style="display:inline-flex;align-items:center;gap:4px;font-size:10.5px;color:#b45309;font-weight:700;background:#fffbeb;border:1px solid #fde68a;border-radius:100px;padding:2px 9px;">
                                    ⭐ Primary — used on invoices
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($b['upi_id'])): ?>
                                <div style="display:inline-flex;align-items:center;gap:4px;font-size:10.5px;color:#1fa971;font-weight:700;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:100px;padding:2px 9px;">
                                    📱 UPI QR ready
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal-backdrop <?php echo $showAddModal ? 'open' : ''; ?>" id="addModal">
    <div class="modal-box">
        <div class="modal-hdr">
            <h3 id="modalTitle">Add Bank Account</h3>
            <button type="button" onclick="closeAddModal()">&times;</button>
        </div>
        <div class="modal-bdy">
            <input type="hidden" id="accountId" value="">
            
            <div class="input-group">
                <label>Account Display Name *</label>
                <div class="input-wrap">
                    <input type="text" id="typeName" placeholder="e.g. HDFC Bank, GPay UPI">
                </div>
            </div>

            <!-- 🚀 STRICTLY REQUIRED BANK DETAILS FIELDS -->
            <div style="background: #f8fafc; padding: 18px 16px 4px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 18px;">
                <div style="font-size: 11.5px; font-weight: 800; color: #334155; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 16px;">Bank Details (Required)</div>
                
                <div class="input-group">
                    <label>Account Holder Name *</label>
                    <div class="input-wrap">
                        <input type="text" id="acctHolderName" placeholder="Name registered with bank">
                    </div>
                </div>

                <div class="input-group" id="acctNumGroup">
                    <label>Account Number *</label>
                    <div class="input-wrap">
                        <input type="text" id="acctNumber" placeholder="Enter bank account number" oninput="validateAccountNumber()">
                    </div>
                </div>

                <div class="input-group" id="acctConfirmGroup">
                    <label>Confirm Account Number *</label>
                    <div class="input-wrap">
                        <input type="password" id="acctConfirm" placeholder="Re-enter account number" oninput="validateAccountNumber()">
                        <span class="validation-icon icon-valid">✓</span>
                        <span class="validation-icon icon-invalid">✗</span>
                    </div>
                    <div class="validation-msg">Account numbers do not match!</div>
                </div>

                <div class="input-group" id="ifscGroup">
                    <label>IFSC Code *</label>
                    <div class="input-wrap">
                        <input type="text" id="ifscCode" placeholder="e.g. HDFC0001234" oninput="validateIFSC(this)">
                        <span class="validation-icon icon-valid">✓</span>
                        <span class="validation-icon icon-invalid">✗</span>
                    </div>
                    <div class="validation-msg">Invalid IFSC format (Must be 4 letters, a zero, then 6 characters).</div>
                </div>
            </div>

            <!-- 🚀 UPI ID + LIVE QR CODE -->
            <div class="qr-section">
                <div class="qr-left">
                    <div class="input-group" style="margin-bottom:8px;">
                        <label>UPI ID (VPA)</label>
                        <div class="input-wrap">
                            <input type="text" id="upiId" placeholder="e.g. yourname@okhdfcbank" oninput="updateQrPreview()">
                        </div>
                    </div>
                    <div class="qr-hint">Enter your UPI ID to auto-generate a scannable payment QR — this can be printed on invoices.</div>
                    <div class="qr-status waiting" id="qrStatus">Enter UPI ID to generate</div>
                </div>
                <div class="qr-preview-box empty" id="qrPreviewBox">No QR yet</div>
            </div>

            <label class="primary-toggle" id="primaryToggleLabel">
                <input type="checkbox" id="isPrimary" onchange="handlePrimaryToggle()">
                <span>⭐ Set as Primary Account <small>— its QR &amp; bank details will print on invoices</small></span>
            </label>

            <div class="grid-2">
                <div class="input-group">
                    <label>Opening Balance</label>
                    <div class="input-wrap">
                        <input type="number" step="0.01" id="openingBalance" value="0">
                    </div>
                </div>
                <div class="input-group">
                    <label>As of Date</label>
                    <div class="input-wrap">
                        <input type="date" id="asOfDate">
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-ftr">
            <!-- 🚀 DELETE BUTTON (Only shows when editing) -->
            <button type="button" class="btn btn-outline" id="btnDelete" onclick="deleteAccount()" style="color: #dc2626; border-color: #fca5a5; display: none; padding: 8px 16px;">Delete</button>
            
            <div style="display:flex; gap:12px; margin-left: auto;">
                <button type="button" class="btn btn-outline" onclick="closeAddModal()" style="padding: 8px 24px;">Cancel</button>
                <button type="button" class="btn btn-blue" onclick="saveAccount()" style="padding: 8px 32px;">Save</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add Bank Account';
    document.getElementById('accountId').value = '';
    document.getElementById('typeName').value = '';
    document.getElementById('acctHolderName').value = '';
    document.getElementById('acctNumber').value = '';
    document.getElementById('acctConfirm').value = '';
    document.getElementById('ifscCode').value = '';
    document.getElementById('upiId').value = '';
    document.getElementById('isPrimary').checked = false;
    document.getElementById('primaryToggleLabel').classList.remove('already-primary');
    document.getElementById('openingBalance').value = '0';
    document.getElementById('asOfDate').value = new Date().toISOString().split('T')[0];
    
    document.getElementById('btnDelete').style.display = 'none';
    document.querySelectorAll('.input-group').forEach(el => el.classList.remove('valid', 'invalid'));
    updateQrPreview();
    
    document.getElementById('addModal').classList.add('open');
}

function openEditModal(account) {
    document.getElementById('modalTitle').textContent = 'Edit Bank Account';
    document.getElementById('accountId').value = account.id;
    document.getElementById('typeName').value = account.type_name;
    document.getElementById('acctHolderName').value = account.account_holder_name || '';
    document.getElementById('acctNumber').value = account.account_number || '';
    document.getElementById('acctConfirm').value = account.account_number || '';
    document.getElementById('ifscCode').value = account.ifsc_code || '';
    document.getElementById('upiId').value = account.upi_id || '';
    document.getElementById('isPrimary').checked = !!(parseInt(account.is_primary) === 1);
    document.getElementById('primaryToggleLabel').classList.toggle('already-primary', document.getElementById('isPrimary').checked);
    document.getElementById('openingBalance').value = account.opening_balance || 0;
    document.getElementById('asOfDate').value = account.opening_balance_date || new Date().toISOString().split('T')[0];
    
    document.getElementById('btnDelete').style.display = 'block';
    document.querySelectorAll('.input-group').forEach(el => el.classList.remove('valid', 'invalid'));
    
    // Trigger validation styling for existing data
    validateAccountNumber();
    validateIFSC(document.getElementById('ifscCode'));
    updateQrPreview();
    
    document.getElementById('addModal').classList.add('open');
}

function closeAddModal() {
    document.getElementById('addModal').classList.remove('open');
    window.history.replaceState({}, '', 'bank_accounts_list.php');
}

// 🚀 LIVE UPI QR GENERATION
// Builds the standard UPI deep-link: upi://pay?pa=<UPI_ID>&pn=<NAME>&cu=INR
// This is the exact format every UPI app (GPay/PhonePe/Vyapar) uses.
// No amount included = a reusable static QR, works for any invoice total.
function updateQrPreview() {
    const upiId = document.getElementById('upiId').value.trim();
    const holderName = document.getElementById('acctHolderName').value.trim()
                        || document.getElementById('typeName').value.trim()
                        || 'Merchant';
    const box = document.getElementById('qrPreviewBox');
    const status = document.getElementById('qrStatus');
    const upiPattern = /^[\w.\-]{2,}@[\w.\-]{2,}$/;

    if (!upiId || !upiPattern.test(upiId)) {
        box.innerHTML = 'No QR yet';
        box.classList.add('empty');
        status.textContent = upiId ? "That doesn't look like a valid UPI ID yet" : 'Enter UPI ID to generate';
        status.className = 'qr-status waiting';
        return;
    }

    const upiUri = `upi://pay?pa=${encodeURIComponent(upiId)}&pn=${encodeURIComponent(holderName)}&cu=INR`;
    box.innerHTML = '';
    box.classList.remove('empty');
    new QRCode(box, { text: upiUri, width: 90, height: 90, correctLevel: QRCode.CorrectLevel.M });

    status.textContent = 'QR ready — will be saved with this account';
    status.className = 'qr-status ready';
}

// 🚀 Visual feedback when the primary checkbox is toggled
function handlePrimaryToggle() {
    var checked = document.getElementById('isPrimary').checked;
    document.getElementById('primaryToggleLabel').classList.toggle('already-primary', checked);
}

// 🚀 INTELLIGENT CLIENT-SIDE VALIDATION LOGIC
function validateAccountNumber() {
    const num = document.getElementById('acctNumber').value.trim();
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

function validateIFSC(input) {
    // Auto-convert to uppercase
    input.value = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    
    const ifsc = input.value;
    const group = document.getElementById('ifscGroup');
    
    // Standard Indian IFSC Regex: 4 alphabets, 1 zero, 6 alphanumeric characters
    const ifscRegex = /^[A-Z]{4}0[A-Z0-9]{6}$/;

    if (ifsc.length === 0) {
        group.classList.remove('valid', 'invalid');
        return;
    }

    if (ifsc.length === 11 && ifscRegex.test(ifsc)) {
        group.classList.remove('invalid');
        group.classList.add('valid');
    } else {
        group.classList.remove('valid');
        group.classList.add('invalid');
    }
}

// 🚀 STRICT SAVE VALIDATION
function saveAccount() {
    const name = document.getElementById('typeName').value.trim();
    if (!name) { 
        alert('Please enter an account display name.'); 
        document.getElementById('typeName').focus();
        return; 
    }

    const holder = document.getElementById('acctHolderName').value.trim();
    if (!holder) { 
        alert('Please enter the Account Holder Name.'); 
        document.getElementById('acctHolderName').focus();
        return; 
    }

    const acctNum = document.getElementById('acctNumber').value.trim();
    const confirmNum = document.getElementById('acctConfirm').value.trim();
    
    if (!acctNum) { 
        alert('Please enter the Bank Account Number.'); 
        document.getElementById('acctNumber').focus();
        return; 
    }
    
    if (acctNum !== confirmNum) { 
        alert('Account numbers do not match! Please confirm the account number.'); 
        document.getElementById('acctConfirm').focus();
        return; 
    }

    const ifsc = document.getElementById('ifscCode').value.trim();
    const ifscRegex = /^[A-Z]{4}0[A-Z0-9]{6}$/;
    
    if (!ifsc) { 
        alert('Please enter the IFSC Code.'); 
        document.getElementById('ifscCode').focus();
        return; 
    }
    
    if (!ifscRegex.test(ifsc)) { 
        alert('Please enter a valid 11-digit IFSC code (e.g., HDFC0001234).'); 
        document.getElementById('ifscCode').focus();
        return; 
    }

    const upiId = document.getElementById('upiId').value.trim();
    const upiPattern = /^[\w.\-]{2,}@[\w.\-]{2,}$/;
    if (upiId && !upiPattern.test(upiId)) { 
        alert('Please enter a valid UPI ID, or leave it blank.'); 
        document.getElementById('upiId').focus();
        return; 
    }

    if (document.getElementById('isPrimary').checked) {
        const ok = confirm('This will make "' + name + '" the Primary account. Its QR code and bank details will now print on all new invoices, replacing whichever account was primary before.\n\nContinue?');
        if (!ok) return;
    }

    const fd = new FormData();
    fd.append('ajax_action', 'save_account');
    fd.append('account_id', document.getElementById('accountId').value);
    fd.append('type_name', name);
    fd.append('account_holder_name', holder);
    fd.append('account_number', acctNum);
    fd.append('ifsc_code', ifsc);
    fd.append('upi_id', upiId);
    fd.append('is_primary', document.getElementById('isPrimary').checked ? '1' : '');
    fd.append('opening_balance', document.getElementById('openingBalance').value || 0);
    fd.append('as_of_date', document.getElementById('asOfDate').value);
    
    fetch('bank_accounts_list.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.success) location.reload();
        });
}

function deleteAccount() {
    if (!confirm("Are you sure you want to completely delete this bank account?")) return;
    
    const fd = new FormData();
    fd.append('ajax_action', 'delete_account');
    fd.append('account_id', document.getElementById('accountId').value);
    
    fetch('bank_accounts_list.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.success) location.reload();
        });
}

<?php if ($showAddModal): ?>
openAddModal();
<?php endif; ?>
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