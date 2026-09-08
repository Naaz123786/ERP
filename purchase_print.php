<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    header("Location: login.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$purchase_id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT pu.*, p.party_name, p.billing_address, p.gstin, p.phone_number
    FROM purchases pu
    LEFT JOIN parties p ON p.id = pu.party_id
    WHERE pu.id = ? AND pu.company_id = ?
");
$stmt->execute([$purchase_id, $company_id]);
$bill = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$bill) { die("Purchase bill not found."); }

$stmt = $pdo->prepare("SELECT * FROM purchase_items WHERE purchase_id = ?");
$stmt->execute([$purchase_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 🚀 Full company detail set — same fields Sale Invoice's header uses
// (logo, business type, address, contact, GSTIN/PAN) — Purchase Bill
// previously only fetched logo_path/signatory_name/gstin/state, which is
// why its header looked stripped-down compared to the invoice.
$emailColumnExists = false;
try {
    $emailColumnExists = (bool)$pdo->query("SHOW COLUMNS FROM companies LIKE 'email'")->fetch();
} catch (Exception $e) {
    $emailColumnExists = false;
}
$panColumnExists = false;
try {
    $panColumnExists = (bool)$pdo->query("SHOW COLUMNS FROM companies LIKE 'pan'")->fetch();
} catch (Exception $e) {
    $panColumnExists = false;
}
$selectCompanyColumns = "company_name, business_type, logo_path, signatory_name, state, gstin, address, phone_number";
if ($emailColumnExists) { $selectCompanyColumns .= ", email"; }
if ($panColumnExists) { $selectCompanyColumns .= ", pan"; }

$stmt = $pdo->prepare("SELECT $selectCompanyColumns FROM companies WHERE id = ?");
$stmt->execute([$company_id]);
$compDetails = $stmt->fetch(PDO::FETCH_ASSOC);

$companyName = $_SESSION['company_name'] ?? ($compDetails['company_name'] ?? 'Successworks');
$businessType = $compDetails['business_type'] ?? '';
$logoPath = (!empty($compDetails['logo_path']) && file_exists($compDetails['logo_path'])) ? $compDetails['logo_path'] : null;
$signatoryName = $compDetails['signatory_name'] ?? '';

// 🚀 HSN + CGST/SGST/IGST breakdown now comes from the shared tax-calc.php
// file — same logic every print page uses, instead of a copy hand-
// maintained here (supplier's GSTIN vs our own company GSTIN decides
// IGST vs CGST/SGST).
require_once 'tax-calc.php';
$taxResult = calculateDocumentTax(
    $items,
    $compDetails['gstin'] ?? '',
    $bill['gstin'] ?? '',
    $compDetails['state'] ?? '',
    $bill['state_of_supply'] ?? ''
);
$items = $taxResult['items'];
$total_cgst = $taxResult['total_cgst'];
$total_sgst = $taxResult['total_sgst'];
$total_igst = $taxResult['total_igst'];
$has_cgst = $taxResult['has_cgst'];
$has_igst = $taxResult['has_igst'];

// 🚀 Bank Details + Scan & Pay QR — same primary payment account as invoice_print.php
$primaryAccount = null;
$stmt = $pdo->prepare("SELECT type_name, account_holder_name, account_number, ifsc_code, upi_id
                        FROM payment_types
                        WHERE company_id = ? AND is_primary = 1
                        LIMIT 1");
$stmt->execute([$company_id]);
$primaryAccount = $stmt->fetch(PDO::FETCH_ASSOC);

$qrAccount = ($primaryAccount && !empty($primaryAccount['upi_id'])) ? $primaryAccount : null;
$bankDetailsAccount = ($primaryAccount && !empty($primaryAccount['account_number'])) ? $primaryAccount : null;

$qrFallbackUrl = null;
if ($qrAccount) {
    $upiPayUri = 'upi://pay?pa=' . rawurlencode($qrAccount['upi_id'])
               . '&pn=' . rawurlencode($qrAccount['account_holder_name'] ?: $companyName)
               . '&cu=INR'
               . '&tn=' . rawurlencode('Purchase Bill ' . ($bill['bill_number'] ?? $purchase_id));
    $qrFallbackUrl = "https://quickchart.io/qr?size=150&margin=0&text=" . urlencode($upiPayUri);
}

$balanceDue = (float)$bill['total_amount'] - (float)$bill['paid_amount'];

function fmt($n) { return number_format((float)$n, 2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Purchase Bill <?php echo htmlspecialchars($bill['bill_number'] ?: ('#' . $bill['id'])); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
    body {
        font-family: 'Inter', -apple-system, sans-serif;
        background: #f8fafc;
        padding: 40px 20px;
        color: #1e293b;
        margin: 0;
    }
    .print-btn {
        text-align: center;
        margin-bottom: 24px;
    }
    .print-btn button {
        background: #0f172a;
        color: #fff;
        border: none;
        padding: 12px 28px;
        border-radius: 8px;
        font-weight: 700;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .print-btn button:hover {
        background: #1e293b;
        transform: translateY(-1px);
    }
    .inv-box {
        max-width: 800px;
        margin: 0 auto;
        background: #fff;
        border-radius: 16px;
        padding: 48px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, .02);
        border: 1px solid #e2e8f0;
    }
    .header-top { display:flex; justify-content:space-between; align-items:center; font-size:12px; color:#1e293b; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #cbd5e1; }
    .header-top-left, .header-top-right { width:33%; }
    .header-top-center { width:34%; text-align:center; font-weight:800; letter-spacing:1px; }
    .header-block { display:flex; gap:20px; margin-bottom:18px; align-items:flex-start; }
    .header-logo { width:110px; }
    .logo-box { width:110px; height:90px; border:1px solid #cbd5e1; display:flex; align-items:center; justify-content:center; background:#f8fafc; padding:10px; border-radius:6px; overflow:hidden; }
    .logo-box img { width:100%; height:100%; object-fit:contain; }
    .logo-placeholder { color:#94a3b8; font-size:11px; font-weight:600; }
    .header-company { flex:1; text-align:center; padding-top:4px; }
    .header-company-center { display:flex; flex-direction:column; justify-content:center; height:100%; }
    .company-title { font-size:24px; font-weight:900; color:#0f172a; text-transform:uppercase; letter-spacing:0.5px; }
    .company-sub { font-size:12px; color:#64748b; font-weight:700; margin-top:4px; letter-spacing:0.5px; }
    .company-address, .company-contact, .company-gstin { font-size:12px; color:#475569; margin-top:6px; }
    .company-contact { font-weight:600; }
    .company-gstin { letter-spacing:0.2px; }
    .header-meta { width:170px; }
    .meta-box { border:1px solid #cbd5e1; padding:8px 10px; border-radius:6px; background:#fff; font-size:12px; color:#0f172a; }
    .info-row { display:flex; gap:18px; margin-top:10px; margin-bottom:24px; }
    .info-box { flex:1; border:1px solid #cbd5e1; background:#fff; padding:12px; border-radius:8px; }
    .info-title { font-weight:800; font-size:13px; margin-bottom:10px; color:#0f172a; }
    .info-grid { font-size:12px; color:#475569; display:grid; grid-template-columns:1fr 1fr; gap:8px 18px; }
    .info-grid div { line-height:1.5; }
    .inv-title-section {
        margin-bottom: 36px;
    }
    .inv-title-section h1 {
        font-size: 40px;
        font-weight: 900;
        color: #0f172a;
        margin: 0 0 6px 0;
        text-transform: uppercase;
        letter-spacing: -1.5px;
    }
    .inv-date-label {
        font-size: 13.5px;
        color: #475569;
        font-weight: 600;
    }
    .parties-section {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        margin-bottom: 40px;
        padding-bottom: 32px;
        border-bottom: 1px solid #e2e8f0;
    }
    .party-col {
        font-size: 13px;
        line-height: 1.6;
    }
    .party-col:last-child {
        text-align: right;
    }
    .party-title {
        font-size: 11px;
        font-weight: 800;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 12px;
        display: block;
    }
    .party-name {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 8px;
    }
    .party-details {
        color: #475569;
    }
    .party-detail-item {
        margin-bottom: 2px;
    }
    table.inv-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 36px;
    }
    table.inv-table th {
        background: #f8fafc;
        color: #475569;
        padding: 12px 14px;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e2e8f0;
    }
    table.inv-table td {
        padding: 14px 14px;
        border-bottom: 1px solid #e2e8f0;
        font-size: 13.5px;
        color: #334155;
    }
    table.inv-table tr:last-child td {
        border-bottom: 2px solid #cbd5e1;
    }
    .table-wrapper { width: 100%; overflow-x: auto; }
    .payment-info-row { display: flex; flex-direction: row; gap: 12px; align-items: stretch; margin-bottom: 12px; width: 100%; }
    .pay-qr-block, .bank-details-block { flex: 1; width: 50%; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; display: flex; flex-direction: column; justify-content: center; }
    .pay-qr-block { flex-direction: row; align-items: center; gap: 10px; }
    .pay-qr-code { width: 60px; height: 60px; flex-shrink: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; display: flex; align-items: center; justify-content: center; overflow: hidden; }
    .pay-qr-code img { width: 100%; height: 100%; object-fit: contain; }
    .pay-qr-text { min-width: 0; }
    .pay-qr-title { font-size: 11px; font-weight: 700; color: #0f172a; margin-bottom: 2px; }
    .pay-qr-sub { font-size: 9px; color: #64748b; word-break: break-all; line-height: 1.2; }
    .bank-details-block { font-size: 10px; color: #475569; }
    .bank-details-title { font-size: 11px; font-weight: 700; color: #0f172a; margin-bottom: 4px; }
    .bank-details-row { line-height: 1.4; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .bank-details-row span { color: #94a3b8; font-weight: 600; margin-right: 2px; }
    .bottom-section {
        display: grid;
        grid-template-columns: 1.1fr 0.9fr;
        gap: 50px;
        align-items: start;
    }
    .note-container {
        background: #f8fafc;
        padding: 18px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        font-size: 13px;
        color: #475569;
        line-height: 1.5;
    }
    .note-heading {
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 6px;
        display: block;
    }
    .note-desc {
        margin: 0;
        line-height: 1.4;
    }
    .summary-box {
        width: 100%;
    }
    .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 6px 0;
        font-size: 13.5px;
        color: #475569;
    }
    .summary-value {
        font-weight: 600;
        color: #0f172a;
    }
    .summary-total {
        font-size: 18px;
        font-weight: 900;
        color: #0f172a;
        border-top: 1px solid #e2e8f0;
        border-bottom: 2px double #cbd5e1;
        padding: 12px 0;
        margin: 8px 0;
        display: flex;
        justify-content: space-between;
    }
    .summary-total .summary-value {
        font-weight: 900;
    }
    .summary-balance {
        color: #ef4444;
        font-weight: 700;
    }
    .summary-balance .summary-value {
        color: #ef4444;
        font-weight: 700;
    }
    .sig-area {
        display: flex;
        justify-content: flex-end;
        margin-top: 48px;
        padding-top: 20px;
    }
    .sig-container {
        text-align: center;
        width: 240px;
    }
    .sig-label-for {
        font-size: 11px;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 24px;
    }
    .sig-name {
        font-family: 'Brush Script MT', 'Segoe Script', cursive;
        font-size: 24px;
        color: #0f172a;
        min-height: 32px;
    }
    .sig-bar {
        border-top: 2px solid #e2e8f0;
        padding-top: 6px;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
    }
    .footer-note {
        text-align: center;
        font-size: 11px;
        color: #94a3b8;
        margin-top: 56px;
        border-top: 1px solid #f1f5f9;
        padding-top: 16px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    @media print {
        body {
            background: #fff;
            padding: 0;
            color: #000;
        }
        .inv-box {
            box-shadow: none;
            padding: 0;
            border-radius: 0;
            max-width: 100%;
            border: none;
        }
        .print-btn {
            display: none;
        }
    }
</style>
</head>
<body>
<div class="print-btn"><button onclick="goBackFromPrint()" style="background:#64748b;">⬅ Back</button> <button onclick="window.print()">🖨 Print Purchase Bill</button></div>
<script>
function goBackFromPrint() {
    // Opened via target="_blank" from the list/action menu — no real
    // browser history exists, so close this tab. Fall back to
    // history.back() if the browser blocks the close.
    window.close();
    setTimeout(function() {
        if (!document.hidden) { history.back(); }
    }, 300);
}
</script>
<div class="inv-box">
    <div class="header-top">
        <div class="header-top-left">Page No. 1 of 1</div>
        <div class="header-top-center">PURCHASE BILL</div>
        <div class="header-top-right"></div>
    </div>

    <div class="header-block">
        <div class="header-logo">
            <?php if ($logoPath): ?>
                <div class="logo-box">
                    <img src="<?php echo htmlspecialchars($logoPath); ?>" alt="Company Logo" crossorigin="anonymous">
                </div>
            <?php else: ?>
                <div class="logo-box logo-placeholder">Add Logo</div>
            <?php endif; ?>
        </div>

        <div class="header-company header-company-center">
            <div class="company-title"><?php echo htmlspecialchars($companyName); ?></div>
            <?php if (!empty($businessType)): ?><div class="company-sub"><?php echo htmlspecialchars($businessType); ?></div><?php endif; ?>
            <?php if (!empty($compDetails['address'])): ?><div class="company-address"><?php echo nl2br(htmlspecialchars($compDetails['address'])); ?></div><?php endif; ?>
            <?php if (!empty($compDetails['phone_number']) || !empty($compDetails['email'])): ?>
                <div class="company-contact">
                    <?php if (!empty($compDetails['phone_number'])): ?>Mobile: <?php echo htmlspecialchars($compDetails['phone_number']); ?><?php endif; ?>
                    <?php if (!empty($compDetails['phone_number']) && !empty($compDetails['email'])): ?> | <?php endif; ?>
                    <?php if (!empty($compDetails['email'])): ?>Email: <?php echo htmlspecialchars($compDetails['email']); ?><?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($compDetails['gstin']) || !empty($compDetails['pan'])): ?>
                <div class="company-gstin">
                    <?php if (!empty($compDetails['gstin'])): ?>GSTIN - <?php echo htmlspecialchars($compDetails['gstin']); ?><?php endif; ?>
                    <?php if (!empty($compDetails['gstin']) && !empty($compDetails['pan'])): ?> | <?php endif; ?>
                    <?php if (!empty($compDetails['pan'])): ?>PAN - <?php echo htmlspecialchars($compDetails['pan']); ?><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="header-meta">
            <div class="meta-box">
                <div><strong>Bill Number :</strong> <?php echo htmlspecialchars($bill['bill_number'] ?: ('#' . $bill['id'])); ?></div>
                <div><strong>Date :</strong> <?php echo date('d-m-Y', strtotime($bill['bill_date'])); ?></div>
            </div>
        </div>
    </div>

    <div class="info-row">
        <div class="info-box">
            <div class="info-title">Purchase Bill Details</div>
            <div class="info-grid">
                <div><strong>Bill Number :</strong> <?php echo htmlspecialchars($bill['bill_number'] ?: ('#' . $bill['id'])); ?></div>
                <div><strong>Bill Date :</strong> <?php echo date('d-m-Y', strtotime($bill['bill_date'])); ?></div>
                <div><strong>Payment Type :</strong> <?php echo htmlspecialchars($bill['payment_type'] ?? ''); ?></div>
                <div><strong>State of Supply :</strong> <?php echo htmlspecialchars($bill['state_of_supply'] ?? ''); ?></div>
            </div>
        </div>
    </div>

    <!-- Parties Grid -->
    <div class="parties-section">
        <div class="party-col">
            <span class="party-title">Supplier (From)</span>
            <div class="party-name"><?php echo htmlspecialchars($bill['party_name'] ?? '—'); ?></div>
            <div class="party-details">
                <?php if (!empty($bill['billing_address'])): ?>
                    <div class="party-detail-item"><?php echo nl2br(htmlspecialchars($bill['billing_address'])); ?></div>
                <?php endif; ?>
                <div class="party-detail-item">Phone: <?php echo htmlspecialchars($bill['phone_number'] ?: '—'); ?></div>
                <?php if (!empty($bill['gstin'])): ?>
                    <div class="party-detail-item">GSTIN: <?php echo htmlspecialchars($bill['gstin']); ?></div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="party-col">
            <span class="party-title">Billed To (Buyer)</span>
            <div class="party-name"><?php echo htmlspecialchars($companyName); ?></div>
            <div class="party-details">
                <?php if (!empty($compDetails['address'])): ?>
                    <div class="party-detail-item"><?php echo nl2br(htmlspecialchars($compDetails['address'])); ?></div>
                <?php endif; ?>
                <?php if (!empty($compDetails['phone_number'])): ?>
                    <div class="party-detail-item">Phone: <?php echo htmlspecialchars($compDetails['phone_number']); ?></div>
                <?php endif; ?>
                <?php if (!empty($compDetails['gstin'])): ?>
                    <div class="party-detail-item">GSTIN: <?php echo htmlspecialchars($compDetails['gstin']); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <div class="table-wrapper">
        <table class="inv-table">
            <thead>
                <tr>
                    <th style="width: 4%; text-align: center;">#</th>
                    <th style="width: <?php echo ($has_cgst && $has_igst) ? '22%' : '30%'; ?>; text-align: left;">Item</th>
                    <th style="width: 8%; text-align: center;">HSN</th>
                    <th style="width: 11%; text-align: right;">Quantity</th>
                    <th style="width: 10%; text-align: right;">Price</th>
                    <th style="width: 7%; text-align: right;">Disc</th>
                    <th style="width: 8%; text-align: right;">CGST</th>
                    <th style="width: 8%; text-align: right;">SGST</th>
                    <th style="width: 8%; text-align: right;">IGST</th>
                    <th style="width: 10%; text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $it): ?>
                <tr>
                    <td style="text-align: center; color: #94a3b8; font-weight: 500;"><?php echo $i+1; ?></td>
                    <td style="font-weight: 700; color: #0f172a;"><?php echo htmlspecialchars($it['item_name']); ?></td>
                    <td style="text-align: center; color: #475569; font-size: 11px;"><?php echo !empty($it['hsn_code']) ? htmlspecialchars($it['hsn_code']) : '—'; ?></td>
                    <td style="text-align: right; font-weight: 600;"><?php echo fmt($it['qty']) . ' <span style="font-size:9px; color:#64748b; font-weight:normal;">' . htmlspecialchars($it['unit']) . '</span>'; ?></td>
                    <td style="text-align: right;">₹<?php echo fmt($it['price_per_unit']); ?></td>
                    <td style="text-align: right; color: #64748b;"><?php echo $it['calc_disc_amt'] > 0 ? ('₹' . fmt($it['calc_disc_amt'])) : '—'; ?></td>

                    <td style="text-align: right; color: #475569;">
                        <?php if (!empty($it['cgst_amt']) && $it['cgst_amt'] > 0): ?>
                            <div style="font-size:9px; color:#94a3b8; font-weight:700; margin-bottom:2px;"><?php echo fmt($it['cgst_pct']); ?>%</div>
                            <div>₹<?php echo fmt($it['cgst_amt']); ?></div>
                        <?php else: ?><span style="color: #cbd5e1;">—</span><?php endif; ?>
                    </td>
                    <td style="text-align: right; color: #475569;">
                        <?php if (!empty($it['sgst_amt']) && $it['sgst_amt'] > 0): ?>
                            <div style="font-size:9px; color:#94a3b8; font-weight:700; margin-bottom:2px;"><?php echo fmt($it['sgst_pct']); ?>%</div>
                            <div>₹<?php echo fmt($it['sgst_amt']); ?></div>
                        <?php else: ?><span style="color: #cbd5e1;">—</span><?php endif; ?>
                    </td>
                    <td style="text-align: right; color: #475569;">
                        <?php if (!empty($it['igst_amt']) && $it['igst_amt'] > 0): ?>
                            <div style="font-size:9px; color:#94a3b8; font-weight:700; margin-bottom:2px;"><?php echo fmt($it['igst_pct']); ?>%</div>
                            <div>₹<?php echo fmt($it['igst_amt']); ?></div>
                        <?php else: ?><span style="color: #cbd5e1;">—</span><?php endif; ?>
                    </td>

                    <td style="text-align: right; font-weight: 700; color: #0f172a;">₹<?php echo fmt($it['calc_row_amt']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Bottom Section -->
    <div class="bottom-section">
        <div class="bottom-left">
            <div class="payment-info-row">
                <?php if ($qrFallbackUrl): ?>
                    <div class="pay-qr-block">
                        <div class="pay-qr-code">
                            <img src="<?php echo htmlspecialchars($qrFallbackUrl); ?>" alt="UPI QR" crossorigin="anonymous">
                        </div>
                        <div class="pay-qr-text">
                            <div class="pay-qr-title">Scan &amp; Pay</div>
                            <div class="pay-qr-sub"><?php echo htmlspecialchars($qrAccount['upi_id']); ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($bankDetailsAccount): ?>
                    <div class="bank-details-block">
                        <div class="bank-details-title">Bank Details</div>
                        <?php if (!empty($bankDetailsAccount['account_holder_name'])): ?>
                            <div class="bank-details-row"><span>Name:</span> <?php echo htmlspecialchars($bankDetailsAccount['account_holder_name']); ?></div>
                        <?php endif; ?>
                        <div class="bank-details-row"><span>A/C No:</span> <?php echo htmlspecialchars($bankDetailsAccount['account_number']); ?></div>
                        <?php if (!empty($bankDetailsAccount['ifsc_code'])): ?>
                            <div class="bank-details-row"><span>IFSC:</span> <?php echo htmlspecialchars($bankDetailsAccount['ifsc_code']); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($bill['description'])): ?>
                <div class="note-container">
                    <span class="note-heading">Note:</span>
                    <p class="note-desc"><?php echo nl2br(htmlspecialchars($bill['description'])); ?></p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="bottom-right">
            <div class="summary-box">
                <?php if ((float)$total_igst > 0): ?>
                    <div class="summary-row">
                        <span class="summary-label">Total IGST:</span>
                        <span class="summary-value">+ ₹<?php echo fmt($total_igst); ?></span>
                    </div>
                <?php endif; ?>
                <?php if ((float)$total_cgst > 0): ?>
                    <div class="summary-row">
                        <span class="summary-label">Total CGST:</span>
                        <span class="summary-value">+ ₹<?php echo fmt($total_cgst); ?></span>
                    </div>
                <?php endif; ?>
                <?php if ((float)$total_sgst > 0): ?>
                    <div class="summary-row">
                        <span class="summary-label">Total SGST:</span>
                        <span class="summary-value">+ ₹<?php echo fmt($total_sgst); ?></span>
                    </div>
                <?php endif; ?>
                <?php if ((float)$bill['discount_total'] > 0): ?>
                    <div class="summary-row">
                        <span class="summary-label">Discount:</span>
                        <span class="summary-value">₹<?php echo fmt($bill['discount_total']); ?></span>
                    </div>
                <?php endif; ?>
                <?php if ((float)$bill['round_off'] != 0): ?>
                    <div class="summary-row">
                        <span class="summary-label">Round Off:</span>
                        <span class="summary-value">₹<?php echo fmt($bill['round_off']); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="summary-row summary-total">
                    <span class="summary-label">Total:</span>
                    <span class="summary-value">₹<?php echo fmt($bill['total_amount']); ?></span>
                </div>
                
                <div class="summary-row">
                    <span class="summary-label">Paid:</span>
                    <span class="summary-value">₹<?php echo fmt($bill['paid_amount']); ?></span>
                </div>
                
                <?php if ($balanceDue > 0): ?>
                    <div class="summary-row summary-balance">
                        <span class="summary-label">Balance Due:</span>
                        <span class="summary-value">₹<?php echo fmt($balanceDue); ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Signatory Section -->
    <div class="sig-area">
        <div class="sig-container">
            <div class="sig-label-for">For <?php echo htmlspecialchars($companyName); ?></div>
            <div class="sig-name"><?php echo !empty($signatoryName) ? htmlspecialchars($signatoryName) : ''; ?></div>
            <div class="sig-bar">Authorized Signatory</div>
        </div>
    </div>

    <!-- Footer Note -->
    <div class="footer-note">Purchase bill record · <?php echo htmlspecialchars($companyName); ?></div>
</div>
<?php include 'esc_shortcut.php'; ?>
</body>
</html>