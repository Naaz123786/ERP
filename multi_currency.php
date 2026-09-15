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

// Standard FX exchange rates relative to INR
$fxRates = [
    'USD' => ['symbol' => '$',   'rate' => 83.50, 'name' => 'US Dollar'],
    'EUR' => ['symbol' => '€',   'rate' => 90.20, 'name' => 'Euro'],
    'GBP' => ['symbol' => '£',   'rate' => 106.10, 'name' => 'British Pound'],
    'AED' => ['symbol' => 'د.إ', 'rate' => 22.73, 'name' => 'UAE Dirham'],
    'SAR' => ['symbol' => '﷼',   'rate' => 22.26, 'name' => 'Saudi Riyal'],
    'INR' => ['symbol' => '₹',   'rate' => 1.00,  'name' => 'Indian Rupee'],
];

// Fetch items for converter preview
$stmtItems = $pdo->prepare("SELECT id, item_name, sale_price, unit FROM items WHERE company_id = ? ORDER BY item_name ASC LIMIT 10");
$stmtItems->execute([$company_id]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>International Multi-Currency FX Engine — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .fx-wrapper { padding: 24px; max-width: 1200px; margin: 0 auto; }
        .fx-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 24px; margin-bottom: 24px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; text-align: center; }
        .stat-val { font-size: 28px; font-weight: 800; color: #2563eb; margin-top: 6px; }
        .stat-lbl { font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .table-custom { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .table-custom th { background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; text-transform: uppercase; padding: 12px 16px; border-bottom: 2px solid #cbd5e1; text-align: left; }
        .table-custom td { padding: 14px 16px; font-size: 13.5px; border-bottom: 1px solid #e2e8f0; }
        .fx-badge { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px; }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">International Trade & Multi-Currency Engine</div>
            <div class="topbar-actions">
                <a href="sale_invoice_new.php" class="btn btn-outline">← Back to Sale Invoice</a>
            </div>
        </div>

        <div class="content">
            <div class="fx-wrapper">
                
                <!-- BANNER -->
                <div class="fx-card" style="background: linear-gradient(135deg, #4f46e5, #4338ca); color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                        <div>
                            <h2 style="margin: 0 0 8px 0; font-size: 22px; font-weight: 800;"><i class="fas fa-globe me-2" style="color: #a5b4fc;"></i> Multi-Currency Invoicing & Live FX Converter</h2>
                            <p style="margin: 0; color: #c7d2fe; font-size: 14px;">Generates international export invoices in USD, EUR, GBP, AED, and SAR with automatic INR ledger conversion.</p>
                        </div>
                        <a href="sale_invoice_new.php?currency=USD" class="btn" style="background: #6366f1; color: white; font-weight: 700; border: none; padding: 12px 20px; border-radius: 10px; text-decoration: none;">
                            <i class="fas fa-file-invoice-dollar me-1"></i> Create Export Invoice
                        </a>
                    </div>
                </div>

                <!-- LIVE FX CARDS -->
                <div class="grid-3" style="margin-bottom: 24px;">
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-dollar-sign me-1"></i> US Dollar (USD)</div>
                        <div class="stat-val" style="color: #4f46e5;">₹83.50</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-euro-sign me-1"></i> Euro (EUR)</div>
                        <div class="stat-val" style="color: #0284c7;">₹90.20</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-sterling-sign me-1"></i> British Pound (GBP)</div>
                        <div class="stat-val" style="color: #9333ea;">₹106.10</div>
                    </div>
                </div>

                <!-- LIVE FX CONVERTER TOOL -->
                <div class="fx-card">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-coins me-2" style="color: #4f46e5;"></i> Live Export Invoice Currency Calculator</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-top: 16px;">
                        <div>
                            <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Invoice Amount (INR ₹)</label>
                            <input type="number" id="fxInrAmt" value="100000" class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;" oninput="convertFx()">
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Target Foreign Currency</label>
                            <select id="fxTargetCurr" class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;" onchange="convertFx()">
                                <?php foreach ($fxRates as $code => $info): ?>
                                    <option value="<?php echo $code; ?>" data-rate="<?php echo $info['rate']; ?>" data-symbol="<?php echo $info['symbol']; ?>">
                                        <?php echo $code; ?> — <?php echo $info['name']; ?> (1 = ₹<?php echo $info['rate']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Converted Foreign Amount</label>
                            <div id="fxConvertedDisplay" style="background:#eef2ff; border:1px solid #c7d2fe; color:#3730a3; font-weight:800; padding:10px; border-radius:8px; text-align:center; font-size:16px;">
                                $1,197.60 USD
                            </div>
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Action</label>
                            <button type="button" onclick="applyFxToInvoice()" class="btn" style="background:#4f46e5; color:white; font-weight:700; border:none; width:100%; padding:10px; border-radius:8px; cursor:pointer;">
                                <i class="fas fa-file-export me-1"></i> Send to Export Invoice
                            </button>
                        </div>
                    </div>
                </div>

                <!-- MASTER PRODUCT PRICES IN MULTI-CURRENCY -->
                <div class="fx-card">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-list me-2" style="color: #16a34a;"></i> Product Catalog Foreign Currency Equivalent</h3>
                    <div style="overflow-x: auto;">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>INR (Base ₹)</th>
                                    <th>USD ($)</th>
                                    <th>EUR (€)</th>
                                    <th>GBP (£)</th>
                                    <th>AED (د.إ)</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($items)): ?>
                                    <tr><td colspan="7" style="text-align: center; color: #94a3b8; padding: 24px;">No products found in catalog.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($items as $it): 
                                        $sp = (float)$it['sale_price'];
                                        $usd = $sp / 83.50;
                                        $eur = $sp / 90.20;
                                        $gbp = $sp / 106.10;
                                        $aed = $sp / 22.73;
                                    ?>
                                    <tr>
                                        <td style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($it['item_name']); ?></td>
                                        <td style="font-weight: 700; color: #2563eb;">₹<?php echo number_format($sp, 2); ?></td>
                                        <td style="font-weight: 700; color: #4f46e5;">$<?php echo number_format($usd, 2); ?></td>
                                        <td style="color: #0284c7;">€<?php echo number_format($eur, 2); ?></td>
                                        <td style="color: #9333ea;">£<?php echo number_format($gbp, 2); ?></td>
                                        <td style="color: #16a34a;">د.إ<?php echo number_format($aed, 2); ?></td>
                                        <td>
                                            <a href="sale_invoice_new.php?ai_voice=1&item_id=<?php echo $it['id']; ?>&item_name=<?php echo urlencode($it['item_name']); ?>&rate=<?php echo $sp; ?>" class="fx-badge" style="text-decoration:none;">
                                                <i class="fas fa-globe me-1"></i> Export Invoice
                                            </a>
                                        </td>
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
function convertFx() {
    const inr = parseFloat(document.getElementById('fxInrAmt').value) || 0;
    const sel = document.getElementById('fxTargetCurr');
    const opt = sel.options[sel.selectedIndex];
    if (!opt) return;

    const rate = parseFloat(opt.dataset.rate) || 1;
    const symbol = opt.dataset.symbol || '';
    const code = sel.value;

    const converted = inr / rate;
    document.getElementById('fxConvertedDisplay').innerText = symbol + converted.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' ' + code;
}

function applyFxToInvoice() {
    const inr = parseFloat(document.getElementById('fxInrAmt').value) || 0;
    const code = document.getElementById('fxTargetCurr').value;
    window.location.href = 'sale_invoice_new.php?ai_voice=1&rate=' + inr + '&currency=' + code;
}

document.addEventListener('DOMContentLoaded', convertFx);
</script>
</body>
</html>
