<?php
session_start();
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

$user_id = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'];
$activePage = 'purchase';

// ── Payment types (Cash/Cheque/Credit + every saved bank account,
// with UPI flag). Self-contained here — no external include file —
// so this page can never break due to a missing/misplaced file.
$stmt = $pdo->prepare("SELECT type_name, upi_id, is_primary FROM payment_types WHERE company_id = ? ORDER BY is_primary DESC, type_name ASC");
$stmt->execute([$company_id]);
$paymentTypeRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$customPaymentTypes = array_column($paymentTypeRows, 'type_name');
$paymentTypesWithUpi = [];
foreach ($paymentTypeRows as $r) {
    $paymentTypesWithUpi[$r['type_name']] = trim($r['upi_id'] ?? '');
}

// Check if we are editing an existing record
$is_edit = false;
$edit_id = $_GET['id'] ?? null;
$payment_data = [];

if ($edit_id) {
    $stmt = $pdo->prepare("SELECT * FROM payments_out WHERE id = ? AND company_id = ?");
    $stmt->execute([$edit_id, $company_id]);
    $payment_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($payment_data) {
        $is_edit = true;
    }
}

// Generate serial references for new entries
if (!$is_edit) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM payments_out WHERE company_id = ?");
    $stmt->execute([$company_id]);
    $defaultReceiptNo = $stmt->fetchColumn() + 1;
}

// Handle AJAX Request for adding Bank Accounts dynamically
if (isset($_POST['action']) && $_POST['action'] === 'add_bank_account') {
    header('Content-Type: application/json');
    $bank_name = trim($_POST['bank_name'] ?? '');
    if (!empty($bank_name)) {
        echo json_encode(['status' => 'success', 'bank_name' => htmlspecialchars($bank_name)]);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit();
}

// Handle Main Form Submission (Create or Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    $party_id     = $_POST['party_id'] ?? null;
    $payment_type = $_POST['payment_type'] ?? 'Cash';
    $description  = $_POST['description'] ?? '';
    $receipt_no   = $_POST['receipt_no'] ?? '';
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    $total_amount = $_POST['total_amount'] ?? 0;
    
    // Ingest Attachment Images
    $image_path = $is_edit ? $payment_data['image_path'] : null;
    if (isset($_FILES['attachment_file']) && $_FILES['attachment_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/payments_out/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_ext = pathinfo($_FILES['attachment_file']['name'], PATHINFO_EXTENSION);
        $file_name = 'PO_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
        if (move_uploaded_file($_FILES['attachment_file']['tmp_name'], $upload_dir . $file_name)) {
            $image_path = $upload_dir . $file_name;
        }
    }

    if (!empty($party_id) && $total_amount > 0) {
        if ($is_edit) {
            $update = $pdo->prepare("
                UPDATE payments_out 
                SET party_id = ?, receipt_no = ?, payment_date = ?, payment_type = ?, description = ?, total_amount = ?, image_path = ?
                WHERE id = ? AND company_id = ?
            ");
            $update->execute([$party_id, $receipt_no, $payment_date, $payment_type, $description, $total_amount, $image_path, $edit_id, $company_id]);
        } else {
            $insert = $pdo->prepare("
                INSERT INTO payments_out (user_id, company_id, party_id, receipt_no, payment_date, payment_type, description, total_amount, image_path)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insert->execute([$user_id, $company_id, $party_id, $receipt_no, $payment_date, $payment_type, $description, $total_amount, $image_path]);
        }
        header("Location: payment_out_list.php");
        exit();
    }
}

// 🚀 LIVE BALANCE LOGIC (Perfectly matches Parties module & Dashboard)
$partyStmt = $pdo->prepare("
    SELECT p.id, p.party_name, p.opening_balance,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_received) FROM payments_in WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_amount) FROM credit_notes WHERE party_id = p.id AND company_id = ?),0) AS receivable,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_amount) FROM payments_out WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_amount) FROM debit_notes WHERE party_id = p.id AND company_id = ?),0) AS payable
    FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC
");
$partyStmt->execute([$company_id, $company_id, $company_id, $company_id, $company_id, $company_id, $company_id]);
$partiesRaw = $partyStmt->fetchAll(PDO::FETCH_ASSOC);

