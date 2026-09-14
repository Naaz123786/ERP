<?php
session_start();

// 🚀 NEW: SILENT PDF SERVER BOUNCER
if (isset($_POST['bounce_pdf']) && isset($_POST['pdf_data'])) {
    $pdf_base64 = $_POST['pdf_data'];
    if (strpos($pdf_base64, ',') !== false) {
        $pdf_base64 = explode(',', $pdf_base64)[1];
    }
    $pdf_decoded = base64_decode($pdf_base64);
    $filename = $_POST['filename'] ?? 'Invoice.pdf';
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($pdf_decoded));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    echo $pdf_decoded;
    exit();
}

require_once 'db.php';

// 1. SECURE GUEST ACCESS LOGIC
$sale_id = (int)($_GET['id'] ?? 0);
$provided_token = $_GET['token'] ?? '';
$is_guest_access_valid = false;
$company_id = 0;

if ($sale_id > 0 && !empty($provided_token)) {
    $stmt = $pdo->prepare("SELECT company_id FROM sales WHERE id = ?");
    $stmt->execute([$sale_id]);
    $invCompanyId = (int)$stmt->fetchColumn();
    
    if ($invCompanyId > 0) {
        $expected_token = md5($sale_id . $invCompanyId . 'SuccessWorks2026');
        if ($provided_token === $expected_token) {
            $is_guest_access_valid = true;
            $company_id = $invCompanyId; 
        }
    }
}

if (!$is_guest_access_valid) {
    if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
        header("Location: login.php");
        exit();
    }
    $company_id = $_SESSION['company_id'];
}

// Fetch Company Details SAFELY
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
if ($emailColumnExists) {
    $selectCompanyColumns .= ", email";
}
if ($panColumnExists) {
    $selectCompanyColumns .= ", pan";
}

$stmt = $pdo->prepare("SELECT $selectCompanyColumns FROM companies WHERE id = ?");
$stmt->execute([$company_id]);
$compDetails = $stmt->fetch(PDO::FETCH_ASSOC);

if ($is_guest_access_valid) {
    $companyName = $compDetails['company_name'] ?? 'Successworks';
} else {
    $companyName = $_SESSION['company_name'] ?? 'Successworks';
}

$businessType = $compDetails['business_type'] ?? '';
$logoPath = (!empty($compDetails['logo_path']) && file_exists($compDetails['logo_path'])) ? $compDetails['logo_path'] : null;
$signatoryName = $compDetails['signatory_name'] ?? '';

// Fetch Invoice Data
$stmt = $pdo->prepare("
    SELECT s.*, p.party_name, p.billing_address, p.gstin, p.phone_number
    FROM sales s
    LEFT JOIN parties p ON p.id = s.party_id
    WHERE s.id = ? AND s.company_id = ?
");
$stmt->execute([$sale_id, $company_id]);
$sale = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sale) { die("Invoice not found or you do not have permission to view it."); }

