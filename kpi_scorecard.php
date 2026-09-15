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
$currentPage = 'kpi_scorecard.php';

// Auto-create business_goals table if missing
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `business_goals` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `company_id` INT NOT NULL,
      `month_year` VARCHAR(7) NOT NULL,
      `sales_target` DECIMAL(14,2) DEFAULT 0,
      `collection_target` DECIMAL(14,2) DEFAULT 0,
      `expense_budget` DECIMAL(14,2) DEFAULT 0,
      `new_parties_target` INT DEFAULT 0,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY `uniq_comp_month` (`company_id`, `month_year`)
    )");
} catch (Exception $e) {}

$selectedMonth = $_GET['month'] ?? date('Y-m');
$firstDay = $selectedMonth . '-01';
$lastDay = date('Y-m-t', strtotime($firstDay));
$daysInMonth = (int)date('t', strtotime($firstDay));

$isCurrentMonth = ($selectedMonth === date('Y-m'));
$dayOfMonth = $isCurrentMonth ? (int)date('j') : $daysInMonth;
$remainingDays = max(1, $daysInMonth - $dayOfMonth);

// Handle Target Save POST
$successMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_goals') {
    $sTarget = (float)($_POST['sales_target'] ?? 0);
    $cTarget = (float)($_POST['collection_target'] ?? 0);
    $eBudget = (float)($_POST['expense_budget'] ?? 0);
    $pTarget = (int)($_POST['new_parties_target'] ?? 0);
    $mYear = $_POST['month_year'] ?? $selectedMonth;

    try {
        $stmt = $pdo->prepare("
            INSERT INTO business_goals (company_id, month_year, sales_target, collection_target, expense_budget, new_parties_target)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                sales_target = VALUES(sales_target),
                collection_target = VALUES(collection_target),
                expense_budget = VALUES(expense_budget),
                new_parties_target = VALUES(new_parties_target)
        ");
        $stmt->execute([$company_id, $mYear, $sTarget, $cTarget, $eBudget, $pTarget]);
        $successMsg = 'Monthly business targets updated successfully!';
    } catch (Exception $e) {
        $errorMsg = 'Failed to save targets: ' . $e->getMessage();
    }
}

// Fetch saved targets
$goals = [
    'sales_target' => 500000,
    'collection_target' => 450000,
    'expense_budget' => 150000,
    'new_parties_target' => 10
];

try {
    $gStmt = $pdo->prepare("SELECT * FROM business_goals WHERE company_id = ? AND month_year = ?");
    $gStmt->execute([$company_id, $selectedMonth]);
    $dbGoals = $gStmt->fetch(PDO::FETCH_ASSOC);
    if ($dbGoals) {
        $goals['sales_target'] = (float)$dbGoals['sales_target'];
        $goals['collection_target'] = (float)$dbGoals['collection_target'];
        $goals['expense_budget'] = (float)$dbGoals['expense_budget'];
        $goals['new_parties_target'] = (int)$dbGoals['new_parties_target'];
    }
} catch (Exception $e) {}

// Fetch Actual Performance for Selected Month
$actualSales = 0;
$actualCollection = 0;
$actualExpenses = 0;
$actualNewParties = 0;

try {
    // Sales Actual
    $s1 = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE company_id = ? AND invoice_date BETWEEN ? AND ?");
    $s1->execute([$company_id, $firstDay, $lastDay]);
    $actualSales = (float)$s1->fetchColumn();

    // Collection Actual (sales paid + payments in)
    $c1 = $pdo->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM sales WHERE company_id = ? AND invoice_date BETWEEN ? AND ?");
    $c1->execute([$company_id, $firstDay, $lastDay]);
    $cPaid = (float)$c1->fetchColumn();

    $c2 = $pdo->prepare("SELECT COALESCE(SUM(total_received), 0) FROM payments_in WHERE company_id = ? AND payment_date BETWEEN ? AND ?");
    $c2->execute([$company_id, $firstDay, $lastDay]);
    $cRec = (float)$c2->fetchColumn();
    $actualCollection = $cPaid + $cRec;

    // Expenses Actual (expenses table + purchase paid)
    $e1 = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM expenses WHERE company_id = ? AND expense_date BETWEEN ? AND ?");
    $e1->execute([$company_id, $firstDay, $lastDay]);
    $actualExpenses = (float)$e1->fetchColumn();

    // New parties created
    $p1 = $pdo->prepare("SELECT COUNT(*) FROM parties WHERE company_id = ? AND (opening_balance_date BETWEEN ? AND ? OR id IN (SELECT DISTINCT party_id FROM sales WHERE company_id = ? AND invoice_date BETWEEN ? AND ?))");
    $p1->execute([$company_id, $firstDay, $lastDay, $company_id, $firstDay, $lastDay]);
    $actualNewParties = (int)$p1->fetchColumn();

} catch (Exception $e) {}

