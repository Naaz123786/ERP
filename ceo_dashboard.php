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
$currentPage = 'ceo_dashboard.php';

$today = date('Y-m-d');
$thisMonthStart = date('Y-m-01');

// ══════════════════════════════════════════════════
// 1. Executive Metric Summary Cards
// ══════════════════════════════════════════════════
$monthSales = 0;
$monthCashInflow = 0;
$totalReceivables = 0;
$inventoryValuation = 0;

try {
    // This month sales
    $st1 = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE company_id = ? AND invoice_date >= ?");
    $st1->execute([$company_id, $thisMonthStart]);
    $monthSales = (float)$st1->fetchColumn();

    // This month collections
    $st2 = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM sales WHERE company_id = ? AND invoice_date >= ?");
    $st2->execute([$company_id, $thisMonthStart]);
    $paidS = (float)$st2->fetchColumn();

    $st3 = $pdo->prepare("SELECT COALESCE(SUM(total_received), 0) FROM payments_in WHERE company_id = ? AND payment_date >= ?");
    $st3->execute([$company_id, $thisMonthStart]);
    $paidP = (float)$st3->fetchColumn();
    $monthCashInflow = $paidS + $paidP;

    // Total outstanding receivables
    $st4 = $pdo->prepare("SELECT COALESCE(SUM(total_amount - paid_amount), 0) FROM sales WHERE company_id = ? AND (total_amount - paid_amount) > 0.01");
    $st4->execute([$company_id]);
    $totalReceivables = (float)$st4->fetchColumn();

    // Total stock valuation
    $st5 = $pdo->prepare("SELECT COALESCE(SUM(opening_qty * purchase_price), 0) FROM items WHERE company_id = ?");
    $st5->execute([$company_id]);
    $inventoryValuation = (float)$st5->fetchColumn();
} catch (Exception $e) {}

// ══════════════════════════════════════════════════
// 2. Last 6 Months Sales & Cash Inflow Trend
// ══════════════════════════════════════════════════
$monthsLabels = [];
$monthlySalesData = [];
$monthlyInflowData = [];

for ($i = 5; $i >= 0; $i--) {
    $mStart = date('Y-m-01', strtotime("-$i months"));
    $mEnd = date('Y-m-t', strtotime("-$i months"));
    $mLabel = date('M Y', strtotime($mStart));
    $monthsLabels[] = $mLabel;

    try {
        $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0), COALESCE(SUM(paid_amount), 0) FROM sales WHERE company_id = ? AND invoice_date BETWEEN ? AND ?");
        $st->execute([$company_id, $mStart, $mEnd]);
        $row = $st->fetch(PDO::FETCH_NUM);
        $sAmt = (float)$row[0];
        $pAmt = (float)$row[1];

        $stIn = $pdo->prepare("SELECT COALESCE(SUM(total_received), 0) FROM payments_in WHERE company_id = ? AND payment_date BETWEEN ? AND ?");
        $stIn->execute([$company_id, $mStart, $mEnd]);
        $inRec = (float)$stIn->fetchColumn();

        $monthlySalesData[] = $sAmt;
        $monthlyInflowData[] = ($pAmt + $inRec);
    } catch (Exception $e) {
        $monthlySalesData[] = 0;
        $monthlyInflowData[] = 0;
    }
}

// ══════════════════════════════════════════════════
// 3. Top 8 Customers by Revenue
// ══════════════════════════════════════════════════
$topCustomerNames = [];
$topCustomerRevenues = [];

