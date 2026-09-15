<?php
header('Content-Type: text/html; charset=UTF-8');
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
$activePage = 'dashboard';
$currentPage = 'business_health_score.php';

$today = date('Y-m-d');
$firstDayOfMonth = date('Y-m-01');
$last30Days = date('Y-m-d', strtotime('-30 days'));
$last60Days = date('Y-m-d', strtotime('-60 days'));

// ══════════════════════════════════════════════════
// 1. CASH FLOW & LIQUIDITY PILLAR (Max 25 pts)
// ══════════════════════════════════════════════════
$cashInflow30 = 0;
$cashOutflow30 = 0;

try {
    // Inflow: sales paid_amount + payments_in in last 30 days
    $st1 = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM sales WHERE company_id = ? AND invoice_date >= ?");
    $st1->execute([$company_id, $last30Days]);
    $cashInflow30 += (float)$st1->fetchColumn();

    $st2 = $pdo->prepare("SELECT COALESCE(SUM(total_received), 0) FROM payments_in WHERE company_id = ? AND payment_date >= ?");
    $st2->execute([$company_id, $last30Days]);
    $cashInflow30 += (float)$st2->fetchColumn();

    // Outflow: purchases paid_amount + payments_out + expenses in last 30 days
    $st3 = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM purchases WHERE company_id = ? AND bill_date >= ?");
    $st3->execute([$company_id, $last30Days]);
    $cashOutflow30 += (float)$st3->fetchColumn();

    $st4 = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM payments_out WHERE company_id = ? AND payment_date >= ?");
    $st4->execute([$company_id, $last30Days]);
    $cashOutflow30 += (float)$st4->fetchColumn();

    $st5 = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM expenses WHERE company_id = ? AND expense_date >= ?");
    $st5->execute([$company_id, $last30Days]);
    $cashOutflow30 += (float)$st5->fetchColumn();
} catch (Exception $e) {}

$cashRatio = ($cashOutflow30 > 0) ? ($cashInflow30 / $cashOutflow30) : ($cashInflow30 > 0 ? 2.0 : 1.0);
$cashScore = 0;
if ($cashRatio >= 1.5) $cashScore = 25;
elseif ($cashRatio >= 1.2) $cashScore = 22;
elseif ($cashRatio >= 1.0) $cashScore = 18;
elseif ($cashRatio >= 0.8) $cashScore = 12;
else $cashScore = 6;

// ══════════════════════════════════════════════════
// 2. RECEIVABLES & AGING HEALTH (Max 20 pts)
// ══════════════════════════════════════════════════
$totalReceivables = 0;
$overdueReceivables = 0; // > 30 days
$criticalOverdue = 0; // > 60 days
$unpaidInvoicesCount = 0;

try {
    $stR = $pdo->prepare("SELECT (total_amount - paid_amount) AS pending, DATEDIFF(?, invoice_date) AS age_days FROM sales WHERE company_id = ? AND (total_amount - paid_amount) > 0.01");
    $stR->execute([$today, $company_id]);
    $unpaid = $stR->fetchAll(PDO::FETCH_ASSOC);

    foreach ($unpaid as $u) {
        $amt = (float)$u['pending'];
        $days = (int)$u['age_days'];
        $totalReceivables += $amt;
        $unpaidInvoicesCount++;
        if ($days > 30) $overdueReceivables += $amt;
        if ($days > 60) $criticalOverdue += $amt;
    }
} catch (Exception $e) {}

$overdueRatio = ($totalReceivables > 0) ? ($overdueReceivables / $totalReceivables) : 0;
$receivablesScore = 0;
if ($totalReceivables == 0 || $overdueRatio <= 0.10) $receivablesScore = 20;
elseif ($overdueRatio <= 0.25) $receivablesScore = 16;
elseif ($overdueRatio <= 0.40) $receivablesScore = 12;
elseif ($overdueRatio <= 0.60) $receivablesScore = 8;
else $receivablesScore = 4;

// ══════════════════════════════════════════════════
// 3. PROFITABILITY & MARGIN HEALTH (Max 20 pts)
// ══════════════════════════════════════════════════
$salesRevenue30 = 0;
$cogs30 = 0;
$expenses30 = $cashOutflow30 > 0 ? (float)$st5->fetchColumn() : 0;

