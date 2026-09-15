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
$activePage = 'partydetails';
$currentPage = 'customer_credit_score.php';

$tierFilter = $_GET['tier'] ?? 'all';
$searchQuery = trim($_GET['search'] ?? '');
$today = date('Y-m-d');

$customers = [];
$totalGold = 0;
$totalSilver = 0;
$totalBronze = 0;
$totalRisky = 0;
$totalCreditExtended = 0;
$totalAtRisk = 0;

try {
    $q = "SELECT id, party_name, phone_number, gstin, opening_balance, credit_limit, party_group FROM parties WHERE company_id = ?";
    if (!empty($searchQuery)) {
        $q .= " AND (party_name LIKE ? OR phone_number LIKE ? OR gstin LIKE ?)";
    }
    $q .= " ORDER BY party_name ASC";
    
    $stmt = $pdo->prepare($q);
    if (!empty($searchQuery)) {
        $kw = "%$searchQuery%";
        $stmt->execute([$company_id, $kw, $kw, $kw]);
    } else {
        $stmt->execute([$company_id]);
    }
    $rawParties = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rawParties as $p) {
        $pid = $p['id'];
        $creditLimit = (float)($p['credit_limit'] ?? 0);

        // Fetch sales total & pending balance
        $sStmt = $pdo->prepare("
            SELECT 
                COUNT(*) AS total_invoices,
                COALESCE(SUM(total_amount), 0) AS lifetime_sales,
                COALESCE(SUM(total_amount - paid_amount), 0) AS pending_amount,
                COALESCE(AVG(DATEDIFF(?, invoice_date)), 0) AS avg_age_days
            FROM sales 
            WHERE party_id = ? AND company_id = ?
        ");
        $sStmt->execute([$today, $pid, $company_id]);
        $sMeta = $sStmt->fetch(PDO::FETCH_ASSOC);

        $totalInvoices = (int)$sMeta['total_invoices'];
        $lifetimeSales = (float)$sMeta['lifetime_sales'];
        $pendingAmount = (float)$sMeta['pending_amount'];
        $avgAgeDays = (float)$sMeta['avg_age_days'];

        // Overdue count > 30 days
        $odStmt = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(total_amount - paid_amount), 0) FROM sales WHERE party_id = ? AND company_id = ? AND (total_amount - paid_amount) > 0.01 AND DATEDIFF(?, invoice_date) > 30");
        $odStmt->execute([$pid, $company_id, $today]);
        $odRow = $odStmt->fetch(PDO::FETCH_NUM);
        $overdueCount = (int)$odRow[0];
        $overdueAmount = (float)$odRow[1];

        // ── Smart Score Formula (0 - 100) ──
        $score = 80; // Baseline

        // 1. Payment history bonus/penalty
        if ($totalInvoices > 0) {
            if ($overdueCount === 0 && $pendingAmount == 0) $score += 15;
            elseif ($overdueCount === 0) $score += 10;
            else $score -= ($overdueCount * 8);
        }

        // 2. Lifetime Volume Bonus
        if ($lifetimeSales >= 100000) $score += 10;
        elseif ($lifetimeSales >= 25000) $score += 5;

        // 3. Credit Limit Utilization
        $utilizationPct = 0;
        if ($creditLimit > 0) {
            $utilizationPct = ($pendingAmount / $creditLimit) * 100;
            if ($utilizationPct > 100) $score -= 20; // Exceeded limit
            elseif ($utilizationPct > 80) $score -= 10;
        }

        // 4. Overdue Amount Penalty
        if ($overdueAmount > 50000) $score -= 25;
        elseif ($overdueAmount > 10000) $score -= 15;

        $score = min(100, max(10, $score));

        // Assign Tier
        $tier = 'Gold';
        $badgeColor = '#10b981';
        $badgeBg = '#dcfce7';
        $recommendation = 'Eligible for extended credit & volume discounts';

        if ($score < 50 || $overdueAmount > 50000) {
            $tier = 'High Risk';
            $badgeColor = '#dc2626';
            $badgeBg = '#fee2e2';
            $recommendation = '⛔ Restrict credit. Collect dues before new supply.';
            $totalRisky++;
            $totalAtRisk += $pendingAmount;
        } elseif ($score < 70) {
            $tier = 'Bronze';
            $badgeColor = '#d97706';
            $badgeBg = '#fef3c7';
            $recommendation = '⚠️ Strict 7-14 day payment terms recommended.';
            $totalBronze++;
        } elseif ($score < 85) {
            $tier = 'Silver';
            $badgeColor = '#2563eb';
            $badgeBg = '#e0f2fe';
            $recommendation = '✅ Regular customer. Standard 30-day terms.';
            $totalSilver++;
        } else {
            $totalGold++;
        }

        $totalCreditExtended += $pendingAmount;

        // Apply tier filter
        if ($tierFilter !== 'all') {
            if ($tierFilter === 'gold' && $tier !== 'Gold') continue;
            if ($tierFilter === 'silver' && $tier !== 'Silver') continue;
            if ($tierFilter === 'bronze' && $tier !== 'Bronze') continue;
            if ($tierFilter === 'risky' && $tier !== 'High Risk') continue;
        }

        $customers[] = [
            'id' => $pid,
            'party_name' => $p['party_name'],
            'phone_number' => $p['phone_number'],
            'gstin' => $p['gstin'],
            'lifetime_sales' => $lifetimeSales,
            'pending_amount' => $pendingAmount,
            'overdue_amount' => $overdueAmount,
            'credit_limit' => $creditLimit,
            'utilization_pct' => $utilizationPct,
            'score' => $score,
            'tier' => $tier,
            'badgeColor' => $badgeColor,
            'badgeBg' => $badgeBg,
            'recommendation' => $recommendation,
            'total_invoices' => $totalInvoices
        ];
    }

    // Sort by score descending
    usort($customers, function($a, $b) {
        return $b['score'] <=> $a['score'];
    });

} catch (Exception $e) {
    $customers = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Credit Scoring &amp; Risk Radar — ERP</title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css" rel="stylesheet">
    <link rel="stylesheet" href="print-styles.css" media="print">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        .score-container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .grid-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .card-stat { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .stat-label { font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-val { font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px; }
        .filter-bar { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 14px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
        .score-table { width: 100%; border-collapse: separate; border-spacing: 0; background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; overflow: hidden; }
        .score-table th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; padding: 14px 16px; border-bottom: 1px solid var(--border, #e2e8f0); text-align: left; }
        .score-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; color: #1e293b; }
        .score-table tr:hover td { background: #f8fafc; }
        .score-table tr:last-child td { border-bottom: none; }
        .tier-badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 800; text-transform: uppercase; }
        .score-meter { display: inline-block; width: 36px; height: 36px; border-radius: 50%; text-align: center; line-height: 36px; font-weight: 800; font-size: 13px; color: #fff; }
        .btn-act { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; }
        .btn-wa { background: #22c55e; color: #fff; }
        .btn-wa:hover { background: #16a34a; }
        .btn-ledger { background: #e0e7ff; color: #3730a3; }
        .btn-ledger:hover { background: #c7d2fe; }
        @media print {
            .app-sidebar, .filter-bar, .no-print, header, .sb-main { display: none !important; }
            .score-container { max-width: 100%; padding: 0; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="content" style="overflow-y:auto; padding:20px 28px; height:100vh;">
            <div class="score-container">
            
            <!-- Page Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;" class="no-print">
                <div>
                    <h1 style="font-size:22px; font-weight:800; color:var(--text, #0f172a); margin:0;">🛡️ Customer Credit Score &amp; Risk Radar</h1>
                    <p style="font-size:13px; color:#64748b; margin:4px 0 0 0;">CIBIL-style automated payment reliability rating &amp; credit default risk prevention</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button onclick="window.print()" class="btn-act" style="background:#fff; border:1px solid #cbd5e1; color:#475569;"><i class="ph ph-printer"></i> Print Risk Report</button>
                    <a href="party_ledger.php" class="btn-act btn-ledger"><i class="ph ph-notebook"></i> Party Ledgers</a>
                </div>
            </div>

            <!-- Metric Summary Cards -->
            <div class="grid-stats">
                <div class="card-stat">
                    <div class="stat-label">Total Outstanding Extended</div>
                    <div class="stat-val" style="color:#0f172a;">₹<?php echo number_format($totalCreditExtended, 2); ?></div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Across all active buyers</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">🥇 Gold Tier (Trusted)</div>
                    <div class="stat-val" style="color:#10b981;"><?php echo $totalGold; ?> <span style="font-size:13px; color:#64748b;">Parties</span></div>
                    <div style="font-size:11.5px; color:#10b981; margin-top:4px;">Score 85-100 • Zero defaults</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">🥈 Silver / Bronze Tier</div>
                    <div class="stat-val" style="color:#2563eb;"><?php echo $totalSilver + $totalBronze; ?> <span style="font-size:13px; color:#64748b;">Parties</span></div>
                    <div style="font-size:11.5px; color:#2563eb; margin-top:4px;">Standard payment cycle</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">⚠️ At-Risk / Delinquent</div>
                    <div class="stat-val" style="color:#dc2626;"><?php echo $totalRisky; ?> <span style="font-size:13px; color:#64748b;">Parties</span></div>
                    <div style="font-size:11.5px; color:#dc2626; margin-top:4px; font-weight:700;">₹<?php echo number_format($totalAtRisk, 2); ?> in High Risk Dues</div>
                </div>
            </div>

            <!-- Filters Bar -->
            <div class="filter-bar no-print">
                <form method="GET" action="customer_credit_score.php" style="display:flex; flex-wrap:wrap; align-items:center; gap:12px; width:100%;">
                    
                    <!-- Tier Filter Tabs -->
                    <div style="display:flex; gap:6px;">
                        <a href="customer_credit_score.php?tier=all" class="btn-act" style="background:<?php echo $tierFilter==='all'?'#3b82f6':'#f1f5f9'; ?>; color:<?php echo $tierFilter==='all'?'#fff':'#475569'; ?>;">All Tiers</a>
                        <a href="customer_credit_score.php?tier=gold" class="btn-act" style="background:<?php echo $tierFilter==='gold'?'#10b981':'#f1f5f9'; ?>; color:<?php echo $tierFilter==='gold'?'#fff':'#475569'; ?>;">🥇 Gold</a>
                        <a href="customer_credit_score.php?tier=silver" class="btn-act" style="background:<?php echo $tierFilter==='silver'?'#2563eb':'#f1f5f9'; ?>; color:<?php echo $tierFilter==='silver'?'#fff':'#475569'; ?>;">🥈 Silver</a>
                        <a href="customer_credit_score.php?tier=bronze" class="btn-act" style="background:<?php echo $tierFilter==='bronze'?'#d97706':'#f1f5f9'; ?>; color:<?php echo $tierFilter==='bronze'?'#fff':'#475569'; ?>;">🥉 Bronze</a>
                        <a href="customer_credit_score.php?tier=risky" class="btn-act" style="background:<?php echo $tierFilter==='risky'?'#dc2626':'#f1f5f9'; ?>; color:<?php echo $tierFilter==='risky'?'#fff':'#475569'; ?>;">⚠️ High Risk</a>
                    </div>

                    <!-- Search Box -->
                    <div style="margin-left:auto; display:flex; gap:8px;">
                        <input type="text" name="search" placeholder="Search customer, phone, GSTIN..." value="<?php echo htmlspecialchars($searchQuery); ?>" style="height:38px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-size:13px; min-width:260px;">
                        <button type="submit" class="btn-act" style="background:#3b82f6; color:#fff;"><i class="ph ph-magnifying-glass"></i> Search</button>
                    </div>
                </form>
            </div>

            <!-- Customer Scores Table -->
            <div style="background:var(--card-bg, #fff); border-radius:12px; overflow:hidden; border:1px solid var(--border, #e2e8f0);">
                <div style="padding:16px 20px; border-bottom:1px solid var(--border, #e2e8f0); display:flex; justify-content:space-between; align-items:center;">
                    <div style="font-size:15px; font-weight:700; color:#0f172a;">
                        Customer Credit Risk Ranking
                    </div>
                    <div style="font-size:12px; color:#64748b;">Showing <strong><?php echo count($customers); ?></strong> customer ratings</div>
                </div>

                <div style="overflow-x:auto;">
                    <table class="score-table">
                        <thead>
                            <tr>
                                <th style="text-align:center;">Credit Score</th>
                                <th>Party Details &amp; Phone</th>
                                <th style="text-align:center;">Credit Rating</th>
                                <th style="text-align:right;">Lifetime Sales</th>
                                <th style="text-align:right;">Current Dues</th>
                                <th style="text-align:right;">Overdue (>30d)</th>
                                <th>AI Recommendation</th>
                                <th style="text-align:center;" class="no-print">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($customers)): ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding:40px; color:#94a3b8;">
                                    <i class="ph ph-users" style="font-size:36px; display:block; margin-bottom:8px;"></i>
                                    No customer records matching this filter.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($customers as $c): 
                                $meterBg = '#10b981';
                                if ($c['score'] < 50) $meterBg = '#dc2626';
                                elseif ($c['score'] < 70) $meterBg = '#d97706';
                                elseif ($c['score'] < 85) $meterBg = '#2563eb';
                            ?>
                            <tr>
                                <td style="text-align:center;">
                                    <span class="score-meter" style="background:<?php echo $meterBg; ?>;">
                                        <?php echo $c['score']; ?>
                                    </span>
                                </td>

                                <td>
                                    <div style="font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($c['party_name']); ?></div>
                                    <div style="font-size:12px; color:#64748b; margin-top:2px;">
                                        <?php if (!empty($c['phone_number'])): ?>
                                            <span><i class="ph ph-phone"></i> <?php echo htmlspecialchars($c['phone_number']); ?></span> • 
                                        <?php endif; ?>
                                        <span><?php echo $c['total_invoices']; ?> Total Orders</span>
                                    </div>
                                </td>

                                <td style="text-align:center;">
                                    <span class="tier-badge" style="color:<?php echo $c['badgeColor']; ?>; background:<?php echo $c['badgeBg']; ?>;">
                                        <?php echo $c['tier']; ?>
                                    </span>
                                </td>

                                <td style="text-align:right; font-weight:600; color:#0f172a;">
                                    ₹<?php echo number_format($c['lifetime_sales'], 2); ?>
                                </td>

                                <td style="text-align:right; font-weight:700; color:<?php echo $c['pending_amount'] > 0 ? '#2563eb' : '#64748b'; ?>;">
                                    ₹<?php echo number_format($c['pending_amount'], 2); ?>
                                </td>

                                <td style="text-align:right; font-weight:800; color:<?php echo $c['overdue_amount'] > 0 ? '#dc2626' : '#10b981'; ?>;">
                                    <?php echo $c['overdue_amount'] > 0 ? '₹' . number_format($c['overdue_amount'], 2) : '—'; ?>
                                </td>

                                <td style="font-size:12px; color:#475569; max-width:280px;">
                                    <?php echo htmlspecialchars($c['recommendation']); ?>
                                </td>

                                <td style="text-align:center;" class="no-print">
                                    <div style="display:inline-flex; gap:6px;">
                                        <a href="party_ledger.php?party_id=<?php echo $c['id']; ?>" class="btn-act btn-ledger" title="View Ledger"><i class="ph ph-notebook"></i> Ledger</a>
                                        <?php if (!empty($c['phone_number']) && $c['pending_amount'] > 0): ?>
                                        <?php 
                                            $waReminder = urlencode("Namaste " . $c['party_name'] . " Ji,\n\nYour current account balance with us is Rs " . number_format($c['pending_amount'], 2) . ".\n\nPlease process this payment to maintain your Gold credit status.\n\nThank you!");
                                        ?>
                                        <a href="https://wa.me/91<?php echo preg_replace('/[^0-9]/', '', $c['phone_number']); ?>?text=<?php echo $waReminder; ?>" target="_blank" class="btn-act btn-wa" title="WhatsApp Reminder"><i class="ph ph-whatsapp-logo"></i></a>
                                        <?php endif; ?>
                                    </div>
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
</body>
</html>