try {
    $stTopP = $pdo->prepare("
        SELECT p.party_name, COALESCE(SUM(s.total_amount), 0) AS rev
        FROM sales s
        JOIN parties p ON s.party_id = p.id
        WHERE s.company_id = ?
        GROUP BY p.id, p.party_name
        ORDER BY rev DESC
        LIMIT 8
    ");
    $stTopP->execute([$company_id]);
    $pRows = $stTopP->fetchAll(PDO::FETCH_ASSOC);
    foreach ($pRows as $pr) {
        $topCustomerNames[] = $pr['party_name'];
        $topCustomerRevenues[] = (float)$pr['rev'];
    }
} catch (Exception $e) {}

// ══════════════════════════════════════════════════
// 4. Top 6 Products by Profit
// ══════════════════════════════════════════════════
$topProductNames = [];
$topProductProfits = [];

try {
    $stTopProd = $pdo->prepare("
        SELECT si.item_name, COALESCE(SUM(si.row_amount - (si.qty * COALESCE(i.purchase_price, 0))), 0) AS profit
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        LEFT JOIN items i ON si.item_id = i.id
        WHERE s.company_id = ?
        GROUP BY si.item_id, si.item_name
        ORDER BY profit DESC
        LIMIT 6
    ");
    $stTopProd->execute([$company_id]);
    $prodRows = $stTopProd->fetchAll(PDO::FETCH_ASSOC);
    foreach ($prodRows as $pdr) {
        $topProductNames[] = $pdr['item_name'];
        $topProductProfits[] = max(0, (float)$pdr['profit']);
    }
} catch (Exception $e) {}

// ══════════════════════════════════════════════════
// 5. Debt Aging Distribution Buckets
// ══════════════════════════════════════════════════
$agingBuckets = [0, 0, 0, 0]; // [0-30, 31-60, 61-90, 90+]
try {
    $stAge = $pdo->prepare("SELECT (total_amount - paid_amount) AS pending, DATEDIFF(?, invoice_date) AS age_days FROM sales WHERE company_id = ? AND (total_amount - paid_amount) > 0.01");
    $stAge->execute([$today, $company_id]);
    $agRows = $stAge->fetchAll(PDO::FETCH_ASSOC);
    foreach ($agRows as $ar) {
        $p = (float)$ar['pending'];
        $d = (int)$ar['age_days'];
        if ($d <= 30) $agingBuckets[0] += $p;
        elseif ($d <= 60) $agingBuckets[1] += $p;
        elseif ($d <= 90) $agingBuckets[2] += $p;
        else $agingBuckets[3] += $p;
    }
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CEO &amp; Executive Command Center — ERP</title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css" rel="stylesheet">
    <link rel="stylesheet" href="print-styles.css" media="print">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .ceo-container { max-width: 1350px; margin: 0 auto; padding: 20px; }
        .grid-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .card-kpi { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 14px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.03); }
        .kpi-title { font-size: 12px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .kpi-val { font-size: 24px; font-weight: 900; color: #0f172a; margin-top: 4px; }
        .charts-grid-2 { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 24px; }
        .charts-grid-equal { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; }
        @media(max-width: 900px) {
            .charts-grid-2, .charts-grid-equal { grid-template-columns: 1fr; }
        }
        .chart-box { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 14px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.03); }
        .chart-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .chart-title { font-size: 15px; font-weight: 800; color: #0f172a; }
        .btn-act { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; }
        .btn-primary { background: #3b82f6; color: #fff; }
        .quick-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 24px; }
        @media print {
            .app-sidebar, .no-print, header, .sb-main, .quick-bar { display: none !important; }
            .ceo-container { max-width: 100%; padding: 0; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="content" style="overflow-y:auto; padding:20px 28px; height:100vh;">
            <div class="ceo-container">
            
            <!-- Page Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;" class="no-print">
                <div>
                    <h1 style="font-size:22px; font-weight:800; color:var(--text, #0f172a); margin:0;">📊 CEO &amp; Executive Command Center</h1>
                    <p style="font-size:13px; color:#64748b; margin:4px 0 0 0;">Real-time business performance analytics, cash flow trajectories &amp; customer intelligence</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button onclick="window.print()" class="btn-act" style="background:#fff; border:1px solid #cbd5e1; color:#475569;"><i class="ph ph-printer"></i> Print Executive Summary</button>
                    <a href="business_health_score.php" class="btn-act btn-primary"><i class="ph ph-sparkle"></i> Business Health Score</a>
                </div>
            </div>

            <!-- Quick Action Command Bar -->
            <div class="quick-bar no-print">
                <a href="sale_invoice_new.php" class="btn-act" style="background:#2563eb; color:#fff;"><i class="ph ph-plus-circle"></i> New Invoice</a>
                <a href="payment_in_new.php" class="btn-act" style="background:#16a34a; color:#fff;"><i class="ph ph-arrow-down-left"></i> Receive Payment</a>
                <a href="day_book.php" class="btn-act" style="background:#8b5cf6; color:#fff;"><i class="ph ph-notebook"></i> Day Book</a>
                <a href="aging_report.php" class="btn-act" style="background:#ef4444; color:#fff;"><i class="ph ph-clock-countdown"></i> Overdue Dues</a>
                <a href="kpi_scorecard.php" class="btn-act" style="background:#0ea5e9; color:#fff;"><i class="ph ph-target"></i> KPI Scorecard</a>
            </div>

            <!-- Metric KPI Summary Cards -->
            <div class="grid-kpi">
                <div class="card-kpi">
                    <div class="kpi-title">Monthly Gross Sales</div>
                    <div class="kpi-val" style="color:#2563eb;">₹<?php echo number_format($monthSales, 2); ?></div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Invoiced in <?php echo date('F'); ?></div>
                </div>

                <div class="card-kpi">
                    <div class="kpi-title">Monthly Cash Recovery</div>
                    <div class="kpi-val" style="color:#10b981;">₹<?php echo number_format($monthCashInflow, 2); ?></div>
                    <div style="font-size:11.5px; color:#10b981; margin-top:4px;">Collected in <?php echo date('F'); ?></div>
                </div>

                <div class="card-kpi">
                    <div class="kpi-title">Outstanding Receivables</div>
                    <div class="kpi-val" style="color:#dc2626;">₹<?php echo number_format($totalReceivables, 2); ?></div>
                    <div style="font-size:11.5px; color:#dc2626; margin-top:4px;">Pending Market Dues</div>
                </div>

                <div class="card-kpi">
                    <div class="kpi-title">Estimated Stock Valuation</div>
                    <div class="kpi-val" style="color:#0f172a;">₹<?php echo number_format($inventoryValuation, 2); ?></div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Physical Goods Base</div>
                </div>
            </div>

            <!-- Row 1 Charts: Monthly Trend + Aging Distribution -->
            <div class="charts-grid-2">
                
                <!-- Chart 1: 6 Month Revenue & Inflow Trend -->
                <div class="chart-box">
                    <div class="chart-head">
                        <div class="chart-title">📈 Monthly Sales vs Cash Recovery Trend (6 Months)</div>
                    </div>
                    <div style="height: 280px; position: relative;">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>

                <!-- Chart 2: Debt Aging Distribution -->
                <div class="chart-box">
                    <div class="chart-head">
                        <div class="chart-title">⏳ Receivables Aging Breakdown</div>
                    </div>
                    <div style="height: 280px; position: relative;">
                        <canvas id="agingChart"></canvas>
                    </div>
                </div>

            </div>

            <!-- Row 2 Charts: Top Customers + Top Margin Products -->
            <div class="charts-grid-equal">
                
                <!-- Chart 3: Top Revenue Customers -->
                <div class="chart-box">
                    <div class="chart-head">
                        <div class="chart-title">👑 Top Revenue Generating Clients</div>
                    </div>
                    <div style="height: 280px; position: relative;">
                        <canvas id="customerChart"></canvas>
                    </div>
                </div>

                <!-- Chart 4: Top Profit Products -->
                <div class="chart-box">
                    <div class="chart-head">
                        <div class="chart-title">💎 Most Profitable Product Lines</div>
                    </div>
                    <div style="height: 280px; position: relative;">
                        <canvas id="productChart"></canvas>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Chart 1: Sales vs Cash Trend
const ctxTrend = document.getElementById('trendChart').getContext('2d');
new Chart(ctxTrend, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($monthsLabels); ?>,
        datasets: [
            {
                label: 'Invoiced Sales (₹)',
                data: <?php echo json_encode($monthlySalesData); ?>,
                backgroundColor: 'rgba(59, 130, 246, 0.85)',
                borderRadius: 6
            },
            {
                label: 'Cash Recovered (₹)',
                data: <?php echo json_encode($monthlyInflowData); ?>,
                backgroundColor: 'rgba(16, 185, 129, 0.85)',
                borderRadius: 6
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top', labels: { font: { weight: 'bold' } } }
        },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
            x: { grid: { display: false } }
        }
    }
});

// Chart 2: Aging Doughnut
const ctxAging = document.getElementById('agingChart').getContext('2d');
new Chart(ctxAging, {
    type: 'doughnut',
    data: {
        labels: ['0-30 Days (Current)', '31-60 Days', '61-90 Days', '90+ Days (Critical)'],
        datasets: [{
            data: <?php echo json_encode($agingBuckets); ?>,
            backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
        }
    }
});

// Chart 3: Top Customers Bar
const ctxCust = document.getElementById('customerChart').getContext('2d');
new Chart(ctxCust, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($topCustomerNames); ?>,
        datasets: [{
            label: 'Total Revenue (₹)',
            data: <?php echo json_encode($topCustomerRevenues); ?>,
            backgroundColor: '#6366f1',
            borderRadius: 6
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, grid: { color: '#f1f5f9' } },
            y: { grid: { display: false } }
        }
    }
});

// Chart 4: Top Profit Products Pie
const ctxProd = document.getElementById('productChart').getContext('2d');
new Chart(ctxProd, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode($topProductNames); ?>,
        datasets: [{
            data: <?php echo json_encode($topProductProfits); ?>,
            backgroundColor: ['#3b82f6', '#10b981', '#8b5cf6', '#f59e0b', '#06b6d4', '#ec4899']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
        }
    }
});
</script>
</body>
</html>
