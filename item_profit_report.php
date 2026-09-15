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
$activePage = 'reports';
$currentPage = 'item_profit_report.php';

// ── Date Range Filter ──
$preset = $_GET['preset'] ?? 'this_month';
$today = date('Y-m-d');

switch ($preset) {
    case 'today':
        $from = $today;
        $to = $today;
        break;
    case 'this_week':
        $from = date('Y-m-d', strtotime('monday this week'));
        $to = $today;
        break;
    case 'last_month':
        $from = date('Y-m-01', strtotime('first day of last month'));
        $to = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'this_quarter':
        $month = (int)date('m');
        $quarterMonth = floor(($month - 1) / 3) * 3 + 1;
        $from = date('Y') . '-' . str_pad($quarterMonth, 2, '0', STR_PAD_LEFT) . '-01';
        $to = $today;
        break;
    case 'this_year':
        $from = date('Y-01-01');
        $to = $today;
        break;
    case 'this_fy':
        $month = (int)date('m');
        $year = (int)date('Y');
        $fyStartYear = ($month < 4) ? $year - 1 : $year;
        $from = $fyStartYear . '-04-01';
        $to = $today;
        break;
    case 'custom':
        $from = $_GET['from'] ?? date('Y-m-01');
        $to = $_GET['to'] ?? $today;
        break;
    case 'this_month':
    default:
        $preset = 'this_month';
        $from = date('Y-m-01');
        $to = $today;
        break;
}

if (!strtotime($from)) $from = date('Y-m-01');
if (!strtotime($to)) $to = $today;
if (strtotime($from) > strtotime($to)) { $tmp = $from; $from = $to; $to = $tmp; }

$sortBy = $_GET['sort'] ?? 'profit_desc';

// ── Fetch Item Profitability Data ──
$itemStats = [];
$totalRevenue = 0;
$totalCogs = 0;
$totalGrossProfit = 0;

try {
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(si.item_id, 0) AS item_id,
            si.item_name,
            COALESCE(i.item_code, '') AS item_code,
            COALESCE(i.unit, si.unit, 'PCS') AS unit,
            COALESCE(i.purchase_price, 0) AS master_cost_price,
            SUM(si.qty) AS total_qty_sold,
            SUM(si.row_amount) AS total_revenue
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        LEFT JOIN items i ON si.item_id = i.id
        WHERE s.company_id = ? AND s.invoice_date BETWEEN ? AND ?
        GROUP BY si.item_id, si.item_name
    ");
    $stmt->execute([$company_id, $from, $to]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $qty = (float)$r['total_qty_sold'];
        $rev = (float)$r['total_revenue'];
        $costRate = (float)$r['master_cost_price'];

        // Fallback: If master cost is 0, check average purchase price
        if ($costRate <= 0 && (int)$r['item_id'] > 0) {
            try {
                $puStmt = $pdo->prepare("SELECT AVG(price_per_unit) FROM purchase_items WHERE item_id = ?");
                $puStmt->execute([(int)$r['item_id']]);
                $costRate = (float)$puStmt->fetchColumn();
            } catch (Exception $e) {}
        }

        $cogs = $qty * $costRate;
        $profit = $rev - $cogs;
        $marginPct = ($rev > 0) ? ($profit / $rev) * 100 : 0;
        $avgSaleRate = ($qty > 0) ? ($rev / $qty) : 0;

        $totalRevenue += $rev;
        $totalCogs += $cogs;
        $totalGrossProfit += $profit;

        $itemStats[] = [
            'item_id' => $r['item_id'],
            'item_name' => $r['item_name'],
            'item_code' => $r['item_code'],
            'unit' => $r['unit'],
            'qty_sold' => $qty,
            'avg_sale_rate' => $avgSaleRate,
            'cost_rate' => $costRate,
            'total_revenue' => $rev,
            'total_cogs' => $cogs,
            'gross_profit' => $profit,
            'margin_pct' => $marginPct
        ];
    }

    // Sort items
    usort($itemStats, function($a, $b) use ($sortBy) {
        if ($sortBy === 'profit_desc') return $b['gross_profit'] <=> $a['gross_profit'];
        if ($sortBy === 'profit_asc') return $a['gross_profit'] <=> $b['gross_profit'];
        if ($sortBy === 'revenue_desc') return $b['total_revenue'] <=> $a['total_revenue'];
        if ($sortBy === 'qty_desc') return $b['qty_sold'] <=> $a['qty_sold'];
        if ($sortBy === 'margin_desc') return $b['margin_pct'] <=> $a['margin_pct'];
        return 0;
    });

} catch (Exception $e) {
    $itemStats = [];
}