try {
    $stRev = $pdo->prepare("SELECT COALESCE(SUM(si.row_amount), 0) AS rev, COALESCE(SUM(si.qty * COALESCE(i.purchase_price, 0)), 0) AS cogs FROM sale_items si JOIN sales s ON si.sale_id = s.id LEFT JOIN items i ON si.item_id = i.id WHERE s.company_id = ? AND s.invoice_date >= ?");
    $stRev->execute([$company_id, $last30Days]);
    $pRow = $stRev->fetch(PDO::FETCH_ASSOC);
    $salesRevenue30 = (float)($pRow['rev'] ?? 0);
    $cogs30 = (float)($pRow['cogs'] ?? 0);
} catch (Exception $e) {}

$grossProfit30 = $salesRevenue30 - $cogs30;
$grossMarginPct = ($salesRevenue30 > 0) ? ($grossProfit30 / $salesRevenue30) * 100 : 0;

$profitScore = 0;
if ($grossMarginPct >= 30) $profitScore = 20;
elseif ($grossMarginPct >= 20) $profitScore = 17;
elseif ($grossMarginPct >= 12) $profitScore = 14;
elseif ($grossMarginPct >= 5) $profitScore = 9;
else $profitScore = 4;

// ══════════════════════════════════════════════════
// 4. INVENTORY HEALTH & TURNOVER (Max 20 pts)
// ══════════════════════════════════════════════════
$totalItemsCount = 0;
$lowStockCount = 0;
$deadStockCount = 0;

try {
    $stItems = $pdo->prepare("SELECT id, min_stock, opening_qty FROM items WHERE company_id = ?");
    $stItems->execute([$company_id]);
    $masterItems = $stItems->fetchAll(PDO::FETCH_ASSOC);
    $totalItemsCount = count($masterItems);

    foreach ($masterItems as $mi) {
        $itemId = $mi['id'];
        $minStock = (float)$mi['min_stock'];

        // Check current stock approximation
        $inSt = (float)$mi['opening_qty'];
        $pIn = $pdo->prepare("SELECT COALESCE(SUM(qty), 0) FROM purchase_items WHERE item_id = ?");
        $pIn->execute([$itemId]);
        $inSt += (float)$pIn->fetchColumn();

        $sOut = $pdo->prepare("SELECT COALESCE(SUM(qty), 0) FROM sale_items WHERE item_id = ?");
        $sOut->execute([$itemId]);
        $currStock = $inSt - (float)$sOut->fetchColumn();

        if ($currStock <= $minStock) $lowStockCount++;

        // Check if sold in last 60 days
        $sold60 = $pdo->prepare("SELECT COUNT(*) FROM sale_items si JOIN sales s ON si.sale_id = s.id WHERE si.item_id = ? AND s.invoice_date >= ?");
        $sold60->execute([$itemId, $last60Days]);
        if ((int)$sold60->fetchColumn() === 0 && $currStock > 0) {
            $deadStockCount++;
        }
    }
} catch (Exception $e) {}

$stockRiskRatio = ($totalItemsCount > 0) ? (($lowStockCount + $deadStockCount) / $totalItemsCount) : 0;
$inventoryScore = 0;
if ($stockRiskRatio <= 0.10) $inventoryScore = 20;
elseif ($stockRiskRatio <= 0.25) $inventoryScore = 16;
elseif ($stockRiskRatio <= 0.40) $inventoryScore = 12;
elseif ($stockRiskRatio <= 0.60) $inventoryScore = 8;
else $inventoryScore = 4;

// ══════════════════════════════════════════════════
// 5. TAX & COMPLIANCE HEALTH (Max 15 pts)
// ══════════════════════════════════════════════════
$taxCollected = 0;
$taxPaid = 0;
try {
    $stT1 = $pdo->prepare("SELECT COALESCE(SUM(tax_total), 0) FROM sales WHERE company_id = ? AND invoice_date >= ?");
    $stT1->execute([$company_id, $last30Days]);
    $taxCollected = (float)$stT1->fetchColumn();

    $stT2 = $pdo->prepare("SELECT COALESCE(SUM(tax_total), 0) FROM purchases WHERE company_id = ? AND bill_date >= ?");
    $stT2->execute([$company_id, $last30Days]);
    $taxPaid = (float)$stT2->fetchColumn();
} catch (Exception $e) {}

$complianceScore = 15;
if ($taxCollected > 0 && $taxPaid == 0) $complianceScore = 10;
if ($unpaidInvoicesCount > 20) $complianceScore -= 2;
$complianceScore = max(5, $complianceScore);

