<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    header("Location: login.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$credit_note_id = (int)($_GET['id'] ?? 0);

$emailColumnExists = false;
try { $emailColumnExists = (bool)$pdo->query("SHOW COLUMNS FROM companies LIKE 'email'")->fetch(); } catch (Exception $e) {}
$panColumnExists = false;
try { $panColumnExists = (bool)$pdo->query("SHOW COLUMNS FROM companies LIKE 'pan'")->fetch(); } catch (Exception $e) {}

$selectCompanyColumns = "company_name, business_type, logo_path, signatory_name, state, gstin, address, phone_number";
if ($emailColumnExists) { $selectCompanyColumns .= ", email"; }
if ($panColumnExists) { $selectCompanyColumns .= ", pan"; }

$stmt = $pdo->prepare("SELECT $selectCompanyColumns FROM companies WHERE id = ?");
$stmt->execute([$company_id]);
$compDetails = $stmt->fetch(PDO::FETCH_ASSOC);

$companyName = $_SESSION['company_name'] ?? 'Successworks';
$businessType = $compDetails['business_type'] ?? '';
$logoPath = (!empty($compDetails['logo_path']) && file_exists($compDetails['logo_path'])) ? $compDetails['logo_path'] : null;
$signatoryName = $compDetails['signatory_name'] ?? '';

$stmt = $pdo->prepare("
    SELECT e.*, p.party_name, p.billing_address, p.gstin, p.phone_number
    FROM credit_notes e
    LEFT JOIN parties p ON p.id = e.party_id
    WHERE e.id = ? AND e.company_id = ?
");
$stmt->execute([$credit_note_id, $company_id]);
$est = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$est) { die("Credit note not found."); }

$stmt = $pdo->prepare("SELECT * FROM credit_note_items WHERE credit_note_id = ?");
$stmt->execute([$credit_note_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once 'tax-calc.php';
$taxResult = calculateDocumentTax(
    $items,
    $compDetails['gstin'] ?? '',
    $est['gstin'] ?? '',
    $compDetails['state'] ?? '',
    $est['state_of_supply'] ?? '',
    (float)($est['tax_total'] ?? 0)
);
$items = $taxResult['items'];
$total_cgst = $taxResult['total_cgst'];
$total_sgst = $taxResult['total_sgst'];
$total_igst = $taxResult['total_igst'];
$has_cgst = $taxResult['has_cgst'];
$has_igst = $taxResult['has_igst'];
$dynamic_subtotal = $taxResult['dynamic_subtotal'];
$dynamic_discount = $taxResult['dynamic_discount'];

$display_round_off = (float)($est['round_off'] ?? 0);
$display_total = !empty($est['total_amount']) && (float)$est['total_amount'] > 0
    ? (float)$est['total_amount']
    : ($dynamic_subtotal + $display_round_off);

function fmt($n) { return number_format((float)$n, 2); }

$stmt = $pdo->prepare("SELECT type_name, account_holder_name, account_number, ifsc_code, upi_id
                        FROM payment_types
                        WHERE company_id = ? AND is_primary = 1
                        LIMIT 1");
$stmt->execute([$company_id]);
$primaryAccount = $stmt->fetch(PDO::FETCH_ASSOC);

$qrAccount = ($primaryAccount && !empty($primaryAccount['upi_id'])) ? $primaryAccount : null;
$bankDetailsAccount = ($primaryAccount && !empty($primaryAccount['account_number'])) ? $primaryAccount : null;

$upiPayUri = null;
$qrFallbackUrl = null;
if ($qrAccount) {
    $upiPayUri = 'upi://pay?pa=' . rawurlencode($qrAccount['upi_id'])
               . '&pn=' . rawurlencode($qrAccount['account_holder_name'] ?: $companyName)
               . '&am=' . number_format((float)$display_total, 2, '.', '')
               . '&cu=INR'
               . '&tn=' . rawurlencode('Credit Note ' . ($est['ref_no'] ?? $credit_note_id));
    $qrFallbackUrl = "https://quickchart.io/qr?size=150&margin=0&text=" . urlencode($upiPayUri);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Credit Note <?php echo htmlspecialchars($est['return_no']); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
    body { font-family: 'Inter', -apple-system, sans-serif; background: #f8fafc; padding: 30px 20px; color: #1e293b; margin: 0; }
    .print-btn { text-align: center; margin-bottom: 24px; }
    .print-btn button { background: #0f172a; color: #fff; border: none; padding: 12px 28px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
    .inv-box { max-width: 840px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 40px; border: 1px solid #e2e8f0; }
    .header-top { display:flex; justify-content:space-between; align-items:center; font-size:12px; color:#1e293b; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #cbd5e1; }
    .header-top-left, .header-top-right { width:33%; }
    .header-top-center { width:34%; text-align:center; font-weight:800; letter-spacing:1px; }
    .header-block { display:flex; gap:20px; margin-bottom:18px; align-items:flex-start; }
    .header-logo { width:110px; }
    .logo-box { width:110px; height:90px; border:1px solid #cbd5e1; display:flex; align-items:center; justify-content:center; background:#f8fafc; padding:10px; border-radius:6px; overflow:hidden; }
    .logo-box img { width:100%; height:100%; object-fit:contain; }
    .logo-placeholder { color:#94a3b8; font-weight:700; text-align:center; background:#f8fafc; }
    .header-company { flex:1; text-align:center; padding-top:4px; }
    .header-company-center { display:flex; flex-direction:column; justify-content:center; height:100%; }
    .company-title { font-size:24px; font-weight:900; color:#0f172a; text-transform:uppercase; letter-spacing:0.5px; }
    .company-sub { font-size:12px; color:#64748b; font-weight:700; margin-top:4px; letter-spacing:0.5px; }
    .company-address, .company-contact, .company-gstin { font-size:12px; color:#475569; margin-top:6px; }
    .company-contact { font-weight:600; }
    .company-gstin { letter-spacing:0.2px; }
    .header-meta { width:260px; text-align:right; }
    .meta-box { border:1px solid #cbd5e1; padding:8px 10px; border-radius:6px; background:#fff; font-size:12px; color:#0f172a; }
    .status-badge{display:inline-block;padding:3px 10px;border-radius:100px;font-size:10.5px;font-weight:700;margin-top:8px;}
    .status-open{background:#fff3cd;color:#856404;}
    .status-converted{background:#ede9fe;color:#7c3aed;}
    .parties-section { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; position: relative; }
    .parties-section::before { content: ""; position: absolute; left: calc(50% - 1px); top: 0; bottom: 0; width: 1px; background: #e2e8f0; }
    .party-col { font-size: 13px; line-height: 1.5; }
    .party-col:last-child { text-align: right; }
    .party-title { font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; margin-bottom: 8px; display: block; }
    .party-name { font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 6px; }
    .party-details { color: #475569; }
    .party-detail-item { margin-bottom:6px; }
    .table-wrapper { width: 100%; overflow-x: auto; }
    table.inv-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; min-width: 600px; border: 1px solid #cbd5e1; }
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
    .sig-area { display: flex; justify-content: flex-end; margin-top: 30px; }
    .sig-container { text-align: center; width: 220px; }
    .sig-label-for { font-size: 10px; color: #64748b; text-transform: uppercase; margin-bottom: 24px; }
    .sig-name { font-family: 'Brush Script MT', 'Segoe Script', cursive; font-size: 22px; color: #0f172a; min-height: 28px; }
    .sig-bar { border-top: 1px solid #e2e8f0; padding-top: 4px; font-size: 11px; font-weight: 700; color: #475569; }
    .footer-note { text-align: center; font-size: 10px; color: #94a3b8; margin-top: 40px; border-top: 1px solid #f1f5f9; padding-top: 12px; text-transform: uppercase; }
    /* Page stays full A4 (one physical sheet). The document content itself is
       made compact so it only fills the top half of that single A4 sheet,
       leaving the bottom half of the SAME page blank. */
    @page {
        size: A4;
        margin: 8mm 10mm 0 10mm;
    }
    @media print {
        html, body { width: 190mm; }
        body { background: #fff; padding: 0; color: #000; font-size: 11px; }
        .inv-box { box-shadow: none; padding: 0; border-radius: 0; max-width: 100%; border: none; max-height: 140mm; overflow: hidden; }
        .print-btn { display: none !important; }
        .payment-info-row { display: flex !important; flex-direction: row !important; }
        .header-block { margin-bottom: 10px; }
        .parties-section { margin-bottom: 14px; }
        table.inv-table th, table.inv-table td { padding: 5px 4px; font-size: 10px; }
        .sig-area { margin-top: 12px; }
        .footer-note { margin-top: 14px; }
    }
</style>
</head>
<body>
<div class="print-btn">
    <button onclick="goBackFromPrint()" style="background:#64748b;">⬅ Back</button>
    <button onclick="window.print()">🖨 Print Credit Note</button>
</div>
<script>
function goBackFromPrint() {
    window.close();
    setTimeout(function() {
        if (!document.hidden) { history.back(); }
    }, 300);
}
</script>

<div class="inv-box">
    <div class="header-top">
        <div class="header-top-left">Page No. 1 of 1</div>
        <div class="header-top-center">CREDIT NOTE</div>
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
                <div><strong>Return Number :</strong> <?php echo htmlspecialchars($est['return_no']); ?></div>
                <div><strong>Date :</strong> <?php echo date('d-m-Y', strtotime($est['return_date'])); ?></div>
                <?php if (!empty($est['invoice_number'])): ?>
                <div style="font-size:11px;color:#94a3b8;margin-top:4px;">Against Invoice #<?php echo htmlspecialchars($est['invoice_number']); ?><?php echo !empty($est['invoice_date']) ? ' (' . date('d-m-Y', strtotime($est['invoice_date'])) . ')' : ''; ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="parties-section">
        <div class="party-col">
            <span class="party-title">From</span>
            <div class="party-name"><?php echo htmlspecialchars($companyName); ?></div>
            <div class="party-details">
                <?php if (!empty($compDetails['gstin'])): ?>
                    <div class="party-detail-item">GSTIN: <?php echo htmlspecialchars($compDetails['gstin']); ?></div>
                <?php endif; ?>
                <?php if (!empty($compDetails['phone_number'])): ?>
                    <div class="party-detail-item">Mobile: <?php echo htmlspecialchars($compDetails['phone_number']); ?></div>
                <?php endif; ?>
                <?php if (!empty($compDetails['address'])): ?>
                    <div class="party-detail-item"><?php echo nl2br(htmlspecialchars($compDetails['address'])); ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="party-col">
            <span class="party-title">To</span>
            <div class="party-name"><?php echo htmlspecialchars($est['party_name'] ?? '—'); ?></div>
            <div class="party-details">
                <?php if (!empty($est['gstin'])): ?>
                    <div class="party-detail-item">GSTIN: <?php echo htmlspecialchars($est['gstin']); ?></div>
                <?php endif; ?>
                <?php if (!empty($est['phone_number'])): ?>
                    <div class="party-detail-item">Mobile: <?php echo htmlspecialchars($est['phone_number']); ?></div>
                <?php endif; ?>
                <?php if (!empty($est['billing_address'])): ?>
                    <div class="party-detail-item"><?php echo nl2br(htmlspecialchars($est['billing_address'])); ?></div>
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
                    <th style="width: 11%; text-align: right;">Qty</th>
                    <th style="width: 10%; text-align: right;">Price</th>
                    <th style="width: 7%; text-align: right;">Disc</th>
                    <?php if ($has_cgst): ?>
                    <th style="width: 8%; text-align: right;">CGST</th>
                    <th style="width: 8%; text-align: right;">SGST</th>
                    <?php endif; ?>
                    <?php if ($has_igst): ?>
                    <th style="width: 8%; text-align: right;">IGST</th>
                    <?php endif; ?>
                    <th style="width: 10%; text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $it): ?>
                <tr>
                    <td style="text-align: center; color: #94a3b8; font-weight: 500;"><?php echo $i+1; ?></td>
                    <td style="font-weight: 700; color: #0f172a;"><?php echo htmlspecialchars($it['item_name']); ?></td>
                    <td style="text-align: right; font-weight: 600;"><?php echo fmt($it['qty']) . ' <span style="font-size:9px; color:#64748b; font-weight:normal;">' . htmlspecialchars($it['unit']) . '</span>'; ?></td>
                    <td style="text-align: right;">₹<?php echo fmt($it['price_per_unit']); ?></td>
                    <td style="text-align: right; color: #64748b;"><?php echo $it['calc_disc_amt'] > 0 ? ('₹' . fmt($it['calc_disc_amt'])) : '—'; ?></td>
                    <?php if ($has_cgst): ?>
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
                    <?php if ($has_igst): ?>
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

            <?php if (!empty($est['terms_conditions'])): ?>
                <div class="note-container">
                    <span class="note-heading">Terms &amp; Conditions:</span>
                    <p class="note-desc" style="margin:0;"><?php echo nl2br(htmlspecialchars($est['terms_conditions'])); ?></p>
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

    <div class="footer-note">This is a credit note for returned goods · <?php echo htmlspecialchars($companyName); ?></div>
</div>
<?php include 'esc_shortcut.php'; ?>
</body>
</html>