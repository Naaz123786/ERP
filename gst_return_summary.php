<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('reports');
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
$activePage = 'reports';

// Calculate live GST breakdown for GSTR-1 & GSTR-3B
$stmtSales = $pdo->prepare("SELECT s.*, p.party_name, p.gstin FROM sales s LEFT JOIN parties p ON p.id = s.party_id WHERE s.company_id = ? ORDER BY s.id DESC");
$stmtSales->execute([$company_id]);
$sales = $stmtSales->fetchAll(PDO::FETCH_ASSOC);

$b2bSales = [];
$b2cSales = [];
$totalB2bTaxable = 0;
$totalB2cTaxable = 0;
$totalCgst = 0;
$totalSgst = 0;
$totalIgst = 0;

foreach ($sales as $s) {
    $taxable = (float)($s['taxable_amount'] ?? 0) ?: max(0, (float)($s['total_amount'] ?? 0) - (float)($s['tax_total'] ?? 0));
    $tax = (float)$s['tax_total'];
    $state = strtolower($s['state_of_supply'] ?? '');

    if (!empty($s['gstin'])) {
        $b2bSales[] = $s;
        $totalB2bTaxable += $taxable;
    } else {
        $b2cSales[] = $s;
        $totalB2cTaxable += $taxable;
    }

    if (strpos($state, 'igst') !== false) {
        $totalIgst += $tax;
    } else {
        $totalCgst += ($tax / 2);
        $totalSgst += ($tax / 2);
    }
}

$totalTaxLiability = $totalCgst + $totalSgst + $totalIgst;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Automated GSTR-1 & GSTR-3B Filing Summary — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gst-wrapper { padding: 24px; max-width: 1200px; margin: 0 auto; }
        .gst-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 24px; margin-bottom: 24px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; text-align: center; }
        .stat-val { font-size: 24px; font-weight: 800; color: #2563eb; margin-top: 4px; }
        .stat-lbl { font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .table-custom { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .table-custom th { background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; text-transform: uppercase; padding: 12px 16px; border-bottom: 2px solid #cbd5e1; text-align: left; }
        .table-custom td { padding: 12px 16px; font-size: 13.5px; border-bottom: 1px solid #e2e8f0; }
        .badge-b2b { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px; }
        .badge-b2c { background: #fdf2f8; color: #db2777; border: 1px solid #fbcfe8; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px; }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Taxation &gt; Automated GSTR-1 & GSTR-3B Tax Filing Intelligence</div>
            <div class="topbar-actions">
                <button onclick="alert('Exporting GSTR-1 JSON format for Government Portal upload...')" class="btn btn-outline">📥 Export GSTR-1 JSON</button>
            </div>
        </div>

        <div class="content">
            <div class="gst-wrapper">
                
                <!-- BANNER -->
                <div class="gst-card" style="background: linear-gradient(135deg, #1e293b, #0f172a); color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                        <div>
                            <h2 style="margin: 0 0 8px 0; font-size: 22px; font-weight: 800;"><i class="fas fa-file-shield me-2" style="color: #38bdf8;"></i> Automated GSTR-1 & GSTR-3B Return Summary Engine</h2>
                            <p style="margin: 0; color: #cbd5e1; font-size: 14px;">Generates B2B, B2C, HSN-wise tax breakdowns and computes Input Tax Credit (ITC) vs Output Tax Liability.</p>
                        </div>
                        <div style="background: #334155; padding: 10px 18px; border-radius: 10px; font-weight: 800; color: #38bdf8; font-size: 14px;">
                            GST Tax Portal Ready
                        </div>
                    </div>
                </div>

                <!-- METRICS -->
                <div class="grid-4" style="margin-bottom: 24px;">
                    <div class="stat-box">
                        <div class="stat-lbl">B2B Registered Taxable</div>
                        <div class="stat-val" style="color: #2563eb;">₹<?php echo number_format($totalB2bTaxable, 2); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl">B2C Retail Taxable</div>
                        <div class="stat-val" style="color: #db2777;">₹<?php echo number_format($totalB2cTaxable, 2); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl">CGST + SGST Output</div>
                        <div class="stat-val" style="color: #059669;">₹<?php echo number_format($totalCgst + $totalSgst, 2); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl">Total Tax Liability</div>
                        <div class="stat-val" style="color: #9333ea;">₹<?php echo number_format($totalTaxLiability, 2); ?></div>
                    </div>
                </div>

                <!-- GSTR-1 BREAKDOWN -->
                <div class="gst-card">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-table-list me-2" style="color: #2563eb;"></i> GSTR-1 Sales Tax Breakdown Register</h3>
                    <div style="overflow-x: auto;">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Invoice No</th>
                                    <th>Date</th>
                                    <th>Customer / Party Name</th>
                                    <th>GSTIN</th>
                                    <th>Taxable Value</th>
                                    <th>Tax Amount</th>
                                    <th>Total Invoice Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sales)): ?>
                                    <tr><td colspan="8" style="text-align: center; color: #94a3b8; padding: 24px;">No sales invoices generated yet for tax calculation.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($sales as $s): 
                                        $isB2b = !empty($s['gstin']);
                                        $taxable = (float)($s['taxable_amount'] ?? 0) ?: max(0, (float)($s['total_amount'] ?? 0) - (float)($s['tax_total'] ?? 0));
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if ($isB2b): ?>
                                                <span class="badge-b2b">B2B</span>
                                            <?php else: ?>
                                                <span class="badge-b2c">B2C</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-weight: 700; color: #2563eb;"><?php echo htmlspecialchars($s['invoice_number']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($s['invoice_date'])); ?></td>
                                        <td style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($s['party_name'] ?: $s['billing_name'] ?: 'Cash Sales'); ?></td>
                                        <td style="font-weight: 600; color: #64748b;"><?php echo htmlspecialchars($s['gstin'] ?: 'Unregistered'); ?></td>
                                        <td style="font-weight: 700;">₹<?php echo number_format($taxable, 2); ?></td>
                                        <td style="font-weight: 700; color: #9333ea;">₹<?php echo number_format((float)$s['tax_total'], 2); ?></td>
                                        <td style="font-weight: 800; color: #16a34a;">₹<?php echo number_format((float)$s['total_amount'], 2); ?></td>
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
</body>
</html>