// Percentages & Forecast
$salesPct = ($goals['sales_target'] > 0) ? ($actualSales / $goals['sales_target']) * 100 : 0;
$collPct = ($goals['collection_target'] > 0) ? ($actualCollection / $goals['collection_target']) * 100 : 0;
$expPct = ($goals['expense_budget'] > 0) ? ($actualExpenses / $goals['expense_budget']) * 100 : 0;
$partyPct = ($goals['new_parties_target'] > 0) ? ($actualNewParties / $goals['new_parties_target']) * 100 : 0;

// Forecasted Finish (Current Daily Run Rate * Total Days)
$dailySalesRate = ($dayOfMonth > 0) ? ($actualSales / $dayOfMonth) : 0;
$forecastedSales = $dailySalesRate * $daysInMonth;

$dailyCollRate = ($dayOfMonth > 0) ? ($actualCollection / $dayOfMonth) : 0;
$forecastedColl = $dailyCollRate * $daysInMonth;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Business KPI Scorecard &amp; Monthly Goals — ERP</title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css" rel="stylesheet">
    <link rel="stylesheet" href="print-styles.css" media="print">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        .kpi-container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .grid-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 24px; }
        .kpi-card { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 14px; padding: 22px; box-shadow: 0 2px 4px rgba(0,0,0,0.03); }
        .kpi-head { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .kpi-title { font-size: 13px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .kpi-badge { padding: 3px 8px; border-radius: 20px; font-size: 11px; font-weight: 800; }
        .kpi-val { font-size: 26px; font-weight: 900; color: #0f172a; }
        .kpi-sub { font-size: 13px; color: #64748b; margin-top: 4px; }
        .bar-bg { background: #f1f5f9; height: 10px; border-radius: 6px; overflow: hidden; margin: 16px 0; }
        .bar-fill { height: 100%; border-radius: 6px; transition: width 0.8s ease; }
        .kpi-footer { display: flex; justify-content: space-between; font-size: 12px; color: #64748b; border-top: 1px solid #f1f5f9; padding-top: 12px; }
        .target-box { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 14px; padding: 24px; margin-bottom: 24px; }
        .btn-act { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; }
        .btn-primary { background: #3b82f6; color: #fff; }
        .btn-primary:hover { background: #2563eb; }
        @media print {
            .app-sidebar, .no-print, header, .sb-main, .target-box { display: none !important; }
            .kpi-container { max-width: 100%; padding: 0; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="content" style="overflow-y:auto; padding:20px 28px; height:100vh;">
            <div class="kpi-container">
            
            <!-- Page Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;" class="no-print">
                <div>
                    <h1 style="font-size:22px; font-weight:800; color:var(--text, #0f172a); margin:0;">🎯 Monthly Business KPI Scorecard</h1>
                    <p style="font-size:13px; color:#64748b; margin:4px 0 0 0;">Track revenue targets, cash recovery velocity, expense budgets &amp; growth goals</p>
                </div>
                <div style="display:flex; gap:10px; align-items:center;">
                    <!-- Month Selector -->
                    <form method="GET" action="kpi_scorecard.php" style="margin:0;">
                        <input type="month" name="month" value="<?php echo htmlspecialchars($selectedMonth); ?>" onchange="this.form.submit()" style="height:38px; border-radius:8px; border:1px solid #cbd5e1; padding:0 10px; font-weight:700; font-size:13px;">
                    </form>
                    <button onclick="window.print()" class="btn-act" style="background:#fff; border:1px solid #cbd5e1; color:#475569;"><i class="ph ph-printer"></i> Print KPI Sheet</button>
                </div>
            </div>

            <?php if (!empty($successMsg)): ?>
                <div style="background:#dcfce7; border:1px solid #86efac; color:#15803d; padding:12px 16px; border-radius:8px; margin-bottom:20px; font-size:13.5px; font-weight:600;">
                    ✅ <?php echo htmlspecialchars($successMsg); ?>
                </div>
            <?php endif; ?>

            <!-- KPI Cards Grid -->
            <div class="grid-kpi">
                
                <!-- 1. Revenue Target vs Actual -->
                <div class="kpi-card">
                    <div class="kpi-head">
                        <div class="kpi-title">🏆 Monthly Sales Revenue</div>
                        <span class="kpi-badge" style="background:<?php echo $salesPct >= 100 ? '#dcfce7' : ($salesPct >= 75 ? '#e0f2fe' : '#fef3c7'); ?>; color:<?php echo $salesPct >= 100 ? '#166534' : ($salesPct >= 75 ? '#075985' : '#92400e'); ?>;">
                            <?php echo number_format($salesPct, 1); ?>% Achieved
                        </span>
                    </div>
                    <div class="kpi-val" style="color:#2563eb;">₹<?php echo number_format($actualSales, 2); ?></div>
                    <div class="kpi-sub">Target: <strong>₹<?php echo number_format($goals['sales_target'], 2); ?></strong></div>
                    
                    <div class="bar-bg">
                        <div class="bar-fill" style="width:<?php echo min(100, $salesPct); ?>%; background:<?php echo $salesPct >= 100 ? '#10b981' : '#2563eb'; ?>;"></div>
                    </div>

                    <div class="kpi-footer">
                        <span>Daily Run Rate: <strong>₹<?php echo number_format($dailySalesRate, 0); ?>/d</strong></span>
                        <span>Projected Finish: <strong>₹<?php echo number_format($forecastedSales, 0); ?></strong></span>
                    </div>
                </div>

                <!-- 2. Collections Target vs Actual -->
                <div class="kpi-card">
                    <div class="kpi-head">
                        <div class="kpi-title">💵 Cash Collections</div>
                        <span class="kpi-badge" style="background:<?php echo $collPct >= 100 ? '#dcfce7' : ($collPct >= 75 ? '#e0f2fe' : '#fee2e2'); ?>; color:<?php echo $collPct >= 100 ? '#166534' : ($collPct >= 75 ? '#075985' : '#991b1b'); ?>;">
                            <?php echo number_format($collPct, 1); ?>% Collected
                        </span>
                    </div>
                    <div class="kpi-val" style="color:#10b981;">₹<?php echo number_format($actualCollection, 2); ?></div>
                    <div class="kpi-sub">Target: <strong>₹<?php echo number_format($goals['collection_target'], 2); ?></strong></div>
                    
                    <div class="bar-bg">
                        <div class="bar-fill" style="width:<?php echo min(100, $collPct); ?>%; background:#10b981;"></div>
                    </div>

                    <div class="kpi-footer">
                        <span>Daily Inflow: <strong>₹<?php echo number_format($dailyCollRate, 0); ?>/d</strong></span>
                        <span>Forecasted: <strong>₹<?php echo number_format($forecastedColl, 0); ?></strong></span>
                    </div>
                </div>

                <!-- 3. Expense Budget Ceiling -->
                <div class="kpi-card">
                    <div class="kpi-head">
                        <div class="kpi-title">📉 Expense Budget Ceiling</div>
                        <span class="kpi-badge" style="background:<?php echo $expPct > 100 ? '#fee2e2' : '#f0fdf4'; ?>; color:<?php echo $expPct > 100 ? '#991b1b' : '#166534'; ?>;">
                            <?php echo number_format($expPct, 1); ?>% Budget Used
                        </span>
                    </div>
                    <div class="kpi-val" style="color:<?php echo $expPct > 100 ? '#dc2626' : '#0f172a'; ?>;">₹<?php echo number_format($actualExpenses, 2); ?></div>
                    <div class="kpi-sub">Max Budget: <strong>₹<?php echo number_format($goals['expense_budget'], 2); ?></strong></div>
                    
                    <div class="bar-bg">
                        <div class="bar-fill" style="width:<?php echo min(100, $expPct); ?>%; background:<?php echo $expPct > 100 ? '#dc2626' : '#f59e0b'; ?>;"></div>
                    </div>

                    <div class="kpi-footer">
                        <span>Remaining Budget: <strong>₹<?php echo number_format(max(0, $goals['expense_budget'] - $actualExpenses), 0); ?></strong></span>
                        <span>Status: <strong><?php echo $expPct > 100 ? '⚠️ Over Budget' : '✅ Within Budget'; ?></strong></span>
                    </div>
                </div>

                <!-- 4. New Customer Acquisition -->
                <div class="kpi-card">
                    <div class="kpi-head">
                        <div class="kpi-title">👥 New Customer Growth</div>
                        <span class="kpi-badge" style="background:#f3e8ff; color:#6b21a8;">
                            <?php echo number_format($partyPct, 1); ?>% Goal
                        </span>
                    </div>
                    <div class="kpi-val" style="color:#8b5cf6;"><?php echo $actualNewParties; ?> <span style="font-size:14px; color:#64748b;">Parties</span></div>
                    <div class="kpi-sub">Monthly Goal: <strong><?php echo $goals['new_parties_target']; ?> New Parties</strong></div>
                    
                    <div class="bar-bg">
                        <div class="bar-fill" style="width:<?php echo min(100, $partyPct); ?>%; background:#8b5cf6;"></div>
                    </div>

                    <div class="kpi-footer">
                        <span>Remaining to Goal: <strong><?php echo max(0, $goals['new_parties_target'] - $actualNewParties); ?> Parties</strong></span>
                        <span>Days Left: <strong><?php echo $remainingDays; ?> Days</strong></span>
                    </div>
                </div>

            </div>

            <!-- Set Monthly Targets Form -->
            <div class="target-box no-print">
                <div style="font-size:16px; font-weight:800; color:#0f172a; margin-bottom:6px;">
                    ⚙️ Set Monthly Business Goals for <?php echo date('F Y', strtotime($firstDay)); ?>
                </div>
                <p style="font-size:13px; color:#64748b; margin:0 0 16px 0;">Define your team's monthly financial targets to power real-time pace meters and forecasts.</p>

                <form method="POST" action="kpi_scorecard.php?month=<?php echo htmlspecialchars($selectedMonth); ?>">
                    <input type="hidden" name="action" value="save_goals">
                    <input type="hidden" name="month_year" value="<?php echo htmlspecialchars($selectedMonth); ?>">

                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:16px;">
                        <div>
                            <label style="font-size:11.5px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">SALES REVENUE TARGET (₹)</label>
                            <input type="number" step="1000" name="sales_target" value="<?php echo htmlspecialchars($goals['sales_target']); ?>" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:700; font-size:14px;">
                        </div>

                        <div>
                            <label style="font-size:11.5px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">COLLECTION TARGET (₹)</label>
                            <input type="number" step="1000" name="collection_target" value="<?php echo htmlspecialchars($goals['collection_target']); ?>" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:700; font-size:14px;">
                        </div>

                        <div>
                            <label style="font-size:11.5px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">EXPENSE BUDGET LIMIT (₹)</label>
                            <input type="number" step="1000" name="expense_budget" value="<?php echo htmlspecialchars($goals['expense_budget']); ?>" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:700; font-size:14px;">
                        </div>

                        <div>
                            <label style="font-size:11.5px; font-weight:700; color:#475569; display:block; margin-bottom:4px;">NEW CLIENTS GOAL (COUNT)</label>
                            <input type="number" step="1" name="new_parties_target" value="<?php echo htmlspecialchars($goals['new_parties_target']); ?>" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:700; font-size:14px;">
                        </div>
                    </div>

                    <button type="submit" class="btn-act btn-primary"><i class="ph ph-floppy-disk"></i> Update &amp; Save Goals</button>
                </form>
            </div>

            </div>
        </div>
    </div>
</div>
</body>
</html>