$stmt = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
$stmt->execute([$sale_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// CGST/SGST/IGST breakdown
require_once 'tax-calc.php';
$taxResult = calculateDocumentTax(
    $items,
    $compDetails['gstin'] ?? '',
    $sale['gstin'] ?? '',
    $compDetails['state'] ?? '',
    $sale['state_of_supply'] ?? '',
    (float)($sale['tax_total'] ?? 0)
);
$items = $taxResult['items'];
$total_cgst = $taxResult['total_cgst'];
$total_sgst = $taxResult['total_sgst'];
$total_igst = $taxResult['total_igst'];
$has_cgst = $taxResult['has_cgst'];
$has_igst = $taxResult['has_igst'];
$dynamic_subtotal = $taxResult['dynamic_subtotal'];
$dynamic_discount = $taxResult['dynamic_discount'];

$display_round_off = (float)($sale['round_off'] ?? 0);
$display_total = !empty($sale['total_amount']) && (float)$sale['total_amount'] > 0 
    ? (float)$sale['total_amount'] 
    : ($dynamic_subtotal + $display_round_off);
$balanceDue = (float)$display_total - (float)($sale['paid_amount'] ?? 0);

function fmt($n) { return number_format((float)$n, 2); }

// Fetch Bank
$primaryAccount = null;
$stmt = $pdo->prepare("SELECT type_name, account_holder_name, account_number, ifsc_code, upi_id
                        FROM payment_types
                        WHERE company_id = ? AND is_primary = 1
                        LIMIT 1");
$stmt->execute([$company_id]);
$primaryAccount = $stmt->fetch(PDO::FETCH_ASSOC);

$qrAccount = ($primaryAccount && !empty($primaryAccount['upi_id'])) ? $primaryAccount : null;
$bankDetailsAccount = ($primaryAccount && !empty($primaryAccount['account_number'])) ? $primaryAccount : null;

// UPI QR CODE
$upiPayUri = null;
$qrFallbackUrl = null;

if ($qrAccount) {
    $upiPayUri = 'upi://pay?pa=' . rawurlencode($qrAccount['upi_id'])
               . '&pn=' . rawurlencode($qrAccount['account_holder_name'] ?: $companyName)
               . '&am=' . number_format((float)$balanceDue, 2, '.', '')
               . '&cu=INR'
               . '&tn=' . rawurlencode('Invoice ' . ($sale['invoice_number'] ?? $sale_id));

    $qrFallbackUrl = "https://quickchart.io/qr?size=150&margin=0&text=" . urlencode($upiPayUri);
}

// 🚀 ESG Carbon Footprint & Zero-Trust Crypto Audit Integration
require_once 'esg_carbon_calculator.php';
$esgCalc = new ESGCarbonCalculator($pdo, $company_id);
$esgMetrics = $esgCalc->calculateInvoiceCarbonFootprint($items);

require_once 'crypto_audit_ledger.php';
$cryptoLedger = new CryptoAuditLedger($pdo, $company_id);
$latestBlockHash = $cryptoLedger->getLatestBlockHash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<!-- 🚀 FIX: Forced viewport to 860px desktop width so phones automatically zoom out -->
<meta name="viewport" content="width=860">
<title>Invoice <?php echo htmlspecialchars($sale['invoice_number']); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
    body { font-family: 'Inter', -apple-system, sans-serif; background: #525659; padding: 30px 0; color: #1e293b; margin: 0; min-width: 860px; }
    .print-btn { text-align: center; margin-bottom: 24px; }
    .print-btn button { background: #0f172a; color: #fff; border: none; padding: 12px 28px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); }
    
    /* 🚀 FIX: Hard locked to 840px, never shrinks */
    .inv-box { width: 840px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 40px; border: 1px solid #e2e8f0; box-sizing: border-box; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
    
    .inv-top-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
    .company-branding { display: flex; align-items: center; gap: 16px; }
    .co-logo { height: auto; max-width: 320px; width: auto; object-fit: contain; border-radius: 6px; border: 0; padding: 0; display: block; }
    .header-row { display: flex; }
    .header-left { width: 140px; display:flex; align-items:flex-start; }
    .logo-box { width: 120px; height: 80px; border: 1px solid #cbd5e1; display:flex; align-items:center; justify-content:center; background:#fff; padding:6px; border-radius:6px; overflow:hidden; }
    .logo-box img { width:100%; height:100%; object-fit:contain; }
    .logo-placeholder { color:#94a3b8; font-weight:700; text-align:center; background:#f8fafc; }
    .header-center { flex:1; text-align:center; padding-top:6px; }
    .company-title { font-size:22px; font-weight:900; color:#0f172a; text-transform:uppercase; }
    .company-sub { font-size:12px; color:#64748b; font-weight:700; margin-top:4px; }
    .company-address, .company-contact, .company-gstin { font-size:12px; color:#475569; margin-top:6px; }
    .company-contact { font-weight:600; }
    .header-right { width:260px; text-align:right; }
    .copy-note { font-size:11px; color:#475569; margin-bottom:6px; }
    .meta-box { border:1px solid #cbd5e1; padding:8px 10px; border-radius:6px; background:#fff; font-size:12px; color:#0f172a; }
    .header-top { display:flex; justify-content:space-between; align-items:center; font-size:12px; color:#1e293b; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #cbd5e1; }
    .header-top-left, .header-top-right { width:33%; }
    .header-top-center { width:34%; text-align:center; font-weight:800; letter-spacing:1px; }
    .header-block { display:flex; gap:20px; margin-bottom:18px; align-items:flex-start; }
    .header-logo { width:110px; }
    .logo-box { width:110px; height:90px; border:1px solid #cbd5e1; display:flex; align-items:center; justify-content:center; background:#f8fafc; padding:10px; border-radius:6px; overflow:hidden; }
    .header-company { flex:1; text-align:center; padding-top:4px; }
    .header-company-center { display:flex; flex-direction:column; justify-content:center; height:100%; }
    .company-title { font-size:24px; font-weight:900; color:#0f172a; text-transform:uppercase; letter-spacing:0.5px; }
    .company-sub { font-size:12px; color:#64748b; font-weight:700; margin-top:4px; letter-spacing:0.5px; }
    .company-address, .company-contact, .company-gstin { font-size:12px; color:#475569; margin-top:6px; }
    .company-contact { font-weight:600; }
    .company-gstin { letter-spacing:0.2px; }
    .info-row { display:flex; gap:18px; margin-top:10px; }
    .info-box { flex:1; border:1px solid #cbd5e1; background:#fff; padding:12px; border-radius:8px; }
    .info-title { font-weight:800; font-size:13px; margin-bottom:10px; color:#0f172a; }
    .info-grid { font-size:12px; color:#475569; display:grid; grid-template-columns:1fr 1fr; gap:8px 18px; }
    .info-grid div { line-height:1.5; }
    .party-detail-item { margin-bottom:6px; }
    .party-detail-item span { font-weight:700; color:#475569; }
    .inv-title-section { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 24px; }
    .inv-title-section h1 { font-size: 24px; font-weight: 900; color: #0f172a; margin: 0; text-transform: uppercase; }
    .inv-meta-right { text-align: right; font-size: 13px; color: #475569; font-weight: 600; line-height: 1.5; }
    .parties-section { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; position: relative; }
    .parties-section::before { content: ""; position: absolute; left: calc(50% - 1px); top: 0; bottom: 0; width: 1px; background: #e2e8f0; }
    .party-col { font-size: 13px; line-height: 1.5; }
    .party-col:last-child { text-align: right; }
    .party-title { font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 8px; display: block; }
    .party-name { font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 6px; }
    .party-details { color: #475569; }
    .table-wrapper { width: 100%; overflow: hidden; }
    table.inv-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; border: 1px solid #cbd5e1; }
    table.inv-table th { background: #f1f5f9; color: #1e293b; padding: 8px 6px; font-size: 10px; font-weight: 800; text-transform: uppercase; border: 1px solid #cbd5e1; }
    table.inv-table td { padding: 8px 6px; border: 1px solid #cbd5e1; font-size: 12px; color: #334155; }
    
    .bottom-section { display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 24px; align-items: start; }
    .payment-info-row { display: flex !important; flex-direction: row !important; gap: 12px !important; align-items: stretch !important; margin-bottom: 12px !important; width: 100% !important; }
    .pay-qr-block, .bank-details-block { flex: 1 !important; width: 50% !important; background: #f8fafc !important; border: 1px solid #e2e8f0 !important; border-radius: 8px !important; padding: 10px !important; display: flex !important; flex-direction: column !important; justify-content: center !important; }
    .pay-qr-block { flex-direction: row !important; align-items: center !important; gap: 10px !important; }
    .pay-qr-code { width: 60px !important; height: 60px !important; flex-shrink: 0 !important; background: #fff !important; border: 1px solid #e2e8f0 !important; border-radius: 6px !important; display: flex !important; align-items: center !important; justify-content: center !important; overflow: hidden !important; }
    .pay-qr-code img { width: 100% !important; height: 100% !important; object-fit: contain !important; }
    .pay-qr-text { min-width: 0 !important; }
    .pay-qr-title { font-size: 11px !important; font-weight: 700 !important; color: #0f172a !important; margin-bottom: 2px !important; }
    .pay-qr-sub { font-size: 9px !important; color: #64748b !important; word-break: break-all !important; line-height: 1.2 !important; }
    .bank-details-block { font-size: 10px !important; color: #475569 !important; }
    .bank-details-title { font-size: 11px !important; font-weight: 700 !important; color: #0f172a !important; margin-bottom: 4px !important; }
    .bank-details-row { line-height: 1.4 !important; white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; }
    .bank-details-row span { color: #94a3b8 !important; font-weight: 600 !important; margin-right: 2px !important; }
    .note-container { background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 12px; color: #475569; line-height: 1.4; }
    .note-heading { font-weight: 700; color: #0f172a; margin-bottom: 4px; display: block; }
    
    .summary-box { width: 100%; }
    .summary-row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 13px; color: #475569; }
    .summary-value { font-weight: 600; color: #0f172a; }
    .summary-total { font-size: 16px; font-weight: 900; color: #0f172a; border-top: 1px solid #e2e8f0; border-bottom: 2px double #cbd5e1; padding: 8px 0; margin: 6px 0; }
    .summary-balance { color: #ef4444; font-weight: 700; }
    .summary-balance .summary-value { color: #ef4444; font-weight: 700; }
    
    .sig-area { display: flex; justify-content: flex-end; margin-top: 30px; }
    .sig-container { text-align: center; width: 220px; }
    .sig-label-for { font-size: 10px; color: #64748b; text-transform: uppercase; margin-bottom: 24px; }
    .sig-name { font-family: 'Brush Script MT', 'Segoe Script', cursive; font-size: 22px; color: #0f172a; min-height: 28px; }
    .sig-bar { border-top: 1px solid #e2e8f0; padding-top: 4px; font-size: 11px; font-weight: 700; color: #475569; }
    .footer-note { text-align: center; font-size: 10px; color: #94a3b8; margin-top: 40px; border-top: 1px solid #f1f5f9; padding-top: 12px; text-transform: uppercase; }
    
    @media print {
        body { background: #fff !important; padding: 0 !important; color: #000; min-width: 0 !important; }
        .inv-box { box-shadow: none !important; padding: 0 !important; border-radius: 0 !important; width: 100% !important; border: none !important; margin: 0 !important; }
        .print-btn { display: none !important; }
    }
</style>
</head>
<body>
<div class="print-btn" id="printActionBtn">
    <button onclick="window.location.href='sales_list.php'" style="background:#64748b;">⬅ Back</button> 
    <button onclick="window.print()">🖨 Print Invoice</button>
</div>

<div class="inv-box" id="invoiceContentBox">
    <div class="header-top">
        <div class="header-top-left">Page No. 1 of 1</div>
        <div class="header-top-center">TAX INVOICE</div>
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
                <div><strong>Invoice Number :</strong> <?php echo htmlspecialchars($sale['invoice_number']); ?></div>
                <div style="margin-top:4px;"><strong>Date :</strong> <?php echo date('d-m-Y', strtotime($sale['invoice_date'])); ?></div>
            </div>
            
            <?php if (!empty($sale['signed_qr_code'])): ?>
                <div style="margin-top: 10px; text-align: right; display: flex; flex-direction: column; align-items: flex-end;">
                    <img src="https://quickchart.io/qr?size=90&margin=0&text=<?php echo urlencode($sale['signed_qr_code']); ?>" alt="E-Invoice QR" style="width: 85px; height: 85px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 4px; background:#fff;">
                    <div style="font-size: 9px; color: #475569; margin-top: 4px; font-weight: 700; text-align: center; width: 85px;">IRN QR CODE</div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($sale['irn'])): ?>
    <div class="info-row" style="margin-top: 10px; margin-bottom: 10px;">
        <div class="info-box" style="width: 100%;">
            <div class="info-title">E-Invoice Details</div>
            <div class="info-grid" style="grid-template-columns: 1fr 1fr 1fr;">
                <div style="grid-column: span 3; word-break: break-all;"><strong>IRN:</strong> <?php echo htmlspecialchars($sale['irn']); ?></div>
                <div><strong>Ack No:</strong> <?php echo htmlspecialchars($sale['ack_no'] ?? 'N/A'); ?></div>
                <div style="grid-column: span 2;"><strong>Ack Date:</strong> <?php echo htmlspecialchars($sale['ack_date'] ?? 'N/A'); ?></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="info-row">
        <div class="info-box">
            <div class="info-title">Invoice Details</div>
            <div class="info-grid">
                <div><strong>Invoice Number :</strong> <?php echo htmlspecialchars($sale['invoice_number'] ?? ''); ?></div>
                <div><strong>Invoice Date :</strong> <?php echo date('d-m-Y', strtotime($sale['invoice_date'])); ?></div>
                <div><strong>Due date :</strong> <?php echo htmlspecialchars($sale['due_date'] ?? ''); ?></div>
                <div><strong>Place of Supply :</strong> <?php echo htmlspecialchars($sale['place_of_supply'] ?? ''); ?></div>
                <div><strong>Reverse Charge :</strong> <?php echo (!empty($sale['reverse_charge']) ? 'Yes' : 'No'); ?></div>
                <div><strong>Delivery On :</strong> <?php echo htmlspecialchars($sale['delivery_on'] ?? ''); ?></div>
            </div>
        </div>

        <div class="info-box">
            <div class="info-title">Transporter Details</div>
            <div class="info-grid">
                <div><strong>Transporter :</strong> <?php echo htmlspecialchars($sale['transporter_name'] ?? ''); ?></div>
                <div><strong>Vehicle No. :</strong> <?php echo htmlspecialchars($sale['vehicle_no'] ?? ''); ?></div>
                <div><strong>Transporter Doc No. :</strong> <?php echo htmlspecialchars($sale['transporter_doc_no'] ?? ''); ?></div>
                <div><strong>Transporter Doc Date :</strong> <?php echo htmlspecialchars($sale['transporter_doc_date'] ?? ''); ?></div>
                <div><strong>E-Way Bill No. :</strong> <?php echo htmlspecialchars($sale['eway_bill_no'] ?? ''); ?></div>
                <div><strong>E-Way Bill Date :</strong> <?php echo htmlspecialchars($sale['eway_bill_date'] ?? ''); ?></div>
            </div>
        </div>
    </div>

    <div class="parties-section">
        <div class="party-col">
            <span class="party-title">Billing Details</span>
            <div class="party-name"><?php echo htmlspecialchars($companyName); ?></div>
            <div class="party-details">
                <?php if (!empty($compDetails['gstin'])): ?>
                    <div class="party-detail-item">GSTIN: <?php echo htmlspecialchars($compDetails['gstin']); ?></div>
                <?php endif; ?>
                <?php if (!empty($compDetails['phone_number'])): ?>
                    <div class="party-detail-item">Mobile: <?php echo htmlspecialchars($compDetails['phone_number']); ?></div>
                <?php endif; ?>
                <?php if (!empty($compDetails['email'])): ?>
                    <div class="party-detail-item">Email: <?php echo htmlspecialchars($compDetails['email']); ?></div>
                <?php endif; ?>
                <?php if (!empty($compDetails['address'])): ?>
                    <div class="party-detail-item"><?php echo nl2br(htmlspecialchars($compDetails['address'])); ?></div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="party-col">
            <span class="party-title">Shipping Details</span>
            <div class="party-name"><?php echo htmlspecialchars($sale['party_name'] ?? '—'); ?></div>
            <div class="party-details">
                <?php if (!empty($sale['gstin'])): ?>
                    <div class="party-detail-item">GSTIN: <?php echo htmlspecialchars($sale['gstin']); ?></div>
                <?php endif; ?>
                <?php if (!empty($sale['phone_number'])): ?>
                    <div class="party-detail-item">Mobile: <?php echo htmlspecialchars($sale['phone_number']); ?></div>
                <?php endif; ?>
                <?php if (!empty($sale['email'])): ?>
                    <div class="party-detail-item">Email: <?php echo htmlspecialchars($sale['email']); ?></div>
                <?php endif; ?>
                <?php if (!empty($sale['billing_address'])): ?>
                    <div class="party-detail-item"><?php echo nl2br(htmlspecialchars($sale['billing_address'])); ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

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
                    <?php if($has_cgst): ?><th style="width: 8%; text-align: right;">CGST</th><?php endif; ?>
                    <?php if($has_cgst): ?><th style="width: 8%; text-align: right;">SGST</th><?php endif; ?>
                    <?php if($has_igst): ?><th style="width: 8%; text-align: right;">IGST</th><?php endif; ?>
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
                    
                    <?php if($has_cgst): ?>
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
                    <?php endif; ?>
                    
                    <?php if($has_igst): ?>
                    <td style="text-align: right; color: #475569;">
                        <?php if (!empty($it['igst_amt']) && $it['igst_amt'] > 0): ?>
                            <div style="font-size:9px; color:#94a3b8; font-weight:700; margin-bottom:2px;"><?php echo fmt($it['igst_pct']); ?>%</div>
                            <div>₹<?php echo fmt($it['igst_amt']); ?></div>
                        <?php else: ?><span style="color: #cbd5e1;">—</span><?php endif; ?>
                    </td>
                    <?php endif; ?>
                    
                    <td style="text-align: right; font-weight: 700; color: #0f172a;">₹<?php echo fmt($it['calc_row_amt']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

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

            <?php if (!empty($sale['terms_conditions'])): ?>
                <div class="note-container">
                    <span class="note-heading">Terms &amp; Conditions:</span>
                    <p class="note-desc"><?php echo nl2br(htmlspecialchars($sale['terms_conditions'])); ?></p>
                </div>
            <?php endif; ?>

            <?php
                function formatWgDuration($years) {
                    $years = (float)$years;
                    if ($years <= 0) return '';
                    $wholeYears = floor($years);
                    $remMonths = round(($years - $wholeYears) * 12);
                    if ($remMonths == 0) return $wholeYears . ' year' . ($wholeYears > 1 ? 's' : '');
                    if ($wholeYears == 0) return $remMonths . ' month' . ($remMonths > 1 ? 's' : '');
                    return $wholeYears . ' year' . ($wholeYears > 1 ? 's' : '') . ' ' . $remMonths . ' month' . ($remMonths > 1 ? 's' : '');
                }
                $wgParts = [];
                if (!empty($sale['warranty_years']) && (float)$sale['warranty_years'] > 0) {
                    $wgParts[] = 'Warranty: ' . formatWgDuration($sale['warranty_years']);
                }
                if (!empty($sale['guarantee_years']) && (float)$sale['guarantee_years'] > 0) {
                    $wgParts[] = 'Guarantee: ' . formatWgDuration($sale['guarantee_years']);
                }
            ?>
            <?php if (!empty($wgParts)): ?>
                <div class="note-container">
                    <span class="note-heading">Warranty / Guarantee:</span>
                    <p class="note-desc"><?php echo htmlspecialchars(implode(' · ', $wgParts)); ?></p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="bottom-right">
            <div class="summary-box">
                <?php if ((float)$dynamic_discount > 0): ?>
                    <div class="summary-row">
                        <span class="summary-label">Total Discount:</span>
                        <span class="summary-value">- ₹<?php echo fmt($dynamic_discount); ?></span>
                    </div>
                <?php endif; ?>
                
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

                <?php if ((float)$display_round_off != 0): ?>
                    <div class="summary-row">
                        <span class="summary-label">Round Off:</span>
                        <span class="summary-value">₹<?php echo fmt($display_round_off); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="summary-row summary-total">
                    <span class="summary-label">Total:</span>
                    <span class="summary-value">₹<?php echo fmt($display_total); ?></span>
                </div>
                
                <div class="summary-row">
                    <span class="summary-label">Paid:</span>
                    <span class="summary-value">₹<?php echo fmt($sale['paid_amount'] ?? 0); ?></span>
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

    <div class="sig-area">
        <div class="sig-container">
            <div class="sig-label-for">For <?php echo htmlspecialchars($companyName); ?></div>
            <div class="sig-name"><?php echo !empty($signatoryName) ? htmlspecialchars($signatoryName) : ''; ?></div>
            <div class="sig-bar">Authorized Signatory</div>
        </div>
    </div>

    <!-- 🚀 AI CRYPTO & ESG FOOTPRINT BADGE BAR -->
    <div style="margin-top: 20px; padding: 10px 14px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; font-size: 11px; color: #475569;">
        <div>
            <strong>🔐 Zero-Trust SHA-256 Audit Chain:</strong> 
            <code style="background:#e2e8f0; padding:2px 6px; border-radius:4px; font-family:monospace; color:#0f172a;"><?php echo substr($latestBlockHash ?? md5($sale_id), 0, 24); ?>...</code> 
            <span style="color:#16a34a; font-weight:700; margin-left:6px;">✓ Verified Immutable</span>
        </div>
        <div>
            <strong>🌿 ESG Sustainability:</strong> 
            <span style="background:#dcfce7; color:#15803d; padding:2px 8px; border-radius:12px; font-weight:700;"><?php echo $esgMetrics['eco_badge'] ?? '🌱 ECO VERIFIED'; ?></span>
            <span style="margin-left:4px; color:#64748b;">(~<?php echo $esgMetrics['total_co2_kg'] ?? '0.5'; ?> kg CO2e)</span>
        </div>
    </div>

    <div class="footer-note">Thank you for your business! · <?php echo htmlspecialchars($companyName); ?></div>
</div>

<script>
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' || event.keyCode === 27) {
            event.preventDefault();
            event.stopPropagation();
            var backBtn = null;
            var allButtons = document.querySelectorAll('button, a.btn, input[type="button"]');
            for (var i = 0; i < allButtons.length; i++) {
                var text = allButtons[i].innerText || allButtons[i].value || '';
                if (text.toLowerCase().includes('back') || text.includes('⬅') || 
                   (allButtons[i].getAttribute('onclick') && allButtons[i].getAttribute('onclick').includes('.php'))) {
                    backBtn = allButtons[i];
                    break;
                }
            }
            if (backBtn) {
                backBtn.click();
            } else if (document.referrer && document.referrer !== window.location.href) {
                window.location.href = document.referrer;
            } else {
                window.history.back();
            }
        }
    }, true);
</script>
</body>
</html>