$overallMargin = ($totalRevenue > 0) ? ($totalGrossProfit / $totalRevenue) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Item-wise Profitability Report — ERP</title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css" rel="stylesheet">
    <link rel="stylesheet" href="print-styles.css" media="print">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        .profit-container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .grid-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .card-stat { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .stat-label { font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-val { font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px; }
        .filter-bar { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 14px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
        .profit-table { width: 100%; border-collapse: separate; border-spacing: 0; background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; overflow: hidden; }
        .profit-table th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; padding: 14px 16px; border-bottom: 1px solid var(--border, #e2e8f0); text-align: left; }
        .profit-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; color: #1e293b; }
        .profit-table tr:hover td { background: #f8fafc; }
        .profit-table tr:last-child td { border-bottom: none; }
        .btn-act { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; }
        .btn-primary { background: #3b82f6; color: #fff; }
        .btn-primary:hover { background: #2563eb; }
        .margin-badge { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .m-high { background: #dcfce7; color: #166534; }
        .m-med { background: #e0f2fe; color: #0369a1; }
        .m-low { background: #fef3c7; color: #92400e; }
        .m-loss { background: #fee2e2; color: #991b1b; }
        @media print {
            .app-sidebar, .filter-bar, .no-print, header, .sb-main { display: none !important; }
            .profit-container { max-width: 100%; padding: 0; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="content" style="overflow-y:auto; padding:20px 28px; height:100vh;">
            <div class="profit-container">
            
            <!-- Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;" class="no-print">
                <div>
                    <h1 style="font-size:22px; font-weight:800; color:var(--text, #0f172a); margin:0;">🎯 Item-wise Profitability &amp; Margins</h1>
                    <p style="font-size:13px; color:#64748b; margin:4px 0 0 0;">Product-level sales revenue, cost of goods sold (COGS) and gross margin percentage</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button onclick="window.print()" class="btn-act" style="background:#fff; border:1px solid #cbd5e1; color:#475569;"><i class="ph ph-printer"></i> Print Report</button>
                    <a href="ai_smart_pricing.php" class="btn-act btn-primary"><i class="ph ph-brain"></i> AI Smart Pricing</a>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-bar no-print">
                <form method="GET" action="item_profit_report.php" style="display:flex; flex-wrap:wrap; align-items:center; gap:12px; width:100%;">
                    
                    <!-- Period Filter -->
                    <div style="flex: 1; min-width: 150px;">
                        <label style="font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">PERIOD</label>
                        <select name="preset" onchange="this.form.submit()" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:600; font-size:13.5px; background:var(--card-bg, #fff);">
                            <option value="today" <?php echo $preset==='today'?'selected':''; ?>>Today</option>
                            <option value="this_week" <?php echo $preset==='this_week'?'selected':''; ?>>This Week</option>
                            <option value="this_month" <?php echo $preset==='this_month'?'selected':''; ?>>This Month</option>
                            <option value="last_month" <?php echo $preset==='last_month'?'selected':''; ?>>Last Month</option>
                            <option value="this_quarter" <?php echo $preset==='this_quarter'?'selected':''; ?>>This Quarter</option>
                            <option value="this_fy" <?php echo $preset==='this_fy'?'selected':''; ?>>This Financial Year</option>
                            <option value="custom" <?php echo $preset==='custom'?'selected':''; ?>>Custom Range</option>
                        </select>
                    </div>

                    <!-- Sort Filter -->
                    <div style="flex: 1; min-width: 170px;">
                        <label style="font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">SORT BY</label>
                        <select name="sort" onchange="this.form.submit()" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:600; font-size:13.5px; background:var(--card-bg, #fff);">
                            <option value="profit_desc" <?php echo $sortBy==='profit_desc'?'selected':''; ?>>Highest Profit (₹)</option>
                            <option value="margin_desc" <?php echo $sortBy==='margin_desc'?'selected':''; ?>>Highest Margin (%)</option>
                            <option value="revenue_desc" <?php echo $sortBy==='revenue_desc'?'selected':''; ?>>Highest Sales Revenue</option>
                            <option value="qty_desc" <?php echo $sortBy==='qty_desc'?'selected':''; ?>>Highest Sold Volume</option>
                            <option value="profit_asc" <?php echo $sortBy==='profit_asc'?'selected':''; ?>>Lowest / Negative Profit</option>
                        </select>
                    </div>

                    <!-- Date Range Inputs -->
                    <div style="display:flex; gap:8px; align-items:flex-end;">
                        <div>
                            <label style="font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">FROM</label>
                            <input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>" style="height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 10px; font-size:13px;">
                        </div>
                        <div>
                            <label style="font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">TO</label>
                            <input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>" style="height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 10px; font-size:13px;">
                        </div>
                        <button type="submit" class="btn-act btn-primary" style="height:40px;"><i class="ph ph-magnifying-glass"></i> View</button>
                    </div>
                </form>
            </div>

            <!-- KPI Metric Cards -->
            <div class="grid-stats">
                <div class="card-stat">
                    <div class="stat-label">Total Sales Revenue</div>
                    <div class="stat-val" style="color:#2563eb;">₹<?php echo number_format($totalRevenue, 2); ?></div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Invoiced Product Sales</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Cost of Goods (COGS)</div>
                    <div class="stat-val" style="color:#dc2626;">₹<?php echo number_format($totalCogs, 2); ?></div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Purchase Cost Base</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Total Gross Profit</div>
                    <div class="stat-val" style="color:<?php echo $totalGrossProfit >= 0 ? '#16a34a' : '#dc2626'; ?>;">
                        ₹<?php echo number_format($totalGrossProfit, 2); ?>
                    </div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Revenue minus Cost</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Overall Margin %</div>
                    <div class="stat-val" style="color:<?php echo $overallMargin >= 20 ? '#16a34a' : ($overallMargin >= 10 ? '#2563eb' : '#d97706'); ?>;">
                        <?php echo number_format($overallMargin, 1); ?>%
                    </div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Average Return on Sales</div>
                </div>
            </div>

            <!-- Table -->
            <div style="background:var(--card-bg, #fff); border-radius:12px; overflow:hidden; border:1px solid var(--border, #e2e8f0);">
                <div style="padding:16px 20px; border-bottom:1px solid var(--border, #e2e8f0); display:flex; justify-content:space-between; align-items:center;">
                    <div style="font-size:15px; font-weight:700; color:#0f172a;">
                        Item Profit Breakdown: <span style="color:#3b82f6;"><?php echo date('d M Y', strtotime($from)); ?></span> to <span style="color:#3b82f6;"><?php echo date('d M Y', strtotime($to)); ?></span>
                    </div>
                    <div style="font-size:12px; color:#64748b;">Unique Items Sold: <strong><?php echo count($itemStats); ?></strong></div>
                </div>

                <div style="overflow-x:auto;">
                    <table class="profit-table">
                        <thead>
                            <tr>
                                <th>Item Details</th>
                                <th style="text-align:right;">Qty Sold</th>
                                <th style="text-align:right;">Avg Sell Price</th>
                                <th style="text-align:right;">Cost Price</th>
                                <th style="text-align:right;">Total Revenue</th>
                                <th style="text-align:right;">Total COGS</th>
                                <th style="text-align:right;">Gross Profit</th>
                                <th style="text-align:center;">Margin %</th>
                                <th style="text-align:center;" class="no-print">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($itemStats)): ?>
                            <tr>
                                <td colspan="9" style="text-align:center; padding:40px; color:#94a3b8;">
                                    <i class="ph ph-chart-donut" style="font-size:36px; display:block; margin-bottom:8px;"></i>
                                    No item sales recorded in this period.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($itemStats as $it): 
                                $mClass = 'm-high';
                                if ($it['margin_pct'] < 0) $mClass = 'm-loss';
                                elseif ($it['margin_pct'] < 10) $mClass = 'm-low';
                                elseif ($it['margin_pct'] < 25) $mClass = 'm-med';
                            ?>
                            <tr>
                                <td>
                                    <div style="font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($it['item_name']); ?></div>
                                    <?php if (!empty($it['item_code'])): ?>
                                        <div style="font-size:11.5px; color:#64748b;">Code: <?php echo htmlspecialchars($it['item_code']); ?></div>
                                    <?php endif; ?>
                                </td>
                                
                                <td style="text-align:right; font-weight:700; color:#0f172a;">
                                    <?php echo number_format($it['qty_sold'], 2); ?> <span style="font-size:11px; color:#64748b;"><?php echo htmlspecialchars($it['unit']); ?></span>
                                </td>

                                <td style="text-align:right; color:#2563eb; font-weight:600;">
                                    ₹<?php echo number_format($it['avg_sale_rate'], 2); ?>
                                </td>

                                <td style="text-align:right; color:#64748b;">
                                    ₹<?php echo number_format($it['cost_rate'], 2); ?>
                                </td>

                                <td style="text-align:right; font-weight:700; color:#0f172a;">
                                    ₹<?php echo number_format($it['total_revenue'], 2); ?>
                                </td>

                                <td style="text-align:right; color:#dc2626;">
                                    ₹<?php echo number_format($it['total_cogs'], 2); ?>
                                </td>

                                <td style="text-align:right; font-weight:800; font-size:14px; color:<?php echo $it['gross_profit'] >= 0 ? '#16a34a' : '#dc2626'; ?>;">
                                    ₹<?php echo number_format($it['gross_profit'], 2); ?>
                                </td>

                                <td style="text-align:center;">
                                    <span class="margin-badge <?php echo $mClass; ?>">
                                        <?php echo number_format($it['margin_pct'], 1); ?>%
                                    </span>
                                </td>

                                <td style="text-align:center;" class="no-print">
                                    <?php if ($it['item_id'] > 0): ?>
                                    <a href="stock_ledger.php?item_id=<?php echo $it['item_id']; ?>" class="btn-act" style="background:#f1f5f9; color:#475569; padding:4px 8px; font-size:11.5px;" title="View Stock Ledger"><i class="ph ph-notebook"></i> Stock</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Footer -->
                            <tr style="background:#f1f5f9; font-weight:800; border-top:2px solid #cbd5e1;">
                                <td style="text-transform:uppercase; font-size:12px; letter-spacing:0.5px;">Grand Total</td>
                                <td colspan="3"></td>
                                <td style="text-align:right; color:#2563eb; font-size:15px;">₹<?php echo number_format($totalRevenue, 2); ?></td>
                                <td style="text-align:right; color:#dc2626; font-size:15px;">₹<?php echo number_format($totalCogs, 2); ?></td>
                                <td style="text-align:right; color:#16a34a; font-size:16px;">₹<?php echo number_format($totalGrossProfit, 2); ?></td>
                                <td style="text-align:center; color:#0f172a; font-size:15px;"><?php echo number_format($overallMargin, 1); ?>%</td>
                                <td class="no-print"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
