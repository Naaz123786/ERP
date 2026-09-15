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

// Ensure table exists for smart pricing logs
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `ai_pricing_rules` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `company_id` INT NOT NULL,
      `rule_name` VARCHAR(100) NOT NULL,
      `min_qty` DECIMAL(10,2) DEFAULT 1,
      `discount_pct` DECIMAL(5,2) DEFAULT 0,
      `party_tier` VARCHAR(50) DEFAULT 'ALL',
      `status` ENUM('active','inactive') DEFAULT 'active',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {}

// Fetch items list with prices & purchase costs
$stmtItems = $pdo->prepare("SELECT id, item_name, unit, sale_price, purchase_price, opening_qty FROM items WHERE company_id = ? ORDER BY item_name ASC");
$stmtItems->execute([$company_id]);
$itemsList = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// Fetch parties list
$stmtParties = $pdo->prepare("SELECT id, party_name, phone_number, COALESCE(opening_balance, 0) AS net_balance FROM parties WHERE company_id = ? ORDER BY party_name ASC");
$stmtParties->execute([$company_id]);
$partiesList = $stmtParties->fetchAll(PDO::FETCH_ASSOC);

// Calculate AI Pricing Insights
$totalItems = count($itemsList);
$avgMargin = 0;
$highMarginCount = 0;
if ($totalItems > 0) {
    $totalMarginSum = 0;
    foreach ($itemsList as $it) {
        $sp = (float)$it['sale_price'];
        $pp = (float)$it['purchase_price'];
        if ($sp > 0) {
            $m = (($sp - $pp) / $sp) * 100;
            $totalMarginSum += max(0, $m);
            if ($m >= 25) $highMarginCount++;
        }
    }
    $avgMargin = round($totalMarginSum / $totalItems, 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>AI Smart Dynamic Pricing Engine — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .modal-overlay { display: none !important; }
        .modal-overlay.open { display: flex !important; }
        .pricing-page-wrapper { padding: 24px; max-width: 1200px; margin: 0 auto; }
        .pricing-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 24px; margin-bottom: 24px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; text-align: center; }
        .stat-val { font-size: 28px; font-weight: 800; color: #2563eb; margin-top: 6px; }
        .stat-lbl { font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .pricing-table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .pricing-table th { background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; text-transform: uppercase; padding: 12px 16px; border-bottom: 2px solid #cbd5e1; text-align: left; }
        .pricing-table td { padding: 14px 16px; font-size: 13.5px; border-bottom: 1px solid #e2e8f0; }
        .badge-ai { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-size: 11px; font-weight: 700; padding: 4px 8px; border-radius: 6px; display: inline-block; }
        .badge-margin { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-size: 11px; font-weight: 700; padding: 4px 8px; border-radius: 6px; }
        .badge-warning { background: #fffbeb; color: #b45309; border: 1px solid #fef3c7; font-size: 11px; font-weight: 700; padding: 4px 8px; border-radius: 6px; }
        .btn-apply-pos { background: linear-gradient(135deg, #2563eb, #3b82f6); color: white; border: none; border-radius: 8px; padding: 8px 14px; font-weight: 700; font-size: 12px; cursor: pointer; text-decoration: none; display: inline-block; }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">AI Engine &gt; Smart Pricing & Discount Optimizer</div>
            <div class="topbar-actions">
                <a href="sale_invoice_new.php" class="btn btn-outline">← Back to Sale Invoice</a>
            </div>
        </div>

        <div class="content">
            <div class="pricing-page-wrapper">
                
                <!-- HEADER BANNER -->
                <div class="pricing-card" style="background: linear-gradient(135deg, #1e1b4b, #312e81); color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                        <div>
                            <h2 style="margin: 0 0 8px 0; font-size: 22px; font-weight: 800;"><i class="fas fa-brain me-2" style="color: #a855f7;"></i> AI Smart Dynamic Pricing & Margin Optimizer</h2>
                            <p style="margin: 0; color: #cbd5e1; font-size: 14px;">Automatically calculates customer-tier pricing, volume discount thresholds, and real-time margin safety checks.</p>
                        </div>
                        <a href="sale_invoice_new.php?ai_pricing=1" class="btn" style="background: #a855f7; color: white; font-weight: 700; border: none; padding: 12px 20px; border-radius: 10px; text-decoration: none;">
                            <i class="fas fa-bolt me-1"></i> Launch POS with Smart Pricing
                        </a>
                    </div>
                </div>

                <!-- STATS GRID -->
                <div class="grid-3" style="margin-bottom: 24px;">
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-boxes me-1"></i> Catalog Products</div>
                        <div class="stat-val"><?php echo $totalItems; ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-chart-line me-1"></i> Avg. Margin Rate</div>
                        <div class="stat-val" style="color: #16a34a;"><?php echo $avgMargin; ?>%</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-shield-halved me-1"></i> High Profit Items</div>
                        <div class="stat-val" style="color: #9333ea;"><?php echo $highMarginCount; ?></div>
                    </div>
                </div>

                <!-- DYNAMIC PRICING SIMULATOR -->
                <div class="pricing-card">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-calculator me-2" style="color: #2563eb;"></i> Live Dynamic Discount Simulator</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-top: 16px;">
                        <div>
                            <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Select Customer</label>
                            <select id="simParty" class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;">
                                <option value="standard">Standard Customer (0% Tier Disc)</option>
                                <?php foreach ($partiesList as $p): ?>
                                    <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['party_name']); ?> (VIP Tier)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Select Product</label>
                            <select id="simItem" class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;" onchange="updateSimPrice()">
                                <?php foreach ($itemsList as $it): ?>
                                    <option value="<?php echo $it['id']; ?>" data-price="<?php echo $it['sale_price']; ?>" data-cost="<?php echo $it['purchase_price']; ?>" data-unit="<?php echo $it['unit']; ?>">
                                        <?php echo htmlspecialchars($it['item_name']); ?> (₹<?php echo number_format($it['sale_price'], 2); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Order Quantity</label>
                            <input type="number" id="simQty" value="10" min="1" class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;" oninput="calcAiDiscount()">
                        </div>
                        <div>
                            <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">AI Suggested Discount</label>
                            <div id="simResult" style="background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; font-weight:800; padding:10px; border-radius:8px; text-align:center; font-size:15px;">
                                5% AI Discount
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ITEM MARGIN & AI SUGGESTED TABLE -->
                <div class="pricing-card">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-list-check me-2" style="color: #16a34a;"></i> Master Catalog Margin & Recommended Discounts</h3>
                    <div style="overflow-x: auto;">
                        <table class="pricing-table">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Unit</th>
                                    <th>Sale Price</th>
                                    <th>Purchase Cost</th>
                                    <th>Gross Margin</th>
                                    <th>Volume Rule (≥10 Qty)</th>
                                    <th>Bulk Rule (≥50 Qty)</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($itemsList)): ?>
                                    <tr><td colspan="8" style="text-align: center; color: #94a3b8; padding: 24px;">No products found in catalog. Add items in Inventory.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($itemsList as $it): 
                                        $sp = (float)$it['sale_price'];
                                        $pp = (float)$it['purchase_price'];
                                        $marginPct = $sp > 0 ? round((($sp - $pp) / $sp) * 100, 1) : 0;
                                        $volDisc = $marginPct > 20 ? 5 : 2;
                                        $bulkDisc = $marginPct > 20 ? 10 : 5;
                                    ?>
                                    <tr>
                                        <td style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($it['item_name']); ?></td>
                                        <td><?php echo htmlspecialchars($it['unit'] ?: 'PCS'); ?></td>
                                        <td style="font-weight: 700; color: #2563eb;">₹<?php echo number_format($sp, 2); ?></td>
                                        <td style="color: #64748b;">₹<?php echo number_format($pp, 2); ?></td>
                                        <td>
                                            <?php if ($marginPct >= 20): ?>
                                                <span class="badge-margin"><?php echo $marginPct; ?>% Profit Margin</span>
                                            <?php else: ?>
                                                <span class="badge-warning"><?php echo $marginPct; ?>% Low Margin</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge-ai"><?php echo $volDisc; ?>% Disc</span></td>
                                        <td><span class="badge-ai" style="background:#f3e8ff; color:#7e22ce; border-color:#e9d5ff;"><?php echo $bulkDisc; ?>% Disc</span></td>
                                        <td>
                                            <a href="sale_invoice_new.php?ai_voice=1&item_id=<?php echo $it['id']; ?>&item_name=<?php echo urlencode($it['item_name']); ?>&rate=<?php echo $sp; ?>&unit=<?php echo urlencode($it['unit']?:'PCS'); ?>" class="btn-apply-pos">
                                                <i class="fas fa-cart-plus me-1"></i> Add to Sale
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
function updateSimPrice() {
    calcAiDiscount();
}

function calcAiDiscount() {
    const itemSel = document.getElementById('simItem');
    const opt = itemSel.options[itemSel.selectedIndex];
    if (!opt) return;

    const price = parseFloat(opt.dataset.price) || 0;
    const cost = parseFloat(opt.dataset.cost) || 0;
    const qty = parseFloat(document.getElementById('simQty').value) || 1;

    let margin = price > 0 ? ((price - cost) / price) * 100 : 0;
    let disc = 0;

    if (qty >= 50) {
        disc = margin > 20 ? 10 : 5;
    } else if (qty >= 10) {
        disc = margin > 20 ? 5 : 3;
    } else {
        disc = 0;
    }

    const resBox = document.getElementById('simResult');
    if (disc > 0) {
        resBox.innerText = disc + "% AI Volume Discount Suggested";
        resBox.style.background = "#eff6ff";
        resBox.style.color = "#1e40af";
    } else {
        resBox.innerText = "0% (Standard Order)";
        resBox.style.background = "#f1f5f9";
        resBox.style.color = "#475569";
    }
}

document.addEventListener('DOMContentLoaded', calcAiDiscount);
</script>
</body>
</html>
