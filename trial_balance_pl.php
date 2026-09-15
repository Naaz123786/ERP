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

// Calculate live financial figures from sales, purchases, and expenses
$stmtSales = $pdo->prepare("SELECT SUM(total_amount) AS total_sales, SUM(paid_amount) AS paid_sales FROM sales WHERE company_id = ?");
$stmtSales->execute([$company_id]);
$salesData = $stmtSales->fetch(PDO::FETCH_ASSOC);
$totalSales = (float)($salesData['total_sales'] ?? 0);
$receivedSales = (float)($salesData['paid_sales'] ?? 0);

$stmtPur = $pdo->prepare("SELECT SUM(total_amount) AS total_purchases FROM purchases WHERE company_id = ?");
$stmtPur->execute([$company_id]);
$totalPurchases = (float)($stmtPur->fetchColumn() ?? 0);

$stmtExp = $pdo->prepare("SELECT SUM(total_amount) AS total_expenses FROM expenses WHERE company_id = ?");
$stmtExp->execute([$company_id]);
$totalExpenses = (float)($stmtExp->fetchColumn() ?? 0);

$grossProfit = max(0, $totalSales - $totalPurchases);
$netProfit = $grossProfit - $totalExpenses;

// Ledger Accounts for Trial Balance
$trialBalance = [
    ['account' => 'Sales Revenue Account',     'debit' => 0,              'credit' => $totalSales,     'group' => 'Income'],
    ['account' => 'Purchase Account',          'debit' => $totalPurchases, 'credit' => 0,               'group' => 'Direct Expense'],
    ['account' => 'Operating Expenses Account','debit' => $totalExpenses,  'credit' => 0,               'group' => 'Indirect Expense'],
    ['account' => 'Sundry Debtors (Customers)','debit' => max(0, $totalSales - $receivedSales), 'credit' => 0, 'group' => 'Current Asset'],
    ['account' => 'Cash & Bank Balances',      'debit' => $receivedSales,  'credit' => 0,               'group' => 'Current Asset'],
];

$totalDebit = 0;
$totalCredit = 0;
foreach ($trialBalance as $row) {
    $totalDebit += $row['debit'];
    $totalCredit += $row['credit'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Live Trial Balance & Profit & Loss Statement — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .report-wrapper { padding: 24px; max-width: 1200px; margin: 0 auto; }
        .report-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 24px; margin-bottom: 24px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 18px; text-align: center; }
        .stat-val { font-size: 24px; font-weight: 800; color: #2563eb; margin-top: 4px; }
        .stat-lbl { font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .table-custom { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .table-custom th { background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; text-transform: uppercase; padding: 12px 16px; border-bottom: 2px solid #cbd5e1; text-align: left; }
        .table-custom td { padding: 12px 16px; font-size: 13.5px; border-bottom: 1px solid #e2e8f0; }
        .total-tr { background: #f8fafc; font-weight: 800; border-top: 2px solid #94a3b8; border-bottom: 2px solid #94a3b8; }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Financial Reports &gt; Trial Balance & Profit & Loss Statement</div>
            <div class="topbar-actions">
                <button onclick="window.print()" class="btn btn-outline">🖨 Print Financial Statements</button>
            </div>
        </div>

        <div class="content">
            <div class="report-wrapper">
                
                <!-- SUMMARY METRICS -->
                <div class="grid-4" style="margin-bottom: 24px;">
                    <div class="stat-box">
                        <div class="stat-lbl">Gross Sales Revenue</div>
                        <div class="stat-val" style="color: #2563eb;">₹<?php echo number_format($totalSales, 2); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl">Gross Purchases</div>
                        <div class="stat-val" style="color: #db2777;">₹<?php echo number_format($totalPurchases, 2); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl">Gross Profit</div>
                        <div class="stat-val" style="color: #059669;">₹<?php echo number_format($grossProfit, 2); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl">Net Profit / Loss</div>
                        <div class="stat-val" style="color: <?php echo $netProfit >= 0 ? '#16a34a' : '#dc2626'; ?>;">
                            ₹<?php echo number_format($netProfit, 2); ?>
                        </div>
                    </div>
                </div>

                <div class="grid-2">
                    
                    <!-- PROFIT & LOSS STATEMENT -->
                    <div class="report-card">
                        <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-file-invoice-dollar me-2" style="color: #16a34a;"></i> Profit & Loss Account</h3>
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Particulars</th>
                                    <th style="text-align: right;">Amount (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td style="font-weight: 700; color: #16a34a;">Sales Revenue (Income)</td>
                                    <td style="text-align: right; font-weight: 700; color: #16a34a;">₹<?php echo number_format($totalSales, 2); ?></td>
                                </tr>
                                <tr>
                                    <td style="color: #db2777;">Less: Purchases (Cost of Goods Sold)</td>
                                    <td style="text-align: right; color: #db2777;">(₹<?php echo number_format($totalPurchases, 2); ?>)</td>
                                </tr>
                                <tr style="background: #f0fdf4; font-weight: 800;">
                                    <td>GROSS PROFIT</td>
                                    <td style="text-align: right; color: #059669;">₹<?php echo number_format($grossProfit, 2); ?></td>
                                </tr>
                                <tr>
                                    <td style="color: #d97706;">Less: Indirect Operating Expenses</td>
                                    <td style="text-align: right; color: #d97706;">(₹<?php echo number_format($totalExpenses, 2); ?>)</td>
                                </tr>
                                <tr class="total-tr">
                                    <td style="font-size: 14px;">NET PROFIT BEFORE TAX</td>
                                    <td style="text-align: right; font-size: 15px; color: <?php echo $netProfit >= 0 ? '#16a34a' : '#dc2626'; ?>;">
                                        ₹<?php echo number_format($netProfit, 2); ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- TRIAL BALANCE STATEMENT -->
                    <div class="report-card">
                        <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-scale-balanced me-2" style="color: #2563eb;"></i> Trial Balance Ledger Summary</h3>
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Ledger Account</th>
                                    <th style="text-align: right;">Debit (Dr)</th>
                                    <th style="text-align: right;">Credit (Cr)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($trialBalance as $tb): ?>
                                <tr>
                                    <td style="font-weight: 600; color: #1e293b;"><?php echo htmlspecialchars($tb['account']); ?></td>
                                    <td style="text-align: right; font-weight: 700; color: #2563eb;"><?php echo $tb['debit'] > 0 ? '₹'.number_format($tb['debit'], 2) : '-'; ?></td>
                                    <td style="text-align: right; font-weight: 700; color: #dc2626;"><?php echo $tb['credit'] > 0 ? '₹'.number_format($tb['credit'], 2) : '-'; ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="total-tr">
                                    <td>TOTAL BALANCE</td>
                                    <td style="text-align: right; color: #2563eb;">₹<?php echo number_format($totalDebit, 2); ?></td>
                                    <td style="text-align: right; color: #dc2626;">₹<?php echo number_format($totalCredit, 2); ?></td>
                                </tr>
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