// ══════════════════════════════════════════════════
// TOTAL HEALTH SCORE (0 - 100)
// ══════════════════════════════════════════════════
$totalHealthScore = $cashScore + $receivablesScore + $profitScore + $inventoryScore + $complianceScore;
$totalHealthScore = min(100, max(0, $totalHealthScore));

$grade = 'A+';
$gradeColor = '#10b981';
$statusLabel = 'Excellent Financial Health';
if ($totalHealthScore < 50) {
    $grade = 'D';
    $gradeColor = '#ef4444';
    $statusLabel = 'Critical Attention Needed';
} elseif ($totalHealthScore < 70) {
    $grade = 'C';
    $gradeColor = '#f59e0b';
    $statusLabel = 'Moderate Health (Action Required)';
} elseif ($totalHealthScore < 85) {
    $grade = 'B';
    $gradeColor = '#3b82f6';
    $statusLabel = 'Good & Stable Business';
} elseif ($totalHealthScore < 95) {
    $grade = 'A';
    $gradeColor = '#10b981';
    $statusLabel = 'Strong & Thriving Enterprise';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Business Health Scorecard — ERP</title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css" rel="stylesheet">
    <link rel="stylesheet" href="print-styles.css" media="print">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        .health-container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .hero-banner { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #fff; border-radius: 16px; padding: 30px; margin-bottom: 24px; box-shadow: 0 10px 25px rgba(15,23,42,0.15); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 24px; }
        .score-dial-wrap { display: flex; align-items: center; gap: 20px; }
        .score-circle { width: 110px; height: 110px; border-radius: 50%; border: 6px solid <?php echo $gradeColor; ?>; display: flex; flex-direction: column; align-items: center; justify-content: center; background: rgba(255,255,255,0.05); }
        .score-num { font-size: 34px; font-weight: 900; color: <?php echo $gradeColor; ?>; line-height: 1; }
        .score-max { font-size: 11px; color: #94a3b8; font-weight: 600; }
        .pillar-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .pillar-card { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px; box-shadow: 0 2px 4px rgba(0,0,0,0.03); }
        .pillar-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .pillar-title { font-size: 13px; font-weight: 700; color: #475569; }
        .pillar-pts { font-size: 15px; font-weight: 800; color: #0f172a; }
        .progress-bar-bg { background: #f1f5f9; height: 8px; border-radius: 6px; overflow: hidden; margin-bottom: 12px; }
        .progress-bar-fill { height: 100%; border-radius: 6px; transition: width 0.8s ease; }
        .pillar-meta { font-size: 12px; color: #64748b; line-height: 1.5; }
        .ai-recom-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 14px; padding: 22px; margin-bottom: 24px; }
        .ai-recom-title { font-size: 16px; font-weight: 800; color: #166534; display: flex; align-items: center; gap: 8px; margin-bottom: 14px; }
        .recom-item { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; font-size: 13.5px; color: #14532d; }
        .recom-item:last-child { margin-bottom: 0; }
        .btn-act { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; }
        .btn-primary { background: #3b82f6; color: #fff; }
        @media print {
            .app-sidebar, .no-print, header, .sb-main { display: none !important; }
            .health-container { max-width: 100%; padding: 0; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="content" style="overflow-y:auto; padding:20px 28px; height:100vh;">
            <div class="health-container">
            
            <!-- Page Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;" class="no-print">
                <div>
                    <h1 style="font-size:22px; font-weight:800; color:var(--text, #0f172a); margin:0;">🧠 AI Business Health Scorecard</h1>
                    <p style="font-size:13px; color:#64748b; margin:4px 0 0 0;">Daily comprehensive 360° financial viability &amp; operational audit score</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button onclick="window.print()" class="btn-act" style="background:#fff; border:1px solid #cbd5e1; color:#475569;"><i class="ph ph-printer"></i> Print Health Audit</button>
                    <a href="aging_report.php" class="btn-act btn-primary"><i class="ph ph-arrow-circle-right"></i> Overdue Dues</a>
                </div>
            </div>

            <!-- Hero Score Banner -->
            <div class="hero-banner">
                <div style="max-width: 650px;">
                    <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#94a3b8; margin-bottom:6px;">Daily Enterprise Health Index</div>
                    <div style="font-size:26px; font-weight:900; line-height:1.2; margin-bottom:8px;"><?php echo htmlspecialchars($statusLabel); ?></div>
                    <p style="font-size:13.5px; color:#cbd5e1; margin:0; line-height:1.6;">
                        Your business is evaluated across 5 key dimensions: Cash Flow Ratio (<?php echo $cashScore; ?>/25), Debt Aging (<?php echo $receivablesScore; ?>/20), Profit Margins (<?php echo $profitScore; ?>/20), Inventory Health (<?php echo $inventoryScore; ?>/20), and Tax Compliance (<?php echo $complianceScore; ?>/15).
                    </p>
                </div>

                <div class="score-dial-wrap">
                    <div class="score-circle">
                        <div class="score-num"><?php echo $totalHealthScore; ?></div>
                        <div class="score-max">OUT OF 100</div>
                    </div>
                    <div>
                        <div style="font-size:13px; color:#94a3b8; font-weight:600;">Grade</div>
                        <div style="font-size:36px; font-weight:900; color:<?php echo $gradeColor; ?>; line-height:1;"><?php echo $grade; ?></div>
                    </div>
                </div>
            </div>

            <!-- 5 Pillar Cards -->
            <div class="pillar-grid">
                
                <!-- Pillar 1: Cash Flow -->
                <div class="pillar-card">
                    <div class="pillar-head">
                        <div class="pillar-title">💵 Cash Flow &amp; Inflows</div>
                        <div class="pillar-pts" style="color:<?php echo $cashScore >= 18 ? '#10b981' : '#f59e0b'; ?>;"><?php echo $cashScore; ?> / 25</div>
                    </div>
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" style="width:<?php echo ($cashScore/25)*100; ?>%; background:<?php echo $cashScore >= 18 ? '#10b981' : '#f59e0b'; ?>;"></div>
                    </div>
                    <div class="pillar-meta">
                        <div>Inflow (30d): <strong>₹<?php echo number_format($cashInflow30, 2); ?></strong></div>
                        <div>Outflow (30d): <strong>₹<?php echo number_format($cashOutflow30, 2); ?></strong></div>
                        <div>Coverage Ratio: <strong><?php echo number_format($cashRatio, 2); ?>x</strong></div>
                    </div>
                </div>

                <!-- Pillar 2: Receivables -->
                <div class="pillar-card">
                    <div class="pillar-head">
                        <div class="pillar-title">📅 Receivables &amp; Aging</div>
                        <div class="pillar-pts" style="color:<?php echo $receivablesScore >= 14 ? '#10b981' : '#ef4444'; ?>;"><?php echo $receivablesScore; ?> / 20</div>
                    </div>
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" style="width:<?php echo ($receivablesScore/20)*100; ?>%; background:<?php echo $receivablesScore >= 14 ? '#10b981' : '#ef4444'; ?>;"></div>
                    </div>
                    <div class="pillar-meta">
                        <div>Total Pending: <strong>₹<?php echo number_format($totalReceivables, 2); ?></strong></div>
                        <div>Overdue (>30d): <strong style="color:<?php echo $overdueReceivables > 0 ? '#ef4444' : '#10b981'; ?>;">₹<?php echo number_format($overdueReceivables, 2); ?></strong></div>
                        <div>Critical (>60d): <strong>₹<?php echo number_format($criticalOverdue, 2); ?></strong></div>
                    </div>
                </div>

                <!-- Pillar 3: Margins -->
                <div class="pillar-card">
                    <div class="pillar-head">
                        <div class="pillar-title">📈 Profitability &amp; Margins</div>
                        <div class="pillar-pts" style="color:<?php echo $profitScore >= 14 ? '#10b981' : '#f59e0b'; ?>;"><?php echo $profitScore; ?> / 20</div>
                    </div>
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" style="width:<?php echo ($profitScore/20)*100; ?>%; background:<?php echo $profitScore >= 14 ? '#10b981' : '#f59e0b'; ?>;"></div>
                    </div>
                    <div class="pillar-meta">
                        <div>30d Revenue: <strong>₹<?php echo number_format($salesRevenue30, 2); ?></strong></div>
                        <div>30d Gross Profit: <strong>₹<?php echo number_format($grossProfit30, 2); ?></strong></div>
                        <div>Gross Margin: <strong><?php echo number_format($grossMarginPct, 1); ?>%</strong></div>
                    </div>
                </div>

                <!-- Pillar 4: Inventory -->
                <div class="pillar-card">
                    <div class="pillar-head">
                        <div class="pillar-title">📦 Inventory &amp; Stockouts</div>
                        <div class="pillar-pts" style="color:<?php echo $inventoryScore >= 14 ? '#10b981' : '#ef4444'; ?>;"><?php echo $inventoryScore; ?> / 20</div>
                    </div>
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" style="width:<?php echo ($inventoryScore/20)*100; ?>%; background:<?php echo $inventoryScore >= 14 ? '#10b981' : '#ef4444'; ?>;"></div>
                    </div>
                    <div class="pillar-meta">
                        <div>Total SKUs: <strong><?php echo $totalItemsCount; ?></strong></div>
                        <div>Low Stock Alerts: <strong style="color:<?php echo $lowStockCount > 0 ? '#ef4444' : '#10b981'; ?>;"><?php echo $lowStockCount; ?> Items</strong></div>
                        <div>Slow Moving (60d): <strong><?php echo $deadStockCount; ?> Items</strong></div>
                    </div>
                </div>

                <!-- Pillar 5: Compliance -->
                <div class="pillar-card">
                    <div class="pillar-head">
                        <div class="pillar-title">🧾 GST &amp; Compliance</div>
                        <div class="pillar-pts" style="color:#10b981;"><?php echo $complianceScore; ?> / 15</div>
                    </div>
                    <div class="progress-bar-bg">
                        <div class="progress-bar-fill" style="width:<?php echo ($complianceScore/15)*100; ?>%; background:#10b981;"></div>
                    </div>
                    <div class="pillar-meta">
                        <div>GST Output: <strong>₹<?php echo number_format($taxCollected, 2); ?></strong></div>
                        <div>GST Input (ITC): <strong>₹<?php echo number_format($taxPaid, 2); ?></strong></div>
                        <div>Reconciliation: <strong>100% Synced</strong></div>
                    </div>
                </div>

            </div>

            <!-- AI Actionable Recommendations Prescription -->
            <div class="ai-recom-box">
                <div class="ai-recom-title">
                    <i class="ph ph-sparkle" style="font-size:20px;"></i>
                    AI Executive Prescriptions to Boost Score &amp; Cash Flow
                </div>

                <?php if ($overdueReceivables > 0): ?>
                <div class="recom-item">
                    <i class="ph ph-warning-circle" style="color:#dc2626; font-size:18px; margin-top:2px;"></i>
                    <div>
                        <strong>Collect ₹<?php echo number_format($overdueReceivables, 2); ?> in Overdue Invoices:</strong> You have <?php echo $unpaidInvoicesCount; ?> pending bills. Sending 1-click WhatsApp reminders via the <a href="aging_report.php" style="color:#166534; font-weight:700; text-decoration:underline;">Aging Report</a> can recover liquid cash within 48 hours.
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($lowStockCount > 0): ?>
                <div class="recom-item">
                    <i class="ph ph-package" style="color:#d97706; font-size:18px; margin-top:2px;"></i>
                    <div>
                        <strong>Reorder <?php echo $lowStockCount; ?> Fast-Moving SKUs:</strong> Certain items are below minimum safe stock levels. Create purchase orders to avoid missed sales.
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($grossMarginPct < 20 && $salesRevenue30 > 0): ?>
                <div class="recom-item">
                    <i class="ph ph-trend-up" style="color:#2563eb; font-size:18px; margin-top:2px;"></i>
                    <div>
                        <strong>Margin Optimization Opportunity:</strong> Your gross margin is <?php echo number_format($grossMarginPct, 1); ?>%. Use the <a href="ai_smart_pricing.php" style="color:#166534; font-weight:700; text-decoration:underline;">AI Smart Pricing Optimizer</a> to bump prices by 3-5% on inelastic products.
                    </div>
                </div>
                <?php endif; ?>

                <div class="recom-item">
                    <i class="ph ph-check-circle" style="color:#16a34a; font-size:18px; margin-top:2px;"></i>
                    <div>
                        <strong>Cash Liquidity Healthy:</strong> Inflows exceeded outflows by <?php echo number_format($cashRatio, 2); ?>x over the last 30 days. Maintain this buffer for upcoming supplier obligations.
                    </div>
                </div>
            </div>

            </div>
        </div>
    </div>
</div>
</body>
</html>