$parties = [];
foreach ($partiesRaw as $p) {
    // Net = opening_balance + receivable - payable
    $net = (float)$p['opening_balance'] + (float)$p['receivable'] - (float)$p['payable'];
    $parties[] = [
        'id' => $p['id'],
        'party_name' => $p['party_name'],
        'net_balance' => $net
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Payment-Out — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<style>
    .vy-header-container { padding: 30px; background: #f2f4f8; min-height: 100vh; font-family: -apple-system, sans-serif; }
    .form-card { background: #fff; border-radius: 10px; border: 1px solid #e0e0e0; box-shadow: 0 4px 15px rgba(0,0,0,0.03); max-width: 900px; margin: 0 auto; overflow: hidden; position: relative; }
    .form-header { padding: 18px 24px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
    .form-header h2 { font-size: 18px; margin: 0; font-weight: 700; }
    .form-body { padding: 30px; display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
    .form-group { margin-bottom: 22px; position: relative; }
    .form-group label { display: block; font-size: 13px; color: #555; margin-bottom: 8px; font-weight: 600; }
    .form-control { width: 100%; padding: 10px 14px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; font-family: inherit; outline: none; box-sizing: border-box;}
    textarea.form-control { min-height: 80px; }
    .form-footer { padding: 15px 24px; background: #f9fafc; border-top: 1px solid #eee; display: flex; justify-content: flex-end; gap: 12px; }
    .btn-cancel { padding: 10px 20px; border: 1px solid #ccc; background: #fff; color: #555; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none;}
    .btn-save { padding: 10px 24px; border: none; background: #1976d2; color: #fff; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; }
    .left-col { border-right: 1px dashed #e0e0e0; padding-right: 30px; }
    
    .camera-btn { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 10px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; margin-top: 10px; transition: 0.2s; }
    .camera-btn:hover { background: #e2e8f0; }
    .camera-btn svg { width: 22px; height: 22px; fill: #475569; }
    
    .modal-backdrop { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.4); z-index: 9999; align-items: center; justify-content: center; }
    .modal-box { background: #fff; border-radius: 12px; width: 100%; max-width: 680px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.1); font-family: inherit; }
    .modal-hdr { padding: 16px 20px; border-bottom: 1px solid #edf2f7; display: flex; justify-content: space-between; align-items: center; }
    .modal-hdr h3 { margin: 0; font-size: 16px; font-weight: 700; color: #1a202c; }
    .modal-hdr .close-x { font-size: 20px; color: #a0aec0; cursor: pointer; border: none; background: transparent; }
    .modal-bdy { padding: 24px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .modal-ftr { padding: 14px 24px; background: #f7fafc; border-top: 1px solid #edf2f7; display: flex; justify-content: flex-end; gap: 12px; }
    .btn-red-action { background: #e5484d; color: #fff; border: none; padding: 10px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; }

    /* MOBILE FIX: collapse multi-column form grids to single column so fields
       and labels never get cut off / squeezed on phone-width screens. */
    @media screen and (max-width: 768px) {
        .form-body,.modal-bdy { grid-template-columns: 1fr !important; gap: 16px !important; }
        .left-col { border-right: none !important; padding-right: 0 !important; border-bottom: 1px dashed #e0e0e0; padding-bottom: 20px; margin-bottom: 10px; }
        .form-footer { flex-wrap: wrap; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="vy-header-container">
            <form action="" method="POST" enctype="multipart/form-data" class="form-card">
                <div class="form-header">
                    <h2><?php echo $is_edit ? 'Edit' : 'Payment-Out'; ?></h2>
                    <a href="payment_out_list.php" style="color:#888; text-decoration:none; font-size:24px;">&times;</a>
                </div>
                <div class="form-body">
                    <div class="left-col">
                        <div class="form-group">
                            <label>Search by Name/Phone *</label>
                            <select name="party_id" class="form-control" required onchange="handlePartyChange(this)">
                                <option value="">-- Select Party --</option>
                                <?php foreach($parties as $p): ?>
                                    <option value="<?php echo $p['id']; ?>" <?php echo (isset($payment_data['party_id']) && $payment_data['party_id'] == $p['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($p['party_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <!-- Live balance info box for selected party -->
                            <div id="partyBalanceInfo" style="font-size:12.5px;margin-top:8px;font-weight:700;display:none;"></div>
                        </div>
                        
                        <div class="form-group" style="margin-top: 30px;">
                            <label>Payment Type</label>
                            <select name="payment_type" id="paymentTypeSelect" class="form-control">
                                <option value="Cash" <?php echo (isset($payment_data['payment_type']) && $payment_data['payment_type'] === 'Cash') ? 'selected' : ''; ?>>Cash</option>
                                <option value="Cheque" <?php echo (isset($payment_data['payment_type']) && $payment_data['payment_type'] === 'Cheque') ? 'selected' : ''; ?>>Cheque</option>
                                <option value="Credit" <?php echo (isset($payment_data['payment_type']) && $payment_data['payment_type'] === 'Credit') ? 'selected' : ''; ?>>Credit</option>
                                <?php foreach ($customPaymentTypes as $pt): ?>
                                    <option value="<?php echo htmlspecialchars($pt); ?>" <?php echo (isset($payment_data['payment_type']) && $payment_data['payment_type'] === $pt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($pt); ?></option>
                                    <?php if (!empty($paymentTypesWithUpi[$pt])):
                                        $upiOptionValue = $pt . ' UPI: ' . $paymentTypesWithUpi[$pt]; ?>
                                    <option value="<?php echo htmlspecialchars($upiOptionValue); ?>" <?php echo (isset($payment_data['payment_type']) && $payment_data['payment_type'] === $upiOptionValue) ? 'selected' : ''; ?>><?php echo htmlspecialchars($upiOptionValue); ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" placeholder="Description"><?php echo htmlspecialchars($payment_data['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label>Attachment File</label>
                            <input type="file" name="attachment_file" id="cameraInput" accept="image/*" style="display: none;" onchange="updateFilePreview()">
                            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                                <div class="camera-btn" onclick="document.getElementById('cameraInput').click()">
                                    <svg viewBox="0 0 24 24"><path d="M4 4h3l2-2h6l2 2h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2m8 3a5 5 0 0 0-5 5 5 5 0 0 0 5 5 5 5 0 0 0 5-5 5 5 0 0 0-5-5m0 2a3 3 0 0 1 3 3 3 3 0 0 1-3 3 3 3 0 0 1-3-3 3 3 0 0 1 3-3Z"/></svg>
                                    <span id="fileStatus" style="font-size: 12px; margin-left: 8px; font-weight: 600; color: #475569;">
                                        <?php echo !empty($payment_data['image_path']) ? '✓ Image Attached' : 'Attach Photo'; ?>
                                    </span>
                                </div>
                                <!-- 🚀 Actual thumbnail preview, not just text — clickable to view
                                     full-size. Shows the already-saved attachment on page load if
                                     one exists; updateFilePreview() below swaps it to a live
                                     preview of a newly-picked file before upload. -->
                                <a id="attachmentPreviewLink"
                                   href="<?php echo !empty($payment_data['image_path']) ? htmlspecialchars($payment_data['image_path']) : '#'; ?>"
                                   target="_blank" rel="noopener"
                                   style="<?php echo !empty($payment_data['image_path']) ? '' : 'display:none;'; ?>">
                                    <img id="attachmentPreviewImg"
                                         src="<?php echo !empty($payment_data['image_path']) ? htmlspecialchars($payment_data['image_path']) : ''; ?>"
                                         alt="Attachment preview"
                                         style="width:56px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;">
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="right-col">
                        <div style="display: flex; gap: 15px;">
                            <div class="form-group" style="flex: 1;">
                                <label>Receipt No</label>
                                <input type="text" name="receipt_no" class="form-control" value="<?php echo htmlspecialchars($payment_data['receipt_no'] ?? $defaultReceiptNo); ?>">
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label>Date</label>
                                <input type="date" name="payment_date" class="form-control" value="<?php echo htmlspecialchars($payment_data['payment_date'] ?? date('Y-m-d')); ?>" required>
                            </div>
                        </div>
                        <div class="form-group" style="margin-top: 80px;">
                            <label style="font-size: 15px; color:#111;">Paid Amount *</label>
                            <input type="number" step="0.01" name="total_amount" id="totalAmtInput" class="form-control" placeholder="₹ 0.00" value="<?php echo htmlspecialchars($payment_data['total_amount'] ?? ''); ?>" required style="font-size: 18px; padding: 12px; font-weight:bold;">
                        </div>
                    </div>
                </div>
                <div class="form-footer">
                    <a href="payment_out_list.php" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-save"><?php echo $is_edit ? 'Update Changes' : 'Save Entry'; ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// 🚀 LIVE BALANCE JAVASCRIPT
const partiesData = <?php echo json_encode($parties); ?>;

function handlePartyChange(selectElement) {
    const partyId = selectElement.value;
    const balInfo = document.getElementById('partyBalanceInfo');
    const amtInput = document.getElementById('totalAmtInput');
    
    if (!partyId) {
        balInfo.style.display = 'none';
        return;
    }
    
    const party = partiesData.find(p => String(p.id) === String(partyId));
    if (party) {
        balInfo.style.display = 'block';
        const bal = parseFloat(party.net_balance);
        
        if (bal < -0.005) { 
            // They owe us / we need to pay them (Payable)
            const amtToPay = Math.abs(bal);
            balInfo.style.color = '#dc2626'; // Red
            balInfo.textContent = 'Current Balance (To Pay): ₹ ' + amtToPay.toLocaleString('en-IN', {minimumFractionDigits: 2});
            
            // Auto-fill amount if it's currently empty or 0
            if (!amtInput.value || parseFloat(amtInput.value) === 0) {
                amtInput.value = amtToPay.toFixed(2);
            }
        } else if (bal > 0.005) { 
            // They owe us money (Receivable)
            balInfo.style.color = '#16a34a'; // Green
            balInfo.textContent = 'Current Balance (To Receive): ₹ ' + bal.toLocaleString('en-IN', {minimumFractionDigits: 2});
        } else {
            balInfo.style.color = '#64748b'; // Gray
            balInfo.textContent = 'Current Balance: ₹ 0.00 (Settled)';
        }
    }
}

// Trigger on load for edit mode
document.addEventListener('DOMContentLoaded', () => {
    const select = document.querySelector('select[name="party_id"]');
    if (select.value) handlePartyChange(select);
});

function updateFilePreview() {
    const input = document.getElementById('cameraInput');
    if (input.files.length > 0) {
        const file = input.files[0];
        document.getElementById('fileStatus').textContent = "✓ " + file.name.substring(0, 15) + "...";

        // Show a live preview of the newly-picked file before it's uploaded.
        const previewUrl = URL.createObjectURL(file);
        const link = document.getElementById('attachmentPreviewLink');
        const img = document.getElementById('attachmentPreviewImg');
        img.src = previewUrl;
        link.href = previewUrl;
        link.style.display = '';
    }
}
</script>
</body>
</html>